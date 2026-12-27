<?php

$titrePage = 'Accueil - URBIX';
$pageActive = 'accueil';

require __DIR__ . '/components/header.php';

?>

<main class="fo-main">

    <!-- Titre principal du module -->
    <section class="fo-title-section">

        <h2>URBIX — MODULE RÉPARATION</h2>

    </section>

    <!-- Séparateur principal -->
    <div class="fo-blue-separator"></div>

    <!-- Présentation du module -->
    <section class="fo-section">

        <div class="fo-section-title">
            <span></span>
            <h2>BIENVENUE DANS LE MODULE RÉPARATION</h2>
            <span></span>
        </div>

        <p class="fo-introduction">
            Une panne sur un moyen de transport ?
            URBIX vous permet de signaler un problème,
            de consulter son évolution et de suivre les opérations
            de réparation.
        </p>

    </section>

    <!-- Fonctionnalités -->
    <section class="fo-section">

        <div class="fo-section-title">
            <span></span>
            <h2>NOS SERVICES</h2>
            <span></span>
        </div>

        <div class="fo-services">

            <!-- Service 1 -->
            <article class="fo-service-card">

                <h3>SIGNALER UNE PANNE</h3>

                <p>
                    Déclarez une panne en renseignant les informations
                    concernant le moyen de transport et le problème rencontré.
                </p>

                <a href="index.php?page=frontoffice" class="fo-button">
                    Signaler une panne
                </a>

            </article>

            <!-- Service 2 -->
            <article class="fo-service-card">

                <h3>SUIVRE UN SIGNALEMENT</h3>

                <p>
                    Consultez le statut de votre signalement et les
                    informations relatives aux opérations de réparation
                    à l'aide de votre référence URBIX.
                </p>

                <a href="index.php?page=suivre" class="fo-button">
                    Suivre mon signalement
                </a>

            </article>

        </div>

    </section>

    <!-- Présentation de URBIX -->
    <section class="fo-about">

        <div class="fo-section-title">
            <span></span>
            <h2>ABOUT URBIX</h2>
            <span></span>
        </div>

        <p>
            URBIX est une plateforme intelligente dédiée à la gestion
            et à l'amélioration des services de transport urbain.
        </p>

    </section>

</main>

<script src="/Projet2A10/URBIX/public/assets/js/script.js"></script>

<?php

require __DIR__ . '/components/footer.php';

?>
