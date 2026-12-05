      <div class="page-heading">
        <h3>Gérer les trajets</h3>
        <p class="text-subtitle text-muted">Définissez les stations de départ et d'arrivée des trajets de louage.</p>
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
                  <h4><?= $editRow ? 'Modifier le trajet' : 'Ajouter un trajet' ?></h4>
                </div>
                <div class="card-body">
                  <form action="<?= BASE_URL ?>index.php?page=manage-save" method="post">
                    <input type="hidden" name="entity" value="route">
                    <input type="hidden" name="action" value="<?= $editRow ? 'edit' : 'add' ?>">
                    <?php if ($editRow): ?><input type="hidden" name="id" value="<?= (int) $editRow['id'] ?>"><?php endif; ?>
                    <div class="row">
                      <div class="col-md-4 col-12">
                        <div class="form-group">
                          <label for="departure" class="form-label">Station de départ</label>
                          <select class="form-select" id="departure" name="station_depart_id">
                            <option value="">-- Sélectionner --</option>
                            <?php foreach ($stations as $s): ?>
                              <option value="<?= (int) $s['id'] ?>" <?= ((int) ($editRow['station_depart_id'] ?? 0) === (int) $s['id']) ? 'selected' : '' ?>><?= htmlspecialchars($s['ville'] . ' — ' . $s['nom']) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-4 col-12">
                        <div class="form-group">
                          <label for="arrival" class="form-label">Station d'arrivée</label>
                          <select class="form-select" id="arrival" name="station_arrivee_id">
                            <option value="">-- Sélectionner --</option>
                            <?php foreach ($stations as $s): ?>
                              <option value="<?= (int) $s['id'] ?>" <?= ((int) ($editRow['station_arrivee_id'] ?? 0) === (int) $s['id']) ? 'selected' : '' ?>><?= htmlspecialchars($s['ville'] . ' — ' . $s['nom']) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-4 col-12">
                        <div class="form-group">
                          <label for="price" class="form-label">Prix (TND)</label>
                          <input type="text" class="form-control" id="price" name="prix" value="<?= htmlspecialchars($editRow['prix'] ?? '') ?>">
                        </div>
                      </div>
                    </div>
                    <div class="mt-3">
                      <button type="submit" class="btn btn-primary"><?= $editRow ? 'Mettre à jour le trajet' : 'Ajouter le trajet' ?></button>
                      <?php if ($editRow): ?>
                        <a href="<?= BASE_URL ?>index.php?page=manage-routes" class="btn btn-secondary">Annuler</a>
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
                  <h4>Liste des trajets</h4>
                </div>
                <div class="card-body">
                  <form action="<?= BASE_URL ?>index.php" method="get" class="mb-3">
                    <input type="hidden" name="page" value="manage-routes">
                    <div class="row g-2 align-items-end">
                      <div class="col-md-4 col-12">
                        <div class="form-group mb-0">
                          <label for="depart" class="form-label">Ville de départ</label>
                          <select class="form-select" id="depart" name="depart">
                            <option value="">Toutes les villes</option>
                            <?php foreach ($cities as $c): ?>
                              <option value="<?= htmlspecialchars($c['ville']) ?>" <?= (($depart ?? '') === $c['ville']) ? 'selected' : '' ?>><?= htmlspecialchars($c['ville']) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-4 col-12">
                        <div class="form-group mb-0">
                          <label for="arrivee" class="form-label">Ville d'arrivée</label>
                          <select class="form-select" id="arrivee" name="arrivee">
                            <option value="">Toutes les villes</option>
                            <?php foreach ($cities as $c): ?>
                              <option value="<?= htmlspecialchars($c['ville']) ?>" <?= (($arrivee ?? '') === $c['ville']) ? 'selected' : '' ?>><?= htmlspecialchars($c['ville']) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-4 col-12">
                        <button type="submit" class="btn btn-primary">Filtrer</button>
                        <a href="<?= BASE_URL ?>index.php?page=manage-routes" class="btn btn-secondary">Réinitialiser</a>
                      </div>
                    </div>
                  </form>
                  <div class="table-responsive">
                    <table class="table table-hover table-bordered">
                      <thead>
                        <tr><th>Départ</th><th>Arrivée</th><th>Prix</th><th>Actions</th></tr>
                      </thead>
                      <tbody>
                        <?php foreach ($rows as $row): ?>
                          <tr>
                            <td><?= htmlspecialchars($row['dep']) ?></td>
                            <td><?= htmlspecialchars($row['arr']) ?></td>
                            <td><?= htmlspecialchars((string) $row['prix']) ?></td>
                            <td>
                              <a href="<?= BASE_URL ?>index.php?page=manage-routes&edit=<?= (int) $row['id'] ?>" class="btn btn-sm btn-success">Modifier</a>
                              <form action="<?= BASE_URL ?>index.php?page=manage-save" method="post" class="d-inline" onsubmit="return confirm('Supprimer ce trajet ?');">
                                <input type="hidden" name="entity" value="route">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                              </form>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                        <?php if (empty($rows)): ?>
                          <tr><td colspan="4">Aucun trajet trouvé.</td></tr>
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
