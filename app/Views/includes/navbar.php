<?php
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

$authError = $_SESSION['auth_error'] ?? '';
unset($_SESSION['auth_error']);

$isLoggedIn = !empty($_SESSION['user_id']);
$sessionEmail = (string)($_SESSION['user_email'] ?? '');
$sessionNom = (string)($_SESSION['user_nom'] ?? '');
?>
<nav id="nav">
	<ul>
		<li><a href="index.php?page=home">HOME</a></li>
		<li class="current">
			<a href="index.php?page=mobilite">LOCATION</a>
			<ul>
				<li><a href="index.php?page=mobilite">Tous les véhicules</a></li>
				<li><a href="index.php?page=mobilite-reserver">Réserver</a></li>
				<li><a href="index.php?page=mobilite-demarrer">Déverrouiller / Démarrer</a></li>
				<li><a href="index.php?page=mobilite-prolonger">Prolonger</a></li>
				<li><a href="index.php?page=mobilite-incident">Signaler un incident</a></li>
				<li><a href="index.php?page=mobilite-terminer">Terminer &amp; noter</a></li>
				<li><a href="index.php?page=mobilite-annuler">Annuler / Supprimer</a></li>
			</ul>
		</li>
		<li><a href="index.php?page=backoffice-mobilite">ESPACE ADMIN</a></li>
	</ul>
	<button type="button" id="btnOpenUserModal" class="user-nav-btn" aria-label="Espace Utilisateur" title="<?= $isLoggedIn ? htmlspecialchars($sessionNom !== '' ? $sessionNom : $sessionEmail) : 'Connexion / User' ?>" style="position: fixed; top: 14px; right: 18px; z-index: 10001; width: 42px; height: 42px; border-radius: 50%; border: none; background: #4c6ef5; color: #ffffff; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 2px 8px rgba(0,0,0,0.18);">
		<i class="fas fa-user" aria-hidden="true"></i>
	</button>
</nav>

<div id="urbixUserModalBackdrop" style="position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); display: <?= $authError !== '' ? 'flex' : 'none' ?>; align-items: center; justify-content: center; z-index: 10002; padding: 1em;">
	<div style="background: #ffffff; color: #2e383f; border-radius: 8px; max-width: 420px; width: 100%; padding: 1.5em; box-shadow: 0 20px 45px rgba(0, 0, 0, 0.25);">
		<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1em; border-bottom: 1px solid #e5e7eb; padding-bottom: 0.6em;">
			<h3 style="margin: 0;" id="urbixUserModalTitle">Espace Utilisateur URBIX</h3>
			<button type="button" id="btnCloseUrbixUserModal" class="button alt small" style="padding: 0.2em 0.6em; height: auto;">✕</button>
		</div>

		<p id="urbixUserCurrentBadge" style="font-size: 0.85em; font-weight: 700; color: #1d5bbf; margin-bottom: 0.9em;">
			<?php if ($isLoggedIn): ?>
				Connecté : <?= htmlspecialchars($sessionNom !== '' ? $sessionNom . ' (' . $sessionEmail . ')' : $sessionEmail) ?>
			<?php else: ?>
				Statut : Invité
			<?php endif; ?>
		</p>

		<div id="urbixAuthErrorBox" style="display: <?= $authError !== '' ? 'block' : 'none' ?>; background: #fdecec; color: #b42318; border: 1px solid #f5b5b0; border-radius: 6px; padding: 0.65em 0.8em; margin-bottom: 0.9em; font-size: 0.85em; font-weight: 700;">
			<?= htmlspecialchars($authError) ?>
		</div>

		<?php if ($isLoggedIn): ?>
			<form method="POST" action="index.php?page=logout">
				<button type="submit" id="urbixLogoutBtn" class="button alt small">Déconnexion</button>
			</form>
		<?php else: ?>
			<form id="urbixUserAuthForm" method="POST" action="index.php?page=login" novalidate>
				<div style="margin-bottom: 0.75em;">
					<label for="urbixUserEmail">Email</label>
					<input type="email" id="urbixUserEmail" name="email" placeholder="utilisateur@urbix.tn" required />
				</div>
				<div style="margin-bottom: 1em;">
					<label for="urbixUserPassword">Mot de passe</label>
					<input type="password" id="urbixUserPassword" name="password" placeholder="••••••••" required />
				</div>
				<div style="display: flex; gap: 0.5em; flex-wrap: wrap;">
					<button type="submit" id="urbixSubmitAuthBtn" class="button small">Se connecter</button>
				</div>
			</form>
		<?php endif; ?>
	</div>
</div>

<script>
	(function () {
		// Nettoyage de l'ancienne simulation localStorage si présente
		try { localStorage.removeItem('urbix_current_user_v1'); } catch (e) {}

		const backdrop = document.getElementById('urbixUserModalBackdrop');
		const openBtn = document.getElementById('btnOpenUserModal');
		const closeBtn = document.getElementById('btnCloseUrbixUserModal');
		const form = document.getElementById('urbixUserAuthForm');
		const errorBox = document.getElementById('urbixAuthErrorBox');

		function showError(msg) {
			if (!errorBox) return;
			errorBox.textContent = msg;
			errorBox.style.display = 'block';
		}

		if (openBtn && backdrop) {
			openBtn.addEventListener('click', function (e) {
				e.preventDefault();
				backdrop.style.display = 'flex';
			});
		}

		if (closeBtn && backdrop) {
			closeBtn.addEventListener('click', function () {
				backdrop.style.display = 'none';
			});
			backdrop.addEventListener('click', function (e) {
				if (e.target === backdrop) {
					backdrop.style.display = 'none';
				}
			});
		}

		if (form) {
			form.addEventListener('submit', function (e) {
				const emailInput = document.getElementById('urbixUserEmail');
				const passInput = document.getElementById('urbixUserPassword');
				const email = (emailInput ? emailInput.value : '').trim();
				const password = passInput ? passInput.value : '';

				if (!email || !password) {
					e.preventDefault();
					showError('Veuillez saisir votre email et votre mot de passe.');
					return;
				}

				if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
					e.preventDefault();
					showError('Adresse email invalide.');
				}
			});
		}
	})();
</script>