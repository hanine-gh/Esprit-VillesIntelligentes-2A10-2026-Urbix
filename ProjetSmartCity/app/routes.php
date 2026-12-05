<?php
use App\Controllers\LeftSidebarController;
use App\Controllers\RightSidebarController;
use App\Controllers\NoSidebarController;
use App\Controllers\PageController;
use App\Controllers\ReservationController;
use App\Controllers\LouagesController;
use App\Controllers\SearchController;
use App\Controllers\TrackingController;
use App\Controllers\ReclamationController;

return [
    'home'              => [PageController::class, 'show'],
    'louages'           => [LouagesController::class, 'overview'],
    'car'               => [PageController::class, 'show'],
    'covoiturage'       => [PageController::class, 'show'],
    'metro'             => [PageController::class, 'show'],
    'location-voitures' => [PageController::class, 'show'],
    'mecanique'         => [PageController::class, 'show'],
    'search'            => [SearchController::class, 'form'],
    'results'           => [SearchController::class, 'results'],
    'details'           => [SearchController::class, 'details'],
    'reservation'       => [PageController::class, 'show'],
    'stations'          => [PageController::class, 'show'],
    'tracking'          => [TrackingController::class, 'index'],
    'my-reservations'   => [ReservationController::class, 'index'],
    'reservation-cancel' => [ReservationController::class, 'cancel'],
    'reservation-delete' => [ReservationController::class, 'delete'],
    'reclamation'        => [ReclamationController::class, 'index'],
    'reclamation-submit' => [ReclamationController::class, 'submit'],
    'profile'           => [PageController::class, 'show'],
    'login'             => [PageController::class, 'show'],
    'register'          => [PageController::class, 'show'],
    'left-sidebar'      => [LeftSidebarController::class, 'index'],
    'right-sidebar'     => [RightSidebarController::class, 'index'],
    'no-sidebar'        => [NoSidebarController::class, 'index'],
];
