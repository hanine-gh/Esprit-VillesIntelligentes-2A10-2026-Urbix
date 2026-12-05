<!-- Main -->
<section id="main">
  <div class="container">
    <div class="row gtr-200">
      <div class="col-12">
        <section class="box">
          <h2>Déposer une réclamation</h2>
          <p>Signalez un problème rencontré lors de votre trajet. Notre équipe traitera votre demande dans les plus brefs délais.</p>

          <?php if (!empty($message)): ?>
            <p><strong><?= htmlspecialchars($message) ?></strong></p>
          <?php endif; ?>
          <?php if (!empty($error)): ?>
            <p><strong><?= htmlspecialchars($error) ?></strong></p>
          <?php endif; ?>

          <form action="<?= BASE_URL ?>index.php?page=reclamation-submit" method="post">
            <div class="row gtr-uniform">
              <div class="col-6 col-12-small">
                <label for="passager">Votre nom</label>
                <input type="text" id="passager" name="passager" value="" />
              </div>
              <div class="col-6 col-12-small">
                <label for="telephone">Votre téléphone</label>
                <input type="text" id="telephone" name="telephone" value="" />
              </div>
              <div class="col-12">
                <label for="sujet">Sujet</label>
                <input type="text" id="sujet" name="sujet" value="" />
              </div>
              <div class="col-12">
                <label for="message">Message</label>
                <textarea id="message" name="message" rows="4"></textarea>
              </div>
              <div class="col-12">
                <ul class="actions">
                  <li><input type="submit" value="Envoyer la réclamation" class="button large" /></li>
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
