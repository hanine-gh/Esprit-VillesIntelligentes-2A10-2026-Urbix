<?php
namespace App\Controllers;

use App\Models\Route;
use App\Models\Station;

class LouagesController extends Controller {

    // Louage overview page: routes and ticket prices
    public function overview(): void {
        $this->page      = 'louages';
        $this->title     = 'Louages | Urbix';
        $this->bodyClass = 'is-preload';

        $depart  = trim((string) ($_GET['depart'] ?? ''));
        $arrivee = trim((string) ($_GET['arrivee'] ?? ''));

        $this->render('louages', [
            'routes'  => Route::all($depart, $arrivee),
            'cities'  => Station::cities(),
            'depart'  => $depart,
            'arrivee' => $arrivee,
        ]);
    }
}
