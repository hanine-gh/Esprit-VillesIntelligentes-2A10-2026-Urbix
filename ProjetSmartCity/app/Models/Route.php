<?php
namespace App\Models;

class Route extends Model {

    // List every route with its departure/arrival city and ticket price (filtres optionnels)
    public static function all(string $depart = '', string $arrivee = ''): array {
        $where  = [];
        $params = [];
        if ($depart !== '') {
            $where[]  = 'd.ville = ?';
            $params[] = $depart;
        }
        if ($arrivee !== '') {
            $where[]  = 'a.ville = ?';
            $params[] = $arrivee;
        }
        $sql = "
            SELECT r.id, r.prix,
                   d.ville AS depart, a.ville AS arrivee
            FROM louage_routes   r
            JOIN louage_stations d ON d.id = r.station_depart_id
            JOIN louage_stations a ON a.id = r.station_arrivee_id
        "
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY d.ville, a.ville';

        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}
