<?php
/**
 * Routeur interne du module Maintenance (réparations).
 * Code d'origine du module ; il est inclus par App\Controllers\MaintenanceController
 * (qui gère la connexion, les rôles, le CSRF et le layout du site).
 * Les "exit;" d'origine sont devenus "return;" : on revient au contrôleur après chaque page.
 */

// =====================================================
// 1. CHARGEMENT DES CONTROLEURS ET MODELES
// =====================================================

require_once __DIR__ . '/controllers/signalement_panne_controller.php';
require_once __DIR__ . '/controllers/intervention_reparation_controller.php';
require_once __DIR__ . '/controllers/ordre_reparation_controller.php';
require_once __DIR__ . '/controllers/technicien_controller.php';

require_once __DIR__ . '/models/signalement_panne.php';
require_once __DIR__ . '/controllers/dashboard_reparation_controller.php';

// =====================================================
// 2. INITIALISATION DES CONTROLEURS ET MODELES
// =====================================================

$controller = new SignalementPanneController();
$interventionController = new InterventionReparationController();
$ordreController = new OrdreReparationController();
$technicienController = new TechnicienController();

$model = new SignalementPanne();

$dashboardController = new DashboardReparationController();


// =====================================================
// 3. RECUPERATION DES PARAMETRES DE ROUTAGE
// =====================================================

$action = $_POST['action'] ?? $_GET['action'] ?? 'index';
$page = $_GET['mpage'] ?? $_POST['mpage'] ?? null;

if ($page === null) {

    if ($action === 'ajouter') {

        $page = 'signalements';

    } elseif (in_array($action, [
        'modifier',
        'supprimer',
        'ajouter_intervention',
        'modifier_intervention',
        'supprimer_intervention',
        'ajouter_ordre',
        'modifier_ordre',
        'changer_statut_ordre',
        'ajouter_technicien',
        'modifier_technicien',
        'desactiver_technicien'
    ], true)) {

        $page = 'backoffice';

    } else {

        $page = 'accueil';
    }
}


// =====================================================
// 4. INITIALISATION DES VARIABLES
// =====================================================

$id = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT
);

$message = '';
$erreurs = [];
$ancien = [];

$signalement = null;
$signalements = [];
$interventions = [];
$reference = '';

$ordre = null;
$ordres = [];
$historique = [];

$technicien = null;
$techniciens = [];
$specialites = [];
$criteresTechniciens = [];


// =====================================================
// 5. TRAITEMENT DES FORMULAIRES POST
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {


    // =================================================
    // 5.1 AJOUTER UN SIGNALEMENT
    // =================================================

    if ($action === 'analyser_panne') {

    header('Content-Type: application/json; charset=utf-8');

    $resultat = $controller->analyserPanne($_POST);

    echo json_encode(
        $resultat,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    return;

} elseif ($action === 'ajouter') {

        $resultat = $controller->ajouter($_POST);

        if (!empty($resultat['succes'])) {

            $reference = $resultat['reference'];

            header(
                'Location: index.php?page=maintenance&mpage=confirmation&reference='
                . urlencode($reference)
            );

            return;
        }

        $erreurs = $resultat['erreurs'] ?? [];
        $ancien = $_POST;

        if ($page === 'signalements') {

            $signalements = $model->afficherTous();

            require __DIR__ . '/views/backoffice/signalements.php';
            return;
        }

        require __DIR__ . '/views/frontoffice/signaler_panne.php';
        return;
    }


    // =================================================
    // 5.2 SUPPRIMER UN SIGNALEMENT
    // =================================================

    elseif ($action === 'supprimer') {

        $idSuppression = filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($idSuppression) {

            $resultat = $controller->supprimer($idSuppression);

            if (!empty($resultat['succes'])) {

                header('Location: index.php?page=maintenance&mpage=backoffice&success=2');
                return;
            }

            $message = $resultat['message']
                ?? 'La suppression du signalement a échoué.';

        } else {

            $message = 'Identifiant de signalement invalide.';
        }
    }


    // =================================================
    // 5.3 MODIFIER UN SIGNALEMENT
    // =================================================

    elseif ($action === 'modifier') {

        $idModification = filter_var(
            $_POST['id'] ?? $_GET['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($idModification) {

            $resultat = $controller->modifier(
                $idModification,
                $_POST
            );

            if (!empty($resultat['succes'])) {

                header(
                    'Location: index.php?page=maintenance&action=modifier&id='
                    . urlencode($idModification)
                    . '&success=3'
                );

                return;
            }

            $erreurs = $resultat['erreurs'] ?? [];
            $message = $resultat['message'] ?? '';

            $signalement = $model->afficherParId($idModification);

            if ($signalement) {

                $signalement = array_merge($signalement, $_POST);

                $interventions = $interventionController
                    ->afficherParSignalement($idModification);

                require __DIR__ . '/views/backoffice/modifier.php';
                return;
            }

        } else {

            $message = 'Identifiant de signalement invalide.';
        }
    }


    // =================================================
    // 5.4 AJOUTER UNE INTERVENTION
    // =================================================

    elseif ($action === 'ajouter_intervention') {

        $signalementId = filter_var(
            $_POST['signalement_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $signalement = $signalementId
            ? $model->afficherParId($signalementId)
            : null;

        if (!$signalement) {

            http_response_code(404);
            echo 'Le signalement associé est introuvable.';
            return;

        } else {

            $resultat = $interventionController->ajouter($_POST);

            if (!empty($resultat['succes'])) {

                header(
                    'Location: index.php?page=maintenance&action=modifier&id='
                    . urlencode($signalementId)
                    . '&success=4'
                );

                return;
            }

            $erreurs = $resultat['erreurs'] ?? [];
            $message = $resultat['message'] ?? '';

            $interventions = $interventionController
                ->afficherParSignalement($signalementId);

            require __DIR__ . '/views/backoffice/modifier.php';
            return;
        }
    }


    // =================================================
    // 5.5 MODIFIER UNE INTERVENTION
    // =================================================

    elseif ($action === 'modifier_intervention') {

        $interventionId = filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $signalementId = filter_var(
            $_POST['signalement_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $intervention = $interventionId
            ? $interventionController->afficherParId($interventionId)
            : null;

        if (
            !$intervention ||
            !$signalementId ||
            (int) $intervention['signalement_id'] !== (int) $signalementId
        ) {

            $message = 'Intervention introuvable ou non associée à ce signalement.';

        } else {

            $resultat = $interventionController->modifier(
                $interventionId,
                $_POST
            );

            if (!empty($resultat['succes'])) {

                header(
                    'Location: index.php?page=maintenance&action=modifier&id='
                    . urlencode($signalementId)
                    . '&success=5'
                );

                return;
            }

            $erreurs = $resultat['erreurs'] ?? [];
            $message = $resultat['message'] ?? '';
        }

        $signalement = $signalementId
            ? $model->afficherParId($signalementId)
            : null;

        if ($signalement) {

            $interventions = $interventionController
                ->afficherParSignalement($signalementId);

            require __DIR__ . '/views/backoffice/modifier.php';
            return;
        }
    }


    // =================================================
    // 5.6 SUPPRIMER UNE INTERVENTION
    // =================================================

    elseif ($action === 'supprimer_intervention') {

        $interventionId = filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $signalementId = filter_var(
            $_POST['signalement_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $intervention = $interventionId
            ? $interventionController->afficherParId($interventionId)
            : null;

        if (
            !$intervention ||
            !$signalementId ||
            (int) $intervention['signalement_id'] !== (int) $signalementId
        ) {

            $message = 'Intervention introuvable ou non associée à ce signalement.';

        } else {

            $resultat = $interventionController->supprimer(
                $interventionId
            );

            if (!empty($resultat['succes'])) {

                header(
                    'Location: index.php?page=maintenance&action=modifier&id='
                    . urlencode($signalementId)
                    . '&success=6'
                );

                return;
            }

            $message = $resultat['message']
                ?? 'La suppression de l’intervention a échoué.';
        }

        $signalement = $signalementId
            ? $model->afficherParId($signalementId)
            : null;

        if ($signalement) {

            $interventions = $interventionController
                ->afficherParSignalement($signalementId);

            require __DIR__ . '/views/backoffice/modifier.php';
            return;
        }
    }

    // =================================================
    // 5.7 AFFECTER DES TECHNICIENS A UNE INTERVENTION
    // =================================================

    elseif ($action === 'affecter_techniciens') {

        $interventionId = filter_var(
            $_POST['intervention_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $signalementId = filter_var(
            $_POST['signalement_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $techniciensIds = $_POST['techniciens_ids'] ?? [];

        // Vérifier l'existence de l'intervention.
        $intervention = $interventionId
            ? $interventionController->afficherParId($interventionId)
            : null;

        // Vérifier que l'intervention appartient au signalement.
        if (
            !$intervention ||
            !$signalementId ||
            (int) $intervention['signalement_id'] !== (int) $signalementId
        ) {

            header(
                'Location: index.php?page=maintenance&action=modifier&id='
                . urlencode($signalementId ?: 0)
                . '&error=14'
            );

            return;
        }

        // Affecter les techniciens sélectionnés.
        $resultat = $interventionController->affecterTechniciens(
            $interventionId,
            $techniciensIds
        );

        if (!empty($resultat['succes'])) {

            header(
                'Location: index.php?page=maintenance&action=modifier&id='
                . urlencode($signalementId)
                . '&success=14'
            );

            return;
        }

        header(
            'Location: index.php?page=maintenance&action=modifier&id='
            . urlencode($signalementId)
            . '&error=14'
        );

        return;
    }

    // =================================================
    // 5.8 AJOUTER UN ORDRE DE REPARATION
    // =================================================

    elseif ($action === 'ajouter_ordre') {

        $signalementId = filter_var(
            $_POST['signalement_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $signalement = $signalementId
            ? $model->afficherParId($signalementId)
            : null;

        if (!$signalement) {

            http_response_code(404);
            echo 'Le signalement associé est introuvable.';
            return;

        } else {

            $resultat = $ordreController->ajouter($_POST);

            if (!empty($resultat['succes'])) {

                $ordreId = (int) $resultat['ordre_id'];

                header(
                    'Location: index.php?page=maintenance&action=details_ordre&id='
                    . urlencode($ordreId)
                    . '&success=7'
                );

                return;
            }

            $erreurs = $resultat['erreurs'] ?? [];
            $message = $resultat['message'] ?? '';

            require __DIR__ . '/views/backoffice/ajouter_ordre.php';
            return;
        }
    }


    // =================================================
    // 5.8 MODIFIER UN ORDRE DE REPARATION
    // =================================================

    elseif ($action === 'modifier_ordre') {

        $ordreId = filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$ordreId) {

            http_response_code(400);
            echo 'Identifiant d’ordre invalide.';
            return;
        }

        $resultat = $ordreController->modifier(
            $ordreId,
            $_POST
        );

        if (!empty($resultat['succes'])) {

            header(
                'Location: index.php?page=maintenance&action=details_ordre&id='
                . urlencode($ordreId)
                . '&success=8'
            );

            return;
        }

        $erreurs = $resultat['erreurs'] ?? [];
        $message = $resultat['message'] ?? '';

        $ordre = $ordreController->afficherParId($ordreId);

        if (!$ordre) {

            http_response_code(404);
            echo 'Ordre de réparation introuvable.';
            return;
        }

        $interventions = $ordreController
            ->afficherInterventions($ordreId);

        $historique = $ordreController
            ->afficherHistorique($ordreId);

        require __DIR__ . '/views/backoffice/details_ordre.php';
        return;
    }


    // =================================================
    // 5.9 CHANGER LE STATUT D'UN ORDRE
    // =================================================

    elseif ($action === 'changer_statut_ordre') {

        $ordreId = filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$ordreId) {

            http_response_code(400);
            echo 'Identifiant d’ordre invalide.';
            return;
        }

        $resultat = $ordreController->changerStatut(
            $ordreId,
            $_POST
        );

        if (!empty($resultat['succes'])) {

            header(
                'Location: index.php?page=maintenance&action=details_ordre&id='
                . urlencode($ordreId)
                . '&success=9'
            );

            return;
        }

        $erreurs = $resultat['erreurs'] ?? [];
        $message = $resultat['message'] ?? '';

        $ordre = $ordreController->afficherParId($ordreId);

        if (!$ordre) {

            http_response_code(404);
            echo 'Ordre de réparation introuvable.';
            return;
        }

        $interventions = $ordreController
            ->afficherInterventions($ordreId);

        $historique = $ordreController
            ->afficherHistorique($ordreId);

        require __DIR__ . '/views/backoffice/details_ordre.php';
        return;
    }


    // =================================================
    // 5.10 AJOUTER UN TECHNICIEN
    // =================================================

    elseif ($action === 'ajouter_technicien') {

        $resultat = $technicienController->ajouter($_POST);

        if (!empty($resultat['succes'])) {

            header('Location: index.php?page=maintenance&mpage=techniciens&success=10');
            return;
        }

        $message = $resultat['message'] ?? 'L’ajout du technicien a échoué.';
        $erreurs = $resultat['erreurs'] ?? [];
        $ancien = $_POST;
        $specialites = $technicienController->afficherSpecialites();

        require __DIR__ . '/views/backoffice/techniciens/ajouter.php';
        return;
    }


    // =================================================
    // 5.11 MODIFIER UN TECHNICIEN
    // =================================================

    elseif ($action === 'modifier_technicien') {

        $technicienId = filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$technicienId || $technicienId <= 0) {

            http_response_code(400);
            echo 'Identifiant du technicien invalide.';
            return;
        }

        $resultat = $technicienController->modifier(
            $technicienId,
            $_POST
        );

        if (!empty($resultat['succes'])) {

            header('Location: index.php?page=maintenance&mpage=techniciens&success=11');
            return;
        }

        $message = $resultat['message'] ?? 'La modification du technicien a échoué.';
        $erreurs = $resultat['erreurs'] ?? [];
        $technicien = $technicienController->afficherParId($technicienId);
        $specialites = $technicienController->afficherSpecialites();

        if (!$technicien) {

            http_response_code(404);
            echo 'Technicien introuvable.';
            return;
        }

        // Préserver les valeurs envoyées en cas d'erreur.
        $technicien = array_merge($technicien, $_POST);

        require __DIR__ . '/views/backoffice/techniciens/modifier.php';
        return;
    }


    // =================================================
    // 5.12 DESACTIVER UN TECHNICIEN
    // =================================================

    elseif ($action === 'desactiver_technicien') {

        $technicienId = filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$technicienId || $technicienId <= 0) {

            header('Location: index.php?page=maintenance&mpage=techniciens&error=13');
            return;
        }

        $resultat = $technicienController->desactiver($technicienId);

        if (!empty($resultat['succes'])) {

            header('Location: index.php?page=maintenance&mpage=techniciens&success=12');
            return;
        }

        header('Location: index.php?page=maintenance&mpage=techniciens&error=13');
        return;
    }

}


// =====================================================
// 6. AFFICHER LE FORMULAIRE DE MODIFICATION
//    D'UN SIGNALEMENT
// =====================================================

if (
    $_SERVER['REQUEST_METHOD'] === 'GET' &&
    $action === 'modifier'
) {

    if (!$id) {

        http_response_code(400);
        echo 'Identifiant de signalement invalide.';
        return;
    }

    $signalement = $model->afficherParId($id);

    if (!$signalement) {

        http_response_code(404);
        echo 'Signalement introuvable.';
        return;
    }

    $interventions = $interventionController
        ->afficherParSignalement($id);

    require __DIR__ . '/views/backoffice/modifier.php';
    return;
}


// =====================================================
// 7. AFFICHER LE FORMULAIRE DE CREATION D'UN ORDRE
// =====================================================

if (
    $_SERVER['REQUEST_METHOD'] === 'GET' &&
    $action === 'ajouter_ordre'
) {

    $signalementId = filter_var(
        $_GET['signalement_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $signalement = $signalementId
        ? $model->afficherParId($signalementId)
        : null;

    if (!$signalement) {

        http_response_code(404);
        echo 'Signalement introuvable.';
        return;
    }

    $erreurs = [];
    $message = '';

    require __DIR__ . '/views/backoffice/ajouter_ordre.php';
    return;
}


// =====================================================
// 8. AFFICHER LES DETAILS D'UN ORDRE
// =====================================================

if (
    $_SERVER['REQUEST_METHOD'] === 'GET' &&
    $action === 'details_ordre'
) {

    $ordreId = filter_var(
        $_GET['id'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$ordreId) {

        http_response_code(400);
        echo 'Identifiant d’ordre invalide.';
        return;
    }

    $ordre = $ordreController->afficherParId($ordreId);

    if (!$ordre) {

        http_response_code(404);
        echo 'Ordre de réparation introuvable.';
        return;
    }

    $interventions = $ordreController
        ->afficherInterventions($ordreId);

    $historique = $ordreController
        ->afficherHistorique($ordreId);

    $message = '';
    $erreurs = [];

    require __DIR__ . '/views/backoffice/details_ordre.php';
    return;
}


// =====================================================
// 9.1 GESTION DES TECHNICIENS
// =====================================================

// Afficher la liste des techniciens et gérer la recherche multicritère.
if ($page === 'techniciens') {

    $criteresTechniciens = [
        'nom' => trim($_GET['nom'] ?? ''),
        'disponibilite' => trim($_GET['disponibilite'] ?? ''),
        'specialite_id' => $_GET['specialite_id'] ?? ''
    ];

    $rechercheDemandee =
        $criteresTechniciens['nom'] !== '' ||
        $criteresTechniciens['disponibilite'] !== '' ||
        $criteresTechniciens['specialite_id'] !== '';

    $techniciens = $rechercheDemandee
        ? $technicienController->rechercher($criteresTechniciens)
        : $technicienController->afficherTous();

    $specialites = $technicienController->afficherSpecialites();

    require __DIR__ . '/views/backoffice/techniciens/index.php';
    return;
}


// Afficher le formulaire d'ajout d'un technicien.
if (
    $_SERVER['REQUEST_METHOD'] === 'GET' &&
    $action === 'ajouter_technicien'
) {

    $erreurs = [];
    $message = '';
    $ancien = [];
    $specialites = $technicienController->afficherSpecialites();

    require __DIR__ . '/views/backoffice/techniciens/ajouter.php';
    return;
}


// Afficher le formulaire de modification d'un technicien.
if (
    $_SERVER['REQUEST_METHOD'] === 'GET' &&
    $action === 'modifier_technicien'
) {

    $technicienId = filter_var(
        $_GET['id'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$technicienId || $technicienId <= 0) {

        http_response_code(400);
        echo 'Identifiant du technicien invalide.';
        return;
    }

    $technicien = $technicienController->afficherParId($technicienId);

    if (!$technicien) {

        http_response_code(404);
        echo 'Technicien introuvable.';
        return;
    }

    $erreurs = [];
    $message = '';
    $specialites = $technicienController->afficherSpecialites();

    require __DIR__ . '/views/backoffice/techniciens/modifier.php';
    return;
}


// =====================================================
// 9. PAGE D'ACCUEIL DU FRONT-OFFICE
// =====================================================

if ($page === 'accueil') {

    require __DIR__ . '/views/frontoffice/accueil.php';
    return;
}


// =====================================================
// 10. PAGE DE SIGNALEMENT
// =====================================================

if ($page === 'frontoffice') {

    require __DIR__ . '/views/frontoffice/signaler_panne.php';
    return;
}


// =====================================================
// 11. PAGE DE CONFIRMATION
// =====================================================

if ($page === 'confirmation') {

    $reference = trim($_GET['reference'] ?? '');

    if ($reference !== '') {

        $signalement = $model->afficherParReference($reference);
    }

    if (!$signalement) {

        $message = 'Référence de signalement invalide ou introuvable.';
    }

    require __DIR__ . '/views/frontoffice/confirmation.php';
    return;
}

// =====================================================
// 12. SUIVRE UN SIGNALEMENT — FO2
// =====================================================

if ($page === 'suivre') {

    $reference = trim(
        $_POST['reference_signalement']
        ?? $_GET['reference']
        ?? ''
    );

    $signalement = null;
    $ordre = null;
    $interventions = [];
    $historiqueOrdre = [];
    $chronologie = [];
    $notifications = [];
    $message = '';

    if ($reference !== '') {

        $resultat = $controller->rechercherParReference($reference);

        if (!empty($resultat['succes'])) {

            $signalement = $resultat['signalement'];

            $signalementId = (int) $signalement['id'];

            // 1. Récupérer l'ordre de réparation associé.
            $ordre = $ordreController->afficherParSignalement(
                $signalementId
            );

            // 2. Récupérer toutes les interventions.
            $interventions = $interventionController
                ->afficherParSignalement($signalementId);

            // 3. Récupérer l'historique de l'ordre.
            if (!empty($ordre['id'])) {

                $historiqueOrdre = $ordreController
                    ->afficherHistorique($ordre['id']);
            }

            // 4. Construire la chronologie.
            $chronologie = [];

            // Événement : signalement enregistré.
            $chronologie[] = [
                'date' => $signalement['date_signalement'],
                'titre' => 'Signalement enregistré',
                'description' => 'La déclaration de panne a été enregistrée.',
                'type' => 'signalement'
            ];

            // Événements : historique de l'ordre.
            foreach ($historiqueOrdre as $historique) {

                $description = $historique['commentaire']
                    ?: 'Mise à jour du statut de l’ordre de réparation.';

                $chronologie[] = [
                    'date' => $historique['date_modification'],
                    'titre' => 'Statut de l’ordre : '
                        . $historique['nouveau_statut'],
                    'description' => $description,
                    'type' => 'ordre'
                ];
            }

            // Événements : interventions et affectations.
            foreach ($interventions as &$intervention) {

                $chronologie[] = [
                    'date' => $intervention['date_intervention'],
                    'titre' => 'Intervention enregistrée',
                    'description' => 'Diagnostic : '
                        . $intervention['diagnostic'],
                    'type' => 'intervention'
                ];

                // Récupérer les affectations.
                $intervention['affectations'] =
                    $interventionController->afficherAffectations(
                        $intervention['id']
                    );

                // Récupérer l'historique des affectations.
                $intervention['historique_affectations'] =
                    $interventionController->afficherHistoriqueAffectations(
                        $intervention['id']
                    );

                foreach (
                    $intervention['historique_affectations']
                    as $historiqueAffectation
                ) {

                    $chronologie[] = [
                        'date' => $historiqueAffectation['date_operation'],
                        'titre' => 'Affectation technicien : '
                            . $historiqueAffectation['operation'],
                        'description' => $historiqueAffectation['details']
                            ?: 'Opération enregistrée sur une affectation.',
                        'type' => 'affectation'
                    ];
                }
            }

            unset($intervention);

            // 5. Trier tous les événements du plus récent au plus ancien.
            usort($chronologie, function ($a, $b) {

                return strtotime($b['date']) <=> strtotime($a['date']);
            });

            // 6. Générer les notifications à partir des événements réels.
            $notifications = array_slice($chronologie, 0, 5);

        } else {

            $message = $resultat['message']
                ?? 'Aucun signalement ne correspond à cette référence.';
        }

    } else {

        $message = 'Veuillez saisir votre référence de signalement.';
    }

    require __DIR__ . '/views/frontoffice/suivre_signalement.php';
    return;
}


// =====================================================
// 13. TABLEAU DE BORD DU BACK-OFFICE
// =====================================================

if ($page === 'backoffice') {

    $donneesDashboard = $dashboardController->afficherTableauDeBord();

    $indicateurs = $donneesDashboard['indicateurs'];

    $evolution = $donneesDashboard['evolution'];

    $repartitionGravite = $donneesDashboard['repartitionGravite'];

    $signalementsPrioritaires = $donneesDashboard['signalementsPrioritaires'];

    $interventionsEnCours = $donneesDashboard['interventionsEnCours'];

    $derniersSignalements = $donneesDashboard['derniersSignalements'];

    require __DIR__ . '/views/backoffice/index.php';

    return;
}


// =====================================================
// 14. LISTE DES SIGNALEMENTS
// =====================================================

if ($page === 'signalements') {

    $signalements = $model->afficherTous();

    if (!is_array($signalements)) {
        $signalements = [];
    }

    require __DIR__ . '/views/backoffice/signalements.php';
    return;
}


// =====================================================
// 15. LISTE DES ORDRES DE REPARATION
// =====================================================

if ($page === 'ordres_reparation') {

    $ordres = $ordreController->afficherTous();

    if (!is_array($ordres)) {
        $ordres = [];
    }

    require __DIR__ . '/views/backoffice/ordres_reparation.php';
    return;
}


// =====================================================
// 16. PAGE 404
// =====================================================

http_response_code(404);

echo '<!DOCTYPE html>';
echo '<html lang="fr">';
echo '<head>';
echo '<meta charset="UTF-8">';
echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
echo '<title>Erreur 404 - URBIX</title>';
echo '</head>';

echo '<body>';

echo '<h1>Erreur 404</h1>';
echo '<p>La page demandée est introuvable.</p>';

echo '<a href="index.php?page=maintenance&mpage=accueil">Retour à l’accueil</a>';

echo '</body>';
echo '</html>';

return;