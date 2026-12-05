<!-- Main -->
<section id="main">
  <div class="container">
    <div class="row gtr-200">
      <div class="col-6 col-12-medium">
        <section class="box">
          <h2>Connectez-vous à votre compte</h2>
          <p>Saisissez les informations de votre compte pour accéder à vos trajets.</p>
          <form action="#" method="post">
            <div class="row gtr-uniform">
              <div class="col-12">
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" required>
              </div>
              <div class="col-12">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required>
              </div>
              <div class="col-12">
                <ul class="actions">
                  <li><input type="submit" value="Connexion" class="button large" /></li>
                </ul>
                <p>Vous n'avez pas de compte ? <a href="<?= BASE_URL ?>index.php?page=register">Créer un compte</a>.</p>
              </div>
            </div>
          </form>
        </section>
      </div>
    </div>
  </div>
</section>
