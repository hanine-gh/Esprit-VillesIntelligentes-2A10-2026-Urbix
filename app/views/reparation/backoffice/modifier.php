<?php

$signalementId = (int) ($signalement['id'] ?? 0);

$statutActuel = $signalement['statut'] ?? 'En attente';

$interventions = is_array($interventions ?? null)
    ? $interventions
    : [];

function h($valeur)
{
    return htmlspecialchars(
        (string) ($valeur ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Conversion d'une date SQL en format datetime-local
function formaterDateIntervention($date)
{
    if (empty($date)) {
        return '';
    }

    return date('Y-m-d\TH:i', strtotime($date));
}

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>URBIX - Gérer un signalement</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<header>
    <h1>URBIX</h1>
    <p>Back Office — Gestion des signalements et réparations</p>
</header>

<main>

<section>

    <h2>
        Gérer le signalement n°<?= $signalementId ?>
    </h2>

    <p>
        Référence URBIX :
        <strong><?= h($signalement['reference_signalement'] ?? '') ?></strong>
    </p>

    <?php if (!empty($erreurs)) : ?>

        <div>
            <h3>Erreurs à corriger :</h3>

            <ul>
                <?php foreach ($erreurs as $erreur) : ?>
                    <li><?= h($erreur) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>

    <?php endif; ?>

    <?php if (!empty($message)) : ?>

        <p><?= h($message) ?></p>

    <?php endif; ?>

    <?php
    $messagesSucces = [
        2 => 'Le signalement a été supprimé.',
        3 => 'Les informations du signalement ont été modifiées.',
        4 => 'L’intervention a été ajoutée avec succès.',
        5 => 'L’intervention a été modifiée avec succès.',
        6 => 'L’intervention a été supprimée avec succès.',
        14 => 'Les techniciens ont été affectés avec succès.'
    ];

    $codeSucces = filter_input(INPUT_GET, 'success', FILTER_VALIDATE_INT);

    if ($codeSucces && isset($messagesSucces[$codeSucces])) :
    ?>

        <p>
            <?= h($messagesSucces[$codeSucces]) ?>
        </p>

    <?php endif; ?>

    <?php
    $codeErreur = filter_input(INPUT_GET, 'error', FILTER_VALIDATE_INT);

    if ($codeErreur === 14) :
    ?>

        <p role="alert">
            L’affectation des techniciens a échoué.
            Vérifiez la sélection et réessayez.
        </p>

    <?php endif; ?>


    <!-- =====================================================
         1. INFORMATIONS GENERALES DU SIGNALEMENT
    ====================================================== -->

    <hr>

    <h3>1. Informations du signalement</h3>

    <form
        action="index.php?action=modifier&id=<?= $signalementId ?>"
        method="POST"
    >

        <input type="hidden" name="action" value="modifier">

        <input
            type="hidden"
            name="id"
            value="<?= $signalementId ?>"
        >

        <div>

            <label for="type_transport">
                Moyen de transport :
            </label>

            <select name="type_transport" id="type_transport" required>

                <?php
                $transports = [
                    'Bus',
                    'Bus intelligent',
                    'Métro',
                    'Train',
                    'Autre'
                ];
                ?>

                <?php foreach ($transports as $transport) : ?>

                    <option
                        value="<?= h($transport) ?>"
                        <?= ($signalement['type_transport'] ?? '') === $transport
                            ? 'selected'
                            : '' ?>
                    >
                        <?= h($transport) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <div>

            <label for="reference_transport">
                Référence du transport :
            </label>

            <input
                type="text"
                name="reference_transport"
                id="reference_transport"
                value="<?= h($signalement['reference_transport'] ?? '') ?>"
                required
            >

        </div>

        <div>

            <label for="type_panne">
                Type de panne :
            </label>

            <input
                type="text"
                name="type_panne"
                id="type_panne"
                value="<?= h($signalement['type_panne'] ?? '') ?>"
                required
            >

        </div>

        <div>

            <label for="description">
                Description :
            </label>

            <textarea
                name="description"
                id="description"
                rows="4"
                required
            ><?= h($signalement['description'] ?? '') ?></textarea>

        </div>

        <div>

            <label for="localisation">
                Localisation :
            </label>

            <input
                type="text"
                name="localisation"
                id="localisation"
                value="<?= h($signalement['localisation'] ?? '') ?>"
                required
            >

        </div>

        <div>

            <label for="gravite">
                Gravité :
            </label>

            <select name="gravite" id="gravite" required>

                <?php
                $gravites = [
                    'Faible',
                    'Moyenne',
                    'Élevée',
                    'Critique'
                ];
                ?>

                <?php foreach ($gravites as $gravite) : ?>

                    <option
                        value="<?= h($gravite) ?>"
                        <?= ($signalement['gravite'] ?? '') === $gravite
                            ? 'selected'
                            : '' ?>
                    >
                        <?= h($gravite) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <button type="submit">
            Enregistrer les informations
        </button>

    </form>


    <!-- =====================================================
         2. STATUT GLOBAL DU SIGNALEMENT
    ====================================================== -->

    <hr>

    <h3>2. État actuel du signalement</h3>

    <p>
        Statut global :
        <strong><?= h($statutActuel) ?></strong>
    </p>

    <p>
        Ce statut est calculé automatiquement à partir de la
        dernière intervention enregistrée.
    </p>


    <!-- =====================================================
         3. AJOUTER UNE INTERVENTION
    ====================================================== -->

    <hr>

    <h3>3. Enregistrer une nouvelle intervention</h3>

    <form
        action="index.php"
        method="POST"
    >

        <input
            type="hidden"
            name="action"
            value="ajouter_intervention"
        >

        <input
            type="hidden"
            name="signalement_id"
            value="<?= $signalementId ?>"
        >

        <div>

            <label for="date_intervention">
                Date de l'intervention :
            </label>

            <input
                type="datetime-local"
                name="date_intervention"
                id="date_intervention"
                value="<?= date('Y-m-d\TH:i') ?>"
                required
            >

        </div>

        <div>

            <label for="diagnostic">
                Diagnostic :
            </label>

            <textarea
                name="diagnostic"
                id="diagnostic"
                rows="4"
                placeholder="Décrire la cause identifiée de la panne..."
                required
            ></textarea>

        </div>

        <div>

            <label for="actions_reparation">
                Actions de réparation :
            </label>

            <textarea
                name="actions_reparation"
                id="actions_reparation"
                rows="4"
                placeholder="Décrire les actions réalisées..."
                required
            ></textarea>

        </div>

        <div>

            <label for="etat_intervention">
                État de l'intervention :
            </label>

            <select
                name="etat_intervention"
                id="etat_intervention"
                required
            >

                <option value="">Sélectionner un état</option>

                <option value="En attente">
                    En attente
                </option>

                <option value="Non réparée">
                    Non réparée
                </option>

                <option value="Réparée">
                    Réparée
                </option>

            </select>

        </div>

        <div>

            <label for="resultat_intervention">
                Résultat de l'intervention :
            </label>

            <textarea
                name="resultat_intervention"
                id="resultat_intervention"
                rows="4"
                placeholder="Décrire le résultat obtenu..."
                required
            ></textarea>

        </div>

        <button type="submit">
            Enregistrer l'intervention
        </button>

    </form>


    <!-- =====================================================
         4. HISTORIQUE DES INTERVENTIONS
    ====================================================== -->

    <hr>

    <h3>4. Historique des interventions</h3>

    <?php if (empty($interventions)) : ?>

        <p>
            Aucune intervention n'a encore été enregistrée
            pour ce signalement.
        </p>

    <?php else : ?>

        <?php foreach ($interventions as $intervention) : ?>

            <?php
            $interventionId = (int) ($intervention['id'] ?? 0);

            /*
             * Récupération des données relatives
             * aux affectations de cette intervention.
             */

            $techniciensDisponibles = $interventionController
                ->afficherTechniciensDisponibles($interventionId);

            $affectations = $interventionController
                ->afficherAffectations($interventionId);

            $historiqueAffectations = $interventionController
                ->afficherHistoriqueAffectations($interventionId);

                // Récupération des recommandations intelligentes
            $recommandations = $interventionController
                ->recommanderTechniciens($interventionId);

            $recommandations = is_array($recommandations)
                 ? $recommandations
                 : [];

            $techniciensDisponibles = is_array($techniciensDisponibles)
                ? $techniciensDisponibles
                : [];

            $affectations = is_array($affectations)
                ? $affectations
                : [];

            $historiqueAffectations = is_array($historiqueAffectations)
                ? $historiqueAffectations
                : [];
            ?>

            <article>

                <hr>

                <h4>
                    Intervention n°<?= $interventionId ?>
                </h4>

                <p>
                    Date :
                    <?= h($intervention['date_intervention'] ?? '') ?>
                </p>

                <p>
                    Diagnostic :
                    <?= nl2br(h($intervention['diagnostic'] ?? '')) ?>
                </p>

                <p>
                    Actions de réparation :
                    <?= nl2br(h($intervention['actions_reparation'] ?? '')) ?>
                </p>

                <p>
                    État :
                    <strong>
                        <?= h($intervention['etat_intervention'] ?? '') ?>
                    </strong>
                </p>

                <p>
                    Résultat :
                    <?= nl2br(h($intervention['resultat_intervention'] ?? '')) ?>
                </p>


                <!-- =====================================================
                     4.1 GESTION DES AFFECTATIONS DES TECHNICIENS
                ====================================================== -->

                <details>

                    <summary>
                        Gestion des techniciens de cette intervention
                    </summary>
                        <!-- =====================================================
     RECOMMANDATIONS INTELLIGENTES DES TECHNICIENS
====================================================== -->

<hr>

<h5>Recommandations intelligentes</h5>

<p>
    Le système propose un classement des techniciens
    selon leurs spécialités, leur disponibilité et leur
    charge de travail.
</p>

<p>
    <strong>Important :</strong>
    ces recommandations sont des aides à la décision.
    L'administrateur conserve le choix final.
</p>

<?php if (empty($recommandations)) : ?>

    <p>
        Aucun technicien ne peut être recommandé
        pour cette intervention actuellement.
    </p>

<?php else : ?>

    <?php foreach ($recommandations as $recommandation) : ?>

        <?php
        $nomRecommande = trim(
            ($recommandation['prenom'] ?? '') . ' ' .
            ($recommandation['nom'] ?? '')
        );
        ?>

        <article>

            <h6>
                <?= h(
                    $nomRecommande !== ''
                        ? $nomRecommande
                        : ($recommandation['matricule'] ?? 'Technicien')
                ) ?>
            </h6>

            <p>
                <strong>Score global :</strong>
                <?= (int) ($recommandation['score_total'] ?? 0) ?>/100
            </p>

            <p>
                <strong>Score des spécialités :</strong>
                <?= (int) ($recommandation['score_specialite'] ?? 0) ?>/60
            </p>

            <p>
                <strong>Score de disponibilité :</strong>
                <?= (int) ($recommandation['score_disponibilite'] ?? 0) ?>/25
            </p>

            <p>
                <strong>Score de charge de travail :</strong>
                <?= (int) ($recommandation['score_charge'] ?? 0) ?>/15
            </p>

            <p>
                <strong>Charge de travail :</strong>
                <?= (int) ($recommandation['charge_travail'] ?? 0) ?>
                intervention(s) en cours
            </p>

            <p>
                <strong>Spécialités :</strong>
                <?= h(implode(
                    ', ',
                    $recommandation['specialites'] ?? []
                )) ?>
            </p>

            <?php if (!empty($recommandation['specialites_correspondantes'])) : ?>

                <p>
                    <strong>Correspondances directes :</strong>
                    <?= h(implode(
                        ', ',
                        $recommandation['specialites_correspondantes']
                    )) ?>
                </p>

            <?php endif; ?>

            <?php if (!empty($recommandation['specialites_complementaires'])) : ?>

                <p>
                    <strong>Compétences complémentaires potentielles :</strong>
                    <?= h(implode(
                        ', ',
                        $recommandation['specialites_complementaires']
                    )) ?>
                </p>

            <?php endif; ?>

            <p>
                <strong>Justification :</strong>
            </p>

            <ul>
                <?php foreach (($recommandation['justification'] ?? []) as $raison) : ?>

                    <li><?= h($raison) ?></li>

                <?php endforeach; ?>
            </ul>

        </article>

        <hr>

    <?php endforeach; ?>

<?php endif; ?>
                    <h5>Techniciens disponibles</h5>

                    <?php if (empty($techniciensDisponibles)) : ?>

                        <p>
                            Aucun technicien disponible pour le moment.
                        </p>

                    <?php else : ?>

                        <form
                            action="index.php"
                            method="POST"
                        >

                            <input
                                type="hidden"
                                name="action"
                                value="affecter_techniciens"
                            >

                            <input
                                type="hidden"
                                name="intervention_id"
                                value="<?= $interventionId ?>"
                            >

                            <input
                                type="hidden"
                                name="signalement_id"
                                value="<?= $signalementId ?>"
                            >

                            <div>

                                <label for="techniciens_ids_<?= $interventionId ?>">
                                    Sélectionner un ou plusieurs techniciens :
                                </label>

                                <select
                                    name="techniciens_ids[]"
                                    id="techniciens_ids_<?= $interventionId ?>"
                                    multiple
                                    size="5"
                                    required
                                >

                                    <?php foreach ($techniciensDisponibles as $technicien) : ?>

                                        <?php
                                        $technicienId = (int) (
                                            $technicien['id']
                                            ?? $technicien['technicien_id']
                                            ?? 0
                                        );

                                        $nomComplet = trim(
                                            ($technicien['prenom'] ?? '') . ' ' .
                                            ($technicien['nom'] ?? '')
                                        );
                                        ?>

                                        <?php if ($technicienId > 0) : ?>

                                            <option value="<?= $technicienId ?>">

                                                <?= h(
                                                    $nomComplet !== ''
                                                        ? $nomComplet
                                                        : (
                                                            $technicien['matricule']
                                                            ?? 'Technicien #' . $technicienId
                                                        )
                                                ) ?>

                                                <?php if (!empty($technicien['matricule'])) : ?>
                                                    — <?= h($technicien['matricule']) ?>
                                                <?php endif; ?>

                                            </option>

                                        <?php endif; ?>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <p>
                                Pour sélectionner plusieurs techniciens,
                                maintenez la touche Ctrl sous Windows
                                ou Cmd sous Mac pendant la sélection.
                            </p>

                            <button type="submit">
                                Affecter les techniciens
                            </button>

                        </form>

                    <?php endif; ?>


                    <!-- TECHNICIENS DEJA AFFECTES -->

                    <hr>

                    <h5>Techniciens déjà affectés</h5>

                    <?php if (empty($affectations)) : ?>

                        <p>
                            Aucun technicien n'est actuellement affecté
                            à cette intervention.
                        </p>

                    <?php else : ?>

                        <ul>

                            <?php foreach ($affectations as $affectation) : ?>

                                <?php
                                $nomAffecte = trim(
                                    ($affectation['prenom'] ?? '') . ' ' .
                                    ($affectation['nom'] ?? '')
                                );
                                ?>

                                <li>

                                    <strong>
                                        <?= h(
                                            $nomAffecte !== ''
                                                ? $nomAffecte
                                                : (
                                                    $affectation['matricule']
                                                    ?? 'Technicien'
                                                )
                                        ) ?>
                                    </strong>

                                    <?php if (!empty($affectation['matricule'])) : ?>

                                        — Matricule :
                                        <?= h($affectation['matricule']) ?>

                                    <?php endif; ?>

                                    <?php if (!empty($affectation['date_affectation'])) : ?>

                                        — Affecté le :
                                        <?= h($affectation['date_affectation']) ?>

                                    <?php endif; ?>

                                    <?php if (!empty($affectation['statut'])) : ?>

                                        — Statut :
                                        <?= h($affectation['statut']) ?>

                                    <?php endif; ?>

                                </li>

                            <?php endforeach; ?>

                        </ul>

                    <?php endif; ?>


                    <!-- HISTORIQUE DES AFFECTATIONS -->

                    <hr>

                    <h5>Historique des affectations</h5>

                    <?php if (empty($historiqueAffectations)) : ?>

                        <p>
                            Aucun historique d'affectation disponible.
                        </p>

                    <?php else : ?>

                        <ul>

                            <?php foreach ($historiqueAffectations as $operation) : ?>

                                <?php
                                $nomHistorique = trim(
                                    ($operation['prenom'] ?? '') . ' ' .
                                    ($operation['nom'] ?? '')
                                );
                                ?>

                                <li>

                                    <strong>
                                        <?= h($operation['operation'] ?? 'Opération') ?>
                                    </strong>

                                    <?php if (!empty($operation['date_operation'])) : ?>

                                        — <?= h($operation['date_operation']) ?>

                                    <?php endif; ?>

                                    <?php if ($nomHistorique !== '') : ?>

                                        — <?= h($nomHistorique) ?>

                                    <?php endif; ?>

                                    <?php if (!empty($operation['details'])) : ?>

                                        <br>

                                        <?= nl2br(h($operation['details'])) ?>

                                    <?php endif; ?>

                                </li>

                            <?php endforeach; ?>

                        </ul>

                    <?php endif; ?>

                </details>


                <!-- =====================================================
                     4.2 MODIFICATION DE L'INTERVENTION
                ====================================================== -->

                <details>

                    <summary>
                        Modifier cette intervention
                    </summary>

                    <form
                        action="index.php"
                        method="POST"
                    >

                        <input
                            type="hidden"
                            name="action"
                            value="modifier_intervention"
                        >

                        <input
                            type="hidden"
                            name="id"
                            value="<?= $interventionId ?>"
                        >

                        <input
                            type="hidden"
                            name="signalement_id"
                            value="<?= $signalementId ?>"
                        >

                        <div>

                            <label>
                                Date de l'intervention :
                            </label>

                            <input
                                type="datetime-local"
                                name="date_intervention"
                                value="<?= h(formaterDateIntervention(
                                    $intervention['date_intervention'] ?? ''
                                )) ?>"
                                required
                            >

                        </div>

                        <div>

                            <label>
                                Diagnostic :
                            </label>

                            <textarea
                                name="diagnostic"
                                rows="4"
                                required
                            ><?= h($intervention['diagnostic'] ?? '') ?></textarea>

                        </div>

                        <div>

                            <label>
                                Actions de réparation :
                            </label>

                            <textarea
                                name="actions_reparation"
                                rows="4"
                                required
                            ><?= h($intervention['actions_reparation'] ?? '') ?></textarea>

                        </div>

                        <div>

                            <label>
                                État de l'intervention :
                            </label>

                            <select
                                name="etat_intervention"
                                required
                            >

                                <?php
                                $etats = [
                                    'En attente',
                                    'Non réparée',
                                    'Réparée'
                                ];
                                ?>

                                <?php foreach ($etats as $etat) : ?>

                                    <option
                                        value="<?= h($etat) ?>"
                                        <?= ($intervention['etat_intervention'] ?? '') === $etat
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        <?= h($etat) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div>

                            <label>
                                Résultat de l'intervention :
                            </label>

                            <textarea
                                name="resultat_intervention"
                                rows="4"
                                required
                            ><?= h($intervention['resultat_intervention'] ?? '') ?></textarea>

                        </div>

                        <button type="submit">
                            Enregistrer les modifications
                        </button>

                    </form>

                </details>


                <!-- =====================================================
                     4.3 SUPPRESSION DE L'INTERVENTION
                ====================================================== -->

                <form
                    action="index.php"
                    method="POST"
                    onsubmit="return confirm('Voulez-vous vraiment supprimer cette intervention ?');"
                >

                    <input
                        type="hidden"
                        name="action"
                        value="supprimer_intervention"
                    >

                    <input
                        type="hidden"
                        name="id"
                        value="<?= $interventionId ?>"
                    >

                    <input
                        type="hidden"
                        name="signalement_id"
                        value="<?= $signalementId ?>"
                    >

                    <button type="submit">
                        Supprimer cette intervention
                    </button>

                </form>

            </article>

        <?php endforeach; ?>

    <?php endif; ?>


    <!-- =====================================================
         RETOUR AU BACK OFFICE
    ====================================================== -->

    <hr>

    <p>
        <a href="index.php?page=backoffice">
            Retour à la liste des signalements
        </a>
    </p>

</section>

</main>

<script src="/Projet2A10/URBIX/public/assets/js/script.js"></script>

</body>
</html>