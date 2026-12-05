<!-- Main -->
<section id="main">
  <div class="container">
    <div class="row gtr-200">
      <div class="col-6 col-12-medium">
        <section class="box">
          <h2>Créer un compte</h2>
          <p>Inscrivez-vous pour rechercher et réserver des trajets en louage.</p>
          <form action="#" method="post">
            <div class="row gtr-uniform">
              <div class="col-12">
                <label for="fullname">Nom complet</label>
                <input type="text" id="fullname" name="fullname" required>
              </div>
              <div class="col-12">
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" required>
              </div>
              <div class="col-12">
                <label for="phone">Numéro de téléphone</label>
                <input type="tel" id="phone" name="phone" required>
              </div>
              <div class="col-12">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required>
              </div>
              <div class="col-12">
                <label for="confirm-password">Confirmer le mot de passe</label>
                <input type="password" id="confirm-password" name="confirm_password" required>
              </div>
              <div class="col-12">
                <ul class="actions">
                  <li><input type="submit" value="S'inscrire" class="button large" /></li>
                </ul>
                <p>Déjà inscrit ? <a href="<?= BASE_URL ?>index.php?page=login">Connexion</a>.</p>
              </div>
            </div>
          </form>
        </section>
      </div>
    </div>
  </div>
</section>
