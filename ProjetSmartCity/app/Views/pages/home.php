<!-- Banner -->
<section id="banner">
  <div class="content">
    <h2>Bienvenue sur Urbix</h2>
    <p>Trouvez un taxi partagé, consultez les informations du trajet et réservez votre place.</p>
    <a href="<?= BASE_URL ?>index.php?page=search" class="button scrolly">Rechercher un louage</a>
    <a href="<?= BACKOFFICE_URL ?>index.php?page=login" class="button alt">Espace Admin</a>
  </div>
</section>

<!-- Main -->
<section id="main">
  <div class="container">
    <div class="row gtr-200">
      <div class="col-12">

        <!-- Highlight -->
        <section class="box highlight">
          <ul class="special">
            <li><a href="<?= BASE_URL ?>index.php?page=search" class="icon solid fa-search"><span class="label">Rechercher</span></a></li>
            <li><a href="<?= BASE_URL ?>index.php?page=stations" class="icon solid fa-map-marker-alt"><span class="label">Stations</span></a></li>
            <li><a href="<?= BASE_URL ?>index.php?page=tracking" class="icon solid fa-location-arrow"><span class="label">Suivi</span></a></li>
            <li><a href="<?= BASE_URL ?>index.php?page=my-reservations" class="icon solid fa-ticket-alt"><span class="label">Réservations</span></a></li>
          </ul>
          <header>
            <h2>Que souhaitez-vous faire ?</h2>
            <p>Tout ce dont vous avez besoin pour voyager avec Urbix</p>
          </header>
          <p>
            Urbix est le module de taxi partagé de la plateforme Smart City. Recherchez des trajets entre
            les villes tunisiennes, localisez les stations de louage, réservez votre place et suivez votre véhicule.
          </p>
        </section>

      </div>
      <div class="col-12">

        <!-- Features -->
        <section class="box features">
          <h2 class="major"><span>Services populaires</span></h2>
          <div>
            <div class="row">
              <div class="col-3 col-6-medium col-12-small">
                <section class="box feature">
                  <a href="<?= BASE_URL ?>index.php?page=search" class="image featured"><img src="<?= ASSETS_URL ?>images/pic01.jpg" alt="" /></a>
                  <h3><a href="<?= BASE_URL ?>index.php?page=search">Rechercher un louage</a></h3>
                  <p>Choisissez votre départ, votre destination et votre date pour trouver un véhicule disponible.</p>
                </section>
              </div>
              <div class="col-3 col-6-medium col-12-small">
                <section class="box feature">
                  <a href="<?= BASE_URL ?>index.php?page=stations" class="image featured"><img src="<?= ASSETS_URL ?>images/pic02.jpg" alt="" /></a>
                  <h3><a href="<?= BASE_URL ?>index.php?page=stations">Trouver une station</a></h3>
                  <p>Parcourez les stations de louage et leurs emplacements à travers la Tunisie.</p>
                </section>
              </div>
              <div class="col-3 col-6-medium col-12-small">
                <section class="box feature">
                  <a href="<?= BASE_URL ?>index.php?page=tracking" class="image featured"><img src="<?= ASSETS_URL ?>images/pic03.jpg" alt="" /></a>
                  <h3><a href="<?= BASE_URL ?>index.php?page=tracking">Suivre un louage</a></h3>
                  <p>Suivez la position et l'arrivée estimée de votre véhicule.</p>
                </section>
              </div>
              <div class="col-3 col-6-medium col-12-small">
                <section class="box feature">
                  <a href="<?= BASE_URL ?>index.php?page=my-reservations" class="image featured"><img src="<?= ASSETS_URL ?>images/pic04.jpg" alt="" /></a>
                  <h3><a href="<?= BASE_URL ?>index.php?page=my-reservations">Mes réservations</a></h3>
                  <p>Consultez vos réservations de louage actuelles et passées.</p>
                </section>
              </div>
            </div>
          </div>
        </section>

      </div>
      <div class="col-12">

        <!-- Popular destinations -->
        <section class="box">
          <h2 class="major"><span>Destinations populaires</span></h2>
          <ul class="divided">
            <li><a href="<?= BASE_URL ?>index.php?page=search">Tunis vers Sousse</a></li>
            <li><a href="<?= BASE_URL ?>index.php?page=search">Sousse vers Monastir</a></li>
            <li><a href="<?= BASE_URL ?>index.php?page=search">Tunis vers Nabeul</a></li>
          </ul>
        </section>

      </div>
    </div>
  </div>
</section>
