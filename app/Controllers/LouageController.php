<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Models\LouageHoraireModel;
use App\Models\LouageReservationModel;
use App\Services\LouageBilletService;
use PDO;
use PDOException;

/**
 * LouageController : module Louage — frontoffice.
 * Recherche, résultats, détails et stations : consultation libre.
 * Réservation, suivi, mes réservations : utilisateur connecté (table users).
 */
class LouageController extends Controller
{
    use UserFormTrait;
    use FrontTrait;
    use LouageTrait;

    protected string $bodyClass = 'no-sidebar is-preload';

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    // index.php?page=louage-recherche
    public function rechercheAction(): void
    {
        $this->page  = 'louage-recherche';
        $this->title = 'Rechercher un louage | Urbix';
        $this->render('louage_recherche', ['villes' => $this->getLouageVilles()]);
    }

    // index.php?page=louage-resultats
    public function resultatsAction(): void
    {
        $this->page  = 'louage-resultats';
        $this->title = 'Résultats | Urbix';

        $recherche = [
            'departure'   => trim((string) ($_GET['departure'] ?? '')),
            'destination' => trim((string) ($_GET['destination'] ?? '')),
            'date'        => (string) ($_GET['date'] ?? ''),
            'seats'       => (int) ($_GET['seats'] ?? 1),
        ];
        $villes = $this->getLouageVilles();
        $erreurs = [];
        if (!in_array($recherche['departure'], $villes, true) || !in_array($recherche['destination'], $villes, true)) {
            $erreurs[] = 'Choisissez un départ et une destination.';
        } elseif ($recherche['departure'] === $recherche['destination']) {
            $erreurs[] = 'La destination doit être différente du départ.';
        }
        if (!self::isDate($recherche['date'])) {
            $erreurs[] = 'Choisissez une date de voyage valide.';
        }
        if ($recherche['seats'] < 1 || $recherche['seats'] > 8) {
            $erreurs[] = 'Nombre de passagers : 1 à 8.';
        }

        $resultats = [];
        if (!$erreurs) {
            $stmt = $this->db->prepare(self::sqlLouageHoraires() .
                " WHERE sd.ville = :dep AND sa.ville = :arr AND DATE(h.depart_at) = :date AND h.depart_at >= NOW()
                    AND v.id IS NOT NULL AND v.statut <> 'Unavailable'
                  ORDER BY h.depart_at");
            $stmt->execute(['dep' => $recherche['departure'], 'arr' => $recherche['destination'], 'date' => $recherche['date']]);
            foreach ($stmt->fetchAll() as $row) {
                $h = LouageHoraireModel::fromArray($row);
                if ($h->getPlacesLibres() >= $recherche['seats']) {
                    $resultats[] = $h;
                }
            }
        }

        $this->render('louage_resultats', ['recherche' => $recherche, 'erreurs' => $erreurs, 'resultats' => $resultats]);
    }

    // index.php?page=louage-details&id=...
    public function detailsAction(): void
    {
        $this->page  = 'louage-details';
        $this->title = 'Détails du louage | Urbix';
        $this->render('louage_details', ['horaire' => $this->findLouageHoraire((int) ($_GET['id'] ?? 0))]);
    }

    // index.php?page=louage-reservation[&schedule=...]
    public function reservationAction(): void
    {
        $userId = $this->requireUserId();
        $this->page  = 'louage-reservation';
        $this->title = 'Réservation | Urbix';

        $moi = $this->currentUserInfo();
        $erreurs = [];
        $form = ['trip' => (int) ($_GET['schedule'] ?? 0), 'passenger' => $moi['nom'], 'phone' => $moi['telephone'], 'number_seats' => '1'];

        if ($this->isPost()) {
            $form = [
                'trip'         => (int) ($_POST['trip'] ?? 0),
                'passenger'    => trim((string) ($_POST['passenger'] ?? '')),
                'phone'        => trim((string) ($_POST['phone'] ?? '')),
                'number_seats' => trim((string) ($_POST['number_seats'] ?? '')),
            ];
            if (!$this->frontCsrfOk()) {
                $erreurs[] = 'Session expirée, veuillez réessayer.';
            }
            if (!self::louageNomValide($form['passenger'])) {
                $erreurs[] = 'Nom complet du passager : 2 à 80 lettres.';
            }
            if (!self::louageTelephoneValide($form['phone'])) {
                $erreurs[] = 'Numéro de téléphone : 8 à 15 chiffres.';
            }
            if (!ctype_digit($form['number_seats']) || (int) $form['number_seats'] < 1 || (int) $form['number_seats'] > 8) {
                $erreurs[] = 'Nombre de places : 1 à 8.';
            }

            if (!$erreurs) {
                // Transaction : les places libres sont vérifiées et réservées en une fois
                $this->db->beginTransaction();
                $this->db->prepare('SELECT id FROM louage_horaires WHERE id = :id FOR UPDATE')->execute(['id' => $form['trip']]);
                $horaire = $this->findLouageHoraire($form['trip']);

                if ($horaire === null || strtotime($horaire->getDepartAt()) < time() || $horaire->getVehiculeId() === null) {
                    $erreurs[] = 'Choisissez un départ disponible.';
                } elseif ($horaire->getPlacesLibres() < (int) $form['number_seats']) {
                    $erreurs[] = 'Only ' . $horaire->getPlacesLibres() . ' seat(s) left on this trip.';
                }

                if ($erreurs) {
                    $this->db->rollBack();
                } else {
                    $r = new LouageReservationModel();
                    $r->setHoraireId((int) $horaire->getId());
                    $r->setUserId($userId);
                    $r->setPassager($form['passenger']);
                    $r->setTelephone($form['phone']);
                    $r->setPlaces((int) $form['number_seats']);
                    $r->setStatut('Pending');

                    $this->db->prepare(
                        'INSERT INTO louage_reservations (horaire_id, user_id, passager, telephone, places, statut) VALUES (:h, :u, :p, :t, :n, :s)'
                    )->execute(['h' => $r->getHoraireId(), 'u' => $r->getUserId(), 'p' => $r->getPassager(),
                                't' => $r->getTelephone(), 'n' => $r->getPlaces(), 's' => $r->getStatut()]);
                    $this->db->commit();
                    $this->frontFlash('success', 'Votre demande de réservation a été envoyée.');
                    self::redirect('louage-mes-reservations');
                }
            }
        }

        $horaires = $this->db->query(self::sqlLouageHoraires() . ' WHERE h.depart_at >= NOW() ORDER BY h.depart_at')->fetchAll();
        $horaires = array_filter(array_map([LouageHoraireModel::class, 'fromArray'], $horaires),
            fn($h) => $h->getVehiculeId() !== null && $h->getPlacesLibres() > 0);

        $this->render('louage_reservation', ['form' => $form, 'erreurs' => $erreurs, 'horaires' => $horaires]);
    }

    // index.php?page=louage-stations
    public function stationsAction(): void
    {
        $this->page  = 'louage-stations';
        $this->title = 'Stations de louage | Urbix';
        $this->render('louage_stations', ['stations' => $this->getLouageStations()]);
    }

    // index.php?page=louage-suivi : prochain trajet réservé (non annulé) de l'utilisateur
    // index.php?page=louage-suivi[&serie=123 TU 4567]
    // Suivi du louage (repris du module Louage de l'équipe) : recherche par immatriculation,
    // position estimée d'après l'horaire (pas un vrai GPS) et carte du trajet.
    public function suiviAction(): void
    {
        $userId = $this->requireUserId();
        $this->page  = 'louage-suivi';
        $this->title = 'Suivi du louage | Urbix';

        // Prochain trajet de l'utilisateur : proposé par défaut
        $stmt = $this->db->prepare(self::sqlLouageHoraires() .
            " JOIN louage_reservations res ON res.horaire_id = h.id
              WHERE res.user_id = :u AND res.statut IN ('Pending', 'Confirmed', 'Cancellation requested')
                AND COALESCE(h.arrivee_at, h.depart_at) >= NOW()
              ORDER BY h.depart_at LIMIT 1");
        $stmt->execute(['u' => $userId]);
        $row = $stmt->fetch();
        $prochain = $row ? LouageHoraireModel::fromArray($row) : null;

        $serie = isset($_GET['serie']) && is_string($_GET['serie']) ? trim($_GET['serie']) : '';
        if ($serie === '' && $prochain !== null && $prochain->getImmatriculation()) {
            $serie = (string) $prochain->getImmatriculation();
        }

        $selection = null;
        $erreur    = null;
        if ($serie !== '') {
            if (!preg_match('/^[0-9A-Za-z ]{2,20}$/', $serie)) {
                $erreur = "Numéro d'immatriculation invalide (lettres, chiffres et espaces, ex. 123 TU 4567).";
            } else {
                [$selection, $erreur] = $this->suiviParImmatriculation($serie);
            }
        }

        $this->render('louage_suivi', [
            'serie'     => $serie,
            'selection' => $selection,
            'erreur'    => $erreur,
            'prochain'  => $prochain,
            'extraCss'  => ['assets/js/vendor/leaflet/leaflet.css'],
            'extraJs'   => ['assets/js/vendor/leaflet/leaflet.js', 'assets/js/louage-suivi.js'],
        ]);
    }

    /** Départ en cours (ou le plus proche) du louage et sa position estimée. Renvoie [selection|null, erreur|null]. */
    private function suiviParImmatriculation(string $serie): array
    {
        $stmt = $this->db->prepare('SELECT id, immatriculation FROM louage_vehicules WHERE immatriculation LIKE :i ORDER BY immatriculation LIMIT 1');
        $stmt->execute(['i' => '%' . $serie . '%']);
        $vehicule = $stmt->fetch();
        if (!$vehicule) {
            return [null, 'Aucun louage ne correspond à « ' . $serie . ' ».'];
        }

        $stmt = $this->db->prepare(
            'SELECT h.depart_at, h.arrivee_at, v.immatriculation, v.modele, c.nom AS chauffeur,
                    sd.ville AS depart_ville, sd.latitude AS depart_lat, sd.longitude AS depart_lng,
                    sa.ville AS arrivee_ville, sa.latitude AS arrivee_lat, sa.longitude AS arrivee_lng
             FROM louage_horaires h
             JOIN louage_routes r    ON r.id = h.route_id
             JOIN louage_stations sd ON sd.id = r.station_depart_id
             JOIN louage_stations sa ON sa.id = r.station_arrivee_id
             JOIN louage_vehicules v ON v.id = h.vehicule_id
             LEFT JOIN louage_chauffeurs c ON c.id = v.chauffeur_id
             WHERE h.vehicule_id = :v ORDER BY h.depart_at'
        );
        $stmt->execute(['v' => (int) $vehicule['id']]);
        $horaires = $stmt->fetchAll();
        if (!$horaires) {
            return [null, 'Le louage ' . $vehicule['immatriculation'] . " n'a aucun trajet planifié."];
        }

        // Départ en cours, sinon celui dont l'heure est la plus proche de maintenant
        $maintenant = time();
        $choisi = null;
        $ecart  = null;
        foreach ($horaires as $h) {
            $dep = strtotime((string) $h['depart_at']);
            $arr = $h['arrivee_at'] ? strtotime((string) $h['arrivee_at']) : $dep;
            if ($maintenant >= $dep && $maintenant <= $arr) {
                $choisi = $h;
                break;
            }
            if ($ecart === null || abs($maintenant - $dep) < $ecart) {
                $ecart  = abs($maintenant - $dep);
                $choisi = $h;
            }
        }

        $depart  = self::coordonneesLouage($choisi['depart_ville'], $choisi['depart_lat'], $choisi['depart_lng']);
        $arrivee = self::coordonneesLouage($choisi['arrivee_ville'], $choisi['arrivee_lat'], $choisi['arrivee_lng']);

        // Progression estimée d'après l'horaire : 0 = au départ, 1 = arrivé
        $dep = strtotime((string) $choisi['depart_at']);
        $arr = $choisi['arrivee_at'] ? strtotime((string) $choisi['arrivee_at']) : null;
        $progression = ($arr && $arr > $dep) ? max(0.0, min(1.0, ($maintenant - $dep) / ($arr - $dep))) : 0.0;

        $etat = $maintenant < $dep ? 'Pas encore parti' : ($progression >= 1 ? 'Arrivé' : 'En route');

        return [[
            'departVille'  => $choisi['depart_ville'],
            'arriveeVille' => $choisi['arrivee_ville'],
            'depart'       => $depart,
            'arrivee'      => $arrivee,
            'progression'  => $progression,
            'etat'         => $etat,
            'vehicule'     => trim(($choisi['modele'] ?? '') . ' (' . $choisi['immatriculation'] . ')'),
            'chauffeur'    => $choisi['chauffeur'],
            'departPrevu'  => date('d/m/Y H:i', $dep),
            'arriveePrevue'=> $arr ? date('H:i', $arr) : null,
        ], null];
    }

    /** Coordonnées GPS d'une station (si saisies par l'admin), sinon celles de sa ville. */
    private static function coordonneesLouage(string $ville, $lat, $lng): ?array
    {
        if ($lat !== null && $lng !== null) {
            return [(float) $lat, (float) $lng];
        }
        $villes = [
            'Tunis' => [36.8065, 10.1815], 'La Marsa' => [36.8782, 10.3247], 'Ariana' => [36.8625, 10.1956],
            'Ben Arous' => [36.7533, 10.2189], 'Manouba' => [36.8093, 10.0863], 'Bizerte' => [37.2744, 9.8739],
            'Mateur' => [37.0400, 9.6667], 'Nabeul' => [36.4513, 10.7357], 'Hammamet' => [36.4000, 10.6167],
            'Korba' => [36.5667, 10.8667], 'Kelibia' => [36.8478, 11.0939], 'Zaghouan' => [36.4020, 10.1429],
            'Beja' => [36.7256, 9.1817], 'Jendouba' => [36.5011, 8.7803], 'Kef' => [36.1740, 8.7049],
            'Siliana' => [36.0849, 9.3747], 'Sousse' => [35.8256, 10.6084], 'Monastir' => [35.7770, 10.8262],
            'Mahdia' => [35.5047, 11.0622], 'Kairouan' => [35.6781, 10.0963], 'Kasserine' => [35.1676, 8.8365],
            'Sidi Bouzid' => [35.0382, 9.4849], 'Sfax' => [34.7406, 10.7603], 'Gafsa' => [34.4250, 8.7842],
            'Tozeur' => [33.9197, 8.1335], 'Kebili' => [33.7048, 8.9690], 'Gabes' => [33.8815, 10.0982],
            'Medenine' => [33.3549, 10.5053], 'Djerba' => [33.8076, 10.8451], 'Zarzis' => [33.5039, 11.1122],
            'Tataouine' => [32.9211, 10.4509],
        ];
        return $villes[$ville] ?? null;
    }

    // index.php?page=louage-mes-reservations
    public function mesReservationsAction(): void
    {
        $userId = $this->requireUserId();
        $this->page  = 'louage-mes-reservations';
        $this->title = 'Mes réservations | Urbix';

        $stmt = $this->db->prepare(self::sqlLouageReservations() . ' WHERE res.user_id = :u ORDER BY h.depart_at DESC');
        $stmt->execute(['u' => $userId]);

        $this->render('louage_mes_reservations', [
            'reservations' => array_map([LouageReservationModel::class, 'fromArray'], $stmt->fetchAll()),
            'flash'        => $this->popFrontFlash(),
        ]);
    }

    /** « Request cancellation » : seulement ses propres réservations en attente ou confirmées */
    public function annulerAction(): void
    {
        $userId = $this->requireUserId();
        if ($this->isPost() && $this->frontCsrfOk()) {
            $stmt = $this->db->prepare(
                "UPDATE louage_reservations SET statut = 'Cancellation requested'
                 WHERE id = :id AND user_id = :u AND statut IN ('Pending', 'Confirmed')"
            );
            $stmt->execute(['id' => (int) ($_POST['id'] ?? 0), 'u' => $userId]);
            $stmt->rowCount()
                ? $this->frontFlash('success', 'Votre demande d\'annulation a été envoyée.')
                : $this->frontFlash('error', 'Cette réservation ne peut pas être annulée.');
        }
        self::redirect('louage-mes-reservations');
    }

    // ------------------------------------------------------------------
    // Billets électroniques (réservation confirmée) : PDF avec QR code, envoi par e-mail
    // ------------------------------------------------------------------

    // index.php?page=louage-billet&id=...  (PDF du billet, seulement pour ses propres réservations)
    public function billetAction(): void
    {
        $userId = $this->requireUserId();
        LouageBilletService::telecharger($this->billetDuClient((int) ($_GET['id'] ?? 0), $userId));
    }

    // index.php?page=louage-billet-email  (POST : renvoie le billet à l'e-mail du compte)
    public function billetEmailAction(): void
    {
        $userId = $this->requireUserId();
        if ($this->isPost() && $this->frontCsrfOk()) {
            $billet = $this->billetDuClient((int) ($_POST['id'] ?? 0), $userId);
            $this->frontFlash('success', LouageBilletService::envoyerParEmail($billet));
        }
        self::redirect('louage-mes-reservations');
    }

    /** Billet d'une réservation confirmée de l'utilisateur connecté, sinon retour à la liste avec un message. */
    private function billetDuClient(int $reservationId, int $userId): array
    {
        try {
            $billet = LouageBilletService::pourReservation($reservationId, $userId);
        } catch (PDOException $e) {
            if (!LouageBilletService::tableAbsente($e)) {
                throw $e;
            }
            $this->frontFlash('error', LouageBilletService::TABLE_ABSENTE);
            self::redirect('louage-mes-reservations');
        }
        if ($billet === null) {
            $this->frontFlash('error', 'Le billet est disponible seulement quand la réservation est confirmée.');
            self::redirect('louage-mes-reservations');
        }
        return $billet;
    }

    // ------------------------------------------------------------------
    // Réclamation déposée par le client connecté (l'admin la traite dans le backoffice)
    // index.php?page=louage-reclamation  (GET : formulaire, POST : enregistrement)
    // ------------------------------------------------------------------
    public function reclamationAction(): void
    {
        $userId = $this->requireUserId();
        $this->page  = 'louage-reclamation';
        $this->title = 'Réclamation louage | Urbix';

        $info    = $this->currentUserInfo();
        $old     = ['passager' => $info['nom'], 'telephone' => $info['telephone'], 'sujet' => '', 'message' => ''];
        $erreurs = [];

        if ($this->isPost()) {
            foreach (array_keys($old) as $champ) {
                $old[$champ] = trim((string) ($_POST[$champ] ?? ''));
            }
            if (!$this->frontCsrfOk()) {
                $erreurs[] = 'Session expirée, veuillez réessayer.';
            }
            if (!preg_match("/^\\p{L}[\\p{L} '.-]{1,79}$/u", $old['passager'])) {
                $erreurs[] = 'Votre nom : 2 à 80 lettres.';
            }
            if (!preg_match('/^\\+?[0-9 ]{8,15}$/', $old['telephone'])) {
                $erreurs[] = 'Téléphone : 8 à 15 chiffres.';
            }
            if (mb_strlen($old['sujet']) < 3 || mb_strlen($old['sujet']) > 100) {
                $erreurs[] = 'Le sujet doit contenir 3 à 100 caractères.';
            }
            if (mb_strlen($old['message']) < 10 || mb_strlen($old['message']) > 1000) {
                $erreurs[] = 'Le message doit contenir 10 à 1000 caractères.';
            }
            if (!$erreurs) {
                $this->db->prepare(
                    'INSERT INTO louage_reclamations (user_id, passager, telephone, sujet, message) VALUES (:u, :p, :t, :s, :m)'
                )->execute(['u' => $userId, 'p' => $old['passager'], 't' => $old['telephone'], 's' => $old['sujet'], 'm' => $old['message']]);
                $this->frontFlash('success', 'Votre réclamation a bien été envoyée. Notre équipe vous répondra rapidement.');
                self::redirect('louage-reclamation');
            }
        }

        $this->render('louage_reclamation', ['old' => $old, 'erreurs' => $erreurs, 'flash' => $this->popFrontFlash()]);
    }
}
