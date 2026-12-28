<?php
// Parent of all controllers: database, rendering, access control
namespace App\Controllers;

use App\Models\Model;

abstract class Controller {
    public const STATIONS = ['Ariana', 'Centre Ville', 'Bab Saadoun', 'Le Bardo', 'Cité El Khadra'];

    protected \PDO $db;

    public function __construct() {
        $this->db = Model::db();
    }

    // Build the view, then put it inside the layout
    protected function render(string $view, array $data, string $title, string $nav, string $currentPage, string $bodyClass = ''): void {
        extract($data);
        $stations = self::STATIONS;

        ob_start();
        require __DIR__ . "/../views/$view.php";
        $content = ob_get_clean();

        require __DIR__ . '/../views/layout.php';
    }

    // Go to another page and stop
    protected static function redirect(string $page, array $query = []): void {
        $url = 'index.php?page=' . urlencode($page);
        if ($query) {
            $url .= '&' . http_build_query($query);
        }
        header('Location: ' . $url);
        exit;
    }

    // Admin pages only
    protected function requireAdmin(): void {
        if (($_SESSION['train_role'] ?? null) !== 'admin') {
            self::redirect('connexion-admin');
        }
    }

    // Logged-in users only
    protected function requireUser(): void {
        if (!isset($_SESSION['train_role'])) {
            self::redirect('connexion-utilisateur');
        }
    }

    protected function isPost(): bool {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    /* ---------- Petits outils de validation ---------- */

    protected static function isDate(string $v): bool {
        $d = \DateTime::createFromFormat('Y-m-d', $v);
        return $d !== false && $d->format('Y-m-d') === $v;
    }

    protected static function isTime(string $v): bool {
        return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $v);
    }

    // Keep a message for the next page
    protected static function flash(string $message): void {
        $_SESSION['train_flash'] = $message;
    }

    // Read the message once, then erase it
    protected static function popFlash(): string {
        $m = $_SESSION['train_flash'] ?? '';
        unset($_SESSION['train_flash']);
        return $m;
    }

    /* ---------- Listes communes pour les formulaires ---------- */

    // All lines, as objects
    protected function getLignes(): array {
        $rows = $this->db->query('SELECT * FROM train_lignes ORDER BY nom')->fetchAll();
        return array_map([\App\Models\LigneModel::class, 'fromArray'], $rows);
    }

    // All metros with their line name (JOIN)
    protected function getTrains(): array {
        $rows = $this->db->query(
            'SELECT t.*, l.nom AS ligne_nom FROM train_trains t JOIN train_lignes l ON l.id = t.ligne_id ORDER BY t.numero'
        )->fetchAll();
        return array_map([\App\Models\TrainModel::class, 'fromArray'], $rows);
    }

    // Does this line exist?
    protected function ligneExiste(int $id): bool {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM train_lignes WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // Find a metro id from its number
    protected function trainIdParNumero(string $numero): ?int {
        $stmt = $this->db->prepare('SELECT id FROM train_trains WHERE numero = :n');
        $stmt->execute(['n' => $numero]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }
}
