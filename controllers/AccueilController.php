<?php
// Home page
namespace App\Controllers;

class AccueilController extends Controller {
    // Save the form if sent, then show the page
    public function index(): void {
        $this->render('accueil', [], 'URBIX - Home', 'public', 'accueil', 'accueil');
    }
}
