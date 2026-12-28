<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Models\CovoiturageAvisModel;
use App\Models\CovoiturageReservationModel;
use App\Models\CovoiturageTrajetModel;
use App\Models\CovoiturageVehiculeModel;
use DateTime;
use PDO;
use PDOException;

/**
 * CovoiturageAdminController : backoffice du module Covoiturage (super admin uniquement).
 * - Trajets : indicateurs, ajout, modification, statut (annuler / terminer / rouvrir), suppression
 * - Réservations : supervision, annulation (libère les places), suppression
 * - Véhicules : ajout, modification, suppression
 * - Avis : modération (suppression)
 * Les places disponibles d'un trajet sont toujours recalculées à partir des réservations acceptées.
 */
class CovoiturageAdminController extends Controller
{
    use UserFormTrait;  // verifyCsrfToken()
    use AdminTrait;     // requireSuperAdmin(), flash(), popFlash(), intFromQuery(), intFromPost(), csrfOk(), isValidTime()

    public const VILLES = ['Tunis', 'Ariana', 'Ben Arous', 'La Manouba', 'Bizerte', 'Nabeul', 'Hammamet', 'Sousse',
                           'Monastir', 'Mahdia', 'Sfax', 'Kairouan', 'Gabès', 'Djerba', 'Gafsa', 'Tozeur', 'Béja', 'Jendouba'];

    public const STATUTS_TRAJET = ['ouvert' => 'Ouvert', 'complet' => 'Complet', 'annule' => 'Annulé', 'termine' => 'Terminé'];
    public const STATUTS_RESERVATION = ['acceptee' => 'Acceptée', 'annulee' => 'Annulée', 'terminee' => 'Terminée'];
    public const BAGAGES = ['petit' => 'Petit', 'moyen' => 'Moyen', 'grand' => 'Grand'];

    protected string $page  = 'admin-covoiturage';
    protected string $title = 'Covoiturage | Backoffice Smart City';

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    // =====================================================================
    // OUTILS
    // =====================================================================

    private function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    /** Début de toute action POST : super admin + POST + CSRF, sinon retour à la page $page. */
    private function debutAction(string $page): void
    {
        $this->requireSuperAdmin();
        if (!$this->isPost()) {
            self::redirect($page);
        }
        if (!$this->csrfOk()) {
            $this->flash('danger', 'Session expirée, veuillez réessayer.');
            self::redirect($page);
        }
    }

    /** Texte d'un champ POST (nettoyé). */
    private function post(string $key): string
    {
        $v = $_POST[$key] ?? '';
        return is_string($v) ? trim($v) : '';
    }

    /** Erreurs + anciennes valeurs d'un formulaire, gardées le temps d'une redirection. */
    private function garderFormulaire(string $cle, array $erreurs, array $old): void
    {
        $_SESSION['covoit_form'][$cle] = ['erreurs' => $erreurs, 'old' => $old];
    }

    private function lireFormulaire(string $cle): array
    {
        $f = $_SESSION['covoit_form'][$cle] ?? ['erreurs' => [], 'old' => null];
        unset($_SESSION['covoit_form'][$cle]);
        return $f;
    }

    private static function isDate(string $v): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $v);
        return $d !== false && $d->format('Y-m-d') === $v;
    }

    private static function isVille(string $v): bool
    {
        return (bool) preg_match("/^[\p{L}][\p{L} '.-]{1,59}$/u", $v);
    }

    /** Conducteurs possibles : comptes "covoiturage" (+ ceux qui ont déjà des trajets). */
    private function conducteurs(): array
    {
        return $this->db->query(
            "SELECT id, CONCAT(prenom, ' ', nom) AS nom_complet FROM users
             WHERE role = 'user' AND (type_service = 'covoiturage'
                   OR id IN (SELECT conducteur_id FROM covoiturage_trajets)
                   OR id IN (SELECT user_id FROM covoiturage_vehicules WHERE user_id IS NOT NULL))
             ORDER BY prenom, nom"
        )->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** @return CovoiturageVehiculeModel[] */
    private function vehicules(): array
    {
        $rows = $this->db->query(
            "SELECT v.*, CONCAT(u.prenom, ' ', u.nom) AS proprietaire_nom,
                    (SELECT COUNT(*) FROM covoiturage_trajets t WHERE t.vehicule_id = v.id) AS nb_trajets
             FROM covoiturage_vehicules v LEFT JOIN users u ON u.id = v.user_id
             ORDER BY v.id"
        )->fetchAll();
        return array_map([CovoiturageVehiculeModel::class, 'fromArray'], $rows);
    }

    private function findTrajet(int $id): ?CovoiturageTrajetModel
    {
        $stmt = $this->db->prepare('SELECT * FROM covoiturage_trajets WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? CovoiturageTrajetModel::fromArray($row) : null;
    }

    private function findVehicule(int $id): ?CovoiturageVehiculeModel
    {
        $stmt = $this->db->prepare('SELECT * FROM covoiturage_vehicules WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? CovoiturageVehiculeModel::fromArray($row) : null;
    }

    /** Places réservées (réservations acceptées) d'un trajet. */
    private function placesReservees(int $trajetId): int
    {
        $stmt = $this->db->prepare("SELECT COALESCE(SUM(nb_places), 0) FROM covoiturage_reservations WHERE trajet_id = :t AND statut = 'acceptee'");
        $stmt->execute(['t' => $trajetId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Recalcule les places disponibles d'un trajet à partir des réservations acceptées,
     * et passe automatiquement un trajet ouvert/complet en "complet" ou "ouvert".
     */
    private function recalculer(int $trajetId): void
    {
        $this->db->prepare(
            "UPDATE covoiturage_trajets t
             SET t.places_disponibles = GREATEST(0, t.places_total - (
                     SELECT COALESCE(SUM(r.nb_places), 0) FROM covoiturage_reservations r
                     WHERE r.trajet_id = t.id AND r.statut = 'acceptee')),
                 t.statut = CASE
                     WHEN t.statut IN ('ouvert', 'complet') AND t.places_total - (
                         SELECT COALESCE(SUM(r2.nb_places), 0) FROM covoiturage_reservations r2
                         WHERE r2.trajet_id = t.id AND r2.statut = 'acceptee') <= 0 THEN 'complet'
                     WHEN t.statut IN ('ouvert', 'complet') THEN 'ouvert'
                     ELSE t.statut END
             WHERE t.id = :id"
        )->execute(['id' => $trajetId]);
    }

    /** Annuler un trajet annule ses réservations ; le terminer termine ses réservations. */
    private function appliquerStatutAuxReservations(int $trajetId, string $statut): void
    {
        if ($statut === 'annule') {
            $this->db->prepare("UPDATE covoiturage_reservations SET statut = 'annulee' WHERE trajet_id = :t AND statut = 'acceptee'")
                ->execute(['t' => $trajetId]);
        } elseif ($statut === 'termine') {
            $this->db->prepare("UPDATE covoiturage_reservations SET statut = 'terminee' WHERE trajet_id = :t AND statut = 'acceptee'")
                ->execute(['t' => $trajetId]);
        }
    }

    // =====================================================================
    // TRAJETS (tableau de bord du module)
    // =====================================================================

    // index.php?page=admin-covoiturage  (?statut=... pour filtrer, ?edit=ID pour modifier)
    public function indexAction(): void
    {
        $this->requireSuperAdmin();

        $filtre = $_GET['statut'] ?? 'tous';
        if (!is_string($filtre) || ($filtre !== 'tous' && !isset(self::STATUTS_TRAJET[$filtre]))) {
            $filtre = 'tous';
        }

        $sql = "SELECT t.*, u.nom AS conducteur_nom, u.prenom AS conducteur_prenom, u.telephone AS conducteur_telephone,
                       v.marque AS vehicule_marque, v.modele AS vehicule_modele, v.couleur AS vehicule_couleur
                FROM covoiturage_trajets t
                JOIN users u ON u.id = t.conducteur_id
                LEFT JOIN covoiturage_vehicules v ON v.id = t.vehicule_id";
        $params = [];
        if ($filtre !== 'tous') {
            $sql .= ' WHERE t.statut = :s';
            $params['s'] = $filtre;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY t.date_depart DESC, t.heure_depart DESC');
        $stmt->execute($params);
        $trajets = array_map([CovoiturageTrajetModel::class, 'fromArray'], $stmt->fetchAll());

        $parStatut = $this->db->query('SELECT statut, COUNT(*) FROM covoiturage_trajets GROUP BY statut')->fetchAll(PDO::FETCH_KEY_PAIR);
        $kpis = [
            'trajets'      => array_sum(array_map('intval', $parStatut)),
            'ouverts'      => (int) ($parStatut['ouvert'] ?? 0) + (int) ($parStatut['complet'] ?? 0),
            'reservations' => (int) $this->db->query("SELECT COUNT(*) FROM covoiturage_reservations WHERE statut = 'acceptee'")->fetchColumn(),
            'vehicules'    => (int) $this->db->query('SELECT COUNT(*) FROM covoiturage_vehicules')->fetchColumn(),
            'revenus'      => (float) $this->db->query("SELECT COALESCE(SUM(prix_total), 0) FROM covoiturage_reservations WHERE statut IN ('acceptee', 'terminee')")->fetchColumn(),
            'note'         => $this->db->query('SELECT ROUND(AVG(note), 1) FROM covoiturage_avis')->fetchColumn(),
        ];

        // Formulaire : ajout (vide) ou modification (?edit=ID), ou valeurs saisies après une erreur
        $saisie = $this->lireFormulaire('trajet');
        $editId = $this->intFromQuery('edit');
        $form = [
            'id' => 0, 'conducteur_id' => '', 'vehicule_id' => '', 'ville_depart' => '', 'ville_arrivee' => '',
            'point_rencontre' => '', 'date_depart' => date('Y-m-d', strtotime('+1 day')), 'heure_depart' => '08:00',
            'duree_estimee_min' => '', 'prix_place' => '', 'places_total' => '4', 'bagages' => 'moyen',
            'fumeur' => 0, 'animaux' => 0, 'description' => '', 'statut' => 'ouvert',
        ];
        if ($editId > 0) {
            $t = $this->findTrajet($editId);
            if ($t === null) {
                $this->flash('danger', 'Trajet introuvable.');
                self::redirect('admin-covoiturage');
            }
            $form = [
                'id' => $t->getId(), 'conducteur_id' => (string) $t->getConducteurId(), 'vehicule_id' => (string) ($t->getVehiculeId() ?? ''),
                'ville_depart' => $t->getVilleDepart(), 'ville_arrivee' => $t->getVilleArrivee(),
                'point_rencontre' => (string) $t->getPointRencontre(), 'date_depart' => $t->getDateDepart(),
                'heure_depart' => substr($t->getHeureDepart(), 0, 5), 'duree_estimee_min' => (string) ($t->getDureeEstimeeMin() ?? ''),
                'prix_place' => (string) $t->getPrixPlace(), 'places_total' => (string) $t->getPlacesTotal(),
                'bagages' => $t->getBagages(), 'fumeur' => $t->getFumeur(), 'animaux' => $t->getAnimaux(),
                'description' => (string) $t->getDescription(), 'statut' => $t->getStatut(),
            ];
        }
        if (is_array($saisie['old'])) {
            $form = array_merge($form, $saisie['old']);
        }

        $this->page = 'admin-covoiturage';
        $this->render('admin_covoiturage', [
            'trajets'      => $trajets,
            'kpis'         => $kpis,
            'filtre'       => $filtre,
            'statuts'      => self::STATUTS_TRAJET,
            'bagages'      => self::BAGAGES,
            'villes'       => self::VILLES,
            'conducteurs'  => $this->conducteurs(),
            'vehicules'    => $this->vehicules(),
            'form'         => $form,
            'erreurs'      => $saisie['erreurs'],
            'flash'        => $this->popFlash(),
        ], 'layout_admin');
    }

    // index.php?page=admin-covoiturage-trajet-save (POST) : ajout (id = 0) ou modification
    public function trajetSaveAction(): void
    {
        $this->debutAction('admin-covoiturage');

        $id = $this->intFromPost();
        $d = [
            'id'                => $id,
            'conducteur_id'     => $this->post('conducteur_id'),
            'vehicule_id'       => $this->post('vehicule_id'),
            'ville_depart'      => $this->post('ville_depart'),
            'ville_arrivee'     => $this->post('ville_arrivee'),
            'point_rencontre'   => $this->post('point_rencontre'),
            'date_depart'       => $this->post('date_depart'),
            'heure_depart'      => $this->post('heure_depart'),
            'duree_estimee_min' => $this->post('duree_estimee_min'),
            'prix_place'        => str_replace(',', '.', $this->post('prix_place')),
            'places_total'      => $this->post('places_total'),
            'bagages'           => $this->post('bagages'),
            'fumeur'            => isset($_POST['fumeur']) ? 1 : 0,
            'animaux'           => isset($_POST['animaux']) ? 1 : 0,
            'description'       => $this->post('description'),
            'statut'            => $this->post('statut') ?: 'ouvert',
        ];

        $existant = null;
        if ($id > 0) {
            $existant = $this->findTrajet($id);
            if ($existant === null) {
                $this->flash('danger', 'Trajet introuvable.');
                self::redirect('admin-covoiturage');
            }
        }

        // --- Contrôle de saisie (côté serveur) ---
        $erreurs = [];
        $conducteurs = $this->conducteurs();
        if (!ctype_digit($d['conducteur_id']) || !isset($conducteurs[(int) $d['conducteur_id']])) {
            $erreurs[] = 'Choisissez un conducteur.';
        }
        $vehiculeId = null;
        if ($d['vehicule_id'] !== '') {
            $v = ctype_digit($d['vehicule_id']) ? $this->findVehicule((int) $d['vehicule_id']) : null;
            if ($v === null) {
                $erreurs[] = 'Véhicule invalide.';
            } elseif ($v->getUserId() !== null && (string) $v->getUserId() !== $d['conducteur_id']) {
                $erreurs[] = "Ce véhicule n'appartient pas au conducteur choisi.";
            } else {
                $vehiculeId = $v->getId();
            }
        }
        if (!self::isVille($d['ville_depart'])) {
            $erreurs[] = 'Ville de départ invalide (lettres uniquement, 2 à 60 caractères).';
        }
        if (!self::isVille($d['ville_arrivee'])) {
            $erreurs[] = "Ville d'arrivée invalide (lettres uniquement, 2 à 60 caractères).";
        }
        if ($d['ville_depart'] !== '' && mb_strtolower($d['ville_depart']) === mb_strtolower($d['ville_arrivee'])) {
            $erreurs[] = "La ville d'arrivée doit être différente de la ville de départ.";
        }
        if (mb_strlen($d['point_rencontre']) > 150) {
            $erreurs[] = 'Point de rencontre : 150 caractères au maximum.';
        }
        if (!self::isDate($d['date_depart'])) {
            $erreurs[] = 'Date de départ invalide.';
        } elseif ($id === 0 && $d['date_depart'] < date('Y-m-d')) {
            $erreurs[] = 'La date de départ ne peut pas être dans le passé.';
        }
        if (!$this->isValidTime($d['heure_depart'])) {
            $erreurs[] = 'Heure de départ invalide (HH:MM).';
        }
        if ($d['duree_estimee_min'] !== '' && (!ctype_digit($d['duree_estimee_min']) || (int) $d['duree_estimee_min'] < 1 || (int) $d['duree_estimee_min'] > 1440)) {
            $erreurs[] = 'Durée estimée : nombre de minutes entre 1 et 1440.';
        }
        if (!is_numeric($d['prix_place']) || (float) $d['prix_place'] < 0.5 || (float) $d['prix_place'] > 1000) {
            $erreurs[] = 'Prix par place : entre 0,5 et 1000 DT.';
        }
        $reservees = $id > 0 ? $this->placesReservees($id) : 0;
        if (!ctype_digit($d['places_total']) || (int) $d['places_total'] < 1 || (int) $d['places_total'] > 8) {
            $erreurs[] = 'Nombre de places : entre 1 et 8.';
        } elseif ((int) $d['places_total'] < $reservees) {
            $erreurs[] = "Nombre de places trop petit : $reservees place(s) déjà réservée(s).";
        }
        if (!isset(self::BAGAGES[$d['bagages']])) {
            $erreurs[] = 'Taille des bagages invalide.';
        }
        if (mb_strlen($d['description']) > 255) {
            $erreurs[] = 'Description : 255 caractères au maximum.';
        }
        if (!in_array($d['statut'], ['ouvert', 'complet', 'annule', 'termine'], true)) {
            $erreurs[] = 'Statut invalide.';
        }

        if ($erreurs) {
            $this->garderFormulaire('trajet', $erreurs, $d);
            self::redirect('admin-covoiturage', $id > 0 ? ['edit' => $id] : []);
        }

        $statut = $d['statut'] === 'complet' ? 'ouvert' : $d['statut']; // "complet" est calculé automatiquement
        $valeurs = [
            'conducteur'  => (int) $d['conducteur_id'],
            'vehicule'    => $vehiculeId,
            'depart'      => $d['ville_depart'],
            'arrivee'     => $d['ville_arrivee'],
            'rdv'         => $d['point_rencontre'] !== '' ? $d['point_rencontre'] : null,
            'date'        => $d['date_depart'],
            'heure'       => $d['heure_depart'] . ':00',
            'duree'       => $d['duree_estimee_min'] !== '' ? (int) $d['duree_estimee_min'] : null,
            'prix'        => round((float) $d['prix_place'], 3),
            'total'       => (int) $d['places_total'],
            'dispo'       => (int) $d['places_total'] - $reservees,
            'bagages'     => $d['bagages'],
            'fumeur'      => $d['fumeur'],
            'animaux'     => $d['animaux'],
            'description' => $d['description'] !== '' ? $d['description'] : null,
            'statut'      => $statut,
        ];

        $this->db->beginTransaction();
        if ($id === 0) {
            $this->db->prepare(
                'INSERT INTO covoiturage_trajets (conducteur_id, vehicule_id, ville_depart, ville_arrivee, point_rencontre, date_depart,
                        heure_depart, duree_estimee_min, prix_place, places_total, places_disponibles, bagages, fumeur, animaux, description, statut)
                 VALUES (:conducteur, :vehicule, :depart, :arrivee, :rdv, :date, :heure, :duree, :prix, :total, :dispo, :bagages,
                        :fumeur, :animaux, :description, :statut)'
            )->execute($valeurs);
            $id = (int) $this->db->lastInsertId();
            $message = 'Trajet ' . $d['ville_depart'] . ' → ' . $d['ville_arrivee'] . ' ajouté.';
        } else {
            $this->db->prepare(
                'UPDATE covoiturage_trajets SET conducteur_id = :conducteur, vehicule_id = :vehicule, ville_depart = :depart,
                        ville_arrivee = :arrivee, point_rencontre = :rdv, date_depart = :date, heure_depart = :heure,
                        duree_estimee_min = :duree, prix_place = :prix, places_total = :total, places_disponibles = :dispo,
                        bagages = :bagages, fumeur = :fumeur, animaux = :animaux, description = :description, statut = :statut
                 WHERE id = :id'
            )->execute($valeurs + ['id' => $id]);
            if ($existant !== null && $existant->getStatut() !== $statut) {
                $this->appliquerStatutAuxReservations($id, $statut);
            }
            $message = 'Trajet ' . $d['ville_depart'] . ' → ' . $d['ville_arrivee'] . ' modifié.';
        }
        $this->recalculer($id);
        $this->db->commit();

        $this->flash('success', $message);
        self::redirect('admin-covoiturage');
    }

    // index.php?page=admin-covoiturage-trajet-statut (POST) : annuler / terminer / rouvrir
    public function trajetStatutAction(): void
    {
        $this->debutAction('admin-covoiturage');
        $t = $this->findTrajet($this->intFromPost());
        $statut = $this->post('statut');

        // nouveau statut => statuts actuels autorisés
        $permis = [
            'annule'  => ['ouvert', 'complet'],
            'termine' => ['ouvert', 'complet'],
            'ouvert'  => ['annule'],
        ];
        if ($t === null || !isset($permis[$statut]) || !in_array($t->getStatut(), $permis[$statut], true)) {
            $this->flash('danger', 'Changement de statut impossible.');
            self::redirect('admin-covoiturage');
        }

        $this->db->beginTransaction();
        $this->db->prepare('UPDATE covoiturage_trajets SET statut = :s WHERE id = :id')->execute(['s' => $statut, 'id' => $t->getId()]);
        $this->appliquerStatutAuxReservations((int) $t->getId(), $statut);
        $this->recalculer((int) $t->getId());
        $this->db->commit();

        $libelles = ['annule' => 'annulé (réservations annulées)', 'termine' => 'terminé', 'ouvert' => 'rouvert'];
        $this->flash('success', 'Trajet ' . $t->getVilleDepart() . ' → ' . $t->getVilleArrivee() . ' ' . $libelles[$statut] . '.');
        self::redirect('admin-covoiturage');
    }

    // index.php?page=admin-covoiturage-trajet-delete (POST)
    public function trajetDeleteAction(): void
    {
        $this->debutAction('admin-covoiturage');
        $t = $this->findTrajet($this->intFromPost());
        if ($t === null) {
            $this->flash('danger', 'Trajet introuvable.');
        } else {
            // Les réservations et avis du trajet sont supprimés avec lui (ON DELETE CASCADE)
            $this->db->prepare('DELETE FROM covoiturage_trajets WHERE id = :id')->execute(['id' => $t->getId()]);
            $this->flash('success', 'Trajet ' . $t->getVilleDepart() . ' → ' . $t->getVilleArrivee() . ' supprimé.');
        }
        self::redirect('admin-covoiturage');
    }

    // =====================================================================
    // RÉSERVATIONS
    // =====================================================================

    // index.php?page=admin-covoiturage-reservations (?statut=...)
    public function reservationsAction(): void
    {
        $this->requireSuperAdmin();

        $filtre = $_GET['statut'] ?? 'tous';
        if (!is_string($filtre) || ($filtre !== 'tous' && !isset(self::STATUTS_RESERVATION[$filtre]))) {
            $filtre = 'tous';
        }

        $sql = "SELECT r.*, t.ville_depart, t.ville_arrivee, t.date_depart, t.heure_depart, t.point_rencontre,
                       c.nom AS conducteur_nom, c.prenom AS conducteur_prenom, c.telephone AS conducteur_telephone,
                       CONCAT(p.prenom, ' ', p.nom) AS passager_nom
                FROM covoiturage_reservations r
                JOIN covoiturage_trajets t ON t.id = r.trajet_id
                JOIN users c ON c.id = t.conducteur_id
                JOIN users p ON p.id = r.passager_id";
        $params = [];
        if ($filtre !== 'tous') {
            $sql .= ' WHERE r.statut = :s';
            $params['s'] = $filtre;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY r.date_reservation DESC');
        $stmt->execute($params);
        $reservations = array_map(static function (array $row): CovoiturageReservationModel {
            $r = CovoiturageReservationModel::fromArray($row);
            $r->setPassagerNom((string) ($row['passager_nom'] ?? ''));
            return $r;
        }, $stmt->fetchAll());

        $this->page  = 'admin-covoiturage-reservations';
        $this->title = 'Réservations covoiturage | Backoffice Smart City';
        $this->render('admin_covoiturage_reservations', [
            'reservations' => $reservations,
            'filtre'       => $filtre,
            'statuts'      => self::STATUTS_RESERVATION,
            'flash'        => $this->popFlash(),
        ], 'layout_admin');
    }

    // index.php?page=admin-covoiturage-reservation-annuler (POST) : annule et libère les places
    public function reservationAnnulerAction(): void
    {
        $this->debutAction('admin-covoiturage-reservations');
        $stmt = $this->db->prepare("SELECT * FROM covoiturage_reservations WHERE id = :id AND statut = 'acceptee'");
        $stmt->execute(['id' => $this->intFromPost()]);
        $r = $stmt->fetch();

        if (!$r) {
            $this->flash('danger', "Cette réservation ne peut pas être annulée.");
        } else {
            $this->db->beginTransaction();
            $this->db->prepare("UPDATE covoiturage_reservations SET statut = 'annulee' WHERE id = :id")->execute(['id' => $r['id']]);
            $this->recalculer((int) $r['trajet_id']);
            $this->db->commit();
            $this->flash('success', 'Réservation n°' . (int) $r['id'] . ' annulée, ' . (int) $r['nb_places'] . ' place(s) libérée(s).');
        }
        self::redirect('admin-covoiturage-reservations', $this->filtreRetour());
    }

    // index.php?page=admin-covoiturage-reservation-delete (POST)
    public function reservationDeleteAction(): void
    {
        $this->debutAction('admin-covoiturage-reservations');
        $stmt = $this->db->prepare('SELECT * FROM covoiturage_reservations WHERE id = :id');
        $stmt->execute(['id' => $this->intFromPost()]);
        $r = $stmt->fetch();

        if (!$r) {
            $this->flash('danger', 'Réservation introuvable.');
        } else {
            $this->db->beginTransaction();
            $this->db->prepare('DELETE FROM covoiturage_reservations WHERE id = :id')->execute(['id' => $r['id']]);
            $this->recalculer((int) $r['trajet_id']);
            $this->db->commit();
            $this->flash('success', 'Réservation n°' . (int) $r['id'] . ' supprimée.');
        }
        self::redirect('admin-covoiturage-reservations', $this->filtreRetour());
    }

    private function filtreRetour(): array
    {
        $f = $this->post('filtre');
        return isset(self::STATUTS_RESERVATION[$f]) ? ['statut' => $f] : [];
    }

    // =====================================================================
    // VÉHICULES
    // =====================================================================

    // index.php?page=admin-covoiturage-vehicules (?edit=ID pour modifier)
    public function vehiculesAction(): void
    {
        $this->requireSuperAdmin();

        $saisie = $this->lireFormulaire('vehicule');
        $form = ['id' => 0, 'user_id' => '', 'marque' => '', 'modele' => '', 'couleur' => '',
                 'immatriculation' => '', 'nb_places' => '4', 'climatisation' => 1];
        $editId = $this->intFromQuery('edit');
        if ($editId > 0) {
            $v = $this->findVehicule($editId);
            if ($v === null) {
                $this->flash('danger', 'Véhicule introuvable.');
                self::redirect('admin-covoiturage-vehicules');
            }
            $form = ['id' => $v->getId(), 'user_id' => (string) ($v->getUserId() ?? ''), 'marque' => $v->getMarque(),
                     'modele' => $v->getModele(), 'couleur' => (string) $v->getCouleur(), 'immatriculation' => $v->getImmatriculation(),
                     'nb_places' => (string) $v->getNbPlaces(), 'climatisation' => $v->getClimatisation()];
        }
        if (is_array($saisie['old'])) {
            $form = array_merge($form, $saisie['old']);
        }

        $this->page  = 'admin-covoiturage-vehicules';
        $this->title = 'Véhicules covoiturage | Backoffice Smart City';
        $this->render('admin_covoiturage_vehicules', [
            'vehicules'   => $this->vehicules(),
            'conducteurs' => $this->conducteurs(),
            'form'        => $form,
            'erreurs'     => $saisie['erreurs'],
            'flash'       => $this->popFlash(),
        ], 'layout_admin');
    }

    // index.php?page=admin-covoiturage-vehicule-save (POST) : ajout (id = 0) ou modification
    public function vehiculeSaveAction(): void
    {
        $this->debutAction('admin-covoiturage-vehicules');

        $id = $this->intFromPost();
        $d = [
            'id'              => $id,
            'user_id'         => $this->post('user_id'),
            'marque'          => $this->post('marque'),
            'modele'          => $this->post('modele'),
            'couleur'         => $this->post('couleur'),
            'immatriculation' => mb_strtoupper($this->post('immatriculation')),
            'nb_places'       => $this->post('nb_places'),
            'climatisation'   => isset($_POST['climatisation']) ? 1 : 0,
        ];

        if ($id > 0 && $this->findVehicule($id) === null) {
            $this->flash('danger', 'Véhicule introuvable.');
            self::redirect('admin-covoiturage-vehicules');
        }

        $erreurs = [];
        $conducteurs = $this->conducteurs();
        if (!ctype_digit($d['user_id']) || !isset($conducteurs[(int) $d['user_id']])) {
            $erreurs[] = 'Choisissez le conducteur propriétaire.';
        }
        if (!preg_match("/^[\p{L}0-9][\p{L}0-9 '.-]{0,59}$/u", $d['marque'])) {
            $erreurs[] = 'Marque invalide (60 caractères au maximum).';
        }
        if (!preg_match("/^[\p{L}0-9][\p{L}0-9 '.-]{0,59}$/u", $d['modele'])) {
            $erreurs[] = 'Modèle invalide (60 caractères au maximum).';
        }
        if ($d['couleur'] !== '' && !preg_match("/^[\p{L}][\p{L} -]{0,29}$/u", $d['couleur'])) {
            $erreurs[] = 'Couleur invalide (lettres uniquement, 30 caractères au maximum).';
        }
        if (!preg_match('/^[0-9A-Z ]{4,30}$/', $d['immatriculation'])) {
            $erreurs[] = 'Immatriculation invalide (ex : 215 TU 4521).';
        }
        if (!ctype_digit($d['nb_places']) || (int) $d['nb_places'] < 1 || (int) $d['nb_places'] > 8) {
            $erreurs[] = 'Nombre de places : entre 1 et 8.';
        }

        if (!$erreurs) {
            $valeurs = [
                'user'    => (int) $d['user_id'],
                'marque'  => $d['marque'],
                'modele'  => $d['modele'],
                'couleur' => $d['couleur'] !== '' ? $d['couleur'] : null,
                'imm'     => $d['immatriculation'],
                'places'  => (int) $d['nb_places'],
                'clim'    => $d['climatisation'],
            ];
            try {
                if ($id === 0) {
                    $this->db->prepare(
                        'INSERT INTO covoiturage_vehicules (user_id, marque, modele, couleur, immatriculation, nb_places, climatisation)
                         VALUES (:user, :marque, :modele, :couleur, :imm, :places, :clim)'
                    )->execute($valeurs);
                    $this->flash('success', 'Véhicule ' . $d['marque'] . ' ' . $d['modele'] . ' ajouté.');
                } else {
                    $this->db->prepare(
                        'UPDATE covoiturage_vehicules SET user_id = :user, marque = :marque, modele = :modele, couleur = :couleur,
                                immatriculation = :imm, nb_places = :places, climatisation = :clim
                         WHERE id = :id'
                    )->execute($valeurs + ['id' => $id]);
                    $this->flash('success', 'Véhicule ' . $d['marque'] . ' ' . $d['modele'] . ' modifié.');
                }
                self::redirect('admin-covoiturage-vehicules');
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
                $erreurs[] = 'Cette immatriculation est déjà utilisée par un autre véhicule.';
            }
        }

        $this->garderFormulaire('vehicule', $erreurs, $d);
        self::redirect('admin-covoiturage-vehicules', $id > 0 ? ['edit' => $id] : []);
    }

    // index.php?page=admin-covoiturage-vehicule-delete (POST)
    public function vehiculeDeleteAction(): void
    {
        $this->debutAction('admin-covoiturage-vehicules');
        $v = $this->findVehicule($this->intFromPost());
        if ($v === null) {
            $this->flash('danger', 'Véhicule introuvable.');
        } else {
            // Les trajets qui utilisaient ce véhicule restent, sans véhicule (ON DELETE SET NULL)
            $this->db->prepare('DELETE FROM covoiturage_vehicules WHERE id = :id')->execute(['id' => $v->getId()]);
            $this->flash('success', 'Véhicule ' . $v->getMarque() . ' ' . $v->getModele() . ' supprimé.');
        }
        self::redirect('admin-covoiturage-vehicules');
    }

    // =====================================================================
    // AVIS
    // =====================================================================

    // index.php?page=admin-covoiturage-avis
    public function avisAction(): void
    {
        $this->requireSuperAdmin();

        $rows = $this->db->query(
            "SELECT a.*, CONCAT(au.prenom, ' ', au.nom) AS auteur_nom, CONCAT(co.prenom, ' ', co.nom) AS conducteur_nom,
                    CONCAT(t.ville_depart, ' → ', t.ville_arrivee, ' (', DATE_FORMAT(t.date_depart, '%d/%m/%Y'), ')') AS trajet_libelle
             FROM covoiturage_avis a
             JOIN users au ON au.id = a.auteur_id
             JOIN users co ON co.id = a.conducteur_id
             JOIN covoiturage_trajets t ON t.id = a.trajet_id
             ORDER BY a.date_avis DESC"
        )->fetchAll();

        $this->page  = 'admin-covoiturage-avis';
        $this->title = 'Avis covoiturage | Backoffice Smart City';
        $this->render('admin_covoiturage_avis', [
            'avis'  => array_map([CovoiturageAvisModel::class, 'fromArray'], $rows),
            'flash' => $this->popFlash(),
        ], 'layout_admin');
    }

    // index.php?page=admin-covoiturage-avis-delete (POST)
    public function avisDeleteAction(): void
    {
        $this->debutAction('admin-covoiturage-avis');
        $stmt = $this->db->prepare('DELETE FROM covoiturage_avis WHERE id = :id');
        $stmt->execute(['id' => $this->intFromPost()]);
        $stmt->rowCount()
            ? $this->flash('success', 'Avis supprimé.')
            : $this->flash('danger', 'Avis introuvable.');
        self::redirect('admin-covoiturage-avis');
    }
}
