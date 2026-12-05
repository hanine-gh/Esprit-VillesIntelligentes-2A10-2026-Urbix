<div id="auth">
  <div class="row h-100">
    <div class="col-lg-5 col-12">
      <div id="auth-left">
        <div class="auth-logo">
          <a href="index.php?page=dashboard"><img src="data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 33 34'%3e%3cpath d='M3 27.472c0 4.409 6.18 5.552 13.5 5.552 7.281 0 13.5-1.103 13.5-5.513s-6.179-5.552-13.5-5.552c-7.281 0-13.5 1.103-13.5 5.513z' fill='%23435ebe'/%3e%3ccircle cx='16.5' cy='8.8' r='8.8' fill='%2341bbdd'/%3e%3c/svg%3e" alt="Urbix" width="40"></a>
        </div>
        <h1 class="auth-title">Connexion administrateur.</h1>
        <p class="auth-subtitle mb-5">Connectez-vous avec un compte administrateur autorisé.</p>
        <?php
        $loginError = $_SESSION['login_error'] ?? '';
        $loginEmail = $_SESSION['login_old_email'] ?? '';
        unset($_SESSION['login_error'], $_SESSION['login_old_email']);
        ?>
        <?php if ($loginError !== ''): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($loginError) ?></div>
        <?php endif; ?>
        <form action="index.php?page=login-submit" method="post">
          <div class="form-group position-relative has-icon-left mb-4">
            <input type="text" class="form-control form-control-xl" id="email" name="email" placeholder="Adresse e-mail administrateur" value="<?= htmlspecialchars($loginEmail) ?>">
            <div class="form-control-icon"><i class="bi bi-person"></i></div>
          </div>
          <div class="form-group position-relative has-icon-left mb-4">
            <input type="password" class="form-control form-control-xl" id="password" name="password" placeholder="Mot de passe">
            <div class="form-control-icon"><i class="bi bi-shield-lock"></i></div>
          </div>
          <button class="btn btn-primary btn-block btn-lg shadow-lg mt-5" type="submit">Connexion</button>
        </form>
        <div class="text-center mt-5 text-lg fs-4">
          <p class="text-gray-600">Retour au site public ? <a href="<?= FRONT_URL ?>index.php?page=home" class="font-bold">Urbix</a>.</p>
        </div>
      </div>
    </div>
    <div class="col-lg-7 col-12">
      <div id="auth-right"></div>
    </div>
  </div>
</div>
