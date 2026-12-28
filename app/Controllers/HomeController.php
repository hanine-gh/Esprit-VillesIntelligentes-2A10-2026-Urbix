<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use PDO;
use PDOException;

/**
 * HomeController : page d'accueil d'Urbix.
 * Présente les 6 services et des chiffres calculés en direct dans la base commune urbix_db
 * (preuve que tous les modules partagent la même base).
 */
class HomeController extends Controller
{
    protected string $page      = 'home';
    protected string $title     = 'Accueil | Urbix';
    protected string $bodyClass = 'homepage is-preload';

    public function index(): void
    {
        $this->render('home', ['chiffres' => $this->chiffres()]);
    }

    /**
     * Chiffres en direct, un par module. Une table absente (fichier SQL pas encore importé)
     * ne bloque pas la page : le chiffre est simplement ignoré.
     */
    private function chiffres(): array
    {
        $requetes = [
            ['fa-bus',        'trajets de bus actifs',          "SELECT COUNT(*) FROM trajets WHERE statut = 'actif'"],
            ['fa-train',      'trains en circulation',          "SELECT COUNT(*) FROM train_trains WHERE etat = 'En circulation'"],
            ['fa-shuttle-van','louages au départ à venir',      'SELECT COUNT(*) FROM louage_horaires WHERE depart_at >= NOW()'],
            ['fa-bicycle',    'véhicules à louer disponibles',  "SELECT COUNT(*) FROM location_vehicules WHERE statut = 'disponible'"],
            ['fa-car-side',   'trajets de covoiturage ouverts', "SELECT COUNT(*) FROM covoiturage_trajets WHERE statut = 'ouvert' AND date_depart >= CURDATE()"],
            ['fa-ticket-alt', 'tickets de bus vendus',          "SELECT COUNT(*) FROM tickets WHERE statut IN ('payee', 'utilisee')"],
        ];

        $db = Database::getConnection();
        $chiffres = [];
        foreach ($requetes as [$icone, $libelle, $sql]) {
            try {
                $chiffres[] = ['icone' => $icone, 'libelle' => $libelle, 'valeur' => (int) $db->query($sql)->fetchColumn()];
            } catch (PDOException $e) {
                error_log('Accueil, chiffre ignoré : ' . $e->getMessage());
            }
        }
        return $chiffres;
    }
}
