<?php

$h = function ($valeur) {
    return htmlspecialchars((string) ($valeur ?? ''), ENT_QUOTES, 'UTF-8');
};

$priorites = ['Faible', 'Normale', 'Haute', 'Urgente'];

$statuts = [
    'Créé',
    'Planifié',
    'En cours',
    'Suspendu',
    'Terminé',
    'Annulé'
];

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>URBIX - Détails de l'ordre de réparation</title>
    </head>

<body>

<header>
    <h1>URBIX</h1>
    <p>Back Office — Détails de l'ordre de réparation</p>
</header>

<main>

    <section>

        <h2>Détails de l'ordre de réparation</h2>

        <?php if (!empty($_GET['success'])) : ?>

    <p>
        <?php
        $messagesSucces = [
            7 => "L'ordre de réparation a été créé avec succès.",
            8 => "L'ordre de réparation a été modifié avec succès.",
            9 => "Le statut de l'ordre a été modifié avec succès."
        ];
        ?>

        <?= $h($messagesSucces[(int) $_GET['success']] ?? '') ?>
    </p>

<?php endif; ?>

        <?php if (!empty($message)) : ?>
            <p><?= $h($message) ?></p>
        <?php endif; ?>

        <?php if (!empty($erreurs)) : ?>
            <ul>
                <?php foreach ($erreurs as $erreur) : ?>
                    <li><?= $h($erreur) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <h3>Informations générales</h3>

        <p>
            <strong>Identifiant :</strong>
            <?= $h($ordre['id']) ?>
        </p>

        <p>
            <strong>Référence :</strong>
            <?= $h($ordre['reference_ordre']) ?>
        </p>

        <p>
            <strong>Signalement associé :</strong>
            <?= $h($ordre['signalement_id']) ?>
        </p>

        <p>
            <strong>Priorité :</strong>
            <?= $h($ordre['priorite']) ?>
        </p>

        <p>
            <strong>Statut :</strong>
            <?= $h($ordre['statut']) ?>
        </p>

        <p>
            <strong>Date de création :</strong>
            <?= $h($ordre['date_creation']) ?>
        </p>

        <p>
            <strong>Date prévue :</strong>
            <?= $h($ordre['date_prevue'] ?: 'Non définie') ?>
        </p>

        <p>
            <strong>Date de fin réelle :</strong>
            <?= $h($ordre['date_fin_reelle'] ?: 'Non terminée') ?>
        </p>

        <?php if (!empty($ordre['motif_annulation'])) : ?>
            <p>
                <strong>Motif d'annulation :</strong>
                <?= $h($ordre['motif_annulation']) ?>
            </p>
        <?php endif; ?>

        <?php if (!in_array($ordre['statut'], ['Terminé', 'Annulé'], true)) : ?>

            <h3>Modifier les informations de l'ordre</h3>

            <form action="index.php?page=maintenance&action=modifier_ordre" method="POST" data-validate="modules">

                <input type="hidden" name="id" value="<?= (int) $ordre['id'] ?>">

                <div>
                    <label for="priorite">Priorité :</label>

                    <select name="priorite" id="priorite" data-v-required="Choisissez une priorité.">

                        <?php foreach ($priorites as $priorite) : ?>

                            <option
                                value="<?= $h($priorite) ?>"
                                <?= $ordre['priorite'] === $priorite ? 'selected' : '' ?>
                            >
                                <?= $h($priorite) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div>
                    <label for="date_prevue">Date prévue :</label>

                    <input
                        type="datetime-local"
                        name="date_prevue"
                        id="date_prevue"
                        value="<?= $h($ordre['date_prevue'] ? date('Y-m-d\TH:i', strtotime($ordre['date_prevue'])) : '') ?>"
                    >
                </div>

                <button type="submit">
                    Enregistrer les modifications
                </button>

            </form>

            <h3>Changer le statut</h3>

            <form action="index.php?page=maintenance&action=changer_statut_ordre" method="POST" data-validate="modules">

                <input type="hidden" name="id" value="<?= (int) $ordre['id'] ?>">

                <div>
                    <label for="statut">Nouveau statut :</label>

                    <select name="statut" id="statut" data-v-required="Choisissez un statut.">

                        <?php foreach ($statuts as $statut) : ?>

                            <option
                                value="<?= $h($statut) ?>"
                                <?= $ordre['statut'] === $statut ? 'selected' : '' ?>
                            >
                                <?= $h($statut) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div>
                    <label for="commentaire">Commentaire ou motif d'annulation :</label>

                    <textarea
                        name="commentaire"
                        id="commentaire"
                        rows="4"
                    ></textarea>
                </div>

                <button type="submit">
                    Modifier le statut
                </button>

            </form>

        <?php endif; ?>

        <h3>Interventions associées</h3>

        <?php if (!empty($interventions)) : ?>

            <table>
                <thead>
                    <tr>
                        <th>Identifiant</th>
                        <th>Date</th>
                        <th>Diagnostic</th>
                        <th>Actions réalisées</th>
                        <th>État</th>
                        <th>Résultat</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($interventions as $intervention) : ?>

                        <tr>
                            <td><?= $h($intervention['id']) ?></td>
                            <td><?= $h($intervention['date_intervention']) ?></td>
                            <td><?= $h($intervention['diagnostic']) ?></td>
                            <td><?= $h($intervention['actions_reparation']) ?></td>
                            <td><?= $h($intervention['etat_intervention']) ?></td>
                            <td><?= $h($intervention['resultat_intervention']) ?></td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>
            </table>

        <?php else : ?>

            <p>Aucune intervention n'est encore associée à cet ordre.</p>

        <?php endif; ?>

        <h3>Historique de l'ordre</h3>

        <?php if (!empty($historique)) : ?>

            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Ancien statut</th>
                        <th>Nouveau statut</th>
                        <th>Administrateur</th>
                        <th>Commentaire</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($historique as $ligne) : ?>

                        <tr>
                            <td><?= $h($ligne['date_modification']) ?></td>
                            <td><?= $h($ligne['ancien_statut'] ?: 'Aucun') ?></td>
                            <td><?= $h($ligne['nouveau_statut']) ?></td>
                            <td><?= $h($ligne['administrateur_id'] ?: 'Non renseigné') ?></td>
                            <td><?= $h($ligne['commentaire']) ?></td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>
            </table>

        <?php else : ?>

            <p>Aucun historique disponible.</p>

        <?php endif; ?>

        <p>
            <a href="index.php?page=maintenance&mpage=ordres_reparation">
                Retour à la liste des ordres de réparation
            </a>
        </p>

        <p>
            <a href="index.php?page=maintenance&mpage=backoffice">
                Retour au Back Office
            </a>
        </p>

    </section>

</main>

</body>
</html>
