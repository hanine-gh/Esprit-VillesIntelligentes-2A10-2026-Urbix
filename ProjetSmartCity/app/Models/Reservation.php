<?php
namespace App\Models;

class Reservation extends Model {

    // Status values allowed by the louage_reservations.statut ENUM
    private const STATUSES = ['Pending', 'Confirmed', 'Cancellation requested', 'Cancelled'];

    // List reservations together with their trip and schedule.
    // $limit optional : limite le nombre de lignes (côté client), null = tout (côté admin).
    public static function all(?int $limit = null): array {
        $sql = "
            SELECT res.id, res.passager, res.telephone, res.places, res.statut, res.created_at,
                   h.depart_at,
                   d.ville AS depart, a.ville AS arrivee
            FROM louage_reservations res
            JOIN louage_horaires  h ON h.id = res.horaire_id
            JOIN louage_routes    r ON r.id = h.route_id
            JOIN louage_stations  d ON d.id = r.station_depart_id
            JOIN louage_stations  a ON a.id = r.station_arrivee_id
            ORDER BY res.id DESC
        ";
        if ($limit !== null && $limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }
        return self::db()->query($sql)->fetchAll(\PDO::FETCH_ASSOC);
    }

    // Update the status of a reservation (only known statuses are accepted)
    public static function setStatus(int $id, string $statut): bool {
        if (!in_array($statut, self::STATUSES, true)) {
            return false;
        }
        $stmt = self::db()->prepare('UPDATE louage_reservations SET statut = ? WHERE id = ?');
        $stmt->execute([$statut, $id]);
        return $stmt->rowCount() > 0;
    }

    // Delete a reservation
    public static function delete(int $id): bool {
        $stmt = self::db()->prepare('DELETE FROM louage_reservations WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }
}
