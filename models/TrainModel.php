<?php
// One metro: attributes, getters and setters
namespace App\Models;

class TrainModel extends Model {
    private ?int $id = null;
    private string $numero = '';
    private string $stationDebut = '';
    private int $capacite = 0;
    private int $ligneId = 0;
    private string $etat = 'In service';
    private string $ligneNom = '';   // nom de la ligne (jointure, pour l'affichage)

    // Turn a database row into an object
    public static function fromArray(array $r): self {
        $t = new self();
        $t->setId(isset($r['id']) ? (int) $r['id'] : null);
        $t->setNumero((string) ($r['numero'] ?? ''));
        $t->setStationDebut((string) ($r['station_debut'] ?? ''));
        $t->setCapacite((int) ($r['capacite'] ?? 0));
        $t->setLigneId((int) ($r['ligne_id'] ?? 0));
        $t->setEtat((string) ($r['etat'] ?? 'In service'));
        $t->setLigneNom((string) ($r['ligne_nom'] ?? ''));
        return $t;
    }

    public function getId(): ?int { return $this->id; }
    public function getNumero(): string { return $this->numero; }
    public function getStationDebut(): string { return $this->stationDebut; }
    public function getCapacite(): int { return $this->capacite; }
    public function getLigneId(): int { return $this->ligneId; }
    public function getEtat(): string { return $this->etat; }
    public function getLigneNom(): string { return $this->ligneNom; }

    public function setId(?int $id): void { $this->id = $id; }
    public function setNumero(string $v): void { $this->numero = $v; }
    public function setStationDebut(string $v): void { $this->stationDebut = $v; }
    public function setCapacite(int $v): void { $this->capacite = $v; }
    public function setLigneId(int $v): void { $this->ligneId = $v; }
    public function setEtat(string $v): void { $this->etat = $v; }
    public function setLigneNom(string $v): void { $this->ligneNom = $v; }
}
