<?php
/**
 * Vue : Louage — contrôle des billets (backoffice). Repris du module Louage de l'équipe.
 * Lecture du QR code par la caméra ou une photo (jsQR, script externe : CSP), ou saisie du code.
 * Variables : $resultat (null | ok, message, billet), $flash, $csrfToken
 */
?>
<div class="page-heading">
    <h3>Contrôle des billets</h3>
    <p class="text-subtitle text-muted">Scannez le QR code du passager. Un billet est accepté une seule fois, de 12 h avant à 6 h après le départ.</p>
</div>
<div class="page-content">
    <?php require __DIR__ . '/../admin/partials/messages.php'; ?>
    <?php if ($resultat): ?>
        <div class="alert <?= $resultat['ok'] ? 'alert-success' : 'alert-danger' ?>">
            <h4 class="alert-heading"><?= $resultat['ok'] ? 'Billet accepté' : 'Billet refusé' ?></h4>
            <p class="mb-0"><?= e($resultat['message']) ?></p>
            <?php if ($b = $resultat['billet']): ?>
                <p class="mb-0 mt-2">
                    <strong><?= e($b['passager']) ?></strong>, <?= (int) $b['places'] ?> place(s) :
                    <?= e($b['depart'] . ' → ' . $b['arrivee']) ?>, <?= e(date('d/m/Y à H:i', strtotime((string) $b['depart_at']))) ?>
                </p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <section class="section">
        <div class="row">
            <div class="col-lg-6 col-12">
                <div class="card">
                    <div class="card-header"><h4 class="card-title">Scanner le QR code</h4></div>
                    <div class="card-body">
                        <video id="lc-camera" style="width:100%;border-radius:8px;margin-bottom:1rem" playsinline muted hidden></video>
                        <button type="button" id="lc-ouvrir" class="btn btn-primary"><i class="bi bi-camera"></i> Ouvrir la caméra</button>
                        <div class="mt-3">
                            <label for="lc-photo" class="form-label">Ou choisir une photo du QR code</label>
                            <input type="file" id="lc-photo" class="form-control" accept="image/*">
                        </div>
                        <p id="lc-info" class="text-muted mt-3 mb-0" role="status"></p>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 col-12">
                <div class="card">
                    <div class="card-header"><h4 class="card-title">Saisir le code</h4></div>
                    <div class="card-body">
                        <form id="lc-form" action="<?= BASE_URL ?>index.php?page=admin-louage-controle" method="post" data-validate="modules" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <label for="lc-code" class="form-label">Code écrit sous le QR code</label>
                            <input type="text" class="form-control" id="lc-code" name="code" placeholder="URB-XXXX-XXXX-XXXX" autocomplete="off"
                                   data-v-required="Saisissez le code du billet." data-v-pattern="^\s*[Uu][Rr][Bb](-[A-Za-z0-9]{4}){3}\s*$" data-v-msg="Format : URB-XXXX-XXXX-XXXX.">
                            <button type="submit" class="btn btn-primary mt-3"><i class="bi bi-check2-circle"></i> Valider le billet</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
