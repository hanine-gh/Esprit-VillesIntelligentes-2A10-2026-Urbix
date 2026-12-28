<?php
// Admin home and dashboard
namespace App\Controllers;

use App\Models\TrainModel;

class AdminController extends Controller {
    public function espace(): void {
        $this->requireAdmin();
        $this->render('espace-admin', [], 'URBIX - Admin space', 'admin', 'espace-admin');
    }

    // Statistics of the network
    public function tableauDeBord(): void {
        $this->requireAdmin();

        $stats = $this->db->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(etat = 'In service'), 0) AS en_circulation,
                    COALESCE(SUM(etat <> 'In service'), 0) AS indisponibles
             FROM train_trains"
        )->fetch();
        $nbLignes = (int) $this->db->query('SELECT COUNT(*) FROM train_lignes')->fetchColumn();

        $nbRetards = (int) $this->db->query(
            "SELECT COUNT(DISTINCT train_id) FROM train_alertes WHERE type = 'Delay' AND etat = 'Active' AND train_id IS NOT NULL"
        )->fetchColumn();
        $nbAlertesActives = (int) $this->db->query("SELECT COUNT(*) FROM train_alertes WHERE etat = 'Active'")->fetchColumn();
        $lignesInterrompues = $this->db->query("SELECT nom FROM train_lignes WHERE etat = 'Suspended' ORDER BY nom")
            ->fetchAll(\PDO::FETCH_COLUMN);

        $derniersTrains = array_map([TrainModel::class, 'fromArray'], $this->db->query(
            'SELECT t.*, l.nom AS ligne_nom FROM train_trains t JOIN train_lignes l ON l.id = t.ligne_id ORDER BY t.id DESC LIMIT 4'
        )->fetchAll());

        $this->render('admin', [
            'total'              => (int) $stats['total'],
            'nbLignes'           => $nbLignes,
            'enCirculation'      => (int) $stats['en_circulation'],
            'indisponibles'      => (int) $stats['indisponibles'],
            'etatGeneral'        => ($nbAlertesActives === 0 && !$lignesInterrompues) ? 'Network running' : 'Network disrupted',
            'nbRetards'          => $nbRetards,
            'lignesInterrompues' => $lignesInterrompues,
            'derniersTrains'     => $derniersTrains,
        ], 'URBIX - Dashboard', 'admin', 'admin');
    }
}
