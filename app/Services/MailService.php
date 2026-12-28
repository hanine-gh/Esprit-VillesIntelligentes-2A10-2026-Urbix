<?php
declare(strict_types=1);

namespace App\Services;

/**
 * MailService : envoi des e-mails de vérification.
 * Deux méthodes possibles (config.local.php) :
 *  1. Gmail (SMTP smtp.gmail.com:465, SSL) : SMTP_USER + SMTP_PASS (mot de passe d'application Google).
 *  2. API REST de Brevo : BREVO_API_KEY.
 * Gmail est utilisé en priorité s'il est configuré.
 * MODE_TEST = true : rien n'est envoyé, le contrôleur affiche le code à l'écran.
 */
class MailService
{
    public static function modeTest(): bool
    {
        return MODE_TEST;
    }

    private static function smtpConfigure(): bool
    {
        return SMTP_USER !== '' && SMTP_PASS !== '';
    }

    /** Le service e-mail réel est-il configuré (Gmail ou Brevo + expéditeur) ? */
    public static function configure(): bool
    {
        if (self::smtpConfigure()) {
            return true;
        }
        return BREVO_API_KEY !== '' && filter_var(MAIL_FROM, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Envoie un e-mail HTML. Retourne true si l'envoi a été accepté.
     * En mode test, ne fait rien et retourne true.
     * $pj (facultatif) : pièce jointe ['nom' => 'billet.pdf', 'contenu' => octets, 'type' => 'application/pdf'].
     */
    public static function envoyer(string $email, string $nom, string $sujet, string $html, ?array $pj = null): bool
    {
        if (self::modeTest()) {
            return true;
        }
        if (!self::configure()) {
            error_log('MailService : ni Gmail (SMTP_USER/SMTP_PASS) ni Brevo (BREVO_API_KEY) configuré');
            return false;
        }
        if (self::smtpConfigure()) {
            return self::envoyerSmtp($email, $nom, $sujet, $html, $pj);
        }
        return self::envoyerBrevo($email, $nom, $sujet, $html, $pj);
    }

    // ------------------------------------------------------------------
    // Gmail : petit client SMTP (SSL port 465, AUTH LOGIN), sans bibliothèque externe
    // ------------------------------------------------------------------
    private static function envoyerSmtp(string $email, string $nom, string $sujet, string $html, ?array $pj = null): bool
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }
        $socket = @stream_socket_client('ssl://' . SMTP_HOST . ':' . SMTP_PORT, $errno, $errstr, 15);
        if (!$socket) {
            error_log("SMTP connexion impossible : $errstr ($errno)");
            return false;
        }
        stream_set_timeout($socket, 15);

        $from   = SMTP_USER;
        $entete = fn (string $s): string => '=?UTF-8?B?' . base64_encode($s) . '?=';
        $nomPropre = str_replace(["\r", "\n"], '', $nom);

        $message = 'Date: ' . date('r') . "\r\n"
            . 'From: ' . $entete(MAIL_FROM_NAME) . " <$from>\r\n"
            . 'To: ' . $entete($nomPropre) . " <$email>\r\n"
            . 'Subject: ' . $entete($sujet) . "\r\n"
            . 'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . substr(strrchr($from, '@'), 1) . ">\r\n"
            . "MIME-Version: 1.0\r\n";

        if ($pj === null) {
            $message .= "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($html));
        } else {
            // E-mail en deux parties : le texte HTML + la pièce jointe (ex : billet PDF)
            $limite   = 'urbix-' . bin2hex(random_bytes(8));
            $fichier  = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $pj['nom']);
            $message .= "Content-Type: multipart/mixed; boundary=\"$limite\"\r\n\r\n"
                . "--$limite\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($html))
                . "--$limite\r\n"
                . 'Content-Type: ' . ($pj['type'] ?? 'application/octet-stream') . "; name=\"$fichier\"\r\n"
                . "Content-Transfer-Encoding: base64\r\n"
                . "Content-Disposition: attachment; filename=\"$fichier\"\r\n\r\n"
                . chunk_split(base64_encode((string) $pj['contenu']))
                . "--$limite--\r\n";
        }

        $etapes = [
            [null, 220],
            ['EHLO urbix.local', 250],
            ['AUTH LOGIN', 334],
            [base64_encode(SMTP_USER), 334],
            [base64_encode(SMTP_PASS), 235],
            ["MAIL FROM:<$from>", 250],
            ["RCPT TO:<$email>", 250],
            ['DATA', 354],
            [$message . "\r\n.", 250],
        ];
        $ok = true;
        foreach ($etapes as [$commande, $attendu]) {
            if ($commande !== null) {
                fwrite($socket, $commande . "\r\n");
            }
            $reponse = self::lireSmtp($socket);
            if ((int) substr($reponse, 0, 3) !== $attendu) {
                // on ne journalise jamais les identifiants
                error_log('SMTP erreur : ' . trim($reponse));
                $ok = false;
                break;
            }
        }
        fwrite($socket, "QUIT\r\n");
        fclose($socket);
        return $ok;
    }

    /** Lit une réponse SMTP complète (les lignes "250-..." continuent, "250 ..." termine). */
    private static function lireSmtp($socket): string
    {
        $reponse = '';
        while (($ligne = fgets($socket, 515)) !== false) {
            $reponse .= $ligne;
            if (strlen($ligne) < 4 || $ligne[3] === ' ') {
                break;
            }
        }
        return $reponse;
    }

    // ------------------------------------------------------------------
    // Brevo : API REST (cURL + JSON)
    // ------------------------------------------------------------------
    private static function envoyerBrevo(string $email, string $nom, string $sujet, string $html, ?array $pj = null): bool
    {
        $donnees = [
            'sender'      => ['email' => MAIL_FROM, 'name' => MAIL_FROM_NAME],
            'to'          => [['email' => $email, 'name' => $nom]],
            'subject'     => $sujet,
            'htmlContent' => $html,
        ];
        if ($pj !== null) {
            $donnees['attachment'] = [['name' => (string) $pj['nom'], 'content' => base64_encode((string) $pj['contenu'])]];
        }
        $payload = json_encode($donnees, JSON_UNESCAPED_UNICODE);

        $ch = curl_init('https://api.brevo.com/v3/smtp/email');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => [
                'accept: application/json',
                'content-type: application/json',
                'api-key: ' . BREVO_API_KEY,
            ],
        ]);
        $reponse = curl_exec($ch);
        $code    = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $erreur  = curl_error($ch);
        curl_close($ch);

        if ($code < 200 || $code >= 300) {
            error_log("Brevo error ($code): " . ($erreur ?: (string) $reponse));
            return false;
        }
        return true;
    }

    /** Corps HTML de l'e-mail contenant le code de vérification de l'inscription. */
    public static function htmlCodeInscription(string $prenom, string $code): string
    {
        $prenom = htmlspecialchars($prenom, ENT_QUOTES, 'UTF-8');
        return <<<HTML
<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;border:1px solid #dfe5f7;border-radius:10px;overflow:hidden">
  <div style="background:#5a73d6;color:#fff;padding:18px 24px;font-size:18px;font-weight:bold">Urbix — vérification de votre adresse e-mail</div>
  <div style="padding:24px;color:#3b4366">
    <p>Bonjour {$prenom},</p>
    <p>Merci de votre inscription sur Urbix. Voici votre code pour confirmer votre adresse e-mail :</p>
    <p style="font-size:32px;letter-spacing:8px;font-weight:bold;text-align:center;color:#3b53a8;margin:24px 0">{$code}</p>
    <p style="font-size:13px;color:#7c88b3">Ce code est valable 10 minutes. Si vous n'avez pas demandé la création d'un compte, ignorez cet e-mail.</p>
  </div>
</div>
HTML;
    }

    /** Corps HTML de l'e-mail contenant le code de réinitialisation du mot de passe. */
    public static function htmlCodeMotDePasse(string $prenom, string $code): string
    {
        $prenom = htmlspecialchars($prenom, ENT_QUOTES, 'UTF-8');
        return <<<HTML
<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;border:1px solid #dfe5f7;border-radius:10px;overflow:hidden">
  <div style="background:#5a73d6;color:#fff;padding:18px 24px;font-size:18px;font-weight:bold">Urbix — mot de passe oublié</div>
  <div style="padding:24px;color:#3b4366">
    <p>Bonjour {$prenom},</p>
    <p>Voici votre code pour choisir un nouveau mot de passe :</p>
    <p style="font-size:32px;letter-spacing:8px;font-weight:bold;text-align:center;color:#3b53a8;margin:24px 0">{$code}</p>
    <p style="font-size:13px;color:#7c88b3">Ce code est valable 10 minutes. Si vous n'avez pas demandé à changer votre mot de passe, ignorez cet e-mail : votre mot de passe actuel reste valable.</p>
  </div>
</div>
HTML;
    }

    /** Corps HTML de l'e-mail contenant le code de vérification du paiement. */
    public static function htmlCode(string $prenom, string $code, string $reference, string $montant): string
    {
        $prenom = htmlspecialchars($prenom, ENT_QUOTES, 'UTF-8');
        return <<<HTML
<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;border:1px solid #dfe5f7;border-radius:10px;overflow:hidden">
  <div style="background:#5a73d6;color:#fff;padding:18px 24px;font-size:18px;font-weight:bold">Urbix Bus — vérification du paiement</div>
  <div style="padding:24px;color:#3b4366">
    <p>Bonjour {$prenom},</p>
    <p>Voici votre code pour confirmer l'achat du ticket <strong>{$reference}</strong> ({$montant}) :</p>
    <p style="font-size:32px;letter-spacing:8px;font-weight:bold;text-align:center;color:#3b53a8;margin:24px 0">{$code}</p>
    <p style="font-size:13px;color:#7c88b3">Ce code est valable 10 minutes. Si vous n'êtes pas à l'origine de cet achat, ignorez cet e-mail.</p>
  </div>
</div>
HTML;
    }
}
