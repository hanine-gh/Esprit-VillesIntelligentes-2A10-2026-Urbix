<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Models\AccidentModel;
use App\Models\DemandeStopModel;
use App\Models\StationModel;
use App\Models\TrajetModel;
use PDO;
use PDOException;

/**
 * ChauffeurController : espace du chauffeur de bus (frontoffice).
 * - Consulter les trajets qui lui sont attribués, avec leurs stations
 * - Ajouter des stations UNIQUEMENT sur ses propres trajets
 * - Répondre aux demandes de STOP de ses trajets (accepter / refuser)
 * - Déclarer un accident de son bus (réclamation + constat PDF), dans "Cas de mon bus"
 *
 * Règle métier avancée (réponse aux demandes de STOP) :
 * - seul le chauffeur du trajet répond, et seulement à une demande "en attente" ;
 * - on ne répond pas à une demande dont la date est passée ;
 * - ACCEPTER exige un bus affecté au trajet, en état "disponible" (pas en panne),
 *   et assez de places : personnes déjà acceptées (même trajet, même date)
 *   + personnes de la demande <= capacité du bus ;
 * - le tout dans une transaction (deux réponses simultanées ne dépassent pas la capacité).
 *
 * Sécurité : connecté + type de compte "chauffeur_bus" vérifié en base ;
 * l'appartenance du trajet est vérifiée côté serveur (chauffeur_id = id en session),
 * jamais à partir du formulaire. Même contrôle de saisie que l'admin (StationFormTrait).
 */
class ChauffeurController extends Controller
{
    use UserFormTrait;     // field(), verifyCsrfToken()
    use AdminTrait;        // intFromQuery(), csrfOk(), isValidTime()  (requireAdmin non utilisé ici)
    use StationFormTrait;  // readStationInput(), validateStationInput(), fillStation(), nextOrdre(), insertStation()

    protected string $title     = 'Mes trajets | Smart City';
    protected string $bodyClass = 'no-sidebar is-preload';

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    // =====================================
    // SÉCURITÉ
    // =====================================

    /** Autorise uniquement un chauffeur de bus connecté (vérifié en base). Retourne son id. */
    private function requireDriver(): int
    {
        AuthController::requireAuth();

        $id   = (int) $_SESSION['user_id'];
        $stmt = $this->db->prepare('SELECT type_service FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $type = $stmt->fetchColumn();

        if ($type !== 'chauffeur_bus') {
            http_response_code(403);
            exit("Accès refusé : cet espace est réservé aux chauffeurs de bus.");
        }
        $_SESSION['type_service'] = $type;
        return $id;
    }

    /** Trajet appartenant à ce chauffeur, sinon null. */
    private function findMyTrajet(int $trajetId, int $driverId): ?TrajetModel
    {
        $stmt = $this->db->prepare('SELECT * FROM trajets WHERE id = :id AND chauffeur_id = :cid LIMIT 1');
        $stmt->execute(['id' => $trajetId, 'cid' => $driverId]);
        $row = $stmt->fetch();
        return $row ? TrajetModel::fromArray($row) : null;
    }

    private function driverFlash(string $type, string $message): void
    {
        $_SESSION['driver_flash'] = ['type' => $type, 'message' => $message];
    }

    // =====================================
    // ACTIONS
    // =====================================

    // index.php?page=mes-missions  (quel trajet je fais, avec quel bus)
    public function missionsAction(): void
    {
        $driverId = $this->requireDriver();

        // Mission = trajet attribué + bus à conduire (+ nombre de stations)
        $stmt = $this->db->prepare(
            'SELECT t.*, b.matricule AS bus_matricule, b.marque AS bus_marque, b.modele AS bus_modele,
                    b.capacite AS bus_capacite, b.statut AS bus_statut,
                    (SELECT COUNT(*) FROM stations s WHERE s.trajet_id = t.id) AS nb_stations
             FROM trajets t
             LEFT JOIN buses b ON b.id = t.bus_id
             WHERE t.chauffeur_id = :cid
             ORDER BY (t.statut = \'actif\') DESC, t.heure_depart'
        );
        $stmt->execute(['cid' => $driverId]);
        $missions = array_map([TrajetModel::class, 'fromArray'], $stmt->fetchAll());

        // Bus attitré du chauffeur (s'il en a un)
        $stmt = $this->db->prepare('SELECT * FROM buses WHERE chauffeur_id = :cid LIMIT 1');
        $stmt->execute(['cid' => $driverId]);
        $row = $stmt->fetch();
        $busAttitre = $row ? \App\Models\BusModel::fromArray($row) : null;

        $this->page  = 'mes-missions';
        $this->title = 'Mes missions | Smart City';
        $this->render('driver_missions', [
            'missions'   => $missions,
            'busAttitre' => $busAttitre,
            'busStatuts' => BusController::STATUTS,
        ]);
    }

    // index.php?page=mon-bus  ("Cas de mon bus" : le chauffeur signale l'état de son bus attitré)
    public function busCaseAction(): void
    {
        $driverId = $this->requireDriver();

        // Uniquement SON bus attitré (jamais un id venant du formulaire)
        $stmt = $this->db->prepare('SELECT * FROM buses WHERE chauffeur_id = :cid LIMIT 1');
        $stmt->execute(['cid' => $driverId]);
        $row = $stmt->fetch();
        $bus = $row ? \App\Models\BusModel::fromArray($row) : null;

        $errors  = [];
        $old     = $bus ? ['statut' => $bus->getStatut(), 'etat_commentaire' => (string) $bus->getEtatCommentaire()] : [];
        $success = $_SESSION['driver_flash']['message'] ?? null;
        unset($_SESSION['driver_flash']);

        // --- Déclaration d'accident (2e formulaire de la page) ---
        $accErrors = [];
        $accOld    = ['date_accident' => '', 'lieu' => '', 'gravite' => '', 'description' => ''];
        if ($bus && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'accident') {
            [$accErrors, $accOld] = $this->declarerAccident($bus, $driverId);
        }

        if ($bus && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') !== 'accident') {
            $old = [
                'statut'           => $this->field($_POST, 'statut'),
                'etat_commentaire' => $this->field($_POST, 'etat_commentaire'),
            ];

            // --- Contrôle de saisie (identique en JS) ---
            if (!$this->csrfOk()) {
                $errors[] = "Jeton de sécurité invalide. Veuillez réessayer.";
            } else {
                if (!array_key_exists($old['statut'], BusController::STATUTS)) {
                    $errors[] = "Veuillez choisir l'état du bus.";
                }
                $len = mb_strlen($old['etat_commentaire']);
                if ($old['statut'] !== 'disponible' && $len === 0) {
                    $errors[] = "Décrivez le problème du bus (obligatoire s'il n'est pas disponible).";
                } elseif ($len > 0 && ($len < 5 || $len > 255)) {
                    $errors[] = "La description doit contenir entre 5 et 255 caractères.";
                } elseif ($len > 0 && !preg_match('/\p{L}/u', $old['etat_commentaire'])) {
                    $errors[] = "La description doit contenir du texte.";
                }
            }

            if (!$errors) {
                $bus->setStatut($old['statut']);
                $bus->setEtatCommentaire($old['etat_commentaire'] !== '' ? $old['etat_commentaire'] : null);

                $stmt = $this->db->prepare(
                    'UPDATE buses SET statut = :statut, etat_commentaire = :commentaire, etat_maj_at = NOW()
                     WHERE id = :id AND chauffeur_id = :cid'
                );
                $stmt->execute([
                    'statut'      => $bus->getStatut(),
                    'commentaire' => $bus->getEtatCommentaire(),
                    'id'          => $bus->getId(),
                    'cid'         => $driverId,
                ]);

                $this->driverFlash('success', "L'état du bus {$bus->getMatricule()} a été mis à jour. L'administrateur en est informé.");
                self::redirect('mon-bus');
            }
        }

        // Mes déclarations d'accident (les plus récentes d'abord)
        $stmt = $this->db->prepare(
            'SELECT a.*, b.matricule AS bus_matricule
             FROM bus_accidents a
             JOIN buses b ON b.id = a.bus_id
             WHERE a.chauffeur_id = :cid
             ORDER BY a.date_accident DESC'
        );
        $stmt->execute(['cid' => $driverId]);
        $accidents = array_map([AccidentModel::class, 'fromArray'], $stmt->fetchAll());

        $this->page  = 'mon-bus';
        $this->title = 'Cas de mon bus | Smart City';
        $this->render('driver_bus_case', [
            'bus'       => $bus,
            'errors'    => $errors,
            'old'       => $old,
            'success'   => $success,
            'statuts'   => BusController::STATUTS,
            'accidents' => $accidents,
            'accErrors' => $accErrors,
            'accOld'    => $accOld,
            'gravites'  => AccidentController::GRAVITES,
            'accStatuts'=> AccidentController::STATUTS,
            'extraJs'   => ['assets/js/accident.js'],
        ]);
    }

    // =====================================
    // DÉCLARATION D'ACCIDENT (réclamation + constat PDF)
    // =====================================

    /**
     * Valide et enregistre une déclaration d'accident sur le bus attitré du chauffeur.
     * Règles :
     * - date/heure de l'accident obligatoire, pas dans le futur, au plus 30 jours avant ;
     * - lieu 3 à 150 caractères ; description (réclamation) 20 à 1000 caractères ;
     * - gravité : léger, moyen ou grave ;
     * - constat obligatoire : un vrai fichier PDF (extension + type réel + signature %PDF), 5 Mo max ;
     * - gravité "moyen" => bus en maintenance ; "grave" => bus hors service (automatique).
     * Retourne [erreurs, anciennes valeurs] ; en cas de succès : redirection.
     */
    private function declarerAccident(\App\Models\BusModel $bus, int $driverId): array
    {
        $old = [
            'date_accident' => $this->field($_POST, 'date_accident'),
            'lieu'          => $this->field($_POST, 'lieu'),
            'gravite'       => $this->field($_POST, 'gravite'),
            'description'   => $this->field($_POST, 'description'),
        ];
        $errors = [];

        if (!$this->csrfOk()) {
            return [["Jeton de sécurité invalide. Veuillez réessayer."], $old];
        }

        // Date et heure (champ datetime-local : AAAA-MM-JJTHH:MM)
        $date = \DateTime::createFromFormat('Y-m-d\TH:i', $old['date_accident']);
        if (!$date || $date->format('Y-m-d\TH:i') !== $old['date_accident']) {
            $errors['date_accident'] = "Indiquez la date et l'heure de l'accident.";
        } elseif ($date > new \DateTime()) {
            $errors['date_accident'] = "La date de l'accident ne peut pas être dans le futur.";
        } elseif ($date < new \DateTime('-30 days')) {
            $errors['date_accident'] = "L'accident doit dater de moins de 30 jours.";
        }

        $len = mb_strlen($old['lieu']);
        if ($len < 3 || $len > 150 || !preg_match('/\p{L}/u', $old['lieu'])) {
            $errors['lieu'] = "Le lieu doit contenir 3 à 150 caractères.";
        }

        if (!array_key_exists($old['gravite'], AccidentController::GRAVITES)) {
            $errors['gravite'] = "Choisissez la gravité de l'accident.";
        }

        $len = mb_strlen($old['description']);
        if ($len < 20 || $len > 1000 || !preg_match('/\p{L}/u', $old['description'])) {
            $errors['description'] = "Décrivez l'accident en 20 à 1000 caractères.";
        }

        // Constat : fichier PDF obligatoire
        $file = $_FILES['constat'] ?? null;
        if (!$file || !is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $errors['constat'] = "Ajoutez le constat de l'accident (fichier PDF).";
        } elseif ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE
                  || $file['size'] > AccidentController::CONSTAT_MAX_OCTETS) {
            $errors['constat'] = "Le constat ne doit pas dépasser 5 Mo.";
        } elseif ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            $errors['constat'] = "L'envoi du fichier a échoué. Réessayez.";
        } else {
            $ext  = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $head = (string) file_get_contents($file['tmp_name'], false, null, 0, 5);
            if ($ext !== 'pdf' || $mime !== 'application/pdf' || $head !== '%PDF-') {
                $errors['constat'] = "Le constat doit être un fichier PDF.";
            }
        }

        if ($errors) {
            return [$errors, $old];
        }

        // Enregistrement du PDF sous un nom aléatoire (jamais le nom envoyé par l'utilisateur)
        $dossier = AccidentController::dossierConstats();
        if (!is_dir($dossier)) {
            mkdir($dossier, 0750, true);
        }
        $nomFichier = bin2hex(random_bytes(16)) . '.pdf';
        if (!move_uploaded_file($file['tmp_name'], $dossier . '/' . $nomFichier)) {
            return [['constat' => "Impossible d'enregistrer le constat. Réessayez."], $old];
        }
        $nomOrigine = mb_substr(preg_replace('/[^\p{L}0-9 ._\-()]/u', '_', basename((string) $file['name'])), 0, 255);

        $accident = new AccidentModel();
        $accident->setBusId((int) $bus->getId());
        $accident->setChauffeurId($driverId);
        $accident->setDateAccident($date->format('Y-m-d H:i:00'));
        $accident->setLieu($old['lieu']);
        $accident->setGravite($old['gravite']);
        $accident->setDescription($old['description']);
        $accident->setConstatFichier($nomFichier);
        $accident->setConstatNom($nomOrigine);

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                'INSERT INTO bus_accidents (bus_id, chauffeur_id, date_accident, lieu, gravite, description, constat_fichier, constat_nom)
                 VALUES (:bus, :cid, :date, :lieu, :gravite, :description, :fichier, :nom)'
            );
            $stmt->execute([
                'bus'         => $accident->getBusId(),
                'cid'         => $accident->getChauffeurId(),
                'date'        => $accident->getDateAccident(),
                'lieu'        => $accident->getLieu(),
                'gravite'     => $accident->getGravite(),
                'description' => $accident->getDescription(),
                'fichier'     => $accident->getConstatFichier(),
                'nom'         => $accident->getConstatNom(),
            ]);

            // Règle métier : un accident moyen ou grave immobilise le bus
            $nouveauStatut = AccidentController::STATUT_BUS_APRES[$accident->getGravite()] ?? null;
            if ($nouveauStatut !== null) {
                $stmt = $this->db->prepare(
                    'UPDATE buses SET statut = :statut, etat_commentaire = :commentaire, etat_maj_at = NOW()
                     WHERE id = :id AND chauffeur_id = :cid'
                );
                $stmt->execute([
                    'statut'      => $nouveauStatut,
                    'commentaire' => mb_substr('Accident du ' . $date->format('d/m/Y') . ' (' . $accident->getLieu() . ')', 0, 255),
                    'id'          => $accident->getBusId(),
                    'cid'         => $driverId,
                ]);
            }

            $this->db->commit();
        } catch (PDOException $e) {
            $this->db->rollBack();
            @unlink($dossier . '/' . $nomFichier);
            error_log('Declaration accident error: ' . $e->getMessage());
            return [["Une erreur est survenue. Veuillez réessayer."], $old];
        }

        $message = "Accident déclaré : l'administrateur a reçu votre réclamation et le constat.";
        if ($nouveauStatut !== null) {
            $message .= ' Votre bus est passé « ' . BusController::STATUTS[$nouveauStatut] . ' ».';
        }
        $this->driverFlash('success', $message);
        self::redirect('mon-bus');
    }

    // index.php?page=mes-trajets  (consulter mes trajets et leurs stations)
    public function trajetsAction(): void
    {
        $driverId = $this->requireDriver();

        $stmt = $this->db->prepare('SELECT * FROM trajets WHERE chauffeur_id = :cid ORDER BY heure_depart');
        $stmt->execute(['cid' => $driverId]);
        $trajets = array_map([TrajetModel::class, 'fromArray'], $stmt->fetchAll());

        // Stations de chaque trajet, dans l'ordre de passage
        $stations = [];
        if ($trajets) {
            $stmt = $this->db->prepare(
                'SELECT s.* FROM stations s JOIN trajets t ON t.id = s.trajet_id
                 WHERE t.chauffeur_id = :cid ORDER BY s.trajet_id, s.ordre'
            );
            $stmt->execute(['cid' => $driverId]);
            foreach ($stmt->fetchAll() as $row) {
                $stations[(int) $row['trajet_id']][] = StationModel::fromArray($row);
            }
        }

        $flash = $_SESSION['driver_flash'] ?? null;
        unset($_SESSION['driver_flash']);

        $this->page = 'mes-trajets';
        $this->render('driver_trajets', [
            'trajets'  => $trajets,
            'stations' => $stations,
            'flash'    => $flash,
        ]);
    }

    // index.php?page=mes-trajets-station&trajet=...  (ajouter une station à MON trajet)
    public function stationCreateAction(): void
    {
        $driverId = $this->requireDriver();

        $trajet = $this->findMyTrajet($this->intFromQuery('trajet'), $driverId);
        if (!$trajet) {
            // Trajet inexistant ou attribué à un autre chauffeur : on ne dit pas lequel
            $this->driverFlash('error', "Ce trajet n'existe pas ou ne vous est pas attribué.");
            self::redirect('mes-trajets');
        }

        $errors = [];
        $old    = ['ordre' => (string) $this->nextOrdre((int) $trajet->getId())];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->readStationInput($_POST);

            $errors = $this->csrfOk()
                ? $this->validateStationInput($old, $trajet)
                : ["Jeton de sécurité invalide. Veuillez réessayer."];

            if (!$errors) {
                $station = new StationModel();
                $station->setTrajetId((int) $trajet->getId());
                $this->fillStation($station, $old);
                try {
                    $this->insertStation($station);
                    $this->driverFlash('success', "La station « {$station->getNom()} » a été ajoutée au trajet {$trajet->getCode()}.");
                    self::redirect('mes-trajets');
                } catch (PDOException $e) {
                    error_log('Driver station create error: ' . $e->getMessage());
                    $errors = ["Une erreur est survenue lors de l'ajout de la station."];
                }
            }
        }

        $this->page  = 'mes-trajets';
        $this->title = 'Ajouter une station | Smart City';
        $this->render('driver_station_form', [
            'trajet' => $trajet,
            'errors' => $errors,
            'old'    => $old,
        ]);
    }

    // =====================================
    // DEMANDES DE STOP DES PASSAGERS (règle métier avancée)
    // =====================================

    /** Places déjà acceptées, par trajet et par date, pour les trajets de ce chauffeur : ["trajetId|date" => nb] */
    private function placesAcceptees(int $driverId): array
    {
        $stmt = $this->db->prepare(
            "SELECT d.trajet_id, d.date_trajet, SUM(d.nb_personnes) AS total
             FROM demandes_stop d
             JOIN trajets t ON t.id = d.trajet_id
             WHERE t.chauffeur_id = :cid AND d.statut = 'acceptee' AND d.date_trajet >= CURDATE()
             GROUP BY d.trajet_id, d.date_trajet"
        );
        $stmt->execute(['cid' => $driverId]);

        $places = [];
        foreach ($stmt->fetchAll() as $row) {
            $places[$row['trajet_id'] . '|' . $row['date_trajet']] = (int) $row['total'];
        }
        return $places;
    }

    // index.php?page=demandes-passagers[&statut=en_attente|acceptee|refusee]
    public function demandesAction(): void
    {
        $driverId = $this->requireDriver();

        $statut = isset($_GET['statut']) && is_string($_GET['statut']) && array_key_exists($_GET['statut'], VoyageurController::STATUTS)
            ? $_GET['statut'] : '';

        // Demandes à venir sur MES trajets, avec le voyageur, la station (ou le lieu) et le bus du trajet
        $sql = "SELECT d.*, t.code AS trajet_code, t.nom AS trajet_nom, t.heure_depart AS trajet_heure_depart,
                       s.nom AS station_nom, s.adresse AS station_adresse, s.heure_passage,
                       u.nom AS voyageur_nom, u.prenom AS voyageur_prenom, u.telephone AS voyageur_telephone,
                       b.capacite AS bus_capacite, b.matricule AS bus_matricule
                FROM demandes_stop d
                JOIN trajets t       ON t.id = d.trajet_id
                JOIN users u         ON u.id = d.user_id
                LEFT JOIN stations s ON s.id = d.station_id
                LEFT JOIN buses b    ON b.id = t.bus_id
                WHERE t.chauffeur_id = :cid AND d.date_trajet >= CURDATE()";
        $params = ['cid' => $driverId];
        if ($statut !== '') {
            $sql .= ' AND d.statut = :st';
            $params['st'] = $statut;
        }
        $sql .= " ORDER BY (d.statut = 'en_attente') DESC, d.date_trajet, COALESCE(s.heure_passage, t.heure_depart)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $demandes = array_map([DemandeStopModel::class, 'fromArray'], $stmt->fetchAll());

        $flash = $_SESSION['driver_flash'] ?? null;
        unset($_SESSION['driver_flash']);

        $this->page  = 'demandes-passagers';
        $this->title = 'Demandes de passagers | Smart City';
        $this->render('driver_demandes', [
            'demandes' => $demandes,
            'places'   => $this->placesAcceptees($driverId),
            'statut'   => $statut,
            'statuts'  => VoyageurController::STATUTS,
            'flash'    => $flash,
        ]);
    }

    // index.php?page=demande-repondre  (POST + CSRF : id, decision = acceptee | refusee)
    public function repondreAction(): void
    {
        $driverId = $this->requireDriver();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            self::redirect('demandes-passagers');
        }
        if (!$this->csrfOk()) {
            $this->driverFlash('error', "Jeton de sécurité invalide. Veuillez réessayer.");
            self::redirect('demandes-passagers');
        }

        $decision = isset($_POST['decision']) && is_string($_POST['decision']) ? $_POST['decision'] : '';
        if (!in_array($decision, ['acceptee', 'refusee'], true)) {
            $this->driverFlash('error', "Réponse invalide.");
            self::redirect('demandes-passagers');
        }

        try {
            $this->db->beginTransaction();

            // La demande doit concerner UN DE MES trajets (vérifié en base, jamais depuis le formulaire)
            $stmt = $this->db->prepare(
                "SELECT d.*, t.bus_id, b.capacite AS bus_capacite, b.statut AS bus_statut
                 FROM demandes_stop d
                 JOIN trajets t    ON t.id = d.trajet_id
                 LEFT JOIN buses b ON b.id = t.bus_id
                 WHERE d.id = :id AND t.chauffeur_id = :cid
                 FOR UPDATE"
            );
            $stmt->execute(['id' => $this->intFromPost('id'), 'cid' => $driverId]);
            $row = $stmt->fetch();

            $error = null;
            if (!$row) {
                $error = "Cette demande n'existe pas ou ne concerne pas vos trajets.";
            } elseif ($row['statut'] !== 'en_attente') {
                $error = "Cette demande a déjà reçu une réponse.";
            } elseif ($row['date_trajet'] < date('Y-m-d')) {
                $error = "La date de cette demande est passée.";
            } elseif ($decision === 'acceptee') {
                if (empty($row['bus_id'])) {
                    $error = "Aucun bus n'est affecté à ce trajet : impossible d'accepter la demande.";
                } elseif ($row['bus_statut'] !== 'disponible') {
                    $error = "Le bus de ce trajet n'est pas disponible (maintenance ou hors service).";
                } else {
                    // Capacité : places déjà acceptées pour ce trajet à cette date
                    $stmt = $this->db->prepare(
                        "SELECT COALESCE(SUM(nb_personnes), 0) FROM demandes_stop
                         WHERE trajet_id = :t AND date_trajet = :d AND statut = 'acceptee'"
                    );
                    $stmt->execute(['t' => $row['trajet_id'], 'd' => $row['date_trajet']]);
                    $deja = (int) $stmt->fetchColumn();
                    $capacite = (int) $row['bus_capacite'];

                    if ($deja + (int) $row['nb_personnes'] > $capacite) {
                        $reste = max(0, $capacite - $deja);
                        $error = "Bus complet : {$deja}/{$capacite} places déjà acceptées, il reste {$reste} place(s) "
                               . "pour {$row['nb_personnes']} personne(s) demandée(s).";
                    }
                }
            }

            if ($error !== null) {
                $this->db->rollBack();
                $this->driverFlash('error', $error);
                self::redirect('demandes-passagers');
            }

            $stmt = $this->db->prepare("UPDATE demandes_stop SET statut = :st WHERE id = :id AND statut = 'en_attente'");
            $stmt->execute(['st' => $decision, 'id' => (int) $row['id']]);
            $this->db->commit();

            $this->driverFlash('success', $decision === 'acceptee'
                ? "Demande acceptée : le passager voit maintenant « Acceptée »."
                : "Demande refusée.");
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Reponse demande error: ' . $e->getMessage());
            $this->driverFlash('error', "Une erreur est survenue. Veuillez réessayer.");
        }
        self::redirect('demandes-passagers');
    }
}
