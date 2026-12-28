<?php
/**
 * Vue : le ticket payé, avec son QR code (dessiné par ticket.js) — à montrer au chauffeur.
 * Variables : $ticket (TicketModel), $statuts, $urlQr (adresse de contrôle contenue dans le QR), $flash
 */
$utilise = $ticket->getStatut() === 'utilisee';
?>
<section id="main">
    <div class="container">
        <?php if ($flash): ?>
            <div class="auth-alert <?= $flash['type'] === 'success' ? 'auth-alert-success' : 'auth-alert-error' ?> no-print"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <article class="bus-ticket <?= $utilise ? 'is-used' : '' ?>">
            <header class="bus-ticket-head">
                <div>
                    <span class="bus-ticket-brand"><i class="fas fa-bus"></i> Urbix Bus</span>
                    <span class="bus-ticket-ref"><?= e($ticket->getReference()) ?></span>
                </div>
                <span class="bus-ticket-status"><?= e($statuts[$ticket->getStatut()] ?? '') ?></span>
            </header>

            <div class="bus-ticket-route">
                <div>
                    <small>Départ</small>
                    <strong><?= e($ticket->getPointDepart()) ?></strong>
                    <span><?= e($ticket->getHeureDepart()) ?></span>
                </div>
                <div class="bus-ticket-line">
                    <span class="trajet-code"><?= e($ticket->getTrajetCode()) ?></span>
                    <i class="fas fa-long-arrow-alt-right"></i>
                </div>
                <div class="right">
                    <small>Arrivée</small>
                    <strong><?= e($ticket->getPointArrivee()) ?></strong>
                    <span><?= e($ticket->getHeureArrivee()) ?></span>
                </div>
            </div>

            <dl class="bus-ticket-info">
                <div><dt>Date</dt><dd><?= e(date('d/m/Y', strtotime($ticket->getDateVoyage()))) ?></dd></div>
                <div><dt>Montée</dt><dd><?= e($ticket->getStationNom() ?? 'Au départ') ?><?= $ticket->getHeurePassage() ? ' · ' . e($ticket->getHeurePassage()) : '' ?></dd></div>
                <div><dt>Voyageur</dt><dd><?= e($ticket->getVoyageurPrenom() . ' ' . $ticket->getVoyageurNom()) ?></dd></div>
                <div><dt>Personnes</dt><dd><?= $ticket->getNbPersonnes() ?></dd></div>
                <div><dt>Payé</dt><dd><?= e(prixDT($ticket->getMontant())) ?><?= $ticket->getReductionPct() ? ' <span class="price-discount">−' . $ticket->getReductionPct() . ' %</span>' : '' ?></dd></div>
                <div><dt>Le</dt><dd><?= e(date('d/m/Y H:i', strtotime((string) $ticket->getPayeAt()))) ?></dd></div>
            </dl>

            <div class="bus-ticket-cut"></div>

            <!-- QR code en bas du ticket : contient l'adresse de contrôle (admin / chauffeur du trajet) -->
            <div class="bus-ticket-qr">
                <div id="ticket-qr" data-qr="<?= e($urlQr) ?>" role="img" aria-label="QR code du ticket"></div>
                <p><?= $utilise
                        ? 'Ticket utilisé le ' . e(date('d/m/Y à H:i', strtotime((string) $ticket->getUtiliseAt())))
                        : 'Présentez ce QR code au chauffeur à la montée.' ?></p>
                <small>Paiement : <?= e($ticket->getPaiementMode() === 'stripe' ? 'Stripe' : 'simulation (test)') ?> · <?= e($ticket->getPaiementRef()) ?></small>
            </div>
        </article>

        <div class="auth-actions ticket-actions no-print">
            <button type="button" id="ticket-print" class="auth-btn auth-btn-primary"><i class="fas fa-print"></i> Imprimer / PDF</button>
            <a href="<?= BASE_URL ?>index.php?page=mes-tickets" class="auth-btn auth-btn-secondary">Mes tickets</a>
        </div>
    </div>
</section>
