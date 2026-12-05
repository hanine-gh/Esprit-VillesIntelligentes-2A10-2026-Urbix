<!-- Main -->
<section id="main">
  <div class="container">
    <div class="row gtr-200">
      <div class="col-12">
        <section class="box">
          <h2>Réservez votre place</h2>
          <p>Saisissez les informations du passager et du trajet pour demander une réservation.</p>
          <form action="#" method="post">
            <div class="row gtr-uniform">
              <div class="col-12">
                <label for="trip">Trajet</label>
                <select id="trip" name="trip">
                  <option>Tunis vers Sousse</option>
                  <option>Sousse vers Monastir</option>
                  <option>Tunis vers Nabeul</option>
                </select>
              </div>
              <div class="col-6 col-12-small">
                <label for="passenger">Nom complet du passager</label>
                <input id="passenger" name="passenger" type="text" required>
              </div>
              <div class="col-6 col-12-small">
                <label for="phone">Numéro de téléphone</label>
                <input id="phone" name="phone" type="tel" required>
              </div>
              <div class="col-6 col-12-small">
                <label for="number-seats">Nombre de places</label>
                <input id="number-seats" name="number_seats" type="number" min="1" max="8" value="1" required>
              </div>
              <div class="col-12">
                <ul class="actions">
                  <li><input type="submit" value="Confirmer la demande de réservation" class="button large" /></li>
                </ul>
                <p>La confirmation de réservation et le traitement des paiements nécessitent une implémentation côté serveur.</p>
              </div>
            </div>
          </form>
        </section>
      </div>
    </div>
  </div>
</section>
