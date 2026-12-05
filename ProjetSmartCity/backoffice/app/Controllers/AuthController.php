<?php
namespace App\Controllers;

class AuthController extends Controller {

    // Traitement du formulaire de connexion (POST)
    public function login(): void {
        $email    = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        // Validation côté serveur (aucune validation HTML native)
        $errors = [];
        if ($email === '') {
            $errors[] = "L'adresse e-mail est obligatoire.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "L'adresse e-mail n'est pas valide.";
        }
        if ($password === '') {
            $errors[] = 'Le mot de passe est obligatoire.';
        }

        if (!$errors && $email === ADMIN_EMAIL && password_verify($password, ADMIN_PASSWORD_HASH)) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_email']     = $email;
            unset($_SESSION['login_error'], $_SESSION['login_old_email']);
            header('Location: ' . BASE_URL . 'index.php?page=dashboard');
            exit;
        }

        // Échec : on renvoie vers le formulaire avec le message d'erreur
        $_SESSION['login_error']     = $errors ? implode(' ', $errors) : 'Adresse e-mail ou mot de passe incorrect.';
        $_SESSION['login_old_email'] = $email;
        header('Location: ' . BASE_URL . 'index.php?page=login');
        exit;
    }

    // Déconnexion
    public function logout(): void {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool) $p['secure'], (bool) $p['httponly']);
        }
        session_destroy();
        header('Location: ' . BASE_URL . 'index.php?page=login');
        exit;
    }
}
