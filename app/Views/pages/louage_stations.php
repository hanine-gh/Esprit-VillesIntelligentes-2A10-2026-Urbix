<!-- Main -->
<section id="main">
  <div class="container">
    <div class="row gtr-200">
      <div class="col-12">
        <section class="box">
          <h2>Stations de louage</h2>
          <p>Retrouvez les stations et leur emplacement.</p>
          <div class="table-wrapper">
            <table>
              <thead>
                <tr><th>Station</th><th>Ville</th><th>Adresse / emplacement</th></tr>
              </thead>
              <tbody>
                <?php foreach ($stations as $s): ?>
                <tr>
                  <td><?= e($s->getNom()) ?></td>
                  <td><?= e($s->getVille()) ?></td>
                  <td>
                    <?= $s->getAdresse() !== null ? e($s->getAdresse()) : 'Adresse à compléter' ?>
                    <?php if ($s->getLatitude() !== null && $s->getLongitude() !== null): ?>
                      (<?= e($s->getLatitude() . ', ' . $s->getLongitude()) ?>)
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <p>Les coordonnées GPS et une carte interactive pourront être ajoutées avec un service de cartographie.</p>
        </section>
      </div>
    </div>
  </div>
</section>
