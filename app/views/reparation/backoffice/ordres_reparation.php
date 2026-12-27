<?php

// =====================================================
// 1. INITIALISATION DES DONNEES
// =====================================================

$ordres = is_array($ordres ?? null) ? $ordres : [];


// =====================================================
// 2. FONCTION D'ECHAPPEMENT HTML
// =====================================================

$h = function ($valeur) {
    return htmlspecialchars(
        (string) ($valeur ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};


// =====================================================
// 3. FORMATAGE DES DATES
// =====================================================

$formaterDate = function ($date) {

    if (empty($date)) {
        return 'Non définie';
    }

    $timestamp = strtotime($date);

    if ($timestamp === false) {
        return 'Date invalide';
    }

    return date('d/m/Y à H:i', $timestamp);
};


// =====================================================
// 4. MESSAGES DE CONFIRMATION
// =====================================================

$messagesSucces = [
    7 => 'L’ordre de réparation a été créé avec succès.',
    8 => 'Les informations de l’ordre ont été modifiées avec succès.',
    9 => 'Le statut de l’ordre a été modifié avec succès.'
];

$codeSucces = filter_input(
    INPUT_GET,
    'success',
    FILTER_VALIDATE_INT
);

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>URBIX - Ordres de réparation</title>

    <link rel="stylesheet" href="assets/css/style.css">

</head>


<body>

<header>

    <h1>URBIX</h1>

    <p>Back Office — Gestion des ordres de réparation</p>

</header>


<main>

    <section>

        <!-- =================================================
             5. TITRE DE LA PAGE
        ================================================== -->

        <h2>Liste des ordres de réparation</h2>

        <p>
            Consultez et suivez les ordres de réparation créés
            à partir des signalements de panne.
        </p>


        <!-- =================================================
             6. MESSAGE DE SUCCES
        ================================================== -->

        <?php if ($codeSucces && isset($messagesSucces[$codeSucces])) : ?>

            <p>
                <?= $h($messagesSucces[$codeSucces]) ?>
            </p>

        <?php endif; ?>


        <!-- =================================================
             7. NOMBRE D'ORDRES
        ================================================== -->

        <p>
            <strong>
                Nombre total d'ordres :
                <?= count($ordres) ?>
            </strong>
        </p>


        <!-- =================================================
             8. TABLEAU DES ORDRES DE REPARATION
        ================================================== -->

        <?php if (empty($ordres)) : ?>

            <p>
                Aucun ordre de réparation n'a encore été créé.
            </p>

            <p>
                Les ordres de réparation apparaîtront ici
                après leur création à partir des signalements.
            </p>

        <?php else : ?>

            <table>

                <thead>

                    <tr>

                        <th>ID</th>

                        <th>Référence de l'ordre</th>

                        <th>Signalement associé</th>

                        <th>Priorité</th>

                        <th>Statut</th>

                        <th>Date de création</th>

                        <th>Date prévue</th>

                        <th>Interventions</th>

                        <th>Actions</th>

                    </tr>

                </thead>


                <tbody>

                    <?php foreach ($ordres as $ordre) : ?>

                        <tr>

                            <!-- Identifiant -->

                            <td>
                                <?= (int) ($ordre['id'] ?? 0) ?>
                            </td>


                            <!-- Référence de l'ordre -->

                            <td>

                                <strong>
                                    <?= $h($ordre['reference_ordre'] ?? '') ?>
                                </strong>

                            </td>


                            <!-- Signalement associé -->

                            <td>

                                #<?= (int) ($ordre['signalement_id'] ?? 0) ?>

                            </td>


                            <!-- Priorité -->

                            <td>

                                <?= $h($ordre['priorite'] ?? '') ?>

                            </td>


                            <!-- Statut -->

                            <td>

                                <?= $h($ordre['statut'] ?? '') ?>

                            </td>


                            <!-- Date de création -->

                            <td>

                                <?= $h(
                                    $formaterDate(
                                        $ordre['date_creation'] ?? null
                                    )
                                ) ?>

                            </td>


                            <!-- Date prévue -->

                            <td>

                                <?= $h(
                                    $formaterDate(
                                        $ordre['date_prevue'] ?? null
                                    )
                                ) ?>

                            </td>


                            <!-- Nombre d'interventions -->

                            <td>

                                <?= (int) ($ordre['nb_interventions'] ?? 0) ?>

                            </td>


                            <!-- Actions -->

                            <td>

                                <a
                                    href="index.php?action=details_ordre&id=<?= (int) ($ordre['id'] ?? 0) ?>"
                                >
                                    Consulter les détails
                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php endif; ?>


        <!-- =================================================
             9. NAVIGATION
        ================================================== -->

        <hr>

        <p>

            <a href="index.php?page=backoffice">
                Retour au tableau de bord
            </a>

        </p>

        <p>

            <a href="index.php?page=signalements">
                Consulter les signalements
            </a>

        </p>

    </section>

</main>


</body>

</html>
