<?php
namespace App\Controllers;

use App\Models\Crud;

class DashboardController extends Controller {
    protected string $page  = 'dashboard';
    protected string $title = 'Tableau de bord | Urbix';

    public function index(): void {
        $this->render('dashboard', [
            'stats' => [
                'vehicules'    => $this->count('louage_vehicules'),
                'chauffeurs'   => $this->count('louage_chauffeurs'),
                'reservations' => $this->count('louage_reservations'),
                'stations'     => $this->count('louage_stations'),
            ],
        ]);
    }

    // Nombre d'enregistrements d'une table (noms de tables internes et fixes)
    private function count(string $table): int {
        $rows = Crud::query('SELECT COUNT(*) AS total FROM `' . $table . '`');
        return (int) ($rows[0]['total'] ?? 0);
    }
}
