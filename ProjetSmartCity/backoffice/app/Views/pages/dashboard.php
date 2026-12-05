      <div class="page-heading">
        <h3>Tableau de bord d'administration</h3>
        <p class="text-subtitle text-muted">Aperçu du service de louage.</p>
      </div>
      <div class="page-content">
        <section class="row">
          <div class="col-6 col-lg-3 col-md-6">
            <div class="card">
              <div class="card-body px-4 py-4-5">
                <div class="row">
                  <div class="col-md-4 col-lg-12 col-xl-12 col-xxl-5 d-flex justify-content-start">
                    <div class="stats-icon purple mb-2"><i class="iconly-boldShow"></i></div>
                  </div>
                  <div class="col-md-8 col-lg-12 col-xl-12 col-xxl-7">
                    <h6 class="text-muted font-semibold">Louages enregistrés</h6>
                    <h6 class="font-extrabold mb-0"><?= (int) ($stats['vehicules'] ?? 0) ?></h6>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-6 col-lg-3 col-md-6">
            <div class="card">
              <div class="card-body px-4 py-4-5">
                <div class="row">
                  <div class="col-md-4 col-lg-12 col-xl-12 col-xxl-5 d-flex justify-content-start">
                    <div class="stats-icon blue mb-2"><i class="iconly-boldProfile"></i></div>
                  </div>
                  <div class="col-md-8 col-lg-12 col-xl-12 col-xxl-7">
                    <h6 class="text-muted font-semibold">Chauffeurs</h6>
                    <h6 class="font-extrabold mb-0"><?= (int) ($stats['chauffeurs'] ?? 0) ?></h6>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-6 col-lg-3 col-md-6">
            <div class="card">
              <div class="card-body px-4 py-4-5">
                <div class="row">
                  <div class="col-md-4 col-lg-12 col-xl-12 col-xxl-5 d-flex justify-content-start">
                    <div class="stats-icon green mb-2"><i class="iconly-boldAdd-User"></i></div>
                  </div>
                  <div class="col-md-8 col-lg-12 col-xl-12 col-xxl-7">
                    <h6 class="text-muted font-semibold">Réservations</h6>
                    <h6 class="font-extrabold mb-0"><?= (int) ($stats['reservations'] ?? 0) ?></h6>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-6 col-lg-3 col-md-6">
            <div class="card">
              <div class="card-body px-4 py-4-5">
                <div class="row">
                  <div class="col-md-4 col-lg-12 col-xl-12 col-xxl-5 d-flex justify-content-start">
                    <div class="stats-icon red mb-2"><i class="iconly-boldBookmark"></i></div>
                  </div>
                  <div class="col-md-8 col-lg-12 col-xl-12 col-xxl-7">
                    <h6 class="text-muted font-semibold">Stations</h6>
                    <h6 class="font-extrabold mb-0"><?= (int) ($stats['stations'] ?? 0) ?></h6>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>

        <section class="section">
          <div class="row">
            <div class="col-12">
              <div class="card">
                <div class="card-header">
                  <h4>Liens de gestion rapides</h4>
                </div>
                <div class="card-body">
                  <div class="row">
                    <div class="col-md-3 col-6 mb-3"><a href="<?= BASE_URL ?>index.php?page=manage-louages" class="btn btn-outline-primary w-100">Gérer les louages</a></div>
                    <div class="col-md-3 col-6 mb-3"><a href="<?= BASE_URL ?>index.php?page=manage-drivers" class="btn btn-outline-primary w-100">Gérer les chauffeurs</a></div>
                    <div class="col-md-3 col-6 mb-3"><a href="<?= BASE_URL ?>index.php?page=manage-stations" class="btn btn-outline-primary w-100">Gérer les stations</a></div>
                    <div class="col-md-3 col-6 mb-3"><a href="<?= BASE_URL ?>index.php?page=manage-routes" class="btn btn-outline-primary w-100">Gérer les trajets</a></div>
                    <div class="col-md-3 col-6 mb-3"><a href="<?= BASE_URL ?>index.php?page=manage-schedules" class="btn btn-outline-primary w-100">Gérer les départs</a></div>
                    <div class="col-md-3 col-6 mb-3"><a href="<?= BASE_URL ?>index.php?page=manage-reservations" class="btn btn-outline-primary w-100">Gérer les réservations</a></div>
                    <div class="col-md-3 col-6 mb-3"><a href="<?= BASE_URL ?>index.php?page=manage-prices" class="btn btn-outline-primary w-100">Gérer les prix</a></div>
                    <div class="col-md-3 col-6 mb-3"><a href="<?= BASE_URL ?>index.php?page=manage-complaints" class="btn btn-outline-primary w-100">Gérer les réclamations</a></div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>
      </div>
