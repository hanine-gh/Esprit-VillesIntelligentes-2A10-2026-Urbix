<?php
// Alerts (admin): list, add, edit, delete
namespace App\Controllers;

use App\Models\AlerteModel;

class AlerteController extends Controller {
    public const TYPES = ['Delay' => 'Delay', 'Cancellation' => 'Cancellation', 'Suspension' => 'Line suspension', 'Route change' => 'Route change'];
    public const ETATS = ['Active', 'Resolved'];

    public const SELECT = 'SELECT a.*, t.numero AS train_numero, l.nom AS ligne_nom
                           FROM train_alertes a
                           LEFT JOIN train_trains t ON t.id = a.train_id
                           JOIN train_lignes l ON l.id = a.ligne_id';

    // Read the fields sent by the form
    private function lireFormulaire(): array {
        return [
            'id'           => (int) ($_POST['id'] ?? 0),
            'type_alerte'  => $_POST['type_alerte'] ?? '',
            'numero_train' => trim($_POST['numero_train'] ?? ''),
            'ligne'        => (int) ($_POST['ligne'] ?? 0),
            'station'      => $_POST['station'] ?? '',
            'duree_retard' => trim($_POST['duree_retard'] ?? ''),
            'date_alerte'  => $_POST['date_alerte'] ?? '',
            'heure_alerte' => $_POST['heure_alerte'] ?? '',
            'description'  => trim($_POST['description'] ?? ''),
            'etat'         => $_POST['etat'] ?? '',
        ];
    }

    // Check the fields and return the list of errors
    private function valider(array $f, ?int &$trainId): array {
        $e = [];
        if (!isset(self::TYPES[$f['type_alerte']])) {
            $e[] = 'Choose the alert type.';
        }
        $trainId = null;
        if ($f['numero_train'] !== '') {
            $trainId = $this->trainIdParNumero($f['numero_train']);
            if ($trainId === null) {
                $e[] = 'The metro number must match an existing metro.';
            }
        }
        if (!$this->ligneExiste($f['ligne'])) {
            $e[] = 'Choose the affected line.';
        }
        if ($f['station'] !== '' && !in_array($f['station'], self::STATIONS, true)) {
            $e[] = 'Unknown station.';
        }
        foreach (['numero_train' => 'metro number', 'station' => 'station', 'heure_alerte' => 'time', 'description' => 'description'] as $champ => $nom) {
            if ($f[$champ] === '') {
                $e[] = 'Required: ' . $nom . '.';
            }
        }
        if ($f['type_alerte'] === 'Delay' && $f['duree_retard'] === '') {
            $e[] = 'Enter the delay duration.';
        }
        if ($f['duree_retard'] !== '' && (!ctype_digit($f['duree_retard']) || (int) $f['duree_retard'] < 1 || (int) $f['duree_retard'] > 1440)) {
            $e[] = 'Delay must be from 1 to 1440 minutes.';
        }
        if (!self::isDate($f['date_alerte'])) {
            $e[] = 'Enter the alert date.';
        }
        if ($f['heure_alerte'] !== '' && !self::isTime($f['heure_alerte'])) {
            $e[] = 'Invalid alert time.';
        }
        if (mb_strlen($f['description']) > 500) {
            $e[] = 'Description must not exceed 500 characters.';
        }
        if (!in_array($f['etat'], self::ETATS, true)) {
            $e[] = 'Choose the alert status.';
        }
        return $e;
    }

    // Save the form if sent, then show the page
    public function index(): void {
        $this->requireAdmin();
        $erreurs = [];
        $form = ['id' => 0, 'type_alerte' => '', 'numero_train' => '', 'ligne' => 0, 'station' => '', 'duree_retard' => '',
                 'date_alerte' => '', 'heure_alerte' => '', 'description' => '', 'etat' => 'Active'];

        if ($this->isPost()) {
            $form = $this->lireFormulaire();
            $trainId = null;
            $erreurs = $this->valider($form, $trainId);

            if (!$erreurs) {
                $a = new AlerteModel();
                $a->setId($form['id'] ?: null);
                $a->setType($form['type_alerte']);
                $a->setTrainId($trainId);
                $a->setLigneId($form['ligne']);
                $a->setStation($form['station'] !== '' ? $form['station'] : null);
                $a->setDureeRetard($form['duree_retard'] !== '' ? (int) $form['duree_retard'] : null);
                $a->setDateAlerte($form['date_alerte']);
                $a->setHeureAlerte($form['heure_alerte'] !== '' ? $form['heure_alerte'] : null);
                $a->setDescription($form['description']);
                $a->setEtat($form['etat']);

                $params = [
                    'type' => $a->getType(), 'train' => $a->getTrainId(), 'ligne' => $a->getLigneId(),
                    'station' => $a->getStation(), 'duree' => $a->getDureeRetard(), 'date' => $a->getDateAlerte(),
                    'heure' => $a->getHeureAlerte(), 'descr' => $a->getDescription(), 'etat' => $a->getEtat(),
                ];
                if ($a->getId()) {
                    $stmt = $this->db->prepare(
                        'UPDATE train_alertes SET type = :type, train_id = :train, ligne_id = :ligne, station = :station,
                                duree_retard = :duree, date_alerte = :date, heure_alerte = :heure, description = :descr, etat = :etat
                         WHERE id = :id'
                    );
                    $stmt->execute($params + ['id' => $a->getId()]);
                    self::flash('Alert updated.');
                } else {
                    $stmt = $this->db->prepare(
                        'INSERT INTO train_alertes (type, train_id, ligne_id, station, duree_retard, date_alerte, heure_alerte, description, etat)
                         VALUES (:type, :train, :ligne, :station, :duree, :date, :heure, :descr, :etat)'
                    );
                    $stmt->execute($params);
                    self::flash('Alert published.');
                }
                self::redirect('alertes-admin');
            }
        } elseif (isset($_GET['edit'])) {
            $stmt = $this->db->prepare(self::SELECT . ' WHERE a.id = :id');
            $stmt->execute(['id' => (int) $_GET['edit']]);
            if ($row = $stmt->fetch()) {
                $a = AlerteModel::fromArray($row);
                $form = [
                    'id' => $a->getId(), 'type_alerte' => $a->getType(), 'numero_train' => $a->getTrainNumero(),
                    'ligne' => $a->getLigneId(), 'station' => (string) $a->getStation(),
                    'duree_retard' => $a->getDureeRetard() === null ? '' : (string) $a->getDureeRetard(),
                    'date_alerte' => $a->getDateAlerte(), 'heure_alerte' => (string) $a->getHeureAlerte(),
                    'description' => $a->getDescription(), 'etat' => $a->getEtat(),
                ];
            }
        }

        $alertes = array_map([AlerteModel::class, 'fromArray'],
            $this->db->query(self::SELECT . ' ORDER BY a.date_alerte DESC, a.heure_alerte DESC')->fetchAll());

        $this->render('alertes-admin', [
            'form'    => $form,
            'erreurs' => $erreurs,
            'message' => self::popFlash(),
            'alertes' => $alertes,
            'lignes'  => $this->getLignes(),
            'types'   => self::TYPES,
        ], 'Alert management - URBIX', 'admin', 'alertes-admin');
    }

    // Delete one record (POST only)
    public function supprimer(): void {
        $this->requireAdmin();
        if ($this->isPost()) {
            $stmt = $this->db->prepare('DELETE FROM train_alertes WHERE id = :id');
            $stmt->execute(['id' => (int) ($_POST['id'] ?? 0)]);
            self::flash($stmt->rowCount() ? 'Alert deleted.' : 'Alert not found.');
        }
        self::redirect('alertes-admin');
    }
}
