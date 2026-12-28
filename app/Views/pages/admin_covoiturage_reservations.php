<?php
/**
 * Vue : backoffice Covoiturage — supervision des réservations (template Mazer).
 * Variables : $reservations, $filtre, $statuts, $flash, $csrfToken
 */
$badge = [
    'acceptee' => 'bg-light-success text-success',
    'annulee'  => 'bg-light-danger text-danger',
    'terminee' => 'bg-light-secondary text-secondary',
];
$erreurs = [];
?>
<div class="page-heading">
    <h3>Covoiturage : réservations</h3>
    <p class="text-subtitle text-muted">Suivre les réservations des passagers, les annuler (les places sont libérées) ou les supprimer.</p>
</div>

<div class="page-content">
    <section class="section">
        <div class="card">
            <div class="card-header">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h4 class="card-title mb-0">Liste des réservations</h4>
                    <form method="get" action="<?= BASE_URL ?>index.php" class="d-flex gap-2">
                        <input type="hidden" name="page" value="admin-covoiturage-reservations">
                        <select name="statut" class="form-select">
                            <option value="tous">Toutes les réservations</option>
                            <?php foreach ($statuts as $val => $lbl): ?>
                                <option value="<?= e($val) ?>"<?= selected($filtre, $val) ?>><?= e($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-light-primary" title="Filtrer"><i class="bi bi-funnel-fill"></i></button>
                    </form>
                </div>
            </div>
            <div class="card-body">
                <?php require __DIR__ . '/../admin/partials/messages.php'; ?>
                <?php if (empty($reservations)): ?>
                    <p class="text-muted text-center my-4">Aucune réservation.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-lg mb-0 align-middle">
                            <thead>
                                <tr><th>N°</th><th>Passager</th><th>Trajet</th><th>Départ</th><th>Conducteur</th><th>Places</th><th>Total</th><th>Statut</th><th class="text-end">Actions</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reservations as $r): ?>
                                    <tr>
                                        <td><span class="badge bg-dark"><?= (int) $r->getId() ?></span></td>
                                        <td><?= e($r->getPassagerNom()) ?><br><small class="text-muted">le <?= e(dateHeure($r->getDateReservation())) ?></small></td>
                                        <td class="font-bold"><?= e($r->getVilleDepart()) ?> → <?= e($r->getVilleArrivee()) ?></td>
                                        <td class="text-nowrap"><?= e(date('d/m/Y', strtotime($r->getDateDepart()))) ?><br><small class="text-muted"><?= e(heureFr($r->getHeureDepart())) ?></small></td>
                                        <td><?= e($r->getConducteurPrenom() . ' ' . $r->getConducteurNom()) ?></td>
                                        <td><?= $r->getNbPlaces() ?></td>
                                        <td class="text-nowrap"><strong><?= prixDT($r->getPrixTotal()) ?></strong></td>
                                        <td><span class="badge <?= $badge[$r->getStatut()] ?? '' ?>"><?= e($statuts[$r->getStatut()] ?? $r->getStatut()) ?></span></td>
                                        <td class="text-end text-nowrap">
                                            <?php if ($r->getStatut() === 'acceptee'): ?>
                                                <form method="post" action="<?= BASE_URL ?>index.php?page=admin-covoiturage-reservation-annuler" class="d-inline"
                                                      data-confirm="Annuler la réservation n°<?= (int) $r->getId() ?> ? Les places seront libérées.">
                                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                    <input type="hidden" name="filtre" value="<?= e($filtre) ?>">
                                                    <input type="hidden" name="id" value="<?= (int) $r->getId() ?>">
                                                    <button type="submit" class="btn btn-sm btn-light-warning" title="Annuler"><i class="bi bi-x-circle-fill"></i></button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="post" action="<?= BASE_URL ?>index.php?page=admin-covoiturage-reservation-delete" class="d-inline"
                                                  data-confirm="Supprimer définitivement la réservation n°<?= (int) $r->getId() ?> ?">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="filtre" value="<?= e($filtre) ?>">
                                                <input type="hidden" name="id" value="<?= (int) $r->getId() ?>">
                                                <button type="submit" class="btn btn-sm btn-light-danger" title="Supprimer"><i class="bi bi-trash-fill"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
