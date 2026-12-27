<?php

require_once __DIR__ . '/../models/ordre_reparation.php';

class OrdreReparationController
{
    private $model;

    private $prioritesAutorisees = [
        'Faible',
        'Normale',
        'Haute',
        'Urgente'
    ];

    private $statutsAutorises = [
        'Créé',
        'Planifié',
        'En cours',
        'Suspendu',
        'Terminé',
        'Annulé'
    ];


    // =====================================================
    // 1. CONSTRUCTEUR
    // =====================================================

    public function __construct()
    {
        $this->model = new OrdreReparation();
    }


    // =====================================================
    // 2. AJOUTER UN ORDRE DE REPARATION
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

        $donnees = $this->normaliserDonnees($donnees);

        $donnees['signalement_id'] = $this->validerIdentifiant(
            $donnees['signalement_id']
        );

        if (
            isset($donnees['administrateur_id']) &&
            $donnees['administrateur_id'] !== ''
        ) {
            $donnees['administrateur_id'] = $this->validerIdentifiant(
                $donnees['administrateur_id']
            );

            if ($donnees['administrateur_id'] === false) {
                return [
                    'succes' => false,
                    'message' => 'L’identifiant de l’administrateur est invalide.'
                ];
            }
        } else {
            $donnees['administrateur_id'] = null;
        }

        $ordreId = $this->model->ajouter($donnees);

        if (!$ordreId) {
            return [
                'succes' => false,
                'message' => 'La création de l’ordre de réparation a échoué. Vérifiez le signalement et assurez-vous qu’il ne possède pas déjà un ordre.'
            ];
        }

        return [
            'succes' => true,
            'message' => 'L’ordre de réparation a été créé avec succès.',
            'ordre_id' => $ordreId
        ];
    }


    // =====================================================
    // 3. MODIFIER UN ORDRE DE REPARATION
    // =====================================================

    public function modifier($id, $donnees)
    {
        $id = $this->validerIdentifiant($id);

        if ($id === false) {
            return [
                'succes' => false,
                'message' => 'Identifiant de l’ordre de réparation invalide.'
            ];
        }

        $erreurs = $this->valider($donnees, false);

        if (!empty($erreurs)) {
            return [
                'succes' => false,
                'erreurs' => $erreurs
            ];
        }

        $donnees = $this->normaliserDonnees($donnees);

        if (
            isset($donnees['administrateur_id']) &&
            $donnees['administrateur_id'] !== ''
        ) {
            $donnees['administrateur_id'] = $this->validerIdentifiant(
                $donnees['administrateur_id']
            );

            if ($donnees['administrateur_id'] === false) {
                return [
                    'succes' => false,
                    'message' => 'L’identifiant de l’administrateur est invalide.'
                ];
            }
        } else {
            $donnees['administrateur_id'] = null;
        }

        $succes = $this->model->modifier($id, $donnees);

        if (!$succes) {
            return [
                'succes' => false,
                'message' => 'La modification de l’ordre de réparation a échoué. Vérifiez son statut et les informations saisies.'
            ];
        }

        return [
            'succes' => true,
            'message' => 'L’ordre de réparation a été modifié avec succès.'
        ];
    }


    // =====================================================
    // 4. CHANGER LE STATUT D'UN ORDRE
    // =====================================================

    public function changerStatut($id, $donnees)
    {
        $id = $this->validerIdentifiant($id);

        if ($id === false) {
            return [
                'succes' => false,
                'message' => 'Identifiant de l’ordre de réparation invalide.'
            ];
        }

        if (!is_array($donnees)) {
            return [
                'succes' => false,
                'message' => 'Les données transmises sont invalides.'
            ];
        }

        if (
            !isset($donnees['statut']) ||
            !is_string($donnees['statut'])
        ) {
            return [
                'succes' => false,
                'message' => 'Le nouveau statut de l’ordre est obligatoire.'
            ];
        }

        $nouveauStatut = trim($donnees['statut']);

        if (!in_array(
            $nouveauStatut,
            $this->statutsAutorises,
            true
        )) {
            return [
                'succes' => false,
                'message' => 'Le statut sélectionné est invalide.'
            ];
        }

        $donnees['commentaire'] = isset($donnees['commentaire'])
            && is_string($donnees['commentaire'])
            ? trim($donnees['commentaire'])
            : '';

        if (
            isset($donnees['administrateur_id']) &&
            $donnees['administrateur_id'] !== ''
        ) {
            $donnees['administrateur_id'] = $this->validerIdentifiant(
                $donnees['administrateur_id']
            );

            if ($donnees['administrateur_id'] === false) {
                return [
                    'succes' => false,
                    'message' => 'L’identifiant de l’administrateur est invalide.'
                ];
            }
        } else {
            $donnees['administrateur_id'] = null;
        }

        if (
            $nouveauStatut === 'Annulé' &&
            $donnees['commentaire'] === ''
        ) {
            return [
                'succes' => false,
                'message' => 'Le motif d’annulation est obligatoire.'
            ];
        }

        $succes = $this->model->changerStatut(
            $id,
            $nouveauStatut,
            $donnees
        );

        if (!$succes) {
            return [
                'succes' => false,
                'message' => 'Le changement de statut a échoué. Vérifiez les règles de gestion et les interventions associées.'
            ];
        }

        return [
            'succes' => true,
            'message' => 'Le statut de l’ordre de réparation a été modifié avec succès.'
        ];
    }


    // =====================================================
    // 5. AFFICHER TOUS LES ORDRES DE REPARATION
    // =====================================================

    public function afficherTous()
    {
        return $this->model->afficherTous();
    }


    // =====================================================
    // 6. AFFICHER UN ORDRE PAR SON IDENTIFIANT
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
    // 7. AFFICHER UN ORDRE PAR SIGNALEMENT
    // =====================================================

    public function afficherParSignalement($signalementId)
    {
        $signalementId = $this->validerIdentifiant(
            $signalementId
        );

        if ($signalementId === false) {
            return false;
        }

        return $this->model->afficherParSignalement(
            $signalementId
        );
    }


    // =====================================================
    // 8. AFFICHER LES INTERVENTIONS D'UN ORDRE
    // =====================================================

    public function afficherInterventions($ordreId)
    {
        $ordreId = $this->validerIdentifiant($ordreId);

        if ($ordreId === false) {
            return [];
        }

        return $this->model->afficherInterventions($ordreId);
    }


    // =====================================================
    // 9. AFFICHER L'HISTORIQUE D'UN ORDRE
    // =====================================================

    public function afficherHistorique($ordreId)
    {
        $ordreId = $this->validerIdentifiant($ordreId);

        if ($ordreId === false) {
            return [];
        }

        return $this->model->afficherHistorique($ordreId);
    }


    // =====================================================
    // 10. SUPPRIMER UN ORDRE DE REPARATION
    // =====================================================

    public function supprimer($id)
    {
        $id = $this->validerIdentifiant($id);

        if ($id === false) {
            return [
                'succes' => false,
                'message' => 'Identifiant de l’ordre de réparation invalide.'
            ];
        }

        /*
         * La suppression physique est interdite.
         * L'annulation permet de conserver l'ordre et son historique.
         */

        $succes = $this->model->supprimer($id);

        if (!$succes) {
            return [
                'succes' => false,
                'message' => 'La suppression physique de l’ordre est interdite afin de préserver son historique. Vous pouvez annuler cet ordre.'
            ];
        }

        return [
            'succes' => true,
            'message' => 'L’ordre de réparation a été supprimé avec succès.'
        ];
    }


    // =====================================================
    // 11. VALIDER UN IDENTIFIANT
    // =====================================================

    private function validerIdentifiant($id)
    {
        $idValide = filter_var(
            $id,
            FILTER_VALIDATE_INT
        );

        if ($idValide === false || $idValide <= 0) {
            return false;
        }

        return $idValide;
    }


    // =====================================================
    // 12. NORMALISER LES DONNEES
    // =====================================================

    private function normaliserDonnees($donnees)
    {
        $champsTextuels = [
            'commentaire',
            'priorite',
            'statut'
        ];

        foreach ($champsTextuels as $champ) {

            if (
                isset($donnees[$champ]) &&
                is_string($donnees[$champ])
            ) {
                $donnees[$champ] = trim($donnees[$champ]);
            }
        }

        if (
            isset($donnees['date_prevue']) &&
            is_string($donnees['date_prevue'])
        ) {
            $donnees['date_prevue'] = trim(
                $donnees['date_prevue']
            );
        }

        return $donnees;
    }


    // =====================================================
    // 13. VALIDER LES DONNEES D'UN ORDRE DE REPARATION
    // =====================================================

    private function valider($donnees, $verifierSignalement = true)
    {
        $erreurs = [];

        if (!is_array($donnees)) {
            return ['Les données transmises sont invalides.'];
        }

        // Vérifier le signalement lors de la création.
        if ($verifierSignalement) {

            $signalementId = $this->validerIdentifiant(
                $donnees['signalement_id'] ?? null
            );

            if ($signalementId === false) {
                $erreurs[] = 'Le signalement associé est invalide.';
            }
        }

        // Vérifier la priorité si elle est fournie.
        if (array_key_exists('priorite', $donnees)) {

            if (
                !is_string($donnees['priorite']) ||
                !in_array(
                    trim($donnees['priorite']),
                    $this->prioritesAutorisees,
                    true
                )
            ) {
                $erreurs[] = 'La priorité sélectionnée est invalide.';
            }
        }

        // Vérifier la date prévue si elle est fournie.
        if (array_key_exists('date_prevue', $donnees)) {

            if (
                $donnees['date_prevue'] !== null &&
                $donnees['date_prevue'] !== '' &&
                (
                    !is_string($donnees['date_prevue']) ||
                    $this->validerDate($donnees['date_prevue']) === false
                )
            ) {
                $erreurs[] = 'La date prévue de réparation est invalide.';
            }
        }

        // Vérifier l'identifiant de l'administrateur.
        if (
            isset($donnees['administrateur_id']) &&
            $donnees['administrateur_id'] !== ''
        ) {

            if (
                $this->validerIdentifiant(
                    $donnees['administrateur_id']
                ) === false
            ) {
                $erreurs[] = 'L’identifiant de l’administrateur est invalide.';
            }
        }

        // Vérifier le commentaire.
        if (
            isset($donnees['commentaire']) &&
            !is_string($donnees['commentaire'])
        ) {
            $erreurs[] = 'Le commentaire doit être une chaîne de caractères.';
        }

        return $erreurs;
    }


    // =====================================================
    // 14. VALIDER LE FORMAT DE LA DATE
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
}
