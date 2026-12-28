<?php

$specialites = $specialites ?? [];
$ancien = $ancien ?? [];
$erreurs = $erreurs ?? [];

$message = $message ?? '';

$e = static function ($valeur) {
    return htmlspecialchars(
        (string) ($valeur ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$specialitesSelectionnees = $ancien['specialites'] ?? [];

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Ajouter un technicien - URBIX</title>

    

</head>

<body>

<div class="container">

    <div class="card">

        <h1>Ajouter un technicien</h1>

        <p class="subtitle">
            Renseignez les informations du nouveau technicien.
        </p>


        <!-- MESSAGES D'ERREUR -->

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

        <form data-validate="modules"
            method="POST"
            action="index.php?page=maintenance&action=ajouter_technicien"
        >

            <div class="form-grid">

                <div class="form-group">

                    <label for="matricule">
                        Matricule <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        id="matricule"
                        name="matricule"
                        data-v-required="Le matricule est obligatoire." data-v-pattern="^[A-Za-z0-9-]{2,20}$" data-v-msg="Matricule : 2 à 20 lettres, chiffres ou tirets."
                        value="<?= $e($ancien['matricule'] ?? '') ?>"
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
                            <?= ($ancien['disponibilite'] ?? 'Disponible') === 'Disponible' ? 'selected' : '' ?>
                        >
                            Disponible
                        </option>

                        <option
                            value="Indisponible"
                            <?= ($ancien['disponibilite'] ?? '') === 'Indisponible' ? 'selected' : '' ?>
                        >
                            Indisponible
                        </option>

                    </select>

                </div>


                <div class="form-group">

                    <label for="nom">
                        Nom <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        id="nom"
                        name="nom"
                        data-v-required="Le nom est obligatoire." data-v-pattern="^[\p{L}][\p{L} '.-]{1,49}$" data-v-msg="Nom : lettres uniquement (2 à 50)."
                        value="<?= $e($ancien['nom'] ?? '') ?>"
                    >

                </div>


                <div class="form-group">

                    <label for="prenom">
                        Prénom <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        id="prenom"
                        name="prenom"
                        data-v-required="Le prénom est obligatoire." data-v-pattern="^[\p{L}][\p{L} '.-]{1,49}$" data-v-msg="Prénom : lettres uniquement (2 à 50)."
                        value="<?= $e($ancien['prenom'] ?? '') ?>"
                    >

                </div>


                <div class="form-group">

                    <label for="telephone">
                        Téléphone
                    </label>

                    <input
                        type="text"
                        id="telephone"
                        name="telephone"
                        inputmode="tel" data-v-pattern="^\+?[0-9 ]{8,15}$" data-v-msg="Téléphone : 8 à 15 chiffres."
                        value="<?= $e($ancien['telephone'] ?? '') ?>"
                    >

                </div>


                <div class="form-group">

                    <label for="email">
                        Adresse email
                    </label>

                    <input
                        type="text"
                        id="email"
                        name="email"
                        data-v-pattern="^[^@\s]+@[^@\s]+\.[a-zA-Z]{2,}$" data-v-msg="Adresse e-mail invalide."
                        value="<?= $e($ancien['email'] ?? '') ?>"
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
                        Aucune spécialité disponible dans la base de données.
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
                                        array_map('strval', $specialitesSelectionnees),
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
                    Enregistrer le technicien
                </button>

                <a
                    href="index.php?page=maintenance&mpage=techniciens"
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
