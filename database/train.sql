-- =====================================================
-- Module Train : lignes, trains, horaires, alertes
-- Base : smartcity (même base que le module Location, pour la fusion plus tard)
-- À exécuter dans phpMyAdmin > onglet SQL. Aucune table existante n'est supprimée.
-- =====================================================

CREATE DATABASE IF NOT EXISTS smartcity CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smartcity;
SET NAMES utf8mb4;

-- Lignes ferroviaires
CREATE TABLE IF NOT EXISTS train_lignes (
    id                      INT AUTO_INCREMENT PRIMARY KEY,
    nom                     VARCHAR(50)  NOT NULL UNIQUE,
    station_depart          VARCHAR(60)  NOT NULL,
    station_arrivee         VARCHAR(60)  NOT NULL,
    stations_intermediaires VARCHAR(255) NOT NULL DEFAULT '',   -- séparées par des virgules
    distance                DECIMAL(6,1) NULL,
    etat                    ENUM('Operational', 'Disrupted', 'Suspended') NOT NULL DEFAULT 'Operational'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Trains (chaque train appartient à une ligne)
CREATE TABLE IF NOT EXISTS train_trains (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    numero        VARCHAR(10) NOT NULL UNIQUE,
    station_debut VARCHAR(60) NOT NULL,
    capacite      INT         NOT NULL,
    ligne_id      INT         NOT NULL,
    etat          ENUM('In service', 'Under maintenance', 'Unavailable') NOT NULL DEFAULT 'In service',
    CONSTRAINT fk_train_ligne FOREIGN KEY (ligne_id) REFERENCES train_lignes(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Horaires des trajets
CREATE TABLE IF NOT EXISTS train_horaires (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    train_id        INT          NOT NULL,
    ligne_id        INT          NOT NULL,
    station_depart  VARCHAR(60)  NOT NULL,
    heure_depart    TIME         NOT NULL,
    station_arrivee VARCHAR(60)  NOT NULL,
    heure_arrivee   TIME         NOT NULL,
    date_trajet     DATE         NOT NULL,
    etat            ENUM('On time', 'Delayed', 'Cancelled') NOT NULL DEFAULT 'On time',
    prix            DECIMAL(7,3) NULL,
    CONSTRAINT fk_horaire_train FOREIGN KEY (train_id) REFERENCES train_trains(id) ON DELETE CASCADE,
    CONSTRAINT fk_horaire_ligne FOREIGN KEY (ligne_id) REFERENCES train_lignes(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Alerts and disruptions
CREATE TABLE IF NOT EXISTS train_alertes (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    type         ENUM('Delay', 'Cancellation', 'Suspension', 'Route change') NOT NULL,
    train_id     INT          NULL,
    ligne_id     INT          NOT NULL,
    station      VARCHAR(60)  NULL,
    duree_retard INT          NULL,
    date_alerte  DATE         NOT NULL,
    heure_alerte TIME         NULL,
    description  VARCHAR(500) NOT NULL DEFAULT '',
    etat         ENUM('Active', 'Resolved') NOT NULL DEFAULT 'Active',
    CONSTRAINT fk_alerte_train FOREIGN KEY (train_id) REFERENCES train_trains(id) ON DELETE SET NULL,
    CONSTRAINT fk_alerte_ligne FOREIGN KEY (ligne_id) REFERENCES train_lignes(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Données de départ (les mêmes que celles affichées dans les maquettes) ----------
INSERT INTO train_lignes (nom, station_depart, station_arrivee, stations_intermediaires, distance, etat)
SELECT * FROM (
    SELECT 'A' AS nom, 'Ariana' AS d, 'Centre Ville' AS a, 'Cité El Khadra' AS s, 9.5 AS km, 'Operational' AS e
    UNION ALL SELECT 'B', 'Centre Ville', 'Le Bardo', 'Bab Saadoun', 7.0, 'Operational'
    UNION ALL SELECT 'C', 'Bab Saadoun', 'Cité El Khadra', '', 5.5, 'Operational'
) AS depart
WHERE NOT EXISTS (SELECT 1 FROM train_lignes);

INSERT INTO train_trains (numero, station_debut, capacite, ligne_id, etat)
SELECT t.numero, t.station, t.capacite, l.id, t.etat
FROM (
    SELECT '102' AS numero, 'Ariana' AS station, 300 AS capacite, 'A' AS ligne, 'In service' AS etat
    UNION ALL SELECT '105', 'Centre Ville', 250, 'B', 'In service'
    UNION ALL SELECT '110', 'Bab Saadoun', 300, 'C', 'In service'
    UNION ALL SELECT '115', 'Ariana', 200, 'A', 'Unavailable'
) AS t
JOIN train_lignes l ON l.nom = t.ligne
WHERE NOT EXISTS (SELECT 1 FROM train_trains)
ORDER BY t.numero;

INSERT INTO train_horaires (train_id, ligne_id, station_depart, heure_depart, station_arrivee, heure_arrivee, date_trajet, etat, prix)
SELECT tr.id, tr.ligne_id, h.dep, h.hd, h.arr, h.ha, CURDATE(), h.etat, h.prix
FROM (
    SELECT '102' AS numero, 'Ariana' AS dep, '08:00:00' AS hd, 'Centre Ville' AS arr, '08:25:00' AS ha, 'On time' AS etat, 1.200 AS prix
    UNION ALL SELECT '102', 'Centre Ville', '17:30:00', 'Ariana', '17:55:00', 'On time', 1.200
    UNION ALL SELECT '105', 'Centre Ville', '09:10:00', 'Le Bardo', '09:30:00', 'Delayed', 0.900
    UNION ALL SELECT '110', 'Bab Saadoun', '10:00:00', 'Cité El Khadra', '10:15:00', 'On time', 0.700
) AS h
JOIN train_trains tr ON tr.numero = h.numero
WHERE NOT EXISTS (SELECT 1 FROM train_horaires);

INSERT INTO train_alertes (type, train_id, ligne_id, station, duree_retard, date_alerte, heure_alerte, description, etat)
SELECT 'Delay', tr.id, tr.ligne_id, 'Centre Ville', 10, CURDATE(), '09:05:00', 'Delay due to a technical incident.', 'Active'
FROM train_trains tr
WHERE tr.numero = '105' AND NOT EXISTS (SELECT 1 FROM train_alertes);
