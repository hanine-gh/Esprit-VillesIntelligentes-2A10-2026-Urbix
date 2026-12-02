<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/Controllers/AuthController.php';

$mobiliteControllerFile = __DIR__ . '/Controllers/MobiliteController.php';
if (file_exists($mobiliteControllerFile)) {
    require_once $mobiliteControllerFile;
}

$page = trim((string)($_GET['page'] ?? $_POST['page'] ?? 'home'));
$action = trim((string)($_GET['action'] ?? $_POST['action'] ?? ''));

$authController = new AuthController();
$mobiliteController = class_exists('MobiliteController') ? new MobiliteController() : null;

switch ($page) {
    case '':
    case 'home':
    case 'accueil':
        $homeCandidates = [
            __DIR__ . '/Views/home/home.php',
            __DIR__ . '/Views/home/index.php',
            __DIR__ . '/Views/pages/home.php',
            __DIR__ . '/Views/pages/accueil.php',
            __DIR__ . '/Views/home.php',
            __DIR__ . '/Views/accueil.php',
            __DIR__ . '/Views/index.php',
            dirname(__DIR__) . '/home.php',
            dirname(__DIR__) . '/accueil.php',
        ];

        if (is_dir(__DIR__ . '/Views')) {
            $rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/Views'));
            foreach ($rii as $file) {
                if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
                    $base = strtolower($file->getFilename());
                    if ($base === 'home.php' || $base === 'accueil.php' || str_contains($base, 'home')) {
                        array_unshift($homeCandidates, $file->getPathname());
                    }
                }
            }
        }

        foreach (array_unique($homeCandidates) as $homeView) {
            if (is_string($homeView) && file_exists($homeView) && is_file($homeView)) {
                require $homeView;
                exit;
            }
        }

        http_response_code(404);
        exit('Page introuvable');

    case 'login':
    case 'auth-login':
    case 'user-login':
        $authController->login();
        exit;

    case 'logout':
    case 'auth-logout':
    case 'user-logout':
        $authController->logout();
        exit;

    case 'mobilite':
    case 'location':
        if ($mobiliteController !== null) {
            if ($action !== '' && method_exists($mobiliteController, $action)) {
                $mobiliteController->{$action}();
                exit;
            }
            if (method_exists($mobiliteController, 'index')) {
                $mobiliteController->index();
                exit;
            }
        }
        $view = __DIR__ . '/Views/pages/mobilite.php';
        if (file_exists($view)) {
            require $view;
            exit;
        }
        break;

    case 'mobilite-reserver':
        if ($mobiliteController !== null && method_exists($mobiliteController, 'reserver')) {
            $mobiliteController->reserver();
            exit;
        }
        break;

    case 'mobilite-demarrer':
        if ($mobiliteController !== null && method_exists($mobiliteController, 'demarrer')) {
            $mobiliteController->demarrer();
            exit;
        }
        break;

    case 'mobilite-prolonger':
        if ($mobiliteController !== null && method_exists($mobiliteController, 'prolonger')) {
            $mobiliteController->prolonger();
            exit;
        }
        break;

    case 'mobilite-incident':
        if ($mobiliteController !== null && method_exists($mobiliteController, 'incident')) {
            $mobiliteController->incident();
            exit;
        }
        break;

    case 'mobilite-terminer':
        if ($mobiliteController !== null && method_exists($mobiliteController, 'terminer')) {
            $mobiliteController->terminer();
            exit;
        }
        break;

    case 'mobilite-annuler':
    case 'mobilite-supprimer':
        if ($mobiliteController !== null) {
            if (method_exists($mobiliteController, 'annuler')) {
                $mobiliteController->annuler();
                exit;
            }
            if (method_exists($mobiliteController, 'supprimer')) {
                $mobiliteController->supprimer();
                exit;
            }
        }
        break;

    case 'backoffice-mobilite':
    case 'backoffice':
        if ($mobiliteController !== null && method_exists($mobiliteController, 'backoffice')) {
            $mobiliteController->backoffice();
            exit;
        }
        $boView = __DIR__ . '/Views/pages/backoffice_mobilite.php';
        if (file_exists($boView)) {
            require $boView;
            exit;
        }
        break;
}

http_response_code(404);
exit('Page introuvable');