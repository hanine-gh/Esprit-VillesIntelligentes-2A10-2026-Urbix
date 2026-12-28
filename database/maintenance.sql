-- =====================================================================
-- Module Maintenance (réparations) : tables dans la base commune urbix_db
-- À importer dans phpMyAdmin après users.sql (onglet Importer).
-- Tables d'origine du module : signalements de pannes, interventions, ordres
-- de réparation, techniciens, spécialités, affectations et historiques.
-- =====================================================================
CREATE DATABASE IF NOT EXISTS urbix_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE urbix_db;

-- Réimportable : on repart des tables du module (les autres modules ne sont pas touchés)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `historique_affectation`;
DROP TABLE IF EXISTS `affectation_technicien`;
DROP TABLE IF EXISTS `historique_ordre_reparation`;
DROP TABLE IF EXISTS `intervention_reparation`;
DROP TABLE IF EXISTS `ordre_reparation`;
DROP TABLE IF EXISTS `technicien_specialite`;
DROP TABLE IF EXISTS `technicien`;
DROP TABLE IF EXISTS `specialite`;
DROP TABLE IF EXISTS `signalement_panne`;
SET FOREIGN_KEY_CHECKS = 1;

-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : dim. 27 déc. 2026 à 13:05
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `urbix`
--

-- --------------------------------------------------------

--
-- Structure de la table `affectation_technicien`
--

CREATE TABLE `affectation_technicien` (
  `id` int(11) NOT NULL,
  `technicien_id` int(11) NOT NULL,
  `intervention_id` int(11) NOT NULL,
  `date_affectation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_fin` datetime DEFAULT NULL,
  `statut` enum('En cours','Terminée','Annulée') NOT NULL DEFAULT 'En cours',
  `motif` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `affectation_technicien`
--

INSERT INTO `affectation_technicien` (`id`, `technicien_id`, `intervention_id`, `date_affectation`, `date_fin`, `statut`, `motif`) VALUES
(1, 2, 6, '2026-12-26 18:46:11', NULL, 'En cours', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `historique_affectation`
--

CREATE TABLE `historique_affectation` (
  `id` int(11) NOT NULL,
  `technicien_id` int(11) NOT NULL,
  `intervention_id` int(11) NOT NULL,
  `affectation_id` int(11) DEFAULT NULL,
  `operation` enum('Affectation','Modification','Fin affectation','Annulation') NOT NULL,
  `details` text DEFAULT NULL,
  `date_operation` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `historique_affectation`
--

INSERT INTO `historique_affectation` (`id`, `technicien_id`, `intervention_id`, `affectation_id`, `operation`, `details`, `date_operation`) VALUES
(1, 2, 6, 1, 'Affectation', 'Affectation du technicien à l’intervention.', '2026-12-26 18:46:11');

-- --------------------------------------------------------

--
-- Structure de la table `historique_ordre_reparation`
--

CREATE TABLE `historique_ordre_reparation` (
  `id` int(11) NOT NULL,
  `ordre_reparation_id` int(11) NOT NULL,
  `ancien_statut` varchar(30) DEFAULT NULL,
  `nouveau_statut` varchar(30) NOT NULL,
  `date_modification` datetime NOT NULL DEFAULT current_timestamp(),
  `administrateur_id` int(11) DEFAULT NULL,
  `commentaire` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `historique_ordre_reparation`
--

INSERT INTO `historique_ordre_reparation` (`id`, `ordre_reparation_id`, `ancien_statut`, `nouveau_statut`, `date_modification`, `administrateur_id`, `commentaire`) VALUES
(1, 1, NULL, 'Créé', '2026-12-10 04:21:17', NULL, 'Création de l’ordre de réparation.'),
(2, 1, 'Créé', 'Créé', '2026-12-10 05:32:55', NULL, 'Modification des informations de l’ordre.');

-- --------------------------------------------------------

--
-- Structure de la table `intervention_reparation`
--

CREATE TABLE `intervention_reparation` (
  `id` int(11) NOT NULL,
  `signalement_id` int(11) NOT NULL,
  `ordre_reparation_id` int(11) DEFAULT NULL,
  `date_intervention` datetime NOT NULL,
  `diagnostic` text NOT NULL,
  `actions_reparation` text NOT NULL,
  `etat_intervention` enum('Réparée','Non réparée','En attente') NOT NULL DEFAULT 'En attente',
  `resultat_intervention` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `intervention_reparation`
--

INSERT INTO `intervention_reparation` (`id`, `signalement_id`, `ordre_reparation_id`, `date_intervention`, `diagnostic`, `actions_reparation`, `etat_intervention`, `resultat_intervention`) VALUES
(6, 22, 1, '2026-12-10 07:28:00', 'Batterie endommagée confirmée après vérification.', 'Contrôle des connexions électriques et vérification de la batterie.', 'En attente', 'Remplacement de la batterie à programmer.');

-- --------------------------------------------------------

--
-- Structure de la table `ordre_reparation`
--

CREATE TABLE `ordre_reparation` (
  `id` int(11) NOT NULL,
  `signalement_id` int(11) NOT NULL,
  `reference_ordre` varchar(30) NOT NULL,
  `priorite` enum('Faible','Normale','Haute','Urgente') NOT NULL DEFAULT 'Normale',
  `statut` enum('Créé','Planifié','En cours','Suspendu','Terminé','Annulé') NOT NULL DEFAULT 'Créé',
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_prevue` datetime DEFAULT NULL,
  `date_fin_reelle` datetime DEFAULT NULL,
  `motif_annulation` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `ordre_reparation`
--

INSERT INTO `ordre_reparation` (`id`, `signalement_id`, `reference_ordre`, `priorite`, `statut`, `date_creation`, `date_prevue`, `date_fin_reelle`, `motif_annulation`) VALUES
(1, 22, 'ORD-2026-000001', 'Urgente', 'Créé', '2026-12-10 04:21:17', '2026-12-15 10:00:00', NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `signalement_panne`
--

CREATE TABLE `signalement_panne` (
  `id` int(11) NOT NULL,
  `type_transport` varchar(50) NOT NULL,
  `reference_transport` varchar(100) NOT NULL,
  `type_panne` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `localisation` varchar(150) NOT NULL,
  `gravite` varchar(20) NOT NULL,
  `statut` varchar(30) NOT NULL DEFAULT 'En attente',
  `date_signalement` datetime DEFAULT current_timestamp(),
  `reference_signalement` varchar(20) NOT NULL,
  `diagnostic` text DEFAULT NULL,
  `actions_reparation` text DEFAULT NULL,
  `resultat_intervention` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `signalement_panne`
--

INSERT INTO `signalement_panne` (`id`, `type_transport`, `reference_transport`, `type_panne`, `description`, `localisation`, `gravite`, `statut`, `date_signalement`, `reference_signalement`, `diagnostic`, `actions_reparation`, `resultat_intervention`) VALUES
(19, 'Bus', 'BUS-002', 'Panne moteur', 'Moteur en0dommagé', 'Station centrale', 'Élevée', 'En attente', '2026-12-03 14:54:53', 'URB-2026-000019', NULL, NULL, NULL),
(20, 'Métro', 'Métro-001', 'Panne moteur', 'Moteur endommagé', 'Station centrale', 'Élevée', 'En attente', '2026-12-09 18:16:22', 'URB-2026-000020', NULL, NULL, NULL),
(21, 'Train', 'Train-001', 'panne de batterie', 'Batterie endommagée', 'ligne centre', 'Moyenne', 'En attente', '2026-12-09 18:21:47', 'URB-2026-000021', NULL, NULL, NULL),
(22, 'Métro', 'metro A12', 'Panne batterie', 'Batterie endomagée', 'Station métro', 'Moyenne', 'En cours', '2026-12-09 21:40:46', 'URB-2026-000022', NULL, NULL, NULL),
(23, 'Bus', 'BUS-001', 'Panne mécanique', 'Le moteur du bus fait un bruit anormal et le véhicule perd progressivement de la puissance.', 'Station centrale', 'Élevée', 'En attente', '2026-12-27 08:17:08', 'URB-2026-000023', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `specialite`
--

CREATE TABLE `specialite` (
  `id` int(11) NOT NULL,
  `libelle` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `specialite`
--

INSERT INTO `specialite` (`id`, `libelle`, `description`, `actif`) VALUES
(1, 'Mécanique générale', 'Maintenance et réparation des moteurs, transmissions et organes mécaniques des véhicules.', 1),
(2, 'Électricité et électronique', 'Diagnostic et réparation des circuits électriques, équipements électroniques et systèmes embarqués.', 1),
(3, 'Diagnostic et systèmes embarqués', 'Diagnostic des calculateurs, capteurs, systèmes de contrôle et équipements connectés des transports.', 1),
(4, 'Freinage et sécurité', 'Maintenance des systèmes de freinage et des dispositifs de sécurité des moyens de transport.', 1),
(5, 'Pneumatique et suspension', 'Maintenance des pneus, suspensions et systèmes pneumatiques.', 1),
(6, 'Hydraulique', 'Maintenance des circuits hydrauliques et équipements associés.', 1),
(7, 'Électromécanique', 'Maintenance des moteurs électriques, équipements électromécaniques et systèmes d’entraînement.', 1),
(8, 'Maintenance ferroviaire', 'Maintenance des équipements mécaniques, électriques et électromécaniques des trains et métros.', 1);

-- --------------------------------------------------------

--
-- Structure de la table `technicien`
--

CREATE TABLE `technicien` (
  `id` int(11) NOT NULL,
  `matricule` varchar(30) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `telephone` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `disponibilite` enum('Disponible','Indisponible') NOT NULL DEFAULT 'Disponible',
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `actif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `technicien`
--

INSERT INTO `technicien` (`id`, `matricule`, `nom`, `prenom`, `telephone`, `email`, `disponibilite`, `date_creation`, `actif`) VALUES
(1, 'TECH001', 'DUPONT', 'Jean', '55123456', 'jean.dupont@test.com', 'Disponible', '2026-12-10 09:38:23', 1),
(2, 'TECH002', 'SERE', 'Adriel', '50223726', 'obde.sere62@gmail.com', 'Indisponible', '2026-12-10 13:33:48', 1),
(3, 'huj', 'gyhy', 'ggy', '', NULL, 'Indisponible', '2026-12-10 13:43:48', 0);

-- --------------------------------------------------------

--
-- Structure de la table `technicien_specialite`
--

CREATE TABLE `technicien_specialite` (
  `id` int(11) NOT NULL,
  `technicien_id` int(11) NOT NULL,
  `specialite_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `technicien_specialite`
--

INSERT INTO `technicien_specialite` (`id`, `technicien_id`, `specialite_id`) VALUES
(5, 1, 3),
(6, 1, 7),
(11, 2, 3),
(12, 2, 4);

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `affectation_technicien`
--
ALTER TABLE `affectation_technicien`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_affectation_technicien` (`technicien_id`),
  ADD KEY `idx_affectation_statut` (`statut`),
  ADD KEY `idx_affectation_intervention` (`intervention_id`);

--
-- Index pour la table `historique_affectation`
--
ALTER TABLE `historique_affectation`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_hist_technicien` (`technicien_id`),
  ADD KEY `idx_hist_date` (`date_operation`),
  ADD KEY `fk_urbix_hist_aff` (`affectation_id`),
  ADD KEY `idx_hist_intervention` (`intervention_id`);

--
-- Index pour la table `historique_ordre_reparation`
--
ALTER TABLE `historique_ordre_reparation`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_historique_ordre` (`ordre_reparation_id`);

--
-- Index pour la table `intervention_reparation`
--
ALTER TABLE `intervention_reparation`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_intervention_signalement` (`signalement_id`),
  ADD KEY `idx_intervention_ordre` (`ordre_reparation_id`);

--
-- Index pour la table `ordre_reparation`
--
ALTER TABLE `ordre_reparation`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_ordre_signalement` (`signalement_id`),
  ADD UNIQUE KEY `uk_reference_ordre` (`reference_ordre`);

--
-- Index pour la table `signalement_panne`
--
ALTER TABLE `signalement_panne`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_reference_signalement` (`reference_signalement`);

--
-- Index pour la table `specialite`
--
ALTER TABLE `specialite`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `libelle` (`libelle`);

--
-- Index pour la table `technicien`
--
ALTER TABLE `technicien`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `matricule` (`matricule`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Index pour la table `technicien_specialite`
--
ALTER TABLE `technicien_specialite`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_technicien_specialite` (`technicien_id`,`specialite_id`),
  ADD KEY `fk_ts_specialite` (`specialite_id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `affectation_technicien`
--
ALTER TABLE `affectation_technicien`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `historique_affectation`
--
ALTER TABLE `historique_affectation`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `historique_ordre_reparation`
--
ALTER TABLE `historique_ordre_reparation`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `intervention_reparation`
--
ALTER TABLE `intervention_reparation`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `ordre_reparation`
--
ALTER TABLE `ordre_reparation`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `signalement_panne`
--
ALTER TABLE `signalement_panne`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT pour la table `specialite`
--
ALTER TABLE `specialite`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `technicien`
--
ALTER TABLE `technicien`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `technicien_specialite`
--
ALTER TABLE `technicien_specialite`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `affectation_technicien`
--
ALTER TABLE `affectation_technicien`
  ADD CONSTRAINT `fk_affectation_intervention` FOREIGN KEY (`intervention_id`) REFERENCES `intervention_reparation` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_affectation_technicien` FOREIGN KEY (`technicien_id`) REFERENCES `technicien` (`id`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `historique_affectation`
--
ALTER TABLE `historique_affectation`
  ADD CONSTRAINT `fk_historique_intervention` FOREIGN KEY (`intervention_id`) REFERENCES `intervention_reparation` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_urbix_hist_aff` FOREIGN KEY (`affectation_id`) REFERENCES `affectation_technicien` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_urbix_hist_tech` FOREIGN KEY (`technicien_id`) REFERENCES `technicien` (`id`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `historique_ordre_reparation`
--
ALTER TABLE `historique_ordre_reparation`
  ADD CONSTRAINT `fk_historique_ordre` FOREIGN KEY (`ordre_reparation_id`) REFERENCES `ordre_reparation` (`id`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `intervention_reparation`
--
ALTER TABLE `intervention_reparation`
  ADD CONSTRAINT `fk_intervention_ordre` FOREIGN KEY (`ordre_reparation_id`) REFERENCES `ordre_reparation` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_intervention_signalement` FOREIGN KEY (`signalement_id`) REFERENCES `signalement_panne` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `ordre_reparation`
--
ALTER TABLE `ordre_reparation`
  ADD CONSTRAINT `fk_ordre_signalement` FOREIGN KEY (`signalement_id`) REFERENCES `signalement_panne` (`id`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `technicien_specialite`
--
ALTER TABLE `technicien_specialite`
  ADD CONSTRAINT `fk_ts_specialite` FOREIGN KEY (`specialite_id`) REFERENCES `specialite` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ts_technicien` FOREIGN KEY (`technicien_id`) REFERENCES `technicien` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
