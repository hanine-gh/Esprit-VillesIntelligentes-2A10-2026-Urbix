<?php

require_once __DIR__ . '/../database.php';

class Technicien
{
    private $connexion;

    private $table = "technicien";
    private $tableSpecialite = "specialite";
    private $tableTechnicienSpecialite = "technicien_specialite";

    private $disponibilitesAutorisees = [
        'Disponible',
        'Indisponible'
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
    // 3. VALIDATION DES DONNEES
    // =====================================================

    private function validerDonnees($donnees)
    {
        $champsObligatoires = [
            'matricule',
            'nom',
            'prenom'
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

        if (
            isset($donnees['disponibilite']) &&
            !in_array(
                $donnees['disponibilite'],
                $this->disponibilitesAutorisees,
                true
            )
        ) {
            return false;
        }

        // Nom et prénom : lettres uniquement ; matricule : lettres, chiffres, tirets
        if (
            !preg_match("/^[\\p{L}][\\p{L} '.-]{1,49}$/u", trim($donnees['nom'])) ||
            !preg_match("/^[\\p{L}][\\p{L} '.-]{1,49}$/u", trim($donnees['prenom'])) ||
            !preg_match('/^[A-Za-z0-9-]{2,20}$/', trim($donnees['matricule']))
        ) {
            return false;
        }

        // Téléphone facultatif : 8 à 15 chiffres
        if (
            isset($donnees['telephone']) &&
            is_string($donnees['telephone']) &&
            trim($donnees['telephone']) !== '' &&
            !preg_match('/^\\+?[0-9 ]{8,15}$/', trim($donnees['telephone']))
        ) {
            return false;
        }

        if (
            isset($donnees['email']) &&
            $donnees['email'] !== '' &&
            !filter_var($donnees['email'], FILTER_VALIDATE_EMAIL)
        ) {
            return false;
        }

        return true;
    }


    // =====================================================
    // 4. VERIFIER LES SPECIALITES
    // =====================================================

    private function validerSpecialites($specialites)
    {
        if (!is_array($specialites)) {
            return false;
        }

        foreach ($specialites as $id) {

            if ($this->validerIdentifiant($id) === false) {
                return false;
            }
        }

        if (empty($specialites)) {
            return true;
        }

        $specialites = array_unique(
            array_map('intval', $specialites)
        );

        $placeholders = implode(
            ',',
            array_fill(0, count($specialites), '?')
        );

        $sql = "SELECT COUNT(*)
                FROM specialite
                WHERE actif = 1
                AND id IN ($placeholders)";

        $stmt = $this->connexion->prepare($sql);
        $stmt->execute(array_values($specialites));

        return (int) $stmt->fetchColumn() === count($specialites);
    }


    // =====================================================
    // 5. ASSOCIER LES SPECIALITES
    // =====================================================

    private function associerSpecialites($technicienId, $specialites)
    {
        $sql = "INSERT INTO technicien_specialite
                (technicien_id, specialite_id)
                VALUES (:technicien_id, :specialite_id)";

        $stmt = $this->connexion->prepare($sql);

        foreach (array_unique($specialites) as $specialiteId) {

            $stmt->execute([
                ':technicien_id' => $technicienId,
                ':specialite_id' => $specialiteId
            ]);
        }
    }


    // =====================================================
    // 6. AJOUTER UN TECHNICIEN
    // =====================================================

    public function ajouter($donnees)
    {
        try {

            if (!$this->validerDonnees($donnees)) {
                return false;
            }

            $specialites = $donnees['specialites'] ?? [];

            if (!$this->validerSpecialites($specialites)) {
                return false;
            }

            $this->connexion->beginTransaction();

            $sql = "INSERT INTO technicien
                    (
                        matricule,
                        nom,
                        prenom,
                        telephone,
                        email,
                        disponibilite
                    )
                    VALUES
                    (
                        :matricule,
                        :nom,
                        :prenom,
                        :telephone,
                        :email,
                        :disponibilite
                    )";

            $stmt = $this->connexion->prepare($sql);

            $stmt->execute([
                ':matricule' => trim($donnees['matricule']),
                ':nom' => trim($donnees['nom']),
                ':prenom' => trim($donnees['prenom']),
                ':telephone' => $donnees['telephone'] ?? null,
                ':email' => !empty($donnees['email'])
                    ? trim($donnees['email'])
                    : null,
                ':disponibilite' => $donnees['disponibilite']
                    ?? 'Disponible'
            ]);

            $technicienId = (int) $this->connexion->lastInsertId();

            $this->associerSpecialites(
                $technicienId,
                $specialites
            );

            $this->connexion->commit();

            return $technicienId;

        } catch (Throwable $e) {

            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }

            error_log(
                "Erreur ajout technicien : " . $e->getMessage()
            );

            return false;
        }
    }


    // =====================================================
    // 7. AFFICHER TOUS LES TECHNICIENS
    // =====================================================

    public function afficherTous()
    {
        $sql = "SELECT
                    t.*,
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

                GROUP BY t.id

                ORDER BY t.nom, t.prenom";

        $stmt = $this->connexion->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // =====================================================
    // 8. AFFICHER UN TECHNICIEN PAR SON ID
    // =====================================================

    public function afficherParId($id)
    {
        $id = $this->validerIdentifiant($id);

        if ($id === false) {
            return false;
        }

        $sql = "SELECT *
                FROM technicien
                WHERE id = :id";

        $stmt = $this->connexion->prepare($sql);

        $stmt->execute([
            ':id' => $id
        ]);

        $technicien = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$technicien) {
            return false;
        }

        $sql = "SELECT s.*
                FROM specialite s

                INNER JOIN technicien_specialite ts
                    ON s.id = ts.specialite_id

                WHERE ts.technicien_id = :id";

        $stmt = $this->connexion->prepare($sql);

        $stmt->execute([
            ':id' => $id
        ]);

        $technicien['specialites'] = $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );

        return $technicien;
    }


    // =====================================================
    // 9. MODIFIER UN TECHNICIEN
    // =====================================================

    public function modifier($id, $donnees)
    {
        try {

            $id = $this->validerIdentifiant($id);

            if (
                $id === false ||
                !$this->validerDonnees($donnees)
            ) {
                return false;
            }

            $specialites = $donnees['specialites'] ?? [];

            if (!$this->validerSpecialites($specialites)) {
                return false;
            }

            $this->connexion->beginTransaction();

            $sql = "UPDATE technicien
                    SET
                        matricule = :matricule,
                        nom = :nom,
                        prenom = :prenom,
                        telephone = :telephone,
                        email = :email,
                        disponibilite = :disponibilite

                    WHERE id = :id
                    AND actif = 1";

            $stmt = $this->connexion->prepare($sql);

            $stmt->execute([
                ':matricule' => trim($donnees['matricule']),
                ':nom' => trim($donnees['nom']),
                ':prenom' => trim($donnees['prenom']),
                ':telephone' => $donnees['telephone'] ?? null,
                ':email' => !empty($donnees['email'])
                    ? trim($donnees['email'])
                    : null,
                ':disponibilite' => $donnees['disponibilite']
                    ?? 'Disponible',
                ':id' => $id
            ]);

            $sql = "DELETE FROM technicien_specialite
                    WHERE technicien_id = :id";

            $stmt = $this->connexion->prepare($sql);

            $stmt->execute([
                ':id' => $id
            ]);

            $this->associerSpecialites(
                $id,
                $specialites
            );

            $this->connexion->commit();

            return true;

        } catch (Throwable $e) {

            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }

            error_log(
                "Erreur modification technicien : "
                . $e->getMessage()
            );

            return false;
        }
    }


    // =====================================================
    // 10. DESACTIVER UN TECHNICIEN
    // =====================================================

    public function desactiver($id)
    {
        $id = $this->validerIdentifiant($id);

        if ($id === false) {
            return false;
        }

        $sql = "UPDATE technicien
                SET actif = 0,
                    disponibilite = 'Indisponible'
                WHERE id = :id
                AND actif = 1";

        $stmt = $this->connexion->prepare($sql);

        $stmt->execute([
            ':id' => $id
        ]);

        return $stmt->rowCount() > 0;
    }


    // =====================================================
    // 11. RECHERCHE MULTICRITERE
    // =====================================================

    public function rechercher($criteres = [])
    {
        $sql = "SELECT
                    t.*,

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

                WHERE t.actif = 1";

        $parametres = [];

        if (!empty($criteres['nom'])) {

            $sql .= " AND (
                        t.nom LIKE :nom
                        OR t.prenom LIKE :nom
                        OR t.matricule LIKE :nom
                    )";

            $parametres[':nom'] =
                '%' . trim($criteres['nom']) . '%';
        }

        if (!empty($criteres['disponibilite'])) {

            if (!in_array(
                $criteres['disponibilite'],
                $this->disponibilitesAutorisees,
                true
            )) {
                return [];
            }

            $sql .= " AND t.disponibilite = :disponibilite";

            $parametres[':disponibilite'] =
                $criteres['disponibilite'];
        }

        if (!empty($criteres['specialite_id'])) {

            $specialiteId = $this->validerIdentifiant(
                $criteres['specialite_id']
            );

            if ($specialiteId === false) {
                return [];
            }

            $sql .= " AND EXISTS (
                        SELECT 1
                        FROM technicien_specialite ts2
                        WHERE ts2.technicien_id = t.id
                        AND ts2.specialite_id = :specialite_id
                    )";

            $parametres[':specialite_id'] = $specialiteId;
        }

        $sql .= " GROUP BY t.id
                  ORDER BY t.nom, t.prenom";

        $stmt = $this->connexion->prepare($sql);

        $stmt->execute($parametres);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // =====================================================
// 12. AFFICHER LES SPECIALITES ACTIVES
// =====================================================

public function afficherSpecialites()
{
    $sql = "SELECT id, libelle, description
            FROM specialite
            WHERE actif = 1
            ORDER BY libelle";

    $stmt = $this->connexion->prepare($sql);

    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
}