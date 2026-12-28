<?php
/**
 * Vue : backoffice Covoiturage — véhicules des conducteurs (template Mazer).
 * Variables : $vehicules, $conducteurs, $form, $erreurs, $flash, $csrfToken
 */
$edition = (int) $form['id'] > 0;
?>
<div class="page-heading">
    <h3>Covoiturage : véhicules</h3>
    <p class="text-subtitle text-muted">Ajouter, modifier et supprimer les véhicules des conducteurs.</p>
</div>

<div class="page-content">
    <section class="section">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><?= $edition ? 'Modifier le véhicule' : 'Ajouter un véhicule' ?></h4>
            </div>
            <div class="card-body">
                <?php require __DIR__ . '/../admin/partials/messages.php'; ?>
                <form method="post" action="<?= BASE_URL ?>index.php?page=admin-covoiturage-vehicule-save" data-validate="modules" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
                    <div class="row">
                        <div class="col-md-6 col-12 mb-3">
                            <label for="cvhProprio" class="form-label">Conducteur propriétaire</label>
                            <select id="cvhProprio" name="user_id" class="form-select" data-v-required="Choisissez le conducteur.">
                                <option value="">— Choisir —</option>
                                <?php foreach ($conducteurs as $idC => $nomC): ?>
                                    <option value="<?= (int) $idC ?>"<?= selected($form['user_id'], $idC) ?>><?= e($nomC) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 col-12 mb-3">
                            <label for="cvhImm" class="form-label">Immatriculation</label>
                            <input type="text" id="cvhImm" name="immatriculation" class="form-control text-uppercase" placeholder="215 TU 4521" value="<?= e($form['immatriculation']) ?>"
                                   data-v-required="L'immatriculation est obligatoire." data-v-pattern="^[0-9A-Za-z ]{4,30}$" data-v-msg="4 à 30 chiffres, lettres ou espaces.">
                        </div>
                        <div class="col-md-4 col-12 mb-3">
                            <label for="cvhMarque" class="form-label">Marque</label>
                            <input type="text" id="cvhMarque" name="marque" class="form-control" placeholder="Ex : Peugeot" value="<?= e($form['marque']) ?>"
                                   data-v-required="La marque est obligatoire." data-v-maxlength="60" data-v-msg="60 caractères au maximum.">
                        </div>
                        <div class="col-md-4 col-12 mb-3">
                            <label for="cvhModele" class="form-label">Modèle</label>
                            <input type="text" id="cvhModele" name="modele" class="form-control" placeholder="Ex : 208" value="<?= e($form['modele']) ?>"
                                   data-v-required="Le modèle est obligatoire." data-v-maxlength="60" data-v-msg="60 caractères au maximum.">
                        </div>
                        <div class="col-md-4 col-12 mb-3">
                            <label for="cvhCouleur" class="form-label">Couleur <small class="text-muted">(facultatif)</small></label>
                            <input type="text" id="cvhCouleur" name="couleur" class="form-control" value="<?= e($form['couleur']) ?>"
                                   data-v-pattern="^[\p{L}][\p{L} -]{0,29}$" data-v-msg="Lettres uniquement, 30 caractères au maximum.">
                        </div>
                        <div class="col-md-4 col-12 mb-3">
                            <label for="cvhPlaces" class="form-label">Nombre de places</label>
                            <input type="text" id="cvhPlaces" name="nb_places" class="form-control" inputmode="numeric" value="<?= e($form['nb_places']) ?>"
                                   data-v-required="Le nombre de places est obligatoire." data-v-int="1,8" data-v-msg="Entre 1 et 8 places.">
                        </div>
                        <div class="col-md-8 col-12 mb-3 d-flex align-items-end">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="cvhClim" name="climatisation" value="1"<?= (int) $form['climatisation'] ? ' checked' : '' ?>>
                                <label class="form-check-label" for="cvhClim">Climatisation</label>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi <?= $edition ? 'bi-check-circle-fill' : 'bi-plus-circle-fill' ?>"></i>
                        <?= $edition ? 'Enregistrer les modifications' : 'Ajouter le véhicule' ?>
                    </button>
                    <?php if ($edition): ?>
                        <a href="<?= BASE_URL ?>index.php?page=admin-covoiturage-vehicules" class="btn btn-light-secondary">Annuler</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="card">
            <div class="card-header"><h4 class="card-title">Liste des véhicules</h4></div>
            <div class="card-body">
                <?php if (empty($vehicules)): ?>
                    <p class="text-muted text-center my-4">Aucun véhicule.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-lg mb-0 align-middle">
                            <thead>
                                <tr><th>Véhicule</th><th>Immatriculation</th><th>Propriétaire</th><th>Places</th><th>Clim</th><th>Trajets</th><th class="text-end">Actions</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vehicules as $v): ?>
                                    <tr>
                                        <td class="font-bold"><?= e($v->getMarque() . ' ' . $v->getModele()) ?>
                                            <?php if ($v->getCouleur()): ?><br><small class="text-muted"><?= e($v->getCouleur()) ?></small><?php endif; ?></td>
                                        <td><span class="badge bg-light-secondary text-dark"><?= e($v->getImmatriculation()) ?></span></td>
                                        <td><?= $v->getProprietaireNom() !== '' ? e($v->getProprietaireNom()) : '<span class="text-muted">—</span>' ?></td>
                                        <td><?= $v->getNbPlaces() ?></td>
                                        <td><?= $v->getClimatisation() ? '<i class="bi bi-snow text-info" title="Oui"></i>' : '<span class="text-muted">—</span>' ?></td>
                                        <td><?= $v->getNbTrajets() ?></td>
                                        <td class="text-end text-nowrap">
                                            <a href="<?= BASE_URL ?>index.php?page=admin-covoiturage-vehicules&amp;edit=<?= (int) $v->getId() ?>" class="btn btn-sm btn-light-primary" title="Modifier"><i class="bi bi-pencil-fill"></i></a>
                                            <form method="post" action="<?= BASE_URL ?>index.php?page=admin-covoiturage-vehicule-delete" class="d-inline"
                                                  data-confirm="Supprimer le véhicule <?= e($v->getMarque() . ' ' . $v->getModele()) ?> ? Ses trajets resteront, sans véhicule.">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="id" value="<?= (int) $v->getId() ?>">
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
