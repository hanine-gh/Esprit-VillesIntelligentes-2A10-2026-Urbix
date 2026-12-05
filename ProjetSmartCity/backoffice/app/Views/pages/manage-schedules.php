      <div class="page-heading">
        <h3>Gérer les départs et l'heure d'arrivée estimée</h3>
        <p class="text-subtitle text-muted">Définissez les heures de départ prévues et les heures d'arrivée estimées.</p>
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
                  <h4><?= $editRow ? "Modifier le départ" : 'Ajouter un départ' ?></h4>
                </div>
                <div class="card-body">
                  <form action="<?= BASE_URL ?>index.php?page=manage-save" method="post">
                    <input type="hidden" name="entity" value="schedule">
                    <input type="hidden" name="action" value="<?= $editRow ? 'edit' : 'add' ?>">
                    <?php if ($editRow): ?><input type="hidden" name="id" value="<?= (int) $editRow['id'] ?>"><?php endif; ?>
                    <?php
                      $dureeVal = '';
                      if (!empty($editRow['depart_at']) && !empty($editRow['arrivee_at'])) {
                          $diff = strtotime($editRow['arrivee_at']) - strtotime($editRow['depart_at']);
                          if ($diff > 0) { $dureeVal = round($diff / 3600, 2); }
                      }
                    ?>
                    <div class="row">
                      <div class="col-md-4 col-12">
                        <div class="form-group">
                          <label for="depart" class="form-label">Ville de départ</label>
                          <select class="form-select" id="depart" name="depart">
                            <option value="">-- Sélectionner --</option>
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
                            <option value="">-- Sélectionner --</option>
                            <?php foreach ($cities as $c): ?>
                              <option value="<?= htmlspecialchars($c['ville']) ?>" <?= (($editRow['arr'] ?? '') === $c['ville']) ? 'selected' : '' ?>><?= htmlspecialchars($c['ville']) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-4 col-12">
                        <div class="form-group">
                          <label for="louage" class="form-label">Louage (immatriculation)</label>
                          <select class="form-select" id="louage" name="vehicule_id">
                            <option value="">-- Aucun --</option>
                            <?php foreach ($vehicles as $v): ?>
                              <option value="<?= (int) $v['id'] ?>" data-chauffeur="<?= htmlspecialchars($v['chauffeur'] ?? '') ?>" <?= ((int) ($editRow['vehicule_id'] ?? 0) === (int) $v['id']) ? 'selected' : '' ?>><?= htmlspecialchars($v['immatriculation']) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-4 col-12">
                        <div class="form-group">
                          <label for="chauffeur" class="form-label">Chauffeur (detecte automatiquement)</label>
                          <input type="text" class="form-control" id="chauffeur" readonly>
                        </div>
                      </div>
                      <div class="col-md-4 col-12">
                        <div class="form-group">
                          <label for="departure" class="form-label">Heure de départ</label>
                          <input type="datetime-local" class="form-control" id="departure" name="depart_at" value="<?= !empty($editRow['depart_at']) ? htmlspecialchars(date('Y-m-d\TH:i', strtotime($editRow['depart_at']))) : '' ?>">
                        </div>
                      </div>
                      <div class="col-md-4 col-12">
                        <div class="form-group">
                          <label for="duree" class="form-label">Durée (heures)</label>
                          <input type="number" class="form-control" id="duree" name="duree" min="0.5" step="0.5" value="<?= htmlspecialchars((string) $dureeVal) ?>">
                        </div>
                      </div>
                      <div class="col-md-4 col-12">
                        <div class="form-group">
                          <label for="arrival" class="form-label">Arrivée estimée (automatique)</label>
                          <input type="text" class="form-control" id="arrival" name="arrivee_at" readonly value="<?= htmlspecialchars($editRow['arrivee_at'] ?? '') ?>">
                        </div>
                      </div>
                    </div>
                    <div class="mt-3">
                      <button type="submit" class="btn btn-primary"><?= $editRow ? "Mettre à jour le départ" : "Enregistrer le départ" ?></button>
                      <?php if ($editRow): ?>
                        <a href="<?= BASE_URL ?>index.php?page=manage-schedules" class="btn btn-secondary">Annuler</a>
                      <?php endif; ?>
                    </div>
                  </form>
                  <p class="text-muted mt-3 mb-0">Le chauffeur est détecté automatiquement depuis le louage choisi. L'heure d'arrivée est calculée automatiquement : arrivée = départ + durée.</p>
                  <script>
                  (function () {
                    var louage = document.getElementById('louage');
                    var chauffeur = document.getElementById('chauffeur');
                    var depart = document.getElementById('departure');
                    var duree = document.getElementById('duree');
                    var arrival = document.getElementById('arrival');

                    function pad(n) { return (n < 10 ? '0' : '') + n; }

                    function syncChauffeur() {
                      var opt = louage.options[louage.selectedIndex];
                      chauffeur.value = opt ? (opt.getAttribute('data-chauffeur') || '') : '';
                    }

                    function syncArrivee() {
                      if (!depart.value || !duree.value) { arrival.value = ''; return; }
                      var t = new Date(depart.value);
                      var h = parseFloat(duree.value);
                      if (isNaN(t.getTime()) || isNaN(h)) { arrival.value = ''; return; }
                      t.setMinutes(t.getMinutes() + Math.round(h * 60));
                      arrival.value = t.getFullYear() + '-' + pad(t.getMonth() + 1) + '-' + pad(t.getDate())
                                    + ' ' + pad(t.getHours()) + ':' + pad(t.getMinutes());
                    }

                    louage.addEventListener('change', syncChauffeur);
                    depart.addEventListener('change', syncArrivee);
                    duree.addEventListener('input', syncArrivee);
                    syncChauffeur();
                    syncArrivee();
                  })();
                  </script>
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
                  <h4>Liste des départs</h4>
                </div>
                <div class="card-body">
                  <form action="<?= BASE_URL ?>index.php" method="get" class="mb-3">
                    <input type="hidden" name="page" value="manage-schedules">
                    <div class="row g-2 align-items-end">
                      <div class="col-md-3 col-12">
                        <div class="form-group mb-0">
                          <label for="depart" class="form-label">Ville de départ</label>
                          <select class="form-select" id="depart" name="depart">
                            <option value="">-- Toutes --</option>
                            <?php foreach ($cities as $c): ?>
                              <option value="<?= htmlspecialchars($c['ville']) ?>" <?= (($depart ?? '') === $c['ville']) ? 'selected' : '' ?>><?= htmlspecialchars($c['ville']) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-3 col-12">
                        <div class="form-group mb-0">
                          <label for="arrivee" class="form-label">Ville d'arrivée</label>
                          <select class="form-select" id="arrivee" name="arrivee">
                            <option value="">-- Toutes --</option>
                            <?php foreach ($cities as $c): ?>
                              <option value="<?= htmlspecialchars($c['ville']) ?>" <?= (($arrivee ?? '') === $c['ville']) ? 'selected' : '' ?>><?= htmlspecialchars($c['ville']) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-3 col-12">
                        <div class="form-group mb-0">
                          <label for="date" class="form-label">Date de départ</label>
                          <input type="date" class="form-control" id="date" name="date" value="<?= htmlspecialchars($date ?? '') ?>">
                        </div>
                      </div>
                      <div class="col-md-3 col-12">
                        <button type="submit" class="btn btn-primary">Filtrer</button>
                        <a href="<?= BASE_URL ?>index.php?page=manage-schedules" class="btn btn-secondary">Réinitialiser</a>
                      </div>
                    </div>
                  </form>
                  <div class="table-responsive">
                    <table class="table table-hover table-bordered">
                      <thead>
                        <tr><th>Trajet</th><th>Louage</th><th>Chauffeur</th><th>Départ</th><th>Arrivée</th><th>Actions</th></tr>
                      </thead>
                      <tbody>
                        <?php foreach ($rows as $row): ?>
                          <tr>
                            <td><?= htmlspecialchars($row['dep'] . ' → ' . $row['arr']) ?></td>
                            <td><?= htmlspecialchars($row['immatriculation'] ?? '') ?></td>
                            <td><?= htmlspecialchars($row['chauffeur'] ?? '') ?></td>
                            <td><?= htmlspecialchars($row['depart_at'] ?? '') ?></td>
                            <td><?= htmlspecialchars($row['arrivee_at'] ?? '') ?></td>
                            <td>
                              <a href="<?= BASE_URL ?>index.php?page=manage-schedules&edit=<?= (int) $row['id'] ?>" class="btn btn-sm btn-success">Modifier</a>
                              <form action="<?= BASE_URL ?>index.php?page=manage-save" method="post" class="d-inline" onsubmit="return confirm('Supprimer ce départ ?');">
                                <input type="hidden" name="entity" value="schedule">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                              </form>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                        <?php if (empty($rows)): ?>
                          <tr><td colspan="6">Aucun départ trouvé.</td></tr>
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
