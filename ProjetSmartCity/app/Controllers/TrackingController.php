<?php
namespace App\Controllers;

use App\Models\Station;
use App\Models\Horaire;

class TrackingController extends Controller {

    // Page de suivi GPS : recherche d'un louage par numéro de série
    public function index(): void {
        $this->page      = 'tracking';
        $this->title     = 'Suivi du louage | Urbix';
        $this->bodyClass = 'is-preload';

        $serie  = trim((string) ($_GET['serie'] ?? ''));
        $result = $this->resolve($serie);

        $this->render('tracking', [
            'serie'     => $serie,
            'selection' => $result['selection'],
            'error'     => $result['error'],
        ]);
    }

    // Détermine le suivi à afficher selon le numéro de série (immatriculation)
    private function resolve(string $serie): array {
        if ($serie === '') {
            return ['selection' => null, 'error' => null];
        }

        $now      = new \DateTimeImmutable();
        $vehicule = Horaire::vehiculeBySerie($serie);
        if ($vehicule === null) {
            return [
                'selection' => null,
                'error'     => 'Aucun louage ne correspond au numéro de série « ' . $serie . ' ».',
            ];
        }

        $horaires = Horaire::forVehicule((int) $vehicule['id']);
        if (!$horaires) {
            return [
                'selection' => null,
                'error'     => 'Le louage ' . $vehicule['immatriculation'] . ' n\'a aucun trajet planifié.',
            ];
        }

        $chosen = $this->closestHoraire($horaires, $now);
        return [
            'selection' => $this->buildSelection($chosen['depart'], $chosen['arrivee'], $chosen, $now),
            'error'     => null,
        ];
    }

    // Coordonnées GPS et position estimée du véhicule le long du trajet
    private function buildSelection(string $departVille, string $arriveeVille, ?array $horaire, \DateTimeImmutable $now): array {
        $depart  = Station::coordinates($departVille);
        $arrivee = Station::coordinates($arriveeVille);

        $progress   = 0.0;
        $vehicule   = null;
        $chauffeur  = null;
        $departPlan = null;
        $eta        = null;

        if ($horaire !== null) {
            $departAt  = new \DateTimeImmutable($horaire['depart_at']);
            $arriveeAt = new \DateTimeImmutable($horaire['arrivee_at']);
            $total     = $arriveeAt->getTimestamp() - $departAt->getTimestamp();
            if ($total > 0) {
                $progress = ($now->getTimestamp() - $departAt->getTimestamp()) / $total;
            }
            $progress   = max(0.0, min(1.0, $progress));
            $departPlan = $departAt->format('d/m/Y H:i');
            $eta        = $arriveeAt->format('H:i');
            $vehicule   = $horaire['vehicule']
                ? $horaire['vehicule'] . ($horaire['immatriculation'] ? ' (' . $horaire['immatriculation'] . ')' : '')
                : ($horaire['immatriculation'] ?: null);
            $chauffeur  = $horaire['chauffeur'] ?: null;
        }

        // Position estimée : interpolation linéaire le long du trajet
        $position = null;
        if ($depart !== null && $arrivee !== null) {
            $position = [
                'lat' => $depart[0] + ($arrivee[0] - $depart[0]) * $progress,
                'lng' => $depart[1] + ($arrivee[1] - $depart[1]) * $progress,
            ];
        }

        return [
            'departVille'  => $departVille,
            'arriveeVille' => $arriveeVille,
            'depart'       => $depart,
            'arrivee'      => $arrivee,
            'position'     => $position,
            'progress'     => $progress,
            'vehicule'     => $vehicule,
            'chauffeur'    => $chauffeur,
            'departPlan'   => $departPlan,
            'eta'          => $eta,
        ];
    }

    // Départ dont la fenêtre contient l'instant présent, ou le plus proche
    private function closestHoraire(array $horaires, \DateTimeImmutable $now): array {
        $best = null;
        $bestDiff = null;
        foreach ($horaires as $h) {
            $departAt  = new \DateTimeImmutable($h['depart_at']);
            $arriveeAt = new \DateTimeImmutable($h['arrivee_at']);
            if ($now >= $departAt && $now <= $arriveeAt) {
                return $h; // départ en cours
            }
            $diff = abs($now->getTimestamp() - $departAt->getTimestamp());
            if ($bestDiff === null || $diff < $bestDiff) {
                $bestDiff = $diff;
                $best     = $h;
            }
        }
        return $best;
    }
}
