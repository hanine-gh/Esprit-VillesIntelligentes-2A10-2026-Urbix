<?php
// View: accueil page (HTML only, data comes from the controller)
defined('URBIX_TRAIN') || exit;
?>
<header>
    <h1>URBIX</h1>
    <p>Smart urban transport platform</p>
</header>

<main>

    <h2>Welcome to URBIX</h2>

    <p>Choose your space:</p>

    <section>
        <h3>User space</h3>

        <p>
            Use urban transport services
            and view metro information.
        </p>

        <a href="index.php?page=connexion-utilisateur">
            Go to user space
        </a>
    </section>

    <hr>

    <section>
        <h3>Admin space</h3>

        <p>
            Manage metros, lines,
            schedules and alerts.
        </p>

        <a href="index.php?page=connexion-admin">
            Go to admin space
        </a>
    </section>

</main>

<footer>
    <p>URBIX - Smart urban transport</p>
</footer>

