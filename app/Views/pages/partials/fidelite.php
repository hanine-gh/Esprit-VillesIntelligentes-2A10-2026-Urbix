<?php
/**
 * Morceau de vue : carte "fidélité" du voyageur (niveau, réduction, progression vers le niveau suivant).
 * Variable : $fidelite = ['tickets' => n, 'pct' => %, 'nom' => niveau|null, 'suivant' => [seuil, pct, nom]|null, 'manque' => n]
 */
$suivant = $fidelite['suivant'];
$base    = 0;
foreach (\App\Controllers\TicketController::FIDELITE as $p) {   // seuil du niveau actuel (0 si aucun)
    if ($fidelite['tickets'] >= $p[0]) { $base = $p[0]; break; }
}
$progres = $suivant ? (int) round(($fidelite['tickets'] - $base) / max(1, $suivant[0] - $base) * 100) : 100;
$classe  = strtolower($fidelite['nom'] ?? 'aucun');
?>
<div class="fidelite-card fidelite-<?= e($classe) ?>">
    <span class="fidelite-medal"><i class="fas <?= $fidelite['nom'] ? 'fa-medal' : 'fa-seedling' ?>"></i></span>
    <div class="fidelite-body">
        <strong>
            <?= $fidelite['nom'] ? 'Niveau ' . e($fidelite['nom']) . ' : −' . (int) $fidelite['pct'] . ' % sur vos tickets' : 'Programme fidélité' ?>
        </strong>
        <small>
            <?= (int) $fidelite['tickets'] ?> ticket(s) payé(s) ces <?= \App\Controllers\TicketController::FIDELITE_JOURS ?> derniers jours.
            <?php if ($suivant): ?>
                Encore <strong><?= (int) $fidelite['manque'] ?></strong> pour le niveau <?= e($suivant[2]) ?> (−<?= (int) $suivant[1] ?> %).
            <?php else: ?>
                Vous avez le meilleur niveau !
            <?php endif; ?>
        </small>
        <span class="fidelite-bar"><span data-progress="<?= $progres ?>" class="fidelite-bar-fill p<?= (int) (round($progres / 10) * 10) ?>"></span></span>
    </div>
</div>
