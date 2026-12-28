<?php
// View: espace admin page (HTML only, data comes from the controller)
defined('URBIX_TRAIN') || exit;
?>
<header>
    <h1>URBIX</h1>
    <h2>Admin space</h2>
    <p>Urban transport network management.</p>
</header>

<main>

    <h2>Platform management</h2>

    <section>
        <h3>Dashboard</h3>
        <p>View general network information.</p>
        <a href="index.php?page=admin">
            Go to dashboard
        </a>
    </section>

    <hr>

    <section>
        <h3>Metro management</h3>
        <p>Add, edit and delete metros.</p>
        <a href="index.php?page=trains">
            Manage metros
        </a>
    </section>

    <hr>

    <section>
        <h3>Line management</h3>
        <p>Manage lines and stations.</p>
        <a href="index.php?page=lignes">
            Manage lines
        </a>
    </section>

    <hr>

    <section>
        <h3>Schedule management</h3>
        <p>Manage departure and arrival times.</p>
        <a href="index.php?page=horaires">
            Manage schedules
        </a>
    </section>

    <hr>

    <section>
        <h3>Alert management</h3>
        <p>Report delays and disruptions.</p>
        <a href="index.php?page=alertes-admin">
            Manage alerts
        </a>
    </section>

    <hr>

    <a href="index.php?page=accueil">Back to home</a>

</main>

<footer>
    <p>URBIX - Smart urban transport</p>
</footer>

