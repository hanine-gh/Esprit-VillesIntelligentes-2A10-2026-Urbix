<?php
declare(strict_types=1);

namespace App\Services;

use App\Config\Database;
use PDO;
use PDOException;

/**
 * LouageBilletService : billets électroniques du module Louage (repris du module Louage de l'équipe).
 * - un billet (code unique + QR code) est créé quand la réservation est confirmée ;
 * - le billet est un PDF A5 (FPDF) avec son QR code, téléchargeable ou envoyé par e-mail (MailService) ;
 * - au contrôle, un billet est accepté une seule fois, de 12 h avant à 6 h après le départ.
 * Le client est le compte du site (table users) : plus de comptes séparés pour le louage.
 */
class LouageBilletService
{
    private const HEURES_AVANT = 12;   // billet accepté 12 h avant le départ...
    private const HEURES_APRES = 6;    // ...et jusqu'à 6 h après
    private const DELAI_ENVOI  = 120;  // secondes minimum entre deux envois du même billet

    private const SELECT = "
        SELECT b.id AS billet_id, b.code, b.utilise_at, b.envoye_at,
               res.id AS reservation_id, res.user_id, res.passager, res.places, res.statut,
               CONCAT(u.prenom, ' ', u.nom) AS nom_complet, u.email,
               h.depart_at, r.prix,
               d.ville AS depart, d.nom AS station, a.ville AS arrivee,
               v.immatriculation, c.nom AS chauffeur
        FROM louage_reservations res
        JOIN louage_horaires h ON h.id = res.horaire_id
        JOIN louage_routes   r ON r.id = h.route_id
        JOIN louage_stations d ON d.id = r.station_depart_id
        JOIN louage_stations a ON a.id = r.station_arrivee_id
        LEFT JOIN louage_billets    b ON b.reservation_id = res.id
        LEFT JOIN users             u ON u.id = res.user_id
        LEFT JOIN louage_vehicules  v ON v.id = h.vehicule_id
        LEFT JOIN louage_chauffeurs c ON c.id = v.chauffeur_id
    ";

    public const TABLE_ABSENTE = "Les billets ne sont pas encore installés : importez database/louage_billets.sql dans phpMyAdmin.";

    private static function db(): PDO
    {
        return Database::getConnection();
    }

    /**
     * Billet d'une réservation CONFIRMÉE (créé à la première demande), ou null.
     * Si $userId est donné, la réservation doit appartenir à cet utilisateur.
     */
    public static function pourReservation(int $reservationId, ?int $userId = null): ?array
    {
        $b = self::un(' WHERE res.id = ?', $reservationId);
        if ($b === null || $b['statut'] !== 'Confirmed' || ($userId !== null && (int) $b['user_id'] !== $userId)) {
            return null;
        }
        if ($b['code'] === null) {
            // INSERT IGNORE + clé unique : deux demandes simultanées donnent un seul billet
            self::db()->prepare('INSERT IGNORE INTO louage_billets (reservation_id, code) VALUES (?, ?)')
                ->execute([$reservationId, self::nouveauCode()]);
            $b = self::un(' WHERE res.id = ?', $reservationId);
        }
        return $b;
    }

    /** Contenu du fichier PDF du billet. */
    public static function pdf(array $b): string
    {
        return LouageBilletPdf::dessiner($b);
    }

    /** Envoie le PDF au navigateur puis arrête le script. */
    public static function telecharger(array $b): void
    {
        $pdf = self::pdf($b);
        header_remove('Content-Security-Policy');   // le lecteur PDF du navigateur doit pouvoir s'afficher
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="billet-' . $b['code'] . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, no-store');
        echo $pdf;
        exit;
    }

    /** Envoie le billet (PDF joint) à l'e-mail du compte. Renvoie le message à afficher. */
    public static function envoyerParEmail(array $b): string
    {
        if (empty($b['email'])) {
            return "Le billet est créé, mais la réservation n'est liée à aucun compte : pas d'adresse e-mail.";
        }
        if ($b['envoye_at'] !== null && time() - strtotime((string) $b['envoye_at']) < self::DELAI_ENVOI) {
            return "Le billet vient déjà d'être envoyé. Attendez 2 minutes avant de le renvoyer.";
        }

        $e      = fn ($t) => htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8');
        $trajet = $b['depart'] . ' → ' . $b['arrivee'];
        $date   = date('d/m/Y à H:i', strtotime((string) $b['depart_at']));
        $html   = '<div style="font-family:Arial,sans-serif;color:#23283f;max-width:520px">'
                . '<h2 style="color:#3b53a8">Votre réservation de louage est confirmée</h2>'
                . '<p>Bonjour ' . $e($b['nom_complet']) . ',</p>'
                . '<p>Votre billet est joint à cet e-mail (PDF). Présentez son QR code avant de monter.</p>'
                . '<ul><li>Trajet : <strong>' . $e($trajet) . '</strong></li>'
                . '<li>Départ : <strong>' . $e($date) . '</strong></li>'
                . '<li>Passager : ' . $e($b['passager']) . ' (' . (int) $b['places'] . ' place(s))</li>'
                . '<li>Code du billet : ' . $e($b['code']) . '</li></ul>'
                . "<p>Bon voyage,<br>L'équipe Urbix</p></div>";

        $ok = MailService::envoyer((string) $b['email'], (string) $b['nom_complet'], 'Votre billet de louage Urbix : ' . $trajet, $html,
            ['nom' => 'billet-' . $b['code'] . '.pdf', 'contenu' => self::pdf($b), 'type' => 'application/pdf']);

        if (!$ok) {
            return "Le billet est créé, mais l'e-mail n'a pas pu être envoyé (vérifiez la configuration e-mail).";
        }
        self::db()->prepare('UPDATE louage_billets SET envoye_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s'), $b['billet_id']]);
        return MailService::modeTest()
            ? 'Billet créé (mode test : aucun e-mail réellement envoyé).'
            : 'Billet envoyé à ' . $b['email'] . '.';
    }

    /** Contrôle d'un billet scanné : ['ok' => bool, 'message' => string, 'billet' => ?array] */
    public static function valider(string $code): array
    {
        $code = strtoupper(trim($code));
        $b    = preg_match('/^URB(-[A-Z2-9]{4}){3}$/', $code) ? self::un(' WHERE b.code = ?', $code) : null;
        $refus = fn (string $m) => ['ok' => false, 'message' => $m, 'billet' => $b];

        if ($b === null) {
            return $refus('Billet inconnu.');
        }
        if ($b['utilise_at'] !== null) {
            return $refus('Billet déjà utilisé le ' . date('d/m/Y à H:i', strtotime((string) $b['utilise_at'])) . '.');
        }
        if ($b['statut'] !== 'Confirmed') {
            return $refus("La réservation de ce billet n'est plus confirmée.");
        }
        $depart = strtotime((string) $b['depart_at']);
        if (time() < $depart - self::HEURES_AVANT * 3600) {
            return $refus('Trop tôt : ce billet est valable pour le départ du ' . date('d/m/Y à H:i', $depart) . '.');
        }
        if (time() > $depart + self::HEURES_APRES * 3600) {
            return $refus('Billet expiré : le départ était le ' . date('d/m/Y à H:i', $depart) . '.');
        }
        // « utilise_at IS NULL » : deux scans en même temps ne passent pas tous les deux
        // heure de PHP (même fuseau que l'heure de départ affichée)
        $stmt = self::db()->prepare('UPDATE louage_billets SET utilise_at = ? WHERE id = ? AND utilise_at IS NULL');
        $stmt->execute([date('Y-m-d H:i:s'), $b['billet_id']]);
        if ($stmt->rowCount() === 0) {
            return $refus('Billet déjà utilisé.');
        }
        return ['ok' => true, 'message' => 'Billet valide : le passager peut monter.', 'billet' => $b];
    }

    /** Vrai si l'erreur vient de la table louage_billets absente (fichier SQL pas encore importé). */
    public static function tableAbsente(PDOException $e): bool
    {
        return ($e->errorInfo[1] ?? 0) === 1146;
    }

    private static function un(string $where, $param): ?array
    {
        $stmt = self::db()->prepare(self::SELECT . $where . ' LIMIT 1');
        $stmt->execute([$param]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** Code imprévisible, sans caractères ambigus (0/O, 1/I) : URB-XXXX-XXXX-XXXX */
    private static function nouveauCode(): string
    {
        $lettres = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = 'URB';
        for ($i = 0; $i < 12; $i++) {
            $code .= ($i % 4 === 0 ? '-' : '') . $lettres[random_int(0, 31)];
        }
        return $code;
    }
}
