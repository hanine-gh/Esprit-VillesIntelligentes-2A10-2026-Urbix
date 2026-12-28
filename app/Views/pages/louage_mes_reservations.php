<!-- Main -->
<section id="main">
  <div class="container">
    <div class="row gtr-200">
      <div class="col-12">
        <section class="box">
          <h2>Mes réservations</h2>
          <p>Vos réservations de louage, en cours et passées. Quand une réservation est confirmée, votre billet avec QR code est envoyé par e-mail et reste téléchargeable ici.</p>
          <p><a href="<?= BASE_URL ?>index.php?page=louage-reclamation"><i class="fas fa-comment-dots"></i> Un problème pendant un trajet ? Déposer une réclamation</a></p>
          <?php if ($flash): ?>
            <div class="auth-alert <?= $flash['type'] === 'success' ? 'auth-alert-success' : 'auth-alert-error' ?>"><?= e($flash['message']) ?></div>
          <?php endif; ?>
          <div class="table-wrapper">
            <table>
              <thead>
                <tr><th>Trajet</th><th>Date</th><th>Places</th><th>Statut</th><th>Action</th></tr>
              </thead>
              <tbody>
                <?php foreach ($reservations as $r): ?>
                <tr>
                  <td><?= e($r->getTrajet()) ?></td><td><?= e(dateHeure($r->getDepartAt())) ?></td><td><?= $r->getPlaces() ?></td><td><?= e(statutFr($r->getStatut())) ?></td>
                  <td>
                    <?php if ($r->getStatut() === 'Confirmed'): ?>
                    <!-- Billet électronique : PDF avec QR code, à présenter avant de monter -->
                    <ul class="actions louage-billet-actions">
                      <li><a href="<?= BASE_URL ?>index.php?page=louage-billet&amp;id=<?= (int) $r->getId() ?>" class="button small" target="_blank" rel="noopener"><i class="fas fa-ticket-alt"></i> Mon billet (PDF)</a></li>
                      <li>
                        <form action="<?= BASE_URL ?>index.php?page=louage-billet-email" method="post">
                          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                          <input type="hidden" name="id" value="<?= (int) $r->getId() ?>">
                          <button type="submit" class="button small alt"><i class="fas fa-envelope"></i> Recevoir par e-mail</button>
                        </form>
                      </li>
                    </ul>
                    <?php endif; ?>
                    <?php if (in_array($r->getStatut(), ['Pending', 'Confirmed'], true)): ?>
                    <form action="<?= BASE_URL ?>index.php?page=louage-reservation-annuler" method="post" data-confirm="Demander l'annulation de cette réservation ?">
                      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                      <input type="hidden" name="id" value="<?= $r->getId() ?>">
                      <button type="submit">Demander l'annulation</button>
                    </form>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$reservations): ?>
                <tr><td colspan="5">Aucune réservation pour le moment.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>
      </div>
    </div>
  </div>
</section>
