<?php
// View: alertes admin page (HTML only, data comes from the controller)
defined('URBIX_TRAIN') || exit;
$edition = $form['id'] > 0;
?>
<header>
    <h1>URBIX - Alert management</h1>
</header>

<main>

    <h2><?= $edition ? 'Edit an alert' : 'Add an alert' ?></h2>

    <?= messages($erreurs, $message) ?>

    <!-- Form: add or edit -->
    <form action="index.php?page=alertes-admin" method="post">
        <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">

        <label>Alert type :</label>
        <select name="type_alerte" required>
            <option value="">Choose the type</option>
            <?php foreach ($types as $valeur => $libelle): ?>
                <option value="<?= e($valeur) ?>"<?= selected($form['type_alerte'], $valeur) ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
        </select>

        <br><br>

        <label>Metro number :</label>
        <input type="text" inputmode="numeric" maxlength="3" pattern="(?!000)[0-9]{3}" data-msg="The number must have 3 digits (001 to 999)." name="numero_train" required value="<?= e($form['numero_train']) ?>">

        <br><br>

        <label>Affected line :</label>
        <select name="ligne" required>
            <option value="">Choose a line</option>
            <?php foreach ($lignes as $l): ?>
                <option value="<?= $l->getId() ?>"<?= selected($form['ligne'], $l->getId()) ?>>Line <?= e($l->getNom()) ?></option>
            <?php endforeach; ?>
        </select>

        <br><br>

        <label>Affected station :</label>
        <select name="station" required>
            <option value="">Choose a station</option>
            <?php foreach ($stations as $s): ?>
                <option value="<?= e($s) ?>"<?= selected($form['station'], $s) ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>

        <br><br>

        <label>Delay duration (minutes) :</label>
        <input type="number" name="duree_retard" min="1" max="1440" step="1" value="<?= e($form['duree_retard']) ?>">

        <br><br>

        <label>Alert date :</label>
        <input type="date" name="date_alerte" value="<?= e($form['date_alerte']) ?>" required>

        <br><br>

        <label>Alert time :</label>
        <input type="time" name="heure_alerte" required value="<?= e($form['heure_alerte']) ?>">

        <br><br>

        <label>Description :</label>
        <textarea name="description" required rows="4" cols="40"
                placeholder="Describe the problem..."><?= e($form['description']) ?></textarea>

            <br><br>

            <label>Alert status :</label>
            <select name="etat">
                <option value="Active"<?= selected($form['etat'], 'Active') ?>>Active</option>
                <option value="Resolved"<?= selected($form['etat'], 'Resolved') ?>>Resolved</option>
            </select>

            <br><br>

            <button type="submit"><?= $edition ? 'Save changes' : 'Publish alert' ?></button>
            <button type="reset">Clear</button>
            <?php if ($edition): ?>
                <a href="index.php?page=alertes-admin">Cancel</a>
            <?php endif; ?>

        </form>

        <hr>

        <h2>Alert list</h2>

        <!-- List -->
        <table border="1">
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Metro no.</th>
                    <th>Line</th>
                    <th>Station</th>
                    <th>Description</th>
                    <th>Time</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($alertes as $a): ?>
                    <tr>
                        <td><?= e($types[$a->getType()] ?? $a->getType()) ?><?= $a->getDureeRetard() ? ' (' . $a->getDureeRetard() . ' min)' : '' ?></td>
                        <td><?= $a->getTrainNumero() !== '' ? e($a->getTrainNumero()) : '—' ?></td>
                        <td>Line <?= e($a->getLigneNom()) ?></td>
                        <td><?= $a->getStation() !== null ? e($a->getStation()) : '—' ?></td>
                        <td><?= e($a->getDescription()) ?></td>
                        <td><?= $a->getHeureAlerte() !== null ? e($a->getHeureAlerte()) : '—' ?></td>
                        <td><?= e(date('d/m/Y', strtotime($a->getDateAlerte()))) ?></td>
                        <td><?= e($a->getEtat()) ?></td>
                        <td class="actions">
                            <a href="index.php?page=alertes-admin&amp;edit=<?= $a->getId() ?>">Edit</a>
                            <form action="index.php?page=alerte-supprimer" method="post" onsubmit="return confirm('Delete this alert?')">
                                <input type="hidden" name="id" value="<?= $a->getId() ?>">
                                <button type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    </main>

    <footer>
        <a href="index.php?page=accueil">Back to home</a>
        <p>URBIX - Smart urban transport</p>
    </footer>

