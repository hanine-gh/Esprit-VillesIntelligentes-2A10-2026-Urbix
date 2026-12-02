<?php
$action = $action ?? 'reserver';
$vehicules = $vehicules ?? [];
$locations = $locations ?? [];
$erreur = $erreur ?? '';

$selectedVehiculeId = (int)($_GET['vehicule'] ?? 0);
$selectedLocationId = (int)($_GET['loc'] ?? 0);

$titres = [
    'reserver' => 'Réserver un véhicule',
    'demarrer' => 'Déverrouiller / Démarrer une location',
    'prolonger' => 'Prolonger une location',
    'incident' => 'Signaler un incident',
    'terminer' => 'Terminer et noter une location',
    'annuler' => 'Supprimer une location',
];
$titrePage = $titres[$action] ?? 'Action Mobilité';
?>
<!DOCTYPE HTML>
<html>
	<head>
		<?php include __DIR__ . '/../includes/head.php'; ?>
		<title><?= htmlspecialchars($titrePage) ?> - URBIX</title>
	</head>
	<body class="is-preload">
		<div id="page-wrapper">

			<header id="header">
				<div class="logo container">
					<div>
						<h1><a href="index.php?page=mobilite" id="logo">URBIX</a></h1>
						<p>Mobilité urbaine — <?= htmlspecialchars($titrePage) ?></p>
					</div>
				</div>
			</header>

			<?php include __DIR__ . '/../includes/navbar.php'; ?>

			<section id="main">
				<div class="container">
					<div class="row gtr-200">
						<div class="col-12">
							<section class="box">
								<h2 class="major"><span><?= htmlspecialchars($titrePage) ?></span></h2>

								<div style="margin-bottom:1.2em; display:flex; gap:0.5em; flex-wrap:wrap;">
									<a href="index.php?page=mobilite" class="button alt small">← Retour Mobilité</a>
									<a href="index.php?page=mobilite-reserver" class="button <?= $action === 'reserver' ? '' : 'alt' ?> small">Réserver</a>
									<a href="index.php?page=mobilite-demarrer" class="button <?= $action === 'demarrer' ? '' : 'alt' ?> small">Déverrouiller</a>
									<a href="index.php?page=mobilite-prolonger" class="button <?= $action === 'prolonger' ? '' : 'alt' ?> small">Prolonger</a>
									<a href="index.php?page=mobilite-incident" class="button <?= $action === 'incident' ? '' : 'alt' ?> small">Incident</a>
									<a href="index.php?page=mobilite-terminer" class="button <?= $action === 'terminer' ? '' : 'alt' ?> small">Terminer</a>
									<a href="index.php?page=mobilite-annuler" class="button <?= $action === 'annuler' ? '' : 'alt' ?> small">Supprimer</a>
								</div>

								<p id="jsErrorMsg" style="color:#b42318; font-weight:700; display:<?= $erreur !== '' ? 'block' : 'none' ?>;">
									<?= htmlspecialchars($erreur) ?>
								</p>

								<?php if ($action === 'reserver'): ?>
									<form id="mobiliteActionForm" method="POST" action="index.php?page=mobilite-reserver">
										<input type="hidden" name="action_type" value="reserver" />
										<div class="row gtr-50">
											<div class="col-6 col-12-small">
												<label for="vehicule_id">Véhicule disponible</label>
												<select name="vehicule_id" id="vehicule_id" required>
													<?php foreach ($vehicules as $v): ?>
														<?php if (($v['statut'] ?? '') === 'disponible'): ?>
															<option value="<?= (int)$v['id'] ?>" <?= ((int)$v['id'] === $selectedVehiculeId) ? 'selected' : '' ?>>
																<?= htmlspecialchars($v['nom']) ?> — <?= number_format((float)$v['tarif_heure'], 2) ?> DT/h (<?= htmlspecialchars($v['station']) ?>)
															</option>
														<?php endif; ?>
													<?php endforeach; ?>
												</select>
											</div>
											<div class="col-6 col-12-small">
												<label for="station_retour">Station de retour</label>
												<select name="station_retour" id="station_retour" required>
													<option value="Station Centre Ville">Station Centre Ville</option>
													<option value="Station Campus Nord">Station Campus Nord</option>
													<option value="Station Gare Centrale">Station Gare Centrale</option>
													<option value="Station Parc Urbain">Station Parc Urbain</option>
												</select>
											</div>
											<div class="col-6 col-12-small">
												<label for="duree_heures">Durée (1 à 24 heures)</label>
												<input type="number" name="duree_heures" id="duree_heures" min="1" max="24" value="1" required />
											</div>
											<div class="col-12">
												<button type="submit" class="button">Confirmer la réservation</button>
											</div>
										</div>
									</form>
								<?php else: ?>
									<form id="mobiliteActionForm" method="POST" action="index.php?page=mobilite-<?= htmlspecialchars($action) ?>">
										<input type="hidden" name="action_type" value="<?= htmlspecialchars($action) ?>" />
										<div class="row gtr-50">
											<div class="col-6 col-12-small">
												<label for="location_id">Location concernée</label>
												<select name="location_id" id="location_id" required>
													<?php foreach ($locations as $l): ?>
														<option value="<?= (int)$l['id'] ?>" <?= ((int)$l['id'] === $selectedLocationId) ? 'selected' : '' ?>>
															#<?= (int)$l['id'] ?> — <?= htmlspecialchars($l['vehicule_nom']) ?> (<?= htmlspecialchars($l['statut']) ?>, PIN: <?= htmlspecialchars($l['code_pin']) ?>)
														</option>
													<?php endforeach; ?>
												</select>
											</div>

											<?php if ($action === 'demarrer'): ?>
												<div class="col-6 col-12-small">
													<label for="code_pin">Code PIN (4 chiffres)</label>
													<input type="text" name="code_pin" id="code_pin" maxlength="4" pattern="\d{4}" placeholder="Ex: 1234" required />
												</div>
											<?php elseif ($action === 'prolonger'): ?>
												<div class="col-6 col-12-small">
													<label for="heures_ajout">Heures supplémentaires (1 à 12h)</label>
													<input type="number" name="heures_ajout" id="heures_ajout" min="1" max="12" value="1" required />
												</div>
											<?php elseif ($action === 'incident'): ?>
												<div class="col-6 col-12-small">
													<label for="description">Description de l'incident (min. 5 caractères)</label>
													<input type="text" name="description" id="description" minlength="5" placeholder="Ex: Batterie faible / crevaison" required />
												</div>
											<?php elseif ($action === 'terminer'): ?>
												<div class="col-6 col-12-small">
													<label for="note">Note (1 à 5)</label>
													<select name="note" id="note" required>
														<option value="5">5 / 5</option>
														<option value="4">4 / 5</option>
														<option value="3">3 / 5</option>
														<option value="2">2 / 5</option>
														<option value="1">1 / 5</option>
													</select>
												</div>
											<?php endif; ?>

											<div class="col-12">
												<button type="submit" class="button">Valider l'action</button>
											</div>
										</div>
									</form>
								<?php endif; ?>
							</section>
						</div>
					</div>
				</div>
			</section>

			<?php include __DIR__ . '/../includes/footer.php'; ?>
		</div>

		<?php include __DIR__ . '/../includes/auth-modal.php'; ?>
		<?php include __DIR__ . '/../includes/scripts.php'; ?>
		<script>
			(function () {
				const form = document.getElementById('mobiliteActionForm');
				const errBox = document.getElementById('jsErrorMsg');
				if (!form || !errBox) return;

				form.addEventListener('submit', function (e) {
					const action = form.querySelector('input[name="action_type"]')?.value || '';
					let msg = '';

					if (action === 'reserver') {
						const v = document.getElementById('vehicule_id');
						const d = parseInt(document.getElementById('duree_heures')?.value || '0', 10);
						if (!v || !v.value) msg = 'Aucun véhicule disponible sélectionné.';
						else if (isNaN(d) || d < 1 || d > 24) msg = 'La durée doit être comprise entre 1 et 24 heures.';
					} else if (action === 'demarrer') {
						const pin = (document.getElementById('code_pin')?.value || '').trim();
						if (!/^\d{4}$/.test(pin)) msg = 'Le code PIN doit contenir exactement 4 chiffres.';
					} else if (action === 'prolonger') {
						const h = parseInt(document.getElementById('heures_ajout')?.value || '0', 10);
						if (isNaN(h) || h < 1 || h > 12) msg = 'Les heures supplémentaires doivent être entre 1 et 12.';
					} else if (action === 'incident') {
						const desc = (document.getElementById('description')?.value || '').trim();
						if (desc.length < 5) msg = 'La description doit contenir au moins 5 caractères.';
					}

					if (msg !== '') {
						e.preventDefault();
						errBox.textContent = msg;
						errBox.style.display = 'block';
					}
				});
			})();
		</script>
	</body>
</html>