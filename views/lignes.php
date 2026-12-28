<?php
// View: lignes page (HTML only, data comes from the controller)
defined('URBIX_TRAIN') || exit;
$edition = $form['id'] > 0;
?>
<header>
    <h1>URBIX</h1>
    <p>Urban transport administration</p>
</header>

<hr>

<main>

    <h2>Line management</h2>

    <hr>

    <section>

        <h2><?= $edition ? 'Edit line' : 'Add a new line' ?></h2>

        <?= messages($erreurs, $message) ?>

        <!-- Form: add or edit -->
        <form action="index.php?page=lignes" method="post">
            <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">

            <label for="nom_ligne">Line name :</label>
            <input type="text" id="nom_ligne" name="nom_ligne" maxlength="1" pattern="[A-Za-z]" data-msg="One letter, A to Z." value="<?= e($form['nom']) ?>" required>

            <br><br>

            <label for="depart">Departure station :</label>
            <select id="depart" name="depart" required>
                <option value="">Choose a station</option>
                <?php foreach ($stations as $s): ?>
                    <option value="<?= e($s) ?>"<?= selected($form['depart'], $s) ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>

            <br><br>

            <label for="arrivee">Arrival station :</label>
            <select id="arrivee" name="arrivee" required>
                <option value="">Choose a station</option>
                <?php foreach ($stations as $s): ?>
                    <option value="<?= e($s) ?>"<?= selected($form['arrivee'], $s) ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>

            <br><br>

            <label for="stations">Intermediate stations :</label>
            <textarea id="stations" name="stations" rows="4" cols="40"
                    placeholder="Example: Station 1, Station 2, Station 3"><?= e($form['stations']) ?></textarea>

                <br><br>

                <label for="distance">Line distance (km) :</label>
                <input type="number" id="distance" name="distance" required min="0.1" max="1000" step="any" value="<?= e($form['distance']) ?>">

                <br><br>

                <label for="etat">Line status :</label>
                <select id="etat" name="etat" required>
                    <option value="">Choose a status</option>
                    <?php foreach ($etats as $et): ?>
                        <option value="<?= e($et) ?>"<?= selected($form['etat'], $et) ?>><?= e($et) ?></option>
                    <?php endforeach; ?>
                </select>

                <br><br>

                <button type="submit"><?= $edition ? 'Save changes' : 'Add line' ?></button>
                <?php if ($edition): ?>
                    <a href="index.php?page=lignes">Cancel</a>
                <?php endif; ?>

            </form>

        </section>

        <hr>

        <section>

            <h2>Available lines</h2>

            <!-- Search / filter form -->
            <form action="index.php" method="get">
                <input type="hidden" name="page" value="lignes">
            <select name="ligne">
                <option value="0">All lines</option>
<?php foreach ($toutes as $l): ?>
                <option value="<?= $l->getId() ?>"<?= selected($choix, $l->getId()) ?>>Line <?= e($l->getNom()) ?></option>
<?php endforeach; ?>
            </select>
            <button type="submit">Filter</button>
            <a href="index.php?page=lignes">Reset</a>
        </form>

            <!-- List -->
            <table border="1">

                <thead>
                    <tr>
                        <th>Line name</th>
                        <th>Departure station</th>
                        <th>Arrival station</th>
                        <th>Distance</th>
                        <th>Status</th>
                        <th>Metros</th>
                        <th>Total capacity</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($lignes as $l): ?>
                        <tr>
                            <td>Line <?= e($l->getNom()) ?></td>
                            <td><?= e($l->getStationDepart()) ?></td>
                            <td><?= e($l->getStationArrivee()) ?></td>
                            <td><?= $l->getDistance() === null ? '—' : number_format($l->getDistance(), 1, ',', ' ') . ' km' ?></td>
                            <td><?= e($l->getEtat()) ?></td>
                            <td><?= e($stats[$l->getId()]['numeros'] ?? '—') ?></td>
                            <td><?= (int) ($stats[$l->getId()]['places'] ?? 0) ?></td>
                            <td class="actions">
                                <a href="index.php?page=lignes&amp;edit=<?= $l->getId() ?>">Edit</a>
                                <form action="index.php?page=ligne-supprimer" method="post" onsubmit="return confirm('Delete this line?')">
                                    <input type="hidden" name="id" value="<?= $l->getId() ?>">
                                    <button type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>

        </section>

        <hr>

        <section>

            <h2>Line routes</h2>

            <?php foreach ($lignes as $l): ?>
                <article>
                    <h3>Line <?= e($l->getNom()) ?></h3>
                    <p>
                        <?= e(implode(' → ', $l->getItineraire())) ?>
                    </p>
                </article>
            <?php endforeach; ?>

        </section>

    </main>

    <hr>

    <footer>
        <a href="index.php?page=accueil">Back to home</a>
        <p>2026 URBIX - Line management</p>
    </footer>

