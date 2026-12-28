<?php
// Front office: pages the traveller can consult
namespace App\Controllers;

use App\Models\AlerteModel;
use App\Models\HoraireModel;
use App\Models\LigneModel;
use App\Models\TrainModel;

class VoyageurController extends Controller {
    private const SELECT_HORAIRES = 'SELECT h.*, t.numero AS train_numero, l.nom AS ligne_nom
                                     FROM train_horaires h
                                     JOIN train_trains t ON t.id = h.train_id
                                     JOIN train_lignes l ON l.id = h.ligne_id';

    // Lines with their metros (JOIN), search by station
    public function network(): void {
        $this->requireUser();
        $choix = (int) ($_GET['ligne'] ?? 0);   // 0 = all lines
        $rows = $this->db->query(
            'SELECT l.id, t.numero, t.station_debut, t.etat
             FROM train_lignes l JOIN train_trains t ON t.ligne_id = l.id ORDER BY t.numero'
        )->fetchAll();
        $toutes = $this->getLignes();
        $lignes = array_filter($toutes, fn($l) => !$choix || $l->getId() === $choix);
        $this->render('network', compact('rows', 'toutes', 'lignes', 'choix'), 'URBIX - Lines and metros', 'user', 'network');
    }

    public function espace(): void {
        $this->requireUser();
        $this->render('espace-utilisateur', [], 'URBIX - User space', 'user', 'espace-utilisateur');
    }

    // Search trips between two stations
    public function trainsDisponibles(): void {
        $this->requireUser();
        $recherche = [
            'depart'  => $_GET['depart'] ?? '',
            'arrivee' => $_GET['arrivee'] ?? '',
            'date'    => $_GET['date'] ?? '',
        ];
        $resultats = null;
        $erreur = '';

        if (isset($_GET['depart'])) {
            if (!in_array($recherche['depart'], self::STATIONS, true) || !in_array($recherche['arrivee'], self::STATIONS, true)) {
                $erreur = 'Choose the departure and arrival stations.';
            } elseif (!self::isDate($recherche['date'])) {
                $erreur = 'Enter a valid date.';
            } else {
                $stmt = $this->db->prepare(self::SELECT_HORAIRES .
                    ' WHERE h.station_depart = :d AND h.station_arrivee = :a AND h.date_trajet = :date ORDER BY h.heure_depart');
                $stmt->execute(['d' => $recherche['depart'], 'a' => $recherche['arrivee'], 'date' => $recherche['date']]);
                $resultats = array_map([HoraireModel::class, 'fromArray'], $stmt->fetchAll());
            }
        }

        $this->render('trains-disponibles', compact('recherche', 'resultats', 'erreur'),
            'Available metros - URBIX', 'user', 'trains-disponibles');
    }

    // Current position of one metro
    public function suivi(): void {
        $this->requireUser();
        $numero = $_GET['numero_train'] ?? '';
        $suivi = null;

        if ($numero !== '') {
            $stmt = $this->db->prepare(
                'SELECT t.*, l.nom AS ligne_nom FROM train_trains t JOIN train_lignes l ON l.id = t.ligne_id WHERE t.numero = :n'
            );
            $stmt->execute(['n' => $numero]);
            if ($row = $stmt->fetch()) {
                $train = TrainModel::fromArray($row);

                $stmt = $this->db->prepare('SELECT * FROM train_lignes WHERE id = :id');
                $stmt->execute(['id' => $train->getLigneId()]);
                $itineraire = LigneModel::fromArray($stmt->fetch())->getItineraire();
                $pos = array_search($train->getStationDebut(), $itineraire, true);
                $suivante = ($pos !== false && isset($itineraire[$pos + 1])) ? $itineraire[$pos + 1] : 'Terminus';

                $stmt = $this->db->prepare(
                    "SELECT date_trajet, heure_arrivee FROM train_horaires
                     WHERE train_id = :id AND etat <> 'Cancelled'
                       AND (date_trajet > CURDATE() OR (date_trajet = CURDATE() AND heure_depart >= CURTIME()))
                     ORDER BY date_trajet, heure_depart LIMIT 1"
                );
                $stmt->execute(['id' => $train->getId()]);
                $prochain = $stmt->fetch();
                $heurePrevue = '—';
                if ($prochain) {
                    $heurePrevue = substr($prochain['heure_arrivee'], 0, 5);
                    if ($prochain['date_trajet'] !== date('Y-m-d')) {
                        $heurePrevue .= ' (' . date('d/m/Y', strtotime($prochain['date_trajet'])) . ')';
                    }
                }

                $stmt = $this->db->prepare(
                    "SELECT COALESCE(SUM(duree_retard), 0) FROM train_alertes WHERE train_id = :id AND type = 'Delay' AND etat = 'Active'"
                );
                $stmt->execute(['id' => $train->getId()]);
                $retard = (int) $stmt->fetchColumn();

                $suivi = [
                    'train'       => $train,
                    'suivante'    => $suivante,
                    'heurePrevue' => $heurePrevue,
                    'retard'      => $retard > 0 ? $retard . ' min' : 'None',
                ];
            }
        }

        $this->render('suivi-trains', [
            'numero' => $numero,
            'trains' => $this->getTrains(),
            'suivi'  => $suivi,
        ], 'Metro tracking - URBIX', 'user', 'suivi-trains');
    }

    // Times at one station for one date
    public function horaires(): void {
        $this->requireUser();
        $recherche = [
            'ligne'   => (int) ($_GET['ligne'] ?? 0),
            'station' => $_GET['station'] ?? '',
            'date'    => $_GET['date'] ?? '',
        ];
        $passages = null;
        $erreur = '';

        if (isset($_GET['ligne'])) {
            if (!$this->ligneExiste($recherche['ligne']) || !in_array($recherche['station'], self::STATIONS, true)) {
                $erreur = 'Choose a line and a station.';
            } elseif (!self::isDate($recherche['date'])) {
                $erreur = 'Enter a valid date.';
            } else {
                $stmt = $this->db->prepare(self::SELECT_HORAIRES .
                    ' WHERE h.ligne_id = :l AND h.date_trajet = :date AND (h.station_depart = :s1 OR h.station_arrivee = :s2)');
                $stmt->execute(['l' => $recherche['ligne'], 'date' => $recherche['date'],
                                's1' => $recherche['station'], 's2' => $recherche['station']]);
                $passages = [];
                foreach ($stmt->fetchAll() as $row) {
                    $h = HoraireModel::fromArray($row);
                    $heure = $h->getStationDepart() === $recherche['station'] ? $h->getHeureDepart() : $h->getHeureArrivee();
                    $passages[] = ['horaire' => $h, 'heure' => $heure];
                }
                usort($passages, fn($a, $b) => strcmp($a['heure'], $b['heure']));
            }
        }

        $this->render('horaires-voyageur', [
            'recherche' => $recherche,
            'passages'  => $passages,
            'erreur'    => $erreur,
            'lignes'    => $this->getLignes(),
        ], 'Metro schedules - URBIX', 'user', 'horaires-voyageur');
    }

    // Data for the map
    public function carte(): void {
        $this->requireUser();
        $lignes = [];
        foreach ($this->getLignes() as $l) {
            $lignes[$l->getId()] = ['nom' => $l->getNom(), 'stations' => $l->getItineraire(), 'etat' => $l->getEtat()];
        }
        $metros = array_map(fn($t) => [
            'numero' => $t->getNumero(), 'ligne' => $t->getLigneId(),
            'station' => $t->getStationDebut(), 'etat' => $t->getEtat(),
        ], $this->getTrains());

        $this->render('carte', compact('lignes', 'metros'), 'Metro map - URBIX', 'user', 'carte');
    }

    // Alerts with optional filters
    public function alertes(): void {
        $this->requireUser();
        $filtres = [
            'type_alerte'  => $_GET['type_alerte'] ?? '',
            'ligne'        => (int) ($_GET['ligne'] ?? 0),
            'numero_train' => $_GET['numero_train'] ?? '',
        ];

        $sql = AlerteController::SELECT . ' WHERE 1';
        $params = [];
        if (isset(AlerteController::TYPES[$filtres['type_alerte']])) {
            $sql .= ' AND a.type = :type';
            $params['type'] = $filtres['type_alerte'];
        }
        if ($filtres['ligne'] > 0) {
            $sql .= ' AND a.ligne_id = :ligne';
            $params['ligne'] = $filtres['ligne'];
        }
        if ($filtres['numero_train'] !== '') {
            $sql .= ' AND t.numero = :num';
            $params['num'] = $filtres['numero_train'];
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY a.date_alerte DESC, a.heure_alerte DESC');
        $stmt->execute($params);

        // Status of the metros of the chosen line, or of the chosen metro
        $metros = [];
        if ($filtres['ligne'] > 0 || $filtres['numero_train'] !== '') {
            $metros = array_filter($this->getTrains(), fn($t) =>
                (!$filtres['ligne'] || $t->getLigneId() === $filtres['ligne'])
                && ($filtres['numero_train'] === '' || $t->getNumero() === $filtres['numero_train']));
        }

        $this->render('alertes', [
            'filtres' => $filtres,
            'metros'  => $metros,
            'alertes' => array_map([AlerteModel::class, 'fromArray'], $stmt->fetchAll()),
            'lignes'  => $this->getLignes(),
            'trains'  => $this->getTrains(),
            'types'   => AlerteController::TYPES,
        ], 'Alertes - URBIX', 'user', 'alertes');
    }
}
