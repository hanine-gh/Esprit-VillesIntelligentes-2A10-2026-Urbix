<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Models\AccidentModel;
use PDO;

/**
 * AccidentController : déclarations d'accident des bus.
 * - Backoffice : liste des déclarations, filtre par statut, suivi (nouvelle -> en cours -> clôturée)
 * - Constat PDF : servi par PHP uniquement à l'admin ou au chauffeur qui l'a déposé
 *   (le dossier uploads/constats est interdit en accès direct par .htaccess).
 * La déclaration elle-même est faite par le chauffeur dans "Cas de mon bus" (ChauffeurController).
 */
class AccidentController extends Controller
{
    use UserFormTrait;   // verifyCsrfToken()
    use AdminTrait;      // requireAdmin(), flash(), popFlash(), intFromQuery(), intFromPost(), csrfOk()

    public const GRAVITES = [
        'leger' => 'Léger (dégâts matériels mineurs)',
        'moyen' => 'Moyen (le bus doit être réparé)',
        'grave' => 'Grave (bus immobilisé / blessés)',
    ];

    public const STATUTS = [
        'nouvelle' => 'Nouvelle',
        'en_cours' => 'En cours de traitement',
        'cloturee' => 'Clôturée',
    ];

    /** Règle métier : état du bus après un accident, selon la gravité (null = inchangé). */
    public const STATUT_BUS_APRES = [
        'leger' => null,
        'moyen' => 'maintenance',
        'grave' => 'hors_service',
    ];

    public const CONSTAT_MAX_OCTETS = 5 * 1024 * 1024; // 5 Mo

    protected string $title = 'Accidents | Backoffice';

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /** Dossier (hors accès web direct) où sont rangés les constats PDF. */
    public static function dossierConstats(): string
    {
        return dirname(__DIR__, 2) . '/uploads/constats';
    }

    // index.php?page=admin-accidents[&statut=nouvelle|en_cours|cloturee]
    public function indexAction(): void
    {
        $this->requireAdmin();

        $statut = isset($_GET['statut']) && is_string($_GET['statut']) && array_key_exists($_GET['statut'], self::STATUTS)
            ? $_GET['statut'] : '';

        $sql = 'SELECT a.*, b.matricule AS bus_matricule, u.nom AS chauffeur_nom, u.prenom AS chauffeur_prenom
                FROM bus_accidents a
                JOIN buses b      ON b.id = a.bus_id
                LEFT JOIN users u ON u.id = a.chauffeur_id';
        $params = [];
        if ($statut !== '') {
            $sql .= ' WHERE a.statut = :statut';
            $params['statut'] = $statut;
        }
        $sql .= " ORDER BY (a.statut = 'nouvelle') DESC, a.date_accident DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $accidents = array_map([AccidentModel::class, 'fromArray'], $stmt->fetchAll());

        // Compteurs par statut (pour les onglets)
        $compteurs = array_fill_keys(array_keys(self::STATUTS), 0);
        foreach ($this->db->query('SELECT statut, COUNT(*) AS n FROM bus_accidents GROUP BY statut')->fetchAll() as $row) {
            $compteurs[$row['statut']] = (int) $row['n'];
        }

        $this->page = 'admin-accidents';
        $this->render('admin_accidents', [
            'accidents' => $accidents,
            'statut'    => $statut,
            'statuts'   => self::STATUTS,
            'gravites'  => self::GRAVITES,
            'compteurs' => $compteurs,
            'flash'     => $this->popFlash(),
        ], 'layout_admin');
    }

    // index.php?page=admin-accident-statut  (POST + CSRF : id, statut)
    public function statutAction(): void
    {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->csrfOk()) {
            $this->flash('danger', 'Jeton de sécurité invalide. Veuillez réessayer.');
            self::redirect('admin-accidents');
        }

        $statut = isset($_POST['statut']) && is_string($_POST['statut']) ? $_POST['statut'] : '';
        if (!array_key_exists($statut, self::STATUTS)) {
            $this->flash('danger', 'Statut invalide.');
            self::redirect('admin-accidents');
        }

        $stmt = $this->db->prepare('UPDATE bus_accidents SET statut = :statut WHERE id = :id');
        $stmt->execute(['statut' => $statut, 'id' => $this->intFromPost('id')]);

        $this->flash($stmt->rowCount() > 0 ? 'success' : 'warning',
            $stmt->rowCount() > 0 ? 'Statut de la déclaration mis à jour : ' . self::STATUTS[$statut] . '.'
                                  : 'Aucune modification (déclaration introuvable ou statut identique).');
        self::redirect('admin-accidents');
    }

    // index.php?page=accident-constat&id=…  (affiche le PDF : admin ou chauffeur qui l'a déposé)
    public function constatAction(): void
    {
        AuthController::requireAuth();

        $stmt = $this->db->prepare('SELECT * FROM bus_accidents WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $this->intFromQuery('id')]);
        $row = $stmt->fetch();
        $accident = $row ? AccidentModel::fromArray($row) : null;

        // Droits vérifiés en base : rôle admin, ou chauffeur auteur de la déclaration
        $stmt = $this->db->prepare('SELECT role FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => (int) $_SESSION['user_id']]);
        $estAdmin = $stmt->fetchColumn() === 'admin';

        if (!$accident || (!$estAdmin && $accident->getChauffeurId() !== (int) $_SESSION['user_id'])) {
            http_response_code(403);
            exit("Accès refusé : ce constat ne vous concerne pas.");
        }

        // Nom de fichier toujours issu de la base (32 caractères hexadécimaux + .pdf) : pas de "../"
        $chemin = self::dossierConstats() . '/' . $accident->getConstatFichier();
        if (!preg_match('/^[a-f0-9]{32}\.pdf$/', $accident->getConstatFichier()) || !is_file($chemin)) {
            http_response_code(404);
            exit("Constat introuvable.");
        }

        // Le visualiseur PDF du navigateur ne doit pas être bloqué par le CSP des pages HTML
        header_remove('Content-Security-Policy');
        header('Content-Type: application/pdf');
        header('Content-Length: ' . filesize($chemin));
        header('Content-Disposition: inline; filename="' . addcslashes($accident->getConstatNom(), '"\\') . '"');
        header('Cache-Control: private, no-store');
        readfile($chemin);
        exit;
    }
}
