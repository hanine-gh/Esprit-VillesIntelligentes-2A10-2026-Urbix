<?php
// View: horaires page (HTML only, data comes from the controller)
defined('URBIX_TRAIN') || exit;
$edition = $form['id'] > 0;
?>
<header>
    <h1>URBIX - Schedule management</h1>
</header>

<main>

    <h2><?= $edition ? 'Edit a schedule' : 'Add a schedule' ?></h2>

    <?= messages($erreurs, $message) ?>

    <!-- Form: add or edit -->
    <form action="index.php?page=horaires" method="post">
        <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">

        <label>Metro number :</label>
        <input type="text" inputmode="numeric" maxlength="3" pattern="(?!000)[0-9]{3}" data-msg="The number must have 3 digits (001 to 999)." name="numero_train" value="<?= e($form['numero_train']) ?>" required>

        <br><br>

        <label>Line:</label>
        <select name="ligne" required>
            <option value="">Choose a line</option>
            <?php foreach ($lignes as $l): ?>
                <option value="<?= $l->getId() ?>"<?= selected($form['ligne'], $l->getId()) ?>>Line <?= e($l->getNom()) ?></option>
            <?php endforeach; ?>
        </select>

        <br><br>

        <label>Departure station :</label>
        <select name="station_depart" required>
            <option value="">Choose a station</option>
            <?php foreach ($stations as $s): ?>
                <option value="<?= e($s) ?>"<?= selected($form['station_depart'], $s) ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>

        <br><br>

        <label>Departure time :</label>
        <input type="time" name="heure_depart" value="<?= e($form['heure_depart']) ?>" required>

        <br><br>

        <label>Arrival station :</label>
        <select name="station_arrivee" required>
            <option value="">Choose a station</option>
            <?php foreach ($stations as $s): ?>
                <option value="<?= e($s) ?>"<?= selected($form['station_arrivee'], $s) ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>

        <br><br>

        <label>Arrival time :</label>
        <input type="time" name="heure_arrivee" value="<?= e($form['heure_arrivee']) ?>" required>

        <br><br>

        <label>Date :</label>
        <input type="date" name="date" value="<?= e($form['date']) ?>" required>

        <br><br>

        <label>Trip status :</label>
        <select name="etat">
            <option value="On time"<?= selected($form['etat'], "On time") ?>>On time</option>
            <option value="Delayed"<?= selected($form['etat'], 'Delayed') ?>>Delayed</option>
            <option value="Cancelled"<?= selected($form['etat'], 'Cancelled') ?>>Cancelled</option>
        </select>

        <br><br>

        <label>Ticket price (DT) :</label>
        <input type="number" name="prix" required step="any" min="0.001" max="1000" value="<?= e($form['prix']) ?>">

        <br><br>

        <button type="submit"><?= $edition ? 'Save changes' : 'Add schedule' ?></button>
        <?php if ($edition): ?>
            <a href="index.php?page=horaires">Cancel</a>
        <?php endif; ?>

    </form>

    <hr>

    <h2>Schedule list</h2>

    <!-- List -->
    <table border="1">
        <thead>
            <tr>
                <th>Metro</th>
                <th>Line</th>
                <th>Departure</th>
                <th>Departure time</th>
                <th>Arrival</th>
                <th>Arrival time</th>
                <th>Price (DT)</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($horaires as $h): ?>
                <tr>
                    <td><?= e($h->getTrainNumero()) ?></td>
                    <td>Line <?= e($h->getLigneNom()) ?></td>
                    <td><?= e($h->getStationDepart()) ?></td>
                    <td><?= e($h->getDateTrajet() !== date('Y-m-d') ? date('d/m/Y', strtotime($h->getDateTrajet())) . ' ' . $h->getHeureDepart() : $h->getHeureDepart()) ?></td>
                    <td><?= e($h->getStationArrivee()) ?></td>
                    <td><?= e($h->getHeureArrivee()) ?></td>
                    <td><?= $h->getPrix() === null ? '—' : number_format($h->getPrix(), 3, ',', ' ') ?></td>
                    <td><?= e($h->getEtatLibelle()) ?></td>
                    <td class="actions">
                        <a href="index.php?page=horaires&amp;edit=<?= $h->getId() ?>">Edit</a>
                        <form action="index.php?page=horaire-supprimer" method="post" onsubmit="return confirm('Delete this schedule?')">
                            <input type="hidden" name="id" value="<?= $h->getId() ?>">
                            <button type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

</main>

<br>

<footer>
    <a href="index.php?page=accueil">Back to home</a>
    <p>URBIX - Smart urban transport</p>
</footer>

