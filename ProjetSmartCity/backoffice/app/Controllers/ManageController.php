<?php
namespace App\Controllers;

use App\Models\Crud;

// Handles the CRUD (add / edit / delete) of every back-office management page
class ManageController extends Controller {

    private const TITLES = [
        'manage-stations'     => 'Gérer les stations | Urbix',
        'manage-routes'       => 'Gérer les trajets | Urbix',
        'manage-drivers'      => 'Gérer les chauffeurs | Urbix',
        'manage-louages'      => 'Gérer les louages | Urbix',
        'manage-prices'       => 'Gérer les prix | Urbix',
        'manage-schedules'    => 'Gérer les départs | Urbix',
        'manage-reservations' => 'Gérer les réservations | Urbix',
        'manage-complaints'   => 'Gérer les réclamations | Urbix',
    ];

    // table + accepted fields (+ server-side required fields) for each entity
    private const ENTITIES = [
        'station' => [
            'table'    => 'louage_stations',
            'page'     => 'manage-stations',
            'fields'   => ['nom' => 'str', 'ville' => 'str', 'adresse' => 'str'],
            'required' => ['nom', 'ville'],
        ],
        'route' => [
            'table'    => 'louage_routes',
            'page'     => 'manage-routes',
            'fields'   => ['station_depart_id' => 'int', 'station_arrivee_id' => 'int', 'prix' => 'float'],
            'required' => ['station_depart_id', 'station_arrivee_id', 'prix'],
        ],
        'driver' => [
            'table'    => 'louage_chauffeurs',
            'page'     => 'manage-drivers',
            'fields'   => ['nom' => 'str', 'telephone' => 'str', 'permis' => 'str', 'statut' => 'str'],
            'required' => ['nom'],
        ],
        'vehicle' => [
            'table'    => 'louage_vehicules',
            'page'     => 'manage-louages',
            'fields'   => ['immatriculation' => 'str', 'modele' => 'str', 'capacite' => 'int', 'chauffeur_id' => 'int', 'statut' => 'str'],
            'required' => ['immatriculation', 'modele', 'capacite'],
        ],
        'price' => [
            'table'    => 'louage_routes',
            'page'     => 'manage-prices',
            'fields'   => ['prix' => 'float'],
            'required' => ['prix'],
        ],
        'schedule' => [
            'table'    => 'louage_horaires',
            'page'     => 'manage-schedules',
            'fields'   => ['route_id' => 'int', 'vehicule_id' => 'int', 'depart_at' => 'datetime', 'arrivee_at' => 'datetime'],
            'required' => ['depart_at'],
        ],
        'reservation' => [
            'table'    => 'louage_reservations',
            'page'     => 'manage-reservations',
            'fields'   => ['statut' => 'str'],
            'required' => ['statut'],
        ],
        'complaint' => [
            'table'    => 'louage_reclamations',
            'page'     => 'manage-complaints',
            'fields'   => ['passager' => 'str', 'sujet' => 'str', 'message' => 'str', 'statut' => 'str'],
            'required' => ['passager', 'sujet', 'message'],
        ],
        'notification' => [
            'table'    => 'louage_notifications',
            'page'     => 'manage-complaints',
            'fields'   => ['message' => 'str'],
            'required' => ['message'],
        ],
    ];

    // Display a management page with its list and (optionally) the row being edited
    public function index(): void {
        $key = $_GET['page'] ?? '';

        if (!isset(self::TITLES[$key])) {
            http_response_code(404);
            exit('Page introuvable');
        }

        $this->page  = $key;
        $this->title = self::TITLES[$key];

        $message = $_SESSION['manage_message'] ?? '';
        unset($_SESSION['manage_message']);

        $editRow = null;
        $editId  = (int) ($_GET['edit'] ?? 0);
        $entity  = $this->entityForPage($key);
        if ($editId > 0 && $entity !== null) {
            $editRow = Crud::find(self::ENTITIES[$entity]['table'], $editId);
            // Pour un prix, on récupère les villes de départ et d'arrivée du trajet édité
            if ($entity === 'price' && $editRow) {
                $villes = Crud::query(
                    'SELECT d.ville AS dep, a.ville AS arr
                     FROM `louage_routes` r
                     JOIN `louage_stations` d ON d.id = r.station_depart_id
                     JOIN `louage_stations` a ON a.id = r.station_arrivee_id
                     WHERE r.id = ? LIMIT 1',
                    [$editId]
                );
                if ($villes) {
                    $editRow['dep'] = $villes[0]['dep'];
                    $editRow['arr'] = $villes[0]['arr'];
                }
            }
            // Pour un horaire, on récupère les villes de départ et d'arrivée du trajet de l'horaire
            if ($entity === 'schedule' && $editRow && !empty($editRow['route_id'])) {
                $villes = Crud::query(
                    'SELECT d.ville AS dep, a.ville AS arr
                     FROM `louage_routes` r
                     JOIN `louage_stations` d ON d.id = r.station_depart_id
                     JOIN `louage_stations` a ON a.id = r.station_arrivee_id
                     WHERE r.id = ? LIMIT 1',
                    [(int) $editRow['route_id']]
                );
                if ($villes) {
                    $editRow['dep'] = $villes[0]['dep'];
                    $editRow['arr'] = $villes[0]['arr'];
                }
            }
        }

        $data              = $this->loadData($key);
        $data['message']   = $message;
        $data['editRow']   = $editRow;

        $this->render($key, $data);
    }

    // Handle an add / edit / delete submitted from a management page
    public function save(): void {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('manage-stations');
        }

        $entity = (string) ($_POST['entity'] ?? '');
        $action = (string) ($_POST['action'] ?? '');
        $id     = (int) ($_POST['id'] ?? 0);

        if (!isset(self::ENTITIES[$entity])) {
            $_SESSION['manage_message'] = 'Entité inconnue.';
            $this->redirect('manage-stations');
        }

        $cfg  = self::ENTITIES[$entity];
        $page = $cfg['page'];

        try {
            if ($action === 'delete') {
                Crud::delete($cfg['table'], $id);
                $_SESSION['manage_message'] = 'Enregistrement supprimé.';
                $this->redirect($page);
            }

            // L'admin indique si la réclamation est résolue ou non
            if ($entity === 'complaint' && $action === 'status') {
                $statut = (string) ($_POST['statut'] ?? '');
                if ($id > 0 && in_array($statut, ['Open', 'Resolved'], true)) {
                    Crud::update('louage_reclamations', $id, ['statut' => $statut]);
                    $_SESSION['manage_message'] = 'Statut de la réclamation mis à jour.';
                } else {
                    $_SESSION['manage_message'] = 'Statut invalide.';
                }
                $this->redirect($page);
            }

            // Collect + validate the submitted fields (server-side only)
            $data   = [];
            $missing = [];
            foreach ($cfg['fields'] as $field => $type) {
                $raw = $_POST[$field] ?? '';
                if (is_array($raw)) {
                    $raw = '';
                }
                $raw = trim((string) $raw);

                if (in_array($field, $cfg['required'], true) && $raw === '') {
                    $missing[] = $field;
                    continue;
                }

                switch ($type) {
                    case 'int':      $data[$field] = ($raw === '' ? null : (int) $raw); break;
                    case 'float':    $data[$field] = ($raw === '' ? null : (float) $raw); break;
                    case 'datetime': $data[$field] = ($raw === '' ? null : str_replace('T', ' ', $raw)); break;
                    default:         $data[$field] = $raw;
                }
            }

            if ($missing) {
                $_SESSION['manage_message'] = 'Champs obligatoires manquants : ' . implode(', ', $missing) . '.';
                $this->redirect($page);
            }

            // Un prix est défini par le couple ville de départ / ville d'arrivée
            if ($entity === 'price') {
                $depart  = trim((string) ($_POST['depart'] ?? ''));
                $arrivee = trim((string) ($_POST['arrivee'] ?? ''));

                if ($depart === '' || $arrivee === '' || $depart === $arrivee) {
                    $_SESSION['manage_message'] = 'Choisissez une ville de départ et une ville d\'arrivée différentes.';
                    $this->redirect($page);
                }

                $dep = Crud::query('SELECT id FROM `louage_stations` WHERE ville = ? ORDER BY id LIMIT 1', [$depart]);
                $arr = Crud::query('SELECT id FROM `louage_stations` WHERE ville = ? ORDER BY id LIMIT 1', [$arrivee]);

                if (!$dep || !$arr) {
                    $_SESSION['manage_message'] = 'Ville introuvable.';
                    $this->redirect($page);
                }

                $depId = (int) $dep[0]['id'];
                $arrId = (int) $arr[0]['id'];

                $existing = Crud::query(
                    'SELECT id FROM `louage_routes` WHERE station_depart_id = ? AND station_arrivee_id = ? LIMIT 1',
                    [$depId, $arrId]
                );

                if ($existing) {
                    Crud::update('louage_routes', (int) $existing[0]['id'], ['prix' => $data['prix']]);
                    $_SESSION['manage_message'] = 'Prix mis à jour.';
                } else {
                    Crud::insert('louage_routes', [
                        'station_depart_id'  => $depId,
                        'station_arrivee_id' => $arrId,
                        'prix'               => $data['prix'],
                    ]);
                    $_SESSION['manage_message'] = 'Prix défini pour ce nouveau trajet.';
                }
                $this->redirect($page);
            }

            // Un horaire est défini par le couple ville de départ / ville d'arrivée
            if ($entity === 'schedule') {
                $depart  = trim((string) ($_POST['depart'] ?? ''));
                $arrivee = trim((string) ($_POST['arrivee'] ?? ''));

                if ($depart === '' || $arrivee === '' || $depart === $arrivee) {
                    $_SESSION['manage_message'] = 'Choisissez une ville de départ et une ville d\'arrivée différentes.';
                    $this->redirect($page);
                }

                $dep = Crud::query('SELECT id FROM `louage_stations` WHERE ville = ? ORDER BY id LIMIT 1', [$depart]);
                $arr = Crud::query('SELECT id FROM `louage_stations` WHERE ville = ? ORDER BY id LIMIT 1', [$arrivee]);

                if (!$dep || !$arr) {
                    $_SESSION['manage_message'] = 'Ville introuvable.';
                    $this->redirect($page);
                }

                $depId = (int) $dep[0]['id'];
                $arrId = (int) $arr[0]['id'];

                $existing = Crud::query(
                    'SELECT id FROM `louage_routes` WHERE station_depart_id = ? AND station_arrivee_id = ? LIMIT 1',
                    [$depId, $arrId]
                );

                if (!$existing) {
                    Crud::insert('louage_routes', [
                        'station_depart_id'  => $depId,
                        'station_arrivee_id' => $arrId,
                        'prix'               => null,
                    ]);
                    $existing = Crud::query(
                        'SELECT id FROM `louage_routes` WHERE station_depart_id = ? AND station_arrivee_id = ? LIMIT 1',
                        [$depId, $arrId]
                    );
                }

                $data['route_id'] = (int) $existing[0]['id'];

                // La durée (en heures) saisie calcule automatiquement l'heure d'arrivée estimée
                $duree = (float) str_replace(',', '.', (string) ($_POST['duree'] ?? ''));
                if ($duree > 0 && !empty($data['depart_at'])) {
                    $ts = strtotime((string) $data['depart_at']);
                    if ($ts !== false) {
                        $data['arrivee_at'] = date('Y-m-d H:i:s', $ts + (int) round($duree * 3600));
                    }
                }
            }

            if ($action === 'edit' && $id > 0) {
                Crud::update($cfg['table'], $id, $data);
                $_SESSION['manage_message'] = 'Enregistrement mis à jour.';
            } else {
                Crud::insert($cfg['table'], $data);
                $_SESSION['manage_message'] = 'Enregistrement ajouté.';
            }
        } catch (\PDOException $e) {
            $_SESSION['manage_message'] = 'Erreur de base de données : ' . $e->getMessage();
        }

        $this->redirect($page);
    }

    // Rows + lookup lists needed by each management page (avec filtres optionnels)
    private function loadData(string $key): array {
        $q      = trim((string) ($_GET['q'] ?? ''));
        $statut = trim((string) ($_GET['statut'] ?? ''));
        $date   = trim((string) ($_GET['date'] ?? ''));

        switch ($key) {
            case 'manage-stations': {
                $where  = [];
                $params = [];
                if ($q !== '') {
                    $where[] = '(nom LIKE ? OR ville LIKE ? OR adresse LIKE ?)';
                    array_push($params, "%$q%", "%$q%", "%$q%");
                }
                $sql = 'SELECT * FROM `louage_stations`'
                     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
                     . ' ORDER BY ville, nom';
                return ['rows' => Crud::query($sql, $params), 'q' => $q];
            }

            case 'manage-routes': {
                $depart  = trim((string) ($_GET['depart'] ?? ''));
                $arrivee = trim((string) ($_GET['arrivee'] ?? ''));
                $where   = [];
                $params  = [];
                if ($depart !== '') {
                    $where[]  = 'd.ville = ?';
                    $params[] = $depart;
                }
                if ($arrivee !== '') {
                    $where[]  = 'a.ville = ?';
                    $params[] = $arrivee;
                }
                return [
                    'rows'     => Crud::query($this->routeListSql($where ? implode(' AND ', $where) : ''), $params),
                    'stations' => Crud::query('SELECT id, nom, ville FROM `louage_stations` ORDER BY ville, nom'),
                    'cities'   => Crud::query('SELECT DISTINCT ville FROM `louage_stations` ORDER BY ville'),
                    'depart'   => $depart,
                    'arrivee'  => $arrivee,
                ];
            }

            case 'manage-drivers': {
                $where  = [];
                $params = [];
                if ($q !== '') {
                    $where[] = '(nom LIKE ? OR telephone LIKE ? OR permis LIKE ?)';
                    array_push($params, "%$q%", "%$q%", "%$q%");
                }
                if ($statut !== '') {
                    $where[]  = 'statut = ?';
                    $params[] = $statut;
                }
                $sql = 'SELECT * FROM `louage_chauffeurs`'
                     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
                     . ' ORDER BY nom';
                return ['rows' => Crud::query($sql, $params), 'q' => $q, 'statut' => $statut];
            }

            case 'manage-louages': {
                $where  = [];
                $params = [];
                if ($q !== '') {
                    $where[] = '(v.immatriculation LIKE ? OR v.modele LIKE ? OR c.nom LIKE ?)';
                    array_push($params, "%$q%", "%$q%", "%$q%");
                }
                if ($statut !== '') {
                    $where[]  = 'v.statut = ?';
                    $params[] = $statut;
                }
                $sql = 'SELECT v.*, c.nom AS chauffeur FROM `louage_vehicules` v
                        LEFT JOIN `louage_chauffeurs` c ON c.id = v.chauffeur_id'
                     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
                     . ' ORDER BY v.id';
                return [
                    'rows'    => Crud::query($sql, $params),
                    'drivers' => Crud::query('SELECT id, nom FROM `louage_chauffeurs` ORDER BY nom'),
                    'q'       => $q,
                    'statut'  => $statut,
                ];
            }

            case 'manage-prices': {
                $depart  = trim((string) ($_GET['depart'] ?? ''));
                $arrivee = trim((string) ($_GET['arrivee'] ?? ''));
                $where   = [];
                $params  = [];
                if ($depart !== '') {
                    $where[]  = 'd.ville = ?';
                    $params[] = $depart;
                }
                if ($arrivee !== '') {
                    $where[]  = 'a.ville = ?';
                    $params[] = $arrivee;
                }
                return [
                    'rows'    => Crud::query($this->routeListSql($where ? implode(' AND ', $where) : ''), $params),
                    'cities'  => Crud::query('SELECT DISTINCT ville FROM `louage_stations` ORDER BY ville'),
                    'depart'  => $depart,
                    'arrivee' => $arrivee,
                ];
            }

            case 'manage-schedules': {
                $depart  = trim((string) ($_GET['depart'] ?? ''));
                $arrivee = trim((string) ($_GET['arrivee'] ?? ''));
                $where   = [];
                $params  = [];
                if ($depart !== '') {
                    $where[]  = 'd.ville = ?';
                    $params[] = $depart;
                }
                if ($arrivee !== '') {
                    $where[]  = 'a.ville = ?';
                    $params[] = $arrivee;
                }
                if ($date !== '') {
                    $where[]  = 'DATE(h.depart_at) = ?';
                    $params[] = $date;
                }
                $sql = 'SELECT h.*, d.ville AS dep, a.ville AS arr, v.immatriculation, c.nom AS chauffeur
                        FROM `louage_horaires` h
                        JOIN `louage_routes` r ON r.id = h.route_id
                        JOIN `louage_stations` d ON d.id = r.station_depart_id
                        JOIN `louage_stations` a ON a.id = r.station_arrivee_id
                        LEFT JOIN `louage_vehicules` v ON v.id = h.vehicule_id
                        LEFT JOIN `louage_chauffeurs` c ON c.id = v.chauffeur_id'
                     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
                     . ' ORDER BY h.depart_at DESC';
                return [
                    'rows'     => Crud::query($sql, $params),
                    'cities'   => Crud::query('SELECT DISTINCT ville FROM `louage_stations` ORDER BY ville'),
                    'vehicles' => Crud::query('SELECT v.id, v.immatriculation, c.nom AS chauffeur
                                               FROM `louage_vehicules` v
                                               LEFT JOIN `louage_chauffeurs` c ON c.id = v.chauffeur_id
                                               ORDER BY v.immatriculation'),
                    'depart'   => $depart,
                    'arrivee'  => $arrivee,
                    'date'     => $date,
                ];
            }

            case 'manage-reservations': {
                $where  = [];
                $params = [];
                if ($q !== '') {
                    $where[] = '(res.passager LIKE ? OR d.ville LIKE ? OR a.ville LIKE ?)';
                    array_push($params, "%$q%", "%$q%", "%$q%");
                }
                if ($statut !== '') {
                    $where[]  = 'res.statut = ?';
                    $params[] = $statut;
                }
                $sql = 'SELECT res.id, res.passager, res.places, res.statut, h.depart_at, d.ville AS dep, a.ville AS arr
                        FROM `louage_reservations` res
                        JOIN `louage_horaires` h ON h.id = res.horaire_id
                        JOIN `louage_routes` r ON r.id = h.route_id
                        JOIN `louage_stations` d ON d.id = r.station_depart_id
                        JOIN `louage_stations` a ON a.id = r.station_arrivee_id'
                     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
                     . ' ORDER BY res.id DESC';
                return ['rows' => Crud::query($sql, $params), 'q' => $q, 'statut' => $statut];
            }

            case 'manage-complaints': {
                $where  = [];
                $params = [];
                if ($q !== '') {
                    $where[] = '(passager LIKE ? OR sujet LIKE ? OR message LIKE ?)';
                    array_push($params, "%$q%", "%$q%", "%$q%");
                }
                if ($statut !== '') {
                    $where[]  = 'statut = ?';
                    $params[] = $statut;
                }
                $sql = 'SELECT * FROM `louage_reclamations`'
                     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
                     . ' ORDER BY id DESC';
                return ['rows' => Crud::query($sql, $params), 'q' => $q, 'statut' => $statut];
            }
        }

        return [];
    }

    private function routeListSql(string $where = ''): string {
        $sql = 'SELECT r.id, r.station_depart_id, r.station_arrivee_id, r.prix, d.ville AS dep, a.ville AS arr
                FROM `louage_routes` r
                JOIN `louage_stations` d ON d.id = r.station_depart_id
                JOIN `louage_stations` a ON a.id = r.station_arrivee_id';
        if ($where !== '') {
            $sql .= ' WHERE ' . $where;
        }
        return $sql . ' ORDER BY d.ville, a.ville';
    }

    private function entityForPage(string $page): ?string {
        foreach (self::ENTITIES as $name => $cfg) {
            if ($cfg['page'] === $page) {
                return $name;
            }
        }
        return null;
    }

    private function redirect(string $page): void {
        header('Location: ' . BASE_URL . 'index.php?page=' . $page);
        exit;
    }
}
