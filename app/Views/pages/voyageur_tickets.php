<?php
/**
 * Vue : mes tickets (voyageur).
 * Variables : $tickets (TicketModel[]), $fidelite (niveau de fidélité), $statuts, $flash, $csrfToken
 */
$badge = ['en_attente_email' => 'auth-badge-user', 'en_attente_paiement' => 'auth-badge-user',
          'payee' => 'auth-badge-service', 'utilisee' => 'auth-badge-muted', 'annulee' => 'auth-badge-admin'];
?>
<section id="main">
    <div class="container">
        <h2 class="major"><span>Mes tickets</span></h2>

        <div class="fidelite-wrap"><?php require __DIR__ . '/partials/fidelite.php'; ?></div>

        <?php if ($flash): ?>
            <div class="auth-alert <?= $flash['type'] === 'success' ? 'auth-alert-success' : 'auth-alert-error' ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <?php if (empty($tickets)): ?>
            <div class="trajet-empty">
                <i class="fas fa-ticket-alt"></i>
                <p>Vous n'avez pas encore de ticket.</p>
                <a href="<?= BASE_URL ?>index.php?page=trajets-disponibles" class="auth-btn auth-btn-primary">Voir les trajets</a>
            </div>
        <?php else: ?>
            <div class="demande-list">
                <?php foreach ($tickets as $t): ?>
                    <article class="demande-card">
                        <div class="demande-main">
                            <span class="trajet-code"><?= e($t->getTrajetCode()) ?></span>
                            <div>
                                <strong><?= e($t->getReference()) ?> — <?= e($t->getPointDepart()) ?> → <?= e($t->getPointArrivee()) ?></strong>
                                <span class="demande-info">
                                    <i class="far fa-calendar-alt"></i> <?= e(date('d/m/Y', strtotime($t->getDateVoyage()))) ?>
                                    · <i class="far fa-clock"></i> <?= e($t->getHeurePassage() ?? $t->getHeureDepart()) ?>
                                    · <i class="fas fa-user-friends"></i> <?= $t->getNbPersonnes() ?> pers.
                                    · <strong><?= e(prixDT($t->getMontant())) ?></strong>
                                    <?= $t->getReductionPct() ? '<span class="price-discount">−' . $t->getReductionPct() . ' %</span>' : '' ?>
                                    <?= $t->getDemandeId() ? ' · <i class="fas fa-hand-paper"></i> demande de STOP' : '' ?>
                                </span>
                            </div>
                        </div>
                        <div class="demande-side">
                            <span class="auth-badge <?= $badge[$t->getStatut()] ?? '' ?>"><?= e($statuts[$t->getStatut()] ?? '') ?></span>
                            <?php if (in_array($t->getStatut(), ['payee', 'utilisee'], true)): ?>
                                <a href="<?= BASE_URL ?>index.php?page=ticket-voir&amp;id=<?= (int) $t->getId() ?>" class="auth-btn auth-btn-primary demande-cancel"><i class="fas fa-qrcode"></i> Voir le ticket</a>
                            <?php else: ?>
                                <a href="<?= BASE_URL ?>index.php?page=<?= $t->getStatut() === 'en_attente_email' ? 'ticket-email' : 'ticket-paiement' ?>&amp;id=<?= (int) $t->getId() ?>" class="auth-btn auth-btn-primary demande-cancel"><i class="fas fa-credit-card"></i> Continuer</a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
