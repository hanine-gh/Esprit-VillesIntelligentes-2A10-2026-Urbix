<?php
// View: suivi trains page (HTML only, data comes from the controller)
defined('URBIX_TRAIN') || exit;
?>
<header>
    <h1>URBIX - Metro tracking</h1>
</header>

<main>

    <h2>Track a metro</h2>

    <!-- Search / filter form -->
    <form action="index.php" method="get">
        <input type="hidden" name="page" value="suivi-trains">

        <label>Metro number :</label>
        <select name="numero_train" required>
            <option value="">Choose a metro</option>
            <?php foreach ($trains as $t): ?>
                <option value="<?= e($t->getNumero()) ?>"<?= selected($numero, $t->getNumero()) ?>>Metro <?= e($t->getNumero()) ?></option>
            <?php endforeach; ?>
        </select>

        <br><br>

        <button type="submit">Track metro</button>

    </form>

    <hr>

    <h2>Current metro position</h2>

    <?php if ($numero !== '' && $suivi === null): ?>
        <p id="message">Metro not found.</p>
    <?php endif; ?>

    <!-- List -->
    <table border="1">
        <thead>
            <tr>
                <th>Metro number</th>
                <th>Line</th>
                <th>Current station</th>
                <th>Next station</th>
                <th>Expected arrival</th>
                <th>Delay</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($suivi !== null): $t = $suivi['train']; ?>
            <tr>
                <td><?= e($t->getNumero()) ?></td>
                <td>Line <?= e($t->getLigneNom()) ?></td>
                <td><?= e($t->getStationDebut()) ?></td>
                <td><?= e($suivi['suivante']) ?></td>
                <td><?= e($suivi['heurePrevue']) ?></td>
                <td><?= e($suivi['retard']) ?></td>
                <td><?= e($t->getEtat()) ?></td>
            </tr>
        <?php endif; ?>
    </tbody>
</table><br>

</main>

<footer>
<a href="index.php?page=accueil">Back to home</a>
<p>URBIX - Smart urban transport</p>
</footer>

