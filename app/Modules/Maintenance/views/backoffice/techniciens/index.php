<?php

// =====================================================
// 1. PREPARATION DES DONNEES
// =====================================================

$techniciens = $techniciens ?? [];
$specialites = $specialites ?? [];
$criteresTechniciens = $criteresTechniciens ?? [];

$message = $message ?? '';

$e = static function ($valeur) {
    return htmlspecialchars(
        (string) ($valeur ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};


// =====================================================
// 2. MESSAGES DE NOTIFICATION
// =====================================================

$notifications = [
    10 => 'Technicien ajouté avec succès.',
    11 => 'Technicien modifié avec succès.',
    12 => 'Technicien désactivé avec succès.'
];

$success = filter_input(
    INPUT_GET,
    'success',
    FILTER_VALIDATE_INT
);

$error = filter_input(
    INPUT_GET,
    'error',
    FILTER_VALIDATE_INT
);

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestion des techniciens - URBIX</title>

    

</head>

<body>

<div class="container">

    <!-- ========================================= -->
    <!-- EN-TETE -->
    <!-- ========================================= -->

    <div class="header">

        <div>

            <h1>Gestion des techniciens</h1>

            <p class="subtitle">
                Administration et suivi des techniciens de maintenance.
            </p>

        </div>

        <a
            href="index.php?page=maintenance&action=ajouter_technicien"
            class="btn btn-primary"
        >
            + Ajouter un technicien
        </a>

    </div>


    <!-- ========================================= -->
    <!-- NOTIFICATIONS -->
    <!-- ========================================= -->

    <?php if ($success && isset($notifications[$success])): ?>

        <div class="alert alert-success">
            <?= $e($notifications[$success]) ?>
        </div>

    <?php endif; ?>


    <?php if ($error === 13): ?>

        <div class="alert alert-error">
            Impossible de désactiver ce technicien.
        </div>

    <?php endif; ?>


    <?php if (!empty($message)): ?>

        <div class="alert alert-error">
            <?= $e($message) ?>
        </div>

    <?php endif; ?>


    <!-- ========================================= -->
    <!-- FORMULAIRE DE RECHERCHE -->
    <!-- ========================================= -->

    <div class="card">

        <h2>Recherche multicritère</h2>

        <form method="GET" action="index.php?page=maintenance">

            <input
                type="hidden"
                name="mpage"
                value="techniciens"
            >

            <div class="search-grid">

                <div>

                    <label for="nom">
                        Nom, prénom ou matricule
                    </label>

                    <input
                        type="text"
                        id="nom"
                        name="nom"
                        placeholder="Rechercher un technicien..."
                        value="<?= $e($criteresTechniciens['nom'] ?? '') ?>"
                    >

                </div>


                <div>

                    <label for="disponibilite">
                        Disponibilité
                    </label>

                    <select
                        id="disponibilite"
                        name="disponibilite"
                    >

                        <option value="">
                            Toutes les disponibilités
                        </option>

                        <option
                            value="Disponible"
                            <?= ($criteresTechniciens['disponibilite'] ?? '') === 'Disponible' ? 'selected' : '' ?>
                        >
                            Disponible
                        </option>

                        <option
                            value="Indisponible"
                            <?= ($criteresTechniciens['disponibilite'] ?? '') === 'Indisponible' ? 'selected' : '' ?>
                        >
                            Indisponible
                        </option>

                    </select>

                </div>


                <div>

                    <label for="specialite_id">
                        Spécialité
                    </label>

                    <select
                        id="specialite_id"
                        name="specialite_id"
                    >

                        <option value="">
                            Toutes les spécialités
                        </option>

                        <?php foreach ($specialites as $specialite): ?>

                            <option
                                value="<?= $e($specialite['id']) ?>"
                                <?= (string) ($criteresTechniciens['specialite_id'] ?? '') === (string) $specialite['id'] ? 'selected' : '' ?>
                            >

                                <?= $e($specialite['libelle']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

            </div>


            <div class="search-actions">

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Rechercher
                </button>

                <a
                    href="index.php?page=maintenance&mpage=techniciens"
                    class="btn btn-secondary"
                >
                    Réinitialiser
                </a>

            </div>

        </form>

    </div>


    <!-- ========================================= -->
    <!-- LISTE DES TECHNICIENS -->
    <!-- ========================================= -->

    <div class="card">

        <h2>
            Liste des techniciens
            (<?= count($techniciens) ?>)
        </h2>

        <div class="table-container">

            <table>

                <thead>

                    <tr>

                        <th>Matricule</th>

                        <th>Nom</th>

                        <th>Prénom</th>

                        <th>Téléphone</th>

                        <th>Email</th>

                        <th>Spécialités</th>

                        <th>Disponibilité</th>

                        <th>Actions</th>

                    </tr>

                </thead>


                <tbody>

                    <?php if (empty($techniciens)): ?>

                        <tr>

                            <td colspan="8" class="empty">

                                Aucun technicien trouvé.

                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach ($techniciens as $technicien): ?>

                            <tr>

                                <td>
                                    <?= $e($technicien['matricule']) ?>
                                </td>

                                <td>
                                    <?= $e($technicien['nom']) ?>
                                </td>

                                <td>
                                    <?= $e($technicien['prenom']) ?>
                                </td>

                                <td>
                                    <?= $e($technicien['telephone'] ?? '') ?>
                                </td>

                                <td>
                                    <?= $e($technicien['email'] ?? '') ?>
                                </td>

                                <td>
                                    <?= $e($technicien['specialites'] ?? 'Aucune') ?>
                                </td>

                                <td>

                                    <?php if (($technicien['disponibilite'] ?? '') === 'Disponible'): ?>

                                        <span class="badge badge-disponible">
                                            Disponible
                                        </span>

                                    <?php else: ?>

                                        <span class="badge badge-indisponible">
                                            Indisponible
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <td>

                                    <div class="actions">

                                        <a
                                            href="index.php?page=maintenance&action=modifier_technicien&id=<?= $e($technicien['id']) ?>"
                                            class="btn btn-edit"
                                        >
                                            Modifier
                                        </a>


                                        <form
                                            method="POST"
                                            action="index.php?page=maintenance&action=desactiver_technicien"
                                            data-confirm="Voulez-vous vraiment désactiver ce technicien ?"
                                        >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= $e($technicien['id']) ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn btn-danger"
                                            >
                                                Désactiver
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>

</html>