<?php
namespace App\Models;

class Horaire extends Model {

    // Colonnes communes (trajet + véhicule + places déjà réservées)
    private const SELECT = "
        SELECT h.id AS horaire_id,
               r.id AS route_id,
               r.prix,
               d.ville AS depart,
               d.nom   AS depart_station,
               d.adresse AS depart_adresse,
               a.ville AS arrivee,
               a.nom   AS arrivee_station,
               h.depart_at,
               h.arrivee_at,
               v.modele AS vehicule,
               v.immatriculation,
               v.capacite,
               c.nom AS chauffeur,
               c.telephone AS chauffeur_telephone,
               COALESCE(res.occupees, 0) AS places_occupees
        FROM louage_horaires h
        JOIN louage_routes    r ON r.id = h.route_id
        JOIN louage_stations  d ON d.id = r.station_depart_id
        JOIN louage_stations  a ON a.id = r.station_arrivee_id
        LEFT JOIN louage_vehicules  v ON v.id = h.vehicule_id
        LEFT JOIN louage_chauffeurs c ON c.id = v.chauffeur_id
        LEFT JOIN (
            SELECT horaire_id, SUM(places) AS occupees
            FROM louage_reservations
            WHERE statut <> 'Cancelled'
            GROUP BY horaire_id
        ) res ON res.horaire_id = h.id
    ";

    // Départs réels entre deux villes à une date donnée
    public static function search(string $depart, string $arrivee, string $date): array {
        $sql = self::SELECT . "
            WHERE d.ville = :depart
              AND a.ville = :arrivee
              AND DATE(h.depart_at) = :date
            ORDER BY h.depart_at
        ";
        $stmt = self::db()->prepare($sql);
        $stmt->execute(['depart' => $depart, 'arrivee' => $arrivee, 'date' => $date]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    // Départs planifiés d'un trajet (suivi GPS)
    public static function forRoute(int $routeId): array {
        $sql  = self::SELECT . ' WHERE r.id = :route ORDER BY h.depart_at';
        $stmt = self::db()->prepare($sql);
        $stmt->execute(['route' => $routeId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    // Départs planifiés d'un véhicule précis (suivi par numéro de série)
    public static function forVehicule(int $vehiculeId): array {
        $sql  = self::SELECT . ' WHERE h.vehicule_id = :v ORDER BY h.depart_at';
        $stmt = self::db()->prepare($sql);
        $stmt->execute(['v' => $vehiculeId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    // Retrouve un louage par son numéro de série (immatriculation)
    public static function vehiculeBySerie(string $immatriculation): ?array {
        $sql  = 'SELECT id, immatriculation, modele, capacite FROM louage_vehicules WHERE immatriculation LIKE :i ORDER BY immatriculation LIMIT 1';
        $stmt = self::db()->prepare($sql);
        $stmt->execute(['i' => '%' . $immatriculation . '%']);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    // Un départ précis (page détails)
    public static function find(int $id): ?array {
        $sql  = self::SELECT . ' WHERE h.id = :id LIMIT 1';
        $stmt = self::db()->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    // Places encore disponibles pour un départ (null si la capacité est inconnue)
    public static function placesDisponibles(array $row): ?int {
        if ($row['capacite'] === null) {
            return null;
        }
        return max(0, (int) $row['capacite'] - (int) $row['places_occupees']);
    }
}
