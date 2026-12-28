<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Models\TrainLigneModel;
use PDO;
use PDOException;

/** TrainLigneController : gestion des lignes ferroviaires (admin). */
class TrainLigneController extends Controller
{
    use UserFormTrait;
    use AdminTrait;
    use TrainTrait;

    public const ETATS = ['En service', 'Perturbée', 'Interrompue'];

    protected string $page  = 'admin-train-lignes';
    protected string $title = 'Lignes ferroviaires | Backoffice Urbix';

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    private function valider(array $f): array
    {
        $e = [];
        if (!preg_match('/^Ligne [A-Z]$/', $f['nom'])) {
            $e['nom_ligne'] = 'Le nom de la ligne est une lettre de A à Z (exemple : A pour « Ligne A »).';
        } else {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM train_lignes WHERE nom = :n AND id <> :id');
            $stmt->execute(['n' => $f['nom'], 'id' => $f['id']]);
            if ((int) $stmt->fetchColumn() > 0) {
                $e['nom_ligne'] = 'Une ligne porte déjà ce nom.';
            }
        }
        if (!in_array($f['depart'], self::trainStations(), true)) {
            $e['depart'] = 'Choisissez la station de départ.';
        }
        if (!in_array($f['arrivee'], self::trainStations(), true)) {
            $e['arrivee'] = "Choisissez la station d'arrivée.";
        } elseif ($f['depart'] === $f['arrivee']) {
            $e['arrivee'] = "La station d'arrivée doit être différente de la station de départ.";
        }
        $milieu = array_filter(array_map('trim', explode(',', $f['stations'])), 'strlen');
        if (count($milieu) !== count(array_unique($milieu)) || array_intersect($milieu, [$f['depart'], $f['arrivee']])) {
            $e['stations'] = "Les stations intermédiaires ne doivent pas se répéter ni contenir le départ ou l'arrivée.";
        } elseif (mb_strlen($f['stations']) > 255) {
            $e['stations'] = 'Les stations intermédiaires ne doivent pas dépasser 255 caractères.';
        }
        if (!is_numeric($f['distance']) || (float) $f['distance'] < 0.1 || (float) $f['distance'] > 1000) {
            $e['distance'] = 'La distance est obligatoire : un nombre entre 0,1 et 1000 km.';
        }
        if (!in_array($f['etat'], self::ETATS, true)) {
            $e['etat'] = 'Choisissez un état.';
        }
        return $e;
    }

    // index.php?page=admin-train-lignes
    public function indexAction(): void
    {
        $this->requireSuperAdmin();
        $erreurs = [];
        $form = ['id' => 0, 'nom' => '', 'depart' => '', 'arrivee' => '', 'stations' => '', 'distance' => '', 'etat' => ''];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $form = [
                'id'       => $this->intFromPost(),
                'nom'      => self::nomLigne((string) ($_POST['nom_ligne'] ?? '')),
                'depart'   => (string) ($_POST['depart'] ?? ''),
                'arrivee'  => (string) ($_POST['arrivee'] ?? ''),
                'stations' => self::stationsIntermediaires((string) ($_POST['stations'] ?? '')),
                'distance' => trim(str_replace(',', '.', (string) ($_POST['distance'] ?? ''))),
                'etat'     => (string) ($_POST['etat'] ?? ''),
            ];
            $erreurs = $this->csrfOk() ? $this->valider($form) : ['csrf' => 'Session expirée, veuillez réessayer.'];

            if (!$erreurs) {
                $l = new TrainLigneModel();
                $l->setId($form['id'] ?: null);
                $l->setNom($form['nom']);
                $l->setStationDepart($form['depart']);
                $l->setStationArrivee($form['arrivee']);
                $l->setStationsIntermediaires($form['stations']);
                $l->setDistance($form['distance'] === '' ? null : round((float) $form['distance'], 1));
                $l->setEtat($form['etat']);

                $params = ['nom' => $l->getNom(), 'dep' => $l->getStationDepart(), 'arr' => $l->getStationArrivee(),
                           'st' => $l->getStationsIntermediaires(), 'km' => $l->getDistance(), 'etat' => $l->getEtat()];
                if ($l->getId()) {
                    $this->db->prepare('UPDATE train_lignes SET nom = :nom, station_depart = :dep, station_arrivee = :arr,
                                               stations_intermediaires = :st, distance = :km, etat = :etat WHERE id = :id')
                        ->execute($params + ['id' => $l->getId()]);
                    // Règle métier : une ligne interrompue rend indisponibles ses trains en circulation
                    $nbArretes = 0;
                    if ($l->getEtat() === 'Interrompue') {
                        $stmt = $this->db->prepare("UPDATE train_trains SET etat = 'Indisponible' WHERE ligne_id = :id AND etat = 'En circulation'");
                        $stmt->execute(['id' => $l->getId()]);
                        $nbArretes = $stmt->rowCount();
                    }
                    $this->flash('success', $l->getNom() . ' modifiée.'
                        . ($nbArretes ? " Ligne interrompue : $nbArretes train(s) passé(s) en « Indisponible »." : ''));
                } else {
                    $this->db->prepare('INSERT INTO train_lignes (nom, station_depart, station_arrivee, stations_intermediaires, distance, etat)
                                        VALUES (:nom, :dep, :arr, :st, :km, :etat)')
                        ->execute($params);
                    $this->flash('success', $l->getNom() . ' ajoutée.');
                }
                self::redirect('admin-train-lignes');
            }
        } elseif ($id = $this->intFromQuery('edit')) {
            $stmt = $this->db->prepare('SELECT * FROM train_lignes WHERE id = :id');
            $stmt->execute(['id' => $id]);
            if ($row = $stmt->fetch()) {
                $l = TrainLigneModel::fromArray($row);
                $form = ['id' => $l->getId(), 'nom' => $l->getNom(), 'depart' => $l->getStationDepart(), 'arrivee' => $l->getStationArrivee(),
                         'stations' => $l->getStationsIntermediaires(),
                         'distance' => $l->getDistance() === null ? '' : (string) $l->getDistance(), 'etat' => $l->getEtat()];
            }
        }

        // Trains et capacité totale de chaque ligne
        $stats = $this->db->query(
            "SELECT ligne_id, GROUP_CONCAT(numero ORDER BY numero SEPARATOR ', ') AS numeros, SUM(capacite) AS places
             FROM train_trains GROUP BY ligne_id"
        )->fetchAll(PDO::FETCH_UNIQUE);

        // Filtre : une seule ligne (0 = toutes)
        $choix  = $this->intFromQuery('ligne');
        $toutes = $this->getTrainLignes();
        $lignes = array_values(array_filter($toutes, fn($l) => !$choix || $l->getId() === $choix));

        $this->render('admin_train_lignes', [
            'form' => $form, 'erreurs' => $erreurs, 'flash' => $this->popFlash(),
            'lignes' => $lignes, 'toutes' => $toutes, 'choix' => $choix, 'stats' => $stats,
            'etats' => self::ETATS, 'stations' => self::trainStations(),
        ], 'layout_admin');
    }

    /** "a", "A" ou "Ligne a" -> "Ligne A" (le nom d'une ligne est une lettre). */
    private static function nomLigne(string $saisie): string
    {
        $v = strtoupper(trim(preg_replace('/^\s*ligne\s*/i', '', $saisie) ?? ''));
        return preg_match('/^[A-Z]$/', $v) ? 'Ligne ' . $v : trim($saisie);
    }

    /** Stations séparées par des virgules, avec l'orthographe officielle (Ariana, Le Bardo...). */
    private static function stationsIntermediaires(string $saisie): string
    {
        $noms = array_filter(array_map('trim', explode(',', $saisie)), 'strlen');
        return implode(', ', array_map(static function (string $nom): string {
            foreach (self::trainStations() as $s) {
                if (strcasecmp($s, $nom) === 0) {
                    return $s;
                }
            }
            return $nom;
        }, $noms));
    }

    public function deleteAction(): void
    {
        $this->requireSuperAdmin();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $this->csrfOk()) {
            try {
                $stmt = $this->db->prepare('DELETE FROM train_lignes WHERE id = :id');
                $stmt->execute(['id' => $this->intFromPost()]);
                $stmt->rowCount() ? $this->flash('success', 'Ligne supprimée.') : $this->flash('danger', 'Ligne introuvable.');
            } catch (PDOException $e) {
                // Clé étrangère : des trains, horaires ou alertes utilisent encore cette ligne
                $this->flash('danger', "Impossible de supprimer cette ligne : des trains, horaires ou alertes l'utilisent encore.");
            }
        }
        self::redirect('admin-train-lignes');
    }
}
