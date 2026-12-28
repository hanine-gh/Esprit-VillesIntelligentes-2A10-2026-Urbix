<?php

// =====================================================
// 1. SECURISATION ET PREPARATION DES DONNEES
// =====================================================

$h = function ($valeur) {
    return htmlspecialchars(
        (string) ($valeur ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$indicateurs = is_array($indicateurs ?? null)
    ? $indicateurs
    : [];

$evolution = is_array($evolution ?? null)
    ? $evolution
    : [];

$repartitionGravite = is_array($repartitionGravite ?? null)
    ? $repartitionGravite
    : [];

$signalementsPrioritaires = is_array($signalementsPrioritaires ?? null)
    ? $signalementsPrioritaires
    : [];

$interventionsEnCours = is_array($interventionsEnCours ?? null)
    ? $interventionsEnCours
    : [];

$derniersSignalements = is_array($derniersSignalements ?? null)
    ? $derniersSignalements
    : [];

$totalSignalements = (int) ($indicateurs['total_signalements'] ?? 0);
$signalementsAttente = (int) ($indicateurs['signalements_attente'] ?? 0);
$signalementsEnCours = (int) ($indicateurs['signalements_en_cours'] ?? 0);
$signalementsRepares = (int) ($indicateurs['signalements_repares'] ?? 0);
$ordresActifs = (int) ($indicateurs['ordres_actifs'] ?? 0);
$techniciensDisponibles = (int) ($indicateurs['techniciens_disponibles'] ?? 0);


// =====================================================
// 2. PREPARATION DES DONNEES DES GRAPHIQUES
// =====================================================

$labelsEvolution = [];
$valeursEvolution = [];

foreach ($evolution as $ligne) {

    $date = $ligne['mois'] ?? '';

    $labelsEvolution[] = !empty($date)
        ? date('m/Y', strtotime($date . '-01'))
        : '';

    $valeursEvolution[] = (int) ($ligne['total'] ?? 0);
}

$labelsGravite = [];
$valeursGravite = [];

foreach ($repartitionGravite as $ligne) {

    $labelsGravite[] = $ligne['gravite'] ?? 'Non définie';

    $valeursGravite[] = (int) ($ligne['total'] ?? 0);
}

$labelsEvolutionJSON = json_encode(
    $labelsEvolution,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);

$valeursEvolutionJSON = json_encode($valeursEvolution);

$labelsGraviteJSON = json_encode(
    $labelsGravite,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);

$valeursGraviteJSON = json_encode($valeursGravite);


// =====================================================
// 3. FONCTIONS DE PRESENTATION
// =====================================================

$badgeStatut = function ($statut) use ($h) {

    $classes = [
        'En attente' => 'badge-warning',
        'En cours' => 'badge-info',
        'Réparée' => 'badge-success',
        'Non réparée' => 'badge-danger',
        'Créé' => 'badge-secondary',
        'Planifié' => 'badge-info',
        'Suspendu' => 'badge-warning',
        'Terminé' => 'badge-success',
        'Annulé' => 'badge-danger'
    ];

    $classe = $classes[$statut] ?? 'badge-secondary';

    return '<span class="badge ' . $classe . '">'
        . $h($statut)
        . '</span>';
};

$badgeGravite = function ($gravite) use ($h) {

    $classes = [
        'Critique' => 'badge-danger',
        'Élevée' => 'badge-warning',
        'Moyenne' => 'badge-info',
        'Faible' => 'badge-success'
    ];

    $classe = $classes[$gravite] ?? 'badge-secondary';

    return '<span class="badge ' . $classe . '">'
        . $h($gravite)
        . '</span>';
};

$formaterDate = function ($date) {

    if (empty($date)) {
        return 'Non renseignée';
    }

    $timestamp = strtotime($date);

    if ($timestamp === false) {
        return 'Date invalide';
    }

    return date('d/m/Y à H:i', $timestamp);
};

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>URBIX | Tableau de bord</title>

    </head>


<body>

<div class="dashboard-layout">


    <!-- =================================================
         13. BARRE LATERALE
    ================================================== -->

    <aside class="sidebar">

        <div class="sidebar-brand">

            <h2>URBIX</h2>

            <p>Administration — Réparation</p>

        </div>


        <div class="sidebar-title">
            Navigation principale
        </div>

        <nav class="sidebar-menu">

            <a href="index.php?page=maintenance&mpage=backoffice" class="active">
                <span class="menu-icon">▦</span>
                Tableau de bord
            </a>

            <a href="index.php?page=maintenance&mpage=signalements">
                <span class="menu-icon">⚠</span>
                Signalements
            </a>

            <a href="index.php?page=maintenance&mpage=ordres_reparation">
                <span class="menu-icon">▤</span>
                Ordres de réparation
            </a>

            <a href="index.php?page=maintenance&mpage=techniciens">
                <span class="menu-icon">♙</span>
                Techniciens
            </a>

        </nav>


        <div class="sidebar-title">
            Espace utilisateur
        </div>

        <nav class="sidebar-menu">

            <a href="index.php?page=maintenance">
                <span class="menu-icon">⌂</span>
                Retour à l'accueil
            </a>

        </nav>

    </aside>



    <!-- =================================================
         14. CONTENU PRINCIPAL
    ================================================== -->

    <main class="dashboard-main">


        <!-- EN-TETE -->

        <div class="topbar">

            <div>

                <h1>Tableau de bord</h1>

                <p>
                    Vue générale de l'activité du service de réparation URBIX.
                </p>

            </div>

            <div class="admin-indicator">
                ● Espace Administration
            </div>

        </div>



        <!-- =================================================
             15. INDICATEURS PRINCIPAUX
        ================================================== -->

        <section class="kpi-grid">


            <article class="kpi-card">

                <div class="kpi-top">

                    <span class="kpi-label">
                        Total des signalements
                    </span>

                    <span class="kpi-icon icon-blue">
                        ⚑
                    </span>

                </div>

                <div class="kpi-value">
                    <?= $totalSignalements ?>
                </div>

                <div class="kpi-description">
                    Ensemble des pannes enregistrées
                </div>

            </article>



            <article class="kpi-card">

                <div class="kpi-top">

                    <span class="kpi-label">
                        Signalements en attente
                    </span>

                    <span class="kpi-icon icon-orange">
                        ◷
                    </span>

                </div>

                <div class="kpi-value">
                    <?= $signalementsAttente ?>
                </div>

                <div class="kpi-description">
                    Pannes nécessitant une prise en charge
                </div>

            </article>



            <article class="kpi-card">

                <div class="kpi-top">

                    <span class="kpi-label">
                        Réparations en cours
                    </span>

                    <span class="kpi-icon icon-blue">
                        ⚙
                    </span>

                </div>

                <div class="kpi-value">
                    <?= $signalementsEnCours ?>
                </div>

                <div class="kpi-description">
                    Signalements actuellement traités
                </div>

            </article>



            <article class="kpi-card">

                <div class="kpi-top">

                    <span class="kpi-label">
                        Signalements réparés
                    </span>

                    <span class="kpi-icon icon-green">
                        ✓
                    </span>

                </div>

                <div class="kpi-value">
                    <?= $signalementsRepares ?>
                </div>

                <div class="kpi-description">
                    Signalements ayant reçu une réparation
                </div>

            </article>



            <article class="kpi-card">

                <div class="kpi-top">

                    <span class="kpi-label">
                        Ordres actifs
                    </span>

                    <span class="kpi-icon icon-purple">
                        ▤
                    </span>

                </div>

                <div class="kpi-value">
                    <?= $ordresActifs ?>
                </div>

                <div class="kpi-description">
                    Ordres non clôturés
                </div>

            </article>



            <article class="kpi-card">

                <div class="kpi-top">

                    <span class="kpi-label">
                        Techniciens disponibles
                    </span>

                    <span class="kpi-icon icon-green">
                        ♙
                    </span>

                </div>

                <div class="kpi-value">
                    <?= $techniciensDisponibles ?>
                </div>

                <div class="kpi-description">
                    Techniciens actifs disponibles
                </div>

            </article>


        </section>



        <!-- =================================================
             16. GRAPHIQUES
        ================================================== -->

        <section class="charts-grid">


            <!-- EVOLUTION DES SIGNALEMENTS -->

            <article class="panel">

                <div class="panel-header">

                    <div>

                        <h2>Évolution des signalements</h2>

                        <p class="panel-subtitle">
                            Nombre de pannes enregistrées par mois
                        </p>

                    </div>

                </div>

                <div class="chart-container">

                    <canvas id="evolutionChart"></canvas>

                </div>

            </article>



            <!-- REPARTITION PAR GRAVITE -->

            <article class="panel">

                <div class="panel-header">

                    <div>

                        <h2>Répartition par gravité</h2>

                        <p class="panel-subtitle">
                            Classification des pannes enregistrées
                        </p>

                    </div>

                </div>

                <div class="chart-container">

                    <canvas id="graviteChart"></canvas>

                </div>

            </article>


        </section>



        <!-- =================================================
             17. SIGNALEMENTS PRIORITAIRES
        ================================================== -->

        <section class="panel latest-section">

            <div class="panel-header">

                <div>

                    <h2>⚠ Signalements prioritaires</h2>

                    <p class="panel-subtitle">
                        Pannes présentant une gravité élevée ou une priorité importante
                    </p>

                </div>

                <a href="index.php?page=maintenance&mpage=signalements"
                   class="section-link">

                    Voir tous les signalements →

                </a>

            </div>


            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>

                            <th>Référence</th>

                            <th>Transport</th>

                            <th>Type de panne</th>

                            <th>Localisation</th>

                            <th>Gravité</th>

                            <th>Priorité</th>

                            <th>Statut</th>

                            <th>Action</th>

                        </tr>

                    </thead>


                    <tbody>

                    <?php if (empty($signalementsPrioritaires)) : ?>

                        <tr>

                            <td colspan="8" class="empty-state">

                                Aucun signalement prioritaire enregistré.

                            </td>

                        </tr>

                    <?php else : ?>

                        <?php foreach ($signalementsPrioritaires as $ligne) : ?>

                            <tr>

                                <td class="reference">
                                    <?= $h($ligne['reference_signalement'] ?? '') ?>
                                </td>

                                <td>
                                    <?= $h($ligne['type_transport'] ?? '') ?>
                                </td>

                                <td>
                                    <?= $h($ligne['type_panne'] ?? '') ?>
                                </td>

                                <td>
                                    <?= $h($ligne['localisation'] ?? '') ?>
                                </td>

                                <td>
                                    <?= $badgeGravite($ligne['gravite'] ?? '') ?>
                                </td>

                                <td>
                                    <?= $h($ligne['priorite'] ?? 'Non définie') ?>
                                </td>

                                <td>
                                    <?= $badgeStatut($ligne['statut'] ?? '') ?>
                                </td>

                                <td>

                                    <a
                                        href="index.php?page=maintenance&action=modifier&id=<?= (int) ($ligne['id'] ?? 0) ?>"
                                        class="action-link"
                                    >
                                        Gérer
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>



        <!-- =================================================
             18. INTERVENTIONS EN COURS
        ================================================== -->

        <section class="tables-grid">


            <article class="panel">

                <div class="panel-header">

                    <div>

                        <h2>⚙ Interventions liées aux réparations en cours</h2>

                        <p class="panel-subtitle">
                            Interventions associées aux signalements dont le traitement est en cours
                        </p>

                    </div>

                </div>


                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>

                                <th>Référence</th>

                                <th>Transport</th>

                                <th>Date</th>

                                <th>État intervention</th>

                                <th>Action</th>

                            </tr>

                        </thead>


                        <tbody>

                        <?php if (empty($interventionsEnCours)) : ?>

                            <tr>

                                <td colspan="5" class="empty-state">

                                    Aucune intervention en cours.

                                </td>

                            </tr>

                        <?php else : ?>

                            <?php foreach ($interventionsEnCours as $ligne) : ?>

                                <tr>

                                    <td class="reference">

                                        <?= $h($ligne['reference_signalement'] ?? '') ?>

                                    </td>

                                    <td>

                                        <?= $h($ligne['type_transport'] ?? '') ?>

                                    </td>

                                    <td>

                                        <?= $h($formaterDate($ligne['date_intervention'] ?? null)) ?>

                                    </td>

                                    <td>

                                        <?= $badgeStatut($ligne['etat_intervention'] ?? '') ?>

                                    </td>

                                    <td>

                                        <a
                                            href="index.php?page=maintenance&action=modifier&id=<?= (int) ($ligne['signalement_id'] ?? 0) ?>"
                                            class="action-link"
                                        >
                                            Consulter
                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </article>



            <!-- DERNIERS SIGNALEMENTS -->

            <article class="panel">

                <div class="panel-header">

                    <div>

                        <h2>Derniers signalements</h2>

                        <p class="panel-subtitle">
                            Les cinq dernières pannes enregistrées
                        </p>

                    </div>

                </div>


                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>

                                <th>Référence</th>

                                <th>Gravité</th>

                                <th>Statut</th>

                                <th>Date</th>

                            </tr>

                        </thead>


                        <tbody>

                        <?php if (empty($derniersSignalements)) : ?>

                            <tr>

                                <td colspan="4" class="empty-state">

                                    Aucun signalement enregistré.

                                </td>

                            </tr>

                        <?php else : ?>

                            <?php foreach ($derniersSignalements as $ligne) : ?>

                                <tr>

                                    <td class="reference">

                                        <?= $h($ligne['reference_signalement'] ?? '') ?>

                                    </td>

                                    <td>

                                        <?= $badgeGravite($ligne['gravite'] ?? '') ?>

                                    </td>

                                    <td>

                                        <?= $badgeStatut($ligne['statut'] ?? '') ?>

                                    </td>

                                    <td>

                                        <?= $h($formaterDate($ligne['date_signalement'] ?? null)) ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </article>


        </section>



        <!-- =================================================
             19. PIED DE PAGE
        ================================================== -->

        <footer style="
            text-align:center;
            padding:20px 10px;
            color:#8290a2;
            font-size:12px;
        ">

            URBIX — Module de gestion des réparations
            <br>
            Tableau de bord administratif

        </footer>


        <!-- Données des graphiques (lues par maintenance-dashboard.js) -->
    <div id="mnt-chart-data" hidden
     data-labels-evolution="<?= htmlspecialchars($labelsEvolutionJSON ?: '[]', ENT_QUOTES, 'UTF-8') ?>"
     data-valeurs-evolution="<?= htmlspecialchars($valeursEvolutionJSON ?: '[]', ENT_QUOTES, 'UTF-8') ?>"
     data-labels-gravite="<?= htmlspecialchars($labelsGraviteJSON ?: '[]', ENT_QUOTES, 'UTF-8') ?>"
     data-valeurs-gravite="<?= htmlspecialchars($valeursGraviteJSON ?: '[]', ENT_QUOTES, 'UTF-8') ?>"></div>

</main>

</div>



<!-- =====================================================
     20. INITIALISATION DES GRAPHIQUES
====================================================== -->



</body>

</html>
