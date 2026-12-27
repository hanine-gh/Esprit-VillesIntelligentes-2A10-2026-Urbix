<?php

require_once __DIR__ . '/../../config/database.php';

class OrdreReparation
{
    private $connexion;

    private $table = "ordre_reparation";

    private $tableHistorique = "historique_ordre_reparation";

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
        $database = new Database();

        $this->connexion = $database->getConnection();
    }


    // =====================================================
    // 2. VALIDATION DES IDENTIFIANTS
    // =====================================================

    private function validerIdentifiant($id)
    {
        $id = filter_var($id, FILTER_VALIDATE_INT);

        if ($id === false || $id <= 0) {
            return false;
        }

        return $id;
    }


    // =====================================================
    // 3. NORMALISATION DES DATES
    // =====================================================

    private function normaliserDate($date)
    {
        if ($date === null || trim((string) $date) === '') {
            return null;
        }

        $date = trim($date);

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
    // 4. VERROUILLER UN SIGNALEMENT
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
    // 5. VERROUILLER UN ORDRE DE REPARATION
    // =====================================================

    private function verrouillerOrdre($id)
    {
        $sql = "SELECT *
                FROM " . $this->table . "
                WHERE id = :id
                FOR UPDATE";

        $stmt = $this->connexion->prepare($sql);

        $stmt->execute([
            ':id' => $id
        ]);

        return $stmt->fetch();
    }


    // =====================================================
    // 6. GENERER UNE REFERENCE UNIQUE
    // =====================================================

    private function genererReference($id)
    {
        $annee = date('Y');

        return 'ORD-' . $annee . '-' . str_pad(
            $id,
            6,
            '0',
            STR_PAD_LEFT
        );
    }


    // =====================================================
    // 7. VALIDER L'IDENTIFIANT DE L'ADMINISTRATEUR
    // =====================================================

    private function validerAdministrateur($administrateurId)
    {
        if (
            $administrateurId === null ||
            $administrateurId === ''
        ) {
            return null;
        }

        return $this->validerIdentifiant($administrateurId);
    }


    // =====================================================
    // 8. ENREGISTRER UNE MODIFICATION DANS L'HISTORIQUE
    // =====================================================

    private function enregistrerHistorique(
        $ordreId,
        $ancienStatut,
        $nouveauStatut,
        $administrateurId = null,
        $commentaire = null
    ) {
        $sql = "INSERT INTO " . $this->tableHistorique . "
                (
                    ordre_reparation_id,
                    ancien_statut,
                    nouveau_statut,
                    administrateur_id,
                    commentaire
                )
                VALUES
                (
                    :ordre_id,
                    :ancien_statut,
                    :nouveau_statut,
                    :administrateur_id,
                    :commentaire
                )";

        $stmt = $this->connexion->prepare($sql);

        return $stmt->execute([
            ':ordre_id' => $ordreId,
            ':ancien_statut' => $ancienStatut,
            ':nouveau_statut' => $nouveauStatut,
            ':administrateur_id' => $administrateurId,
            ':commentaire' => $commentaire
        ]);
    }


    // =====================================================
    // 9. CREER UN ORDRE DE REPARATION
    // =====================================================

    public function ajouter($donnees)
    {
        try {

            // Vérifier le signalement.
            $signalementId = $this->validerIdentifiant(
                $donnees['signalement_id'] ?? null
            );

            if ($signalementId === false) {
                return false;
            }

            // Vérifier la priorité.
            $priorite = $donnees['priorite'] ?? 'Normale';

            if (!in_array(
                $priorite,
                $this->prioritesAutorisees,
                true
            )) {
                return false;
            }

            // Vérifier la date prévue.
            $datePrevue = $this->normaliserDate(
                $donnees['date_prevue'] ?? null
            );

            if ($datePrevue === false) {
                return false;
            }

            // Vérifier l'administrateur si fourni.
            $administrateurId = $this->validerAdministrateur(
                $donnees['administrateur_id'] ?? null
            );

            if (
                isset($donnees['administrateur_id']) &&
                $donnees['administrateur_id'] !== '' &&
                $administrateurId === false
            ) {
                return false;
            }

            $this->connexion->beginTransaction();

            // Verrouiller le signalement parent.
            if (!$this->verrouillerSignalement($signalementId)) {

                $this->connexion->rollBack();

                return false;
            }

            // Vérifier qu'un ordre n'existe pas déjà.
            $sql = "SELECT id
                    FROM " . $this->table . "
                    WHERE signalement_id = :signalement_id
                    FOR UPDATE";

            $stmt = $this->connexion->prepare($sql);

            $stmt->execute([
                ':signalement_id' => $signalementId
            ]);

            if ($stmt->fetch()) {

                $this->connexion->rollBack();

                return false;
            }

            // Créer l'ordre avec une référence temporaire.
            $referenceTemporaire = 'TMP-' . uniqid();

            $sql = "INSERT INTO " . $this->table . "
                    (
                        signalement_id,
                        reference_ordre,
                        priorite,
                        statut,
                        date_prevue
                    )
                    VALUES
                    (
                        :signalement_id,
                        :reference,
                        :priorite,
                        'Créé',
                        :date_prevue
                    )";

            $stmt = $this->connexion->prepare($sql);

            $stmt->execute([
                ':signalement_id' => $signalementId,
                ':reference' => $referenceTemporaire,
                ':priorite' => $priorite,
                ':date_prevue' => $datePrevue
            ]);

            $ordreId = (int) $this->connexion->lastInsertId();

            // Générer la référence définitive.
            $reference = $this->genererReference($ordreId);

            $sql = "UPDATE " . $this->table . "
                    SET reference_ordre = :reference
                    WHERE id = :id";

            $stmt = $this->connexion->prepare($sql);

            $stmt->execute([
                ':reference' => $reference,
                ':id' => $ordreId
            ]);

            // Enregistrer la création dans l'historique.
            $this->enregistrerHistorique(
                $ordreId,
                null,
                'Créé',
                $administrateurId,
                'Création de l’ordre de réparation.'
            );

            $this->connexion->commit();

            return $ordreId;

        } catch (Throwable $e) {

            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }

            error_log(
                "Erreur création ordre de réparation : "
                . $e->getMessage()
            );

            return false;
        }
    }


    // =====================================================
    // 10. AFFICHER TOUS LES ORDRES DE REPARATION
    // =====================================================

    public function afficherTous()
    {
        $sql = "SELECT
                    o.*,

                    (
                        SELECT COUNT(*)
                        FROM intervention_reparation i
                        WHERE i.ordre_reparation_id = o.id
                    ) AS nombre_interventions

                FROM " . $this->table . " o

                ORDER BY o.date_creation DESC, o.id DESC";

        $stmt = $this->connexion->prepare($sql);

        $stmt->execute();

        return $stmt->fetchAll();
    }


    // =====================================================
    // 11. AFFICHER UN ORDRE PAR SON IDENTIFIANT
    // =====================================================

    public function afficherParId($id)
    {
        $id = $this->validerIdentifiant($id);

        if ($id === false) {
            return false;
        }

        $sql = "SELECT *
                FROM " . $this->table . "
                WHERE id = :id";

        $stmt = $this->connexion->prepare($sql);

        $stmt->execute([
            ':id' => $id
        ]);

        return $stmt->fetch();
    }


    // =====================================================
    // 12. AFFICHER UN ORDRE PAR SIGNALEMENT
    // =====================================================

    public function afficherParSignalement($signalementId)
    {
        $signalementId = $this->validerIdentifiant(
            $signalementId
        );

        if ($signalementId === false) {
            return false;
        }

        $sql = "SELECT *
                FROM " . $this->table . "
                WHERE signalement_id = :signalement_id";

        $stmt = $this->connexion->prepare($sql);

        $stmt->execute([
            ':signalement_id' => $signalementId
        ]);

        return $stmt->fetch();
    }


    // =====================================================
    // 13. AFFICHER LES INTERVENTIONS D'UN ORDRE
    // =====================================================

    public function afficherInterventions($ordreId)
    {
        $ordreId = $this->validerIdentifiant($ordreId);

        if ($ordreId === false) {
            return [];
        }

        $sql = "SELECT *
                FROM intervention_reparation
                WHERE ordre_reparation_id = :ordre_id
                ORDER BY date_intervention DESC, id DESC";

        $stmt = $this->connexion->prepare($sql);

        $stmt->execute([
            ':ordre_id' => $ordreId
        ]);

        return $stmt->fetchAll();
    }


    // =====================================================
    // 14. AFFICHER L'HISTORIQUE D'UN ORDRE
    // =====================================================

    public function afficherHistorique($ordreId)
    {
        $ordreId = $this->validerIdentifiant($ordreId);

        if ($ordreId === false) {
            return [];
        }

        $sql = "SELECT *
                FROM " . $this->tableHistorique . "
                WHERE ordre_reparation_id = :ordre_id
                ORDER BY date_modification DESC, id DESC";

        $stmt = $this->connexion->prepare($sql);

        $stmt->execute([
            ':ordre_id' => $ordreId
        ]);

        return $stmt->fetchAll();
    }


    // =====================================================
    // 15. MODIFIER LA PRIORITE ET LA DATE PREVUE
    // =====================================================

    public function modifier($id, $donnees)
    {
        try {

            $id = $this->validerIdentifiant($id);

            if ($id === false) {
                return false;
            }

            $priorite = $donnees['priorite'] ?? null;

            if (
                $priorite !== null &&
                !in_array(
                    $priorite,
                    $this->prioritesAutorisees,
                    true
                )
            ) {
                return false;
            }

            $administrateurId = $this->validerAdministrateur(
                $donnees['administrateur_id'] ?? null
            );

            if (
                isset($donnees['administrateur_id']) &&
                $donnees['administrateur_id'] !== '' &&
                $administrateurId === false
            ) {
                return false;
            }

            $this->connexion->beginTransaction();

            $ordre = $this->verrouillerOrdre($id);

            if (!$ordre) {

                $this->connexion->rollBack();

                return false;
            }

            // Un ordre terminé ou annulé est verrouillé.
            if (in_array(
                $ordre['statut'],
                ['Terminé', 'Annulé'],
                true
            )) {

                $this->connexion->rollBack();

                return false;
            }

            $datePrevue = $ordre['date_prevue'];

            if (array_key_exists('date_prevue', $donnees)) {

                $datePrevue = $this->normaliserDate(
                    $donnees['date_prevue']
                );

                if ($datePrevue === false) {

                    $this->connexion->rollBack();

                    return false;
                }
            }

            $nouvellePriorite = $priorite ?? $ordre['priorite'];

            $sql = "UPDATE " . $this->table . "
                    SET
                        priorite = :priorite,
                        date_prevue = :date_prevue
                    WHERE id = :id";

            $stmt = $this->connexion->prepare($sql);

            $stmt->execute([
                ':priorite' => $nouvellePriorite,
                ':date_prevue' => $datePrevue,
                ':id' => $id
            ]);

            $commentaire = trim(
                (string) (
                    $donnees['commentaire'] ??
                    'Modification des informations de l’ordre.'
                )
            );

            // Conserver la trace de la modification.
            $this->enregistrerHistorique(
                $id,
                $ordre['statut'],
                $ordre['statut'],
                $administrateurId,
                $commentaire
            );

            $this->connexion->commit();

            return true;

        } catch (Throwable $e) {

            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }

            error_log(
                "Erreur modification ordre : "
                . $e->getMessage()
            );

            return false;
        }
    }


    // =====================================================
    // 16. CHANGER LE STATUT D'UN ORDRE
    // =====================================================

    public function changerStatut($id, $nouveauStatut, $donnees = [])
    {
        try {

            $id = $this->validerIdentifiant($id);

            if ($id === false) {
                return false;
            }

            if (!in_array(
                $nouveauStatut,
                $this->statutsAutorises,
                true
            )) {
                return false;
            }

            $administrateurId = $this->validerAdministrateur(
                $donnees['administrateur_id'] ?? null
            );

            if (
                isset($donnees['administrateur_id']) &&
                $donnees['administrateur_id'] !== '' &&
                $administrateurId === false
            ) {
                return false;
            }

            $commentaire = trim(
                (string) ($donnees['commentaire'] ?? '')
            );

            $this->connexion->beginTransaction();

            $ordre = $this->verrouillerOrdre($id);

            if (!$ordre) {

                $this->connexion->rollBack();

                return false;
            }

            $ancienStatut = $ordre['statut'];

            // Aucun changement après clôture ou annulation.
            if (in_array(
                $ancienStatut,
                ['Terminé', 'Annulé'],
                true
            )) {

                $this->connexion->rollBack();

                return false;
            }

            // Ne pas enregistrer un changement identique.
            if ($ancienStatut === $nouveauStatut) {

                $this->connexion->rollBack();

                return false;
            }

            // Annulation : motif obligatoire.
            if ($nouveauStatut === 'Annulé' && $commentaire === '') {

                $this->connexion->rollBack();

                return false;
            }

            $dateFinReelle = null;
            $motifAnnulation = null;

            // Clôture : vérifier toutes les interventions.
            if ($nouveauStatut === 'Terminé') {

                $sql = "SELECT
                            COUNT(*) AS total,

                            SUM(
                                CASE
                                    WHEN etat_intervention
                                        NOT IN ('Réparée', 'Non réparée')
                                    THEN 1
                                    ELSE 0
                                END
                            ) AS interventions_non_cloturees

                        FROM intervention_reparation

                        WHERE ordre_reparation_id = :ordre_id";

                $stmt = $this->connexion->prepare($sql);

                $stmt->execute([
                    ':ordre_id' => $id
                ]);

                $resultat = $stmt->fetch();

                // Au moins une intervention est exigée.
                if (
                    (int) $resultat['total'] === 0 ||
                    (int) $resultat['interventions_non_cloturees'] > 0
                ) {

                    $this->connexion->rollBack();

                    return false;
                }

                // Date de fin réelle automatique.
                $dateFinReelle = date('Y-m-d H:i:s');
            }

            // Conserver le motif d'annulation.
            if ($nouveauStatut === 'Annulé') {
                $motifAnnulation = $commentaire;
            }

            $sql = "UPDATE " . $this->table . "
                    SET
                        statut = :statut,
                        date_fin_reelle = :date_fin_reelle,
                        motif_annulation = :motif_annulation
                    WHERE id = :id";

            $stmt = $this->connexion->prepare($sql);

            $stmt->execute([
                ':statut' => $nouveauStatut,
                ':date_fin_reelle' => $dateFinReelle,
                ':motif_annulation' => $motifAnnulation,
                ':id' => $id
            ]);

            // Enregistrer le changement dans l'historique.
            $this->enregistrerHistorique(
                $id,
                $ancienStatut,
                $nouveauStatut,
                $administrateurId,
                $commentaire !== '' ? $commentaire : null
            );

            $this->connexion->commit();

            return true;

        } catch (Throwable $e) {

            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }

            error_log(
                "Erreur changement statut ordre : "
                . $e->getMessage()
            );

            return false;
        }
    }


    // =====================================================
    // 17. SUPPRIMER UN ORDRE DE REPARATION
    // =====================================================

    public function supprimer($id)
    {
        /*
         * La suppression physique d'un ordre est volontairement
         * interdite afin de conserver son historique.
         *
         * Un ordre annulé reste enregistré dans la base de données.
         */

        return false;
    }
}
