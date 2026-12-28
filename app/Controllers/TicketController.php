<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Models\TicketModel;
use App\Models\TrajetModel;
use App\Services\MailService;
use App\Services\PaymentService;
use PDO;
use PDOException;

/**
 * TicketController : achat d'un ticket de bus en ligne.
 *
 * Parcours du voyageur :
 *   1) achat : pour un trajet, ou pour une de ses demandes de STOP  -> ticket "en_attente_email"
 *   2) un code à 6 chiffres est envoyé par e-mail (API Brevo)       -> il le saisit : "en_attente_paiement"
 *   3) paiement en ligne (API Stripe, ou paiement simulé en mode test) -> "payee"
 *   4) le ticket s'affiche avec un QR code
 * Contrôle : le QR code ouvre index.php?page=ticket-controle&code=… ; seuls l'admin et le chauffeur
 *   du trajet voient les informations et valident l'embarquement -> "utilisee".
 *
 * Règles métier :
 * - date du voyage : aujourd'hui à +30 jours ; aujourd'hui, le trajet (ou la station choisie) ne doit pas être passé ;
 * - 1 à 10 personnes ; prix = TICKET_PRIX_TND x personnes, moins la réduction fidélité ;
 * - réduction fidélité selon les tickets payés sur les 90 derniers jours :
 *   5 tickets => Bronze -10 %, 10 => Argent -20 %, 20 => Or -30 % (calculée à l'achat, jamais envoyée par le formulaire) ;
 * - si le trajet a un bus : places des tickets payés ce jour-là + personnes <= capacité (revérifié au paiement) ;
 * - demande de STOP : la sienne, non refusée, non passée ; un seul ticket par demande ;
 * - code e-mail : 10 minutes, 5 essais, renvoi possible après 60 secondes ; stocké haché ;
 * - embarquement : seulement un ticket payé, le jour du voyage, une seule fois.
 */
class TicketController extends Controller
{
    use UserFormTrait;   // field(), verifyCsrfToken()
    use AdminTrait;      // requireAdmin(), intFromQuery(), intFromPost(), csrfOk()

    public const STATUTS = [
        'en_attente_email'    => 'Vérification e-mail',
        'en_attente_paiement' => 'En attente de paiement',
        'payee'               => 'Payé',
        'utilisee'            => 'Utilisé',
        'annulee'             => 'Annulé',
    ];

    /** Niveaux de fidélité : [tickets payés sur 90 jours, réduction %, nom], du plus haut au plus bas. */
    public const FIDELITE = [
        [20, 30, 'Or'],
        [10, 20, 'Argent'],
        [5,  10, 'Bronze'],
    ];
    public const FIDELITE_JOURS = 90;

    private const MAX_JOURS      = 30;
    private const OTP_MINUTES    = 10;
    private const OTP_ESSAIS     = 5;
    private const OTP_DELAI_RENVOI = 60; // secondes

    protected string $title     = 'Tickets | Urbix';
    protected string $bodyClass = 'no-sidebar is-preload';

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    // =====================================================================
    // OUTILS
    // =====================================================================

    /** Voyageur connecté (compte "Utilisateur normal"), vérifié en base. */
    private function requireVoyageur(): int
    {
        AuthController::requireAuth();
        $id   = (int) $_SESSION['user_id'];
        $stmt = $this->db->prepare('SELECT type_service, role FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row || $row['role'] !== 'user' || $row['type_service'] !== 'utilisateur_normal') {
            http_response_code(403);
            exit("Accès refusé : l'achat de tickets est réservé aux voyageurs.");
        }
        return $id;
    }

    private function ticketFlash(string $type, string $message): void
    {
        $_SESSION['ticket_flash'] = ['type' => $type, 'message' => $message];
    }

    private function popTicketFlash(): ?array
    {
        $f = $_SESSION['ticket_flash'] ?? null;
        unset($_SESSION['ticket_flash']);
        return $f;
    }

    /** Adresse complète (http://hote/…) : utilisée pour le QR code et le retour de Stripe. */
    private static function urlAbsolue(string $query): string
    {
        $https  = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $hote   = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        return ($https ? 'https' : 'http') . '://' . $hote . BASE_URL . 'index.php?' . $query;
    }

    /** Requête commune : ticket + trajet + station + voyageur + bus. */
    private function selectTicket(string $where): string
    {
        return "SELECT tk.*, t.code AS trajet_code, t.nom AS trajet_nom, t.point_depart, t.point_arrivee,
                       t.heure_depart, t.heure_arrivee, s.nom AS station_nom, s.heure_passage,
                       u.nom AS voyageur_nom, u.prenom AS voyageur_prenom, u.email AS voyageur_email,
                       b.matricule AS bus_matricule,
                       CONCAT(v.prenom, ' ', v.nom) AS validateur_nom
                FROM tickets tk
                JOIN trajets t       ON t.id = tk.trajet_id
                JOIN users u         ON u.id = tk.user_id
                LEFT JOIN stations s ON s.id = tk.station_id
                LEFT JOIN buses b    ON b.id = t.bus_id
                LEFT JOIN users v    ON v.id = tk.valide_par
                WHERE $where";
    }

    /** Ticket du voyageur connecté, sinon null. */
    private function monTicket(int $ticketId, int $userId): ?TicketModel
    {
        $stmt = $this->db->prepare($this->selectTicket('tk.id = :id AND tk.user_id = :u') . ' LIMIT 1');
        $stmt->execute(['id' => $ticketId, 'u' => $userId]);
        $row = $stmt->fetch();
        return $row ? TicketModel::fromArray($row) : null;
    }

    private function trajetActif(int $id): ?TrajetModel
    {
        $stmt = $this->db->prepare("SELECT t.*, b.capacite AS bus_capacite FROM trajets t
                                    LEFT JOIN buses b ON b.id = t.bus_id
                                    WHERE t.id = :id AND t.statut = 'actif' LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? TrajetModel::fromArray($row) : null;
    }

    /** Capacité du bus du trajet (null = pas de bus affecté, pas de limite). */
    private function capaciteBus(int $trajetId): ?int
    {
        $stmt = $this->db->prepare('SELECT b.capacite FROM trajets t JOIN buses b ON b.id = t.bus_id WHERE t.id = :id');
        $stmt->execute(['id' => $trajetId]);
        $c = $stmt->fetchColumn();
        return $c === false ? null : (int) $c;
    }

    /** Places déjà vendues (tickets payés ou utilisés) pour un trajet à une date. */
    private function placesVendues(int $trajetId, string $date, int $saufTicket = 0): int
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(nb_personnes), 0) FROM tickets
             WHERE trajet_id = :t AND date_voyage = :d AND statut IN ('payee', 'utilisee') AND id <> :sauf"
        );
        $stmt->execute(['t' => $trajetId, 'd' => $date, 'sauf' => $saufTicket]);
        return (int) $stmt->fetchColumn();
    }

    /** Message d'erreur si la capacité du bus serait dépassée, sinon null. */
    private function erreurCapacite(int $trajetId, string $date, int $nb, int $saufTicket = 0): ?string
    {
        $capacite = $this->capaciteBus($trajetId);
        if ($capacite === null) {
            return null;
        }
        $vendues = $this->placesVendues($trajetId, $date, $saufTicket);
        if ($vendues + $nb > $capacite) {
            $reste = max(0, $capacite - $vendues);
            return "Plus assez de places dans le bus ce jour-là : il reste {$reste} place(s) sur {$capacite}.";
        }
        return null;
    }

    /**
     * Niveau de fidélité du voyageur, calculé en base à partir de ses tickets payés récents.
     * Retourne ['tickets' => n, 'pct' => %, 'nom' => niveau|null, 'suivant' => [seuil, pct, nom]|null, 'manque' => n].
     */
    private function fidelite(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM tickets
             WHERE user_id = :u AND statut IN ('payee', 'utilisee')
               AND paye_at >= DATE_SUB(NOW(), INTERVAL " . self::FIDELITE_JOURS . " DAY)"
        );
        $stmt->execute(['u' => $userId]);
        $n = (int) $stmt->fetchColumn();

        $niveau = null;
        $suivant = null;
        foreach (self::FIDELITE as $palier) {          // du plus haut au plus bas
            if ($n >= $palier[0]) {
                $niveau = $palier;
                break;
            }
            $suivant = $palier;                         // le dernier palier non atteint = le prochain
        }
        return [
            'tickets' => $n,
            'pct'     => $niveau[1] ?? 0,
            'nom'     => $niveau[2] ?? null,
            'suivant' => $suivant,
            'manque'  => $suivant ? $suivant[0] - $n : 0,
        ];
    }

    /** Montant après réduction, arrondi au millime. */
    private static function montantReduit(float $prixUnitaire, int $nb, int $pct): float
    {
        return round($prixUnitaire * $nb * (100 - $pct) / 100, 3);
    }

    /** Génère, enregistre (haché) et envoie un nouveau code de vérification. Retourne [ok, code en clair]. */
    private function envoyerCode(TicketModel $ticket, string $email, string $prenom): array
    {
        $code = (string) random_int(100000, 999999);

        $stmt = $this->db->prepare(
            'UPDATE tickets SET otp_hash = :h, otp_expire = DATE_ADD(NOW(), INTERVAL ' . self::OTP_MINUTES . ' MINUTE),
                                otp_essais = 0, otp_envoye_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute(['h' => password_hash($code, PASSWORD_DEFAULT), 'id' => $ticket->getId()]);

        $ok = MailService::envoyer(
            $email,
            $prenom,
            'Votre code de paiement Urbix : ' . $code,
            MailService::htmlCode($prenom, $code, $ticket->getReference(), prixDT($ticket->getMontant()))
        );
        return [$ok, $code];
    }

    // =====================================================================
    // VOYAGEUR : ACHAT
    // =====================================================================

    // index.php?page=ticket-acheter&trajet=ID   ou   &demande=ID
    public function acheterAction(): void
    {
        $userId = $this->requireVoyageur();

        $demande = null;
        $demandeId = $this->intFromQuery('demande') ?: $this->intFromPost('demande_id');
        if ($demandeId) {
            // Ticket pour une demande de STOP : tout vient de la demande, jamais du formulaire
            $stmt = $this->db->prepare(
                "SELECT d.*, s.heure_passage, s.nom AS station_nom FROM demandes_stop d
                 LEFT JOIN stations s ON s.id = d.station_id
                 WHERE d.id = :id AND d.user_id = :u LIMIT 1"
            );
            $stmt->execute(['id' => $demandeId, 'u' => $userId]);
            $demande = $stmt->fetch() ?: null;

            if (!$demande || $demande['statut'] === 'refusee' || $demande['date_trajet'] < date('Y-m-d')) {
                $_SESSION['voyageur_flash'] = ['type' => 'error', 'message' => "Cette demande de STOP ne peut pas être payée (refusée, passée ou introuvable)."];
                self::redirect('mes-demandes');
            }
            // Un seul ticket par demande : on reprend celui qui existe
            $stmt = $this->db->prepare("SELECT id, statut FROM tickets WHERE demande_id = :d AND statut <> 'annulee' LIMIT 1");
            $stmt->execute(['d' => $demandeId]);
            if ($exist = $stmt->fetch()) {
                self::redirect(in_array($exist['statut'], ['payee', 'utilisee'], true) ? 'ticket-voir' : 'ticket-email', ['id' => $exist['id']]);
            }
        }

        $trajetId = $demande ? (int) $demande['trajet_id'] : ($this->intFromQuery('trajet') ?: $this->intFromPost('trajet_id'));
        $trajet   = $this->trajetActif($trajetId);
        if (!$trajet) {
            $_SESSION['voyageur_flash'] = ['type' => 'error', 'message' => "Ce trajet n'est pas disponible."];
            self::redirect('trajets-disponibles');
        }

        $stmt = $this->db->prepare('SELECT * FROM stations WHERE trajet_id = :t ORDER BY ordre');
        $stmt->execute(['t' => $trajet->getId()]);
        $stations = array_map([\App\Models\StationModel::class, 'fromArray'], $stmt->fetchAll());

        $old = $demande
            ? ['date_voyage' => $demande['date_trajet'], 'nb_personnes' => (string) $demande['nb_personnes'], 'station_id' => (string) ($demande['station_id'] ?? '')]
            : ['date_voyage' => date('Y-m-d'), 'nb_personnes' => '1', 'station_id' => ''];
        $errors = [];
        $fidelite = $this->fidelite($userId);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$demande) {
                $old = [
                    'date_voyage'  => $this->field($_POST, 'date_voyage'),
                    'nb_personnes' => $this->field($_POST, 'nb_personnes'),
                    'station_id'   => $this->field($_POST, 'station_id'),
                ];
            }

            if (!$this->csrfOk()) {
                $errors[] = "Jeton de sécurité invalide. Veuillez réessayer.";
            } else {
                // Date
                $today = new \DateTimeImmutable('today');
                $date  = \DateTimeImmutable::createFromFormat('!Y-m-d', $old['date_voyage']);
                $station = null;
                foreach ($stations as $s) {
                    if ((string) $s->getId() === $old['station_id']) {
                        $station = $s;
                    }
                }
                if (!$date || $date->format('Y-m-d') !== $old['date_voyage']) {
                    $errors['date_voyage'] = "Choisissez la date du voyage.";
                } elseif ($date < $today || $date > $today->modify('+' . self::MAX_JOURS . ' days')) {
                    $errors['date_voyage'] = "La date doit être entre aujourd'hui et dans " . self::MAX_JOURS . " jours.";
                } elseif ($date == $today) {
                    $heureLimite = $station ? $station->getHeurePassage() : $trajet->getHeureArrivee();
                    if ($heureLimite <= date('H:i')) {
                        $errors['date_voyage'] = "Le bus est déjà passé aujourd'hui ({$heureLimite}). Choisissez une autre date.";
                    }
                }
                // Personnes
                if (!ctype_digit($old['nb_personnes']) || (int) $old['nb_personnes'] < 1 || (int) $old['nb_personnes'] > 10) {
                    $errors['nb_personnes'] = "De 1 à 10 personnes.";
                }
                // Station : facultative, mais du bon trajet
                if ($old['station_id'] !== '' && !$station) {
                    $errors['station_id'] = "Choisissez une station de ce trajet.";
                }
                // Capacité du bus
                if (!$errors && ($msg = $this->erreurCapacite((int) $trajet->getId(), $old['date_voyage'], (int) $old['nb_personnes']))) {
                    $errors['nb_personnes'] = $msg;
                }
            }

            if (!$errors) {
                $ticket = new TicketModel();
                $ticket->setReference('TK-' . strtoupper(bin2hex(random_bytes(4))));
                $ticket->setCodeControle(bin2hex(random_bytes(16)));
                $ticket->setUserId($userId);
                $ticket->setTrajetId((int) $trajet->getId());
                $ticket->setDemandeId($demande ? (int) $demande['id'] : null);
                $ticket->setStationId($old['station_id'] !== '' ? (int) $old['station_id'] : null);
                $ticket->setDateVoyage($old['date_voyage']);
                $ticket->setNbPersonnes((int) $old['nb_personnes']);
                $ticket->setPrixUnitaire((float) TICKET_PRIX_TND);
                $ticket->setReductionPct($fidelite['pct']);        // calculée en base, jamais lue dans le formulaire
                $ticket->setMontant(self::montantReduit($ticket->getPrixUnitaire(), $ticket->getNbPersonnes(), $ticket->getReductionPct()));

                try {
                    $stmt = $this->db->prepare(
                        'INSERT INTO tickets (reference, code_controle, user_id, trajet_id, demande_id, station_id,
                                              date_voyage, nb_personnes, prix_unitaire, reduction_pct, montant)
                         VALUES (:ref, :code, :u, :t, :d, :s, :date, :nb, :pu, :r, :m)'
                    );
                    $stmt->execute([
                        'ref' => $ticket->getReference(), 'code' => $ticket->getCodeControle(),
                        'u' => $ticket->getUserId(), 't' => $ticket->getTrajetId(), 'd' => $ticket->getDemandeId(),
                        's' => $ticket->getStationId(), 'date' => $ticket->getDateVoyage(),
                        'nb' => $ticket->getNbPersonnes(), 'pu' => $ticket->getPrixUnitaire(),
                        'r' => $ticket->getReductionPct(), 'm' => $ticket->getMontant(),
                    ]);
                    $ticket->setId((int) $this->db->lastInsertId());
                } catch (PDOException $e) {
                    error_log('Ticket insert error: ' . $e->getMessage());
                    $errors[] = "Une erreur est survenue. Veuillez réessayer.";
                }

                if (!$errors) {
                    $stmt = $this->db->prepare('SELECT email, prenom FROM users WHERE id = :id');
                    $stmt->execute(['id' => $userId]);
                    $u = $stmt->fetch();
                    [$ok, $code] = $this->envoyerCode($ticket, $u['email'], $u['prenom']);
                    $this->apresEnvoi($ok, $code, $u['email']);
                    self::redirect('ticket-email', ['id' => $ticket->getId()]);
                }
            }
        }

        $this->page  = 'ticket-acheter';
        $this->title = 'Acheter un ticket | Urbix';
        $this->render('ticket_acheter', [
            'trajet'   => $trajet,
            'stations' => $stations,
            'demande'  => $demande,
            'old'      => $old,
            'errors'   => $errors,
            'prix'     => (float) TICKET_PRIX_TND,
            'fidelite' => $fidelite,
            'extraJs'  => ['assets/js/ticket.js'],
        ]);
    }

    /** Message affiché après l'envoi d'un code (en mode test, le code est montré à l'écran). */
    private function apresEnvoi(bool $ok, string $code, string $email): void
    {
        if (!$ok && !MailService::modeTest() && !MailService::configure()) {
            $this->ticketFlash('error', "Le service e-mail n'est pas configuré : renseignez SMTP_USER et SMTP_PASS (Gmail) dans config.local.php.");
        } elseif (!$ok) {
            $this->ticketFlash('error', "L'e-mail n'a pas pu être envoyé. Cliquez sur « Renvoyer le code ».");
        } elseif (MailService::modeTest()) {
            $this->ticketFlash('test', "MODE TEST (aucune clé e-mail configurée) — votre code est : {$code}");
        } else {
            $this->ticketFlash('success', "Un code à 6 chiffres a été envoyé à {$email}.");
        }
    }

    // index.php?page=ticket-email&id=…   (GET : formulaire ; POST : vérifier le code)
    public function emailAction(): void
    {
        $userId = $this->requireVoyageur();
        $ticket = $this->monTicket($this->intFromQuery('id'), $userId);
        if (!$ticket) {
            self::redirect('mes-tickets');
        }
        if ($ticket->getStatut() === 'en_attente_paiement') {
            self::redirect('ticket-paiement', ['id' => $ticket->getId()]);
        }
        if ($ticket->getStatut() !== 'en_attente_email') {
            self::redirect('ticket-voir', ['id' => $ticket->getId()]);
        }

        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $code = preg_replace('/\s/', '', $this->field($_POST, 'code'));

            if (!$this->csrfOk()) {
                $errors['code'] = "Jeton de sécurité invalide. Veuillez réessayer.";
            } elseif (!preg_match('/^\d{6}$/', $code)) {
                $errors['code'] = "Le code contient 6 chiffres.";
            } elseif ($ticket->getOtpHash() === null || $ticket->getOtpExpire() < date('Y-m-d H:i:s')) {
                $errors['code'] = "Ce code a expiré. Demandez un nouveau code.";
            } elseif ($ticket->getOtpEssais() >= self::OTP_ESSAIS) {
                $errors['code'] = "Trop d'essais. Demandez un nouveau code.";
            } elseif (!password_verify($code, $ticket->getOtpHash())) {
                $this->db->prepare('UPDATE tickets SET otp_essais = otp_essais + 1 WHERE id = :id')->execute(['id' => $ticket->getId()]);
                $reste = self::OTP_ESSAIS - $ticket->getOtpEssais() - 1;
                $errors['code'] = "Code incorrect. Il vous reste {$reste} essai(s).";
            } else {
                $stmt = $this->db->prepare(
                    "UPDATE tickets SET statut = 'en_attente_paiement', otp_hash = NULL, otp_expire = NULL
                     WHERE id = :id AND statut = 'en_attente_email'"
                );
                $stmt->execute(['id' => $ticket->getId()]);
                $this->ticketFlash('success', "E-mail vérifié. Vous pouvez payer votre ticket.");
                self::redirect('ticket-paiement', ['id' => $ticket->getId()]);
            }
        }

        $this->page  = 'ticket-email';
        $this->title = 'Vérification e-mail | Urbix';
        $this->render('ticket_email', [
            'ticket'  => $ticket,
            'errors'  => $errors,
            'flash'   => $this->popTicketFlash(),
            'extraJs' => ['assets/js/ticket.js'],
        ]);
    }

    // index.php?page=ticket-email-renvoyer   (POST : id)
    public function renvoyerAction(): void
    {
        $userId = $this->requireVoyageur();
        $ticket = $this->monTicket($this->intFromPost('id'), $userId);
        if (!$ticket || $ticket->getStatut() !== 'en_attente_email' || !$this->csrfOk()) {
            self::redirect('mes-tickets');
        }
        if ($ticket->getOtpEnvoyeAt() && strtotime($ticket->getOtpEnvoyeAt()) > time() - self::OTP_DELAI_RENVOI) {
            $this->ticketFlash('error', "Patientez une minute avant de demander un nouveau code.");
        } else {
            [$ok, $code] = $this->envoyerCode($ticket, (string) $ticket->getVoyageurEmail(), (string) $ticket->getVoyageurPrenom());
            $this->apresEnvoi($ok, $code, (string) $ticket->getVoyageurEmail());
        }
        self::redirect('ticket-email', ['id' => $ticket->getId()]);
    }

    // =====================================================================
    // VOYAGEUR : PAIEMENT
    // =====================================================================

    /** Passe le ticket à "payé" (une seule fois, capacité revérifiée). Retourne une erreur ou null. */
    private function marquerPaye(TicketModel $ticket, string $mode, string $ref): ?string
    {
        try {
            $this->db->beginTransaction();
            // Verrou sur le trajet : deux paiements simultanés ne dépassent pas la capacité
            $this->db->prepare('SELECT id FROM trajets WHERE id = :id FOR UPDATE')->execute(['id' => $ticket->getTrajetId()]);

            if ($msg = $this->erreurCapacite($ticket->getTrajetId(), $ticket->getDateVoyage(), $ticket->getNbPersonnes(), (int) $ticket->getId())) {
                $this->db->rollBack();
                return $msg;
            }
            $stmt = $this->db->prepare(
                "UPDATE tickets SET statut = 'payee', paiement_mode = :mode, paiement_ref = :ref, paye_at = NOW()
                 WHERE id = :id AND statut = 'en_attente_paiement'"
            );
            $stmt->execute(['mode' => $mode, 'ref' => mb_substr($ref, 0, 120), 'id' => $ticket->getId()]);
            $this->db->commit();
            return null;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Ticket paiement error: ' . $e->getMessage());
            return "Une erreur est survenue. Veuillez réessayer.";
        }
    }

    // index.php?page=ticket-paiement&id=…   (GET : page ; POST : paiement simulé)
    public function paiementAction(): void
    {
        $userId = $this->requireVoyageur();
        $ticket = $this->monTicket($this->intFromQuery('id'), $userId);
        if (!$ticket) {
            self::redirect('mes-tickets');
        }
        if ($ticket->getStatut() === 'en_attente_email') {
            self::redirect('ticket-email', ['id' => $ticket->getId()]);
        }
        if ($ticket->getStatut() !== 'en_attente_paiement') {
            self::redirect('ticket-voir', ['id' => $ticket->getId()]);
        }

        $errors = [];
        $old = ['titulaire' => trim(($ticket->getVoyageurPrenom() ?? '') . ' ' . ($ticket->getVoyageurNom() ?? ''))];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && PaymentService::mode() === 'simulation') {
            $old['titulaire'] = $this->field($_POST, 'titulaire');
            if (!$this->csrfOk()) {
                $errors[] = "Jeton de sécurité invalide. Veuillez réessayer.";
            } else {
                [$errors, $numero] = PaymentService::validerCarte($_POST);
                if (!$errors && $numero === PaymentService::CARTE_REFUSEE) {
                    $errors[] = "Paiement refusé par la banque (carte de test refusée). Essayez une autre carte.";
                }
                if (!$errors) {
                    $ref = 'SIM-' . strtoupper(bin2hex(random_bytes(4))) . '-' . substr($numero, -4);
                    if ($msg = $this->marquerPaye($ticket, 'simulation', $ref)) {
                        $errors[] = $msg;
                    } else {
                        $this->ticketFlash('success', "Paiement accepté ! Voici votre ticket.");
                        self::redirect('ticket-voir', ['id' => $ticket->getId()]);
                    }
                }
            }
        }

        $this->page  = 'ticket-paiement';
        $this->title = 'Paiement | Urbix';
        $this->render('ticket_paiement', [
            'ticket'  => $ticket,
            'errors'  => $errors,
            'old'     => $old,
            'mode'    => PaymentService::mode(),
            'stripeOk'=> PaymentService::stripeConfigure(),
            'euros'   => PaymentService::centimesEuro($ticket->getMontant()) / 100,
            'flash'   => $this->popTicketFlash(),
            'extraJs' => ['assets/js/ticket.js'],
        ]);
    }

    // index.php?page=ticket-stripe   (POST : id) -> redirection vers la page de paiement Stripe
    public function stripeAction(): void
    {
        $userId = $this->requireVoyageur();
        $ticket = $this->monTicket($this->intFromPost('id'), $userId);
        if (!$ticket || $ticket->getStatut() !== 'en_attente_paiement' || PaymentService::mode() !== 'stripe' || !$this->csrfOk()) {
            self::redirect('mes-tickets');
        }
        if (!PaymentService::stripeConfigure()) {
            $this->ticketFlash('error', "Paiement non configuré : mettez une clé Stripe de TEST (sk_test_…) dans config.php.");
            self::redirect('ticket-paiement', ['id' => $ticket->getId()]);
        }

        $session = PaymentService::stripeCreerSession(
            'Ticket bus ' . $ticket->getTrajetCode() . ' — ' . $ticket->getReference() . ' (' . $ticket->getNbPersonnes() . ' pers.)',
            $ticket->getMontant(),
            (string) $ticket->getVoyageurEmail(),
            (int) $ticket->getId(),
            self::urlAbsolue('page=ticket-stripe-retour&session_id={CHECKOUT_SESSION_ID}'),
            self::urlAbsolue('page=ticket-paiement&id=' . $ticket->getId())
        );
        if (!$session) {
            $this->ticketFlash('error', "Le service de paiement Stripe ne répond pas. Réessayez dans un instant.");
            self::redirect('ticket-paiement', ['id' => $ticket->getId()]);
        }
        header('Location: ' . $session['url']);
        exit;
    }

    // index.php?page=ticket-stripe-retour&session_id=…   (retour de Stripe après paiement)
    public function stripeRetourAction(): void
    {
        $userId = $this->requireVoyageur();
        $sessionId = isset($_GET['session_id']) && is_string($_GET['session_id']) ? $_GET['session_id'] : '';
        $resultat  = PaymentService::stripeVerifierSession($sessionId); // on redemande à Stripe : l'URL seule ne prouve rien

        $ticket = $resultat ? $this->monTicket($resultat['ticket_id'], $userId) : null;
        if (!$ticket) {
            $this->ticketFlash('error', "Paiement introuvable.");
            self::redirect('mes-tickets');
        }
        if (!$resultat['paye']) {
            $this->ticketFlash('error', "Le paiement n'a pas été confirmé par Stripe.");
            self::redirect('ticket-paiement', ['id' => $ticket->getId()]);
        }
        if ($ticket->getStatut() === 'en_attente_paiement' && ($msg = $this->marquerPaye($ticket, 'stripe', $resultat['ref']))) {
            $this->ticketFlash('error', $msg . ' Contactez le support pour le remboursement (réf. ' . $resultat['ref'] . ').');
            self::redirect('mes-tickets');
        }
        $this->ticketFlash('success', "Paiement Stripe accepté ! Voici votre ticket.");
        self::redirect('ticket-voir', ['id' => $ticket->getId()]);
    }

    // index.php?page=ticket-annuler   (POST : id) — seulement avant le paiement
    public function annulerAction(): void
    {
        $userId = $this->requireVoyageur();
        if ($this->csrfOk()) {
            $stmt = $this->db->prepare(
                "UPDATE tickets SET statut = 'annulee', demande_id = NULL, otp_hash = NULL
                 WHERE id = :id AND user_id = :u AND statut IN ('en_attente_email', 'en_attente_paiement')"
            );
            $stmt->execute(['id' => $this->intFromPost('id'), 'u' => $userId]);
            $this->ticketFlash($stmt->rowCount() ? 'success' : 'error',
                $stmt->rowCount() ? "Achat annulé." : "Ce ticket ne peut plus être annulé (déjà payé).");
        }
        self::redirect('mes-tickets');
    }

    // =====================================================================
    // VOYAGEUR : MES TICKETS + TICKET (QR CODE)
    // =====================================================================

    // index.php?page=mes-tickets
    public function mesTicketsAction(): void
    {
        $userId = $this->requireVoyageur();
        $stmt = $this->db->prepare($this->selectTicket("tk.user_id = :u AND tk.statut <> 'annulee'")
            . ' ORDER BY tk.date_voyage DESC, tk.created_at DESC');
        $stmt->execute(['u' => $userId]);

        $this->page  = 'mes-tickets';
        $this->title = 'Mes tickets | Urbix';
        $this->render('voyageur_tickets', [
            'tickets'  => array_map([TicketModel::class, 'fromArray'], $stmt->fetchAll()),
            'fidelite' => $this->fidelite($userId),
            'statuts' => self::STATUTS,
            'flash'   => $this->popTicketFlash(),
        ]);
    }

    // index.php?page=ticket-voir&id=…
    public function voirAction(): void
    {
        $userId = $this->requireVoyageur();
        $ticket = $this->monTicket($this->intFromQuery('id'), $userId);
        if (!$ticket) {
            self::redirect('mes-tickets');
        }
        if (!in_array($ticket->getStatut(), ['payee', 'utilisee'], true)) {
            self::redirect('ticket-paiement', ['id' => $ticket->getId()]);
        }

        $this->page  = 'mes-tickets';
        $this->title = 'Ticket ' . $ticket->getReference() . ' | Urbix';
        $this->render('ticket_voir', [
            'ticket'  => $ticket,
            'statuts' => self::STATUTS,
            'urlQr'   => self::urlAbsolue('page=ticket-controle&code=' . $ticket->getCodeControle()),
            'flash'   => $this->popTicketFlash(),
            'extraJs' => ['assets/js/vendor/qrcode.js', 'assets/js/ticket.js'],
        ]);
    }

    // =====================================================================
    // CONTRÔLE (QR CODE) : ADMIN OU CHAUFFEUR DU TRAJET
    // =====================================================================

    /**
     * Ticket désigné par le code du QR, si l'utilisateur connecté a le droit de le contrôler.
     * Retourne [ticket, role ('admin' | 'chauffeur')] ; 403 sinon.
     */
    private function ticketControlable(string $code): array
    {
        AuthController::requireAuth();
        $userId = (int) $_SESSION['user_id'];

        $stmt = $this->db->prepare('SELECT role, type_service FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $userId]);
        $u = $stmt->fetch();

        $ticket = null;
        if (preg_match('/^[a-f0-9]{32}$/', $code)) {
            $stmt = $this->db->prepare($this->selectTicket('tk.code_controle = :c') . ' LIMIT 1');
            $stmt->execute(['c' => $code]);
            $row = $stmt->fetch();
            $ticket = $row ? TicketModel::fromArray($row) : null;
        }

        if ($u && $u['role'] === 'admin') {
            $role = 'admin';
        } elseif ($u && $u['type_service'] === 'chauffeur_bus' && $ticket) {
            $stmt = $this->db->prepare('SELECT chauffeur_id FROM trajets WHERE id = :id');
            $stmt->execute(['id' => $ticket->getTrajetId()]);
            if ((int) $stmt->fetchColumn() !== $userId) {
                http_response_code(403);
                exit("Accès refusé : ce ticket concerne un trajet qui ne vous est pas attribué.");
            }
            $role = 'chauffeur';
        } else {
            http_response_code(403);
            exit("Accès refusé : seuls l'administrateur et le chauffeur du trajet peuvent contrôler un ticket.");
        }

        if (!$ticket) {
            http_response_code(404);
            exit("Ticket introuvable : QR code invalide.");
        }
        return [$ticket, $role];
    }

    /** Verdict du contrôle : [classe, titre, détail, embarquement possible ?] */
    private function verdict(TicketModel $t): array
    {
        $today = date('Y-m-d');
        if ($t->getStatut() === 'utilisee') {
            return ['refus', 'Déjà utilisé', 'Validé le ' . date('d/m/Y à H:i', strtotime((string) $t->getUtiliseAt()))
                . ($t->getValidateurNom() ? ' par ' . $t->getValidateurNom() : '') . '.', false];
        }
        if ($t->getStatut() !== 'payee') {
            return ['refus', 'Non payé', "Ce ticket n'a pas été payé : il n'est pas valable.", false];
        }
        if ($t->getDateVoyage() < $today) {
            return ['refus', 'Expiré', 'Ticket prévu pour le ' . date('d/m/Y', strtotime($t->getDateVoyage())) . '.', false];
        }
        if ($t->getDateVoyage() > $today) {
            return ['attente', 'Valable plus tard', 'Ticket prévu pour le ' . date('d/m/Y', strtotime($t->getDateVoyage())) . ' : pas encore utilisable.', false];
        }
        return ['ok', 'Ticket valable', "Payé, prévu aujourd'hui et pas encore utilisé.", true];
    }

    // index.php?page=ticket-controle&code=…   (adresse contenue dans le QR code)
    public function controleAction(): void
    {
        $code = isset($_GET['code']) && is_string($_GET['code']) ? $_GET['code'] : '';
        [$ticket, $role] = $this->ticketControlable($code);

        $this->page  = 'ticket-controle';
        $this->title = 'Contrôle du ticket | Urbix';
        $this->render('ticket_controle', [
            'ticket'  => $ticket,
            'role'    => $role,
            'verdict' => $this->verdict($ticket),
            'statuts' => self::STATUTS,
            'flash'   => $this->popTicketFlash(),
        ]);
    }

    // index.php?page=ticket-valider   (POST : code) — embarquement
    public function validerAction(): void
    {
        $code = isset($_POST['code']) && is_string($_POST['code']) ? $_POST['code'] : '';
        [$ticket] = $this->ticketControlable($code);

        if (!$this->csrfOk()) {
            $this->ticketFlash('error', "Jeton de sécurité invalide. Veuillez réessayer.");
        } else {
            // Mise à jour atomique : un ticket ne peut être validé qu'une seule fois
            $stmt = $this->db->prepare(
                "UPDATE tickets SET statut = 'utilisee', utilise_at = NOW(), valide_par = :v
                 WHERE id = :id AND statut = 'payee' AND date_voyage = CURDATE()"
            );
            $stmt->execute(['v' => (int) $_SESSION['user_id'], 'id' => $ticket->getId()]);
            $this->ticketFlash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount()
                ? "Embarquement validé : bon voyage à {$ticket->getVoyageurPrenom()} !"
                : "Ce ticket ne peut pas être validé.");
        }
        self::redirect('ticket-controle', ['code' => $ticket->getCodeControle()]);
    }

    // =====================================================================
    // LISTES : ADMIN ET CHAUFFEUR
    // =====================================================================

    // index.php?page=admin-tickets[&statut=…&date=AAAA-MM-JJ]
    public function adminIndexAction(): void
    {
        $this->requireAdmin();

        $statut = isset($_GET['statut']) && is_string($_GET['statut']) && array_key_exists($_GET['statut'], self::STATUTS) ? $_GET['statut'] : '';
        $date   = isset($_GET['date']) && is_string($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date']) ? $_GET['date'] : '';

        $where = ['1 = 1'];
        $params = [];
        if ($statut !== '') {
            $where[] = 'tk.statut = :statut';
            $params['statut'] = $statut;
        }
        if ($date !== '') {
            $where[] = 'tk.date_voyage = :date';
            $params['date'] = $date;
        }
        $stmt = $this->db->prepare($this->selectTicket(implode(' AND ', $where)) . ' ORDER BY tk.created_at DESC');
        $stmt->execute($params);
        $tickets = array_map([TicketModel::class, 'fromArray'], $stmt->fetchAll());

        $stats = $this->db->query(
            "SELECT COUNT(*) AS vendus, COALESCE(SUM(montant), 0) AS recette, COALESCE(SUM(nb_personnes), 0) AS voyageurs,
                    COALESCE(SUM(statut = 'utilisee'), 0) AS utilises
             FROM tickets WHERE statut IN ('payee', 'utilisee')"
        )->fetch();

        $this->page = 'admin-tickets';
        $this->title = 'Tickets | Backoffice';
        $this->render('admin_tickets', [
            'tickets' => $tickets,
            'statuts' => self::STATUTS,
            'statut'  => $statut,
            'date'    => $date,
            'stats'   => $stats,
            'extraJs' => ['assets/js/vendor/jsQR.js', 'assets/js/ticket-scanner.js'],
        ], 'layout_admin');
    }

    // index.php?page=tickets-chauffeur   (tickets payés sur MES trajets, à partir d'aujourd'hui)
    public function chauffeurAction(): void
    {
        AuthController::requireAuth();
        $driverId = (int) $_SESSION['user_id'];
        $stmt = $this->db->prepare('SELECT type_service FROM users WHERE id = :id');
        $stmt->execute(['id' => $driverId]);
        if ($stmt->fetchColumn() !== 'chauffeur_bus') {
            http_response_code(403);
            exit("Accès refusé : cet espace est réservé aux chauffeurs de bus.");
        }

        $stmt = $this->db->prepare($this->selectTicket(
            "t.chauffeur_id = :cid AND tk.statut IN ('payee', 'utilisee') AND tk.date_voyage >= CURDATE()"
        ) . ' ORDER BY tk.date_voyage, t.heure_depart, tk.statut');
        $stmt->execute(['cid' => $driverId]);

        $this->page  = 'tickets-chauffeur';
        $this->title = 'Tickets de mes trajets | Urbix';
        $this->render('driver_tickets', [
            'tickets' => array_map([TicketModel::class, 'fromArray'], $stmt->fetchAll()),
            'statuts' => self::STATUTS,
            'extraJs' => ['assets/js/vendor/jsQR.js', 'assets/js/ticket-scanner.js'],
        ]);
    }
}
