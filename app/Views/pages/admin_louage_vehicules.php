<?php $edition = $form['id'] > 0; ?>
      <div class="page-heading">
        <h3>Gérer les louages</h3>
        <p class="text-subtitle text-muted">Ajouter des véhicules et gérer la flotte de louages.</p>
      </div>
      <div class="page-content">
        <section class="section">
          <div class="row">
            <div class="col-12">
              <div class="card">
                <div class="card-header">
                  <h4><?= $edition ? 'Modifier un louage' : 'Ajouter un louage' ?></h4>
                </div>
                <div class="card-body">
                  <?php require __DIR__ . '/../admin/partials/messages.php'; ?>
                  <form action="<?= BASE_URL ?>index.php?page=admin-louage-vehicules" method="post" data-validate="modules" novalidate>
                              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
                    <div class="row">
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="registration" class="form-label">Numéro d'immatriculation</label>
                          <input type="text" class="form-control" id="registration" name="registration" data-v-required="L'immatriculation est obligatoire." data-v-pattern="^[0-9A-Za-z ]{4,20}$" data-v-msg="4 à 20 lettres, chiffres ou espaces." value="<?= e($form['registration']) ?>">
                        </div>
                      </div>
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="model" class="form-label">Modèle du véhicule</label>
                          <input type="text" class="form-control" id="model" name="model" data-v-required="Le modèle du véhicule est obligatoire." data-v-maxlength="60" data-v-msg="60 caractères au maximum." value="<?= e($form['model']) ?>">
                        </div>
                      </div>
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="capacity" class="form-label">Capacité</label>
                          <input type="number" class="form-control" id="capacity" name="capacity" data-v-required="La capacité est obligatoire." data-v-int="1,20" data-v-msg="Capacité : 1 à 20 places." value="<?= e($form['capacity']) ?>">
                        </div>
                      </div>
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="driver" class="form-label">Chauffeur affecté</label>
                          <select class="form-select" id="driver" name="driver">
                            <option value="">Aucun chauffeur</option>
                            <?php foreach ($chauffeurs as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"<?= selected($form['driver'], $c['id']) ?>><?= e($c['nom']) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="status" class="form-label">Statut</label>
                          <select class="form-select" id="status" name="status">
                            <?php foreach ($statuts as $s): ?>
                            <option value="<?= e($s) ?>"<?= selected($form['status'], $s) ?>><?= e(statutFr($s)) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                    </div>
                    <div class="mt-3">
                      <button type="submit" class="btn btn-primary"><?= $edition ? 'Enregistrer les modifications' : 'Ajouter le louage' ?></button>
                      <?php if ($edition): ?><a href="<?= BASE_URL ?>index.php?page=admin-louage-vehicules" class="btn btn-light-secondary">Annuler</a><?php endif; ?>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          </div>
        </section>

        <section class="section">
          <div class="row">
            <div class="col-12">
              <div class="card">
                <div class="card-header">
                  <h4>Liste des louages</h4>
                </div>
                <div class="card-body">
                  <div class="table-responsive">
                    <table class="table table-hover">
                      <thead>
                        <tr><th>Immatriculation</th><th>Modèle</th><th>Capacité</th><th>Chauffeur</th><th>Statut</th><th>Actions</th></tr>
                      </thead>
                      <tbody>
                        <?php foreach ($vehicules as $v): ?>
                        <tr>
                          <td><?= e($v->getImmatriculation()) ?></td><td><?= e($v->getModele()) ?></td><td><?= $v->getCapacite() ?></td>
                          <td><?= $v->getChauffeurNom() !== null ? e($v->getChauffeurNom()) : '—' ?></td><td><?= e(statutFr($v->getStatut())) ?></td>
                          <td>
                            <a href="<?= BASE_URL ?>index.php?page=admin-louage-vehicules&amp;edit=<?= $v->getId() ?>" class="btn btn-sm btn-success">Modifier</a>
                            <form action="<?= BASE_URL ?>index.php?page=admin-louage-vehicule-delete" method="post" class="d-inline" data-confirm="Supprimer ce louage ?">
                              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                              <input type="hidden" name="id" value="<?= $v->getId() ?>">
                              <button class="btn btn-sm btn-danger">Supprimer</button>
                            </form>
                          </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$vehicules): ?><tr><td colspan="6">Aucun louage pour le moment.</td></tr><?php endif; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>
      </div>
