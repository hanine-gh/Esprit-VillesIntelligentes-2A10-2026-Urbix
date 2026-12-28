<?php
/**
 * Vue : contrôle d'un ticket (page ouverte en scannant le QR code) — admin ou chauffeur du trajet.
 * Variables : $ticket (TicketModel), $role, $verdict [classe, titre, détail, peutValider], $statuts, $flash, $csrfToken
 */
[$classe, $titre, $detail, $peutValider] = $verdict;
$icone = ['ok' => 'fa-check-circle', 'attente' => 'fa-clock', 'refus' => 'fa-times-circle'][$classe];
?>
<section id="main">
    <div class="container">
        <div class="auth-card ticket-card">
            <?php if ($flash): ?>
                <div class="auth-alert <?= $flash['type'] === 'success' ? 'auth-alert-success' : 'auth-alert-error' ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>

            <div class="control-verdict verdict-<?= e($classe) ?>">
                <i class="fas <?= $icone ?>"></i>
                <div>
                    <strong><?= e($titre) ?></strong>
                    <span><?= e($detail) ?></span>
                </div>
            </div>

            <dl class="control-info">
                <div><dt>Ticket</dt><dd><?= e($ticket->getReference()) ?></dd></div>
                <div><dt>Voyageur</dt><dd><?= e($ticket->getVoyageurPrenom() . ' ' . $ticket->getVoyageurNom()) ?></dd></div>
                <div><dt>Ligne</dt><dd><?= e($ticket->getTrajetCode()) ?> — <?= e($ticket->getPointDepart()) ?> → <?= e($ticket->getPointArrivee()) ?></dd></div>
                <div><dt>Date</dt><dd><?= e(date('d/m/Y', strtotime($ticket->getDateVoyage()))) ?> · <?= e($ticket->getHeureDepart()) ?> – <?= e($ticket->getHeureArrivee()) ?></dd></div>
                <div><dt>Montée</dt><dd><?= e($ticket->getStationNom() ?? 'Au départ') ?><?= $ticket->getHeurePassage() ? ' · ' . e($ticket->getHeurePassage()) : '' ?></dd></div>
                <div><dt>Personnes</dt><dd class="big"><?= $ticket->getNbPersonnes() ?></dd></div>
                <div><dt>Montant</dt><dd><?= e(prixDT($ticket->getMontant())) ?> · <?= e($statuts[$ticket->getStatut()] ?? '') ?></dd></div>
                <div><dt>Bus</dt><dd><?= e($ticket->getBusMatricule() ?? '—') ?></dd></div>
            </dl>

            <?php if ($peutValider): ?>
                <form method="post" action="<?= BASE_URL ?>index.php?page=ticket-valider"
                      data-confirm="Valider l'embarquement de <?= $ticket->getNbPersonnes() ?> personne(s) ?">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="code" value="<?= e($ticket->getCodeControle()) ?>">
                    <button type="submit" class="auth-btn auth-btn-primary pay-btn"><i class="fas fa-user-check"></i> Valider l'embarquement</button>
                </form>
            <?php endif; ?>

            <p class="control-back">
                <a href="<?= BASE_URL ?>index.php?page=<?= $role === 'admin' ? 'admin-tickets' : 'tickets-chauffeur' ?>"><i class="fas fa-arrow-left"></i> Retour à la liste des tickets</a>
            </p>
        </div>
    </div>
</section>
