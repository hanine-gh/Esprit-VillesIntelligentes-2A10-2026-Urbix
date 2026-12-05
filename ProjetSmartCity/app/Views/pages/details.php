<!-- Main -->
<section id="main">
  <div class="container">
    <div class="row gtr-200">
      <div class="col-12">
        <section class="box">
          <h2>Détails du trajet et du louage</h2>

          <?php if (!$trip): ?>
            <p>Trajet introuvable. Veuillez relancer une recherche.</p>
            <ul class="actions">
              <li><a href="<?= BASE_URL ?>index.php?page=search" class="button">Nouvelle recherche</a></li>
            </ul>
          <?php else: ?>
            <p>Vérifiez les informations du trajet avant de faire une réservation.</p>
            <h3><?= htmlspecialchars($trip['depart']) ?> vers <?= htmlspecialchars($trip['arrivee']) ?></h3>
            <ul class="divided">
              <li>Station de départ : <?= htmlspecialchars($trip['depart_station']) ?><?= $trip['depart_adresse'] ? ', ' . htmlspecialchars($trip['depart_adresse']) : '' ?></li>
              <li>Station d'arrivée : <?= htmlspecialchars($trip['arrivee_station']) ?></li>
              <li>Date : <?= htmlspecialchars(date('d/m/Y', strtotime($trip['depart_at']))) ?></li>
              <li>Heure de départ : <?= htmlspecialchars(date('H:i', strtotime($trip['depart_at']))) ?></li>
              <li>Arrivée estimée : <?= $trip['arrivee_at'] ? htmlspecialchars(date('H:i', strtotime($trip['arrivee_at']))) : 'Non renseignée' ?></li>
              <li>Prix : <?= $trip['prix'] !== null ? htmlspecialchars(number_format((float) $trip['prix'], 3)) . ' TND par passager' : 'Non renseigné' ?></li>
              <li>Places disponibles : <?= $placesDisponibles === null ? 'Non renseigné' : (int) $placesDisponibles ?></li>
              <li>Véhicule : <?= $trip['vehicule'] ? htmlspecialchars($trip['vehicule']) : 'Non renseigné' ?><?= $trip['immatriculation'] ? ' (' . htmlspecialchars($trip['immatriculation']) . ')' : '' ?></li>
              <li>Chauffeur : <?= $trip['chauffeur'] ? htmlspecialchars($trip['chauffeur']) : 'Non renseigné' ?></li>
            </ul>
            <ul class="actions">
              <li><a href="<?= BASE_URL ?>index.php?page=reservation&id=<?= (int) $trip['horaire_id'] ?>" class="button">Réserver une place</a></li>
              <li><a href="<?= BASE_URL ?>index.php?page=search" class="button alt">Nouvelle recherche</a></li>
            </ul>
          <?php endif; ?>
        </section>
      </div>
    </div>
  </div>
</section>
