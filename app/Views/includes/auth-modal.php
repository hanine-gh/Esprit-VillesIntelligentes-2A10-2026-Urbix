<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$authError = $_SESSION['auth_error'] ?? '';
unset($_SESSION['auth_error']);
$isLoggedIn = !empty($_SESSION['user_id']);
?>

<div id="urbixUserModal" style="display:<?= $authError !== '' ? 'flex' : 'none' ?>; position:fixed; inset:0; background:rgba(0,0,0,0.65); z-index:9999; align-items:center; justify-content:center;">
    <div style="width:100%; max-width:390px; padding:20px; border-radius:10px; background:#0f172a; color:#f1f5f9; border:1px solid #334155; position:relative;">
        <button type="button" id="closeUrbixUserModal" aria-label="Fermer" style="position:absolute; top:10px; right:12px; background:none; border:none; color:#94a3b8; font-size:1.2rem; cursor:pointer;">✕</button>

        <?php if ($isLoggedIn): ?>
            <p style="margin-bottom:12px;">
                Connecté : <strong><?= htmlspecialchars((string)($_SESSION['user_email'] ?? '')) ?></strong>
            </p>
            <form method="POST" action="index.php?page=logout">
                <button type="submit" style="padding:8px 14px; border:none; border-radius:6px; background:#ef4444; color:#fff; cursor:pointer; font-weight:600;">
                    Se déconnecter
                </button>
            </form>
        <?php else: ?>
            <h3 style="margin-bottom:14px;">Connexion Utilisateur</h3>

            <div id="authErrorAlert" style="display:<?= $authError !== '' ? 'block' : 'none' ?>; margin-bottom:12px; padding:10px 12px; border-radius:6px; background:rgba(239,68,68,0.18); border:1px solid rgba(239,68,68,0.55); color:#fca5a5; font-weight:600;">
                <?= htmlspecialchars($authError) ?>
            </div>

            <form id="userLoginForm" method="POST" action="index.php?page=login" novalidate>
                <div style="margin-bottom:10px;">
                    <label for="auth_email" style="display:block; margin-bottom:5px;">Email</label>
                    <input type="email" id="auth_email" name="email" required style="width:100%; padding:9px 11px; border-radius:6px; border:1px solid #334155; background:#1e293b; color:#fff;" />
                </div>
                <div style="margin-bottom:14px;">
                    <label for="auth_password" style="display:block; margin-bottom:5px;">Mot de passe</label>
                    <input type="password" id="auth_password" name="password" required style="width:100%; padding:9px 11px; border-radius:6px; border:1px solid #334155; background:#1e293b; color:#fff;" />
                </div>
                <button type="submit" style="padding:9px 16px; border:none; border-radius:6px; background:#4f7cff; color:#fff; cursor:pointer; font-weight:600;">
                    Se connecter
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('urbixUserModal');
    const closeBtn = document.getElementById('closeUrbixUserModal');
    const form = document.getElementById('userLoginForm');
    const alertBox = document.getElementById('authErrorAlert');

    if (modal) {
        document.querySelectorAll('[data-open-user-modal], .user-btn, .btn-user, #userBtn, a[href*="page=login"], a[href*="login"]').forEach(btn => {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                modal.style.display = 'flex';
            });
        });

        modal.addEventListener('click', function (e) {
            if (e.target === modal) {
                modal.style.display = 'none';
            }
        });
    }

    if (closeBtn && modal) {
        closeBtn.addEventListener('click', function () {
            modal.style.display = 'none';
        });
    }

    if (form && alertBox) {
        form.addEventListener('submit', function (e) {
            const email = (document.getElementById('auth_email')?.value || '').trim();
            const password = document.getElementById('auth_password')?.value || '';
            let msg = '';

            if (email === '' || password === '') {
                msg = 'Veuillez saisir votre email et votre mot de passe.';
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                msg = 'Veuillez entrer une adresse email valide.';
            }

            if (msg !== '') {
                e.preventDefault();
                alertBox.textContent = msg;
                alertBox.style.display = 'block';
            }
        });
    }
})();
</script>