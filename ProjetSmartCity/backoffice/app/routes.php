<?php

return [
    'home'                => [\App\Controllers\HomeController::class,   'index'],
    'dashboard'           => [\App\Controllers\DashboardController::class, 'index'],
    'manage-louages'      => [\App\Controllers\ManageController::class, 'index'],
    'manage-drivers'      => [\App\Controllers\ManageController::class, 'index'],
    'manage-stations'     => [\App\Controllers\ManageController::class, 'index'],
    'manage-routes'       => [\App\Controllers\ManageController::class, 'index'],
    'manage-schedules'    => [\App\Controllers\ManageController::class, 'index'],
    'manage-reservations' => [\App\Controllers\ManageController::class, 'index'],
    'manage-prices'       => [\App\Controllers\ManageController::class, 'index'],
    'manage-complaints'   => [\App\Controllers\ManageController::class, 'index'],
    'manage-save'         => [\App\Controllers\ManageController::class, 'save'],
    'car'                 => [\App\Controllers\PageController::class,   'show'],
    'covoiturage'         => [\App\Controllers\PageController::class,   'show'],
    'metro'               => [\App\Controllers\PageController::class,   'show'],
    'location-voitures'   => [\App\Controllers\PageController::class,   'show'],
    'mecanique'           => [\App\Controllers\PageController::class,   'show'],
    'login'               => [\App\Controllers\PageController::class,   'show'],
    'login-submit'        => [\App\Controllers\AuthController::class,   'login'],
    'logout'              => [\App\Controllers\AuthController::class,   'logout'],
];
