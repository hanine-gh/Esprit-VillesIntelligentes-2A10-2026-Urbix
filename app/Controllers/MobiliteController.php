<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/MobiliteModel.php';

class MobiliteController {
	private MobiliteModel $model;

	public function __construct() {
		if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
			session_start();
		}
		$this->model = new MobiliteModel();
	}

	protected function view(string $view, array $data = []): void {
		extract($data, EXTR_SKIP);
		$viewFile = __DIR__ . '/../Views/' . ltrim($view, '/') . '.php';
		if (file_exists($viewFile)) {
			require $viewFile;
		} else {
			echo 'Vue introuvable : ' . htmlspecialchars($viewFile);
		}
	}

	public function index(): void {
		$type = $_GET['type'] ?? 'tous';
		if (!in_array($type, ['moto', 'trottinette', 'velo', 'tous'], true)) {
			$type = 'tous';
		}
		$vehicules = $this->model->getVehicules($type);
		$locations = $this->model->getLocationsAvecVehicule();
		$flash = $_SESSION['mobilite_flash'] ?? null;
		unset($_SESSION['mobilite_flash']);

		$this->view('pages/mobilite', [
			'vehicules' => $vehicules,
			'locations' => $locations,
			'filtreActuel' => $type,
			'flash' => $flash,
		]);
	}

	public function actionPage(string $action): void {
		$erreur = '';

		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			$postAction = $_POST['action_type'] ?? $action;

			if ($postAction === 'reserver') {
				$vehiculeId = (int)($_POST['vehicule_id'] ?? 0);
				$stationRetour = trim($_POST['station_retour'] ?? '');
				$duree = (int)($_POST['duree_heures'] ?? 0);

				if ($vehiculeId <= 0 || $stationRetour === '' || $duree < 1 || $duree > 24) {
					$erreur = 'Veuillez choisir un véhicule valide, une station de retour et une durée entre 1h et 24h.';
				} else {
					$res = $this->model->createLocation($vehiculeId, $stationRetour, $duree);
					if (!empty($res['ok'])) {
						$_SESSION['mobilite_flash'] = $res;
						header('Location: index.php?page=mobilite');
						exit;
					}
					$erreur = $res['message'] ?? 'Erreur lors de la réservation.';
				}
			} elseif ($postAction === 'demarrer') {
				$locId = (int)($_POST['location_id'] ?? 0);
				$pin = trim($_POST['code_pin'] ?? '');
				if ($locId <= 0 || !preg_match('/^\d{4}$/', $pin)) {
					$erreur = 'Veuillez sélectionner une location et saisir un code PIN à 4 chiffres.';
				} else {
					$res = $this->model->demarrerLocation($locId, $pin);
					if (!empty($res['ok'])) {
						$_SESSION['mobilite_flash'] = $res;
						header('Location: index.php?page=mobilite');
						exit;
					}
					$erreur = $res['message'] ?? 'Erreur au démarrage de la location.';
				}
			} elseif ($postAction === 'prolonger') {
				$locId = (int)($_POST['location_id'] ?? 0);
				$heures = (int)($_POST['heures_ajout'] ?? 0);
				if ($locId <= 0 || $heures < 1 || $heures > 12) {
					$erreur = 'La prolongation doit être comprise entre 1h et 12h.';
				} else {
					$res = $this->model->prolongerLocation($locId, $heures);
					if (!empty($res['ok'])) {
						$_SESSION['mobilite_flash'] = $res;
						header('Location: index.php?page=mobilite');
						exit;
					}
					$erreur = $res['message'] ?? 'Erreur lors de la prolongation.';
				}
			} elseif ($postAction === 'incident') {
				$locId = (int)($_POST['location_id'] ?? 0);
				$desc = trim($_POST['description'] ?? '');
				if ($locId <= 0 || mb_strlen($desc) < 5) {
					$erreur = 'Veuillez décrire l’incident (au moins 5 caractères).';
				} else {
					$res = $this->model->signalerIncident($locId, $desc);
					if (!empty($res['ok'])) {
						$_SESSION['mobilite_flash'] = $res;
						header('Location: index.php?page=mobilite');
						exit;
					}
					$erreur = $res['message'] ?? 'Erreur lors du signalement de l’incident.';
				}
			} elseif ($postAction === 'terminer') {
				$locId = (int)($_POST['location_id'] ?? 0);
				$note = (int)($_POST['note'] ?? 0);
				if ($locId <= 0 || $note < 1 || $note > 5) {
					$erreur = 'Veuillez attribuer une note entre 1 et 5.';
				} else {
					$res = $this->model->terminerLocation($locId, $note);
					if (!empty($res['ok'])) {
						$_SESSION['mobilite_flash'] = $res;
						header('Location: index.php?page=mobilite');
						exit;
					}
					$erreur = $res['message'] ?? 'Erreur lors de la clôture de la location.';
				}
			} elseif ($postAction === 'annuler') {
				$locId = (int)($_POST['location_id'] ?? $_GET['loc'] ?? 0);
				if ($locId <= 0) {
					$erreur = 'Veuillez choisir une location valide à supprimer.';
				} else {
					$res = $this->model->deleteLocation($locId);
					if (!empty($res['ok'])) {
						$_SESSION['mobilite_flash'] = $res;
						header('Location: index.php?page=mobilite');
						exit;
					}
					$erreur = $res['message'] ?? 'Erreur lors de la suppression de la location.';
				}
			}
		}

		$this->view('pages/mobilite_action', [
			'action' => $action,
			'vehicules' => $this->model->getVehicules('tous'),
			'locations' => $this->model->getLocationsAvecVehicule(),
			'erreur' => $erreur,
		]);
	}

	public function backoffice(): void {
		$flash = $_SESSION['bo_mobilite_flash'] ?? null;
		unset($_SESSION['bo_mobilite_flash']);

		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			$boAction = $_POST['bo_action'] ?? '';

			if ($boAction === 'create_vehicule') {
				$nom = trim($_POST['nom'] ?? '');
				$type = $_POST['type'] ?? '';
				$tarif = (float)($_POST['tarif_heure'] ?? 0);
				$autonomie = trim($_POST['autonomie'] ?? '');
				$station = trim($_POST['station'] ?? '');
				$image = trim($_POST['image'] ?? 'urbix-moto.png');

				if (mb_strlen($nom) < 3 || !in_array($type, ['moto', 'trottinette', 'velo'], true) || $tarif <= 0 || $station === '' || $autonomie === '') {
					$_SESSION['bo_mobilite_flash'] = ['ok' => false, 'message' => 'Formulaire invalide : nom (min 3 car.), catégorie, tarif > 0, autonomie et station obligatoires.'];
				} else {
					$this->model->createVehicule($nom, $type, $tarif, $autonomie, $station, $image);
					$_SESSION['bo_mobilite_flash'] = ['ok' => true, 'message' => 'Véhicule ajouté en base de données.'];
				}
			} elseif ($boAction === 'update_vehicule') {
				$id = (int)($_POST['id'] ?? 0);
				$tarif = (float)($_POST['tarif_heure'] ?? 0);
				$statut = $_POST['statut'] ?? 'disponible';
				if ($id <= 0 || $tarif <= 0 || !in_array($statut, ['disponible', 'reserve', 'encours', 'maintenance'], true)) {
					$_SESSION['bo_mobilite_flash'] = ['ok' => false, 'message' => 'Valeurs de modification invalides (tarif > 0 requis).'];
				} else {
					$this->model->updateVehicule($id, $tarif, $statut);
					$_SESSION['bo_mobilite_flash'] = ['ok' => true, 'message' => 'Véhicule mis à jour.'];
				}
			} elseif ($boAction === 'delete_vehicule') {
				$id = (int)($_POST['id'] ?? 0);
				$_SESSION['bo_mobilite_flash'] = $this->model->deleteVehicule($id);
			} elseif ($boAction === 'terminer_location') {
				$locId = (int)($_POST['loc_id'] ?? 0);
				$_SESSION['bo_mobilite_flash'] = $this->model->terminerLocation($locId, 5);
			} elseif ($boAction === 'delete_location') {
				$locId = (int)($_POST['loc_id'] ?? 0);
				$_SESSION['bo_mobilite_flash'] = $this->model->deleteLocation($locId);
			}

			header('Location: index.php?page=backoffice-mobilite');
			exit;
		}

		$this->view('pages/backoffice_mobilite', [
			'vehicules' => $this->model->getVehicules('tous'),
			'locations' => $this->model->getLocationsAvecVehicule(),
			'flash' => $flash,
		]);
	}

	public function reserver(): void  { $this->actionPage('reserver'); }
	public function demarrer(): void  { $this->actionPage('demarrer'); }
	public function prolonger(): void { $this->actionPage('prolonger'); }
	public function incident(): void  { $this->actionPage('incident'); }
	public function terminer(): void  { $this->actionPage('terminer'); }
	public function annuler(): void   { $this->actionPage('annuler'); }
}