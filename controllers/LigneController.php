<?php
// Lines (admin): list, add, edit, delete, statistics
namespace App\Controllers;

use App\Models\LigneModel;

class LigneController extends Controller {
    public const ETATS = ['Operational', 'Disrupted', 'Suspended'];

    // Read the fields sent by the form
    private function lireFormulaire(): array {
        return [
            'id'       => (int) ($_POST['id'] ?? 0),
            'nom'      => strtoupper(trim($_POST['nom_ligne'] ?? '')),
            'depart'   => $_POST['depart'] ?? '',
            'arrivee'  => $_POST['arrivee'] ?? '',
            'stations' => implode(', ', array_map(function ($nom) {
                foreach (self::STATIONS as $s) {
                    if (strcasecmp($s, trim($nom)) === 0) return $s;
                }
                return trim($nom);
            }, array_filter(explode(',', $_POST['stations'] ?? ''), 'trim'))),
            'distance' => trim($_POST['distance'] ?? ''),
            'etat'     => $_POST['etat'] ?? '',
        ];
    }

    // Check the fields and return the list of errors
    private function valider(array $f): array {
        $e = [];
        if (!preg_match('/^[A-Z]$/', $f['nom'])) {
            $e[] = 'The line name must be one letter, A to Z.';
        } else {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM train_lignes WHERE nom = :n AND id <> :id');
            $stmt->execute(['n' => $f['nom'], 'id' => $f['id']]);
            if ((int) $stmt->fetchColumn() > 0) {
                $e[] = 'A line already has this name.';
            }
        }
        if (!in_array($f['depart'], self::STATIONS, true) || !in_array($f['arrivee'], self::STATIONS, true)) {
            $e[] = 'Choose the departure and arrival stations.';
        } elseif ($f['depart'] === $f['arrivee']) {
            $e[] = 'The arrival station must differ from the departure station.';
        }
        $milieu = array_filter(array_map('trim', explode(',', $f['stations'])), 'strlen');
        if (count($milieu) !== count(array_unique($milieu)) || array_intersect($milieu, [$f['depart'], $f['arrivee']])) {
            $e[] = 'Intermediate stations must not repeat or include the departure or arrival.';
        }
        if (mb_strlen($f['stations']) > 255) {
            $e[] = 'Intermediate stations must not exceed 255 characters.';
        }
        if ((!is_numeric($f['distance']) || (float) $f['distance'] < 0.1 || (float) $f['distance'] > 1000)) {
            $e[] = 'Distance must be a positive number (0.1 to 1000 km).';
        }
        if (!in_array($f['etat'], self::ETATS, true)) {
            $e[] = 'Choose a status.';
        }
        return $e;
    }

    // Save the form if sent, then show the page
    public function index(): void {
        $this->requireAdmin();
        $erreurs = [];
        $form = ['id' => 0, 'nom' => '', 'depart' => '', 'arrivee' => '', 'stations' => '', 'distance' => '', 'etat' => ''];

        if ($this->isPost()) {
            $form = $this->lireFormulaire();
            $erreurs = $this->valider($form);

            if (!$erreurs) {
                $l = new LigneModel();
                $l->setId($form['id'] ?: null);
                $l->setNom($form['nom']);
                $l->setStationDepart($form['depart']);
                $l->setStationArrivee($form['arrivee']);
                $l->setStationsIntermediaires($form['stations']);
                $l->setDistance($form['distance'] === '' ? null : round((float) $form['distance'], 1));
                $l->setEtat($form['etat']);

                $params = [
                    'nom' => $l->getNom(), 'dep' => $l->getStationDepart(), 'arr' => $l->getStationArrivee(),
                    'st' => $l->getStationsIntermediaires(), 'km' => $l->getDistance(), 'etat' => $l->getEtat(),
                ];
                if ($l->getId()) {
                    $stmt = $this->db->prepare(
                        'UPDATE train_lignes SET nom = :nom, station_depart = :dep, station_arrivee = :arr,
                                stations_intermediaires = :st, distance = :km, etat = :etat WHERE id = :id'
                    );
                    $stmt->execute($params + ['id' => $l->getId()]);
                    if ($l->getEtat() === 'Suspended') {
                        $stmt = $this->db->prepare("UPDATE train_trains SET etat = 'Unavailable' WHERE ligne_id = :id AND etat = 'In service'");
                        $stmt->execute(['id' => $l->getId()]);
                    }
                    self::flash('Line ' . $l->getNom() . ' updated.');
                } else {
                    $stmt = $this->db->prepare(
                        'INSERT INTO train_lignes (nom, station_depart, station_arrivee, stations_intermediaires, distance, etat)
                         VALUES (:nom, :dep, :arr, :st, :km, :etat)'
                    );
                    $stmt->execute($params);
                    self::flash('Line ' . $l->getNom() . ' added.');
                }
                self::redirect('lignes');
            }
        } elseif (isset($_GET['edit'])) {
            $stmt = $this->db->prepare('SELECT * FROM train_lignes WHERE id = :id');
            $stmt->execute(['id' => (int) $_GET['edit']]);
            if ($row = $stmt->fetch()) {
                $l = LigneModel::fromArray($row);
                $form = [
                    'id' => $l->getId(), 'nom' => $l->getNom(), 'depart' => $l->getStationDepart(),
                    'arrivee' => $l->getStationArrivee(), 'stations' => $l->getStationsIntermediaires(),
                    'distance' => $l->getDistance() === null ? '' : (string) $l->getDistance(), 'etat' => $l->getEtat(),
                ];
            }
        }

        // Metro numbers and total capacity of each line
        $stats = $this->db->query(
            "SELECT ligne_id, GROUP_CONCAT(numero ORDER BY numero SEPARATOR ', ') AS numeros, SUM(capacite) AS places
             FROM train_trains GROUP BY ligne_id"
        )->fetchAll(\PDO::FETCH_UNIQUE);

        // Filter: show the chosen line only (0 = all)
        $choix = (int) ($_GET['ligne'] ?? 0);
        $toutes = $this->getLignes();
        $lignes = array_filter($toutes, fn($l) => !$choix || $l->getId() === $choix);

        $this->render('lignes', [
            'stats'   => $stats,
            'choix'   => $choix,
            'toutes'  => $toutes,
            'form'    => $form,
            'erreurs' => $erreurs,
            'message' => self::popFlash(),
            'lignes'  => $lignes,
            'etats'   => self::ETATS,
        ], 'URBIX - Line management', 'admin', 'lignes');
    }

    // Delete one record (POST only)
    public function supprimer(): void {
        $this->requireAdmin();
        if ($this->isPost()) {
            try {
                $stmt = $this->db->prepare('DELETE FROM train_lignes WHERE id = :id');
                $stmt->execute(['id' => (int) ($_POST['id'] ?? 0)]);
                self::flash($stmt->rowCount() ? 'Line deleted.' : 'Line not found.');
            } catch (\PDOException $e) {
                self::flash('Cannot delete this line: metros, schedules or alerts still use it.');
            }
        }
        self::redirect('lignes');
    }
}
