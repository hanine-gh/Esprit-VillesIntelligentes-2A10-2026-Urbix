<!-- Main -->
<section id="main">
  <div class="container">
    <div class="row gtr-200">
      <div class="col-12">
        <section class="box">
          <h2>Rechercher un louage</h2>
          <p>Choisissez le départ, la destination et la date du voyage.</p>
          <form action="<?= BASE_URL ?>index.php" method="get" data-validate="modules" novalidate>
            <input type="hidden" name="page" value="louage-resultats">
            <div class="row gtr-uniform">
              <div class="col-6 col-12-small">
                <label for="departure">Ville de départ</label>
                <select id="departure" name="departure" data-v-required="Choisissez une ville de départ.">
                  <option value="">Choisir le départ</option>
                  <?php foreach ($villes as $v): ?><option><?= e($v) ?></option><?php endforeach; ?>
                </select>
              </div>
              <div class="col-6 col-12-small">
                <label for="destination">Destination</label>
                <select id="destination" name="destination" data-v-required="Choisissez une destination." data-v-different="departure" data-v-different-msg="La destination doit être différente du départ.">
                  <option value="">Choisir la destination</option>
                  <?php foreach ($villes as $v): ?><option><?= e($v) ?></option><?php endforeach; ?>
                </select>
              </div>
              <div class="col-6 col-12-small">
                <label for="date">Date du voyage</label>
                <input type="date" id="date" name="date" data-v-required="Choisissez une date de voyage." data-v-date data-v-msg="Date invalide.">
              </div>
              <div class="col-6 col-12-small">
                <label for="seats">Nombre de passagers</label>
                <input type="number" id="seats" name="seats" value="1" data-v-required="Le nombre de passagers est obligatoire." data-v-int="1,8" data-v-msg="1 à 8 passagers.">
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
