<?php
// One schedule: attributes, getters and setters
namespace App\Models;

class HoraireModel extends Model {
    private ?int $id = null;
    private int $trainId = 0;
    private int $ligneId = 0;
    private string $stationDepart = '';
    private string $heureDepart = '';
    private string $stationArrivee = '';
    private string $heureArrivee = '';
    private string $dateTrajet = '';
    private string $etat = "On time";
    private ?float $prix = null;
    private string $trainNumero = '';   // jointures, pour l'affichage
    private string $ligneNom = '';

    // Turn a database row into an object
    public static function fromArray(array $r): self {
        $h = new self();
        $h->setId(isset($r['id']) ? (int) $r['id'] : null);
        $h->setTrainId((int) ($r['train_id'] ?? 0));
        $h->setLigneId((int) ($r['ligne_id'] ?? 0));
        $h->setStationDepart((string) ($r['station_depart'] ?? ''));
        $h->setHeureDepart(substr((string) ($r['heure_depart'] ?? ''), 0, 5));
        $h->setStationArrivee((string) ($r['station_arrivee'] ?? ''));
        $h->setHeureArrivee(substr((string) ($r['heure_arrivee'] ?? ''), 0, 5));
        $h->setDateTrajet((string) ($r['date_trajet'] ?? ''));
        $h->setEtat((string) ($r['etat'] ?? "On time"));
        $h->setPrix(isset($r['prix']) && $r['prix'] !== '' ? (float) $r['prix'] : null);
        $h->setTrainNumero((string) ($r['train_numero'] ?? ''));
        $h->setLigneNom((string) ($r['ligne_nom'] ?? ''));
        return $h;
    }

    public function getDuree(): string {
        $min = (int) ((strtotime($this->heureArrivee) - strtotime($this->heureDepart)) / 60);
        return $min < 60 ? $min . ' min' : intdiv($min, 60) . ' h ' . str_pad((string) ($min % 60), 2, '0', STR_PAD_LEFT);
    }

    public function getEtatLibelle(): string {
        return $this->etat === "On time" ? "On time" : $this->etat;
    }

    public function getId(): ?int { return $this->id; }
    public function getTrainId(): int { return $this->trainId; }
    public function getLigneId(): int { return $this->ligneId; }
    public function getStationDepart(): string { return $this->stationDepart; }
    public function getHeureDepart(): string { return $this->heureDepart; }
    public function getStationArrivee(): string { return $this->stationArrivee; }
    public function getHeureArrivee(): string { return $this->heureArrivee; }
    public function getDateTrajet(): string { return $this->dateTrajet; }
    public function getEtat(): string { return $this->etat; }
    public function getPrix(): ?float { return $this->prix; }
    public function getTrainNumero(): string { return $this->trainNumero; }
    public function getLigneNom(): string { return $this->ligneNom; }

    public function setId(?int $id): void { $this->id = $id; }
    public function setTrainId(int $v): void { $this->trainId = $v; }
    public function setLigneId(int $v): void { $this->ligneId = $v; }
    public function setStationDepart(string $v): void { $this->stationDepart = $v; }
    public function setHeureDepart(string $v): void { $this->heureDepart = $v; }
    public function setStationArrivee(string $v): void { $this->stationArrivee = $v; }
    public function setHeureArrivee(string $v): void { $this->heureArrivee = $v; }
    public function setDateTrajet(string $v): void { $this->dateTrajet = $v; }
    public function setEtat(string $v): void { $this->etat = $v; }
    public function setPrix(?float $v): void { $this->prix = $v; }
    public function setTrainNumero(string $v): void { $this->trainNumero = $v; }
    public function setLigneNom(string $v): void { $this->ligneNom = $v; }
}
