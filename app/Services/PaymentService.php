<?php
declare(strict_types=1);

namespace App\Services;

/**
 * PaymentService : paiement en ligne d'un ticket.
 * - MODE_TEST = false => API Stripe Checkout, appelée en cURL, UNIQUEMENT avec une clé de test (sk_test_…) :
 *     aucun argent n'est jamais débité ; une clé "live" est refusée par sécurité.
 *     1) création d'une session de paiement, 2) redirection vers la page Stripe,
 *     3) au retour, vérification de la session auprès de Stripe (payment_status = paid).
 * - MODE_TEST = true => paiement SIMULÉ dans le site : carte vérifiée (algorithme de Luhn, date, CVV),
 *     aucune donnée de carte n'est enregistrée (seulement les 4 derniers chiffres dans la référence).
 */
class PaymentService
{
    /** Carte de test refusée en mode simulation (comme chez Stripe). */
    public const CARTE_REFUSEE = '4000000000000002';

    public static function mode(): string
    {
        return MODE_TEST ? 'simulation' : 'stripe';
    }

    /** Stripe est prêt : une clé de TEST (sk_test_…) est renseignée. Une clé live est refusée (pas de vrai débit). */
    public static function stripeConfigure(): bool
    {
        return str_starts_with(STRIPE_SECRET_KEY, 'sk_test_');
    }

    // ------------------------------------------------------------------
    // Mode simulation
    // ------------------------------------------------------------------

    /** Algorithme de Luhn : vérifie qu'un numéro de carte est plausible. */
    public static function luhn(string $numero): bool
    {
        $somme = 0;
        $double = false;
        for ($i = strlen($numero) - 1; $i >= 0; $i--) {
            $c = (int) $numero[$i];
            if ($double) {
                $c *= 2;
                if ($c > 9) {
                    $c -= 9;
                }
            }
            $somme += $c;
            $double = !$double;
        }
        return $somme % 10 === 0;
    }

    /**
     * Contrôle de saisie de la carte (mêmes règles en JavaScript).
     * Retourne [erreurs par champ, numéro nettoyé].
     */
    public static function validerCarte(array $post): array
    {
        $errors = [];
        $nom    = trim((string) ($post['titulaire'] ?? ''));
        $numero = preg_replace('/\D/', '', (string) ($post['numero'] ?? ''));
        $exp    = trim((string) ($post['expiration'] ?? ''));
        $cvc    = trim((string) ($post['cvc'] ?? ''));

        if (mb_strlen($nom) < 3 || mb_strlen($nom) > 60 || !preg_match('/^\p{L}[\p{L} \'\-]+$/u', $nom)) {
            $errors['titulaire'] = 'Nom du titulaire invalide (3 à 60 lettres).';
        }
        if (strlen($numero) < 13 || strlen($numero) > 19 || !self::luhn($numero)) {
            $errors['numero'] = 'Numéro de carte invalide.';
        }
        if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $exp, $m)) {
            $errors['expiration'] = "Date d'expiration au format MM/AA.";
        } else {
            $finMois = \DateTime::createFromFormat('Y-m-d', '20' . $m[2] . '-' . $m[1] . '-01');
            $finMois->modify('last day of this month 23:59:59');
            if ($finMois < new \DateTime()) {
                $errors['expiration'] = 'Cette carte a expiré.';
            }
        }
        if (!preg_match('/^\d{3,4}$/', $cvc)) {
            $errors['cvc'] = 'CVV : 3 ou 4 chiffres.';
        }
        return [$errors, $numero];
    }

    // ------------------------------------------------------------------
    // Mode Stripe (API REST, sans bibliothèque)
    // ------------------------------------------------------------------

    /** Montant en centimes d'euro pour Stripe (le dinar n'est pas géré par Stripe). */
    public static function centimesEuro(float $montantTnd): int
    {
        return max(50, (int) round($montantTnd / TND_PAR_EUR * 100)); // Stripe exige au moins 0,50 €
    }

    /** Crée une session Stripe Checkout. Retourne ['id' => ..., 'url' => ...] ou null en cas d'erreur. */
    public static function stripeCreerSession(string $libelle, float $montantTnd, string $email,
                                              int $ticketId, string $urlSucces, string $urlAnnulation): ?array
    {
        $data = self::stripe('POST', 'checkout/sessions', [
            'mode'                 => 'payment',
            'customer_email'       => $email,
            'success_url'          => $urlSucces,       // contient {CHECKOUT_SESSION_ID}
            'cancel_url'           => $urlAnnulation,
            'client_reference_id'  => (string) $ticketId,
            'metadata[ticket_id]'  => (string) $ticketId,
            'line_items[0][quantity]'                          => 1,
            'line_items[0][price_data][currency]'              => 'eur',
            'line_items[0][price_data][unit_amount]'           => self::centimesEuro($montantTnd),
            'line_items[0][price_data][product_data][name]'    => $libelle,
        ]);
        return isset($data['id'], $data['url']) ? ['id' => $data['id'], 'url' => $data['url']] : null;
    }

    /** Relit une session Stripe : ['paye' => bool, 'ticket_id' => int, 'ref' => string] ou null. */
    public static function stripeVerifierSession(string $sessionId): ?array
    {
        if (!preg_match('/^cs_[A-Za-z0-9_]+$/', $sessionId)) {
            return null;
        }
        $data = self::stripe('GET', 'checkout/sessions/' . $sessionId);
        if (!isset($data['id'])) {
            return null;
        }
        return [
            'paye'      => ($data['payment_status'] ?? '') === 'paid',
            'ticket_id' => (int) ($data['client_reference_id'] ?? 0),
            'ref'       => (string) ($data['payment_intent'] ?? $data['id']),
        ];
    }

    private static function stripe(string $methode, string $chemin, array $champs = []): ?array
    {
        $ch = curl_init('https://api.stripe.com/v1/' . $chemin);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_USERPWD        => STRIPE_SECRET_KEY . ':',
        ]);
        if ($methode === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($champs));
        }
        $reponse = curl_exec($ch);
        $code    = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $erreur  = curl_error($ch);
        curl_close($ch);

        $data = is_string($reponse) ? json_decode($reponse, true) : null;
        if ($code < 200 || $code >= 300 || !is_array($data)) {
            error_log("Stripe error ($code): " . ($erreur ?: (string) $reponse));
            return null;
        }
        return $data;
    }
}
