      <div class="page-heading">
        <h3>Gérer les louages</h3>
        <p class="text-subtitle text-muted">Ajoutez de nouveaux véhicules et gérez la flotte de louages.</p>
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
                  <h4><?= $editRow ? 'Modifier le louage' : 'Ajouter un louage' ?></h4>
                </div>
                <div class="card-body">
                  <form action="<?= BASE_URL ?>index.php?page=manage-save" method="post">
                    <input type="hidden" name="entity" value="vehicle">
                    <input type="hidden" name="action" value="<?= $editRow ? 'edit' : 'add' ?>">
                    <?php if ($editRow): ?><input type="hidden" name="id" value="<?= (int) $editRow['id'] ?>"><?php endif; ?>
                    <div class="row">
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="registration" class="form-label">Immatriculation</label>
                          <input type="text" class="form-control" id="registration" name="immatriculation" value="<?= htmlspecialchars($editRow['immatriculation'] ?? '') ?>">
                        </div>
                      </div>
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="model" class="form-label">Modèle du véhicule</label>
                          <input type="text" class="form-control" id="model" name="modele" value="<?= htmlspecialchars($editRow['modele'] ?? '') ?>">
                        </div>
                      </div>
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="capacity" class="form-label">Capacité</label>
                          <input type="text" class="form-control" id="capacity" name="capacite" value="<?= htmlspecialchars($editRow['capacite'] ?? '') ?>">
                        </div>
                      </div>
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="driver" class="form-label">Chauffeur assigné</label>
                          <select class="form-select" id="driver" name="chauffeur_id">
                            <option value="">-- Aucun --</option>
                            <?php foreach ($drivers as $d): ?>
                              <option value="<?= (int) $d['id'] ?>" <?= ((int) ($editRow['chauffeur_id'] ?? 0) === (int) $d['id']) ? 'selected' : '' ?>><?= htmlspecialchars($d['nom']) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-6 col-12">
                        <div class="form-group">
                          <label for="status" class="form-label">Statut</label>
                          <select class="form-select" id="status" name="statut">
                            <?php foreach (['Available', 'In service', 'Unavailable'] as $st): ?>
                              <option value="<?= $st ?>" <?= (($editRow['statut'] ?? 'Available') === $st) ? 'selected' : '' ?>><?= statutFr($st) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                    </div>
                    <div class="mt-3">
                      <button type="submit" class="btn btn-primary"><?= $editRow ? 'Mettre à jour le louage' : 'Ajouter le louage' ?></button>
                      <?php if ($editRow): ?>
                        <a href="<?= BASE_URL ?>index.php?page=manage-louages" class="btn btn-secondary">Annuler</a>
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
                  <h4>Liste des louages</h4>
                </div>
                <div class="card-body">
                  <form action="<?= BASE_URL ?>index.php" method="get" class="mb-3">
                    <input type="hidden" name="page" value="manage-louages">
                    <div class="row g-2 align-items-end">
                      <div class="col-md-5 col-12">
                        <div class="form-group mb-0">
                          <label for="q" class="form-label">Rechercher un louage</label>
                          <input type="text" class="form-control" id="q" name="q" value="<?= htmlspecialchars($q ?? '') ?>" placeholder="Immatriculation, modèle ou chauffeur...">
                        </div>
                      </div>
                      <div class="col-md-3 col-12">
                        <div class="form-group mb-0">
                          <label for="statut" class="form-label">Statut</label>
                          <select class="form-select" id="statut" name="statut">
                            <option value="">Tous les statuts</option>
                            <?php foreach (['Available', 'In service', 'Unavailable'] as $st): ?>
                              <option value="<?= $st ?>" <?= (($statut ?? '') === $st) ? 'selected' : '' ?>><?= statutFr($st) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-4 col-12">
                        <button type="submit" class="btn btn-primary">Filtrer</button>
                        <a href="<?= BASE_URL ?>index.php?page=manage-louages" class="btn btn-secondary">Réinitialiser</a>
                      </div>
                    </div>
                  </form>
                  <div class="table-responsive">
                    <table class="table table-hover table-bordered">
                      <thead>
                        <tr><th>Immatriculation</th><th>Modèle</th><th>Capacité</th><th>Chauffeur</th><th>Statut</th><th>Actions</th></tr>
                      </thead>
                      <tbody>
                        <?php foreach ($rows as $row): ?>
                          <tr>
                            <td><?= htmlspecialchars($row['immatriculation']) ?></td>
                            <td><?= htmlspecialchars($row['modele']) ?></td>
                            <td><?= (int) $row['capacite'] ?></td>
                            <td><?= htmlspecialchars($row['chauffeur'] ?? '') ?></td>
                            <td><?= htmlspecialchars(statutFr($row['statut'])) ?></td>
                            <td>
                              <a href="<?= BASE_URL ?>index.php?page=manage-louages&edit=<?= (int) $row['id'] ?>" class="btn btn-sm btn-success">Modifier</a>
                              <form action="<?= BASE_URL ?>index.php?page=manage-save" method="post" class="d-inline" onsubmit="return confirm('Supprimer ce louage ?');">
                                <input type="hidden" name="entity" value="vehicle">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                              </form>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                        <?php if (empty($rows)): ?>
                          <tr><td colspan="6">Aucun louage trouvé.</td></tr>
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
