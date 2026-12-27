<?php

$technicien = $technicien ?? null;
$specialites = $specialites ?? [];
$erreurs = $erreurs ?? [];

$message = $message ?? '';

$e = static function ($valeur) {
    return htmlspecialchars(
        (string) ($valeur ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};


// =====================================================
// RECUPERATION DES SPECIALITES SELECTIONNEES
// =====================================================

$specialitesSelectionnees = [];

if (!empty($technicien['specialites'])) {

    foreach ($technicien['specialites'] as $specialite) {

        if (is_array($specialite)) {

            $specialitesSelectionnees[] = (string) $specialite['id'];

        } else {

            $specialitesSelectionnees[] = (string) $specialite;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Modifier un technicien - URBIX</title>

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
            max-width: 850px;
            margin: auto;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        h1 {
            color: #293F91;
            margin-top: 0;
        }

        .subtitle {
            color: #718096;
            margin-bottom: 25px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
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
            padding: 12px;
            border: 1px solid #d5dce3;
            border-radius: 6px;
            font-size: 14px;
        }

        .specialites {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-top: 10px;
        }

        .specialite-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px;
            background: #F0F3FC;
            border: 1px solid #DCE3F5;
            border-radius: 6px;
        }

        .specialite-item input {
            width: auto;
        }

        .actions {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }

        .btn {
            display: inline-block;
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }

        .btn-primary {
            background: #293F91;
            color: white;
        }

        .btn-primary:hover {
            background: #1F3278;
        }

        .btn-secondary {
            background: #e9edf1;
            color: #333;
        }

        .alert {
            padding: 14px;
            border-radius: 6px;
            margin-bottom: 20px;
            background: #fee2e2;
            color: #991b1b;
        }

        @media (max-width: 650px) {

            .form-grid,
            .specialites {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>

<body>

<div class="container">

    <div class="card">

        <h1>Modifier un technicien</h1>

        <p class="subtitle">
            Modifiez les informations du technicien.
        </p>


        <!-- MESSAGES -->

        <?php if (!empty($message)): ?>

            <div class="alert">
                <?= $e($message) ?>
            </div>

        <?php endif; ?>


        <?php if (!empty($erreurs)): ?>

            <div class="alert">

                <?php foreach ($erreurs as $erreur): ?>

                    <p><?= $e($erreur) ?></p>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <!-- FORMULAIRE -->

        <form
            method="POST"
            action="index.php?action=modifier_technicien"
        >

            <input
                type="hidden"
                name="id"
                value="<?= $e($technicien['id']) ?>"
            >


            <div class="form-grid">


                <div class="form-group">

                    <label for="matricule">
                        Matricule
                    </label>

                    <input
                        type="text"
                        id="matricule"
                        name="matricule"
                        value="<?= $e($technicien['matricule']) ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="disponibilite">
                        Disponibilité
                    </label>

                    <select
                        id="disponibilite"
                        name="disponibilite"
                    >

                        <option
                            value="Disponible"
                            <?= ($technicien['disponibilite'] ?? '') === 'Disponible' ? 'selected' : '' ?>
                        >
                            Disponible
                        </option>

                        <option
                            value="Indisponible"
                            <?= ($technicien['disponibilite'] ?? '') === 'Indisponible' ? 'selected' : '' ?>
                        >
                            Indisponible
                        </option>

                    </select>

                </div>


                <div class="form-group">

                    <label for="nom">
                        Nom
                    </label>

                    <input
                        type="text"
                        id="nom"
                        name="nom"
                        value="<?= $e($technicien['nom']) ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="prenom">
                        Prénom
                    </label>

                    <input
                        type="text"
                        id="prenom"
                        name="prenom"
                        value="<?= $e($technicien['prenom']) ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="telephone">
                        Téléphone
                    </label>

                    <input
                        type="tel"
                        id="telephone"
                        name="telephone"
                        value="<?= $e($technicien['telephone'] ?? '') ?>"
                    >

                </div>


                <div class="form-group">

                    <label for="email">
                        Adresse email
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= $e($technicien['email'] ?? '') ?>"
                    >

                </div>

            </div>


            <!-- SPECIALITES -->

            <div class="form-group">

                <label>
                    Spécialités du technicien
                </label>

                <?php if (empty($specialites)): ?>

                    <p>
                        Aucune spécialité disponible.
                    </p>

                <?php else: ?>

                    <div class="specialites">

                        <?php foreach ($specialites as $specialite): ?>

                            <label class="specialite-item">

                                <input
                                    type="checkbox"
                                    name="specialites[]"
                                    value="<?= $e($specialite['id']) ?>"
                                    <?= in_array(
                                        (string) $specialite['id'],
                                        $specialitesSelectionnees,
                                        true
                                    ) ? 'checked' : '' ?>
                                >

                                <?= $e($specialite['libelle']) ?>

                            </label>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>


            <!-- BOUTONS -->

            <div class="actions">

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Enregistrer les modifications
                </button>

                <a
                    href="index.php?page=techniciens"
                    class="btn btn-secondary"
                >
                    Annuler
                </a>

            </div>

        </form>

    </div>

</div>

</body>

</html>
