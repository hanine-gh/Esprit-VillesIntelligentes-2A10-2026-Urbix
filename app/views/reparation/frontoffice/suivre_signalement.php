<?php

function afficherValeur($valeur)
{
    if ($valeur === null || trim((string) $valeur) === '') {
        return 'Information non renseignée pour le moment.';
    }

    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

function afficherDate($date)
{
    if (empty($date)) {
        return 'Date non renseignée';
    }

    $timestamp = strtotime($date);

    if ($timestamp === false) {
        return afficherValeur($date);
    }

    return date('d/m/Y à H:i', $timestamp);
}

$referenceRecherche = $reference ?? '';

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Suivre un signalement - URBIX</title>

    <link rel="stylesheet" href="/Projet2A10/URBIX/public/assets/css/style.css">
</head>

<body>

<header class="header">
    <div class="logo">
        <h1>URBIX</h1>
        <p>Module Réparation — Suivi des signalements</p>
    </div>
</header>

<main class="container">

    <section class="page-intro">
        <h2>Suivre un signalement</h2>

        <p>
            Consultez l'état d'avancement de votre signalement
            à l'aide de votre référence URBIX.
        </p>
    </section>

    <!-- FORMULAIRE DE RECHERCHE -->

    <form action="index.php" method="POST">

        <input type="hidden" name="action" value="suivre">
        <input type="hidden" name="page" value="suivre">

        <label for="reference_signalement">
            Référence du signalement
        </label>

        <input
            type="text"
            id="reference_signalement"
            name="reference_signalement"
            placeholder="Exemple : URB-2026-000009"
            value="<?= htmlspecialchars($referenceRecherche, ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <button type="submit">
            Rechercher mon signalement
        </button>

    </form>

    <!-- MESSAGE -->

    <?php if (!empty($message)): ?>

        <div class="message">
            <?= afficherValeur($message) ?>
        </div>

    <?php endif; ?>


    <!-- RESULTAT DE LA RECHERCHE -->

    <?php if (!empty($signalement)): ?>

        <section class="tracking-card">

            <!-- EN-TETE DU SUIVI -->

            <div class="tracking-header">

                <div>
                    <p class="tracking-label">
                        Référence du signalement
                    </p>

                    <h2>
                        <?= afficherValeur($signalement['reference_signalement'] ?? '') ?>
                    </h2>
                </div>

                <div class="tracking-status">

                    <p>Statut actuel</p>

                    <span class="status-badge">
                        <?= afficherValeur($signalement['statut'] ?? 'En attente') ?>
                    </span>

                </div>

            </div>


            <div class="tracking-content">

                <!-- 1. INFORMATIONS DU SIGNALEMENT -->

                <h3>Informations du signalement</h3>

                <table class="details-table">

                    <tbody>

                        <tr>
                            <th>Type de transport</th>
                            <td><?= afficherValeur($signalement['type_transport'] ?? '') ?></td>
                        </tr>

                        <tr>
                            <th>Référence du transport</th>
                            <td><?= afficherValeur($signalement['reference_transport'] ?? '') ?></td>
                        </tr>

                        <tr>
                            <th>Type de panne</th>
                            <td><?= afficherValeur($signalement['type_panne'] ?? '') ?></td>
                        </tr>

                        <tr>
                            <th>Description</th>
                            <td><?= afficherValeur($signalement['description'] ?? '') ?></td>
                        </tr>

                        <tr>
                            <th>Localisation</th>
                            <td><?= afficherValeur($signalement['localisation'] ?? '') ?></td>
                        </tr>

                        <tr>
                            <th>Gravité</th>
                            <td><?= afficherValeur($signalement['gravite'] ?? '') ?></td>
                        </tr>

                        <tr>
                            <th>Date du signalement</th>
                            <td><?= afficherDate($signalement['date_signalement'] ?? null) ?></td>
                        </tr>

                    </tbody>

                </table>


                <!-- 2. ORDRE DE REPARATION -->

                <h3>Ordre de réparation</h3>

                <?php if (!empty($ordre)): ?>

                    <table class="details-table">

                        <tbody>

                            <tr>
                                <th>Référence de l'ordre</th>
                                <td><?= afficherValeur($ordre['reference_ordre'] ?? '') ?></td>
                            </tr>

                            <tr>
                                <th>Priorité</th>
                                <td><?= afficherValeur($ordre['priorite'] ?? '') ?></td>
                            </tr>

                            <tr>
                                <th>Statut de l'ordre</th>
                                <td><?= afficherValeur($ordre['statut'] ?? '') ?></td>
                            </tr>

                            <tr>
                                <th>Date de création</th>
                                <td><?= afficherDate($ordre['date_creation'] ?? null) ?></td>
                            </tr>

                            <tr>
                                <th>Date prévue</th>
                                <td><?= afficherDate($ordre['date_prevue'] ?? null) ?></td>
                            </tr>

                            <tr>
                                <th>Date de fin réelle</th>
                                <td><?= afficherDate($ordre['date_fin_reelle'] ?? null) ?></td>
                            </tr>

                        </tbody>

                    </table>

                <?php else: ?>

                    <p>
                        Aucun ordre de réparation n'a encore été créé
                        pour ce signalement.
                    </p>

                <?php endif; ?>


                <!-- 3. NOTIFICATIONS RECENTES -->

                <h3>Notifications récentes</h3>

                <?php if (!empty($notifications)): ?>

                    <div class="repair-info">

                        <?php foreach ($notifications as $notification): ?>

                            <article class="repair-item">

                                <h4>
                                    <?= afficherValeur($notification['titre'] ?? '') ?>
                                </h4>

                                <p>
                                    <?= afficherValeur($notification['description'] ?? '') ?>
                                </p>

                                <small>
                                    <?= afficherDate($notification['date'] ?? null) ?>
                                </small>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <p>
                        Aucune notification disponible pour le moment.
                    </p>

                <?php endif; ?>


                <!-- 4. CHRONOLOGIE -->

                <h3>Chronologie du suivi</h3>

                <?php if (!empty($chronologie)): ?>

                    <div class="repair-info">

                        <?php foreach ($chronologie as $evenement): ?>

                            <article class="repair-item">

                                <h4>
                                    <?= afficherValeur($evenement['titre'] ?? '') ?>
                                </h4>

                                <p>
                                    <?= afficherValeur($evenement['description'] ?? '') ?>
                                </p>

                                <small>
                                    <?= afficherDate($evenement['date'] ?? null) ?>
                                </small>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <p>
                        Aucun événement supplémentaire disponible.
                    </p>

                <?php endif; ?>


                <!-- 5. DETAIL DES INTERVENTIONS -->

                <h3>Suivi des interventions</h3>

                <?php if (!empty($interventions)): ?>

                    <?php foreach ($interventions as $index => $intervention): ?>

                        <article class="repair-item">

                            <h4>
                                Intervention n°<?= $index + 1 ?>
                            </h4>

                            <p>
                                <strong>Date :</strong>
                                <?= afficherDate($intervention['date_intervention'] ?? null) ?>
                            </p>

                            <p>
                                <strong>État :</strong>
                                <?= afficherValeur($intervention['etat_intervention'] ?? '') ?>
                            </p>

                            <p>
                                <strong>Diagnostic :</strong><br>
                                <?= nl2br(afficherValeur($intervention['diagnostic'] ?? null)) ?>
                            </p>

                            <p>
                                <strong>Actions de réparation :</strong><br>
                                <?= nl2br(afficherValeur($intervention['actions_reparation'] ?? null)) ?>
                            </p>

                            <p>
                                <strong>Résultat :</strong><br>
                                <?= nl2br(afficherValeur($intervention['resultat_intervention'] ?? null)) ?>
                            </p>


                            <!-- TECHNICIENS AFFECTES -->

                            <h4>Techniciens affectés</h4>

                            <?php if (!empty($intervention['affectations'])): ?>

                                <?php foreach ($intervention['affectations'] as $affectation): ?>

                                    <p>
                                        <strong>
                                            <?= afficherValeur(
                                                trim(
                                                    ($affectation['nom'] ?? '') . ' ' .
                                                    ($affectation['prenom'] ?? '')
                                                )
                                            ) ?>
                                        </strong>

                                        — <?= afficherValeur($affectation['statut_affectation'] ?? '') ?>
                                    </p>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <p>
                                    Aucun technicien affecté pour le moment.
                                </p>

                            <?php endif; ?>

                        </article>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p>
                        Aucune intervention n'a encore été enregistrée.
                    </p>

                <?php endif; ?>

            </div>

        </section>

    <?php endif; ?>


    <!-- RETOUR -->

    <div class="page-actions">

        <a
            href="index.php?page=frontoffice"
            class="btn-secondary"
        >
            Signaler une nouvelle panne
        </a>

    </div>

</main>

<script src="/Projet2A10/URBIX/public/assets/js/script.js"></script>

</body>
</html>