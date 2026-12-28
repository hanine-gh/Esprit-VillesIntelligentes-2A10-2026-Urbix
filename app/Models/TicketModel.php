<?php
declare(strict_types=1);

namespace App\Models;

/**
 * TicketModel : ticket de bus acheté en ligne (table tickets).
 * Attributs privés + getters/setters + fromArray uniquement (aucun SQL ici).
 */
class TicketModel extends Model
{
    private ?int $id = null;
    private string $reference = '';
    private string $codeControle = '';
    private int $userId = 0;
    private int $trajetId = 0;
    private ?int $demandeId = null;
    private ?int $stationId = null;
    private string $dateVoyage = '';
    private int $nbPersonnes = 0;
    private float $prixUnitaire = 0.0;
    private int $reductionPct = 0;
    private float $montant = 0.0;
    private string $statut = 'en_attente_email';
    private ?string $otpHash = null;
    private ?string $otpExpire = null;
    private int $otpEssais = 0;
    private ?string $otpEnvoyeAt = null;
    private ?string $paiementMode = null;
    private ?string $paiementRef = null;
    private ?string $payeAt = null;
    private ?string $utiliseAt = null;
    private ?int $validePar = null;
    private ?string $createdAt = null;

    // Données d'affichage (jointures faites dans le contrôleur)
    private ?string $trajetCode = null;
    private ?string $trajetNom = null;
    private ?string $pointDepart = null;
    private ?string $pointArrivee = null;
    private ?string $heureDepart = null;
    private ?string $heureArrivee = null;
    private ?string $stationNom = null;
    private ?string $heurePassage = null;
    private ?string $voyageurNom = null;
    private ?string $voyageurPrenom = null;
    private ?string $voyageurEmail = null;
    private ?string $busMatricule = null;
    private ?string $validateurNom = null;

    public static function fromArray(array $row): self
    {
        $t = new self();
        $t->setId(isset($row['id']) ? (int) $row['id'] : null);
        $t->setReference((string) ($row['reference'] ?? ''));
        $t->setCodeControle((string) ($row['code_controle'] ?? ''));
        $t->setUserId((int) ($row['user_id'] ?? 0));
        $t->setTrajetId((int) ($row['trajet_id'] ?? 0));
        $t->setDemandeId(isset($row['demande_id']) ? (int) $row['demande_id'] : null);
        $t->setStationId(isset($row['station_id']) ? (int) $row['station_id'] : null);
        $t->setDateVoyage((string) ($row['date_voyage'] ?? ''));
        $t->setNbPersonnes((int) ($row['nb_personnes'] ?? 0));
        $t->setPrixUnitaire((float) ($row['prix_unitaire'] ?? 0));
        $t->setReductionPct((int) ($row['reduction_pct'] ?? 0));
        $t->setMontant((float) ($row['montant'] ?? 0));
        $t->setStatut((string) ($row['statut'] ?? 'en_attente_email'));
        $t->setOtpHash(isset($row['otp_hash']) ? (string) $row['otp_hash'] : null);
        $t->setOtpExpire(isset($row['otp_expire']) ? (string) $row['otp_expire'] : null);
        $t->setOtpEssais((int) ($row['otp_essais'] ?? 0));
        $t->setOtpEnvoyeAt(isset($row['otp_envoye_at']) ? (string) $row['otp_envoye_at'] : null);
        $t->setPaiementMode(isset($row['paiement_mode']) ? (string) $row['paiement_mode'] : null);
        $t->setPaiementRef(isset($row['paiement_ref']) ? (string) $row['paiement_ref'] : null);
        $t->setPayeAt(isset($row['paye_at']) ? (string) $row['paye_at'] : null);
        $t->setUtiliseAt(isset($row['utilise_at']) ? (string) $row['utilise_at'] : null);
        $t->setValidePar(isset($row['valide_par']) ? (int) $row['valide_par'] : null);
        $t->setCreatedAt(isset($row['created_at']) ? (string) $row['created_at'] : null);
        $t->setTrajetCode(isset($row['trajet_code']) ? (string) $row['trajet_code'] : null);
        $t->setTrajetNom(isset($row['trajet_nom']) ? (string) $row['trajet_nom'] : null);
        $t->setPointDepart(isset($row['point_depart']) ? (string) $row['point_depart'] : null);
        $t->setPointArrivee(isset($row['point_arrivee']) ? (string) $row['point_arrivee'] : null);
        $t->setHeureDepart(isset($row['heure_depart']) ? substr((string) $row['heure_depart'], 0, 5) : null);
        $t->setHeureArrivee(isset($row['heure_arrivee']) ? substr((string) $row['heure_arrivee'], 0, 5) : null);
        $t->setStationNom(isset($row['station_nom']) ? (string) $row['station_nom'] : null);
        $t->setHeurePassage(isset($row['heure_passage']) ? substr((string) $row['heure_passage'], 0, 5) : null);
        $t->setVoyageurNom(isset($row['voyageur_nom']) ? (string) $row['voyageur_nom'] : null);
        $t->setVoyageurPrenom(isset($row['voyageur_prenom']) ? (string) $row['voyageur_prenom'] : null);
        $t->setVoyageurEmail(isset($row['voyageur_email']) ? (string) $row['voyageur_email'] : null);
        $t->setBusMatricule(isset($row['bus_matricule']) ? (string) $row['bus_matricule'] : null);
        $t->setValidateurNom(isset($row['validateur_nom']) ? (string) $row['validateur_nom'] : null);
        return $t;
    }

    public function getId(): ?int { return $this->id; }
    public function getReference(): string { return $this->reference; }
    public function getCodeControle(): string { return $this->codeControle; }
    public function getUserId(): int { return $this->userId; }
    public function getTrajetId(): int { return $this->trajetId; }
    public function getDemandeId(): ?int { return $this->demandeId; }
    public function getStationId(): ?int { return $this->stationId; }
    public function getDateVoyage(): string { return $this->dateVoyage; }
    public function getNbPersonnes(): int { return $this->nbPersonnes; }
    public function getPrixUnitaire(): float { return $this->prixUnitaire; }
    public function getReductionPct(): int { return $this->reductionPct; }
    public function getMontant(): float { return $this->montant; }
    public function getStatut(): string { return $this->statut; }
    public function getOtpHash(): ?string { return $this->otpHash; }
    public function getOtpExpire(): ?string { return $this->otpExpire; }
    public function getOtpEssais(): int { return $this->otpEssais; }
    public function getOtpEnvoyeAt(): ?string { return $this->otpEnvoyeAt; }
    public function getPaiementMode(): ?string { return $this->paiementMode; }
    public function getPaiementRef(): ?string { return $this->paiementRef; }
    public function getPayeAt(): ?string { return $this->payeAt; }
    public function getUtiliseAt(): ?string { return $this->utiliseAt; }
    public function getValidePar(): ?int { return $this->validePar; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getTrajetCode(): ?string { return $this->trajetCode; }
    public function getTrajetNom(): ?string { return $this->trajetNom; }
    public function getPointDepart(): ?string { return $this->pointDepart; }
    public function getPointArrivee(): ?string { return $this->pointArrivee; }
    public function getHeureDepart(): ?string { return $this->heureDepart; }
    public function getHeureArrivee(): ?string { return $this->heureArrivee; }
    public function getStationNom(): ?string { return $this->stationNom; }
    public function getHeurePassage(): ?string { return $this->heurePassage; }
    public function getVoyageurNom(): ?string { return $this->voyageurNom; }
    public function getVoyageurPrenom(): ?string { return $this->voyageurPrenom; }
    public function getVoyageurEmail(): ?string { return $this->voyageurEmail; }
    public function getBusMatricule(): ?string { return $this->busMatricule; }
    public function getValidateurNom(): ?string { return $this->validateurNom; }

    public function setId(?int $v): void { $this->id = $v; }
    public function setReference(string $v): void { $this->reference = $v; }
    public function setCodeControle(string $v): void { $this->codeControle = $v; }
    public function setUserId(int $v): void { $this->userId = $v; }
    public function setTrajetId(int $v): void { $this->trajetId = $v; }
    public function setDemandeId(?int $v): void { $this->demandeId = $v; }
    public function setStationId(?int $v): void { $this->stationId = $v; }
    public function setDateVoyage(string $v): void { $this->dateVoyage = $v; }
    public function setNbPersonnes(int $v): void { $this->nbPersonnes = $v; }
    public function setPrixUnitaire(float $v): void { $this->prixUnitaire = $v; }
    public function setReductionPct(int $v): void { $this->reductionPct = $v; }
    public function setMontant(float $v): void { $this->montant = $v; }
    public function setStatut(string $v): void { $this->statut = $v; }
    public function setOtpHash(?string $v): void { $this->otpHash = $v; }
    public function setOtpExpire(?string $v): void { $this->otpExpire = $v; }
    public function setOtpEssais(int $v): void { $this->otpEssais = $v; }
    public function setOtpEnvoyeAt(?string $v): void { $this->otpEnvoyeAt = $v; }
    public function setPaiementMode(?string $v): void { $this->paiementMode = $v; }
    public function setPaiementRef(?string $v): void { $this->paiementRef = $v; }
    public function setPayeAt(?string $v): void { $this->payeAt = $v; }
    public function setUtiliseAt(?string $v): void { $this->utiliseAt = $v; }
    public function setValidePar(?int $v): void { $this->validePar = $v; }
    public function setCreatedAt(?string $v): void { $this->createdAt = $v; }
    public function setTrajetCode(?string $v): void { $this->trajetCode = $v; }
    public function setTrajetNom(?string $v): void { $this->trajetNom = $v; }
    public function setPointDepart(?string $v): void { $this->pointDepart = $v; }
    public function setPointArrivee(?string $v): void { $this->pointArrivee = $v; }
    public function setHeureDepart(?string $v): void { $this->heureDepart = $v; }
    public function setHeureArrivee(?string $v): void { $this->heureArrivee = $v; }
    public function setStationNom(?string $v): void { $this->stationNom = $v; }
    public function setHeurePassage(?string $v): void { $this->heurePassage = $v; }
    public function setVoyageurNom(?string $v): void { $this->voyageurNom = $v; }
    public function setVoyageurPrenom(?string $v): void { $this->voyageurPrenom = $v; }
    public function setVoyageurEmail(?string $v): void { $this->voyageurEmail = $v; }
    public function setBusMatricule(?string $v): void { $this->busMatricule = $v; }
    public function setValidateurNom(?string $v): void { $this->validateurNom = $v; }
}
