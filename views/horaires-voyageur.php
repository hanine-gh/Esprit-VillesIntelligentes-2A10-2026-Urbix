<?php
// View: horaires voyageur page (HTML only, data comes from the controller)
defined('URBIX_TRAIN') || exit;
?>
<header>
    <h1>URBIX - Metro schedules</h1>
</header>

<main>

    <h2>View schedules</h2>

    <!-- Search / filter form -->
    <form action="index.php" method="get">
        <input type="hidden" name="page" value="horaires-voyageur">

        <label>Choose a line :</label>
        <select name="ligne" required>
            <option value="">Choose a line</option>
            <?php foreach ($lignes as $l): ?>
                <option value="<?= $l->getId() ?>"<?= selected($recherche['ligne'], $l->getId()) ?>>Line <?= e($l->getNom()) ?></option>
            <?php endforeach; ?>
        </select>

        <br><br>

        <label>Choose a station:</label>
        <select name="station" required>
            <option value="">Choose a station</option>
            <?php foreach ($stations as $s): ?>
                <option value="<?= e($s) ?>"<?= selected($recherche['station'], $s) ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>

        <br><br>

        <label>Date :</label>
        <input type="date" name="date" value="<?= e($recherche['date']) ?>" required>

        <br><br>

        <button type="submit">Show schedules</button>

    </form>

    <hr>

    <h2>Upcoming metros</h2>

    <?= messages($erreur !== '' ? [$erreur] : []) ?>
    <?php if ($passages === []): ?>
        <p>No metro stops at this station on this date.</p>
    <?php endif; ?>

    <!-- List -->
    <table border="1">
        <thead>
            <tr>
                <th>Metro number</th>
                <th>Line</th>
                <th>Station</th>
                <th>Passing time</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($passages ?? [] as $p): ?>
                <tr>
                    <td><?= e($p['horaire']->getTrainNumero()) ?></td>
                    <td>Line <?= e($p['horaire']->getLigneNom()) ?></td>
                    <td><?= e($recherche['station']) ?></td>
                    <td><?= e($p['heure']) ?></td>
                    <td><?= e($p['horaire']->getEtatLibelle()) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table><br>

    <hr>

    <h2>Traveller information</h2>

    <ul>
        <li>Check schedules before you travel.</li>
        <li>Check for delays.</li>
        <li>See the alerts page if there is a disruption.</li>
    </ul>

</main>

<footer>
    <a href="index.php?page=accueil">Back to home</a>
    <p>URBIX - Smart urban transport</p>
</footer>

