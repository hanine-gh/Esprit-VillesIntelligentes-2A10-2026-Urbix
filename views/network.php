<?php
// View: choose a line, see its stations and metros
defined('URBIX_TRAIN') || exit;
?>
<header><h1>URBIX - Lines and metros</h1></header>
<main>
    <!-- Choose a line -->
    <form action="index.php" method="get">
        <input type="hidden" name="page" value="network">
        <select name="ligne">
            <option value="0">All lines</option>
<?php foreach ($toutes as $l): ?>
            <option value="<?= $l->getId() ?>"<?= selected($choix, $l->getId()) ?>>Line <?= e($l->getNom()) ?></option>
<?php endforeach; ?>
        </select>
        <button type="submit">Search</button>
    </form>

<?php foreach ($lignes as $l): ?>
    <h2>Line <?= e($l->getNom()) ?> (<?= e($l->getEtat()) ?>)</h2>
    <p>Stations: <?= e(implode(' → ', $l->getItineraire())) ?></p>
    <table border="1">
        <thead><tr><th>Metro number</th><th>Start station</th><th>Status</th></tr></thead>
        <tbody>
<?php foreach ($rows as $r): if ((int) $r['id'] === $l->getId()): ?>
            <tr><td><?= e($r['numero']) ?></td><td><?= e($r['station_debut']) ?></td><td><?= e($r['etat']) ?></td></tr>
<?php endif; endforeach; ?>
        </tbody>
    </table>
<?php endforeach; ?>
</main>
