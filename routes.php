<?php
// Route table: page name => [controller, method]
use App\Controllers\AccueilController;
use App\Controllers\AuthController;
use App\Controllers\VoyageurController;
use App\Controllers\AdminController;
use App\Controllers\TrainController;
use App\Controllers\LigneController;
use App\Controllers\HoraireController;
use App\Controllers\AlerteController;

return [
    'accueil' => [AccueilController::class, 'index'],

    'connexion-utilisateur' => [AuthController::class, 'connexionUtilisateur'],
    'connexion-admin'       => [AuthController::class, 'connexionAdmin'],
    'deconnexion'           => [AuthController::class, 'deconnexion'],

    'espace-utilisateur' => [VoyageurController::class, 'espace'],
    'trains-disponibles' => [VoyageurController::class, 'trainsDisponibles'],
    'suivi-trains'       => [VoyageurController::class, 'suivi'],
    'horaires-voyageur'  => [VoyageurController::class, 'horaires'],
    'network'            => [VoyageurController::class, 'network'],
    'carte'              => [VoyageurController::class, 'carte'],
    'alertes'            => [VoyageurController::class, 'alertes'],

    'espace-admin'     => [AdminController::class, 'espace'],
    'admin'            => [AdminController::class, 'tableauDeBord'],
    'trains'           => [TrainController::class, 'index'],
    'train-supprimer'  => [TrainController::class, 'supprimer'],
    'lignes'           => [LigneController::class, 'index'],
    'ligne-supprimer'  => [LigneController::class, 'supprimer'],
    'horaires'         => [HoraireController::class, 'index'],
    'horaire-supprimer'=> [HoraireController::class, 'supprimer'],
    'alertes-admin'    => [AlerteController::class, 'index'],
    'alerte-supprimer' => [AlerteController::class, 'supprimer'],
];
