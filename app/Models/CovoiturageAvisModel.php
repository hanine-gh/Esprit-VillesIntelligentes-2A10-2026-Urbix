<?php
declare(strict_types=1);

namespace App\Models;

/**
 * UN avis laissé sur un conducteur (+ trajet, auteur, conducteur) — table covoiturage_avis.
 * Uniquement des attributs privés + getters/setters (aucun SQL).
 */
class CovoiturageAvisModel extends Model
{
    private ?int $id = null;
    private int $trajetId = 0;
    private int $auteurId = 0;
    private int $conducteurId = 0;
    private int $note = 0;
    private ?string $commentaire = null;
    private string $dateAvis = '';
    private string $auteurNom = '';
    private string $conducteurNom = '';
    private string $trajetLibelle = '';

    public static function fromArray(array $r): self
    {
        $o = new self();
        $o->setId(isset($r['id']) && $r['id'] !== '' ? (int) $r['id'] : null);
        $o->setTrajetId((int) ($r['trajet_id'] ?? 0));
        $o->setAuteurId((int) ($r['auteur_id'] ?? 0));
        $o->setConducteurId((int) ($r['conducteur_id'] ?? 0));
        $o->setNote((int) ($r['note'] ?? 0));
        $o->setCommentaire(isset($r['commentaire']) && $r['commentaire'] !== '' ? (string) $r['commentaire'] : null);
        $o->setDateAvis((string) ($r['date_avis'] ?? ''));
        $o->setAuteurNom((string) ($r['auteur_nom'] ?? ''));
        $o->setConducteurNom((string) ($r['conducteur_nom'] ?? ''));
        $o->setTrajetLibelle((string) ($r['trajet_libelle'] ?? ''));
        return $o;
    }

    public function getId(): ?int { return $this->id; }
    public function getTrajetId(): int { return $this->trajetId; }
    public function getAuteurId(): int { return $this->auteurId; }
    public function getConducteurId(): int { return $this->conducteurId; }
    public function getNote(): int { return $this->note; }
    public function getCommentaire(): ?string { return $this->commentaire; }
    public function getDateAvis(): string { return $this->dateAvis; }
    public function getAuteurNom(): string { return $this->auteurNom; }
    public function getConducteurNom(): string { return $this->conducteurNom; }
    public function getTrajetLibelle(): string { return $this->trajetLibelle; }

    public function setId(?int $v): void { $this->id = $v; }
    public function setTrajetId(int $v): void { $this->trajetId = $v; }
    public function setAuteurId(int $v): void { $this->auteurId = $v; }
    public function setConducteurId(int $v): void { $this->conducteurId = $v; }
    public function setNote(int $v): void { $this->note = $v; }
    public function setCommentaire(?string $v): void { $this->commentaire = $v; }
    public function setDateAvis(string $v): void { $this->dateAvis = $v; }
    public function setAuteurNom(string $v): void { $this->auteurNom = $v; }
    public function setConducteurNom(string $v): void { $this->conducteurNom = $v; }
    public function setTrajetLibelle(string $v): void { $this->trajetLibelle = $v; }
}
