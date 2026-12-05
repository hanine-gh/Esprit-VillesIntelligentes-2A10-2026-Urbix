<?php
namespace App\Models;

class Reclamation extends Model {

    // Enregistre une nouvelle réclamation déposée par un passager (côté client)
    public static function create(string $passager, string $telephone, string $sujet, string $message): bool {
        $stmt = self::db()->prepare(
            'INSERT INTO louage_reclamations (passager, telephone, sujet, message, statut) VALUES (?, ?, ?, ?, ?)'
        );
        return $stmt->execute([$passager, $telephone, $sujet, $message, 'Open']);
    }

    // Met à jour le statut d'une réclamation (admin) : 'Open' ou 'Resolved'
    public static function setStatus(int $id, string $statut): bool {
        if (!in_array($statut, ['Open', 'Resolved'], true)) {
            return false;
        }
        $stmt = self::db()->prepare('UPDATE louage_reclamations SET statut = ? WHERE id = ?');
        $stmt->execute([$statut, $id]);
        return $stmt->rowCount() > 0;
    }
}
