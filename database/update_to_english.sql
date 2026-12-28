-- Run ONCE on an old database (French values). Your data is kept.
USE smartcity;
SET NAMES utf8mb4;

ALTER TABLE train_lignes   MODIFY etat VARCHAR(30) NOT NULL;
ALTER TABLE train_trains   MODIFY etat VARCHAR(30) NOT NULL;
ALTER TABLE train_horaires MODIFY etat VARCHAR(30) NOT NULL;
ALTER TABLE train_alertes  MODIFY etat VARCHAR(30) NOT NULL, MODIFY type VARCHAR(30) NOT NULL;

UPDATE train_lignes SET etat = CASE etat WHEN 'En service' THEN 'Operational' WHEN 'Perturbée' THEN 'Disrupted' WHEN 'Interrompue' THEN 'Suspended' ELSE etat END;
UPDATE train_trains SET etat = CASE etat WHEN 'En circulation' THEN 'In service' WHEN 'En maintenance' THEN 'Under maintenance' WHEN 'Indisponible' THEN 'Unavailable' ELSE etat END;
UPDATE train_horaires SET etat = CASE etat WHEN 'A l''heure' THEN 'On time' WHEN 'En retard' THEN 'Delayed' WHEN 'Annulé' THEN 'Cancelled' ELSE etat END;
UPDATE train_alertes SET etat = CASE etat WHEN 'Résolue' THEN 'Resolved' ELSE etat END,
    type = CASE type WHEN 'Retard' THEN 'Delay' WHEN 'Annulation' THEN 'Cancellation' WHEN 'Interruption' THEN 'Suspension' WHEN 'Changement' THEN 'Route change' ELSE type END;

-- Empty values (saved by the new code on the old database)
UPDATE train_lignes   SET etat = 'Operational' WHERE etat = '';
UPDATE train_trains   SET etat = 'In service'  WHERE etat = '';
UPDATE train_horaires SET etat = 'On time'     WHERE etat = '';
UPDATE train_alertes  SET etat = 'Active'      WHERE etat = '';
UPDATE train_alertes  SET type = 'Delay'       WHERE type = '';
-- "Ligne A" becomes "A" (the page already writes "Line")
UPDATE train_lignes SET nom = RIGHT(nom, 1) WHERE nom LIKE 'Ligne _';
UPDATE train_lignes SET stations_intermediaires = REPLACE(stations_intermediaires, 'centre ville', 'Centre Ville');

ALTER TABLE train_lignes   MODIFY etat ENUM('Operational','Disrupted','Suspended') NOT NULL DEFAULT 'Operational';
ALTER TABLE train_trains   MODIFY etat ENUM('In service','Under maintenance','Unavailable') NOT NULL DEFAULT 'In service';
ALTER TABLE train_horaires MODIFY etat ENUM('On time','Delayed','Cancelled') NOT NULL DEFAULT 'On time';
ALTER TABLE train_alertes  MODIFY etat ENUM('Active','Resolved') NOT NULL DEFAULT 'Active',
                           MODIFY type ENUM('Delay','Cancellation','Suspension','Route change') NOT NULL;
