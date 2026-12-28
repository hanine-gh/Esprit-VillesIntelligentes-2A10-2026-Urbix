<?php
// One alert: attributes, getters and setters
namespace App\Models;

class AlerteModel extends Model {
    private ?int $id = null;
    private string $type = '';
    private ?int $trainId = null;
    private int $ligneId = 0;
    private ?string $station = null;
    private ?int $dureeRetard = null;
    private string $dateAlerte = '';
    private ?string $heureAlerte = null;
    private string $description = '';
    private string $etat = 'Active';
    private string $trainNumero = '';   // jointures, pour l'affichage
    private string $ligneNom = '';

    // Turn a database row into an object
    public static function fromArray(array $r): self {
        $a = new self();
        $a->setId(isset($r['id']) ? (int) $r['id'] : null);
        $a->setType((string) ($r['type'] ?? ''));
        $a->setTrainId(isset($r['train_id']) ? (int) $r['train_id'] : null);
        $a->setLigneId((int) ($r['ligne_id'] ?? 0));
        $a->setStation(isset($r['station']) && $r['station'] !== '' ? (string) $r['station'] : null);
        $a->setDureeRetard(isset($r['duree_retard']) && $r['duree_retard'] !== '' ? (int) $r['duree_retard'] : null);
        $a->setDateAlerte((string) ($r['date_alerte'] ?? ''));
        $a->setHeureAlerte(isset($r['heure_alerte']) && $r['heure_alerte'] !== '' ? substr((string) $r['heure_alerte'], 0, 5) : null);
        $a->setDescription((string) ($r['description'] ?? ''));
        $a->setEtat((string) ($r['etat'] ?? 'Active'));
        $a->setTrainNumero((string) ($r['train_numero'] ?? ''));
        $a->setLigneNom((string) ($r['ligne_nom'] ?? ''));
        return $a;
    }

    public function getId(): ?int { return $this->id; }
    public function getType(): string { return $this->type; }
    public function getTrainId(): ?int { return $this->trainId; }
    public function getLigneId(): int { return $this->ligneId; }
    public function getStation(): ?string { return $this->station; }
    public function getDureeRetard(): ?int { return $this->dureeRetard; }
    public function getDateAlerte(): string { return $this->dateAlerte; }
    public function getHeureAlerte(): ?string { return $this->heureAlerte; }
    public function getDescription(): string { return $this->description; }
    public function getEtat(): string { return $this->etat; }
    public function getTrainNumero(): string { return $this->trainNumero; }
    public function getLigneNom(): string { return $this->ligneNom; }

    public function setId(?int $id): void { $this->id = $id; }
    public function setType(string $v): void { $this->type = $v; }
    public function setTrainId(?int $v): void { $this->trainId = $v; }
    public function setLigneId(int $v): void { $this->ligneId = $v; }
    public function setStation(?string $v): void { $this->station = $v; }
    public function setDureeRetard(?int $v): void { $this->dureeRetard = $v; }
    public function setDateAlerte(string $v): void { $this->dateAlerte = $v; }
    public function setHeureAlerte(?string $v): void { $this->heureAlerte = $v; }
    public function setDescription(string $v): void { $this->description = $v; }
    public function setEtat(string $v): void { $this->etat = $v; }
    public function setTrainNumero(string $v): void { $this->trainNumero = $v; }
    public function setLigneNom(string $v): void { $this->ligneNom = $v; }
}
