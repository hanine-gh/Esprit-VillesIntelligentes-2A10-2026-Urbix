<?php
namespace App\Controllers;

class HomeController extends Controller {
    public function index() {
        // On charge la vue user_home avec le layout horizontal
        $this->render('user_home', [], 'layout_front');
    }
}