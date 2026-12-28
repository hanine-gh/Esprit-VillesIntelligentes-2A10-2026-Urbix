<?php
// Metros (admin): list, add, edit, delete, search
namespace App\Controllers;

use App\Models\TrainModel;

class TrainController extends Controller {
    public const ETATS = ['In service', 'Under maintenance', 'Unavailable'];

    // Read the fields sent by the form
    private function lireFormulaire(): array {
        return [
            'id'       => (int) ($_POST['id'] ?? 0),
            'numero'   => trim($_POST['numero'] ?? ''),
            'depart'   => $_POST['depart'] ?? '',
            'capacite' => trim($_POST['capacite'] ?? ''),
            'ligne'    => (int) ($_POST['ligne'] ?? 0),
            'etat'     => $_POST['etat'] ?? '',
        ];
    }

    // Check the fields and return the list of errors
    private function valider(array $f): array {
        $e = [];
        if (!preg_match('/^(?!000)\d{3}$/', $f['numero'])) {
            $e[] = 'Metro number is required (3 digits, 001 to 999).';
        } else {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM train_trains WHERE numero = :n AND id <> :id');
            $stmt->execute(['n' => $f['numero'], 'id' => $f['id']]);
            if ((int) $stmt->fetchColumn() > 0) {
                $e[] = 'This metro number already exists.';
            }
        }
        if (!in_array($f['depart'], self::STATIONS, true)) {
            $e[] = 'Choose a start station.';
        }
        if (!ctype_digit($f['capacite']) || (int) $f['capacite'] < 1 || (int) $f['capacite'] > 5000) {
            $e[] = 'Capacity must be a number from 1 to 5000.';
        }
        if (!$this->ligneExiste($f['ligne'])) {
            $e[] = 'Choose a line.';
        }
        if (!in_array($f['etat'], self::ETATS, true)) {
            $e[] = 'Choose a status.';
        }
        if (!$e) {
            $e = $this->reglesMetier($f);
        }
        return $e;
    }

    // Business rules between the metro, its line and its schedules
    private function reglesMetier(array $f): array {
        $e = [];
        foreach ($this->getLignes() as $l) {
            if ($l->getId() !== $f['ligne']) continue;
            if (!in_array($f['depart'], $l->getItineraire(), true)) {
                $e[] = 'The start station must belong to line ' . $l->getNom() . ' (' . implode(', ', $l->getItineraire()) . ').';
            }
            if ($l->getEtat() === 'Suspended' && $f['etat'] === 'In service') {
                $e[] = 'The line is suspended: the metro cannot be in service.';
            }
        }
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM train_horaires WHERE train_id = :id AND ligne_id <> :ligne');
        $stmt->execute(['id' => $f['id'], 'ligne' => $f['ligne']]);
        if ((int) $stmt->fetchColumn() > 0) {
            $e[] = 'This metro has schedules on another line: delete them before changing its line.';
        }
        return $e;
    }

    // Save the form if sent, then show the page
    public function index(): void {
        $this->requireAdmin();
        $erreurs = [];
        $form = ['id' => 0, 'numero' => '', 'depart' => '', 'capacite' => '', 'ligne' => 0, 'etat' => ''];

        if ($this->isPost()) {
            $form = $this->lireFormulaire();
            $erreurs = $this->valider($form);

            if (!$erreurs) {
                $t = new TrainModel();
                $t->setId($form['id'] ?: null);
                $t->setNumero($form['numero']);
                $t->setStationDebut($form['depart']);
                $t->setCapacite((int) $form['capacite']);
                $t->setLigneId($form['ligne']);
                $t->setEtat($form['etat']);

                $params = [
                    'numero' => $t->getNumero(), 'depart' => $t->getStationDebut(), 'capacite' => $t->getCapacite(),
                    'ligne' => $t->getLigneId(), 'etat' => $t->getEtat(),
                ];
                if ($t->getId()) {
                    $stmt = $this->db->prepare(
                        'UPDATE train_trains SET numero = :numero, station_debut = :depart, capacite = :capacite, ligne_id = :ligne, etat = :etat WHERE id = :id'
                    );
                    $stmt->execute($params + ['id' => $t->getId()]);
                    self::flash('Metro ' . $t->getNumero() . ' updated.');
                } else {
                    $stmt = $this->db->prepare(
                        'INSERT INTO train_trains (numero, station_debut, capacite, ligne_id, etat) VALUES (:numero, :depart, :capacite, :ligne, :etat)'
                    );
                    $stmt->execute($params);
                    self::flash('Metro ' . $t->getNumero() . ' added.');
                }
                self::redirect('trains');
            }
        } elseif (isset($_GET['edit'])) {
            $stmt = $this->db->prepare('SELECT * FROM train_trains WHERE id = :id');
            $stmt->execute(['id' => (int) $_GET['edit']]);
            if ($row = $stmt->fetch()) {
                $t = TrainModel::fromArray($row);
                $form = [
                    'id' => $t->getId(), 'numero' => $t->getNumero(), 'depart' => $t->getStationDebut(),
                    'capacite' => (string) $t->getCapacite(), 'ligne' => $t->getLigneId(), 'etat' => $t->getEtat(),
                ];
            }
        }

        $filtre = ['q' => trim($_GET['q'] ?? ''), 'ligne' => (int) ($_GET['f_ligne'] ?? 0)];
        $trains = array_filter($this->getTrains(), fn($t) =>
            ($filtre['q'] === '' || $t->getNumero() === $filtre['q'])
            && (!$filtre['ligne'] || $t->getLigneId() === $filtre['ligne']));

        $this->render('trains', [
            'filtre'  => $filtre,
            'tous'    => $this->getTrains(),
            'form'    => $form,
            'erreurs' => $erreurs,
            'message' => self::popFlash(),
            'trains'  => $trains,
            'lignes'  => $this->getLignes(),
            'etats'   => self::ETATS,
        ], 'URBIX - Metro management', 'admin', 'trains');
    }

    // Delete one record (POST only)
    public function supprimer(): void {
        $this->requireAdmin();
        if ($this->isPost()) {
            $stmt = $this->db->prepare('DELETE FROM train_trains WHERE id = :id');
            $stmt->execute(['id' => (int) ($_POST['id'] ?? 0)]);
            self::flash($stmt->rowCount() ? 'Metro deleted (its schedules too).' : 'Metro not found.');
        }
        self::redirect('trains');
    }
}
