<?php
/**
 * Vue : tickets vendus en ligne (backoffice, template Mazer).
 * Variables : $tickets (TicketModel[]), $statuts, $statut, $date, $stats
 */
$badge = ['en_attente_email' => 'bg-light-secondary text-secondary', 'en_attente_paiement' => 'bg-light-warning text-warning',
          'payee' => 'bg-light-success text-success', 'utilisee' => 'bg-light-info text-info', 'annulee' => 'bg-light-danger text-danger'];
?>
<div class="page-heading">
    <h3><i class="bi bi-ticket-perforated-fill text-primary"></i> Tickets</h3>
    <p class="text-subtitle text-muted mb-0">Tickets achetés en ligne : vérification e-mail, paiement et QR code.</p>
</div>

<div class="page-content">
    <section class="row">
        <?php foreach ([
            ['Tickets vendus', (int) $stats['vendus'], 'bi-ticket-perforated', 'primary'],
            ['Recette', prixDT($stats['recette']), 'bi-cash-coin', 'success'],
            ['Voyageurs', (int) $stats['voyageurs'], 'bi-people-fill', 'info'],
            ['Embarqués', (int) $stats['utilises'], 'bi-qr-code-scan', 'warning'],
        ] as [$label, $valeur, $icon, $color]): ?>
            <div class="col-6 col-lg-3">
                <div class="card">
                    <div class="card-body py-3 d-flex align-items-center gap-3">
                        <span class="btn btn-light-<?= $color ?> rounded-circle"><i class="bi <?= $icon ?>"></i></span>
                        <div><h6 class="text-muted mb-0"><?= e($label) ?></h6><h4 class="mb-0"><?= e((string) $valeur) ?></h4></div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <!-- Scanner le QR code d'un ticket (caméra ou photo) : ticket-scanner.js -->
    <section class="section">
        <div class="card">
            <div class="card-body" id="scan-ticket" data-url="<?= BASE_URL ?>index.php?page=ticket-controle&amp;code=">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" id="scan-ouvrir" class="btn btn-primary"><i class="bi bi-qr-code-scan"></i> Scanner le QR code</button>
                    <button type="button" id="scan-arreter" class="btn btn-light-secondary" hidden><i class="bi bi-stop-circle"></i> Arrêter la caméra</button>
                    <label for="scan-photo" class="btn btn-light-primary mb-0"><i class="bi bi-image"></i> Choisir une photo</label>
                    <input type="file" id="scan-photo" accept="image/*" hidden>
                    <span class="text-muted small">Le ticket s'ouvre directement pour valider l'embarquement.</span>
                </div>
                <video id="scan-camera" class="mt-3" style="width:100%;max-width:480px;border-radius:8px" playsinline muted hidden></video>
                <p id="scan-info" class="text-muted mt-2 mb-0" role="status"></p>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="card">
            <div class="card-header">
                <form method="get" action="<?= BASE_URL ?>index.php" class="row g-2 align-items-center">
                    <input type="hidden" name="page" value="admin-tickets">
                    <div class="col-12 col-md-4">
                        <select name="statut" class="form-select">
                            <option value="">Tous les statuts</option>
                            <?php foreach ($statuts as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= $statut === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-4"><input type="date" name="date" class="form-control" value="<?= e($date) ?>"></div>
                    <div class="col-12 col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-light-primary flex-fill"><i class="bi bi-funnel-fill"></i> Filtrer</button>
                        <?php if ($statut !== '' || $date !== ''): ?>
                            <a href="<?= BASE_URL ?>index.php?page=admin-tickets" class="btn btn-light-secondary" title="Effacer"><i class="bi bi-x-lg"></i></a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            <div class="card-body">
                <?php if (empty($tickets)): ?>
                    <p class="text-muted text-center my-4">Aucun ticket.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead><tr><th>Ticket</th><th>Voyageur</th><th>Trajet</th><th>Voyage</th><th>Montant</th><th>Paiement</th><th>Statut</th><th></th></tr></thead>
                            <tbody>
                            <?php foreach ($tickets as $t): ?>
                                <tr>
                                    <td><strong><?= e($t->getReference()) ?></strong><?= $t->getDemandeId() ? '<br><small class="text-muted"><i class="bi bi-hand-index"></i> demande de STOP</small>' : '' ?></td>
                                    <td><?= e($t->getVoyageurPrenom() . ' ' . $t->getVoyageurNom()) ?><br><small class="text-muted"><?= e($t->getVoyageurEmail()) ?></small></td>
                                    <td><span class="badge bg-primary"><?= e($t->getTrajetCode()) ?></span><br><small><?= e($t->getStationNom() ?? 'Au départ') ?></small></td>
                                    <td class="text-nowrap"><?= e(date('d/m/Y', strtotime($t->getDateVoyage()))) ?><br><small class="text-muted"><?= $t->getNbPersonnes() ?> pers.</small></td>
                                    <td class="text-nowrap"><?= e(prixDT($t->getMontant())) ?><?= $t->getReductionPct() ? '<br><span class="badge bg-light-success text-success">fidélité −' . $t->getReductionPct() . ' %</span>' : '' ?></td>
                                    <td><small><?= $t->getPaiementMode() ? e(ucfirst($t->getPaiementMode())) . '<br>' . e($t->getPaiementRef()) : '—' ?></small></td>
                                    <td><span class="badge <?= $badge[$t->getStatut()] ?? '' ?>"><?= e($statuts[$t->getStatut()] ?? '') ?></span></td>
                                    <td>
                                        <?php if (in_array($t->getStatut(), ['payee', 'utilisee'], true)): ?>
                                            <a href="<?= BASE_URL ?>index.php?page=ticket-controle&amp;code=<?= e($t->getCodeControle()) ?>" class="btn btn-sm btn-light-primary" title="Contrôler"><i class="bi bi-qr-code-scan"></i></a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
