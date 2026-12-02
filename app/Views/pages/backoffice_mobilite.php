<?php
$vehicules = $vehicules ?? [];
$locations = $locations ?? [];
$flash = $flash ?? null;

$totalVehicules = count($vehicules);
$dispos = count(array_filter($vehicules, fn($v) => ($v['statut'] ?? '') === 'disponible'));
$actives = count(array_filter($vehicules, fn($v) => in_array($v['statut'] ?? '', ['reserve', 'encours'], true)));
$maint = count(array_filter($vehicules, fn($v) => ($v['statut'] ?? '') === 'maintenance'));
$revenus = array_reduce($locations, fn($acc, $l) => $acc + (float)($l['montant'] ?? 0), 0.0);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<title>Back-Office Mobilité | Urbix</title>
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
	<style>
		:root {
			--bg-main: #0f172a;
			--bg-gradient: radial-gradient(circle at top right, #1e293b 0%, #0b1120 65%, #070b14 100%);
			--bg-sidebar: rgba(15, 23, 42, 0.96);
			--border-color: rgba(148, 163, 184, 0.16);
			--text-main: #f1f5f9;
			--text-muted: #94a3b8;
			--accent-blue: #4f7cff;
			--accent-blue-hover: #3b66e8;
			--btn-edit: #16a34a;
			--btn-delete: #ef4444;
			--input-bg: rgba(30, 41, 59, 0.55);
		}
		* {
			box-sizing: border-box;
			margin: 0;
			padding: 0;
			font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
		}
		body {
			background: var(--bg-gradient);
			color: var(--text-main);
			min-height: 100vh;
			display: flex;
		}
		/* Sidebar gauche bleu nuit */
		.sidebar {
			width: 245px;
			min-height: 100vh;
			background: var(--bg-sidebar);
			border-right: 1px solid var(--border-color);
			padding: 24px 16px;
			display: flex;
			flex-direction: column;
			flex-shrink: 0;
		}
		.brand {
			display: flex;
			align-items: center;
			justify-content: space-between;
			padding: 0 10px 22px 10px;
			border-bottom: 1px solid var(--border-color);
			margin-bottom: 18px;
		}
		.brand-left {
			display: flex;
			align-items: center;
			gap: 10px;
			font-size: 1.15rem;
			font-weight: 700;
			color: #fff;
		}
		.brand-dot {
			width: 10px;
			height: 10px;
			border-radius: 50%;
			background: var(--accent-blue);
		}
		.menu-label {
			font-size: 0.78rem;
			text-transform: uppercase;
			letter-spacing: 0.06em;
			color: var(--text-muted);
			padding: 0 12px 10px 12px;
		}
		.nav-list {
			list-style: none;
			display: flex;
			flex-direction: column;
			gap: 6px;
		}
		.nav-list a {
			display: flex;
			align-items: center;
			gap: 12px;
			padding: 11px 14px;
			border-radius: 8px;
			color: var(--text-muted);
			text-decoration: none;
			font-size: 0.94rem;
			font-weight: 500;
			transition: all 0.2s ease;
		}
		.nav-list a:hover {
			background: rgba(79, 124, 255, 0.14);
			color: #fff;
		}
		.nav-list a.active {
			background: linear-gradient(90deg, #5b86ff 0%, #3b66e8 100%);
			color: #fff;
			font-weight: 600;
			box-shadow: 0 6px 18px rgba(59, 102, 232, 0.35);
		}
		/* Contenu principal */
		.main-content {
			flex: 1;
			padding: 34px 44px;
			overflow-x: auto;
		}
		.page-header {
			display: flex;
			justify-content: space-between;
			align-items: flex-start;
			flex-wrap: wrap;
			gap: 16px;
			margin-bottom: 26px;
		}
		.page-header h1 {
			font-size: 1.75rem;
			font-weight: 700;
			margin-bottom: 6px;
		}
		.page-header p {
			color: var(--text-muted);
			font-size: 0.95rem;
		}
		.btn-front {
			background: rgba(79, 124, 255, 0.18);
			border: 1px solid rgba(79, 124, 255, 0.45);
			color: #dbeafe;
			padding: 9px 16px;
			border-radius: 7px;
			text-decoration: none;
			font-size: 0.9rem;
			font-weight: 600;
		}
		.btn-front:hover {
			background: var(--accent-blue);
			color: #fff;
		}
		/* Alertes */
		.flash-box {
			padding: 12px 16px;
			border-radius: 8px;
			margin-bottom: 22px;
			font-weight: 600;
			font-size: 0.93rem;
		}
		.flash-ok {
			background: rgba(22, 163, 74, 0.18);
			border: 1px solid rgba(22, 163, 74, 0.5);
			color: #86efac;
		}
		.flash-err {
			background: rgba(239, 68, 68, 0.18);
			border: 1px solid rgba(239, 68, 68, 0.5);
			color: #fca5a5;
		}
		/* KPIs */
		.kpi-grid {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
			gap: 14px;
			margin-bottom: 30px;
		}
		.kpi-card {
			background: rgba(30, 41, 59, 0.45);
			border: 1px solid var(--border-color);
			border-radius: 10px;
			padding: 14px 18px;
		}
		.kpi-card span {
			display: block;
			color: var(--text-muted);
			font-size: 0.82rem;
			margin-bottom: 4px;
		}
		.kpi-card strong {
			font-size: 1.35rem;
			color: #fff;
		}
		/* Sections & Formulaire */
		.section-block {
			margin-bottom: 36px;
		}
		.section-title {
			font-size: 1.15rem;
			font-weight: 600;
			margin-bottom: 18px;
			color: #fff;
		}
		.form-grid {
			display: grid;
			grid-template-columns: repeat(2, minmax(220px, 1fr));
			gap: 18px 24px;
		}
		@media (max-width: 820px) {
			body { flex-direction: column; }
			.sidebar { width: 100%; min-height: auto; }
			.form-grid { grid-template-columns: 1fr; }
		}
		.form-group label {
			display: block;
			font-size: 0.88rem;
			color: #cbd5e1;
			margin-bottom: 8px;
		}
		.form-group input,
		.form-group select {
			width: 100%;
			padding: 10px 14px;
			background: var(--input-bg);
			border: 1px solid var(--border-color);
			border-radius: 6px;
			color: #fff;
			font-size: 0.94rem;
			outline: none;
		}
		.form-group input:focus,
		.form-group select:focus {
			border-color: var(--accent-blue);
		}
		.btn-primary {
			margin-top: 18px;
			background: var(--accent-blue);
			color: #fff;
			border: none;
			padding: 10px 20px;
			border-radius: 6px;
			font-size: 0.92rem;
			font-weight: 600;
			cursor: pointer;
		}
		.btn-primary:hover {
			background: var(--accent-blue-hover);
		}
		/* Tableaux */
		.table-container {
			width: 100%;
			overflow-x: auto;
		}
		table {
			width: 100%;
			border-collapse: collapse;
		}
		th {
			text-align: left;
			padding: 12px 14px;
			font-size: 0.88rem;
			color: #cbd5e1;
			border-bottom: 1px solid var(--border-color);
			font-weight: 600;
		}
		td {
			padding: 13px 14px;
			border-bottom: 1px solid var(--border-color);
			font-size: 0.92rem;
			color: #e2e8f0;
			vertical-align: middle;
		}
		tr:hover td {
			background: rgba(30, 41, 59, 0.35);
		}
		.inline-edit {
			display: inline-flex;
			align-items: center;
			gap: 8px;
			flex-wrap: wrap;
		}
		.inline-edit input,
		.inline-edit select {
			background: var(--input-bg);
			border: 1px solid var(--border-color);
			color: #fff;
			padding: 6px 10px;
			border-radius: 5px;
			font-size: 0.86rem;
		}
		.inline-edit input {
			width: 78px;
		}
		.btn-edit {
			background: var(--btn-edit);
			color: #fff;
			border: none;
			padding: 6px 13px;
			border-radius: 5px;
			font-size: 0.84rem;
			font-weight: 600;
			cursor: pointer;
		}
		.btn-edit:hover {
			opacity: 0.9;
		}
		.btn-delete {
			background: var(--btn-delete);
			color: #fff;
			border: none;
			padding: 6px 13px;
			border-radius: 5px;
			font-size: 0.84rem;
			font-weight: 600;
			cursor: pointer;
		}
		.btn-delete:hover {
			opacity: 0.9;
		}
		.badge {
			display: inline-block;
			padding: 3px 9px;
			border-radius: 999px;
			font-size: 0.78rem;
			font-weight: 600;
			text-transform: uppercase;
		}
		.badge-disponible { background: rgba(22, 163, 74, 0.2); color: #86efac; }
		.badge-reserve { background: rgba(234, 179, 8, 0.2); color: #fde047; }
		.badge-encours { background: rgba(79, 124, 255, 0.25); color: #93c5fd; }
		.badge-maintenance { background: rgba(239, 68, 68, 0.22); color: #fca5a5; }
		.badge-termine, .badge-annule { background: rgba(148, 163, 184, 0.2); color: #cbd5e1; }
	</style>
</head>
<body>

	<aside class="sidebar">
		<div class="brand">
			<div class="brand-left">
				<span class="brand-dot"></span>
				<span>Urbix</span>
			</div>
			<i class="fas fa-moon" style="color: #94a3b8; font-size: 0.9rem;"></i>
		</div>

		<div class="menu-label">Menu</div>
		<ul class="nav-list">
			<li><a href="index.php?page=backoffice-mobilite#dashboard"><i class="fas fa-th-large"></i> Dashboard</a></li>
			<li><a href="index.php?page=backoffice-mobilite#vehicules" class="active"><i class="fas fa-motorcycle"></i> Véhicules</a></li>
			<li><a href="index.php?page=backoffice-mobilite#locations"><i class="fas fa-route"></i> Locations</a></li>
			<li><a href="index.php?page=mobilite"><i class="fas fa-globe"></i> Front-Office</a></li>
			<li><a href="index.php?page=home"><i class="fas fa-home"></i> Accueil Urbix</a></li>
		</ul>
	</aside>

	<main class="main-content" id="dashboard">
		<div class="page-header">
			<div>
				<h1>Manage Mobilité &amp; Flotte</h1>
				<p>Ajouter, modifier et supprimer les véhicules et suivre les locations liées (PDO + Jointure).</p>
			</div>
			<a href="index.php?page=mobilite" class="btn-front">← Retour Front-Office</a>
		</div>

		<?php if (!empty($flash)): ?>
			<div class="flash-box <?= !empty($flash['ok']) ? 'flash-ok' : 'flash-err' ?>">
				<?= htmlspecialchars($flash['message'] ?? '') ?>
			</div>
		<?php endif; ?>

		<div class="kpi-grid">
			<div class="kpi-card"><span>Total Véhicules</span><strong><?= $totalVehicules ?></strong></div>
			<div class="kpi-card"><span>Disponibles</span><strong><?= $dispos ?></strong></div>
			<div class="kpi-card"><span>En location</span><strong><?= $actives ?></strong></div>
			<div class="kpi-card"><span>Maintenance</span><strong><?= $maint ?></strong></div>
			<div class="kpi-card"><span>Revenus</span><strong><?= number_format($revenus, 2) ?> DT</strong></div>
		</div>

		<!-- CREATE VEHICULE -->
		<section class="section-block">
			<h2 class="section-title">Add a vehicle</h2>
			<p id="jsBoError" class="flash-box flash-err" style="display:none;"></p>
			<form id="formCreateVehicule" method="POST" action="index.php?page=backoffice-mobilite">
				<input type="hidden" name="bo_action" value="create_vehicule" />
				<div class="form-grid">
					<div class="form-group">
						<label for="v_nom">Vehicle name</label>
						<input type="text" id="v_nom" name="nom" minlength="3" placeholder="Ex: Moto Urbix R300" required />
					</div>
					<div class="form-group">
						<label for="v_type">Category</label>
						<select id="v_type" name="type" required>
							<option value="moto">Moto</option>
							<option value="trottinette">Trottinette</option>
							<option value="velo">Vélo</option>
						</select>
					</div>
					<div class="form-group">
						<label for="v_station">Station</label>
						<select id="v_station" name="station" required>
							<option value="Station Centre Ville">Station Centre Ville</option>
							<option value="Station Campus Nord">Station Campus Nord</option>
							<option value="Station Gare Centrale">Station Gare Centrale</option>
							<option value="Station Parc Urbain">Station Parc Urbain</option>
						</select>
					</div>
					<div class="form-group">
						<label for="v_tarif">Tarif / heure (DT)</label>
						<input type="number" id="v_tarif" name="tarif_heure" min="1" step="0.5" value="10" required />
					</div>
					<div class="form-group">
						<label for="v_autonomie">Autonomie</label>
						<input type="text" id="v_autonomie" name="autonomie" value="100%" required />
					</div>
					<div class="form-group">
						<label for="v_image">Image</label>
						<select id="v_image" name="image">
							<option value="urbix-moto.png">urbix-moto.png</option>
							<option value="voltrider.png">voltrider.png</option>
							<option value="scootcity.png">scootcity.png</option>
							<option value="glidemax.png">glidemax.png</option>
							<option value="velo-vassist.png">velo-vassist.png</option>
							<option value="ecoride.png">ecoride.png</option>
						</select>
					</div>
				</div>
				<button type="submit" class="btn-primary">Add vehicle</button>
			</form>
		</section>

		<!-- READ / UPDATE / DELETE VEHICULES -->
		<section class="section-block" id="vehicules">
			<h2 class="section-title">Vehicle list</h2>
			<div class="table-container">
				<table>
					<thead>
						<tr>
							<th>ID</th>
							<th>Vehicle</th>
							<th>Type</th>
							<th>Station</th>
							<th>Tarif &amp; Statut</th>
							<th>Actions</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($vehicules as $v): ?>
							<tr>
								<td>#<?= (int)$v['id'] ?></td>
								<td><strong><?= htmlspecialchars($v['nom']) ?></strong></td>
								<td><?= strtoupper(htmlspecialchars($v['type'])) ?></td>
								<td><?= htmlspecialchars($v['station']) ?></td>
								<td>
									<form id="upd-v-<?= (int)$v['id'] ?>" method="POST" action="index.php?page=backoffice-mobilite" class="inline-edit">
										<input type="hidden" name="bo_action" value="update_vehicule" />
										<input type="hidden" name="id" value="<?= (int)$v['id'] ?>" />
										<input type="number" name="tarif_heure" value="<?= htmlspecialchars((string)$v['tarif_heure']) ?>" min="1" step="0.5" required />
										<select name="statut">
											<option value="disponible" <?= $v['statut'] === 'disponible' ? 'selected' : '' ?>>disponible</option>
											<option value="reserve" <?= $v['statut'] === 'reserve' ? 'selected' : '' ?>>reserve</option>
											<option value="encours" <?= $v['statut'] === 'encours' ? 'selected' : '' ?>>encours</option>
											<option value="maintenance" <?= $v['statut'] === 'maintenance' ? 'selected' : '' ?>>maintenance</option>
										</select>
									</form>
								</td>
								<td>
									<div class="inline-edit">
										<button type="submit" form="upd-v-<?= (int)$v['id'] ?>" class="btn-edit">Edit</button>
										<form method="POST" action="index.php?page=backoffice-mobilite" onsubmit="return confirm('Supprimer ce véhicule ?');">
											<input type="hidden" name="bo_action" value="delete_vehicule" />
											<input type="hidden" name="id" value="<?= (int)$v['id'] ?>" />
											<button type="submit" class="btn-delete">Delete</button>
										</form>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</section>

		<!-- READ (JOINTURE) / UPDATE / DELETE LOCATIONS -->
		<section class="section-block" id="locations">
			<h2 class="section-title">Locations list (Jointure Véhicule + Location)</h2>
			<div class="table-container">
				<table>
					<thead>
						<tr>
							<th>ID</th>
							<th>Véhicule (Jointure)</th>
							<th>Trajet</th>
							<th>Durée / Total</th>
							<th>Statut</th>
							<th>Actions</th>
						</tr>
					</thead>
					<tbody>
						<?php if (empty($locations)): ?>
							<tr><td colspan="6" style="color:#94a3b8;">Aucune location enregistrée.</td></tr>
						<?php else: ?>
							<?php foreach ($locations as $l): ?>
								<tr>
									<td>#<?= (int)$l['id'] ?></td>
									<td><strong><?= htmlspecialchars($l['vehicule_nom']) ?></strong> (<?= strtoupper(htmlspecialchars($l['vehicule_type'])) ?>)</td>
									<td><?= htmlspecialchars($l['station_depart']) ?> → <?= htmlspecialchars($l['station_retour']) ?></td>
									<td><?= (int)$l['duree_heures'] ?>h — <strong><?= number_format((float)$l['montant'], 2) ?> DT</strong></td>
									<td><span class="badge badge-<?= htmlspecialchars($l['statut']) ?>"><?= htmlspecialchars($l['statut']) ?></span></td>
									<td>
										<div class="inline-edit">
											<?php if (in_array($l['statut'] ?? '', ['reserve', 'encours'], true)): ?>
												<form method="POST" action="index.php?page=backoffice-mobilite">
													<input type="hidden" name="bo_action" value="terminer_location" />
													<input type="hidden" name="loc_id" value="<?= (int)$l['id'] ?>" />
													<button type="submit" class="btn-edit">Edit / Clôturer</button>
												</form>
											<?php endif; ?>
											<form method="POST" action="index.php?page=backoffice-mobilite" onsubmit="return confirm('Supprimer cette location ?');">
												<input type="hidden" name="bo_action" value="delete_location" />
												<input type="hidden" name="loc_id" value="<?= (int)$l['id'] ?>" />
												<button type="submit" class="btn-delete">Delete</button>
											</form>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</section>
	</main>

	<script>
		(function () {
			const form = document.getElementById('formCreateVehicule');
			const err = document.getElementById('jsBoError');
			if (!form || !err) return;
			form.addEventListener('submit', function (e) {
				const nom = (document.getElementById('v_nom')?.value || '').trim();
				const tarif = parseFloat(document.getElementById('v_tarif')?.value || '0');
				if (nom.length < 3 || isNaN(tarif) || tarif <= 0) {
					e.preventDefault();
					err.textContent = 'Nom (minimum 3 caractères) et tarif horaire strictement positif requis.';
					err.style.display = 'block';
				}
			});
		})();
	</script>
</body>
</html>