<!-- Main -->
<section id="main">
  <div class="container">
    <div class="row gtr-200">
      <div class="col-12">
        <section class="box">
          <h2>Louages disponibles</h2>

          <?php if (!empty($errors)): ?>
            <div class="box alt">
              <ul class="alt">
                <?php foreach ($errors as $error): ?>
                  <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php else: ?>
            <p>
              Trajets de <strong><?= htmlspecialchars($departure) ?></strong>
              vers <strong><?= htmlspecialchars($destination) ?></strong>
              le <strong><?= htmlspecialchars(date('d/m/Y', strtotime($date))) ?></strong>
              pour <strong><?= (int) $seats ?></strong> passager(s).
            </p>

            <?php if (empty($results)): ?>
              <p>Aucun louage disponible pour ce trajet à cette date. Essayez une autre date ou un autre itinéraire.</p>
            <?php else: ?>
              <div class="table-wrapper">
                <table>
                  <thead>
                    <tr>
                      <th>Départ</th>
                      <th>Arrivée estimée</th>
                      <th>Prix (TND)</th>
                      <th>Places disponibles</th>
                      <th>Véhicule</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($results as $trip): ?>
                      <tr>
                        <td><?= htmlspecialchars(date('H:i', strtotime($trip['depart_at']))) ?></td>
                        <td>
                          <?= $trip['arrivee_at'] ? htmlspecialchars(date('H:i', strtotime($trip['arrivee_at']))) : '&mdash;' ?>
                        </td>
                        <td><?= $trip['prix'] !== null ? htmlspecialchars(number_format((float) $trip['prix'], 3)) : '&mdash;' ?></td>
                        <td>
                          <?= $trip['places_disponibles'] === null ? 'Non renseigné' : (int) $trip['places_disponibles'] ?>
                        </td>
                        <td><?= $trip['vehicule'] ? htmlspecialchars($trip['vehicule']) : '&mdash;' ?></td>
                        <td>
                          <ul class="actions">
                            <li><a href="<?= BASE_URL ?>index.php?page=details&id=<?= (int) $trip['horaire_id'] ?>" class="button small">Détails</a></li>
                            <li><a href="<?= BASE_URL ?>index.php?page=reservation&id=<?= (int) $trip['horaire_id'] ?>" class="button small alt">Réserver</a></li>
                          </ul>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          <?php endif; ?>

          <ul class="actions">
            <li><a href="<?= BASE_URL ?>index.php?page=search" class="button">Nouvelle recherche</a></li>
          </ul>
        </section>
      </div>
    </div>
  </div>
</section>
