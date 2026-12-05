<?php
namespace App\Controllers;

use App\Models\Reservation;

class ReservationController extends Controller {

    // Display the list of reservations
    public function index(): void {
        $this->page      = 'my-reservations';
        $this->title     = 'Mes réservations | Urbix';
        $this->bodyClass = 'is-preload';

        $message = $_SESSION['reservation_message'] ?? '';
        unset($_SESSION['reservation_message']);

        $this->render('my-reservations', [
            'reservations' => Reservation::all(2),
            'message'      => $message,
        ]);
    }

    // Request the cancellation of a reservation (status -> "Cancellation requested")
    public function cancel(): void {
        $this->requirePost();

        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0 && Reservation::setStatus($id, 'Cancellation requested')) {
            $_SESSION['reservation_message'] = 'Votre demande d\'annulation a été enregistrée.';
        } else {
            $_SESSION['reservation_message'] = 'Réservation introuvable.';
        }

        $this->redirectToList();
    }

    // Delete a reservation
    public function delete(): void {
        $this->requirePost();

        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0 && Reservation::delete($id)) {
            $_SESSION['reservation_message'] = 'La réservation a été supprimée.';
        } else {
            $_SESSION['reservation_message'] = 'Réservation introuvable.';
        }

        $this->redirectToList();
    }

    // Only accept POST requests (server-side validation)
    private function requirePost(): void {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirectToList();
        }
    }

    private function redirectToList(): void {
        header('Location: ' . BASE_URL . 'index.php?page=my-reservations');
        exit;
    }
}
