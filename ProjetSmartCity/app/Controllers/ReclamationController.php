<?php
namespace App\Controllers;

use App\Models\Reclamation;

// Côté client : dépôt d'une réclamation (l'admin se contente de la consulter)
class ReclamationController extends Controller {

    // Affiche le formulaire de réclamation
    public function index(): void {
        $this->page      = 'reclamation';
        $this->title     = 'Réclamation | Urbix';
        $this->bodyClass = 'is-preload';

        $message = $_SESSION['reclamation_message'] ?? '';
        $error   = $_SESSION['reclamation_error'] ?? '';
        unset($_SESSION['reclamation_message'], $_SESSION['reclamation_error']);

        $this->render('reclamation', [
            'message' => $message,
            'error'   => $error,
        ]);
    }

    // Enregistre la réclamation déposée par le passager (validation côté serveur)
    public function submit(): void {
        $this->requirePost();

        $passager    = trim((string) ($_POST['passager'] ?? ''));
        $telephone   = trim((string) ($_POST['telephone'] ?? ''));
        $sujet       = trim((string) ($_POST['sujet'] ?? ''));
        $message     = trim((string) ($_POST['message'] ?? ''));

        if ($passager === '' || $telephone === '' || $sujet === '' || $message === '') {
            $_SESSION['reclamation_error'] = 'Veuillez renseigner votre nom, votre téléphone, le sujet et le message.';
            $this->redirectToForm();
        }

        if (Reclamation::create($passager, $telephone, $sujet, $message)) {
            $_SESSION['reclamation_message'] = 'Votre réclamation a bien été envoyée.';
        } else {
            $_SESSION['reclamation_error'] = 'Une erreur est survenue, veuillez réessayer.';
        }

        $this->redirectToForm();
    }

    // N'accepte que les requêtes POST (validation côté serveur)
    private function requirePost(): void {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirectToForm();
        }
    }

    private function redirectToForm(): void {
        header('Location: ' . BASE_URL . 'index.php?page=reclamation');
        exit;
    }
}
