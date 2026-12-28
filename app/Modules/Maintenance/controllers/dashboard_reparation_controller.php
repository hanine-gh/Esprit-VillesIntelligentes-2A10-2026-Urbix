<?php

require_once __DIR__ . '/../models/dashboard_reparation.php';

class DashboardReparationController
{
    private $model;

    public function __construct()
    {
        $this->model = new DashboardReparation();
    }

    public function afficherTableauDeBord()
    {
        return [
            'indicateurs' => $this->model->afficherIndicateurs(),

            'evolution' => $this->model->afficherEvolutionSignalements(),

            'repartitionGravite' => $this->model->afficherRepartitionGravite(),

            'signalementsPrioritaires' => $this->model->afficherSignalementsPrioritaires(),

            'interventionsEnCours' => $this->model->afficherInterventionsEnCours(),

            'derniersSignalements' => $this->model->afficherDerniersSignalements()
        ];
    }
}