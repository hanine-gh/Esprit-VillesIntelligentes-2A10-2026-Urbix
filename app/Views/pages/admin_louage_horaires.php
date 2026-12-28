<?php $edition = $form['id'] > 0; ?>
      <div class="page-heading">
        <h3>Gérer les horaires et l'arrivée estimée</h3>
        <p class="text-subtitle text-muted">Fixer l'heure de départ prévue et l'arrivée estimée.</p>
      </div>
      <div class="page-content">
        <section class="section">
          <div class="row">
            <div class="col-12">
              <div class="card">
                <div class="card-header">
                  <h4><?= $edition ? 'Modifier un horaire' : 'Ajouter un horaire' ?></h4>
                </div>
                <div class="card-body">
                  <?php require __DIR__ . '/../admin/partials/messages.php'; ?>
                  <form action="<?= BASE_URL ?>index.php?page=admin-louage-horaires" method="post" data-validate="modules" novalidate>
                              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
                    <div class="row">
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="route" class="form-label">Trajet</label>
                          <select class="form-select" id="route" name="route" data-v-required="Choisissez un trajet.">
                            <option value="">Choisir un trajet</option>
                            <?php foreach ($routes as $r): ?>
                            <option value="<?= $r->getId() ?>"<?= selected($form['route'], $r->getId()) ?>><?= e($r->getTrajet()) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="louage" class="form-label">Immatriculation du louage</label>
                          <select class="form-select" id="louage" name="louage">
                            <option value="">Pas encore affecté</option>
                            <?php foreach ($vehicules as $v): ?>
                            <option value="<?= $v->getId() ?>"<?= selected($form['louage'], $v->getId()) ?>><?= e($v->getImmatriculation() . ' — ' . $v->getModele()) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="departure" class="form-label">Heure de départ</label>
                          <input type="datetime-local" class="form-control" id="departure" name="departure_time" data-v-required="L'heure de départ est obligatoire." value="<?= e($form['departure_time']) ?>">
                        </div>
                      </div>
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="arrival" class="form-label">Arrivée estimée</label>
                          <input type="datetime-local" class="form-control" id="arrival" name="arrival_time" data-v-after="departure_time" data-v-after-msg="Doit être après l'heure de départ." value="<?= e($form['arrival_time']) ?>">
                        </div>
                      </div>
                    </div>
                    <div class="mt-3">
                      <button type="submit" class="btn btn-primary"><?= $edition ? 'Enregistrer les modifications' : 'Enregistrer l\'horaire' ?></button>
                      <?php if ($edition): ?><a href="<?= BASE_URL ?>index.php?page=admin-louage-horaires" class="btn btn-light-secondary">Annuler</a><?php endif; ?>
                    </div>
                  </form>
                  <p class="text-muted mt-3 mb-0">L'heure d'arrivée en direct nécessite le GPS et le calcul de la durée du trajet.</p>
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
                  <h4>Liste des horaires</h4>
                </div>
                <div class="card-body">
                  <div class="table-responsive">
                    <table class="table table-hover">
                      <thead>
                        <tr><th>Trajet</th><th>Louage</th><th>Départ</th><th>Arrivée estimée</th><th>Places réservées</th><th>Actions</th></tr>
                      </thead>
                      <tbody>
                        <?php foreach ($horaires as $h): ?>
                        <tr>
                          <td><?= e($h->getTrajet()) ?></td>
                          <td><?= $h->getImmatriculation() !== null ? e($h->getImmatriculation()) : '—' ?></td>
                          <td><?= e(dateHeure($h->getDepartAt())) ?></td>
                          <td><?= e(dateHeure($h->getArriveeAt())) ?></td>
                          <td><?= $h->getPlacesReservees() ?> / <?= $h->getCapacite() ?></td>
                          <td>
                            <a href="<?= BASE_URL ?>index.php?page=admin-louage-horaires&amp;edit=<?= $h->getId() ?>" class="btn btn-sm btn-success">Modifier</a>
                            <form action="<?= BASE_URL ?>index.php?page=admin-louage-horaire-delete" method="post" class="d-inline" data-confirm="Supprimer cet horaire et ses réservations ?">
                              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                              <input type="hidden" name="id" value="<?= $h->getId() ?>">
                              <button class="btn btn-sm btn-danger">Supprimer</button>
                            </form>
                          </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$horaires): ?><tr><td colspan="6">Aucun horaire pour le moment.</td></tr><?php endif; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>
      </div>
