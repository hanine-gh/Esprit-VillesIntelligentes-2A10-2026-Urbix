<?php
// Schedules (admin): list, add, edit, delete
namespace App\Controllers;

use App\Models\HoraireModel;

class HoraireController extends Controller {
    public const ETATS = ["On time", 'Delayed', 'Cancelled'];

    private const SELECT = 'SELECT h.*, t.numero AS train_numero, l.nom AS ligne_nom
                            FROM train_horaires h
                            JOIN train_trains t ON t.id = h.train_id
                            JOIN train_lignes l ON l.id = h.ligne_id';

    // Read the fields sent by the form
    private function lireFormulaire(): array {
        return [
            'id'              => (int) ($_POST['id'] ?? 0),
            'numero_train'    => trim($_POST['numero_train'] ?? ''),
            'ligne'           => (int) ($_POST['ligne'] ?? 0),
            'station_depart'  => $_POST['station_depart'] ?? '',
            'heure_depart'    => $_POST['heure_depart'] ?? '',
            'station_arrivee' => $_POST['station_arrivee'] ?? '',
            'heure_arrivee'   => $_POST['heure_arrivee'] ?? '',
            'date'            => $_POST['date'] ?? '',
            'etat'            => $_POST['etat'] ?? '',
            'prix'            => trim($_POST['prix'] ?? ''),
        ];
    }

    // Check the fields and return the list of errors
    private function valider(array $f, ?int &$trainId): array {
        $e = [];
        $trainId = $f['numero_train'] !== '' ? $this->trainIdParNumero($f['numero_train']) : null;
        if ($trainId === null) {
            $e[] = 'The metro number must match an existing metro.';
        }
        if (!$this->ligneExiste($f['ligne'])) {
            $e[] = 'Choose a line.';
        }
        if (!in_array($f['station_depart'], self::STATIONS, true) || !in_array($f['station_arrivee'], self::STATIONS, true)) {
            $e[] = 'Choose the departure and arrival stations.';
        } elseif ($f['station_depart'] === $f['station_arrivee']) {
            $e[] = 'The arrival station must differ from the departure station.';
        }
        if (!self::isTime($f['heure_depart']) || !self::isTime($f['heure_arrivee'])) {
            $e[] = 'Enter departure and arrival times.';
        } elseif (strtotime($f['heure_arrivee']) <= strtotime($f['heure_depart'])) {
            $e[] = 'Arrival time must be after departure time.';
        }
        if (!self::isDate($f['date'])) {
            $e[] = 'Enter a valid date.';
        }
        if (!in_array($f['etat'], self::ETATS, true)) {
            $e[] = 'Choose the trip status.';
        }
        if ((!is_numeric($f['prix']) || (float) $f['prix'] < 0.001 || (float) $f['prix'] > 1000)) {
            $e[] = 'Price must be a positive number (up to 1000 DT).';
        }
        return $e;
    }

    // Save the form if sent, then show the page
    public function index(): void {
        $this->requireAdmin();
        $erreurs = [];
        $form = ['id' => 0, 'numero_train' => '', 'ligne' => 0, 'station_depart' => '', 'heure_depart' => '',
                 'station_arrivee' => '', 'heure_arrivee' => '', 'date' => '', 'etat' => "On time", 'prix' => ''];

        if ($this->isPost()) {
            $form = $this->lireFormulaire();
            $trainId = null;
            $erreurs = $this->valider($form, $trainId);

            if (!$erreurs) {
                $h = new HoraireModel();
                $h->setId($form['id'] ?: null);
                $h->setTrainId($trainId);
                $h->setLigneId($form['ligne']);
                $h->setStationDepart($form['station_depart']);
                $h->setHeureDepart($form['heure_depart']);
                $h->setStationArrivee($form['station_arrivee']);
                $h->setHeureArrivee($form['heure_arrivee']);
                $h->setDateTrajet($form['date']);
                $h->setEtat($form['etat']);
                $h->setPrix($form['prix'] === '' ? null : round((float) $form['prix'], 3));

                $params = [
                    'train' => $h->getTrainId(), 'ligne' => $h->getLigneId(), 'sd' => $h->getStationDepart(),
                    'hd' => $h->getHeureDepart(), 'sa' => $h->getStationArrivee(), 'ha' => $h->getHeureArrivee(),
                    'date' => $h->getDateTrajet(), 'etat' => $h->getEtat(), 'prix' => $h->getPrix(),
                ];
                if ($h->getId()) {
                    $stmt = $this->db->prepare(
                        'UPDATE train_horaires SET train_id = :train, ligne_id = :ligne, station_depart = :sd, heure_depart = :hd,
                                station_arrivee = :sa, heure_arrivee = :ha, date_trajet = :date, etat = :etat, prix = :prix
                         WHERE id = :id'
                    );
                    $stmt->execute($params + ['id' => $h->getId()]);
                    self::flash('Schedule updated.');
                } else {
                    $stmt = $this->db->prepare(
                        'INSERT INTO train_horaires (train_id, ligne_id, station_depart, heure_depart, station_arrivee, heure_arrivee, date_trajet, etat, prix)
                         VALUES (:train, :ligne, :sd, :hd, :sa, :ha, :date, :etat, :prix)'
                    );
                    $stmt->execute($params);
                    self::flash('Schedule added.');
                }
                self::redirect('horaires');
            }
        } elseif (isset($_GET['edit'])) {
            $stmt = $this->db->prepare(self::SELECT . ' WHERE h.id = :id');
            $stmt->execute(['id' => (int) $_GET['edit']]);
            if ($row = $stmt->fetch()) {
                $h = HoraireModel::fromArray($row);
                $form = [
                    'id' => $h->getId(), 'numero_train' => $h->getTrainNumero(), 'ligne' => $h->getLigneId(),
                    'station_depart' => $h->getStationDepart(), 'heure_depart' => $h->getHeureDepart(),
                    'station_arrivee' => $h->getStationArrivee(), 'heure_arrivee' => $h->getHeureArrivee(),
                    'date' => $h->getDateTrajet(), 'etat' => $h->getEtat(),
                    'prix' => $h->getPrix() === null ? '' : (string) $h->getPrix(),
                ];
            }
        }

        $horaires = array_map([HoraireModel::class, 'fromArray'],
            $this->db->query(self::SELECT . ' ORDER BY h.date_trajet DESC, h.heure_depart')->fetchAll());

        $this->render('horaires', [
            'form'     => $form,
            'erreurs'  => $erreurs,
            'message'  => self::popFlash(),
            'horaires' => $horaires,
            'lignes'   => $this->getLignes(),
        ], 'Schedule management - URBIX', 'admin', 'horaires');
    }

    // Delete one record (POST only)
    public function supprimer(): void {
        $this->requireAdmin();
        if ($this->isPost()) {
            $stmt = $this->db->prepare('DELETE FROM train_horaires WHERE id = :id');
            $stmt->execute(['id' => (int) ($_POST['id'] ?? 0)]);
            self::flash($stmt->rowCount() ? 'Schedule deleted.' : 'Schedule not found.');
        }
        self::redirect('horaires');
    }
}
