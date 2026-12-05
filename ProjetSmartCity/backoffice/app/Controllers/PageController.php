<?php
namespace App\Controllers;

class PageController extends Controller {
    private const PAGES = [
        'dashboard'           => ['title' => 'Tableau de bord | Urbix',            'view' => 'dashboard',           'layout' => 'layout'],
        'manage-louages'      => ['title' => 'Gérer les louages | Urbix',             'view' => 'manage-louages',      'layout' => 'layout'],
        'manage-drivers'      => ['title' => 'Gérer les chauffeurs | Urbix',             'view' => 'manage-drivers',      'layout' => 'layout'],
        'manage-stations'     => ['title' => 'Gérer les stations | Urbix',            'view' => 'manage-stations',     'layout' => 'layout'],
        'manage-routes'       => ['title' => 'Gérer les trajets | Urbix',              'view' => 'manage-routes',       'layout' => 'layout'],
        'manage-schedules'    => ['title' => 'Gérer les horaires | Urbix',           'view' => 'manage-schedules',    'layout' => 'layout'],
        'manage-reservations' => ['title' => 'Gérer les réservations | Urbix',        'view' => 'manage-reservations', 'layout' => 'layout'],
        'manage-prices'       => ['title' => 'Gérer les prix | Urbix',              'view' => 'manage-prices',       'layout' => 'layout'],
        'manage-complaints'   => ['title' => 'Gérer les réclamations | Urbix',          'view' => 'manage-complaints',   'layout' => 'layout'],
        'car'                 => ['title' => 'Voiture | Urbix Admin',                  'view' => 'car',                 'layout' => 'layout'],
        'covoiturage'         => ['title' => 'Covoiturage | Urbix Admin',          'view' => 'covoiturage',         'layout' => 'layout'],
        'metro'               => ['title' => 'Métro | Urbix Admin',                'view' => 'metro',               'layout' => 'layout'],
        'location-voitures'   => ['title' => 'Location des voitures | Urbix Admin','view' => 'location-voitures',   'layout' => 'layout'],
        'mecanique'           => ['title' => 'Mécanique | Urbix Admin',            'view' => 'mecanique',           'layout' => 'layout'],
        'login'               => ['title' => 'Connexion administrateur | Urbix',                'view' => 'login',               'layout' => 'layout_auth'],
    ];

    public function show(): void {
        $key = $_GET['page'] ?? 'dashboard';

        if (!isset(self::PAGES[$key])) {
            http_response_code(404);
            exit('Page introuvable');
        }

        $meta = self::PAGES[$key];
        $this->page  = $key;
        $this->title = $meta['title'];

        $this->render($meta['view'], [], $meta['layout'] ?? 'layout');
    }
}
