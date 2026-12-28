<?php
// View: trains disponibles page (HTML only, data comes from the controller)
defined('URBIX_TRAIN') || exit;
?>
<header>
    <h1>URBIX - Available metros</h1>
</header>

<main>

    <h2>Search for a metro</h2>

    <!-- Search / filter form -->
    <form action="index.php" method="get">
        <input type="hidden" name="page" value="trains-disponibles">

        <label>Departure station :</label>
        <select name="depart" required>
            <option value="">Choose a station</option>
            <?php foreach ($stations as $s): ?>
                <option value="<?= e($s) ?>"<?= selected($recherche['depart'], $s) ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>

        <br><br>

        <label>Arrival station :</label>
        <select name="arrivee" required>
            <option value="">Choose a station</option>
            <?php foreach ($stations as $s): ?>
                <option value="<?= e($s) ?>"<?= selected($recherche['arrivee'], $s) ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>

        <br><br>

        <label>Travel date :</label>
        <input type="date" name="date" value="<?= e($recherche['date']) ?>" required>

        <br><br>

        <button type="submit">Search</button>

    </form>

    <hr>

    <h2>Search results</h2>

    <?= messages($erreur !== '' ? [$erreur] : []) ?>
    <?php if ($resultats === null): ?>
        <p>Choose your trip, then search.</p>
    <?php elseif (!$resultats): ?>
        <p>No metro available for this trip on this date.</p>
    <?php else: ?>
        <p>Metros available for your trip:</p>
    <?php endif; ?>

    <!-- List -->
    <table border="1">
        <thead>
            <tr>
                <th>Metro number</th>
                <th>Line</th>
                <th>Departure</th>
                <th>Departure time</th>
                <th>Arrival</th>
                <th>Arrival time</th>
                <th>Duration</th>
                <th>Price (DT)</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($resultats ?? [] as $h): ?>
                <tr>
                    <td><?= e($h->getTrainNumero()) ?></td>
                    <td>Line <?= e($h->getLigneNom()) ?></td>
                    <td><?= e($h->getStationDepart()) ?></td>
                    <td><?= e($h->getHeureDepart()) ?></td>
                    <td><?= e($h->getStationArrivee()) ?></td>
                    <td><?= e($h->getHeureArrivee()) ?></td>
                    <td><?= e($h->getDuree()) ?></td>
                    <td><?= $h->getPrix() === null ? '—' : number_format($h->getPrix(), 3, ',', ' ') ?></td>
                    <td><?= e($h->getEtatLibelle()) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table><br>

</main>

<footer>
    <a href="index.php?page=accueil">Back to home</a>
    <p>URBIX - Smart urban transport</p>
</footer>

