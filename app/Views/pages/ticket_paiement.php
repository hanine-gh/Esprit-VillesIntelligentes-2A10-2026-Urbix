<?php
/**
 * Vue : paiement en ligne — étape 3/3.
 * Variables : $ticket (TicketModel), $errors, $old, $mode ('simulation' | 'stripe'), $stripeOk, $euros, $flash, $csrfToken
 */
?>
<section id="main">
    <div class="container">
        <div class="auth-card wide ticket-card">
            <ol class="ticket-steps">
                <li class="done"><span><i class="fas fa-check"></i></span> Ticket</li>
                <li class="done"><span><i class="fas fa-check"></i></span> Vérification e-mail</li>
                <li class="active"><span>3</span> Paiement</li>
            </ol>

            <?php if ($flash): ?>
                <div class="auth-alert <?= $flash['type'] === 'success' ? 'auth-alert-success' : 'auth-alert-error' ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>
            <?php if ($errors): ?>
                <div class="auth-alert auth-alert-error">
                    <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>

            <div class="pay-layout">
                <!-- Récapitulatif -->
                <aside class="pay-recap">
                    <h3><i class="fas fa-receipt"></i> Récapitulatif</h3>
                    <dl>
                        <dt>Ticket</dt><dd><?= e($ticket->getReference()) ?></dd>
                        <dt>Ligne</dt><dd><?= e($ticket->getTrajetCode()) ?> — <?= e($ticket->getTrajetNom()) ?></dd>
                        <dt>Trajet</dt><dd><?= e($ticket->getPointDepart()) ?> → <?= e($ticket->getPointArrivee()) ?></dd>
                        <dt>Date</dt><dd><?= e(date('d/m/Y', strtotime($ticket->getDateVoyage()))) ?></dd>
                        <dt>Montée</dt><dd><?= e($ticket->getStationNom() ?? $ticket->getPointDepart()) ?></dd>
                        <dt>Personnes</dt><dd><?= $ticket->getNbPersonnes() ?> × <?= e(prixDT($ticket->getPrixUnitaire())) ?></dd>
                        <?php if ($ticket->getReductionPct()): ?>
                            <dt>Fidélité</dt><dd class="price-discount">−<?= $ticket->getReductionPct() ?> %
                                (−<?= e(prixDT($ticket->getPrixUnitaire() * $ticket->getNbPersonnes() - $ticket->getMontant())) ?>)</dd>
                        <?php endif; ?>
                    </dl>
                    <p class="pay-total">Total <strong><?= e(prixDT($ticket->getMontant())) ?></strong></p>
                </aside>

                <div class="pay-main">
                    <?php if ($mode === 'stripe'): ?>
                        <!-- Paiement par l'API Stripe (clé de test : aucun argent débité) -->
                        <h3><i class="fab fa-stripe"></i> Paiement sécurisé Stripe</h3>
                        <?php if (!$stripeOk): ?>
                            <div class="auth-alert auth-alert-error">Le paiement n'est pas encore configuré
                                (clé Stripe de test manquante dans config.php).</div>
                        <?php else: ?>
                            <p class="pay-note">Vous allez être redirigé vers la page de paiement sécurisée Stripe.
                                Montant : <strong><?= number_format($euros, 2, ',', ' ') ?> €</strong>
                                (<?= e(prixDT($ticket->getMontant())) ?> converti, Stripe ne gère pas le dinar).</p>
                            <form method="post" action="<?= BASE_URL ?>index.php?page=ticket-stripe">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= (int) $ticket->getId() ?>">
                                <button type="submit" class="auth-btn auth-btn-primary pay-btn"><i class="fas fa-lock"></i> Payer avec Stripe</button>
                            </form>
                            <div class="pay-test">
                                <strong><i class="fas fa-shield-alt"></i> Environnement de test Stripe</strong> — aucun argent n'est débité.
                                Carte : <strong>4242 4242 4242 4242</strong>, date future, CVV au choix.
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <!-- Paiement simulé (aucune clé Stripe configurée) -->
                        <div class="card-preview">
                            <div class="card-chip"></div>
                            <div id="card-preview-number" class="card-number">•••• •••• •••• ••••</div>
                            <div class="card-bottom">
                                <span id="card-preview-name"><?= e(mb_strtoupper($old['titulaire'] ?: 'Nom du titulaire')) ?></span>
                                <span id="card-preview-exp">MM/AA</span>
                            </div>
                        </div>

                        <form id="ticket-pay-form" method="post" novalidate autocomplete="off"
                              action="<?= BASE_URL ?>index.php?page=ticket-paiement&amp;id=<?= (int) $ticket->getId() ?>">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <div class="auth-field">
                                <label for="pay-nom">Titulaire de la carte</label>
                                <input type="text" id="pay-nom" name="titulaire" value="<?= e($old['titulaire']) ?>">
                            </div>
                            <div class="auth-field">
                                <label for="pay-numero">Numéro de carte</label>
                                <input type="text" id="pay-numero" name="numero" inputmode="numeric" placeholder="1234 5678 9012 3456">
                            </div>
                            <div class="auth-row">
                                <div class="auth-field">
                                    <label for="pay-exp">Expiration</label>
                                    <input type="text" id="pay-exp" name="expiration" inputmode="numeric" placeholder="MM/AA">
                                </div>
                                <div class="auth-field">
                                    <label for="pay-cvc">CVV</label>
                                    <input type="text" id="pay-cvc" name="cvc" inputmode="numeric" placeholder="123">
                                </div>
                            </div>
                            <button type="submit" class="auth-btn auth-btn-primary pay-btn">
                                <i class="fas fa-lock"></i> Payer <?= e(prixDT($ticket->getMontant())) ?>
                            </button>
                        </form>

                        <div class="pay-test">
                            <strong><i class="fas fa-flask"></i> Mode test</strong> — aucune vraie carte n'est débitée.
                            <div>
                                <button type="button" class="ticket-link-btn" data-test-card="4242 4242 4242 4242">Carte acceptée 4242…</button>
                                <button type="button" class="ticket-link-btn danger" data-test-card="4000 0000 0000 0002">Carte refusée 4000…0002</button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
