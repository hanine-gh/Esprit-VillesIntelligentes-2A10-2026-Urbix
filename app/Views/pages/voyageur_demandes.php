<?php
/**
 * Vue : demandes de STOP du voyageur connecté (frontoffice).
 * Variables : $demandes (DemandeStopModel[]), $statuts, $flash, $csrfToken,
 *             $tickets (["demandeId" => ["id" => …, "statut" => …]] : ticket acheté pour chaque demande)
 */
$badge = ['en_attente' => 'auth-badge-user', 'acceptee' => 'auth-badge-service', 'refusee' => 'auth-badge-admin'];
?>
<section id="main">
    <div class="container">
        <h2 class="major"><span>Mes demandes de STOP</span></h2>

        <?php if ($flash): ?>
            <div class="auth-alert <?= $flash['type'] === 'success' ? 'auth-alert-success' : 'auth-alert-error' ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <?php if (empty($demandes)): ?>
            <div class="trajet-empty">
                <i class="fas fa-hand-paper"></i>
                <p>Vous n'avez fait aucune demande de STOP.</p>
                <a href="<?= BASE_URL ?>index.php?page=trajets-disponibles" class="auth-btn auth-btn-primary">Voir les trajets disponibles</a>
            </div>
        <?php else: ?>
            <div class="demande-list">
                <?php foreach ($demandes as $d): ?>
                    <article class="demande-card">
                        <div class="demande-main">
                            <span class="trajet-code"><?= e($d->getTrajetCode()) ?></span>
                            <div>
                                <?php if ($d->getStationId()): ?>
                                    <strong><i class="fas fa-map-marker-alt"></i> <?= e($d->getStationNom()) ?></strong>
                                    <small><?= e($d->getStationAdresse()) ?></small>
                                <?php else: ?>
                                    <strong><i class="fas fa-map-marker-alt"></i> <?= e($d->getLieu()) ?></strong>
                                    <small>Lieu indiqué par vous (trajet sans station)</small>
                                <?php endif; ?>
                                <span class="demande-info">
                                    <i class="far fa-calendar-alt"></i> <?= e(date('d/m/Y', strtotime($d->getDateTrajet()))) ?>
                                    · <i class="far fa-clock"></i>
                                    <?= $d->getStationId() ? 'passage à ' . e($d->getHeurePassage()) : 'départ du trajet à ' . e($d->getTrajetHeureDepart()) ?>
                                    · <i class="fas fa-user-friends"></i> <?= $d->getNbPersonnes() ?> pers.
                                </span>
                                <?php if ($d->getMessage()): ?>
                                    <em class="demande-message">« <?= e($d->getMessage()) ?> »</em>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="demande-side">
                            <span class="auth-badge <?= $badge[$d->getStatut()] ?? '' ?>"><?= e($statuts[$d->getStatut()] ?? $d->getStatut()) ?></span>
                            <?php $tk = $tickets[$d->getId()] ?? null; ?>
                            <?php if ($tk && in_array($tk['statut'], ['payee', 'utilisee'], true)): ?>
                                <a href="<?= BASE_URL ?>index.php?page=ticket-voir&amp;id=<?= (int) $tk['id'] ?>" class="auth-btn ticket-buy-btn demande-cancel"><i class="fas fa-qrcode"></i> Mon ticket</a>
                            <?php elseif ($d->getStatut() !== 'refusee' && $d->getDateTrajet() >= date('Y-m-d')): ?>
                                <a href="<?= BASE_URL ?>index.php?page=ticket-acheter&amp;demande=<?= (int) $d->getId() ?>" class="auth-btn ticket-buy-btn demande-cancel"><i class="fas fa-credit-card"></i> <?= $tk ? 'Finir le paiement' : 'Payer le ticket' ?></a>
                            <?php endif; ?>
                            <?php if ($d->getStatut() === 'en_attente'): ?>
                                <form method="post" action="<?= BASE_URL ?>index.php?page=demande-stop-annuler" data-confirm="Annuler cette demande de STOP ?">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $d->getId() ?>">
                                    <button type="submit" class="auth-btn auth-btn-secondary demande-cancel">Annuler</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
