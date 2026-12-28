<?php
/**
 * Vue : backoffice du module Covoiturage — tableau de bord + gestion des trajets (template Mazer).
 * Variables : $trajets, $kpis, $filtre, $statuts, $bagages, $villes, $conducteurs, $vehicules, $form, $erreurs, $flash, $csrfToken
 */
$badge = [
    'ouvert'  => 'bg-light-success text-success',
    'complet' => 'bg-light-warning text-warning',
    'annule'  => 'bg-light-danger text-danger',
    'termine' => 'bg-light-secondary text-secondary',
];
$edition = (int) $form['id'] > 0;

// Véhicules regroupés par propriétaire (liste déroulante)
$vehiculesParProprio = [];
foreach ($vehicules as $v) {
    $vehiculesParProprio[$v->getProprietaireNom() !== '' ? $v->getProprietaireNom() : 'Sans propriétaire'][] = $v;
}
?>
<div class="page-heading">
    <h3>Covoiturage : trajets</h3>
    <p class="text-subtitle text-muted">Ajouter, modifier et superviser les trajets proposés par les conducteurs.</p>
</div>

<div class="page-content">
    <section class="row">
        <?php foreach ([['trajets', 'Total trajets', 'bi-signpost-2-fill', 'purple'], ['ouverts', 'Trajets ouverts', 'bi-car-front-fill', 'green'],
                        ['reservations', 'Réservations actives', 'bi-ticket-perforated-fill', 'blue'], ['vehicules', 'Véhicules', 'bi-truck-front-fill', 'red']] as [$cle, $lbl, $icone, $couleur]): ?>
            <div class="col-6 col-lg-3 col-md-6">
                <div class="card">
                    <div class="card-body px-4 py-4-5">
                        <div class="d-flex align-items-center gap-3">
                            <div class="stats-icon <?= $couleur ?>"><i class="bi <?= $icone ?>"></i></div>
                            <div>
                                <h6 class="text-muted font-semibold mb-1"><?= e($lbl) ?></h6>
                                <h6 class="font-extrabold mb-0"><?= (int) $kpis[$cle] ?></h6>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        <div class="col-12">
            <div class="card"><div class="card-body py-3 d-flex flex-wrap gap-4">
                <span><i class="bi bi-cash-stack text-success"></i> Revenus des réservations : <strong><?= prixDT($kpis['revenus']) ?></strong></span>
                <span><i class="bi bi-star-fill text-warning"></i> Note moyenne des conducteurs :
                    <strong><?= $kpis['note'] !== null && $kpis['note'] !== false ? e((string) $kpis['note']) . ' / 5' : '—' ?></strong></span>
            </div></div>
        </div>
    </section>

    <section class="section">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><?= $edition ? 'Modifier le trajet' : 'Ajouter un trajet' ?></h4>
            </div>
            <div class="card-body">
                <?php require __DIR__ . '/../admin/partials/messages.php'; ?>
                <form method="post" action="<?= BASE_URL ?>index.php?page=admin-covoiturage-trajet-save" data-validate="modules" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
                    <datalist id="covoitVilles">
                        <?php foreach ($villes as $ville): ?><option value="<?= e($ville) ?>"></option><?php endforeach; ?>
                    </datalist>
                    <div class="row">
                        <div class="col-md-6 col-12 mb-3">
                            <label for="cvConducteur" class="form-label">Conducteur</label>
                            <select id="cvConducteur" name="conducteur_id" class="form-select" data-v-required="Choisissez un conducteur.">
                                <option value="">— Choisir —</option>
                                <?php foreach ($conducteurs as $idC => $nomC): ?>
                                    <option value="<?= (int) $idC ?>"<?= selected($form['conducteur_id'], $idC) ?>><?= e($nomC) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 col-12 mb-3">
                            <label for="cvVehicule" class="form-label">Véhicule <small class="text-muted">(du conducteur, facultatif)</small></label>
                            <select id="cvVehicule" name="vehicule_id" class="form-select">
                                <option value="">— Aucun —</option>
                                <?php foreach ($vehiculesParProprio as $proprio => $liste): ?>
                                    <optgroup label="<?= e($proprio) ?>">
                                        <?php foreach ($liste as $v): ?>
                                            <option value="<?= (int) $v->getId() ?>"<?= selected($form['vehicule_id'], $v->getId()) ?>>
                                                <?= e($v->getMarque() . ' ' . $v->getModele() . ' (' . $v->getImmatriculation() . ')') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 col-12 mb-3">
                            <label for="cvDepart" class="form-label">Ville de départ</label>
                            <input type="text" id="cvDepart" name="ville_depart" class="form-control" list="covoitVilles" value="<?= e($form['ville_depart']) ?>"
                                   data-v-required="La ville de départ est obligatoire." data-v-pattern="^[\p{L}][\p{L} '.-]{1,59}$" data-v-msg="Lettres uniquement, 2 à 60 caractères.">
                        </div>
                        <div class="col-md-6 col-12 mb-3">
                            <label for="cvArrivee" class="form-label">Ville d'arrivée</label>
                            <input type="text" id="cvArrivee" name="ville_arrivee" class="form-control" list="covoitVilles" value="<?= e($form['ville_arrivee']) ?>"
                                   data-v-required="La ville d'arrivée est obligatoire." data-v-pattern="^[\p{L}][\p{L} '.-]{1,59}$" data-v-msg="Lettres uniquement, 2 à 60 caractères."
                                   data-v-different="ville_depart" data-v-different-msg="La ville d'arrivée doit être différente du départ.">
                        </div>
                        <div class="col-md-4 col-12 mb-3">
                            <label for="cvDate" class="form-label">Date de départ</label>
                            <input type="date" id="cvDate" name="date_depart" class="form-control" value="<?= e($form['date_depart']) ?>"
                                   data-v-required="La date est obligatoire." data-v-date data-v-msg="Date invalide.">
                        </div>
                        <div class="col-md-4 col-12 mb-3">
                            <label for="cvHeure" class="form-label">Heure de départ</label>
                            <input type="time" id="cvHeure" name="heure_depart" class="form-control" value="<?= e($form['heure_depart']) ?>"
                                   data-v-required="L'heure est obligatoire." data-v-time data-v-msg="Heure invalide (HH:MM).">
                        </div>
                        <div class="col-md-4 col-12 mb-3">
                            <label for="cvDuree" class="form-label">Durée estimée (min) <small class="text-muted">(facultatif)</small></label>
                            <input type="text" id="cvDuree" name="duree_estimee_min" class="form-control" inputmode="numeric" value="<?= e($form['duree_estimee_min']) ?>"
                                   data-v-int="1,1440" data-v-msg="Entre 1 et 1440 minutes.">
                        </div>
                        <div class="col-md-4 col-12 mb-3">
                            <label for="cvPrix" class="form-label">Prix par place (DT)</label>
                            <input type="text" id="cvPrix" name="prix_place" class="form-control" inputmode="decimal" value="<?= e($form['prix_place']) ?>"
                                   data-v-required="Le prix est obligatoire." data-v-number="0.5,1000" data-v-msg="Prix entre 0,5 et 1000 DT.">
                        </div>
                        <div class="col-md-4 col-12 mb-3">
                            <label for="cvPlaces" class="form-label">Nombre de places</label>
                            <input type="text" id="cvPlaces" name="places_total" class="form-control" inputmode="numeric" value="<?= e($form['places_total']) ?>"
                                   data-v-required="Le nombre de places est obligatoire." data-v-int="1,8" data-v-msg="Entre 1 et 8 places.">
                        </div>
                        <div class="col-md-4 col-12 mb-3">
                            <label for="cvBagages" class="form-label">Bagages</label>
                            <select id="cvBagages" name="bagages" class="form-select">
                                <?php foreach ($bagages as $val => $lbl): ?>
                                    <option value="<?= e($val) ?>"<?= selected($form['bagages'], $val) ?>><?= e($lbl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 col-12 mb-3">
                            <label for="cvRdv" class="form-label">Point de rencontre <small class="text-muted">(facultatif)</small></label>
                            <input type="text" id="cvRdv" name="point_rencontre" class="form-control" value="<?= e($form['point_rencontre']) ?>"
                                   placeholder="Ex : Station métro Bab Saadoun" data-v-maxlength="150" data-v-msg="150 caractères au maximum.">
                        </div>
                        <div class="col-md-6 col-12 mb-3">
                            <label for="cvDescription" class="form-label">Description <small class="text-muted">(facultatif)</small></label>
                            <input type="text" id="cvDescription" name="description" class="form-control" value="<?= e($form['description']) ?>"
                                   data-v-maxlength="255" data-v-msg="255 caractères au maximum.">
                        </div>
                        <?php if ($edition): ?>
                            <div class="col-md-4 col-12 mb-3">
                                <label for="cvStatut" class="form-label">Statut</label>
                                <select id="cvStatut" name="statut" class="form-select">
                                    <?php foreach (['ouvert' => 'Ouvert (complet calculé automatiquement)', 'annule' => 'Annulé', 'termine' => 'Terminé'] as $val => $lbl): ?>
                                        <option value="<?= e($val) ?>"<?= selected($form['statut'] === 'complet' ? 'ouvert' : $form['statut'], $val) ?>><?= e($lbl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                        <div class="col-12 mb-3 d-flex flex-wrap gap-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="cvFumeur" name="fumeur" value="1"<?= (int) $form['fumeur'] ? ' checked' : '' ?>>
                                <label class="form-check-label" for="cvFumeur">Fumeur accepté</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="cvAnimaux" name="animaux" value="1"<?= (int) $form['animaux'] ? ' checked' : '' ?>>
                                <label class="form-check-label" for="cvAnimaux">Animaux acceptés</label>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi <?= $edition ? 'bi-check-circle-fill' : 'bi-plus-circle-fill' ?>"></i>
                        <?= $edition ? 'Enregistrer les modifications' : 'Ajouter le trajet' ?>
                    </button>
                    <?php if ($edition): ?>
                        <a href="<?= BASE_URL ?>index.php?page=admin-covoiturage" class="btn btn-light-secondary">Annuler</a>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>index.php?page=covoiturage" class="btn btn-light-secondary">Voir le site</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="card">
            <div class="card-header">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h4 class="card-title mb-0">Liste des trajets</h4>
                    <form method="get" action="<?= BASE_URL ?>index.php" class="d-flex gap-2">
                        <input type="hidden" name="page" value="admin-covoiturage">
                        <select name="statut" class="form-select">
                            <option value="tous">Tous les trajets</option>
                            <?php foreach ($statuts as $val => $lbl): ?>
                                <option value="<?= e($val) ?>"<?= selected($filtre, $val) ?>><?= e($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-light-primary" title="Filtrer"><i class="bi bi-funnel-fill"></i></button>
                    </form>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($trajets)): ?>
                    <p class="text-muted text-center my-4">Aucun trajet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-lg mb-0 align-middle">
                            <thead>
                                <tr><th>Trajet</th><th>Départ</th><th>Conducteur</th><th>Véhicule</th><th>Prix</th><th>Places</th><th>Statut</th><th class="text-end">Actions</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($trajets as $t): ?>
                                    <tr>
                                        <td class="font-bold">
                                            <?= e($t->getVilleDepart()) ?> → <?= e($t->getVilleArrivee()) ?>
                                            <?php if ($t->getPointRencontre()): ?><br><small class="text-muted"><i class="bi bi-geo-alt"></i> <?= e($t->getPointRencontre()) ?></small><?php endif; ?>
                                        </td>
                                        <td class="text-nowrap"><?= e(date('d/m/Y', strtotime($t->getDateDepart()))) ?><br><small class="text-muted"><?= e(heureFr($t->getHeureDepart())) ?></small></td>
                                        <td><?= e($t->getConducteurPrenom() . ' ' . $t->getConducteurNom()) ?></td>
                                        <td><?= $t->getVehiculeMarque() ? e($t->getVehiculeMarque() . ' ' . $t->getVehiculeModele()) : '<span class="text-muted">—</span>' ?></td>
                                        <td class="text-nowrap"><?= prixDT($t->getPrixPlace()) ?></td>
                                        <td><?= $t->getPlacesDisponibles() ?> / <?= $t->getPlacesTotal() ?></td>
                                        <td><span class="badge <?= $badge[$t->getStatut()] ?? '' ?>"><?= e($statuts[$t->getStatut()] ?? $t->getStatut()) ?></span></td>
                                        <td class="text-end text-nowrap">
                                            <a href="<?= BASE_URL ?>index.php?page=admin-covoiturage&amp;edit=<?= (int) $t->getId() ?>" class="btn btn-sm btn-light-primary" title="Modifier"><i class="bi bi-pencil-fill"></i></a>
                                            <?php if (in_array($t->getStatut(), ['ouvert', 'complet'], true)): ?>
                                                <form method="post" action="<?= BASE_URL ?>index.php?page=admin-covoiturage-trajet-statut" class="d-inline"
                                                      data-confirm="Marquer le trajet <?= e($t->getVilleDepart() . ' → ' . $t->getVilleArrivee()) ?> comme terminé ?">
                                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                    <input type="hidden" name="id" value="<?= (int) $t->getId() ?>">
                                                    <input type="hidden" name="statut" value="termine">
                                                    <button type="submit" class="btn btn-sm btn-light-success" title="Terminer"><i class="bi bi-flag-fill"></i></button>
                                                </form>
                                                <form method="post" action="<?= BASE_URL ?>index.php?page=admin-covoiturage-trajet-statut" class="d-inline"
                                                      data-confirm="Annuler ce trajet ? Ses réservations seront aussi annulées.">
                                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                    <input type="hidden" name="id" value="<?= (int) $t->getId() ?>">
                                                    <input type="hidden" name="statut" value="annule">
                                                    <button type="submit" class="btn btn-sm btn-light-warning" title="Annuler le trajet"><i class="bi bi-x-circle-fill"></i></button>
                                                </form>
                                            <?php elseif ($t->getStatut() === 'annule'): ?>
                                                <form method="post" action="<?= BASE_URL ?>index.php?page=admin-covoiturage-trajet-statut" class="d-inline">
                                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                    <input type="hidden" name="id" value="<?= (int) $t->getId() ?>">
                                                    <input type="hidden" name="statut" value="ouvert">
                                                    <button type="submit" class="btn btn-sm btn-light-success" title="Rouvrir"><i class="bi bi-arrow-counterclockwise"></i></button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="post" action="<?= BASE_URL ?>index.php?page=admin-covoiturage-trajet-delete" class="d-inline"
                                                  data-confirm="Supprimer ce trajet avec ses réservations et ses avis ?">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="id" value="<?= (int) $t->getId() ?>">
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
