<?php
// View: espace utilisateur page (HTML only, data comes from the controller)
defined('URBIX_TRAIN') || exit;
?>
<header>
    <h1>URBIX</h1>
    <h2>User space</h2>
    <p>Welcome to your urban transport space.</p>
</header>

<main>

    <h2>Our services</h2>

    <section>
        <h3>Metro map</h3>
        <p>See your position and the metros on the map.</p>
        <a href="index.php?page=carte">
            Open the map
        </a>
    </section>

    <hr>

    <section>
        <h3>Available metros</h3>
        <p>See metros available for your trip.</p>
        <a href="index.php?page=trains-disponibles">
            View metros
        </a>
    </section>

    <hr>

    <section>
        <h3>Metro tracking</h3>
        <p>See metro positions and status.</p>
        <a href="index.php?page=suivi-trains">
            Track metros
        </a>
    </section>

    <hr>

    <section>
        <h3>Metro schedules</h3>
        <p>See departure and arrival times.</p>
        <a href="index.php?page=horaires-voyageur">
            View schedules
        </a>
    </section>

    <hr>

    <section>
        <h3>Alerts and disruptions</h3>
        <p>See delays and suspensions.</p>
        <a href="index.php?page=alertes">
            View alerts
        </a>
    </section>

    <hr>

    <a href="index.php?page=accueil">Back to home</a>

</main>

<footer>
    <p>URBIX - Smart urban transport</p>
</footer>

