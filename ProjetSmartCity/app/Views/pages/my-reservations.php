<!-- Main -->
<section id="main">
  <div class="container">
    <div class="row gtr-200">
      <div class="col-12">
        <section class="box">
          <h2>Mes réservations</h2>
          <p>Consultez vos réservations de louage actuelles et passées.</p>

          <?php if (!empty($message)): ?>
            <p><strong><?= htmlspecialchars($message) ?></strong></p>
          <?php endif; ?>

          <?php if (empty($reservations)): ?>
            <p>Aucune réservation trouvée.</p>
          <?php else: ?>
            <div class="table-wrapper">
              <table>
                <thead>
                  <tr><th>Trajet</th><th>Date</th><th>Places</th><th>Statut</th><th>Action</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($reservations as $r): ?>
                    <tr>
                      <td><?= htmlspecialchars($r['depart'] . ' vers ' . $r['arrivee']) ?></td>
                      <td><?= htmlspecialchars(date('Y-m-d H:i', strtotime($r['depart_at']))) ?></td>
                      <td><?= (int) $r['places'] ?></td>
                      <td><?= htmlspecialchars(statutFr($r['statut'])) ?></td>
                      <td>
                        <?php if (in_array($r['statut'], ['Pending', 'Confirmed'], true)): ?>
                          <form action="<?= BASE_URL ?>index.php?page=reservation-cancel" method="post" style="display:inline">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>" />
                            <button type="submit">Demander l'annulation</button>
                          </form>
                        <?php endif; ?>
                        <form action="<?= BASE_URL ?>index.php?page=reservation-delete" method="post" style="display:inline"
                              onsubmit="return confirm('Supprimer cette réservation ?');">
                          <input type="hidden" name="id" value="<?= (int) $r['id'] ?>" />
                          <button type="submit">Supprimer</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      </div>
    </div>
  </div>
</section>
