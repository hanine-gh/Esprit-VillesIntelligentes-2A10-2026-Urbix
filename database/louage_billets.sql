-- =====================================================================
-- Module Louage : billets électroniques (PDF + QR code) et réclamations des clients
-- À importer dans phpMyAdmin (onglet Importer) après louage.sql.
-- Ne supprime aucune donnée ; peut être importé plusieurs fois.
-- =====================================================================
USE urbix_db;

-- Un billet par réservation confirmée (code unique écrit sous le QR code)
CREATE TABLE IF NOT EXISTS louage_billets (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT         NOT NULL UNIQUE,
    code           VARCHAR(20) NOT NULL UNIQUE,
    created_at     TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    envoye_at      DATETIME    NULL,     -- dernier envoi par e-mail
    utilise_at     DATETIME    NULL,     -- contrôle : un billet ne sert qu'une fois
    CONSTRAINT fk_louage_billet_resa FOREIGN KEY (reservation_id) REFERENCES louage_reservations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Réclamations déposées par un client connecté : son compte et son téléphone
ALTER TABLE louage_reclamations ADD COLUMN IF NOT EXISTS telephone VARCHAR(30) NOT NULL DEFAULT '' AFTER passager;
ALTER TABLE louage_reclamations ADD COLUMN IF NOT EXISTS user_id INT NULL AFTER id;
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = 'urbix_db' AND TABLE_NAME = 'louage_reclamations' AND CONSTRAINT_NAME = 'fk_louage_reclamation_user');
SET @sql := IF(@fk = 0,
    'ALTER TABLE louage_reclamations ADD CONSTRAINT fk_louage_reclamation_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
