<?php
// View: trains page (HTML only, data comes from the controller)
defined('URBIX_TRAIN') || exit;
$edition = $form['id'] > 0;
?>
<header>

    <h1>URBIX</h1>

</header>

<hr>

<main>

    <h2>Metro management</h2>

    <hr>

    <section>

        <h2><?= $edition ? 'Edit metro' : 'Add a new metro' ?></h2>

        <?= messages($erreurs, $message) ?>

        <!-- Form: add or edit -->
        <form action="index.php?page=trains" method="post">
            <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">

            <label for="numero">Metro number :</label>
            <input type="text" inputmode="numeric" maxlength="3" pattern="(?!000)[0-9]{3}" data-msg="The number must have 3 digits (001 to 999)." id="numero" name="numero" value="<?= e($form['numero']) ?>" required>

            <br><br>
            <label>Start station</label>
            <select name="depart" required>
                <option value="">Choose a station</option>
                <?php foreach ($stations as $s): ?>
                    <option value="<?= e($s) ?>"<?= selected($form['depart'], $s) ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>

            <br><br>

            <label for="capacite">Total capacity :</label>
            <input type="number" id="capacite" name="capacite" min="1" value="<?= e($form['capacite']) ?>" required>

            <br><br>

            <label for="ligne">Line :</label>

            <select id="ligne" name="ligne" required>
                <option value="">Choose a line</option>
                <?php foreach ($lignes as $l): ?>
                    <option value="<?= $l->getId() ?>"<?= selected($form['ligne'], $l->getId()) ?>>Line <?= e($l->getNom()) ?></option>
                <?php endforeach; ?>
            </select>

            <br><br>

            <label for="etat">Metro status :</label>

            <select id="etat" name="etat" required>
                <option value="">Choose a status</option>
                <?php foreach ($etats as $et): ?>
                    <option value="<?= e($et) ?>"<?= selected($form['etat'], $et) ?>><?= e($et) ?></option>
                <?php endforeach; ?>
            </select>

            <br><br>

            <button type="submit"><?= $edition ? 'Save changes' : 'Add metro' ?></button>
            <?php if ($edition): ?>
                <a href="index.php?page=trains">Cancel</a>
            <?php endif; ?>

        </form>

    </section>

    <hr>

    <section>

        <h2>Metro list</h2>

        <!-- Search / filter form -->
        <form action="index.php" method="get">
            <input type="hidden" name="page" value="trains">
            <select name="q">
                <option value="">All numbers</option>
<?php foreach ($tous as $t): ?>
                <option value="<?= e($t->getNumero()) ?>"<?= selected($filtre['q'], $t->getNumero()) ?>><?= e($t->getNumero()) ?></option>
<?php endforeach; ?>
            </select>
            <select name="f_ligne">
                <option value="0">All lines</option>
                <?php foreach ($lignes as $l): ?>
                    <option value="<?= $l->getId() ?>"<?= selected($filtre['ligne'], $l->getId()) ?>>Line <?= e($l->getNom()) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Filter</button>
            <a href="index.php?page=trains">Reset</a>
        </form>
        <p><?= count($trains) ?> metro(s) found</p>

        <!-- List -->
        <table border="1">

            <thead>

                <tr>
                    <th>Number</th>
                    <th>Start station</th>
                    <th>Capacity</th>
                    <th>Line</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>

            </thead>

            <tbody>
                <?php foreach ($trains as $t): ?>
                    <tr>
                        <td><?= e($t->getNumero()) ?></td>
                        <td><?= e($t->getStationDebut()) ?></td>
                        <td><?= $t->getCapacite() ?></td>
                        <td>Line <?= e($t->getLigneNom()) ?></td>
                        <td><?= e($t->getEtat()) ?></td>
                        <td class="actions">
                            <a href="index.php?page=trains&amp;edit=<?= $t->getId() ?>">Edit</a>
                            <form action="index.php?page=train-supprimer" method="post" onsubmit="return confirm('Delete this metro and its schedules?')">
                                <input type="hidden" name="id" value="<?= $t->getId() ?>">
                                <button type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>

        </table>

    </section>

</main>

<hr>

<footer>
    <a href="index.php?page=accueil">Back to home</a>
    <p>2026 URBIX - Metro management</p>

</footer>

