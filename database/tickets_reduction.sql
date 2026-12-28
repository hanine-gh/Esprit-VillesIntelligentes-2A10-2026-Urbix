-- =====================================================================
-- Gestion Bus : réduction fidélité sur les tickets
-- À importer UNE FOIS dans phpMyAdmin > base urbix_db > onglet Import
-- (seulement si la table tickets existe déjà ; une installation neuve l'a déjà).
-- =====================================================================
USE urbix_db;
SET NAMES utf8mb4;

ALTER TABLE tickets
    ADD COLUMN IF NOT EXISTS reduction_pct TINYINT NOT NULL DEFAULT 0 AFTER prix_unitaire;
