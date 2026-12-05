<?php
namespace App\Controllers;

class PageController extends Controller {
    private const PAGES = [
        'home'              => ['title' => 'Accueil | Urbix',                'view' => 'home',              'body' => 'is-preload'],
        'louages'           => ['title' => 'Louages | Urbix',             'view' => 'louages',           'body' => 'is-preload'],
        'car'               => ['title' => 'Voiture | Urbix',                 'view' => 'car',               'body' => 'is-preload'],
        'covoiturage'       => ['title' => 'Covoiturage | Urbix',         'view' => 'covoiturage',       'body' => 'is-preload'],
        'metro'             => ['title' => 'Métro | Urbix',               'view' => 'metro',             'body' => 'is-preload'],
        'location-voitures' => ['title' => 'Location des voitures | Urbix', 'view' => 'location-voitures', 'body' => 'is-preload'],
        'mecanique'         => ['title' => 'Mécanique | Urbix',           'view' => 'mecanique',         'body' => 'is-preload'],
        'search'            => ['title' => 'Rechercher un louage | Urbix',      'view' => 'search',            'body' => 'is-preload'],
        'results'           => ['title' => 'Résultats de recherche | Urbix',      'view' => 'results',           'body' => 'is-preload'],
        'details'           => ['title' => 'Détails du louage | Urbix',      'view' => 'details',           'body' => 'is-preload'],
        'reservation'       => ['title' => 'Réservation de place | Urbix',    'view' => 'reservation',       'body' => 'is-preload'],
        'stations'          => ['title' => 'Stations de louage | Urbix',     'view' => 'stations',          'body' => 'is-preload'],
        'tracking'          => ['title' => 'Suivi du louage | Urbix',     'view' => 'tracking',          'body' => 'is-preload'],
        'my-reservations'   => ['title' => 'Mes réservations | Urbix',     'view' => 'my-reservations',   'body' => 'is-preload'],
        'profile'           => ['title' => 'Mon profil | Urbix',          'view' => 'profile',           'body' => 'is-preload'],
        'login'             => ['title' => 'Connexion client | Urbix',        'view' => 'login',             'body' => 'is-preload'],
        'register'          => ['title' => 'Inscription client | Urbix', 'view' => 'register',          'body' => 'is-preload'],
    ];

    public function show(): void {
        $key = $_GET['page'] ?? 'home';

        if (!isset(self::PAGES[$key])) {
            http_response_code(404);
            exit('Page introuvable');
        }

        $meta            = self::PAGES[$key];
        $this->page      = $key;
        $this->title     = $meta['title'];
        $this->bodyClass = $meta['body'];

        $this->render($meta['view']);
    }
}
