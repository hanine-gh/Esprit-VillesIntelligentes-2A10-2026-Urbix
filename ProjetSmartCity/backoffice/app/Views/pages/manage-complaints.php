      <div class="page-heading">
        <h3>Gérer les réclamations</h3>
        <p class="text-subtitle text-muted">Consultez les réclamations déposées par les passagers (l'ajout se fait côté client).</p>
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
                  <h4>Liste des réclamations</h4>
                </div>
                <div class="card-body">
                  <form action="<?= BASE_URL ?>index.php" method="get" class="mb-3">
                    <input type="hidden" name="page" value="manage-complaints">
                    <div class="row g-2 align-items-end">
                      <div class="col-md-5 col-12">
                        <div class="form-group mb-0">
                          <label for="q" class="form-label">Rechercher une réclamation</label>
                          <input type="text" class="form-control" id="q" name="q" value="<?= htmlspecialchars($q ?? '') ?>" placeholder="Passager, sujet ou message...">
                        </div>
                      </div>
                      <div class="col-md-3 col-12">
                        <div class="form-group mb-0">
                          <label for="statut" class="form-label">Statut</label>
                          <select class="form-select" id="statut" name="statut">
                            <option value="">Tous les statuts</option>
                            <?php foreach (['Open', 'Resolved'] as $st): ?>
                              <option value="<?= $st ?>" <?= (($statut ?? '') === $st) ? 'selected' : '' ?>><?= statutFr($st) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-4 col-12">
                        <button type="submit" class="btn btn-primary">Filtrer</button>
                        <a href="<?= BASE_URL ?>index.php?page=manage-complaints" class="btn btn-secondary">Réinitialiser</a>
                      </div>
                    </div>
                  </form>
                  <div class="table-responsive">
                    <table class="table table-hover table-bordered">
                      <thead>
                        <tr><th>Passager</th><th>Téléphone</th><th>Sujet</th><th>Message</th><th>Statut</th><th>Actions</th></tr>
                      </thead>
                      <tbody>
                        <?php foreach ($rows as $row): ?>
                          <tr>
                            <td><?= htmlspecialchars($row['passager']) ?></td>
                            <td><?= htmlspecialchars($row['telephone']) ?></td>
                            <td><?= htmlspecialchars($row['sujet']) ?></td>
                            <td><?= htmlspecialchars($row['message']) ?></td>
                            <td><?= htmlspecialchars(statutFr($row['statut'])) ?></td>
                            <td>
                              <form action="<?= BASE_URL ?>index.php?page=manage-save" method="post" class="d-inline-flex align-items-center gap-1">
                                <input type="hidden" name="entity" value="complaint">
                                <input type="hidden" name="action" value="status">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <select name="statut" class="form-select form-select-sm" style="width:auto">
                                  <?php foreach (['Open', 'Resolved'] as $st): ?>
                                    <option value="<?= $st ?>" <?= ($row['statut'] === $st) ? 'selected' : '' ?>><?= statutFr($st) ?></option>
                                  <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-sm btn-primary">Valider</button>
                              </form>
                              <form action="<?= BASE_URL ?>index.php?page=manage-save" method="post" class="d-inline" onsubmit="return confirm('Supprimer cette réclamation ?');">
                                <input type="hidden" name="entity" value="complaint">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                              </form>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                        <?php if (empty($rows)): ?>
                          <tr><td colspan="6">Aucune réclamation trouvée.</td></tr>
                        <?php endif; ?>
                      </tbody>
                    </table>
                  </div>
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
                  <h4>Envoyer une notification</h4>
                </div>
                <div class="card-body">
                  <form action="<?= BASE_URL ?>index.php?page=manage-save" method="post">
                    <input type="hidden" name="entity" value="notification">
                    <input type="hidden" name="action" value="add">
                    <div class="form-group">
                      <label for="notification" class="form-label">Message</label>
                      <textarea class="form-control" id="notification" name="message" rows="4"></textarea>
                    </div>
                    <div class="mt-3">
                      <button type="submit" class="btn btn-primary">Envoyer la notification</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          </div>
        </section>
      </div>
