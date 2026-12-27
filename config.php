<?php
// URL du dossier du projet, détectée automatiquement à partir de index.php
// (fonctionne quel que soit le nom du dossier dans htdocs : ProjetSmartCity,
// Esprit-VillesIntelligentes-2A10-2026-Urbix-integration, ...)
define('BASE_URL', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/') . '/');
define('ASSETS_URL', BASE_URL . 'app/Views/');

// Fichiers du template d'administration (Mazer) utilisé par le backoffice
define('ADMIN_ASSETS_URL', BASE_URL . 'app/Views/admin/assets/');

// Le backoffice est intégré à l'application : index.php?page=admin
// (protégé côté serveur par AuthController::requireRole('admin'))
