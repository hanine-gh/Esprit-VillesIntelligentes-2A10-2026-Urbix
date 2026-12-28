<?php
declare(strict_types=1);

namespace App\Models;

/**
 * UN véhicule de covoiturage (+ nom du propriétaire) — table covoiturage_vehicules.
 * Uniquement des attributs privés + getters/setters (aucun SQL).
 */
class CovoiturageVehiculeModel extends Model
{
    private ?int $id = null;
    private ?int $userId = null;
    private string $marque = '';
    private string $modele = '';
    private ?string $couleur = null;
    private string $immatriculation = '';
    private int $nbPlaces = 4;
    private int $climatisation = 1;
    private string $proprietaireNom = '';
    private int $nbTrajets = 0;

    public static function fromArray(array $r): self
    {
        $o = new self();
        $o->setId(isset($r['id']) && $r['id'] !== '' ? (int) $r['id'] : null);
        $o->setUserId(isset($r['user_id']) && $r['user_id'] !== '' ? (int) $r['user_id'] : null);
        $o->setMarque((string) ($r['marque'] ?? ''));
        $o->setModele((string) ($r['modele'] ?? ''));
        $o->setCouleur(isset($r['couleur']) && $r['couleur'] !== '' ? (string) $r['couleur'] : null);
        $o->setImmatriculation((string) ($r['immatriculation'] ?? ''));
        $o->setNbPlaces((int) ($r['nb_places'] ?? 4));
        $o->setClimatisation((int) ($r['climatisation'] ?? 0));
        $o->setProprietaireNom((string) ($r['proprietaire_nom'] ?? ''));
        $o->setNbTrajets((int) ($r['nb_trajets'] ?? 0));
        return $o;
    }

    public function getId(): ?int { return $this->id; }
    public function getUserId(): ?int { return $this->userId; }
    public function getMarque(): string { return $this->marque; }
    public function getModele(): string { return $this->modele; }
    public function getCouleur(): ?string { return $this->couleur; }
    public function getImmatriculation(): string { return $this->immatriculation; }
    public function getNbPlaces(): int { return $this->nbPlaces; }
    public function getClimatisation(): int { return $this->climatisation; }
    public function getProprietaireNom(): string { return $this->proprietaireNom; }
    public function getNbTrajets(): int { return $this->nbTrajets; }

    public function setId(?int $v): void { $this->id = $v; }
    public function setUserId(?int $v): void { $this->userId = $v; }
    public function setMarque(string $v): void { $this->marque = $v; }
    public function setModele(string $v): void { $this->modele = $v; }
    public function setCouleur(?string $v): void { $this->couleur = $v; }
    public function setImmatriculation(string $v): void { $this->immatriculation = $v; }
    public function setNbPlaces(int $v): void { $this->nbPlaces = $v; }
    public function setClimatisation(int $v): void { $this->climatisation = $v; }
    public function setProprietaireNom(string $v): void { $this->proprietaireNom = $v; }
    public function setNbTrajets(int $v): void { $this->nbTrajets = $v; }
}
