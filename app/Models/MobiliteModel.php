<?php

class MobiliteModel {
	private PDO $pdo;

	public function __construct(?PDO $pdo = null) {
		if ($pdo instanceof PDO) {
			$this->pdo = $pdo;
		} else {
			$this->pdo = new PDO(
				'mysql:host=127.0.0.1;dbname=urbix_db;charset=utf8mb4',
				'root',
				'',
				[
					PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
					PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
				]
			);
		}
	}

	// READ 1 : Liste des véhicules (avec filtre optionnel)
	public function getVehicules(?string $type = null): array {
		if ($type && in_array($type, ['moto', 'trottinette', 'velo'], true)) {
			$stmt = $this->pdo->prepare('SELECT * FROM vehicules_mobilite WHERE type = :type ORDER BY id ASC');
			$stmt->execute([':type' => $type]);
			return $stmt->fetchAll();
		}
		return $this->pdo->query('SELECT * FROM vehicules_mobilite ORDER BY id ASC')->fetchAll();
	}

	// READ 2 (JOINTURE) : Liste des locations jointes avec les infos de leur véhicule
	public function getLocationsAvecVehicule(): array {
		$sql = 'SELECT
					l.*,
					v.nom AS vehicule_nom,
					v.type AS vehicule_type,
					v.tarif_heure
				FROM locations_mobilite l
				INNER JOIN vehicules_mobilite v ON l.vehicule_id = v.id
				ORDER BY l.id DESC';
		return $this->pdo->query($sql)->fetchAll();
	}

	// CREATE véhicule (Back-Office)
	public function createVehicule(string $nom, string $type, float $tarifHeure, string $autonomie, string $station, string $image): bool {
		$sql = 'INSERT INTO vehicules_mobilite (nom, type, tarif_heure, autonomie, station, statut, image)
				VALUES (:nom, :type, :tarif_heure, :autonomie, :station, :statut, :image)';
		$stmt = $this->pdo->prepare($sql);
		return $stmt->execute([
			':nom' => $nom,
			':type' => $type,
			':tarif_heure' => $tarifHeure,
			':autonomie' => $autonomie,
			':station' => $station,
			':statut' => 'disponible',
			':image' => $image,
		]);
	}

	// UPDATE véhicule (tarif + statut)
	public function updateVehicule(int $id, float $tarifHeure, string $statut): bool {
		$stmt = $this->pdo->prepare(
			'UPDATE vehicules_mobilite SET tarif_heure = :tarif_heure, statut = :statut WHERE id = :id'
		);
		return $stmt->execute([
			':id' => $id,
			':tarif_heure' => $tarifHeure,
			':statut' => $statut,
		]);
	}

	// DELETE véhicule (Règle métier : impossible si location active)
	public function deleteVehicule(int $id): array {
		$check = $this->pdo->prepare(
			"SELECT COUNT(*) AS cnt FROM locations_mobilite WHERE vehicule_id = :id AND statut IN ('reserve', 'encours')"
		);
		$check->execute([':id' => $id]);
		if ((int)$check->fetch()['cnt'] > 0) {
			return ['ok' => false, 'message' => 'Suppression interdite : ce véhicule a une location réservée ou en cours.'];
		}

		$delAll = $this->pdo->prepare('DELETE FROM locations_mobilite WHERE vehicule_id = :id');
		$delAll->execute([':id' => $id]);

		$stmt = $this->pdo->prepare('DELETE FROM vehicules_mobilite WHERE id = :id');
		$stmt->execute([':id' => $id]);
		return ['ok' => true, 'message' => 'Véhicule supprimé avec succès.'];
	}

	// CREATE location (Règle métier : véhicule doit être disponible -> passe reserve)
	public function createLocation(int $vehiculeId, string $stationRetour, int $dureeHeures): array {
		$this->pdo->beginTransaction();
		try {
			$stmtV = $this->pdo->prepare('SELECT * FROM vehicules_mobilite WHERE id = :id FOR UPDATE');
			$stmtV->execute([':id' => $vehiculeId]);
			$v = $stmtV->fetch();

			if (!$v || $v['statut'] !== 'disponible') {
				$this->pdo->rollBack();
				return ['ok' => false, 'message' => 'Ce véhicule n’est plus disponible.'];
			}

			$montant = $dureeHeures * (float)$v['tarif_heure'];
			$codePin = (string)random_int(1000, 9999);

			$stmtL = $this->pdo->prepare(
				'INSERT INTO locations_mobilite (vehicule_id, station_depart, station_retour, duree_heures, montant, code_pin, statut)
				 VALUES (:vehicule_id, :station_depart, :station_retour, :duree_heures, :montant, :code_pin, :statut)'
			);
			$stmtL->execute([
				':vehicule_id' => $vehiculeId,
				':station_depart' => $v['station'],
				':station_retour' => $stationRetour,
				':duree_heures' => $dureeHeures,
				':montant' => $montant,
				':code_pin' => $codePin,
				':statut' => 'reserve',
			]);

			$updV = $this->pdo->prepare("UPDATE vehicules_mobilite SET statut = 'reserve' WHERE id = :id");
			$updV->execute([':id' => $vehiculeId]);

			$this->pdo->commit();
			return ['ok' => true, 'message' => "Réservation confirmée ! Votre code PIN est : {$codePin}"];
		} catch (Throwable $e) {
			if ($this->pdo->inTransaction()) {
				$this->pdo->rollBack();
			}
			return ['ok' => false, 'message' => 'Erreur base de données lors de la réservation.'];
		}
	}

	// UPDATE location : Démarrer avec vérification PIN
	public function demarrerLocation(int $locationId, string $codePin): array {
		$stmt = $this->pdo->prepare('SELECT * FROM locations_mobilite WHERE id = :id');
		$stmt->execute([':id' => $locationId]);
		$loc = $stmt->fetch();

		if (!$loc || $loc['statut'] !== 'reserve') {
			return ['ok' => false, 'message' => 'Cette location n’est pas en attente de démarrage.'];
		}
		if ($loc['code_pin'] !== $codePin) {
			return ['ok' => false, 'message' => 'Code PIN incorrect.'];
		}

		$this->pdo->prepare("UPDATE locations_mobilite SET statut = 'encours' WHERE id = :id")->execute([':id' => $locationId]);
		$this->pdo->prepare("UPDATE vehicules_mobilite SET statut = 'encours' WHERE id = :vid")->execute([':vid' => $loc['vehicule_id']]);
		return ['ok' => true, 'message' => 'Véhicule déverrouillé et trajet démarré.'];
	}

	// UPDATE location : Prolonger et recalculer le montant via jointure
	public function prolongerLocation(int $locationId, int $heuresAjout): array {
		$stmt = $this->pdo->prepare(
			'SELECT l.*, v.tarif_heure
			 FROM locations_mobilite l
			 INNER JOIN vehicules_mobilite v ON l.vehicule_id = v.id
			 WHERE l.id = :id'
		);
		$stmt->execute([':id' => $locationId]);
		$loc = $stmt->fetch();

		if (!$loc || !in_array($loc['statut'], ['reserve', 'encours'], true)) {
			return ['ok' => false, 'message' => 'Impossible de prolonger cette location.'];
		}

		$nouvelleDuree = (int)$loc['duree_heures'] + $heuresAjout;
		$nouveauMontant = $nouvelleDuree * (float)$loc['tarif_heure'];

		$upd = $this->pdo->prepare('UPDATE locations_mobilite SET duree_heures = :d, montant = :m WHERE id = :id');
		$upd->execute([':d' => $nouvelleDuree, ':m' => $nouveauMontant, ':id' => $locationId]);
		return ['ok' => true, 'message' => "Location prolongée de {$heuresAjout}h (Nouveau total : {$nouveauMontant} DT)."];
	}

	// UPDATE location : Signaler un incident -> véhicule passe en maintenance
	public function signalerIncident(int $locationId, string $description): array {
		$stmt = $this->pdo->prepare('SELECT * FROM locations_mobilite WHERE id = :id');
		$stmt->execute([':id' => $locationId]);
		$loc = $stmt->fetch();

		if (!$loc) {
			return ['ok' => false, 'message' => 'Location introuvable.'];
		}

		$this->pdo->prepare("UPDATE locations_mobilite SET statut = 'termine', incident_texte = :inc WHERE id = :id")
			->execute([':inc' => $description, ':id' => $locationId]);
		$this->pdo->prepare("UPDATE vehicules_mobilite SET statut = 'maintenance' WHERE id = :vid")
			->execute([':vid' => $loc['vehicule_id']]);
		return ['ok' => true, 'message' => 'Incident enregistré : le véhicule a été mis en maintenance.'];
	}

	// UPDATE location : Terminer et noter -> véhicule redevient disponible à la station de retour
	public function terminerLocation(int $locationId, int $note): array {
		$stmt = $this->pdo->prepare('SELECT * FROM locations_mobilite WHERE id = :id');
		$stmt->execute([':id' => $locationId]);
		$loc = $stmt->fetch();

		if (!$loc || !in_array($loc['statut'], ['reserve', 'encours'], true)) {
			return ['ok' => false, 'message' => 'Cette location est déjà clôturée.'];
		}

		$this->pdo->prepare("UPDATE locations_mobilite SET statut = 'termine', note = :note WHERE id = :id")
			->execute([':note' => $note, ':id' => $locationId]);
		$this->pdo->prepare("UPDATE vehicules_mobilite SET statut = 'disponible', station = :st WHERE id = :vid")
			->execute([':st' => $loc['station_retour'], ':vid' => $loc['vehicule_id']]);
		return ['ok' => true, 'message' => 'Location terminée et note enregistrée.'];
	}

	// DELETE location (libère le véhicule s'il était réservé ou en cours)
	public function deleteLocation(int $locationId): array {
		$stmt = $this->pdo->prepare('SELECT * FROM locations_mobilite WHERE id = :id');
		$stmt->execute([':id' => $locationId]);
		$loc = $stmt->fetch();

		if (!$loc) {
			return ['ok' => false, 'message' => 'Location introuvable.'];
		}

		$this->pdo->prepare('DELETE FROM locations_mobilite WHERE id = :id')->execute([':id' => $locationId]);

		if (in_array($loc['statut'], ['reserve', 'encours'], true)) {
			$this->pdo->prepare("UPDATE vehicules_mobilite SET statut = 'disponible' WHERE id = :vid")
				->execute([':vid' => $loc['vehicule_id']]);
		}
		return ['ok' => true, 'message' => 'Location supprimée.'];
	}
}