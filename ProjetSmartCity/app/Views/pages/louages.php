<!-- Main -->
<section id="main">
  <div class="container">
    <div class="row gtr-200">
      <div class="col-12">
        <section class="box">
          <h2 class="major"><span>Louages</span></h2>
          <p>Trajets disponibles et tarifs des billets.</p>

          <form action="<?= BASE_URL ?>index.php" method="get">
            <input type="hidden" name="page" value="louages" />
            <div class="row gtr-uniform">
              <div class="col-6 col-12-small">
                <label for="depart">Ville de départ</label>
                <select id="depart" name="depart">
                  <option value="">Toutes les villes</option>
                  <?php foreach ($cities as $city): ?>
                    <option value="<?= htmlspecialchars($city) ?>" <?= $city === ($depart ?? '') ? 'selected' : '' ?>><?= htmlspecialchars($city) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-6 col-12-small">
                <label for="arrivee">Ville d'arrivée</label>
                <select id="arrivee" name="arrivee">
                  <option value="">Toutes les villes</option>
                  <?php foreach ($cities as $city): ?>
                    <option value="<?= htmlspecialchars($city) ?>" <?= $city === ($arrivee ?? '') ? 'selected' : '' ?>><?= htmlspecialchars($city) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-12">
                <ul class="actions">
                  <li><input type="submit" value="Filtrer" class="button large" /></li>
                  <li><a href="<?= BASE_URL ?>index.php?page=louages" class="button alt large">Réinitialiser</a></li>
                </ul>
              </div>
            </div>
          </form>

          <?php if (empty($routes)): ?>
            <p>Aucun trajet trouvé pour ce filtre.</p>
          <?php else: ?>
            <div class="table-wrapper">
              <table>
                <thead>
                  <tr><th>Départ</th><th>Arrivée</th><th>Prix (TND)</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($routes as $r): ?>
                    <tr>
                      <td><?= htmlspecialchars($r['depart']) ?></td>
                      <td><?= htmlspecialchars($r['arrivee']) ?></td>
                      <td><?= number_format((float) $r['prix'], 3) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>

          <p>Les prix sont récupérés depuis la base de données des louages.</p>
        </section>
      </div>
    </div>
  </div>
</section>
