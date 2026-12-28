<?php

$signalementId = (int) ($signalement['id'] ?? 0);

$erreurs = is_array($erreurs ?? null) ? $erreurs : [];

$message = $message ?? '';

$h = static function ($valeur) {
    return htmlspecialchars(
        (string) ($valeur ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>URBIX - Créer un ordre de réparation</title>
    </head>

<body>

<header>
    <h1>URBIX</h1>
    <p>Back Office — Création d'un ordre de réparation</p>
</header>

<main>

    <section>

        <h2>Créer un ordre de réparation</h2>

        <p>
            Vous êtes sur le point de créer un ordre de réparation
            à partir d'un signalement existant.
        </p>

        <?php if (!empty($erreurs)) : ?>

            <div>
                <h3>Erreurs à corriger :</h3>

                <ul>
                    <?php foreach ($erreurs as $erreur) : ?>
                        <li><?= $h($erreur) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>

        <?php endif; ?>

        <?php if (!empty($message)) : ?>

            <p><?= $h($message) ?></p>

        <?php endif; ?>

        <h3>Signalement concerné</h3>

        <div>

            <p>
                <strong>Identifiant :</strong>
                <?= $signalementId ?>
            </p>

            <p>
                <strong>Référence URBIX :</strong>
                <?= $h($signalement['reference_signalement'] ?? '') ?>
            </p>

            <p>
                <strong>Moyen de transport :</strong>
                <?= $h($signalement['type_transport'] ?? '') ?>
            </p>

            <p>
                <strong>Référence du transport :</strong>
                <?= $h($signalement['reference_transport'] ?? '') ?>
            </p>

            <p>
                <strong>Type de panne :</strong>
                <?= $h($signalement['type_panne'] ?? '') ?>
            </p>

            <p>
                <strong>Localisation :</strong>
                <?= $h($signalement['localisation'] ?? '') ?>
            </p>

            <p>
                <strong>Gravité :</strong>
                <?= $h($signalement['gravite'] ?? '') ?>
            </p>

        </div>

        <h3>Informations de l'ordre de réparation</h3>

        <?php if ($signalementId > 0) : ?>

            <form
                action="index.php?page=maintenance&action=ajouter_ordre"
                method="POST"
                data-validate="modules"
            >

                <input
                    type="hidden"
                    name="signalement_id"
                    value="<?= $signalementId ?>"
                >

                <div>

                    <label for="priorite">
                        Priorité de réparation :
                    </label>

                    <select
                        name="priorite"
                        id="priorite"
                        data-v-required="Choisissez une priorité."
                    >

                        <?php
                        $priorites = [
                            'Faible',
                            'Normale',
                            'Haute',
                            'Urgente'
                        ];

                        $prioriteActuelle = $_POST['priorite'] ?? 'Normale';
                        ?>

                        <?php foreach ($priorites as $priorite) : ?>

                            <option
                                value="<?= $h($priorite) ?>"
                                <?= $prioriteActuelle === $priorite ? 'selected' : '' ?>
                            >
                                <?= $h($priorite) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div>

                    <label for="date_prevue">
                        Date prévue de réparation :
                    </label>

                    <input
                        type="datetime-local"
                        name="date_prevue"
                        id="date_prevue"
                        value="<?= $h($_POST['date_prevue'] ?? '') ?>"
                    >

                    <small>
                        Ce champ est facultatif.
                    </small>

                </div>

                <div>

                    <label for="statut_initial">
                        Statut initial :
                    </label>

                    <input
                        type="text"
                        id="statut_initial"
                        value="Créé"
                        disabled
                    >

                    <small>
                        Le statut initial est attribué automatiquement.
                    </small>

                </div>

                <div>

                    <button type="submit">
                        Créer l'ordre de réparation
                    </button>

                    <a href="index.php?page=maintenance&action=modifier&id=<?= $signalementId ?>">
                        Annuler
                    </a>

                </div>

            </form>

        <?php else : ?>

            <p>
                Impossible de créer un ordre :
                le signalement associé est introuvable.
            </p>

        <?php endif; ?>

        <p>
            <a href="index.php?page=maintenance&mpage=ordres_reparation">
                Retour à la liste des ordres de réparation
            </a>
        </p>

    </section>

</main>

</body>
</html>
