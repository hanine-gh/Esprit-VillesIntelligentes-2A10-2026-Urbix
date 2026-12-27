<?php

require_once __DIR__ . '/../../config/database.php';

class DashboardReparation
{
    private $connexion;

    public function __construct()
    {
        $database = new Database();
        $this->connexion = $database->getConnection();
    }

    // =====================================================
    // 1. RECUPERER LES INDICATEURS PRINCIPAUX
    // =====================================================

    public function afficherIndicateurs()
    {
        $sql = "
            SELECT
                COUNT(*) AS total_signalements,

                SUM(
                    CASE WHEN statut = 'En attente'
                    THEN 1 ELSE 0 END
                ) AS signalements_attente,

                SUM(
                    CASE WHEN statut = 'En cours'
                    THEN 1 ELSE 0 END
                ) AS signalements_en_cours,

                SUM(
                    CASE WHEN statut = 'Réparée'
                    THEN 1 ELSE 0 END
                ) AS signalements_repares

            FROM signalement_panne
        ";

        $stmt = $this->connexion->prepare($sql);
        $stmt->execute();

        $indicateurs = $stmt->fetch(PDO::FETCH_ASSOC);

        // Nombre d'ordres de réparation non clôturés.
        $sqlOrdres = "
            SELECT COUNT(*)
            FROM ordre_reparation
            WHERE statut IN (
                'Créé',
                'Planifié',
                'En cours',
                'Suspendu'
            )
        ";

        $stmt = $this->connexion->prepare($sqlOrdres);
        $stmt->execute();

        $indicateurs['ordres_actifs'] = (int) $stmt->fetchColumn();

        // Nombre de techniciens actifs et disponibles.
        $sqlTechniciens = "
            SELECT COUNT(*)
            FROM technicien
            WHERE actif = 1
            AND disponibilite = 'Disponible'
        ";

        $stmt = $this->connexion->prepare($sqlTechniciens);
        $stmt->execute();

        $indicateurs['techniciens_disponibles'] =
            (int) $stmt->fetchColumn();

        return $indicateurs;
    }


    // =====================================================
    // 2. EVOLUTION DES SIGNALEMENTS SUR 6 MOIS
    // =====================================================

    public function afficherEvolutionSignalements()
    {
        $sql = "
            SELECT
                DATE_FORMAT(date_signalement, '%Y-%m') AS mois,
                COUNT(*) AS total

            FROM signalement_panne

            WHERE date_signalement >= DATE_SUB(
                CURDATE(),
                INTERVAL 5 MONTH
            )

            GROUP BY DATE_FORMAT(date_signalement, '%Y-%m')

            ORDER BY mois ASC
        ";

        $stmt = $this->connexion->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // =====================================================
    // 3. REPARTITION DES SIGNALEMENTS PAR GRAVITE
    // =====================================================

    public function afficherRepartitionGravite()
    {
        $sql = "
            SELECT
                gravite,
                COUNT(*) AS total

            FROM signalement_panne

            GROUP BY gravite

            ORDER BY FIELD(
                gravite,
                'Critique',
                'Élevée',
                'Moyenne',
                'Faible'
            )
        ";

        $stmt = $this->connexion->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // =====================================================
    // 4. SIGNALEMENTS PRIORITAIRES
    // =====================================================

    public function afficherSignalementsPrioritaires()
    {
        $sql = "
            SELECT
                s.id,
                s.reference_signalement,
                s.type_transport,
                s.reference_transport,
                s.type_panne,
                s.localisation,
                s.gravite,
                s.statut,
                s.date_signalement,
                o.priorite

            FROM signalement_panne s

            LEFT JOIN ordre_reparation o
                ON s.id = o.signalement_id

            WHERE s.gravite IN ('Élevée', 'Critique')
               OR o.priorite IN ('Haute', 'Urgente')

            ORDER BY
                FIELD(s.gravite, 'Critique', 'Élevée'),
                FIELD(o.priorite, 'Urgente', 'Haute'),
                s.date_signalement ASC

            LIMIT 5
        ";

        $stmt = $this->connexion->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // =====================================================
    // 5. INTERVENTIONS EN COURS
    // =====================================================

    public function afficherInterventionsEnCours()
    {
        $sql = "
            SELECT
                i.id AS intervention_id,
                i.date_intervention,
                i.etat_intervention,
                s.id AS signalement_id,
                s.reference_signalement,
                s.type_transport,
                s.reference_transport,
                s.type_panne,
                s.localisation

            FROM intervention_reparation i

            INNER JOIN signalement_panne s
                ON i.signalement_id = s.id

            WHERE s.statut = 'En cours'

            ORDER BY i.date_intervention DESC

            LIMIT 5
        ";

        $stmt = $this->connexion->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // =====================================================
    // 6. DERNIERS SIGNALEMENTS
    // =====================================================

    public function afficherDerniersSignalements()
    {
        $sql = "
            SELECT
                id,
                reference_signalement,
                type_transport,
                type_panne,
                localisation,
                gravite,
                statut,
                date_signalement

            FROM signalement_panne

            ORDER BY date_signalement DESC

            LIMIT 5
        ";

        $stmt = $this->connexion->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}