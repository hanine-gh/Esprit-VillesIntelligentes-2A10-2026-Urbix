      <div class="page-heading">
        <h3>Gérer les réservations</h3>
        <p class="text-subtitle text-muted">Consultez les demandes de réservation des passagers et mettez à jour leur statut.</p>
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
                  <h4><?= $editRow ? 'Mettre à jour le statut de la réservation' : 'Liste des réservations' ?></h4>
                </div>
                <div class="card-body">
                  <?php if ($editRow): ?>
                    <form action="<?= BASE_URL ?>index.php?page=manage-save" method="post" class="mb-3">
                      <input type="hidden" name="entity" value="reservation">
                      <input type="hidden" name="action" value="edit">
                      <input type="hidden" name="id" value="<?= (int) $editRow['id'] ?>">
                      <div class="row align-items-end">
                        <div class="col-md-6 col-12">
                          <div class="form-group mb-0">
                            <label for="status" class="form-label">Statut</label>
                            <select class="form-select" id="status" name="statut">
                              <?php foreach (['Pending', 'Confirmed', 'Cancellation requested', 'Cancelled'] as $st): ?>
                                <option value="<?= $st ?>" <?= (($editRow['statut'] ?? '') === $st) ? 'selected' : '' ?>><?= statutFr($st) ?></option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                        </div>
                        <div class="col-md-6 col-12">
                          <button type="submit" class="btn btn-primary">Mettre à jour le statut</button>
                          <a href="<?= BASE_URL ?>index.php?page=manage-reservations" class="btn btn-secondary">Annuler</a>
                        </div>
                      </div>
                    </form>
                  <?php endif; ?>

                  <form action="<?= BASE_URL ?>index.php" method="get" class="mb-3">
                    <input type="hidden" name="page" value="manage-reservations">
                    <div class="row g-2 align-items-end">
                      <div class="col-md-5 col-12">
                        <div class="form-group mb-0">
                          <label for="q" class="form-label">Rechercher une réservation</label>
                          <input type="text" class="form-control" id="q" name="q" value="<?= htmlspecialchars($q ?? '') ?>" placeholder="Passager ou ville...">
                        </div>
                      </div>
                      <div class="col-md-3 col-12">
                        <div class="form-group mb-0">
                          <label for="statut" class="form-label">Statut</label>
                          <select class="form-select" id="statut" name="statut">
                            <option value="">Tous les statuts</option>
                            <?php foreach (['Pending', 'Confirmed', 'Cancellation requested', 'Cancelled'] as $st): ?>
                              <option value="<?= $st ?>" <?= (($statut ?? '') === $st) ? 'selected' : '' ?>><?= statutFr($st) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-4 col-12">
                        <button type="submit" class="btn btn-primary">Filtrer</button>
                        <a href="<?= BASE_URL ?>index.php?page=manage-reservations" class="btn btn-secondary">Réinitialiser</a>
                      </div>
                    </div>
                  </form>

                  <div class="table-responsive">
                    <table class="table table-hover table-bordered">
                      <thead>
                        <tr><th>Passager</th><th>Trajet</th><th>Places</th><th>Date</th><th>Statut</th><th>Actions</th></tr>
                      </thead>
                      <tbody>
                        <?php foreach ($rows as $row): ?>
                          <tr>
                            <td><?= htmlspecialchars($row['passager']) ?></td>
                            <td><?= htmlspecialchars($row['dep'] . ' → ' . $row['arr']) ?></td>
                            <td><?= (int) $row['places'] ?></td>
                            <td><?= htmlspecialchars($row['depart_at'] ?? '') ?></td>
                            <td><?= htmlspecialchars(statutFr($row['statut'])) ?></td>
                            <td>
                              <a href="<?= BASE_URL ?>index.php?page=manage-reservations&edit=<?= (int) $row['id'] ?>" class="btn btn-sm btn-success">Modifier</a>
                              <form action="<?= BASE_URL ?>index.php?page=manage-save" method="post" class="d-inline" onsubmit="return confirm('Supprimer cette réservation ?');">
                                <input type="hidden" name="entity" value="reservation">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                              </form>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                        <?php if (empty($rows)): ?>
                          <tr><td colspan="6">Aucune réservation trouvée.</td></tr>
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
