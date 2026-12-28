<?php
/**
 * Vue : demandes de STOP des passagers sur les trajets du chauffeur (frontoffice).
 * Variables : $demandes (DemandeStopModel[]), $places (["trajetId|date" => places acceptées]),
 *             $statut (filtre), $statuts, $flash, $csrfToken
 */
$badge = ['en_attente' => 'auth-badge-user', 'acceptee' => 'auth-badge-service', 'refusee' => 'auth-badge-admin'];
$filtres = ['' => 'Toutes'] + $statuts;
?>
<section id="main">
    <div class="container">
        <h2 class="major"><span>Demandes de passagers</span></h2>
        <p class="driver-intro">
            Demandes de STOP à venir sur vos trajets. Pour accepter, le trajet doit avoir un bus disponible
            avec assez de places libres.
        </p>

        <p class="driver-filters">
            <?php foreach ($filtres as $key => $label): ?>
                <a href="<?= BASE_URL ?>index.php?page=demandes-passagers<?= $key !== '' ? '&amp;statut=' . e($key) : '' ?>"
                   class="auth-btn <?= $statut === $key ? 'auth-btn-primary' : 'auth-btn-secondary' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </p>

        <?php if ($flash): ?>
            <div class="auth-alert <?= $flash['type'] === 'success' ? 'auth-alert-success' : 'auth-alert-error' ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <?php if (empty($demandes)): ?>
            <div class="trajet-empty">
                <i class="fas fa-users"></i>
                <p>Aucune demande de STOP à venir sur vos trajets.</p>
            </div>
        <?php else: ?>
            <div class="demande-list">
                <?php foreach ($demandes as $d): ?>
                    <?php
                    $acceptees = $places[$d->getTrajetId() . '|' . $d->getDateTrajet()] ?? 0;
                    $capacite  = $d->getBusCapacite();
                    ?>
                    <article class="demande-card">
                        <div class="demande-main">
                            <span class="trajet-code"><?= e($d->getTrajetCode()) ?></span>
                            <div>
                                <strong><i class="fas fa-user"></i> <?= e($d->getVoyageurPrenom() . ' ' . $d->getVoyageurNom()) ?></strong>
                                <small><i class="fas fa-phone"></i> <?= e($d->getVoyageurTelephone()) ?></small>
                                <span class="demande-info">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?= $d->getStationId() ? e($d->getStationNom()) . ' (station)' : e($d->getLieu()) . ' (lieu indiqué)' ?>
                                    · <i class="far fa-calendar-alt"></i> <?= e(date('d/m/Y', strtotime($d->getDateTrajet()))) ?>
                                    · <i class="far fa-clock"></i> <?= e($d->getStationId() ? $d->getHeurePassage() : $d->getTrajetHeureDepart()) ?>
                                    · <i class="fas fa-user-friends"></i> <?= $d->getNbPersonnes() ?> pers.
                                </span>
                                <span class="demande-info">
                                    <i class="fas fa-bus"></i>
                                    <?php if ($capacite): ?>
                                        Bus <?= e($d->getBusMatricule()) ?> : <?= $acceptees ?>/<?= $capacite ?> places acceptées ce jour-là
                                    <?php else: ?>
                                        Aucun bus affecté à ce trajet
                                    <?php endif; ?>
                                </span>
                                <?php if ($d->getMessage()): ?>
                                    <em class="demande-message">« <?= e($d->getMessage()) ?> »</em>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="demande-side">
                            <span class="auth-badge <?= $badge[$d->getStatut()] ?? '' ?>"><?= e($statuts[$d->getStatut()] ?? $d->getStatut()) ?></span>
                            <?php if ($d->getStatut() === 'en_attente'): ?>
                                <form method="post" action="<?= BASE_URL ?>index.php?page=demande-repondre">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $d->getId() ?>">
                                    <input type="hidden" name="decision" value="acceptee">
                                    <button type="submit" class="auth-btn auth-btn-primary demande-cancel"><i class="fas fa-check"></i> Accepter</button>
                                </form>
                                <form method="post" action="<?= BASE_URL ?>index.php?page=demande-repondre"
                                      data-confirm="Refuser la demande de <?= e($d->getVoyageurPrenom()) ?> ?">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $d->getId() ?>">
                                    <input type="hidden" name="decision" value="refusee">
                                    <button type="submit" class="auth-btn auth-btn-secondary demande-cancel"><i class="fas fa-times"></i> Refuser</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
