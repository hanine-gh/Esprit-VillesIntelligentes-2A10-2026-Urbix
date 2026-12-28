<!-- Main -->
<section id="main">
  <div class="container">
    <div class="row gtr-200">
      <div class="col-12">
        <section class="box">
          <h2>Détails du trajet et du louage</h2>
          <?php if ($horaire === null): ?>
            <p>Ce départ n'existe pas.</p>
            <ul class="actions">
              <li><a href="<?= BASE_URL ?>index.php?page=louage-recherche" class="button alt">Retour à la recherche</a></li>
            </ul>
          <?php else: ?>
          <p>Vérifiez les informations du trajet avant de réserver.</p>
          <h3><?= e($horaire->getTrajet()) ?></h3>
          <ul class="divided">
            <li>Station de départ : <?= e($horaire->getDepartNom()) ?>, <?= e($horaire->getDepartVille()) ?></li>
            <li>Station d'arrivée : <?= e($horaire->getArriveeNom()) ?>, <?= e($horaire->getArriveeVille()) ?></li>
            <li>Heure de départ : <?= e(dateHeure($horaire->getDepartAt())) ?></li>
            <li>Arrivée estimée : <?= e(dateHeure($horaire->getArriveeAt())) ?></li>
            <li>Prix : <?= e(prixTnd($horaire->getPrix())) ?> par passager</li>
            <li>Véhicule : <?= $horaire->getModele() ? e($horaire->getModele() . ' (' . $horaire->getImmatriculation() . ')') : 'Pas encore affecté' ?></li>
            <li>Chauffeur : <?= $horaire->getChauffeurNom() ? e($horaire->getChauffeurNom()) : 'Pas encore affecté' ?></li>
            <li>Places disponibles : <?= $horaire->getPlacesLibres() ?></li>
          </ul>
          <ul class="actions">
            <li><a href="<?= BASE_URL ?>index.php?page=louage-reservation&amp;schedule=<?= $horaire->getId() ?>" class="button">Réserver une place</a></li>
            <li><a href="<?= BASE_URL ?>index.php?page=louage-recherche" class="button alt">Retour à la recherche</a></li>
          </ul>
          <?php endif; ?>
        </section>
      </div>
    </div>
  </div>
</section>
