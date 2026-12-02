<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/UserModel.php';

class AuthController {
    private UserModel $userModel;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->userModel = new UserModel();
    }

    public function login(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=mobilite');
            exit;
        }

        // Toujours nettoyer toute ancienne session utilisateur avant tentative
        unset($_SESSION['user_id'], $_SESSION['user_nom'], $_SESSION['user_email'], $_SESSION['user_role']);

        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $_SESSION['auth_error'] = 'Veuillez saisir votre email et votre mot de passe.';
            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php?page=mobilite'));
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['auth_error'] = 'Adresse email invalide.';
            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php?page=mobilite'));
            exit;
        }

        $user = $this->userModel->verifierConnexion($email, $password);

        // Blocage strict si utilisateur introuvable ou mot de passe faux
        if (!is_array($user) || empty($user['id'])) {
            $_SESSION['auth_error'] = 'Email ou mot de passe incorrect.';
            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php?page=mobilite'));
            exit;
        }

        unset($_SESSION['auth_error']);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_nom'] = (string)($user['nom'] ?? ($user['prenom'] ?? 'Utilisateur'));
        $_SESSION['user_email'] = (string)$user['email'];
        $_SESSION['user_role'] = (string)($user['role'] ?? 'user');

        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php?page=mobilite'));
        exit;
    }

    public function logout(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool)$params['secure'],
                (bool)$params['httponly']
            );
        }
        session_destroy();
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php?page=mobilite'));
        exit;
    }
}