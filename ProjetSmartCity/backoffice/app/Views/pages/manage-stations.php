      <div class="page-heading">
        <h3>Gérer les stations</h3>
        <p class="text-subtitle text-muted">Ajoutez et mettez à jour les informations des stations de louage.</p>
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
                  <h4><?= $editRow ? 'Modifier la station' : 'Ajouter une station' ?></h4>
                </div>
                <div class="card-body">
                  <form action="<?= BASE_URL ?>index.php?page=manage-save" method="post">
                    <input type="hidden" name="entity" value="station">
                    <input type="hidden" name="action" value="<?= $editRow ? 'edit' : 'add' ?>">
                    <?php if ($editRow): ?><input type="hidden" name="id" value="<?= (int) $editRow['id'] ?>"><?php endif; ?>
                    <div class="row">
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="name" class="form-label">Nom de la station</label>
                          <input type="text" class="form-control" id="name" name="nom" value="<?= htmlspecialchars($editRow['nom'] ?? '') ?>">
                        </div>
                      </div>
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="city" class="form-label">Ville</label>
                          <input type="text" class="form-control" id="city" name="ville" value="<?= htmlspecialchars($editRow['ville'] ?? '') ?>">
                        </div>
                      </div>
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="address" class="form-label">Adresse</label>
                          <input type="text" class="form-control" id="address" name="adresse" value="<?= htmlspecialchars($editRow['adresse'] ?? '') ?>">
                        </div>
                      </div>
                    </div>
                    <div class="mt-3">
                      <button type="submit" class="btn btn-primary"><?= $editRow ? 'Mettre à jour la station' : 'Ajouter la station' ?></button>
                      <?php if ($editRow): ?>
                        <a href="<?= BASE_URL ?>index.php?page=manage-stations" class="btn btn-secondary">Annuler</a>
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
                  <h4>Liste des stations</h4>
                </div>
                <div class="card-body">
                  <form action="<?= BASE_URL ?>index.php" method="get" class="mb-3">
                    <input type="hidden" name="page" value="manage-stations">
                    <div class="row g-2 align-items-end">
                      <div class="col-md-8 col-12">
                        <div class="form-group mb-0">
                          <label for="q" class="form-label">Rechercher une station</label>
                          <input type="text" class="form-control" id="q" name="q" value="<?= htmlspecialchars($q ?? '') ?>" placeholder="Nom, ville ou adresse...">
                        </div>
                      </div>
                      <div class="col-md-4 col-12">
                        <button type="submit" class="btn btn-primary">Filtrer</button>
                        <a href="<?= BASE_URL ?>index.php?page=manage-stations" class="btn btn-secondary">Réinitialiser</a>
                      </div>
                    </div>
                  </form>
                  <div class="table-responsive">
                    <table class="table table-hover table-bordered">
                      <thead>
                        <tr><th>Station</th><th>Ville</th><th>Adresse</th><th>Actions</th></tr>
                      </thead>
                      <tbody>
                        <?php foreach ($rows as $row): ?>
                          <tr>
                            <td><?= htmlspecialchars($row['nom']) ?></td>
                            <td><?= htmlspecialchars($row['ville']) ?></td>
                            <td><?= htmlspecialchars($row['adresse'] ?? '') ?></td>
                            <td>
                              <a href="<?= BASE_URL ?>index.php?page=manage-stations&edit=<?= (int) $row['id'] ?>" class="btn btn-sm btn-success">Modifier</a>
                              <form action="<?= BASE_URL ?>index.php?page=manage-save" method="post" class="d-inline" onsubmit="return confirm('Supprimer cette station ?');">
                                <input type="hidden" name="entity" value="station">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                              </form>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                        <?php if (empty($rows)): ?>
                          <tr><td colspan="4">Aucune station trouvée.</td></tr>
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
