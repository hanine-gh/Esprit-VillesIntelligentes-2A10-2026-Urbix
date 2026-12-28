<?php
/**
 * Vue : acheter un ticket (trajet, ou demande de STOP) — étape 1/3.
 * Variables : $trajet (TrajetModel), $stations (StationModel[]), $demande (array|null), $old, $errors, $prix,
 *             $fidelite (niveau de fidélité du voyageur), $csrfToken
 */
$query = $demande ? 'demande=' . (int) $demande['id'] : 'trajet=' . (int) $trajet->getId();
?>
<section id="main">
    <div class="container">
        <div class="auth-card wide ticket-card">
            <ol class="ticket-steps">
                <li class="active"><span>1</span> Ticket</li>
                <li><span>2</span> Vérification e-mail</li>
                <li><span>3</span> Paiement</li>
            </ol>

            <h2 class="auth-title"><i class="fas fa-ticket-alt"></i> Acheter un ticket</h2>
            <p class="auth-subtitle">
                Ligne <strong><?= e($trajet->getCode()) ?></strong> : <?= e($trajet->getPointDepart()) ?>
                <i class="fas fa-long-arrow-alt-right"></i> <?= e($trajet->getPointArrivee()) ?>
                · <?= e($trajet->getHeureDepart()) ?> – <?= e($trajet->getHeureArrivee()) ?>
            </p>

            <?php if ($demande): ?>
                <div class="auth-alert auth-alert-info">
                    <i class="fas fa-hand-paper"></i> Ticket pour votre <strong>demande de STOP</strong> :
                    les informations viennent de la demande.
                </div>
            <?php endif; ?>

            <?php require __DIR__ . '/partials/fidelite.php'; ?>

            <?php if ($errors): ?>
                <div class="auth-alert auth-alert-error">
                    <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>

            <form id="ticket-buy-form" method="post" novalidate data-prix="<?= e((string) $prix) ?>" data-reduction="<?= (int) $fidelite['pct'] ?>"
                  action="<?= BASE_URL ?>index.php?page=ticket-acheter&amp;<?= $query ?>">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="trajet_id" value="<?= (int) $trajet->getId() ?>">
                <?php if ($demande): ?>
                    <input type="hidden" name="demande_id" value="<?= (int) $demande['id'] ?>">
                    <input type="hidden" name="nb_personnes" value="<?= e($old['nb_personnes']) ?>">
                    <div class="ticket-summary">
                        <div><small>Date</small><strong><?= e(date('d/m/Y', strtotime($old['date_voyage']))) ?></strong></div>
                        <div><small>Arrêt</small><strong><?= e($demande['station_nom'] ?? $demande['lieu'] ?? '') ?></strong></div>
                        <div><small>Personnes</small><strong><?= (int) $old['nb_personnes'] ?></strong></div>
                    </div>
                <?php else: ?>
                    <div class="auth-row">
                        <div class="auth-field">
                            <label for="tk-date">Date du voyage</label>
                            <input type="date" id="tk-date" name="date_voyage" value="<?= e($old['date_voyage']) ?>">
                        </div>
                        <div class="auth-field">
                            <label for="tk-nb">Nombre de personnes</label>
                            <input type="number" id="tk-nb" name="nb_personnes" min="1" max="10" value="<?= e($old['nb_personnes']) ?>">
                        </div>
                    </div>
                    <div class="auth-field">
                        <label for="tk-station">Station de montée <small>(facultatif)</small></label>
                        <select id="tk-station" name="station_id">
                            <option value="">Au départ (<?= e($trajet->getPointDepart()) ?>)</option>
                            <?php foreach ($stations as $s): ?>
                                <option value="<?= (int) $s->getId() ?>" <?= $old['station_id'] === (string) $s->getId() ? 'selected' : '' ?>>
                                    <?= e($s->getHeurePassage() . ' — ' . $s->getNom()) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <?php $brut = $prix * (int) $old['nb_personnes']; $pct = (int) $fidelite['pct']; ?>
                <div class="ticket-price">
                    <span>
                        <?= e(prixDT($prix)) ?> par personne
                        <?php if ($pct): ?>
                            <br><span class="price-discount"><i class="fas fa-tag"></i> Réduction fidélité −<?= $pct ?> %</span>
                        <?php endif; ?>
                    </span>
                    <strong>
                        <?php if ($pct): ?><del id="ticket-brut"><?= e(prixDT($brut)) ?></del><?php endif; ?>
                        Total : <span id="ticket-total"><?= e(prixDT(round($brut * (100 - $pct) / 100, 3))) ?></span>
                    </strong>
                </div>

                <div class="auth-actions">
                    <button type="submit" class="auth-btn auth-btn-primary"><i class="fas fa-envelope"></i> Continuer : recevoir le code</button>
                    <a href="<?= BASE_URL ?>index.php?page=<?= $demande ? 'mes-demandes' : 'trajets-disponibles' ?>" class="auth-btn auth-btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</section>
