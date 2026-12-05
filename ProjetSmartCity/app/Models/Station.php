<?php
namespace App\Models;

class Station extends Model {

    // Coordonnées GPS approximatives des villes desservies (latitude, longitude)
    private const COORDONNEES = [
        'Tunis'        => [36.8065, 10.1815],
        'La Marsa'     => [36.8782, 10.3247],
        'Ariana'       => [36.8625, 10.1956],
        'Ben Arous'    => [36.7533, 10.2189],
        'Manouba'      => [36.8093, 10.0863],
        'Bizerte'      => [37.2744,  9.8739],
        'Mateur'       => [37.0400,  9.6667],
        'Nabeul'       => [36.4513, 10.7357],
        'Hammamet'     => [36.4000, 10.6167],
        'Korba'        => [36.5667, 10.8667],
        'Kelibia'      => [36.8478, 11.0939],
        'Zaghouan'     => [36.4020, 10.1429],
        'Beja'         => [36.7256,  9.1817],
        'Jendouba'     => [36.5011,  8.7803],
        'Kef'          => [36.1740,  8.7049],
        'Siliana'      => [36.0849,  9.3747],
        'Sousse'       => [35.8256, 10.6084],
        'Monastir'     => [35.7770, 10.8262],
        'Mahdia'       => [35.5047, 11.0622],
        'Kairouan'     => [35.6781, 10.0963],
        'Kasserine'    => [35.1676,  8.8365],
        'Sidi Bouzid'  => [35.0382,  9.4849],
        'Sfax'         => [34.7406, 10.7603],
        'Gafsa'        => [34.4250,  8.7842],
        'Tozeur'       => [33.9197,  8.1335],
        'Kebili'       => [33.7048,  8.9690],
        'Gabes'        => [33.8815, 10.0982],
        'Medenine'     => [33.3549, 10.5053],
        'Djerba'       => [33.8076, 10.8451],
        'Zarzis'       => [33.5039, 11.1122],
        'Tataouine'    => [32.9211, 10.4509],
    ];

    // Liste des villes desservies (pour les listes déroulantes de recherche)
    public static function cities(): array {
        $sql = 'SELECT DISTINCT ville FROM louage_stations ORDER BY ville';
        return self::db()->query($sql)->fetchAll(\PDO::FETCH_COLUMN);
    }

    // Coordonnées GPS d'une ville, ou null si inconnue (suivi de véhicule)
    public static function coordinates(string $ville): ?array {
        return self::COORDONNEES[$ville] ?? null;
    }
}
