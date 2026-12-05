<?php
// Détection dynamique du dossier de l'application (fonctionne quel que soit le chemin d'installation)
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
$baseDir    = rtrim(dirname($scriptName), '/') . '/';

define('BASE_URL', $baseDir);                          // ex: /louagego_separate_pages/ProjetSmartCity/
define('ASSETS_URL', BASE_URL . 'app/Views/');

// Backoffice intégré dans le même dossier
define('BACKOFFICE_URL', BASE_URL . 'backoffice/');