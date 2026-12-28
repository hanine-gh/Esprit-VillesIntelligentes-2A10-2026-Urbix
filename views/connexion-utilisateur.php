<?php
// View: connexion utilisateur page (HTML only, data comes from the controller)
defined('URBIX_TRAIN') || exit;
?>
<header>
    <h1>URBIX</h1>
    <p>Just enter your name</p>
</header>

<main>

    <h2>User login</h2>
    <p id="message"><?= htmlspecialchars($erreur) ?></p>
    <!-- Form: add or edit -->
    <form action="index.php?page=connexion-utilisateur" onsubmit="return verifierUser()" method="post">

        <label for="nom">Your name :</label>
        <input type="text" id="nom" name="nom" maxlength="40" autocomplete="name" required>

        <br><br>

        <p>No account or password needed.</p>

        <button type="submit">Go to my space</button>

    </form>

</main>

<footer>
    <a href="index.php?page=accueil">Back to home</a>
    <p>URBIX - Smart urban transport</p>
</footer>

<script src="public/js/validation.js"></script>

