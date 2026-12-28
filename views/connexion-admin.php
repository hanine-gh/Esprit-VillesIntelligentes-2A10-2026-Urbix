<?php
// View: connexion admin page (HTML only, data comes from the controller)
defined('URBIX_TRAIN') || exit;
?>
<header>
    <h1>URBIX</h1>
    <p>Administrators only</p>
</header>

<main>

    <h2>Admin login</h2>
    <p id="message"><?= htmlspecialchars($erreur) ?></p>
    <!-- Form: add or edit -->
    <form action="index.php?page=connexion-admin" onsubmit="return verifierAdmin()" method="post">

        <label for="identifiant">Username :</label>
        <input type="text" id="identifiant" name="identifiant" autocomplete="username" required>

        <br><br>

        <label for="mot_de_passe">Password :</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="current-password" required>

        <br><br>

        <button type="submit">Sign in</button>

    </form>

</main>

<footer>
    <a href="index.php?page=accueil">Back to home</a>
    <p>URBIX - Smart urban transport</p>
</footer>

<script src="public/js/validation.js"></script>

