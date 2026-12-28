<?php
// Login and logout
namespace App\Controllers;

class AuthController extends Controller {
    private const ADMIN_IDENTIFIANT   = 'admin';
    private const ADMIN_MOT_DE_PASSE  = '1234';

    // Admin login
    public function connexionAdmin(): void {
        if ($this->isPost()) {
            $identifiant  = trim($_POST['identifiant'] ?? '');
            $motDePasse   = $_POST['mot_de_passe'] ?? '';

            if (hash_equals(self::ADMIN_IDENTIFIANT, $identifiant) && hash_equals(self::ADMIN_MOT_DE_PASSE, $motDePasse)) {
                session_regenerate_id(true);
                $_SESSION['train_role'] = 'admin';
                self::redirect('espace-admin');
            }
            self::redirect('connexion-admin', ['erreur' => 1]);
        }

        $this->render('connexion-admin', [
            'erreur' => isset($_GET['erreur']) ? 'Incorrect login, try again.' : '',
        ], 'URBIX - Admin login', 'public', 'connexion-admin');
    }

    // User login (name only)
    public function connexionUtilisateur(): void {
        if ($this->isPost()) {
            $nom = trim($_POST['nom'] ?? '');

            if ($nom !== '' && mb_strlen($nom) <= 40) {
                session_regenerate_id(true);
                $_SESSION['train_role'] = 'user';
                $_SESSION['train_nom']  = $nom;
                self::redirect('espace-utilisateur');
            }
            self::redirect('connexion-utilisateur', ['erreur' => 1]);
        }

        $this->render('connexion-utilisateur', [
            'erreur' => isset($_GET['erreur']) ? 'Incorrect login, try again.' : '',
        ], 'URBIX - User login', 'public', 'connexion-utilisateur');
    }

    // Log out
    public function deconnexion(): void {
        unset($_SESSION['train_role'], $_SESSION['train_nom']);
        session_regenerate_id(true);
        self::redirect('accueil');
    }
}
