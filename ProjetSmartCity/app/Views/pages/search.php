<!-- Main -->
<section id="main">
  <div class="container">
    <div class="row gtr-200">
      <div class="col-12">
        <section class="box">
          <h2>Rechercher un louage</h2>
          <p>Choisissez votre départ, votre destination et votre date de voyage.</p>
          <form action="<?= BASE_URL ?>index.php" method="get">
            <input type="hidden" name="page" value="results" />
            <div class="row gtr-uniform">
              <div class="col-6 col-12-small">
                <label for="departure">Ville de départ</label>
                <select id="departure" name="departure">
                  <option value="">Sélectionner le départ</option>
                  <?php foreach ($cities as $city): ?>
                    <option value="<?= htmlspecialchars($city) ?>" <?= $city === $departure ? 'selected' : '' ?>><?= htmlspecialchars($city) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-6 col-12-small">
                <label for="destination">Destination</label>
                <select id="destination" name="destination">
                  <option value="">Sélectionner la destination</option>
                  <?php foreach ($cities as $city): ?>
                    <option value="<?= htmlspecialchars($city) ?>" <?= $city === $destination ? 'selected' : '' ?>><?= htmlspecialchars($city) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-6 col-12-small">
                <label for="date">Date de voyage</label>
                <input type="date" id="date" name="date" value="<?= htmlspecialchars($date) ?>">
              </div>
              <div class="col-6 col-12-small">
                <label for="seats">Nombre de passagers</label>
                <input type="number" id="seats" name="seats" min="1" max="8" value="<?= (int) $seats ?>">
              </div>
              <div class="col-12">
                <ul class="actions">
                  <li><input type="submit" value="Rechercher" class="button large" /></li>
                  <li><input type="reset" value="Réinitialiser" class="button alt large" /></li>
                </ul>
              </div>
            </div>
          </form>
        </section>
      </div>
    </div>
  </div>
</section>
