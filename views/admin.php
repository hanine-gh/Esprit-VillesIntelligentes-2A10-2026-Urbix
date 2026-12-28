<?php
// View: admin page (HTML only, data comes from the controller)
defined('URBIX_TRAIN') || exit;
$pluriel = fn(int $n, string $mot): string => $n . ' ' . $mot . ($n > 1 ? 's' : '');
?>
<header>

    <h1>URBIX</h1>

    <p>Urban transport administration</p>

</header>

<hr>

<main>

    <h2>Dashboard</h2>

    <p>
        Welcome to the URBIX admin space.
        Manage and monitor the transport network.
    </p>

    <hr>

    <section>

        <h2>General statistics</h2>

        <article>
            <h3>Total metros</h3>
            <p><?= $pluriel($total, 'metro') ?></p>
        </article>

        <article>
            <h3>Number of lines</h3>
            <p><?= $pluriel($nbLignes, 'line') ?></p>
        </article>

        <article>
            <h3>Metros in service</h3>
            <p><?= $pluriel($enCirculation, 'metro') ?></p>
        </article>

        <article>
            <h3>Unavailable metros</h3>
            <p><?= $pluriel($indisponibles, 'metro') ?></p>
        </article>

    </section>

    <hr>

    <section>

        <h2>Rail network status</h2>

        <article>
            <h3>Overall status</h3>
            <p><?= htmlspecialchars($etatGeneral) ?></p>
        </article>

        <article>
            <h3>Reported delays</h3>
            <p><?= $pluriel($nbRetards, 'metro') ?> delayed</p>
        </article>

        <article>
            <h3>Suspended lines</h3>
            <p><?= $lignesInterrompues ? htmlspecialchars('Line ' . implode(', Line ', $lignesInterrompues)) : 'No suspension reported' ?></p>
        </article>

    </section>

    <hr>

    <section>

        <h2>Latest metros</h2>

        <!-- List -->
        <table border="1">

            <thead>
                <tr>
                    <th>Metro number</th>
                    <th>Line</th>
                    <th>Current station</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($derniersTrains as $t): ?>
                    <tr>
                        <td><?= htmlspecialchars($t->getNumero()) ?></td>
                        <td>Line <?= htmlspecialchars($t->getLigneNom()) ?></td>
                        <td><?= htmlspecialchars($t->getStationDebut()) ?></td>
                        <td><?= htmlspecialchars($t->getEtat()) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>

        </table>

    </section>

    <hr>

</main>

<hr>

<footer>
    <a href="index.php?page=accueil">Back to home</a>
    <p>2026 URBIX - Administration</p>

</footer>

