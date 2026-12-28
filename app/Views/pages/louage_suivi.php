<?php
/**
 * Vue : Louage — suivi du louage (repris du module Louage de l'équipe).
 * Variables : $serie, $selection (null | départ, arrivée, progression, état...), $erreur, $prochain (LouageHoraireModel|null)
 * La carte est dessinée par louage-suivi.js (Leaflet) à partir des attributs data-* : pas de script dans la page (CSP).
 */
?>
<section id="main">
  <div class="container">
    <div class="row gtr-200">
      <div class="col-12">
        <section class="box">
          <h2>Suivez votre louage</h2>
          <p>Saisissez l'immatriculation du louage pour suivre sa progression sur la carte.
            <?php if ($prochain): ?>Votre prochain trajet (<?= e($prochain->getTrajet()) ?>, <?= e(dateHeure($prochain->getDepartAt())) ?>) est affiché par défaut.<?php endif; ?>
          </p>

          <form action="<?= BASE_URL ?>index.php" method="get" data-validate="modules" novalidate>
            <input type="hidden" name="page" value="louage-suivi">
            <div class="row gtr-uniform">
              <div class="col-8 col-12-small">
                <label for="ls-serie">Immatriculation du louage</label>
                <input type="text" id="ls-serie" name="serie" value="<?= e($serie) ?>" placeholder="Exemple : 123 TU 4567"
                       data-v-required="Saisissez l'immatriculation." data-v-pattern="^[0-9A-Za-z ]{2,20}$" data-v-msg="Lettres, chiffres et espaces (ex. 123 TU 4567).">
              </div>
              <div class="col-4 col-12-small">
                <ul class="actions"><li><input type="submit" value="Rechercher" class="button" /></li></ul>
              </div>
            </div>
          </form>

          <?php if ($erreur): ?>
            <div class="auth-alert auth-alert-error"><?= e($erreur) ?></div>
          <?php elseif ($selection === null): ?>
            <p>Aucun louage sélectionné. Saisissez une immatriculation pour lancer le suivi.</p>
          <?php else: $pct = (int) round($selection['progression'] * 100); ?>
            <ul class="divided">
              <li><strong>Trajet :</strong> <?= e($selection['departVille'] . ' → ' . $selection['arriveeVille']) ?> — <strong><?= e($selection['etat']) ?></strong></li>
              <li><strong>Véhicule :</strong> <?= e($selection['vehicule']) ?></li>
              <li><strong>Chauffeur :</strong> <?= $selection['chauffeur'] ? e($selection['chauffeur']) : 'Non assigné' ?></li>
              <li><strong>Départ prévu :</strong> <?= e($selection['departPrevu']) ?></li>
              <li><strong>Arrivée estimée :</strong> <?= $selection['arriveePrevue'] ? e($selection['arriveePrevue']) : 'Non planifiée' ?></li>
            </ul>

            <div class="louage-progression" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
              <div style="width: <?= $pct ?>%"></div>
            </div>
            <p class="louage-progression-texte">Progression : <?= $pct ?> % du trajet. Position estimée d'après l'horaire prévu, et non mesurée par GPS.</p>

            <?php if ($selection['depart'] && $selection['arrivee']): ?>
              <div id="ls-carte" class="louage-carte"
                   data-suivi="<?= e(json_encode([
                       'departVille'  => $selection['departVille'],
                       'arriveeVille' => $selection['arriveeVille'],
                       'vehicule'     => $selection['vehicule'],
                       'depart'       => $selection['depart'],
                       'arrivee'      => $selection['arrivee'],
                       'progression'  => $selection['progression'],
                   ], JSON_UNESCAPED_UNICODE)) ?>"></div>
            <?php else: ?>
              <p>Coordonnées GPS indisponibles pour ce trajet.</p>
            <?php endif; ?>
          <?php endif; ?>
        </section>
      </div>
    </div>
  </div>
</section>
