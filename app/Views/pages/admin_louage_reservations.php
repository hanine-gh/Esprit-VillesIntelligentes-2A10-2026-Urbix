      <div class="page-heading">
        <h3>Gérer les réservations</h3>
        <p class="text-subtitle text-muted">Consulter les demandes de réservation et changer leur statut. À la confirmation, le billet (PDF + QR code) est envoyé au client par e-mail.</p>
      </div>
      <div class="page-content">
        <section class="section">
          <div class="row">
            <div class="col-12">
              <div class="card">
                <div class="card-header">
                  <h4>Liste des réservations</h4>
                </div>
                <div class="card-body">
                  <?php require __DIR__ . '/../admin/partials/messages.php'; ?>
                  <div class="table-responsive">
                    <table class="table table-hover">
                      <thead>
                        <tr><th>Passager</th><th>Trajet</th><th>Places</th><th>Date</th><th>Statut</th><th>Actions</th></tr>
                      </thead>
                      <tbody>
                        <?php foreach ($reservations as $r): ?>
                        <tr>
                          <td><?= e($r->getPassager()) ?><br><small class="text-muted"><?= e($r->getTelephone()) ?></small></td>
                          <td><?= e($r->getTrajet()) ?></td><td><?= $r->getPlaces() ?></td><td><?= e(dateHeure($r->getDepartAt())) ?></td><td><?= e(statutFr($r->getStatut())) ?></td>
                          <td>
                            <?php if ($r->getStatut() === 'Confirmed'): ?>
                            <a href="<?= BASE_URL ?>index.php?page=admin-louage-billet&amp;id=<?= (int) $r->getId() ?>" class="btn btn-sm btn-light-primary" target="_blank" rel="noopener" title="Billet PDF"><i class="bi bi-ticket-perforated"></i> Billet</a>
                            <form action="<?= BASE_URL ?>index.php?page=admin-louage-billet-email" method="post" class="d-inline">
                              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                              <input type="hidden" name="id" value="<?= (int) $r->getId() ?>">
                              <button class="btn btn-sm btn-light-info" title="Renvoyer le billet au client"><i class="bi bi-envelope"></i></button>
                            </form>
                            <?php endif; ?>
                            <?php if ($r->getStatut() === 'Pending'): ?>
                            <form action="<?= BASE_URL ?>index.php?page=admin-louage-reservation-statut" method="post" class="d-inline">
                              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                              <input type="hidden" name="id" value="<?= $r->getId() ?>">
                              <input type="hidden" name="status" value="Confirmed">
                              <button class="btn btn-sm btn-success">Confirmer</button>
                            </form>
                            <?php endif; ?>
                            <?php if ($r->getStatut() !== 'Cancelled'): ?>
                            <form action="<?= BASE_URL ?>index.php?page=admin-louage-reservation-statut" method="post" class="d-inline" data-confirm="Annuler cette réservation ?">
                              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                              <input type="hidden" name="id" value="<?= $r->getId() ?>">
                              <input type="hidden" name="status" value="Cancelled">
                              <button class="btn btn-sm btn-danger">Annuler</button>
                            </form>
                            <?php endif; ?>
                          </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$reservations): ?><tr><td colspan="6">Aucune réservation pour le moment.</td></tr><?php endif; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>
      </div>
