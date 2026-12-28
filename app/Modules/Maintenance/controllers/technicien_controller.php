<?php

require_once __DIR__ . '/../models/technicien.php';

class TechnicienController
{
    private $model;

    // =====================================================
    // 1. CONSTRUCTEUR
    // =====================================================

    public function __construct()
    {
        $this->model = new Technicien();
    }


    // =====================================================
    // 2. VALIDER UN IDENTIFIANT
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
    // 3. AJOUTER UN TECHNICIEN
    // =====================================================

    public function ajouter($donnees)
    {
        if (!is_array($donnees)) {
            return [
                'succes' => false,
                'message' => 'Les données transmises sont invalides.'
            ];
        }

        $technicienId = $this->model->ajouter($donnees);

        if (!$technicienId) {
            return [
                'succes' => false,
                'message' => 'L’ajout du technicien a échoué. Vérifiez les informations et les spécialités sélectionnées.'
            ];
        }

        return [
            'succes' => true,
            'message' => 'Le technicien a été ajouté avec succès.',
            'technicien_id' => $technicienId
        ];
    }


    // =====================================================
    // 4. MODIFIER UN TECHNICIEN
    // =====================================================

    public function modifier($id, $donnees)
    {
        $id = $this->validerIdentifiant($id);

        if ($id === false) {
            return [
                'succes' => false,
                'message' => 'Identifiant du technicien invalide.'
            ];
        }

        if (!is_array($donnees)) {
            return [
                'succes' => false,
                'message' => 'Les données transmises sont invalides.'
            ];
        }

        $succes = $this->model->modifier($id, $donnees);

        if (!$succes) {
            return [
                'succes' => false,
                'message' => 'La modification du technicien a échoué. Vérifiez les informations saisies.'
            ];
        }

        return [
            'succes' => true,
            'message' => 'Le technicien a été modifié avec succès.'
        ];
    }


    // =====================================================
    // 5. AFFICHER TOUS LES TECHNICIENS
    // =====================================================

    public function afficherTous()
    {
        $techniciens = $this->model->afficherTous();

        return is_array($techniciens)
            ? $techniciens
            : [];
    }


    // =====================================================
    // 6. AFFICHER UN TECHNICIEN PAR SON ID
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
    // 7. DESACTIVER UN TECHNICIEN
    // =====================================================

    public function desactiver($id)
    {
        $id = $this->validerIdentifiant($id);

        if ($id === false) {
            return [
                'succes' => false,
                'message' => 'Identifiant du technicien invalide.'
            ];
        }

        $succes = $this->model->desactiver($id);

        if (!$succes) {
            return [
                'succes' => false,
                'message' => 'La désactivation du technicien a échoué.'
            ];
        }

        return [
            'succes' => true,
            'message' => 'Le technicien a été désactivé avec succès.'
        ];
    }


    // =====================================================
    // 8. RECHERCHE MULTICRITERE
    // =====================================================

    public function rechercher($criteres = [])
    {
        if (!is_array($criteres)) {
            return [];
        }

        return $this->model->rechercher($criteres);
    }

    // =====================================================
// 9. AFFICHER LES SPECIALITES
// =====================================================

public function afficherSpecialites()
{
    $specialites = $this->model->afficherSpecialites();

    return is_array($specialites)
        ? $specialites
        : [];
}
}