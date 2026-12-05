      <div class="page-heading">
        <h3>Gérer les prix des billets</h3>
        <p class="text-subtitle text-muted">Définissez et mettez à jour le prix de chaque trajet.</p>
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
                  <h4><?= $editRow ? 'Mettre à jour le prix' : 'Définir un prix' ?></h4>
                </div>
                <div class="card-body">
                  <form action="<?= BASE_URL ?>index.php?page=manage-save" method="post">
                    <input type="hidden" name="entity" value="price">
                    <input type="hidden" name="action" value="<?= $editRow ? 'edit' : 'add' ?>">
                    <?php if ($editRow): ?><input type="hidden" name="id" value="<?= (int) $editRow['id'] ?>"><?php endif; ?>
                    <div class="row">
                      <div class="col-md-4 col-12">
                        <div class="form-group">
                          <label for="depart" class="form-label">Ville de départ</label>
                          <select class="form-select" id="depart" name="depart">
                            <option value="">-- Choisir --</option>
                            <?php foreach ($cities as $c): ?>
                              <option value="<?= htmlspecialchars($c['ville']) ?>" <?= (($editRow['dep'] ?? '') === $c['ville']) ? 'selected' : '' ?>><?= htmlspecialchars($c['ville']) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-4 col-12">
                        <div class="form-group">
                          <label for="arrivee" class="form-label">Ville d'arrivée</label>
                          <select class="form-select" id="arrivee" name="arrivee">
                            <option value="">-- Choisir --</option>
                            <?php foreach ($cities as $c): ?>
                              <option value="<?= htmlspecialchars($c['ville']) ?>" <?= (($editRow['arr'] ?? '') === $c['ville']) ? 'selected' : '' ?>><?= htmlspecialchars($c['ville']) ?></option>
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
                      <button type="submit" class="btn btn-primary">Enregistrer le prix</button>
                      <?php if ($editRow): ?>
                        <a href="<?= BASE_URL ?>index.php?page=manage-prices" class="btn btn-secondary">Annuler</a>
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
                  <h4>Liste des prix</h4>
                </div>
                <div class="card-body">
                  <form action="<?= BASE_URL ?>index.php" method="get" class="mb-3">
                    <input type="hidden" name="page" value="manage-prices">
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
                        <a href="<?= BASE_URL ?>index.php?page=manage-prices" class="btn btn-secondary">Réinitialiser</a>
                      </div>
                    </div>
                  </form>
                  <div class="table-responsive">
                    <table class="table table-hover table-bordered">
                      <thead>
                        <tr><th>Trajet</th><th>Prix</th><th>Actions</th></tr>
                      </thead>
                      <tbody>
                        <?php foreach ($rows as $row): ?>
                          <tr>
                            <td><?= htmlspecialchars($row['dep'] . ' → ' . $row['arr']) ?></td>
                            <td><?= htmlspecialchars($row['prix'] ?? '') ?> TND</td>
                            <td>
                              <a href="<?= BASE_URL ?>index.php?page=manage-prices&edit=<?= (int) $row['id'] ?>" class="btn btn-sm btn-success">Modifier</a>
                              <form action="<?= BASE_URL ?>index.php?page=manage-save" method="post" class="d-inline" onsubmit="return confirm('Supprimer ce trajet et son prix ?');">
                                <input type="hidden" name="entity" value="price">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                              </form>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                        <?php if (empty($rows)): ?>
                          <tr><td colspan="3">Aucun trajet trouvé.</td></tr>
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
