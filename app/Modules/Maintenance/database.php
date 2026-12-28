<?php
/**
 * Connexion du module Maintenance : même base que le reste du projet (urbix_db).
 * Les modèles d'origine du module font "new Database()" puis "getConnection()" :
 * cette classe renvoie simplement la connexion PDO unique du projet (Singleton).
 */
if (!class_exists('Database', false)) {
    class Database
    {
        public function getConnection(): PDO
        {
            return \App\Config\Database::getConnection();
        }
    }
}
