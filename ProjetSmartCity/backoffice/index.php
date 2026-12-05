<?php
// Backoffice intégré sous le front ProjetSmartCity
// Détection dynamique du dossier du backoffice (fonctionne quel que soit le chemin d'installation)
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
$baseDir    = rtrim(dirname($scriptName), '/') . '/';   // ex: /louagego_separate_pages/ProjetSmartCity/backoffice/

define('BASE_URL', $baseDir);
define('ASSETS_URL', BASE_URL . 'app/Views/assets/');

// URL du front-office (dossier parent) pour le lien "Retour au site"
define('FRONT_URL', rtrim(dirname(rtrim($baseDir, '/')), '/') . '/');

// =====================================
// Authentification administrateur (validation côté serveur)
// =====================================
// Identifiants par défaut : admin@urbix.tn / Admin@2026 (mot de passe stocké haché, jamais en clair)
define('ADMIN_EMAIL', 'admin@urbix.tn');
define('ADMIN_PASSWORD_HASH', '$2y$10$herBGzma5JUTwPCzHQ85N.il6/Xu6NxYfrykHeWZCVEp59ST5w2Cm');

session_start();

require_once __DIR__ . '/app/helpers.php';

spl_autoload_register(function ($class) {
    $path = __DIR__ . '/app/' . str_replace(['App\\', '\\'], ['', '/'], $class) . '.php';
    if (is_file($path)) require $path;
});

// Récupération du fichier de routes
$routes = require __DIR__ . '/app/routes.php';
$page   = $_GET['page'] ?? 'home'; // Par défaut, on met 'home' pour le front-office !

if (!isset($routes[$page])) {
    http_response_code(404);
    exit('Page introuvable');
}

// Pages accessibles sans être connecté
$publicPages = ['login', 'login-submit'];

// Redirection vers la page de connexion si l'administrateur n'est pas authentifié
if (!in_array($page, $publicPages, true) && empty($_SESSION['admin_logged_in'])) {
    header('Location: ' . BASE_URL . 'index.php?page=login');
    exit;
}

[$class, $method] = $routes[$page];
(new $class)->$method();