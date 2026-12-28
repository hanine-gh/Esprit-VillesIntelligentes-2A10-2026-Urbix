-- =====================================================================
-- Gestion Bus : déclarations d'accident (avec constat PDF)
-- À importer UNE FOIS dans phpMyAdmin > base urbix_db > onglet Import
-- (une installation neuve avec bus.sql l'a déjà).
-- =====================================================================
USE urbix_db;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS bus_accidents (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    bus_id          INT          NOT NULL,                -- le bus accidenté (bus attitré du chauffeur)
    chauffeur_id    INT          NULL,                    -- le chauffeur qui déclare
    date_accident   DATETIME     NOT NULL,
    lieu            VARCHAR(150) NOT NULL,
    gravite         ENUM('leger', 'moyen', 'grave') NOT NULL,
    description     TEXT         NOT NULL,                -- la réclamation du chauffeur
    constat_fichier VARCHAR(64)  NOT NULL,                -- nom aléatoire du PDF dans uploads/constats/
    constat_nom     VARCHAR(255) NOT NULL,                -- nom d'origine du fichier (affichage)
    statut          ENUM('nouvelle', 'en_cours', 'cloturee') NOT NULL DEFAULT 'nouvelle',
    created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_accidents_bus
        FOREIGN KEY (bus_id) REFERENCES buses(id)
        ON DELETE CASCADE,                                -- bus supprimé => ses déclarations aussi
    CONSTRAINT fk_accidents_chauffeur
        FOREIGN KEY (chauffeur_id) REFERENCES users(id)
        ON DELETE SET NULL                                -- chauffeur supprimé => la déclaration reste
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
