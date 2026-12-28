<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use PDO;

/**
 * MaintenanceController : intègre le module Maintenance (réparations) dans le site.
 *
 * Le module garde son code d'origine (app/Modules/Maintenance : contrôleurs, modèles, vues, routeur).
 * Ce contrôleur ajoute ce qui manquait pour l'intégration :
 *  - une seule entrée : index.php?page=maintenance&mpage=... (le routeur du module lit "mpage") ;
 *  - le login commun du site : le front (signaler / suivre une panne) exige d'être connecté,
 *    le backoffice (tableau de bord, signalements, ordres, techniciens) est réservé au super admin ;
 *  - un jeton CSRF ajouté à tous les formulaires POST du module, vérifié ici avant traitement ;
 *  - le design du site : la page du module est affichée dans le layout du site
 *    (navbar TXT pour le front, Mazer pour le backoffice) ; le style du module est limité à la zone .mnt.
 */
class MaintenanceController extends Controller
{
    use UserFormTrait;
    use AdminTrait;

    /** Pages du module accessibles aux utilisateurs connectés (front). Toutes les autres = backoffice. */
    private const PAGES_FRONT = ['accueil', 'frontoffice', 'confirmation', 'suivre'];

    /** Titre affiché par le site pour chaque page du module. */
    private const TITRES = [
        'accueil'           => 'Maintenance — Accueil',
        'frontoffice'       => 'Signaler une panne',
        'confirmation'      => 'Signalement enregistré',
        'suivre'            => 'Suivre un signalement',
        'backoffice'        => 'Maintenance — Tableau de bord',
        'signalements'      => 'Signalements de pannes',
        'ordres_reparation' => 'Ordres de réparation',
        'techniciens'       => 'Techniciens',
    ];

    /** Titre des pages ouvertes par une action (sans mpage). */
    private const TITRES_ACTIONS = [
        'modifier'            => 'Gérer un signalement',
        'ajouter_ordre'       => 'Créer un ordre de réparation',
        'details_ordre'       => "Détails de l'ordre de réparation",
        'ajouter_technicien'  => 'Ajouter un technicien',
        'modifier_technicien' => 'Modifier un technicien',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /** index.php?page=maintenance[&mpage=...][&action=...] */
    public function indexAction(): void
    {
        $mpage  = $this->lire('mpage');
        $action = $this->lire('action') ?? 'index';
        $front  = $this->estPageFront($mpage, $action);

        // 1. Contrôle d'accès avec le login commun du site
        if ($front) {
            AuthController::requireAuth();
        } else {
            $this->requireSuperAdmin();
        }

        // 2. CSRF : tout envoi de formulaire du module doit porter le jeton de la session
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$this->csrfOk()) {
            http_response_code(400);
            if ($action === 'analyser_panne') {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['succes' => false, 'message' => 'Jeton de sécurité invalide. Rechargez la page.']);
                return;
            }
            exit('Jeton de sécurité invalide. Rechargez la page et réessayez.');
        }

        // 3. Exécution du routeur d'origine du module (sa sortie HTML est capturée)
        ob_start();
        (static function (): void {
            require __DIR__ . '/../Modules/Maintenance/router.php';
        })();
        $html = (string) ob_get_clean();

        // Redirection (header Location) ou réponse JSON (assistant de diagnostic) : rien à habiller
        foreach (headers_list() as $h) {
            if (stripos($h, 'Location:') === 0 || stripos($h, 'Content-Type: application/json') === 0) {
                echo $html;
                return;
            }
        }

        // 4. Affichage dans le layout du site
        $mpageAffichee = $mpage ?? ($front ? 'accueil' : 'backoffice');
        $titre = ($mpage === null ? (self::TITRES_ACTIONS[$action] ?? null) : null)
            ?? self::TITRES[$mpageAffichee] ?? 'Maintenance';
        $this->title = $titre . ' | Urbix';
        $this->page  = $front ? 'maintenance' : 'admin-maintenance-' . $mpageAffichee;

        $this->render('maintenance', [
            'contenu'  => $this->preparerContenu($html),
            'front'    => $front,
            'titre'    => $titre,
            'mpage'    => $mpageAffichee,
            'extraCss' => ['assets/css/maintenance.css'],
            'extraJs'  => $front
                ? ['assets/js/maintenance.js']
                : ['assets/js/maintenance.js', 'assets/js/vendor/chart.umd.min.js', 'assets/js/maintenance-dashboard.js'],
        ], $front ? 'layout' : 'layout_admin');
    }

    /** Valeur texte d'un paramètre GET ou POST (null si absente ou invalide). */
    private function lire(string $cle): ?string
    {
        $v = $_GET[$cle] ?? $_POST[$cle] ?? null;
        return is_string($v) && preg_match('/^[a-z_]{1,40}$/', $v) ? $v : null;
    }

    /** Même logique que le routeur du module pour savoir si la page demandée est publique (front). */
    private function estPageFront(?string $mpage, string $action): bool
    {
        if ($mpage !== null) {
            // "ajouter" depuis le formulaire public garde mpage=frontoffice
            return in_array($mpage, self::PAGES_FRONT, true);
        }
        return in_array($action, ['index', 'analyser_panne'], true);
    }

    /**
     * Garde uniquement le contenu utile de la page du module (dans <main>, sinon <body>),
     * retire son en-tête et sa barre latérale (fournis par le site),
     * ajoute le jeton CSRF à chaque formulaire POST et désactive la validation HTML5
     * (le contrôle de saisie est fait en JavaScript et en PHP, comme dans tout le projet).
     */
    private function preparerContenu(string $html): string
    {
        if (preg_match('#<main\b[^>]*>(.*)</main>#si', $html, $m)) {
            $html = $m[1];
        } elseif (preg_match('#<body\b[^>]*>(.*)</body>#si', $html, $m)) {
            $html = $m[1];
        }
        $html = preg_replace('#<aside\b[^>]*class="sidebar".*?</aside>#si', '', $html) ?? $html;
        $html = preg_replace('#<header\b[^>]*>.*?</header>#si', '', $html, 1) ?? $html;

        $jeton = '<input type="hidden" name="csrf_token" value="' . e(AuthController::getCsrfToken()) . '">';
        $html = preg_replace_callback('#<form\b([^>]*)>#i', static function (array $m) use ($jeton): string {
            $attrs = $m[1];
            if (stripos($attrs, 'novalidate') === false) {
                $attrs .= ' novalidate';
            }
            $post = (bool) preg_match('/method\s*=\s*"post"/i', $attrs);
            return '<form' . $attrs . '>' . ($post ? $jeton : '');
        }, $html) ?? $html;

        return $html;
    }
}
