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

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #F7F8FC;
            margin: 0;
            padding: 25px;
            color: #263238;
        }

        .container {
            max-width: 1200px;
            margin: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        h1 {
            margin: 0;
            color: #293F91;
        }

        .subtitle {
            color: #718096;
            margin-top: 8px;
        }

        .btn {
            display: inline-block;
            padding: 11px 18px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-primary {
            background: #293F91;
            color: white;
        }

        .btn-primary:hover {
            background: #1F3278;
        }

        .btn-edit {
            background: #e8f1ff;
            color: #2456a6;
        }

        .btn-danger {
            background: #fde8e8;
            color: #c53030;
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 10px;
            margin-bottom: 22px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .card h2 {
            margin-top: 0;
            font-size: 19px;
            color: #293F91;
        }

        .search-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            align-items: end;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
            font-size: 14px;
        }

        input,
        select {
            width: 100%;
            padding: 11px;
            border: 1px solid #d5dce3;
            border-radius: 6px;
            font-size: 14px;
            background: white;
        }

        .search-actions {
            display: flex;
            gap: 10px;
            margin-top: 18px;
        }

        .btn-secondary {
            background: #e9edf1;
            color: #333;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th,
        td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #edf0f2;
            font-size: 14px;
        }

        th {
            background: #293F91;
            color: white;
        }

        tr:hover {
            background: #F0F3FC;
        }

        .badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .badge-disponible {
            background: #dcfce7;
            color: #166534;
        }

        .badge-indisponible {
            background: #fee2e2;
            color: #991b1b;
        }

        .actions {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .actions form {
            margin: 0;
        }

        .alert {
            padding: 14px;
            border-radius: 6px;
            margin-bottom: 18px;
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #718096;
        }

        @media (max-width: 800px) {

            .search-grid {
                grid-template-columns: 1fr;
            }

            .header {
                align-items: flex-start;
            }

        }

    </style>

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
            href="index.php?action=ajouter_technicien"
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

        <form method="GET" action="index.php">

            <input
                type="hidden"
                name="page"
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
                    href="index.php?page=techniciens"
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
                                            href="index.php?action=modifier_technicien&id=<?= $e($technicien['id']) ?>"
                                            class="btn btn-edit"
                                        >
                                            Modifier
                                        </a>


                                        <form
                                            method="POST"
                                            action="index.php?action=desactiver_technicien"
                                            onsubmit="return confirm('Voulez-vous vraiment désactiver ce technicien ?');"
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