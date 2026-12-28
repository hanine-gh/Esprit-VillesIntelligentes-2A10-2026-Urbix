<?php
// One line: attributes, getters and setters
namespace App\Models;

class LigneModel extends Model {
    private ?int $id = null;
    private string $nom = '';
    private string $stationDepart = '';
    private string $stationArrivee = '';
    private string $stationsIntermediaires = '';
    private ?float $distance = null;
    private string $etat = 'Operational';

    // Turn a database row into an object
    public static function fromArray(array $r): self {
        $l = new self();
        $l->setId(isset($r['id']) ? (int) $r['id'] : null);
        $l->setNom((string) ($r['nom'] ?? ''));
        $l->setStationDepart((string) ($r['station_depart'] ?? ''));
        $l->setStationArrivee((string) ($r['station_arrivee'] ?? ''));
        $l->setStationsIntermediaires((string) ($r['stations_intermediaires'] ?? ''));
        $l->setDistance(isset($r['distance']) && $r['distance'] !== '' ? (float) $r['distance'] : null);
        $l->setEtat((string) ($r['etat'] ?? 'Operational'));
        return $l;
    }

    // Full route: departure, middle stations, arrival
    public function getItineraire(): array {
        $milieu = array_filter(array_map('trim', explode(',', $this->stationsIntermediaires)), 'strlen');
        return array_values(array_merge([$this->stationDepart], $milieu, [$this->stationArrivee]));
    }

    public function getId(): ?int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function getStationDepart(): string { return $this->stationDepart; }
    public function getStationArrivee(): string { return $this->stationArrivee; }
    public function getStationsIntermediaires(): string { return $this->stationsIntermediaires; }
    public function getDistance(): ?float { return $this->distance; }
    public function getEtat(): string { return $this->etat; }

    public function setId(?int $id): void { $this->id = $id; }
    public function setNom(string $v): void { $this->nom = $v; }
    public function setStationDepart(string $v): void { $this->stationDepart = $v; }
    public function setStationArrivee(string $v): void { $this->stationArrivee = $v; }
    public function setStationsIntermediaires(string $v): void { $this->stationsIntermediaires = $v; }
    public function setDistance(?float $v): void { $this->distance = $v; }
    public function setEtat(string $v): void { $this->etat = $v; }
}
