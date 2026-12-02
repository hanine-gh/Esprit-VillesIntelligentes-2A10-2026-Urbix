-- =====================================================================
-- Gestion Bus : demande de STOP sur un trajet SANS station
-- À importer UNE SEULE FOIS dans phpMyAdmin > base urbix_db > onglet Import
-- (uniquement si ta base existe déjà ; une installation neuve avec bus.sql l'a déjà).
-- - station_id devient facultatif (NULL quand le trajet n'a pas de station)
-- - nouvelle colonne lieu : où le voyageur attend le bus
-- =====================================================================
USE urbix_db;
SET NAMES utf8mb4;

ALTER TABLE demandes_stop
    MODIFY station_id INT NULL,
    ADD COLUMN IF NOT EXISTS lieu VARCHAR(150) NULL AFTER station_id;
