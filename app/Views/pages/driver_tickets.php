<?php
/**
 * Vue : tickets payés sur les trajets du chauffeur (à partir d'aujourd'hui).
 * Variables : $tickets (TicketModel[]), $statuts
 */
?>
<section id="main">
    <div class="container">
        <h2 class="major"><span>Tickets de mes trajets</span></h2>
        <p class="driver-intro">Scannez le QR code du voyageur, ou ouvrez son ticket ici pour valider l'embarquement.</p>

        <!-- Scanner le QR code du ticket (caméra ou photo) : ticket-scanner.js -->
        <div id="scan-ticket" class="scan-ticket" data-url="<?= BASE_URL ?>index.php?page=ticket-controle&amp;code=">
            <div class="scan-ticket-actions">
                <button type="button" id="scan-ouvrir" class="auth-btn auth-btn-primary"><i class="fas fa-qrcode"></i> Scanner le QR code</button>
                <button type="button" id="scan-arreter" class="auth-btn auth-btn-secondary" hidden><i class="fas fa-stop"></i> Arrêter la caméra</button>
                <label for="scan-photo" class="auth-btn auth-btn-secondary"><i class="fas fa-image"></i> Choisir une photo</label>
                <input type="file" id="scan-photo" accept="image/*" hidden>
            </div>
            <video id="scan-camera" class="scan-ticket-video" playsinline muted hidden></video>
            <p id="scan-info" class="scan-ticket-info" role="status"></p>
        </div>

        <?php if (empty($tickets)): ?>
            <div class="trajet-empty"><i class="fas fa-ticket-alt"></i><p>Aucun ticket vendu sur vos trajets à venir.</p></div>
        <?php else: ?>
            <div class="demande-list">
                <?php foreach ($tickets as $t): ?>
                    <article class="demande-card">
                        <div class="demande-main">
                            <span class="trajet-code"><?= e($t->getTrajetCode()) ?></span>
                            <div>
                                <strong><i class="fas fa-user"></i> <?= e($t->getVoyageurPrenom() . ' ' . $t->getVoyageurNom()) ?> — <?= e($t->getReference()) ?></strong>
                                <span class="demande-info">
                                    <i class="far fa-calendar-alt"></i> <?= e(date('d/m/Y', strtotime($t->getDateVoyage()))) ?>
                                    · <i class="fas fa-map-marker-alt"></i> <?= e($t->getStationNom() ?? 'Au départ') ?>
                                    · <i class="fas fa-user-friends"></i> <?= $t->getNbPersonnes() ?> pers.
                                </span>
                            </div>
                        </div>
                        <div class="demande-side">
                            <span class="auth-badge <?= $t->getStatut() === 'payee' ? 'auth-badge-service' : 'auth-badge-muted' ?>"><?= e($statuts[$t->getStatut()] ?? '') ?></span>
                            <a href="<?= BASE_URL ?>index.php?page=ticket-controle&amp;code=<?= e($t->getCodeControle()) ?>" class="auth-btn auth-btn-primary demande-cancel"><i class="fas fa-qrcode"></i> Contrôler</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
