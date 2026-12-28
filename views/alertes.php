<?php
// View: alertes page (HTML only, data comes from the controller)
defined('URBIX_TRAIN') || exit;
?>
<header>
    <h1>URBIX - Alerts and disruptions</h1>
</header>

<main>

    <h2>View alerts</h2>

    <p>
        Find the latest information about
        metro traffic and urban lines.
    </p>

    <!-- Search / filter form -->
    <form action="index.php" method="get">
        <input type="hidden" name="page" value="alertes">

        <label>Choose a line :</label>
        <select name="ligne">
            <option value="">All lines</option>
            <?php foreach ($lignes as $l): ?>
                <option value="<?= $l->getId() ?>"<?= selected($filtres['ligne'], $l->getId()) ?>>Line <?= e($l->getNom()) ?></option>
            <?php endforeach; ?>
        </select>

        <br><br>

        <label>Metro number :</label>
        <select name="numero_train">
            <option value="">Choose a metro</option>
            <?php foreach ($trains as $t): ?>
                <option value="<?= e($t->getNumero()) ?>"<?= selected($filtres['numero_train'], $t->getNumero()) ?>>Metro <?= e($t->getNumero()) ?></option>
            <?php endforeach; ?>
        </select>

        <br><br>

        <button type="submit">Search</button>

    </form>

    <hr>

    <?php if ($filtres['ligne'] || $filtres['numero_train'] !== ''): ?>
    <!-- Status of the chosen line or metro -->
    <h2>Metro status</h2>
<?php if (!$metros): ?>
    <p>No metro found for this choice.</p>
<?php endif; ?>
    <table border="1">
        <thead><tr><th>Metro</th><th>Line</th><th>Start station</th><th>Status</th></tr></thead>
        <tbody>
<?php foreach ($metros as $t): ?>
            <tr><td><?= e($t->getNumero()) ?></td><td>Line <?= e($t->getLigneNom()) ?></td><td><?= e($t->getStationDebut()) ?></td><td><?= e($t->getEtat()) ?></td></tr>
<?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

    <h2>Alert list</h2>

    <?php if (!$alertes): ?>
        <p>No alerts for now.</p>
    <?php endif; ?>

    <!-- List -->
    <?php if ($alertes): ?>
    <table border="1">
        <thead>
            <tr>
                <th>Metro</th>
                <th>Line</th>
                <th>Affected station</th>
                <th>Description</th>
                <th>Date</th>
                <th>Time</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($alertes as $a): ?>
                <tr>
                    <td><?= $a->getTrainNumero() !== '' ? e($a->getTrainNumero()) : '—' ?></td>
                    <td>Line <?= e($a->getLigneNom()) ?></td>
                    <td><?= $a->getStation() !== null ? e($a->getStation()) : '—' ?></td>
                    <td><?= e($a->getDescription()) ?><?= $a->getDureeRetard() ? ' (' . $a->getDureeRetard() . ' min)' : '' ?><?= $a->getEtat() === 'Resolved' ? ' — resolved' : '' ?></td>
                    <td><?= e(date('d/m/Y', strtotime($a->getDateAlerte()))) ?></td>
                    <td><?= $a->getHeureAlerte() !== null ? e($a->getHeureAlerte()) : '—' ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

    <hr>

    <h2>Traveller tips</h2>

    <ul>
        <li>Check alerts before taking the metro.</li>
        <li>Check schedules in case of delay.</li>
        <li>If a line is suspended, check other trips.</li>
    </ul>

</main>

<footer>
    <a href="index.php?page=accueil">Back to home</a>
    <p>URBIX - Smart urban transport</p>
</footer>

