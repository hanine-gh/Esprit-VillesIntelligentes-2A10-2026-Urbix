<?php
// View: carte page (HTML only, data comes from the controller)
defined('URBIX_TRAIN') || exit;
?>
<header>
    <h1>URBIX - Metro map</h1>
</header>

<main>

    <p>Your position is in red. Metro positions are simulated.</p>
    <p id="ma-position">Finding your position...</p>

    <div id="carte" style="height:450px"></div>

    <h2>Metros</h2>
    <ul id="liste"></ul>

</main>

<footer>
    <a href="index.php?page=accueil">Back to home</a>
    <p>URBIX - Smart urban transport</p>
</footer>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    var LIGNES = <?= json_encode($lignes, JSON_HEX_TAG) ?>;
    var METROS = <?= json_encode($metros, JSON_HEX_TAG) ?>;
</script>
<script src="public/js/carte.js"></script>

