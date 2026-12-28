<?php
/**
 * Vue : Train — carte des lignes, des trains (positions simulées) et de votre position (frontoffice).
 * Variables : $lignes (id => nom, stations, etat), $trains (numero, ligne, station, etat)
 * Les données passent par des attributs data-* : le Content-Security-Policy interdit les scripts dans la page.
 */
?>
<section id="main">
    <div class="container">
        <div class="row gtr-200">
            <div class="col-12">
                <section class="box">
                    <h2 class="major"><span>Carte des trains en direct</span></h2>
                    <p>Votre position est en rouge. La position des trains est simulée à partir de leur ligne.</p>
                    <p id="tc-position" class="auth-alert auth-alert-info">Recherche de votre position…</p>
                    <div id="tc-carte" class="train-carte"
                         data-lignes="<?= e(json_encode($lignes, JSON_UNESCAPED_UNICODE)) ?>"
                         data-trains="<?= e(json_encode($trains, JSON_UNESCAPED_UNICODE)) ?>"></div>
                    <h3>Trains</h3>
                    <ul id="tc-liste"></ul>
                </section>
            </div>
        </div>
    </div>
</section>
