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

    <link rel="stylesheet" href="assets/css/style.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>

/* =====================================================
   4. STYLE GENERAL
===================================================== */

:root {
    --primary: #173f73;
    --primary-light: #eaf1fa;
    --secondary: #64748b;
    --background: #f4f7fb;
    --white: #ffffff;
    --border: #e5eaf1;
    --success: #16865b;
    --warning: #d99018;
    --danger: #d94343;
    --info: #2684c7;
    --text: #263445;
    --muted: #8290a2;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 0;
    background: var(--background);
    color: var(--text);
    font-family: Arial, Helvetica, sans-serif;
}

a {
    text-decoration: none;
    color: inherit;
}


/* =====================================================
   5. STRUCTURE PRINCIPALE
===================================================== */

.dashboard-layout {
    display: flex;
    min-height: 100vh;
}


/* =====================================================
   6. BARRE LATERALE
===================================================== */

.sidebar {
    width: 245px;
    background: #142e50;
    color: white;
    padding: 25px 17px;
    flex-shrink: 0;
}

.sidebar-brand {
    padding: 0 12px 28px;
    border-bottom: 1px solid rgba(255,255,255,0.12);
}

.sidebar-brand h2 {
    font-size: 27px;
    margin: 0;
    letter-spacing: 2px;
}

.sidebar-brand p {
    font-size: 12px;
    color: #a9bfd8;
    margin-top: 7px;
}

.sidebar-title {
    font-size: 11px;
    color: #91a9c6;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin: 27px 12px 12px;
}

.sidebar-menu {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.sidebar-menu a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 12px;
    border-radius: 8px;
    color: #d6e1ee;
    font-size: 14px;
    transition: 0.2s;
}

.sidebar-menu a:hover,
.sidebar-menu a.active {
    background: #285486;
    color: white;
}

.menu-icon {
    font-size: 18px;
    width: 23px;
    text-align: center;
}


/* =====================================================
   7. CONTENU PRINCIPAL
===================================================== */

.dashboard-main {
    flex: 1;
    min-width: 0;
    padding: 28px 32px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 30px;
}

.topbar h1 {
    margin: 0;
    font-size: 25px;
    color: var(--primary);
}

.topbar p {
    margin: 7px 0 0;
    color: var(--secondary);
    font-size: 13px;
}

.admin-indicator {
    background: white;
    padding: 11px 17px;
    border: 1px solid var(--border);
    border-radius: 9px;
    font-size: 13px;
    color: var(--primary);
}


/* =====================================================
   8. CARTES KPI
===================================================== */

.kpi-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 17px;
    margin-bottom: 27px;
}

.kpi-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 21px;
    box-shadow: 0 3px 12px rgba(30,50,80,0.035);
}

.kpi-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
}

.kpi-label {
    font-size: 13px;
    color: var(--secondary);
    font-weight: 600;
}

.kpi-icon {
    width: 39px;
    height: 39px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    font-size: 19px;
}

.icon-blue {
    background: #eaf1fa;
    color: #285c98;
}

.icon-orange {
    background: #fff3df;
    color: #d99018;
}

.icon-green {
    background: #e5f6ed;
    color: #16865b;
}

.icon-red {
    background: #fdeaea;
    color: #d94343;
}

.icon-purple {
    background: #f0eaff;
    color: #7754c8;
}

.kpi-value {
    font-size: 30px;
    font-weight: 700;
    color: #20344c;
    margin-top: 15px;
}

.kpi-description {
    color: var(--muted);
    font-size: 12px;
    margin-top: 6px;
}


/* =====================================================
   9. GRAPHIQUES
===================================================== */

.charts-grid {
    display: grid;
    grid-template-columns: 1.6fr 1fr;
    gap: 20px;
    margin-bottom: 25px;
}

.panel {
    background: white;
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 22px;
    box-shadow: 0 3px 12px rgba(30,50,80,0.035);
    min-width: 0;
}

.panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 22px;
}

.panel-header h2 {
    font-size: 16px;
    margin: 0;
    color: var(--primary);
}

.panel-subtitle {
    color: var(--muted);
    font-size: 12px;
    margin-top: 6px;
}

.chart-container {
    position: relative;
    height: 260px;
    width: 100%;
}


/* =====================================================
   10. TABLEAUX
===================================================== */

.tables-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 25px;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
}

thead {
    background: #f5f8fc;
}

th {
    color: #66778b;
    font-size: 11px;
    font-weight: 700;
    text-align: left;
    padding: 13px 10px;
    white-space: nowrap;
    border-bottom: 1px solid var(--border);
}

td {
    padding: 13px 10px;
    border-bottom: 1px solid #edf0f4;
    color: #435367;
    vertical-align: middle;
}

tbody tr:hover {
    background: #fafcff;
}

.reference {
    color: var(--primary);
    font-weight: 700;
}

.badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.badge-warning {
    background: #fff2d9;
    color: #ad710b;
}

.badge-info {
    background: #e4f2ff;
    color: #216b9f;
}

.badge-success {
    background: #e1f5e9;
    color: #147348;
}

.badge-danger {
    background: #fde5e5;
    color: #b62c2c;
}

.badge-secondary {
    background: #edf0f4;
    color: #65758a;
}

.action-link {
    color: #2869a8;
    font-weight: 700;
    white-space: nowrap;
}

.action-link:hover {
    text-decoration: underline;
}

.empty-state {
    padding: 25px 10px;
    text-align: center;
    color: var(--muted);
    font-size: 13px;
}


/* =====================================================
   11. DERNIERS SIGNALEMENTS
===================================================== */

.latest-section {
    margin-bottom: 25px;
}

.section-link {
    color: #2869a8;
    font-size: 12px;
    font-weight: 700;
}


/* =====================================================
   12. RESPONSIVE
===================================================== */

@media (max-width: 1150px) {

    .kpi-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .charts-grid,
    .tables-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 750px) {

    .dashboard-layout {
        display: block;
    }

    .sidebar {
        width: 100%;
        padding: 15px;
    }

    .sidebar-brand {
        padding-bottom: 15px;
    }

    .sidebar-menu {
        flex-direction: row;
        flex-wrap: wrap;
    }

    .sidebar-menu a {
        padding: 9px;
        font-size: 12px;
    }

    .sidebar-title {
        margin-top: 15px;
    }

    .dashboard-main {
        padding: 20px 13px;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }

    .kpi-grid {
        grid-template-columns: 1fr;
    }

    .panel {
        padding: 15px;
    }

    .chart-container {
        height: 230px;
    }
}
       /* =====================================================
   BARRE DE NAVIGATION HORIZONTALE EN HAUT
===================================================== */

.dashboard-layout {
    display: flex;
    flex-direction: column;
}

/* Barre supérieure */

.sidebar {
    width: 100%;
    min-height: 85px;
    padding: 12px 25px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 25px;
    background: #142e50;
}

/* Logo URBIX */

.sidebar-brand {
    padding: 0;
    border-bottom: none;
    flex-shrink: 0;
}

.sidebar-brand h2 {
    font-size: 25px;
}

.sidebar-brand p {
    margin: 5px 0 0;
}

/* Masquer les titres des groupes */

.sidebar-title {
    display: none;
}

/* Navigation horizontale */

.sidebar-menu {
    display: flex;
    flex-direction: row;
    align-items: center;
    gap: 8px;
}

/* Deuxième groupe : retour à l'accueil */

.sidebar-menu:last-of-type {
    margin-left: auto;
}

/* Liens */

.sidebar-menu a {
    padding: 12px 14px;
    white-space: nowrap;
    font-size: 13px;
}

/* Contenu principal */

.dashboard-main {
    width: 100%;
}

/* Adaptation aux petits écrans */

@media (max-width: 900px) {

    .sidebar {
        flex-wrap: wrap;
        justify-content: center;
        padding: 15px;
    }

    .sidebar-brand {
        width: 100%;
        text-align: center;
    }

    .sidebar-menu {
        flex-wrap: wrap;
        justify-content: center;
    }

    .sidebar-menu:last-of-type {
        margin-left: 0;
    }
}
    </style>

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

            <a href="index.php?page=backoffice" class="active">
                <span class="menu-icon">▦</span>
                Tableau de bord
            </a>

            <a href="index.php?page=signalements">
                <span class="menu-icon">⚠</span>
                Signalements
            </a>

            <a href="index.php?page=ordres_reparation">
                <span class="menu-icon">▤</span>
                Ordres de réparation
            </a>

            <a href="index.php?page=techniciens">
                <span class="menu-icon">♙</span>
                Techniciens
            </a>

        </nav>


        <div class="sidebar-title">
            Espace utilisateur
        </div>

        <nav class="sidebar-menu">

            <a href="index.php">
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

                <a href="index.php?page=signalements"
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
                                        href="index.php?action=modifier&id=<?= (int) ($ligne['id'] ?? 0) ?>"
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
                                            href="index.php?action=modifier&id=<?= (int) ($ligne['signalement_id'] ?? 0) ?>"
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


    </main>

</div>



<!-- =====================================================
     20. INITIALISATION DES GRAPHIQUES
====================================================== -->

<script>

document.addEventListener('DOMContentLoaded', function () {

    // Données transmises par PHP

    const labelsEvolution = <?= $labelsEvolutionJSON ?: '[]' ?>;

    const valeursEvolution = <?= $valeursEvolutionJSON ?: '[]' ?>;

    const labelsGravite = <?= $labelsGraviteJSON ?: '[]' ?>;

    const valeursGravite = <?= $valeursGraviteJSON ?: '[]' ?>;


    // =================================================
    // GRAPHIQUE 1 : EVOLUTION DES SIGNALEMENTS
    // =================================================

    const evolutionCanvas = document.getElementById('evolutionChart');

    if (evolutionCanvas) {

        new Chart(evolutionCanvas, {

            type: 'line',

            data: {

                labels: labelsEvolution,

                datasets: [{

                    label: 'Nombre de signalements',

                    data: valeursEvolution,

                    borderColor: '#285c98',

                    backgroundColor: 'rgba(40, 92, 152, 0.12)',

                    borderWidth: 3,

                    fill: true,

                    tension: 0.35,

                    pointRadius: 4,

                    pointHoverRadius: 6

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                plugins: {

                    legend: {
                        display: false
                    }

                },

                scales: {

                    y: {

                        beginAtZero: true,

                        ticks: {
                            precision: 0
                        }

                    }

                }

            }

        });

    }


    // =================================================
    // GRAPHIQUE 2 : REPARTITION PAR GRAVITE
    // =================================================

    const graviteCanvas = document.getElementById('graviteChart');

    if (graviteCanvas) {

        new Chart(graviteCanvas, {

            type: 'doughnut',

            data: {

                labels: labelsGravite,

                datasets: [{

                    data: valeursGravite,

                    backgroundColor: [

                        '#d94343',

                        '#e99b35',

                        '#398bc4',

                        '#16865b'

                    ],

                    borderWidth: 2,

                    borderColor: '#ffffff'

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                plugins: {

                    legend: {

                        position: 'bottom',

                        labels: {

                            padding: 18,

                            usePointStyle: true

                        }

                    }

                }

            }

        });

    }

});

</script>

</body>

</html>
