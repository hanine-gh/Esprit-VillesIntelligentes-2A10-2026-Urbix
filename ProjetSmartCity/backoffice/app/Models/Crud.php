<?php
namespace App\Models;

// Generic data-access helper used by the back-office management pages
class Crud extends Model {

    // Run a SELECT and return all rows
    public static function query(string $sql, array $params = []): array {
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    // Find a single row by primary key
    public static function find(string $table, int $id): ?array {
        $stmt = self::db()->prepare('SELECT * FROM ' . self::ident($table) . ' WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row !== false ? $row : null;
    }

    // Insert a row from an associative array (column => value)
    public static function insert(string $table, array $data): void {
        if (!$data) {
            return;
        }
        $cols = array_keys($data);
        $sql  = 'INSERT INTO ' . self::ident($table)
              . ' (`' . implode('`, `', $cols) . '`) VALUES ('
              . implode(', ', array_fill(0, count($cols), '?')) . ')';
        self::db()->prepare($sql)->execute(array_values($data));
    }

    // Update a row by primary key
    public static function update(string $table, int $id, array $data): void {
        if (!$data) {
            return;
        }
        $set = implode(', ', array_map(fn ($c) => '`' . $c . '` = ?', array_keys($data)));
        $sql = 'UPDATE ' . self::ident($table) . ' SET ' . $set . ' WHERE id = ?';
        self::db()->prepare($sql)->execute([...array_values($data), $id]);
    }

    // Delete a row by primary key
    public static function delete(string $table, int $id): void {
        self::db()->prepare('DELETE FROM ' . self::ident($table) . ' WHERE id = ?')->execute([$id]);
    }

    // Only allow safe table/identifier names
    private static function ident(string $name): string {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
            throw new \InvalidArgumentException('Invalid identifier: ' . $name);
        }
        return '`' . $name . '`';
    }
}
