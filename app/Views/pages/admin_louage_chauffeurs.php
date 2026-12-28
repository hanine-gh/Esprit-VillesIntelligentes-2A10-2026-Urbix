<?php $edition = $form['id'] > 0; ?>
      <div class="page-heading">
        <h3>Gérer les chauffeurs</h3>
        <p class="text-subtitle text-muted">Créer et mettre à jour les fiches des chauffeurs.</p>
      </div>
      <div class="page-content">
        <section class="section">
          <div class="row">
            <div class="col-12">
              <div class="card">
                <div class="card-header">
                  <h4><?= $edition ? 'Modifier un chauffeur' : 'Ajouter un chauffeur' ?></h4>
                </div>
                <div class="card-body">
                  <?php require __DIR__ . '/../admin/partials/messages.php'; ?>
                  <form action="<?= BASE_URL ?>index.php?page=admin-louage-chauffeurs" method="post" data-validate="modules" novalidate>
                              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
                    <div class="row">
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="name" class="form-label">Nom complet</label>
                          <input type="text" class="form-control" id="name" name="name" data-v-required="Le nom complet est obligatoire." data-v-pattern="^\p{L}[\p{L} '.-]{1,79}$" data-v-msg="Nom complet : 2 à 80 lettres." value="<?= e($form['name']) ?>">
                        </div>
                      </div>
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="phone" class="form-label">Téléphone</label>
                          <input type="tel" class="form-control" id="phone" name="phone" data-v-pattern="^\+?[0-9 ]{8,15}$" data-v-msg="Téléphone : 8 à 15 chiffres." value="<?= e($form['phone']) ?>">
                        </div>
                      </div>
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="license" class="form-label">Numéro du permis de conduire</label>
                          <input type="text" class="form-control" id="license" name="license" data-v-pattern="^[0-9A-Za-z-]{4,30}$" data-v-msg="4 à 30 lettres, chiffres ou tirets." value="<?= e($form['license']) ?>">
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
                      <button type="submit" class="btn btn-primary"><?= $edition ? 'Enregistrer les modifications' : 'Ajouter le chauffeur' ?></button>
                      <?php if ($edition): ?><a href="<?= BASE_URL ?>index.php?page=admin-louage-chauffeurs" class="btn btn-light-secondary">Annuler</a><?php endif; ?>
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
                  <h4>Liste des chauffeurs</h4>
                </div>
                <div class="card-body">
                  <div class="table-responsive">
                    <table class="table table-hover">
                      <thead>
                        <tr><th>Nom</th><th>Téléphone</th><th>Statut</th><th>Actions</th></tr>
                      </thead>
                      <tbody>
                        <?php foreach ($chauffeurs as $c): ?>
                        <tr>
                          <td><?= e($c->getNom()) ?></td><td><?= $c->getTelephone() !== null ? e($c->getTelephone()) : '—' ?></td><td><?= e(statutFr($c->getStatut())) ?></td>
                          <td>
                            <a href="<?= BASE_URL ?>index.php?page=admin-louage-chauffeurs&amp;edit=<?= $c->getId() ?>" class="btn btn-sm btn-success">Modifier</a>
                            <form action="<?= BASE_URL ?>index.php?page=admin-louage-chauffeur-delete" method="post" class="d-inline" data-confirm="Supprimer ce chauffeur ?">
                              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                              <input type="hidden" name="id" value="<?= $c->getId() ?>">
                              <button class="btn btn-sm btn-danger">Supprimer</button>
                            </form>
                          </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$chauffeurs): ?><tr><td colspan="4">Aucun chauffeur pour le moment.</td></tr><?php endif; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>
      </div>
