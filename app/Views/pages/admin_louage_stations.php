<?php $edition = $form['id'] > 0; ?>
      <div class="page-heading">
        <h3>Gérer les stations</h3>
        <p class="text-subtitle text-muted">Ajouter et modifier les stations de louage.</p>
      </div>
      <div class="page-content">
        <section class="section">
          <div class="row">
            <div class="col-12">
              <div class="card">
                <div class="card-header">
                  <h4><?= $edition ? 'Modifier une station' : 'Ajouter une station' ?></h4>
                </div>
                <div class="card-body">
                  <?php require __DIR__ . '/../admin/partials/messages.php'; ?>
                  <form action="<?= BASE_URL ?>index.php?page=admin-louage-stations" method="post" data-validate="modules" novalidate>
                              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
                    <div class="row">
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="name" class="form-label">Nom de la station</label>
                          <input type="text" class="form-control" id="name" name="name" data-v-required="Le nom de la station est obligatoire." data-v-maxlength="80" data-v-msg="80 caractères au maximum." value="<?= e($form['name']) ?>">
                        </div>
                      </div>
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="city" class="form-label">Ville</label>
                          <input type="text" class="form-control" id="city" name="city" data-v-required="La ville est obligatoire." data-v-pattern="^\p{L}[\p{L} '.-]{1,59}$" data-v-msg="Ville : lettres uniquement." value="<?= e($form['city']) ?>">
                        </div>
                      </div>
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="address" class="form-label">Adresse</label>
                          <input type="text" class="form-control" id="address" name="address" data-v-maxlength="150" data-v-msg="150 caractères au maximum." value="<?= e($form['address']) ?>">
                        </div>
                      </div>
                      <div class="col-md-3 col-12">
                        <div class="form-group">
                          <label for="latitude" class="form-label">Latitude</label>
                          <input type="text" class="form-control" id="latitude" name="latitude" data-v-number="-90,90" data-v-msg="Nombre entre -90 et 90." value="<?= e($form['latitude']) ?>">
                        </div>
                      </div>
                      <div class="col-md-3 col-12">
                        <div class="form-group">
                          <label for="longitude" class="form-label">Longitude</label>
                          <input type="text" class="form-control" id="longitude" name="longitude" data-v-number="-180,180" data-v-msg="Nombre entre -180 et 180." value="<?= e($form['longitude']) ?>">
                        </div>
                      </div>
                    </div>
                    <div class="mt-3">
                      <button type="submit" class="btn btn-primary"><?= $edition ? 'Enregistrer les modifications' : 'Ajouter la station' ?></button>
                      <?php if ($edition): ?><a href="<?= BASE_URL ?>index.php?page=admin-louage-stations" class="btn btn-light-secondary">Annuler</a><?php endif; ?>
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
                  <h4>Liste des stations</h4>
                </div>
                <div class="card-body">
                  <div class="table-responsive">
                    <table class="table table-hover">
                      <thead>
                        <tr><th>Station</th><th>Ville</th><th>Actions</th></tr>
                      </thead>
                      <tbody>
                        <?php foreach ($stations as $s): ?>
                        <tr>
                          <td><?= e($s->getNom()) ?></td><td><?= e($s->getVille()) ?></td>
                          <td>
                            <a href="<?= BASE_URL ?>index.php?page=admin-louage-stations&amp;edit=<?= $s->getId() ?>" class="btn btn-sm btn-success">Modifier</a>
                            <form action="<?= BASE_URL ?>index.php?page=admin-louage-station-delete" method="post" class="d-inline" data-confirm="Supprimer cette station ?">
                              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                              <input type="hidden" name="id" value="<?= $s->getId() ?>">
                              <button class="btn btn-sm btn-danger">Supprimer</button>
                            </form>
                          </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$stations): ?><tr><td colspan="3">Aucune station pour le moment.</td></tr><?php endif; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>
      </div>
