<?php
// Entry point: every page is opened as index.php?page=...
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('URBIX_TRAIN', true);   // les vues refusent d'être ouvertes directement

require_once __DIR__ . '/helpers.php';

spl_autoload_register(function (string $class) {
    $map = ['App\\Controllers\\' => __DIR__ . '/controllers/', 'App\\Models\\' => __DIR__ . '/models/'];
    foreach ($map as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $path = $dir . substr($class, strlen($prefix)) . '.php';
            if (is_file($path)) {
                require $path;
            }
        }
    }
});

$routes = require __DIR__ . '/routes.php';
$page   = $_GET['page'] ?? 'accueil';

if (!isset($routes[$page])) {
    http_response_code(404);
    exit('Page not found');
}

[$class, $method] = $routes[$page];
(new $class)->$method();
