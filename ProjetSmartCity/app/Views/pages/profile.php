<!-- Main -->
<section id="main">
  <div class="container">
    <div class="row gtr-200">
      <div class="col-6 col-12-medium">
        <section class="box">
          <h2>Mon profil</h2>
          <p>Consultez et mettez à jour vos informations personnelles.</p>
          <form action="#" method="post">
            <div class="row gtr-uniform">
              <div class="col-12">
                <label for="fullname">Nom complet</label>
                <input id="fullname" name="fullname" type="text">
              </div>
              <div class="col-12">
                <label for="email">Adresse e-mail</label>
                <input id="email" name="email" type="email">
              </div>
              <div class="col-12">
                <label for="phone">Téléphone</label>
                <input id="phone" name="phone" type="tel">
              </div>
              <div class="col-12">
                <ul class="actions">
                  <li><input type="submit" value="Enregistrer les modifications" class="button large" /></li>
                  <li><a href="<?= BASE_URL ?>index.php?page=login" class="button alt large">Déconnexion</a></li>
                </ul>
              </div>
            </div>
          </form>
        </section>
      </div>
    </div>
  </div>
</section>
