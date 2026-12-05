      <div class="page-heading">
        <h3>Gérer les chauffeurs</h3>
        <p class="text-subtitle text-muted">Créez et gérez les fiches des chauffeurs.</p>
      </div>
      <div class="page-content">
        <?php if (!empty($message)): ?>
          <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <section class="section">
          <div class="row">
            <div class="col-12">
              <div class="card">
                <div class="card-header">
                  <h4><?= $editRow ? 'Modifier le chauffeur' : 'Ajouter un chauffeur' ?></h4>
                </div>
                <div class="card-body">
                  <form action="<?= BASE_URL ?>index.php?page=manage-save" method="post">
                    <input type="hidden" name="entity" value="driver">
                    <input type="hidden" name="action" value="<?= $editRow ? 'edit' : 'add' ?>">
                    <?php if ($editRow): ?><input type="hidden" name="id" value="<?= (int) $editRow['id'] ?>"><?php endif; ?>
                    <div class="row">
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="name" class="form-label">Nom complet</label>
                          <input type="text" class="form-control" id="name" name="nom" value="<?= htmlspecialchars($editRow['nom'] ?? '') ?>">
                        </div>
                      </div>
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="phone" class="form-label">Téléphone</label>
                          <input type="text" class="form-control" id="phone" name="telephone" value="<?= htmlspecialchars($editRow['telephone'] ?? '') ?>">
                        </div>
                      </div>
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="license" class="form-label">Numéro de permis de conduire</label>
                          <input type="text" class="form-control" id="license" name="permis" value="<?= htmlspecialchars($editRow['permis'] ?? '') ?>">
                        </div>
                      </div>
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="status" class="form-label">Statut</label>
                          <select class="form-select" id="status" name="statut">
                            <option value="Active" <?= (($editRow['statut'] ?? 'Active') === 'Active') ? 'selected' : '' ?>>Actif</option>
                            <option value="Inactive" <?= (($editRow['statut'] ?? '') === 'Inactive') ? 'selected' : '' ?>>Inactif</option>
                          </select>
                        </div>
                      </div>
                    </div>
                    <div class="mt-3">
                      <button type="submit" class="btn btn-primary"><?= $editRow ? 'Mettre à jour le chauffeur' : 'Ajouter le chauffeur' ?></button>
                      <?php if ($editRow): ?>
                        <a href="<?= BASE_URL ?>index.php?page=manage-drivers" class="btn btn-secondary">Annuler</a>
                      <?php endif; ?>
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
                  <form action="<?= BASE_URL ?>index.php" method="get" class="mb-3">
                    <input type="hidden" name="page" value="manage-drivers">
                    <div class="row g-2 align-items-end">
                      <div class="col-md-5 col-12">
                        <div class="form-group mb-0">
                          <label for="q" class="form-label">Rechercher un chauffeur</label>
                          <input type="text" class="form-control" id="q" name="q" value="<?= htmlspecialchars($q ?? '') ?>" placeholder="Nom, téléphone ou permis...">
                        </div>
                      </div>
                      <div class="col-md-3 col-12">
                        <div class="form-group mb-0">
                          <label for="statut" class="form-label">Statut</label>
                          <select class="form-select" id="statut" name="statut">
                            <option value="">Tous les statuts</option>
                            <?php foreach (['Active', 'Inactive'] as $st): ?>
                              <option value="<?= $st ?>" <?= (($statut ?? '') === $st) ? 'selected' : '' ?>><?= statutFr($st) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-4 col-12">
                        <button type="submit" class="btn btn-primary">Filtrer</button>
                        <a href="<?= BASE_URL ?>index.php?page=manage-drivers" class="btn btn-secondary">Réinitialiser</a>
                      </div>
                    </div>
                  </form>
                  <div class="table-responsive">
                    <table class="table table-hover table-bordered">
                      <thead>
                        <tr><th>Nom</th><th>Téléphone</th><th>Permis</th><th>Statut</th><th>Actions</th></tr>
                      </thead>
                      <tbody>
                        <?php foreach ($rows as $row): ?>
                          <tr>
                            <td><?= htmlspecialchars($row['nom']) ?></td>
                            <td><?= htmlspecialchars($row['telephone'] ?? '') ?></td>
                            <td><?= htmlspecialchars($row['permis'] ?? '') ?></td>
                            <td><?= htmlspecialchars(statutFr($row['statut'])) ?></td>
                            <td>
                              <a href="<?= BASE_URL ?>index.php?page=manage-drivers&edit=<?= (int) $row['id'] ?>" class="btn btn-sm btn-success">Modifier</a>
                              <form action="<?= BASE_URL ?>index.php?page=manage-save" method="post" class="d-inline" onsubmit="return confirm('Supprimer ce chauffeur ?');">
                                <input type="hidden" name="entity" value="driver">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                              </form>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                        <?php if (empty($rows)): ?>
                          <tr><td colspan="5">Aucun chauffeur trouvé.</td></tr>
                        <?php endif; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>
      </div>
