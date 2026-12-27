<?php

require_once __DIR__ . '/../../config/database.php';

class InterventionReparation
{
    private $connexion;
    private $table = "intervention_reparation";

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
        $database = new Database();
        $this->connexion = $database->getConnection();
    }


    // =====================================================
    // 2. VALIDATION DES IDENTIFIANTS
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
    // 3. VALIDATION DES DONNEES
    // =====================================================

    private function validerDonnees($donnees)
    {
        if (!is_array($donnees)) {
            return false;
        }

        $champsObligatoires = [
            'diagnostic',
            'actions_reparation',
            'resultat_intervention',
            'etat_intervention'
        ];

        foreach ($champsObligatoires as $champ) {

            if (
                !isset($donnees[$champ]) ||
                !is_string($donnees[$champ]) ||
                trim($donnees[$champ]) === ''
            ) {
                return false;
            }
        }

        if (!in_array(
            $donnees['etat_intervention'],
            $this->etatsAutorises,
            true
        )) {
            return false;
        }

        return true;
    }


    // =====================================================
    // 4. VALIDATION ET NORMALISATION DE LA DATE
    // =====================================================

    private function normaliserDate($date)
    {
        if (!is_string($date) || trim($date) === '') {
            return false;
        }

        $date = trim($date);

        // Formats acceptés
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
                return $dateObjet->format('Y-m-d H:i:s');
            }
        }

        return false;
    }


    // =====================================================
    // 5. VERROUILLER UN SIGNALEMENT
    // =====================================================

    private function verrouillerSignalement($signalementId)
    {
        $sql = "SELECT id
                FROM signalement_panne
                WHERE id = :id
                FOR UPDATE";

        $stmt = $this->connexion->prepare($sql);

        $stmt->execute([
            ':id' => $signalementId
        ]);

        return $stmt->fetch();
    }


    // =====================================================
    // 5.1. VALIDER ET VERROUILLER UN ORDRE DE REPARATION
    // =====================================================

    private function normaliserOrdreReparationId($ordreReparationId)
    {
        // Une intervention peut rester sans ordre associé.
        if (
            $ordreReparationId === null ||
            $ordreReparationId === ''
        ) {
            return null;
        }

        return $this->validerIdentifiant($ordreReparationId);
    }


    private function verrouillerOrdreReparation(
        $ordreReparationId,
        $signalementId
    ) {
        $sql = "SELECT id
                FROM ordre_reparation
                WHERE id = :ordre_id
                  AND signalement_id = :signalement_id
                FOR UPDATE";

        $stmt = $this->connexion->prepare($sql);

        $stmt->execute([
            ':ordre_id' => $ordreReparationId,
            ':signalement_id' => $signalementId
        ]);

        return $stmt->fetch();
    }


    // =====================================================
    // 6. RECUPERER UNE INTERVENTION AVEC VERROUILLAGE
    // =====================================================

    private function recupererInterventionVerrouillee($id)
    {
        /*
         * Première lecture pour identifier le signalement
         * auquel appartient l'intervention.
         */

        $sql = "SELECT signalement_id
                FROM " . $this->table . "
                WHERE id = :id";

        $stmt = $this->connexion->prepare($sql);

        $stmt->execute([
            ':id' => $id
        ]);

        $interventionInitiale = $stmt->fetch();

        if (!$interventionInitiale) {
            return false;
        }

        $signalementId = (int) $interventionInitiale['signalement_id'];

        /*
         * Verrouiller d'abord le signalement parent.
         */

        if (!$this->verrouillerSignalement($signalementId)) {
            return false;
        }

        /*
         * Récupérer ensuite l'intervention avec verrouillage.
         */

        $sql = "SELECT *
                FROM " . $this->table . "
                WHERE id = :id
                FOR UPDATE";

        $stmt = $this->connexion->prepare($sql);

        $stmt->execute([
            ':id' => $id
        ]);

        $intervention = $stmt->fetch();

        /*
         * Vérifier que l'intervention appartient toujours
         * au même signalement.
         */

        if (
            !$intervention ||
            (int) $intervention['signalement_id'] !== $signalementId
        ) {
            return false;
        }

        return $intervention;
    }


    // =====================================================
    // 7. AJOUTER UNE INTERVENTION
    // =====================================================

    public function ajouter($donnees)
    {
        try {

            // Vérifier les données
            if (!$this->validerDonnees($donnees)) {
                return false;
            }

            // Vérifier l'identifiant du signalement
            $signalementId = $this->validerIdentifiant(
                $donnees['signalement_id'] ?? null
            );

            if ($signalementId === false) {
                return false;
            }

            // Récupérer l'ordre éventuellement transmis.
            $ordreReparationId = $this->normaliserOrdreReparationId(
                $donnees['ordre_reparation_id'] ?? null
            );

            if ($ordreReparationId === false) {
                return false;
            }

            // Vérifier la date
            $dateIntervention = $this->normaliserDate(
                $donnees['date_intervention']
                ?? date('Y-m-d H:i:s')
            );

            if ($dateIntervention === false) {
                return false;
            }

            // Démarrer la transaction
            $this->connexion->beginTransaction();

            // Vérifier et verrouiller le signalement
            if (!$this->verrouillerSignalement($signalementId)) {

                $this->connexion->rollBack();

                return false;
            }


            // =================================================
            // RECUPERATION AUTOMATIQUE DE L'ORDRE DE REPARATION
            // =================================================

            /*
             * Si aucun ordre n'a été transmis par le formulaire,
             * rechercher automatiquement l'ordre associé
             * au signalement concerné.
             */

            if ($ordreReparationId === null) {

                $sql = "SELECT id
                        FROM ordre_reparation
                        WHERE signalement_id = :signalement_id
                        FOR UPDATE";

                $stmt = $this->connexion->prepare($sql);

                $stmt->execute([
                    ':signalement_id' => $signalementId
                ]);

                $ordreTrouve = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($ordreTrouve) {

                    $ordreReparationId = (int) $ordreTrouve['id'];
                }
            }


            // =================================================
            // VERIFICATION DE L'APPARTENANCE DE L'ORDRE
            // =================================================

            /*
             * Vérifier que l'ordre appartient bien au même
             * signalement avant d'enregistrer l'intervention.
             */

            if (
                $ordreReparationId !== null &&
                !$this->verrouillerOrdreReparation(
                    $ordreReparationId,
                    $signalementId
                )
            ) {

                $this->connexion->rollBack();

                return false;
            }


            // =================================================
            // INSERTION DE L'INTERVENTION
            // =================================================

            $sql = "INSERT INTO " . $this->table . "
                    (
                        signalement_id,
                        ordre_reparation_id,
                        date_intervention,
                        diagnostic,
                        actions_reparation,
                        etat_intervention,
                        resultat_intervention
                    )
                    VALUES
                    (
                        :signalement_id,
                        :ordre_reparation_id,
                        :date_intervention,
                        :diagnostic,
                        :actions_reparation,
                        :etat_intervention,
                        :resultat_intervention
                    )";

            $stmt = $this->connexion->prepare($sql);

            $stmt->execute([

                ':signalement_id' => $signalementId,

                ':ordre_reparation_id' => $ordreReparationId,

                ':date_intervention' => $dateIntervention,

                ':diagnostic' => trim($donnees['diagnostic']),

                ':actions_reparation' =>
                    trim($donnees['actions_reparation']),

                ':etat_intervention' =>
                    $donnees['etat_intervention'],

                ':resultat_intervention' =>
                    trim($donnees['resultat_intervention'])

            ]);


            // Recalculer automatiquement le statut du signalement
            $this->mettreAJourStatutSignalement(
                $signalementId
            );


            // Valider la transaction
            $this->connexion->commit();

            return true;

        } catch (Throwable $e) {

            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }

            error_log(
                "Erreur ajout intervention : " . $e->getMessage()
            );

            return false;
        }
    }


    // =====================================================
    // 8. AFFICHER TOUTES LES INTERVENTIONS AVEC JOIN
    // =====================================================

    public function afficherTous()
    {
        $sql = "SELECT
                    i.*,
                    s.reference_signalement,
                    s.type_transport,
                    s.reference_transport,
                    s.type_panne,
                    s.statut AS statut_signalement,
                    o.reference_ordre,
                    o.priorite AS priorite_ordre,
                    o.statut AS statut_ordre

                FROM " . $this->table . " i

                INNER JOIN signalement_panne s
                    ON i.signalement_id = s.id

                LEFT JOIN ordre_reparation o
                    ON i.ordre_reparation_id = o.id

                ORDER BY i.date_intervention DESC, i.id DESC";

        $stmt = $this->connexion->prepare($sql);

        $stmt->execute();

        return $stmt->fetchAll();
    }


    // =====================================================
    // 9. AFFICHER UNE INTERVENTION PAR SON ID
    // =====================================================

    public function afficherParId($id)
    {
        $id = $this->validerIdentifiant($id);

        if ($id === false) {
            return false;
        }

        $sql = "SELECT
                    i.*,
                    o.reference_ordre,
                    o.priorite AS priorite_ordre,
                    o.statut AS statut_ordre
                FROM " . $this->table . " i
                LEFT JOIN ordre_reparation o
                    ON i.ordre_reparation_id = o.id
                WHERE i.id = :id";

        $stmt = $this->connexion->prepare($sql);

        $stmt->execute([
            ':id' => $id
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }


    // =====================================================
    // 10. AFFICHER L'HISTORIQUE D'UN SIGNALEMENT
    // =====================================================

    public function afficherParSignalement($signalementId)
    {
        $signalementId = $this->validerIdentifiant($signalementId);

        if ($signalementId === false) {
            return [];
        }

        $sql = "SELECT
                    i.*,
                    o.reference_ordre,
                    o.priorite AS priorite_ordre,
                    o.statut AS statut_ordre
                FROM " . $this->table . " i
                LEFT JOIN ordre_reparation o
                    ON i.ordre_reparation_id = o.id
                WHERE i.signalement_id = :signalement_id
                ORDER BY i.id DESC";

        $stmt = $this->connexion->prepare($sql);

        $stmt->execute([
            ':signalement_id' => $signalementId
        ]);

        return $stmt->fetchAll();
    }


    // =====================================================
    // 11. MODIFIER UNE INTERVENTION
    // =====================================================

    public function modifier($id, $donnees)
    {
        try {

            // Vérifier l'identifiant
            $id = $this->validerIdentifiant($id);

            if ($id === false) {
                return false;
            }

            // Vérifier les données
            if (!$this->validerDonnees($donnees)) {
                return false;
            }

            // Démarrer la transaction
            $this->connexion->beginTransaction();

            /*
             * Récupérer et verrouiller l'intervention.
             * Le signalement parent est verrouillé en premier.
             */

            $intervention = $this->recupererInterventionVerrouillee(
                $id
            );

            if (!$intervention) {

                $this->connexion->rollBack();

                return false;
            }

            $signalementId = (int) $intervention['signalement_id'];


            /*
             * Si le champ est absent, conserver l'ordre actuel.
             * S'il vaut null ou '', dissocier l'intervention de l'ordre.
             */

            if (array_key_exists('ordre_reparation_id', $donnees)) {

                $ordreReparationId = $this->normaliserOrdreReparationId(
                    $donnees['ordre_reparation_id']
                );

            } else {

                $ordreReparationId = empty($intervention['ordre_reparation_id'])
                    ? null
                    : (int) $intervention['ordre_reparation_id'];
            }

            if ($ordreReparationId === false) {

                $this->connexion->rollBack();

                return false;
            }


            // Vérifier que l'ordre appartient au même signalement
            if (
                $ordreReparationId !== null &&
                !$this->verrouillerOrdreReparation(
                    $ordreReparationId,
                    $signalementId
                )
            ) {

                $this->connexion->rollBack();

                return false;
            }


            /*
             * Si aucune nouvelle date n'est fournie,
             * conserver la date actuelle.
             */

            if (array_key_exists('date_intervention', $donnees)) {

                $dateIntervention = $this->normaliserDate(
                    $donnees['date_intervention']
                );

            } else {

                $dateIntervention = $intervention['date_intervention'];
            }

            if ($dateIntervention === false) {

                $this->connexion->rollBack();

                return false;
            }


            // Modifier l'intervention
            $sql = "UPDATE " . $this->table . "

                    SET
                        ordre_reparation_id = :ordre_reparation_id,
                        date_intervention = :date_intervention,
                        diagnostic = :diagnostic,
                        actions_reparation = :actions_reparation,
                        etat_intervention = :etat_intervention,
                        resultat_intervention = :resultat_intervention

                    WHERE id = :id";

            $stmt = $this->connexion->prepare($sql);

            $stmt->execute([

                ':id' => $id,

                ':ordre_reparation_id' => $ordreReparationId,

                ':date_intervention' => $dateIntervention,

                ':diagnostic' => trim($donnees['diagnostic']),

                ':actions_reparation' =>
                    trim($donnees['actions_reparation']),

                ':etat_intervention' =>
                    $donnees['etat_intervention'],

                ':resultat_intervention' =>
                    trim($donnees['resultat_intervention'])

            ]);


            // Recalculer le statut du signalement
            $this->mettreAJourStatutSignalement(
                $signalementId
            );


            // Valider la transaction
            $this->connexion->commit();

            return true;

        } catch (Throwable $e) {

            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }

            error_log(
                "Erreur modification intervention : "
                . $e->getMessage()
            );

            return false;
        }
    }


    // =====================================================
    // 12. SUPPRIMER UNE INTERVENTION
    // =====================================================

    public function supprimer($id)
    {
        try {

            // Vérifier l'identifiant
            $id = $this->validerIdentifiant($id);

            if ($id === false) {
                return false;
            }

            // Démarrer la transaction
            $this->connexion->beginTransaction();

            /*
             * Récupérer et verrouiller l'intervention.
             * Le signalement parent est verrouillé en premier.
             */

            $intervention = $this->recupererInterventionVerrouillee(
                $id
            );

            if (!$intervention) {

                $this->connexion->rollBack();

                return false;
            }

            $signalementId = (int) $intervention['signalement_id'];


            // Supprimer l'intervention
            $sql = "DELETE FROM " . $this->table . "
                    WHERE id = :id";

            $stmt = $this->connexion->prepare($sql);

            $stmt->execute([
                ':id' => $id
            ]);


            // Recalculer automatiquement le statut
            $this->mettreAJourStatutSignalement(
                $signalementId
            );


            // Valider la transaction
            $this->connexion->commit();

            return true;

        } catch (Throwable $e) {

            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }

            error_log(
                "Erreur suppression intervention : "
                . $e->getMessage()
            );

            return false;
        }
    }


    // =====================================================
    // 13. METTRE A JOUR AUTOMATIQUEMENT LE STATUT
    // =====================================================

    private function mettreAJourStatutSignalement($signalementId)
    {
        /*
         * Récupérer la dernière intervention enregistrée.
         *
         * IMPORTANT :
         * La règle métier utilise l'ID le plus élevé
         * et non la date de l'intervention.
         */

        $sql = "SELECT etat_intervention

                FROM " . $this->table . "

                WHERE signalement_id = :signalement_id

                ORDER BY id DESC

                LIMIT 1";

        $stmt = $this->connexion->prepare($sql);

        $stmt->execute([
            ':signalement_id' => $signalementId
        ]);

        $derniereIntervention = $stmt->fetch();


        // Déterminer le statut global
        if (!$derniereIntervention) {

            $statut = 'En attente';

        } elseif (
            $derniereIntervention['etat_intervention'] === 'Réparée'
        ) {

            $statut = 'Réparée';

        } else {

            $statut = 'En cours';
        }


        // Mettre à jour le signalement
        $sqlUpdate = "UPDATE signalement_panne

                      SET statut = :statut

                      WHERE id = :signalement_id";

        $stmtUpdate = $this->connexion->prepare($sqlUpdate);

        $stmtUpdate->execute([

            ':statut' => $statut,

            ':signalement_id' => $signalementId

        ]);


        /*
         * Vérifier l'existence du signalement.
         *
         * rowCount() peut retourner 0 si le statut
         * était déjà identique à la nouvelle valeur.
         */

        if ($stmtUpdate->rowCount() === 0) {

            $verification = $this->connexion->prepare(
                "SELECT id
                 FROM signalement_panne
                 WHERE id = :id"
            );

            $verification->execute([
                ':id' => $signalementId
            ]);

            if (!$verification->fetch()) {

                throw new Exception(
                    "Signalement introuvable."
                );
            }
        }
    }

    // =====================================================
// 13. AFFICHER LES TECHNICIENS DISPONIBLES
// =====================================================

public function afficherTechniciensDisponibles($interventionId)
{
    $interventionId = $this->validerIdentifiant($interventionId);

    if ($interventionId === false) {
        return [];
    }

    $sql = "SELECT
                t.id,
                t.matricule,
                t.nom,
                t.prenom,
                t.telephone,
                t.disponibilite,
                GROUP_CONCAT(
                    DISTINCT s.libelle
                    ORDER BY s.libelle
                    SEPARATOR ', '
                ) AS specialites

            FROM technicien t

            LEFT JOIN technicien_specialite ts
                ON t.id = ts.technicien_id

            LEFT JOIN specialite s
                ON ts.specialite_id = s.id

            WHERE t.actif = 1
              AND t.disponibilite = 'Disponible'

            GROUP BY t.id
            ORDER BY t.nom, t.prenom";

    $stmt = $this->connexion->prepare($sql);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


// =====================================================
// 14. AFFICHER LES TECHNICIENS D'UNE INTERVENTION
// =====================================================

public function afficherAffectations($interventionId)
{
    $interventionId = $this->validerIdentifiant($interventionId);

    if ($interventionId === false) {
        return [];
    }

    $sql = "SELECT
                a.id AS affectation_id,
                a.intervention_id,
                a.date_affectation,
                a.date_fin,
                a.statut AS statut_affectation,
                a.motif,
                t.id AS technicien_id,
                t.matricule,
                t.nom,
                t.prenom,
                t.telephone,
                GROUP_CONCAT(
                    DISTINCT s.libelle
                    ORDER BY s.libelle
                    SEPARATOR ', '
                ) AS specialites

            FROM affectation_technicien a

            INNER JOIN technicien t
                ON a.technicien_id = t.id

            LEFT JOIN technicien_specialite ts
                ON t.id = ts.technicien_id

            LEFT JOIN specialite s
                ON ts.specialite_id = s.id

            WHERE a.intervention_id = :intervention_id

            GROUP BY a.id
            ORDER BY a.date_affectation DESC";

    $stmt = $this->connexion->prepare($sql);

    $stmt->execute([
        ':intervention_id' => $interventionId
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


// =====================================================
// 15. AFFICHER L'HISTORIQUE DES AFFECTATIONS
// =====================================================

public function afficherHistoriqueAffectations($interventionId)
{
    $interventionId = $this->validerIdentifiant($interventionId);

    if ($interventionId === false) {
        return [];
    }

    $sql = "SELECT
                h.*,
                t.matricule,
                t.nom,
                t.prenom

            FROM historique_affectation h

            INNER JOIN technicien t
                ON h.technicien_id = t.id

            WHERE h.intervention_id = :intervention_id

            ORDER BY h.date_operation DESC";

    $stmt = $this->connexion->prepare($sql);

    $stmt->execute([
        ':intervention_id' => $interventionId
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// =====================================================
// 16. AFFECTER DES TECHNICIENS A UNE INTERVENTION
// =====================================================

public function affecterTechniciens($interventionId, $techniciensIds)
{
    try {

        $interventionId = $this->validerIdentifiant($interventionId);

        if (
            $interventionId === false ||
            !is_array($techniciensIds) ||
            empty($techniciensIds)
        ) {
            return false;
        }

        $techniciensIds = array_unique(
            array_map('intval', $techniciensIds)
        );

        foreach ($techniciensIds as $technicienId) {
            if ($this->validerIdentifiant($technicienId) === false) {
                return false;
            }
        }

        $this->connexion->beginTransaction();

        // Vérifier l'existence de l'intervention.
        $stmt = $this->connexion->prepare(
            "SELECT id
             FROM intervention_reparation
             WHERE id = :id
             FOR UPDATE"
        );

        $stmt->execute([':id' => $interventionId]);

        if (!$stmt->fetch()) {
            throw new Exception("Intervention introuvable.");
        }

        foreach ($techniciensIds as $technicienId) {

            // Verrouiller le technicien disponible.
            $stmt = $this->connexion->prepare(
                "SELECT id
                 FROM technicien
                 WHERE id = :id
                   AND actif = 1
                   AND disponibilite = 'Disponible'
                 FOR UPDATE"
            );

            $stmt->execute([':id' => $technicienId]);

            if (!$stmt->fetch()) {
                throw new Exception(
                    "Un technicien sélectionné n'est plus disponible."
                );
            }

            // Enregistrer l'affectation.
            $stmt = $this->connexion->prepare(
                "INSERT INTO affectation_technicien
                    (technicien_id, intervention_id, statut)
                 VALUES
                    (:technicien_id, :intervention_id, 'En cours')"
            );

            $stmt->execute([
                ':technicien_id' => $technicienId,
                ':intervention_id' => $interventionId
            ]);

            $affectationId = (int) $this->connexion->lastInsertId();

            // Mettre à jour la disponibilité du technicien.
            $stmt = $this->connexion->prepare(
                "UPDATE technicien
                 SET disponibilite = 'Indisponible'
                 WHERE id = :id"
            );

            $stmt->execute([':id' => $technicienId]);

            // Enregistrer l'opération dans l'historique.
            $stmt = $this->connexion->prepare(
                "INSERT INTO historique_affectation
                    (
                        technicien_id,
                        intervention_id,
                        affectation_id,
                        operation,
                        details
                    )
                 VALUES
                    (
                        :technicien_id,
                        :intervention_id,
                        :affectation_id,
                        'Affectation',
                        :details
                    )"
            );

            $stmt->execute([
                ':technicien_id' => $technicienId,
                ':intervention_id' => $interventionId,
                ':affectation_id' => $affectationId,
                ':details' => 'Affectation du technicien à l’intervention.'
            ]);
        }

        $this->connexion->commit();

        return true;

    } catch (Throwable $e) {

        if ($this->connexion->inTransaction()) {
            $this->connexion->rollBack();
        }

        error_log(
            "Erreur affectation techniciens : " . $e->getMessage()
        );

        return false;
    }
  }

  // =====================================================
// 17. RECOMMANDER INTELLIGEMMENT LES TECHNICIENS
// =====================================================

public function recommanderTechniciens($interventionId)
{
    try {

        // 1. Vérifier l'identifiant de l'intervention
        $interventionId = $this->validerIdentifiant(
            $interventionId
        );

        if ($interventionId === false) {
            return [];
        }


        // =================================================
        // 2. RECUPERER LES INFORMATIONS DE L'INTERVENTION
        // =================================================

        $sql = "SELECT
                    i.id AS intervention_id,
                    i.diagnostic,
                    i.actions_reparation,
                    s.type_transport,
                    s.type_panne,
                    s.description,
                    s.gravite

                FROM intervention_reparation i

                INNER JOIN signalement_panne s
                    ON i.signalement_id = s.id

                WHERE i.id = :intervention_id";

        $stmt = $this->connexion->prepare($sql);

        $stmt->execute([
            ':intervention_id' => $interventionId
        ]);

        $intervention = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$intervention) {
            return [];
        }


        // =================================================
        // 3. IDENTIFIER LES SPECIALITES PERTINENTES
        // =================================================

        $textePanne = mb_strtolower(
            implode(' ', [
                $intervention['type_panne'],
                $intervention['description'],
                $intervention['diagnostic'],
                $intervention['actions_reparation']
            ]),
            'UTF-8'
        );

        $typeTransport = mb_strtolower(
            $intervention['type_transport'],
            'UTF-8'
        );

        $reglesSpecialites = [

            'Mécanique générale' => [
                'moteur',
                'transmission',
                'mécanique',
                'mecanique',
                'embrayage',
                'boîte de vitesse',
                'boite de vitesse'
            ],

            'Électricité et électronique' => [
                'batterie',
                'électrique',
                'electrique',
                'électricité',
                'electricite',
                'circuit électrique',
                'circuit electrique',
                'câblage',
                'cablage',
                'court-circuit'
            ],

            'Diagnostic et systèmes embarqués' => [
                'calculateur',
                'capteur',
                'système embarqué',
                'systeme embarque',
                'électronique embarquée',
                'electronique embarquee',
                'diagnostic électronique',
                'diagnostic electronique'
            ],

            'Freinage et sécurité' => [
                'frein',
                'freinage',
                'sécurité',
                'securite',
                'système de freinage',
                'systeme de freinage'
            ],

            'Pneumatique et suspension' => [
                'pneu',
                'pneumatique',
                'suspension',
                'amortisseur'
            ],

            'Hydraulique' => [
                'hydraulique',
                'pression hydraulique',
                'circuit hydraulique'
            ],

            'Électromécanique' => [
                'moteur électrique',
                'moteur electrique',
                'électromécanique',
                'electromecanique',
                'entraînement électrique',
                'entrainement electrique'
            ],

            'Maintenance ferroviaire' => [
                'train',
                'métro',
                'metro',
                'ferroviaire',
                'voie ferrée',
                'voie ferree'
            ]
        ];


        $specialitesRecherchees = [];

        foreach ($reglesSpecialites as $specialite => $motsCles) {

            foreach ($motsCles as $motCle) {

                $motCle = mb_strtolower(
                    $motCle,
                    'UTF-8'
                );

                if (
                    mb_strpos(
                        $textePanne,
                        $motCle,
                        0,
                        'UTF-8'
                    ) !== false
                ) {

                    $specialitesRecherchees[] = $specialite;

                    break;
                }
            }
        }


        // Le type de transport peut également orienter
        // la recommandation vers la maintenance ferroviaire.

        if (
            strpos($typeTransport, 'train') !== false ||
            strpos($typeTransport, 'métro') !== false ||
            strpos($typeTransport, 'metro') !== false
        ) {

            $specialitesRecherchees[] =
                'Maintenance ferroviaire';
        }


        $specialitesRecherchees = array_unique(
            $specialitesRecherchees
        );


        // =================================================
        // 4. RECUPERER LES TECHNICIENS ET LEUR CHARGE
        // =================================================

        $sql = "SELECT

                    t.id,
                    t.matricule,
                    t.nom,
                    t.prenom,
                    t.telephone,
                    t.disponibilite,

                    GROUP_CONCAT(
                        DISTINCT s.libelle
                        ORDER BY s.libelle
                        SEPARATOR ', '
                    ) AS specialites,

                    COUNT(
                        DISTINCT CASE
                            WHEN a.statut = 'En cours'
                            THEN a.id
                        END
                    ) AS charge_travail

                FROM technicien t

                LEFT JOIN technicien_specialite ts
                    ON t.id = ts.technicien_id

                LEFT JOIN specialite s
                    ON ts.specialite_id = s.id
                    AND s.actif = 1

                LEFT JOIN affectation_technicien a
                    ON t.id = a.technicien_id
                    AND a.statut = 'En cours'

                WHERE t.actif = 1
                  AND t.disponibilite = 'Disponible'

                GROUP BY
                    t.id,
                    t.matricule,
                    t.nom,
                    t.prenom,
                    t.telephone,
                    t.disponibilite

                ORDER BY t.nom, t.prenom";


        $stmt = $this->connexion->prepare($sql);

        $stmt->execute();

        $techniciens = $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );


        // =================================================
        // 5. CALCULER LES SCORES DE RECOMMANDATION
        // =================================================

        $recommandations = [];

        foreach ($techniciens as $technicien) {

            // Récupérer les spécialités du technicien

            $specialitesTechnicien = [];

            if (!empty($technicien['specialites'])) {

                $specialitesTechnicien = explode(
                    ', ',
                    $technicien['specialites']
                );
            }


            // Identifier les spécialités correspondantes

            // =====================================================
// IDENTIFIER LES CORRESPONDANCES DIRECTES ET COMPLEMENTAIRES
// =====================================================

// Relations entre spécialités principales et complémentaires

$relationsSpecialites = [

    'Électricité et électronique' => [
        'Électromécanique',
        'Diagnostic et systèmes embarqués'
    ],

    'Électromécanique' => [
        'Électricité et électronique',
        'Mécanique générale'
    ],

    'Diagnostic et systèmes embarqués' => [
        'Électricité et électronique',
        'Électromécanique'
    ],

    'Mécanique générale' => [
        'Électromécanique'
    ]
];

$correspondances = [];

$correspondancesComplementaires = [];

$scoreSpecialite = 0;

$nombreSpecialitesRecherchees = count($specialitesRecherchees);


// =====================================================
// CALCUL DU SCORE DES SPECIALITES : 60 POINTS
// =====================================================

if ($nombreSpecialitesRecherchees > 0) {

    $pointsParSpecialite = 60 / $nombreSpecialitesRecherchees;

    foreach ($specialitesRecherchees as $specialiteRecherchee) {

        // 1. Correspondance directe

        if (in_array(
            $specialiteRecherchee,
            $specialitesTechnicien,
            true
        )) {

            $correspondances[] = $specialiteRecherchee;

            $scoreSpecialite += $pointsParSpecialite;

            continue;
        }


        // 2. Correspondance complémentaire

        $specialitesProches =
            $relationsSpecialites[$specialiteRecherchee] ?? [];

        $specialitesProchesTrouvees = array_values(
            array_intersect(
                $specialitesTechnicien,
                $specialitesProches
            )
        );

        if (!empty($specialitesProchesTrouvees)) {

            foreach ($specialitesProchesTrouvees as $specialiteProche) {

                $correspondancesComplementaires[] =
                    $specialiteProche;
            }

            // Une seule attribution de points complémentaires
            // par spécialité recherchée.

            $scoreSpecialite += $pointsParSpecialite * 0.5;
        }
    }
}


// Limiter le score à 60 points

$scoreSpecialite = min(
    60,
    (int) round($scoreSpecialite)
);


// Éliminer les doublons

$correspondances = array_values(
    array_unique($correspondances)
);

$correspondancesComplementaires = array_values(
    array_unique($correspondancesComplementaires)
);


// =====================================================
// SCORE DE DISPONIBILITE : 25 POINTS
// =====================================================

$scoreDisponibilite = 25;


// =====================================================
// SCORE DE CHARGE : 15 POINTS
// =====================================================

$chargeTravail = (int) $technicien['charge_travail'];

$scoreCharge = round(
    15 / (1 + $chargeTravail)
);


// =====================================================
// SCORE TOTAL
// =====================================================

$scoreTotal =
    $scoreSpecialite +
    $scoreDisponibilite +
    $scoreCharge;


// =====================================================
// CONSTRUIRE LES JUSTIFICATIONS
// =====================================================

$justifications = [];


if (!empty($correspondances)) {

    $justifications[] =
        'Correspondance directe : ' .
        implode(', ', $correspondances);
}


if (!empty($correspondancesComplementaires)) {

    $justifications[] =
        'Compétences complémentaires potentielles : ' .
        implode(', ', $correspondancesComplementaires);
}


if (
    empty($correspondances) &&
    empty($correspondancesComplementaires)
) {

    $justifications[] =
        'Aucune correspondance de spécialité identifiée.';
}


$justifications[] =
    'Technicien actif et disponible.';


if ($chargeTravail === 0) {

    $justifications[] =
        'Aucune affectation en cours.';

} else {

    $justifications[] =
        $chargeTravail .
        ' affectation(s) en cours.';
}
            // ---------------------------------------------
            // F. CONSTRUIRE LE RESULTAT
            // ---------------------------------------------

            $recommandations[] = [

                'id' => (int) $technicien['id'],

                'matricule' => $technicien['matricule'],

                'nom' => $technicien['nom'],

                'prenom' => $technicien['prenom'],

                'telephone' => $technicien['telephone'],

                'disponibilite' => $technicien['disponibilite'],

                'specialites' => $specialitesTechnicien,

                'specialites_correspondantes' => $correspondances,
                
                'specialites_complementaires' => $correspondancesComplementaires,

                'charge_travail' => $chargeTravail,

                'score_specialite' => $scoreSpecialite,

                'score_disponibilite' => $scoreDisponibilite,

                'score_charge' => $scoreCharge,

                'score_total' => $scoreTotal,

                'justification' => $justifications

            ];
        }


        // =================================================
        // 6. CLASSER LES TECHNICIENS PAR SCORE
        // =================================================

        usort(
            $recommandations,
            function ($a, $b) {

                return $b['score_total'] <=> $a['score_total'];
            }
        );


        return $recommandations;


    } catch (Throwable $e) {

        error_log(
            "Erreur recommandation techniciens : " .
            $e->getMessage()
        );

        return [];
    }
}
}