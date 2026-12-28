<?php
declare(strict_types=1);

namespace App\Models;

/**
 * AccidentModel : déclaration d'accident d'un bus par son chauffeur (table bus_accidents).
 * Attributs privés + getters/setters + fromArray uniquement (aucun SQL ici).
 */
class AccidentModel extends Model
{
    private ?int $id = null;
    private int $busId = 0;
    private ?int $chauffeurId = null;
    private string $dateAccident = '';
    private string $lieu = '';
    private string $gravite = '';
    private string $description = '';
    private string $constatFichier = '';
    private string $constatNom = '';
    private string $statut = 'nouvelle';
    private ?string $createdAt = null;

    // Données d'affichage (jointures faites dans le contrôleur)
    private ?string $busMatricule = null;
    private ?string $chauffeurNom = null;
    private ?string $chauffeurPrenom = null;

    public static function fromArray(array $row): self
    {
        $a = new self();
        $a->setId(isset($row['id']) ? (int) $row['id'] : null);
        $a->setBusId((int) ($row['bus_id'] ?? 0));
        $a->setChauffeurId(isset($row['chauffeur_id']) ? (int) $row['chauffeur_id'] : null);
        $a->setDateAccident((string) ($row['date_accident'] ?? ''));
        $a->setLieu((string) ($row['lieu'] ?? ''));
        $a->setGravite((string) ($row['gravite'] ?? ''));
        $a->setDescription((string) ($row['description'] ?? ''));
        $a->setConstatFichier((string) ($row['constat_fichier'] ?? ''));
        $a->setConstatNom((string) ($row['constat_nom'] ?? ''));
        $a->setStatut((string) ($row['statut'] ?? 'nouvelle'));
        $a->setCreatedAt($row['created_at'] ?? null);
        $a->setBusMatricule($row['bus_matricule'] ?? null);
        $a->setChauffeurNom($row['chauffeur_nom'] ?? null);
        $a->setChauffeurPrenom($row['chauffeur_prenom'] ?? null);
        return $a;
    }

    public function getId(): ?int { return $this->id; }
    public function getBusId(): int { return $this->busId; }
    public function getChauffeurId(): ?int { return $this->chauffeurId; }
    public function getDateAccident(): string { return $this->dateAccident; }
    public function getLieu(): string { return $this->lieu; }
    public function getGravite(): string { return $this->gravite; }
    public function getDescription(): string { return $this->description; }
    public function getConstatFichier(): string { return $this->constatFichier; }
    public function getConstatNom(): string { return $this->constatNom; }
    public function getStatut(): string { return $this->statut; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getBusMatricule(): ?string { return $this->busMatricule; }
    public function getChauffeurNom(): ?string { return $this->chauffeurNom; }
    public function getChauffeurPrenom(): ?string { return $this->chauffeurPrenom; }

    public function setId(?int $id): void { $this->id = $id; }
    public function setBusId(int $id): void { $this->busId = $id; }
    public function setChauffeurId(?int $id): void { $this->chauffeurId = $id; }
    public function setDateAccident(string $d): void { $this->dateAccident = $d; }
    public function setLieu(string $l): void { $this->lieu = $l; }
    public function setGravite(string $g): void { $this->gravite = $g; }
    public function setDescription(string $d): void { $this->description = $d; }
    public function setConstatFichier(string $f): void { $this->constatFichier = $f; }
    public function setConstatNom(string $n): void { $this->constatNom = $n; }
    public function setStatut(string $s): void { $this->statut = $s; }
    public function setCreatedAt(?string $c): void { $this->createdAt = $c; }
    public function setBusMatricule(?string $m): void { $this->busMatricule = $m; }
    public function setChauffeurNom(?string $n): void { $this->chauffeurNom = $n; }
    public function setChauffeurPrenom(?string $p): void { $this->chauffeurPrenom = $p; }
}
