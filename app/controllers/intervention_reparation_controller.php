<?php

require_once __DIR__ . '/../models/intervention_reparation.php';

class InterventionReparationController
{
    private $model;

    private $etatsAutorises = [
        'Réparée',
        'Non réparée',
        'En attente'
    ];

    // =====================================================
    // 1. CONSTRUCTEUR
    // =====================================================

    public function __construct()
    {
        $this->model = new InterventionReparation();
    }


    // =====================================================
    // 2. AJOUTER UNE INTERVENTION
    // =====================================================

    public function ajouter($donnees)
    {
        $erreurs = $this->valider($donnees, true);

        if (!empty($erreurs)) {
            return [
                'succes' => false,
                'erreurs' => $erreurs
            ];
        }

        $donnees['signalement_id'] = $this->validerIdentifiant(
            $donnees['signalement_id']
        );

        // Gestion facultative de l'ordre de réparation
        if (
            isset($donnees['ordre_reparation_id']) &&
            $donnees['ordre_reparation_id'] !== ''
        ) {
            $donnees['ordre_reparation_id'] = $this->validerIdentifiant(
                $donnees['ordre_reparation_id']
            );

            if ($donnees['ordre_reparation_id'] === false) {
                return [
                    'succes' => false,
                    'message' => 'L’identifiant de l’ordre de réparation est invalide.'
                ];
            }
        } else {
            $donnees['ordre_reparation_id'] = null;
        }

        $donnees = $this->normaliserDonnees($donnees);

        $succes = $this->model->ajouter($donnees);

        if (!$succes) {
            return [
                'succes' => false,
                'message' => 'L’enregistrement de l’intervention a échoué. Vérifiez les données saisies et les relations avec le signalement et l’ordre de réparation.'
            ];
        }

        return [
            'succes' => true,
            'message' => 'L’intervention a été enregistrée avec succès.'
        ];
    }


    // =====================================================
    // 3. MODIFIER UNE INTERVENTION
    // =====================================================

    public function modifier($id, $donnees)
    {
        $id = $this->validerIdentifiant($id);

        if ($id === false) {
            return [
                'succes' => false,
                'message' => 'Identifiant de l’intervention invalide.'
            ];
        }

        $erreurs = $this->valider($donnees, false);

        if (!empty($erreurs)) {
            return [
                'succes' => false,
                'erreurs' => $erreurs
            ];
        }

        // Gestion facultative de l'ordre de réparation
        if (
            isset($donnees['ordre_reparation_id']) &&
            $donnees['ordre_reparation_id'] !== ''
        ) {
            $donnees['ordre_reparation_id'] = $this->validerIdentifiant(
                $donnees['ordre_reparation_id']
            );

            if ($donnees['ordre_reparation_id'] === false) {
                return [
                    'succes' => false,
                    'message' => 'L’identifiant de l’ordre de réparation est invalide.'
                ];
            }
        } elseif (array_key_exists('ordre_reparation_id', $donnees)) {
            $donnees['ordre_reparation_id'] = null;
        }

        $donnees = $this->normaliserDonnees($donnees);

        $succes = $this->model->modifier($id, $donnees);

        if (!$succes) {
            return [
                'succes' => false,
                'message' => 'La modification de l’intervention a échoué.'
            ];
        }

        return [
            'succes' => true,
            'message' => 'L’intervention a été modifiée avec succès.'
        ];
    }


    // =====================================================
    // 4. SUPPRIMER UNE INTERVENTION
    // =====================================================

    public function supprimer($id)
    {
        $id = $this->validerIdentifiant($id);

        if ($id === false) {
            return [
                'succes' => false,
                'message' => 'Identifiant de l’intervention invalide.'
            ];
        }

        $succes = $this->model->supprimer($id);

        if (!$succes) {
            return [
                'succes' => false,
                'message' => 'La suppression de l’intervention a échoué.'
            ];
        }

        return [
            'succes' => true,
            'message' => 'L’intervention a été supprimée avec succès.'
        ];
    }


    // =====================================================
    // 5. AFFICHER UNE INTERVENTION PAR SON ID
    // =====================================================

    public function afficherParId($id)
    {
        $id = $this->validerIdentifiant($id);

        if ($id === false) {
            return false;
        }

        return $this->model->afficherParId($id);
    }


    // =====================================================
    // 6. AFFICHER L'HISTORIQUE D'UN SIGNALEMENT
    // =====================================================

    public function afficherParSignalement($signalementId)
    {
        $signalementId = $this->validerIdentifiant($signalementId);

        if ($signalementId === false) {
            return [];
        }

        return $this->model->afficherParSignalement($signalementId);
    }


    // =====================================================
    // 7. VALIDER UN IDENTIFIANT
    // =====================================================

    private function validerIdentifiant($id)
    {
        $idValide = filter_var($id, FILTER_VALIDATE_INT);

        if ($idValide === false || $idValide <= 0) {
            return false;
        }

        return $idValide;
    }


    // =====================================================
    // 8. NORMALISER LES DONNEES
    // =====================================================

    private function normaliserDonnees($donnees)
    {
        $champsTextuels = [
            'diagnostic',
            'actions_reparation',
            'resultat_intervention'
        ];

        foreach ($champsTextuels as $champ) {
            if (isset($donnees[$champ]) && is_string($donnees[$champ])) {
                $donnees[$champ] = trim($donnees[$champ]);
            }
        }

        if (
            isset($donnees['etat_intervention']) &&
            is_string($donnees['etat_intervention'])
        ) {
            $donnees['etat_intervention'] = trim(
                $donnees['etat_intervention']
            );
        }

        return $donnees;
    }


    // =====================================================
    // 9. VALIDER LES DONNEES D'UNE INTERVENTION
    // =====================================================

    private function valider($donnees, $verifierSignalement = true)
    {
        $erreurs = [];

        if (!is_array($donnees)) {
            return ['Les données transmises sont invalides.'];
        }

        if ($verifierSignalement) {
            $signalementId = $this->validerIdentifiant(
                $donnees['signalement_id'] ?? null
            );

            if ($signalementId === false) {
                $erreurs[] = 'Le signalement associé est invalide.';
            }
        }

        // Vérification facultative de l'ordre de réparation
        if (
            isset($donnees['ordre_reparation_id']) &&
            $donnees['ordre_reparation_id'] !== ''
        ) {
            if (
                $this->validerIdentifiant(
                    $donnees['ordre_reparation_id']
                ) === false
            ) {
                $erreurs[] = 'L’ordre de réparation associé est invalide.';
            }
        }

        $champsObligatoires = [
            'diagnostic' => 'Le diagnostic',
            'actions_reparation' => 'Les actions de réparation',
            'etat_intervention' => 'L’état de l’intervention',
            'resultat_intervention' => 'Le résultat de l’intervention'
        ];

        foreach ($champsObligatoires as $champ => $libelle) {
            if (
                !isset($donnees[$champ]) ||
                !is_string($donnees[$champ]) ||
                trim($donnees[$champ]) === ''
            ) {
                $erreurs[] = $libelle . ' est obligatoire.';
            }
        }

        if (isset($donnees['etat_intervention'])) {
            if (
                !is_string($donnees['etat_intervention']) ||
                !in_array(
                    trim($donnees['etat_intervention']),
                    $this->etatsAutorises,
                    true
                )
            ) {
                $erreurs[] = 'L’état de l’intervention sélectionné est invalide.';
            }
        }

        if (array_key_exists('date_intervention', $donnees)) {
            if (
                !is_string($donnees['date_intervention']) ||
                $this->validerDate($donnees['date_intervention']) === false
            ) {
                $erreurs[] = 'La date de l’intervention est invalide.';
            }
        }

        return $erreurs;
    }


    // =====================================================
    // 10. VALIDER LE FORMAT DE LA DATE
    // =====================================================

    private function validerDate($date)
    {
        if (!is_string($date) || trim($date) === '') {
            return false;
        }

        $formats = [
            'Y-m-d\TH:i',
            'Y-m-d\TH:i:s',
            'Y-m-d H:i:s'
        ];

        foreach ($formats as $format) {
            $dateObjet = DateTime::createFromFormat(
                '!' . $format,
                $date
            );

            $erreurs = DateTime::getLastErrors();

            if (
                $dateObjet !== false &&
                (
                    $erreurs === false ||
                    (
                        $erreurs['warning_count'] === 0 &&
                        $erreurs['error_count'] === 0
                    )
                ) &&
                $dateObjet->format($format) === $date
            ) {
                return true;
            }
        }

        return false;
    }

        // =====================================================
    // 14. GESTION DES AFFECTATIONS DES TECHNICIENS
    // =====================================================

    /**
     * Récupérer les techniciens disponibles pour une intervention.
     */
    public function afficherTechniciensDisponibles($interventionId)
    {
        return $this->model->afficherTechniciensDisponibles(
            $interventionId
        );
    }

    /**
 * Obtenir les recommandations intelligentes de techniciens
 * pour une intervention.
 */
public function recommanderTechniciens($interventionId)
{
    // Vérifier la validité de l'identifiant
    $interventionId = $this->validerIdentifiant($interventionId);

    if ($interventionId === false) {
        return [];
    }

    // Récupérer les recommandations depuis le modèle
    return $this->model->recommanderTechniciens($interventionId);
}
     /**
 * Afficher les techniciens déjà affectés à une intervention.
 */
public function afficherAffectations($interventionId)
{
    $interventionId = $this->validerIdentifiant($interventionId);

    if ($interventionId === false) {
        return [];
    }

    return $this->model->afficherAffectations(
        $interventionId
    );
}

    /**
     * Affecter un ou plusieurs techniciens à une intervention.
     */
    public function affecterTechniciens($interventionId, $techniciensIds)
    {
        if (
            !is_array($techniciensIds) ||
            empty($techniciensIds)
        ) {
            return [
                'succes' => false,
                'message' => 'Veuillez sélectionner au moins un technicien.'
            ];
        }

        $succes = $this->model->affecterTechniciens(
            $interventionId,
            $techniciensIds
        );

        return [
            'succes' => $succes,
            'message' => $succes
                ? 'Les techniciens ont été affectés avec succès.'
                : 'L’affectation des techniciens a échoué.'
        ];
    }


    /**
     * Consulter l'historique des affectations d'une intervention.
     */
    public function afficherHistoriqueAffectations($interventionId)
    {
        return $this->model->afficherHistoriqueAffectations(
            $interventionId
        );
    }
}
