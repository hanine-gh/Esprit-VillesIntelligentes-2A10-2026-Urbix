<?php

require_once __DIR__ . '/../../config/database.php';

class SignalementPanne
{
    private $connexion;
    private $table = "signalement_panne";

    public function __construct()
    {
        $database = new Database();
        $this->connexion = $database->getConnection();
    }

    private function validerIdentifiant($id)
    {
        $idValide = filter_var($id, FILTER_VALIDATE_INT);

        if ($idValide === false || $idValide <= 0) {
            return false;
        }

        return $idValide;
    }

    public function ajouter($donnees)
    {
        if (!is_array($donnees)) {
            return false;
        }

        try {
            $this->connexion->beginTransaction();

            $annee = date('Y');
            $codeTemporaire = bin2hex(random_bytes(3));
            $referenceTemporaire = 'URB-' . $annee . '-TMP-' . $codeTemporaire;

            $sql = "INSERT INTO " . $this->table . "
                    (
                        reference_signalement,
                        type_transport,
                        reference_transport,
                        type_panne,
                        description,
                        localisation,
                        gravite
                    )
                    VALUES
                    (
                        :reference_signalement,
                        :type_transport,
                        :reference_transport,
                        :type_panne,
                        :description,
                        :localisation,
                        :gravite
                    )";

            $stmt = $this->connexion->prepare($sql);

            $stmt->execute([
                ':reference_signalement' => $referenceTemporaire,
                ':type_transport' => $donnees['type_transport'],
                ':reference_transport' => $donnees['reference_transport'],
                ':type_panne' => $donnees['type_panne'],
                ':description' => $donnees['description'],
                ':localisation' => $donnees['localisation'],
                ':gravite' => $donnees['gravite']
            ]);

            $id = $this->connexion->lastInsertId();

            if (!$id) {
                throw new RuntimeException(
                    'Impossible de récupérer l’identifiant du signalement.'
                );
            }

            $reference = 'URB-' . $annee . '-'
                . str_pad($id, 6, '0', STR_PAD_LEFT);

            $sqlUpdate = "UPDATE " . $this->table . "
                          SET reference_signalement = :reference
                          WHERE id = :id";

            $stmtUpdate = $this->connexion->prepare($sqlUpdate);

            $stmtUpdate->execute([
                ':reference' => $reference,
                ':id' => $id
            ]);

            $this->connexion->commit();

            return $reference;

        } catch (Throwable $e) {

            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }

            error_log(
                '[URBIX - AJOUT SIGNALEMENT] ' . $e->getMessage()
            );

            return false;
        }
    }

    public function afficherTous()
    {
        $sql = "SELECT *
                FROM " . $this->table . "
                ORDER BY date_signalement DESC";

        $stmt = $this->connexion->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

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

    public function afficherParReference($reference)
    {
        if (!is_string($reference)) {
            return false;
        }

        $reference = trim($reference);

        if ($reference === '') {
            return false;
        }

        $sql = "SELECT *
                FROM " . $this->table . "
                WHERE reference_signalement = :reference";

        $stmt = $this->connexion->prepare($sql);

        $stmt->execute([
            ':reference' => $reference
        ]);

        return $stmt->fetch();
    }

    public function modifier($id, $donnees)
    {
        $id = $this->validerIdentifiant($id);

        if ($id === false || !is_array($donnees)) {
            return false;
        }

        $champsObligatoires = [
            'type_transport',
            'reference_transport',
            'type_panne',
            'description',
            'localisation',
            'gravite'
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

        $sql = "UPDATE " . $this->table . "
                SET
                    type_transport = :type_transport,
                    reference_transport = :reference_transport,
                    type_panne = :type_panne,
                    description = :description,
                    localisation = :localisation,
                    gravite = :gravite
                WHERE id = :id";

        $stmt = $this->connexion->prepare($sql);

        return $stmt->execute([
            ':id' => $id,
            ':type_transport' => trim($donnees['type_transport']),
            ':reference_transport' => trim($donnees['reference_transport']),
            ':type_panne' => trim($donnees['type_panne']),
            ':description' => trim($donnees['description']),
            ':localisation' => trim($donnees['localisation']),
            ':gravite' => trim($donnees['gravite'])
        ]);
    }

    public function supprimer($id)
    {
        $id = $this->validerIdentifiant($id);

        if ($id === false) {
            return false;
        }

        $sql = "DELETE FROM " . $this->table . "
                WHERE id = :id";

        $stmt = $this->connexion->prepare($sql);

        return $stmt->execute([
            ':id' => $id
        ]);
    }
}