<?php
namespace App\Controllers;

use App\Models\Horaire;
use App\Models\Station;

class SearchController extends Controller {

    // Formulaire de recherche : les villes proviennent de la base
    public function form(): void {
        $this->page      = 'search';
        $this->title     = 'Rechercher un louage | Urbix';
        $this->bodyClass = 'is-preload';

        $this->render('search', [
            'cities'      => Station::cities(),
            'departure'   => (string) ($_GET['departure'] ?? ''),
            'destination' => (string) ($_GET['destination'] ?? ''),
            'date'        => (string) ($_GET['date'] ?? ''),
            'seats'       => max(1, (int) ($_GET['seats'] ?? 1)),
        ]);
    }

    // Traite la recherche et affiche les départs réellement disponibles
    public function results(): void {
        $this->page      = 'results';
        $this->title     = 'Résultats de recherche | Urbix';
        $this->bodyClass = 'is-preload';

        $departure   = trim((string) ($_GET['departure'] ?? ''));
        $destination = trim((string) ($_GET['destination'] ?? ''));
        $date        = trim((string) ($_GET['date'] ?? ''));
        $seats       = max(1, (int) ($_GET['seats'] ?? 1));

        $errors  = [];
        $results = [];

        if ($departure === '' || $destination === '') {
            $errors[] = 'Veuillez choisir une ville de départ et une destination.';
        } elseif ($departure === $destination) {
            $errors[] = 'La ville de départ et la destination doivent être différentes.';
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $errors[] = 'Veuillez saisir une date de voyage valide.';
        }

        if (!$errors) {
            foreach (Horaire::search($departure, $destination, $date) as $row) {
                $dispo = Horaire::placesDisponibles($row);

                // On masque les départs sans assez de places pour le nombre de passagers demandé
                if ($dispo !== null && $dispo < $seats) {
                    continue;
                }

                $row['places_disponibles'] = $dispo;
                $results[] = $row;
            }
        }

        $this->render('results', [
            'departure'   => $departure,
            'destination' => $destination,
            'date'        => $date,
            'seats'       => $seats,
            'errors'      => $errors,
            'results'     => $results,
        ]);
    }

    // Détails d'un départ sélectionné depuis les résultats
    public function details(): void {
        $this->page      = 'details';
        $this->title     = 'Détails du louage | Urbix';
        $this->bodyClass = 'is-preload';

        $id   = (int) ($_GET['id'] ?? 0);
        $trip = $id > 0 ? Horaire::find($id) : null;

        $this->render('details', [
            'trip'             => $trip,
            'placesDisponibles' => $trip ? Horaire::placesDisponibles($trip) : null,
        ]);
    }
}
