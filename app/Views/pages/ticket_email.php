<?php
/**
 * Vue : vérification par e-mail avant le paiement — étape 2/3.
 * Variables : $ticket (TicketModel), $errors, $flash, $csrfToken
 */
?>
<section id="main">
    <div class="container">
        <div class="auth-card ticket-card">
            <ol class="ticket-steps">
                <li class="done"><span><i class="fas fa-check"></i></span> Ticket</li>
                <li class="active"><span>2</span> Vérification e-mail</li>
                <li><span>3</span> Paiement</li>
            </ol>

            <div class="ticket-otp-icon"><i class="fas fa-envelope-open-text"></i></div>
            <h2 class="auth-title">Vérifiez votre e-mail</h2>
            <p class="auth-subtitle">Saisissez le code à 6 chiffres envoyé à <strong><?= e($ticket->getVoyageurEmail()) ?></strong>
                pour le ticket <strong><?= e($ticket->getReference()) ?></strong> (<?= e(prixDT($ticket->getMontant())) ?>).</p>

            <?php if ($flash): ?>
                <div class="auth-alert <?= $flash['type'] === 'success' ? 'auth-alert-success' : ($flash['type'] === 'test' ? 'auth-alert-test' : 'auth-alert-error') ?>">
                    <?= $flash['type'] === 'test' ? '<i class="fas fa-flask"></i> ' : '' ?><?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <form id="ticket-otp-form" method="post" novalidate action="<?= BASE_URL ?>index.php?page=ticket-email&amp;id=<?= (int) $ticket->getId() ?>">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="auth-field">
                    <label for="tk-code">Code de vérification</label>
                    <input type="text" id="tk-code" name="code" inputmode="numeric" autocomplete="one-time-code"
                           class="otp-input" placeholder="••••••">
                    <?php if (!empty($errors['code'])): ?><small class="auth-field-error"><?= e($errors['code']) ?></small><?php endif; ?>
                </div>
                <div class="auth-actions">
                    <button type="submit" class="auth-btn auth-btn-primary"><i class="fas fa-shield-alt"></i> Vérifier</button>
                </div>
            </form>

            <div class="ticket-otp-footer">
                <form method="post" action="<?= BASE_URL ?>index.php?page=ticket-email-renvoyer">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= (int) $ticket->getId() ?>">
                    <button type="submit" class="ticket-link-btn"><i class="fas fa-redo"></i> Renvoyer le code</button>
                </form>
                <form method="post" action="<?= BASE_URL ?>index.php?page=ticket-annuler" data-confirm="Annuler cet achat ?">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= (int) $ticket->getId() ?>">
                    <button type="submit" class="ticket-link-btn danger"><i class="fas fa-times"></i> Annuler l'achat</button>
                </form>
            </div>
        </div>
    </div>
</section>
