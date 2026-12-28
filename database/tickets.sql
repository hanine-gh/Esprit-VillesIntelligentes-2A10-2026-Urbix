-- =====================================================================
-- Gestion Bus : tickets achetés en ligne (paiement + QR code)
-- À importer UNE FOIS dans phpMyAdmin > base urbix_db > onglet Import.
-- Parcours d'un ticket :
--   en_attente_email  -> le voyageur a reçu un code par e-mail
--   en_attente_paiement -> code vérifié, il peut payer
--   payee             -> payé : le ticket (QR code) est disponible
--   utilisee          -> scanné et validé par le chauffeur ou l'admin à l'embarquement
--   annulee           -> abandonné par le voyageur avant paiement
-- =====================================================================
USE urbix_db;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS tickets (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    reference       VARCHAR(20)   NOT NULL UNIQUE,       -- ex : TK-7F3A9C21 (affichée sur le ticket)
    code_controle   CHAR(32)      NOT NULL UNIQUE,       -- secret aléatoire contenu dans le QR code
    user_id         INT           NOT NULL,              -- le voyageur
    trajet_id       INT           NOT NULL,
    demande_id      INT           NULL UNIQUE,           -- ticket lié à une demande de STOP (1 ticket max par demande)
    station_id      INT           NULL,                  -- station de montée (facultative)
    date_voyage     DATE          NOT NULL,
    nb_personnes    TINYINT       NOT NULL,
    prix_unitaire   DECIMAL(8,3)  NOT NULL,
    reduction_pct   TINYINT       NOT NULL DEFAULT 0,    -- réduction fidélité appliquée (0, 10, 20 ou 30 %)
    montant         DECIMAL(8,3)  NOT NULL,              -- montant payé, réduction comprise
    statut          ENUM('en_attente_email', 'en_attente_paiement', 'payee', 'utilisee', 'annulee')
                    NOT NULL DEFAULT 'en_attente_email',
    otp_hash        VARCHAR(255)  NULL,                  -- code e-mail, haché comme un mot de passe
    otp_expire      DATETIME      NULL,
    otp_essais      TINYINT       NOT NULL DEFAULT 0,
    otp_envoye_at   DATETIME      NULL,
    paiement_mode   VARCHAR(20)   NULL,                  -- simulation | stripe
    paiement_ref    VARCHAR(120)  NULL,                  -- référence de la transaction
    paye_at         DATETIME      NULL,
    utilise_at      DATETIME      NULL,
    valide_par      INT           NULL,                  -- chauffeur ou admin qui a validé l'embarquement
    created_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tickets_user    FOREIGN KEY (user_id)    REFERENCES users(id)         ON DELETE CASCADE,
    CONSTRAINT fk_tickets_trajet  FOREIGN KEY (trajet_id)  REFERENCES trajets(id)       ON DELETE CASCADE,
    CONSTRAINT fk_tickets_demande FOREIGN KEY (demande_id) REFERENCES demandes_stop(id) ON DELETE SET NULL,
    CONSTRAINT fk_tickets_station FOREIGN KEY (station_id) REFERENCES stations(id)      ON DELETE SET NULL,
    CONSTRAINT fk_tickets_valide  FOREIGN KEY (valide_par) REFERENCES users(id)         ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
