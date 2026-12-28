<!-- Main -->
<section id="main">
  <div class="container">
    <div class="row gtr-200">
      <div class="col-12">
        <section class="box">
          <h2>Réservez votre place</h2>
          <p>Saisissez le passager et le trajet pour demander une réservation.</p>
          <?php if ($erreurs): ?>
            <div class="auth-alert auth-alert-error"><ul><?php foreach ($erreurs as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
          <?php endif; ?>
          <form action="<?= BASE_URL ?>index.php?page=louage-reservation" method="post" data-validate="modules" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="row gtr-uniform">
              <div class="col-12">
                <label for="trip">Trajet</label>
                <select id="trip" name="trip" data-v-required="Choisissez un départ.">
                  <?php foreach ($horaires as $h): ?>
                  <option value="<?= $h->getId() ?>"<?= selected($form['trip'], $h->getId()) ?>><?= e($h->getTrajet()) ?> — <?= e(dateHeure($h->getDepartAt())) ?> (<?= $h->getPlacesLibres() ?> places restantes)</option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-6 col-12-small">
                <label for="passenger">Nom complet du passager</label>
                <input id="passenger" name="passenger" type="text" value="<?= e($form['passenger']) ?>" data-v-required="Le nom du passager est obligatoire." data-v-pattern="^\p{L}[\p{L} '.-]{1,79}$" data-v-msg="Nom complet : 2 à 80 lettres.">
              </div>
              <div class="col-6 col-12-small">
                <label for="phone">Numéro de téléphone</label>
                <input id="phone" name="phone" type="tel" value="<?= e($form['phone']) ?>" data-v-required="Le numéro de téléphone est obligatoire." data-v-pattern="^\+?[0-9 ]{8,15}$" data-v-msg="Numéro de téléphone : 8 à 15 chiffres.">
              </div>
              <div class="col-6 col-12-small">
                <label for="number-seats">Nombre de places</label>
                <input id="number-seats" name="number_seats" type="text" inputmode="numeric" value="<?= e($form['number_seats']) ?>" data-v-required="Le nombre de places est obligatoire." data-v-int="1,8" data-v-msg="Nombre de places : 1 à 8.">
              </div>
              <div class="col-12">
                <ul class="actions">
                  <li><input type="submit" value="Envoyer la demande de réservation" class="button large" /></li>
                </ul>
                <p>Votre demande sera confirmée par l'équipe Urbix.</p>
              </div>
            </div>
          </form>
        </section>
      </div>
    </div>
  </div>
</section>
