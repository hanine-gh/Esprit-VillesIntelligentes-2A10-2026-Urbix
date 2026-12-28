<?php
/**
 * Vue : Louage — déposer une réclamation (client connecté). Repris du module Louage de l'équipe.
 * Variables : $old (passager, telephone, sujet, message), $erreurs, $flash, $csrfToken
 */
?>
<section id="main">
  <div class="container">
    <div class="row gtr-200">
      <div class="col-12">
        <section class="box">
          <h2>Déposer une réclamation</h2>
          <p>Signalez un problème rencontré pendant votre trajet en louage. Notre équipe traitera votre demande rapidement.</p>

          <?php if ($flash): ?>
            <div class="auth-alert <?= $flash['type'] === 'success' ? 'auth-alert-success' : 'auth-alert-error' ?>"><?= e($flash['message']) ?></div>
          <?php endif; ?>
          <?php if ($erreurs): ?>
            <div class="auth-alert auth-alert-error"><ul><?php foreach ($erreurs as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
          <?php endif; ?>

          <form action="<?= BASE_URL ?>index.php?page=louage-reclamation" method="post" data-validate="modules" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="row gtr-uniform">
              <div class="col-6 col-12-small">
                <label for="lr-passager">Votre nom</label>
                <input type="text" id="lr-passager" name="passager" value="<?= e($old['passager']) ?>"
                       data-v-required="Votre nom est obligatoire." data-v-pattern="^\p{L}[\p{L} '.-]{1,79}$" data-v-msg="2 à 80 lettres.">
              </div>
              <div class="col-6 col-12-small">
                <label for="lr-telephone">Votre téléphone</label>
                <input type="text" id="lr-telephone" name="telephone" value="<?= e($old['telephone']) ?>"
                       data-v-required="Le téléphone est obligatoire." data-v-pattern="^\+?[0-9 ]{8,15}$" data-v-msg="8 à 15 chiffres.">
              </div>
              <div class="col-12">
                <label for="lr-sujet">Sujet</label>
                <input type="text" id="lr-sujet" name="sujet" value="<?= e($old['sujet']) ?>" placeholder="Exemple : retard au départ de Sousse"
                       data-v-required="Le sujet est obligatoire." data-v-pattern="^[\s\S]{3,100}$" data-v-msg="3 à 100 caractères.">
              </div>
              <div class="col-12">
                <label for="lr-message">Message</label>
                <textarea id="lr-message" name="message" rows="5"
                          data-v-required="Le message est obligatoire." data-v-pattern="^[\s\S]{10,1000}$" data-v-msg="10 à 1000 caractères."><?= e($old['message']) ?></textarea>
              </div>
              <div class="col-12">
                <ul class="actions">
                  <li><input type="submit" value="Envoyer la réclamation" class="button" /></li>
                  <li><a href="<?= BASE_URL ?>index.php?page=louage-mes-reservations" class="button alt">Mes réservations</a></li>
                </ul>
              </div>
            </div>
          </form>
        </section>
      </div>
    </div>
  </div>
</section>
