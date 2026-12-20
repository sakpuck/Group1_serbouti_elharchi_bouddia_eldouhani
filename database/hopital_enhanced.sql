SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;
SET time_zone = "+00:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `hopital` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `hopital`;

CREATE TABLE IF NOT EXISTS `specialite` (
  `ID_Specialite` int(11) NOT NULL AUTO_INCREMENT,
  `Nom_Specialite` varchar(100) NOT NULL,
  `Description` varchar(255) DEFAULT 'NOT SET',
  PRIMARY KEY (`ID_Specialite`),
  UNIQUE KEY `Nom_Specialite` (`Nom_Specialite`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service` (
  `ID_Service` int(11) NOT NULL AUTO_INCREMENT,
  `Nom_Service` varchar(100) NOT NULL,
  `Description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`ID_Service`),
  UNIQUE KEY `uq_service_nom` (`Nom_Service`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `patient` (
  `ID_Patient` int(11) NOT NULL AUTO_INCREMENT,
  `Nom` varchar(50) NOT NULL,
  `Prenom` varchar(50) NOT NULL,
  `Sexe` char(1) NOT NULL CHECK (`Sexe` IN ('F','M')),
  `Adresse` varchar(150) NOT NULL,
  `Date_Naissance` date NOT NULL,
  `Telephone` varchar(20) NOT NULL,
  `Type_Assurance` varchar(50) DEFAULT NULL CHECK (`Type_Assurance` IS NULL OR `Type_Assurance` IN ('CNSS','CNOPS','PRIVEE','AUTRE')),
  `Numero_Assurance` varchar(50) DEFAULT NULL,
  `Type_Travail` varchar(50) DEFAULT NULL CHECK (`Type_Travail` IS NULL OR `Type_Travail` IN ('FONCTIONNAIRE PUBLIC','FONCTIONNAIRE D\'ETAT','PRIVE','AUTRE')),
  PRIMARY KEY (`ID_Patient`),
  UNIQUE KEY `Telephone` (`Telephone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `dossier_medical` (
  `ID_Dossier` int(11) NOT NULL AUTO_INCREMENT,
  `Antecedents` varchar(255) NOT NULL DEFAULT 'AUCUN ANTECEDENT',
  `Traitement` varchar(255) NOT NULL DEFAULT 'AUCUN TRAITEMENT',
  `Allergies` varchar(100) NOT NULL DEFAULT 'AUCUNE ALLERGIE',
  `Groupe_Sanguin` varchar(5) NOT NULL CHECK (`Groupe_Sanguin` IN ('A+','A-','B+','B-','AB+','AB-','O+','O-')),
  `FK_ID_Patient` int(11) NOT NULL,
  PRIMARY KEY (`ID_Dossier`),
  UNIQUE KEY `FK_ID_Patient` (`FK_ID_Patient`),
  CONSTRAINT `fk_dossier_patient` FOREIGN KEY (`FK_ID_Patient`) REFERENCES `patient` (`ID_Patient`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `medecin` (
  `ID_Medecin` int(11) NOT NULL AUTO_INCREMENT,
  `Nom` varchar(50) NOT NULL,
  `Prenom` varchar(50) NOT NULL,
  `Email` varchar(100) DEFAULT NULL,
  `Telephone` varchar(20) NOT NULL,
  `Affectation` varchar(20) DEFAULT 'Active' CHECK (`Affectation` IN ('Active','Non Active')),
  `FK_ID_Specialite` int(11) NOT NULL,
  `FK_ID_Service` int(11) DEFAULT NULL,
  PRIMARY KEY (`ID_Medecin`),
  UNIQUE KEY `Telephone` (`Telephone`),
  UNIQUE KEY `Email` (`Email`),
  KEY `fk_medecin_specialite` (`FK_ID_Specialite`),
  KEY `fk_medecin_service` (`FK_ID_Service`),
  CONSTRAINT `fk_medecin_specialite` FOREIGN KEY (`FK_ID_Specialite`) REFERENCES `specialite` (`ID_Specialite`),
  CONSTRAINT `fk_medecin_service` FOREIGN KEY (`FK_ID_Service`) REFERENCES `service` (`ID_Service`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `infirmier` (
  `ID_Infirmier` int(11) NOT NULL AUTO_INCREMENT,
  `Nom` varchar(50) NOT NULL,
  `Prenom` varchar(50) NOT NULL,
  `Date_Naissance` date DEFAULT NULL,
  `Sexe` char(1) DEFAULT NULL CHECK (`Sexe` IS NULL OR `Sexe` IN ('F','M')),
  `Telephone` varchar(20) DEFAULT NULL,
  `Email` varchar(100) DEFAULT NULL,
  `Adresse` varchar(150) DEFAULT NULL,
  `Specialite` varchar(100) DEFAULT NULL,
  `Date_Embauche` date DEFAULT NULL,
  `Service` varchar(50) NOT NULL,
  `Statut` varchar(20) DEFAULT 'NON ASSIGNE' CHECK (`Statut` IN ('NON ASSIGNE','ASSIGNE')),
  `FK_ID_Service` int(11) DEFAULT NULL,
  PRIMARY KEY (`ID_Infirmier`),
  UNIQUE KEY `Telephone` (`Telephone`),
  UNIQUE KEY `uq_infirmier_email` (`Email`),
  KEY `fk_infirmier_service` (`FK_ID_Service`),
  CONSTRAINT `fk_infirmier_service` FOREIGN KEY (`FK_ID_Service`) REFERENCES `service` (`ID_Service`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `personnel` (
  `ID_Personnel` int(11) NOT NULL AUTO_INCREMENT,
  `Nom` varchar(50) NOT NULL,
  `Prenom` varchar(50) NOT NULL,
  `Fonction` varchar(100) NOT NULL,
  `Telephone` varchar(20) DEFAULT NULL,
  `FK_ID_Service` int(11) DEFAULT NULL,
  PRIMARY KEY (`ID_Personnel`),
  UNIQUE KEY `uq_personnel_telephone` (`Telephone`),
  KEY `fk_personnel_service` (`FK_ID_Service`),
  CONSTRAINT `fk_personnel_service` FOREIGN KEY (`FK_ID_Service`) REFERENCES `service` (`ID_Service`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `chambre` (
  `ID_Chambre` int(11) NOT NULL AUTO_INCREMENT,
  `Numero` int(11) NOT NULL CHECK (`Numero` BETWEEN 1 AND 2000),
  `Type` varchar(50) NOT NULL DEFAULT 'STANDARD' CHECK (`Type` IN ('INDIVIDUELLE','DOUBLE','STANDARD','SOINS INTENSIFS','URGENCE')),
  `Capacite` int(11) NOT NULL DEFAULT 1 CHECK (`Capacite` > 0),
  `FK_ID_Service` int(11) DEFAULT NULL,
  PRIMARY KEY (`ID_Chambre`),
  UNIQUE KEY `uq_chambre_numero` (`Numero`),
  KEY `fk_chambre_service` (`FK_ID_Service`),
  CONSTRAINT `fk_chambre_service` FOREIGN KEY (`FK_ID_Service`) REFERENCES `service` (`ID_Service`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lit` (
  `ID_Lit` int(11) NOT NULL AUTO_INCREMENT,
  `Numero_Lit` varchar(20) NOT NULL,
  `Etat` varchar(20) NOT NULL DEFAULT 'LIBRE' CHECK (`Etat` IN ('LIBRE','OCCUPE','MAINTENANCE')),
  `FK_ID_Chambre` int(11) NOT NULL,
  PRIMARY KEY (`ID_Lit`),
  UNIQUE KEY `uq_chambre_lit` (`FK_ID_Chambre`, `Numero_Lit`),
  CONSTRAINT `fk_lit_chambre` FOREIGN KEY (`FK_ID_Chambre`) REFERENCES `chambre` (`ID_Chambre`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rendez_vous` (
  `ID_RDV` int(11) NOT NULL AUTO_INCREMENT,
  `Date_Heure` datetime NOT NULL,
  `Motif` varchar(255) DEFAULT NULL,
  `Statut` varchar(20) DEFAULT 'EN ATTENTE' CHECK (`Statut` IN ('EN ATTENTE','CONFIRME','ACHEVE','ANNULE')),
  `FK_ID_Patient` int(11) NOT NULL,
  `FK_ID_Medecin` int(11) NOT NULL,
  PRIMARY KEY (`ID_RDV`),
  UNIQUE KEY `uq_medecin_creneau` (`FK_ID_Medecin`, `Date_Heure`),
  KEY `fk_rdv_patient` (`FK_ID_Patient`),
  CONSTRAINT `fk_rdv_medecin` FOREIGN KEY (`FK_ID_Medecin`) REFERENCES `medecin` (`ID_Medecin`),
  CONSTRAINT `fk_rdv_patient` FOREIGN KEY (`FK_ID_Patient`) REFERENCES `patient` (`ID_Patient`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `consultation` (
  `ID_Consultation` int(11) NOT NULL AUTO_INCREMENT,
  `Date_Consultation` datetime NOT NULL DEFAULT current_timestamp(),
  `Diagnostic` varchar(255) DEFAULT NULL,
  `Observation` varchar(255) DEFAULT NULL,
  `FK_ID_RDV` int(11) NOT NULL,
  `FK_ID_Patient` int(11) DEFAULT NULL,
  `FK_ID_Medecin` int(11) DEFAULT NULL,
  PRIMARY KEY (`ID_Consultation`),
  UNIQUE KEY `FK_ID_RDV` (`FK_ID_RDV`),
  KEY `fk_consultation_patient` (`FK_ID_Patient`),
  KEY `fk_consultation_medecin` (`FK_ID_Medecin`),
  CONSTRAINT `fk_consultation_rdv` FOREIGN KEY (`FK_ID_RDV`) REFERENCES `rendez_vous` (`ID_RDV`),
  CONSTRAINT `fk_consultation_patient` FOREIGN KEY (`FK_ID_Patient`) REFERENCES `patient` (`ID_Patient`),
  CONSTRAINT `fk_consultation_medecin` FOREIGN KEY (`FK_ID_Medecin`) REFERENCES `medecin` (`ID_Medecin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hospitalisation` (
  `ID_Hospitalisation` int(11) NOT NULL AUTO_INCREMENT,
  `Type_De_Paiement` varchar(20) NOT NULL DEFAULT 'ESPECE' CHECK (`Type_De_Paiement` IN ('ESPECE','BANQUE','CHEQUE','ASSURANCE')),
  `Date_Admission` datetime NOT NULL DEFAULT current_timestamp(),
  `Date_Sortie` datetime DEFAULT NULL,
  `Motif` varchar(255) DEFAULT NULL,
  `Numero_Chambre` int(11) NOT NULL CHECK (`Numero_Chambre` BETWEEN 1 AND 2000),
  `Statut` varchar(20) NOT NULL DEFAULT 'EN COURS' CHECK (`Statut` IN ('EN COURS','TERMINE','ANNULE')),
  `FK_ID_Patient` int(11) NOT NULL,
  `FK_ID_Consultation` int(11) DEFAULT NULL,
  `FK_ID_Lit` int(11) DEFAULT NULL,
  PRIMARY KEY (`ID_Hospitalisation`),
  KEY `fk_hosp_patient` (`FK_ID_Patient`),
  KEY `fk_hosp_consultation` (`FK_ID_Consultation`),
  KEY `fk_hosp_lit` (`FK_ID_Lit`),
  CONSTRAINT `fk_hosp_consultation` FOREIGN KEY (`FK_ID_Consultation`) REFERENCES `consultation` (`ID_Consultation`),
  CONSTRAINT `fk_hosp_patient` FOREIGN KEY (`FK_ID_Patient`) REFERENCES `patient` (`ID_Patient`),
  CONSTRAINT `fk_hosp_lit` FOREIGN KEY (`FK_ID_Lit`) REFERENCES `lit` (`ID_Lit`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `soin` (
  `ID_Soin` int(11) NOT NULL AUTO_INCREMENT,
  `Date_Soin` datetime NOT NULL DEFAULT current_timestamp(),
  `Type_Soin` varchar(100) NOT NULL,
  `Description` varchar(255) NOT NULL,
  `FK_ID_Hospitalisation` int(11) NOT NULL,
  `FK_ID_Infirmier` int(11) NOT NULL,
  PRIMARY KEY (`ID_Soin`),
  KEY `fk_soin_hospitalisation` (`FK_ID_Hospitalisation`),
  KEY `fk_soin_infirmier` (`FK_ID_Infirmier`),
  CONSTRAINT `fk_soin_hospitalisation` FOREIGN KEY (`FK_ID_Hospitalisation`) REFERENCES `hospitalisation` (`ID_Hospitalisation`) ON DELETE CASCADE,
  CONSTRAINT `fk_soin_infirmier` FOREIGN KEY (`FK_ID_Infirmier`) REFERENCES `infirmier` (`ID_Infirmier`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `infirmier_patient` (
  `FK_ID_Infirmier` int(11) NOT NULL,
  `FK_ID_Patient` int(11) NOT NULL,
  `Date_Affectation` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`FK_ID_Infirmier`, `FK_ID_Patient`),
  KEY `fk_ip_patient` (`FK_ID_Patient`),
  CONSTRAINT `fk_ip_infirmier` FOREIGN KEY (`FK_ID_Infirmier`) REFERENCES `infirmier` (`ID_Infirmier`) ON DELETE CASCADE,
  CONSTRAINT `fk_ip_patient` FOREIGN KEY (`FK_ID_Patient`) REFERENCES `patient` (`ID_Patient`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `infirmier_hospitalisation` (
  `FK_ID_Infirmier` int(11) NOT NULL,
  `FK_ID_Hospitalisation` int(11) NOT NULL,
  `Role_Suivi` varchar(100) DEFAULT 'Suivi infirmier',
  `Date_Affectation` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`FK_ID_Infirmier`, `FK_ID_Hospitalisation`),
  KEY `fk_ih_hospitalisation` (`FK_ID_Hospitalisation`),
  CONSTRAINT `fk_ih_infirmier` FOREIGN KEY (`FK_ID_Infirmier`) REFERENCES `infirmier` (`ID_Infirmier`) ON DELETE CASCADE,
  CONSTRAINT `fk_ih_hospitalisation` FOREIGN KEY (`FK_ID_Hospitalisation`) REFERENCES `hospitalisation` (`ID_Hospitalisation`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `medicament` (
  `ID_Medicament` int(11) NOT NULL AUTO_INCREMENT,
  `Nom` varchar(100) NOT NULL,
  `Dosage` varchar(50) NOT NULL,
  `Forme` varchar(50) DEFAULT NULL,
  `Description` varchar(255) DEFAULT NULL,
  `Prix` decimal(8,2) NOT NULL CHECK (`Prix` >= 0),
  `Quantite` int(11) NOT NULL DEFAULT 0 CHECK (`Quantite` >= 0),
  PRIMARY KEY (`ID_Medicament`),
  UNIQUE KEY `Nom` (`Nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `prescription` (
  `ID_Prescription` int(11) NOT NULL AUTO_INCREMENT,
  `Date_Prescription` datetime NOT NULL DEFAULT current_timestamp(),
  `Posologie` varchar(100) NOT NULL,
  `Duree_Traitement` varchar(50) NOT NULL,
  `Commentaire` varchar(255) DEFAULT NULL,
  `FK_ID_Consultation` int(11) NOT NULL,
  `FK_ID_Medicament` int(11) NOT NULL,
  PRIMARY KEY (`ID_Prescription`),
  KEY `fk_prescription_consultation` (`FK_ID_Consultation`),
  KEY `fk_prescription_medicament` (`FK_ID_Medicament`),
  CONSTRAINT `fk_prescription_consultation` FOREIGN KEY (`FK_ID_Consultation`) REFERENCES `consultation` (`ID_Consultation`) ON DELETE CASCADE,
  CONSTRAINT `fk_prescription_medicament` FOREIGN KEY (`FK_ID_Medicament`) REFERENCES `medicament` (`ID_Medicament`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `analyse` (
  `ID_Analyse` int(11) NOT NULL AUTO_INCREMENT,
  `Nom_Analyse` varchar(100) NOT NULL,
  `Description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`ID_Analyse`),
  UNIQUE KEY `uq_analyse_nom` (`Nom_Analyse`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `demande_analyse` (
  `ID_Demande` int(11) NOT NULL AUTO_INCREMENT,
  `Date_Demande` datetime NOT NULL DEFAULT current_timestamp(),
  `Statut` varchar(20) NOT NULL DEFAULT 'EN ATTENTE' CHECK (`Statut` IN ('EN ATTENTE','EN COURS','TERMINE','ANNULE')),
  `FK_ID_Patient` int(11) NOT NULL,
  `FK_ID_Medecin` int(11) NOT NULL,
  PRIMARY KEY (`ID_Demande`),
  KEY `fk_demande_patient` (`FK_ID_Patient`),
  KEY `fk_demande_medecin` (`FK_ID_Medecin`),
  CONSTRAINT `fk_demande_patient` FOREIGN KEY (`FK_ID_Patient`) REFERENCES `patient` (`ID_Patient`),
  CONSTRAINT `fk_demande_medecin` FOREIGN KEY (`FK_ID_Medecin`) REFERENCES `medecin` (`ID_Medecin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `resultat_analyse` (
  `ID_Resultat` int(11) NOT NULL AUTO_INCREMENT,
  `Valeur` varchar(100) NOT NULL,
  `Unite` varchar(30) DEFAULT NULL,
  `Date_Resultat` datetime NOT NULL DEFAULT current_timestamp(),
  `FK_ID_Demande` int(11) NOT NULL,
  `FK_ID_Analyse` int(11) NOT NULL,
  PRIMARY KEY (`ID_Resultat`),
  KEY `fk_resultat_demande` (`FK_ID_Demande`),
  KEY `fk_resultat_analyse` (`FK_ID_Analyse`),
  CONSTRAINT `fk_resultat_demande` FOREIGN KEY (`FK_ID_Demande`) REFERENCES `demande_analyse` (`ID_Demande`) ON DELETE CASCADE,
  CONSTRAINT `fk_resultat_analyse` FOREIGN KEY (`FK_ID_Analyse`) REFERENCES `analyse` (`ID_Analyse`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `facture` (
  `ID_Facture` int(11) NOT NULL AUTO_INCREMENT,
  `Montant` decimal(10,2) NOT NULL CHECK (`Montant` >= 0),
  `Date_Facture` datetime NOT NULL DEFAULT current_timestamp(),
  `Mode_De_Paiement` varchar(20) NOT NULL DEFAULT 'ESPECE' CHECK (`Mode_De_Paiement` IN ('ESPECE','BANQUE','CHEQUE','ASSURANCE')),
  `Statut` varchar(20) NOT NULL DEFAULT 'NON PAYE' CHECK (`Statut` IN ('NON PAYE','PAYE')),
  `FK_ID_Patient` int(11) NOT NULL,
  `FK_ID_Hospitalisation` int(11) DEFAULT NULL,
  PRIMARY KEY (`ID_Facture`),
  UNIQUE KEY `FK_ID_Hospitalisation` (`FK_ID_Hospitalisation`),
  KEY `fk_facture_patient` (`FK_ID_Patient`),
  CONSTRAINT `fk_facture_hospitalisation` FOREIGN KEY (`FK_ID_Hospitalisation`) REFERENCES `hospitalisation` (`ID_Hospitalisation`),
  CONSTRAINT `fk_facture_patient` FOREIGN KEY (`FK_ID_Patient`) REFERENCES `patient` (`ID_Patient`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `paiement` (
  `ID_Paiement` int(11) NOT NULL AUTO_INCREMENT,
  `Date_Paiement` datetime NOT NULL DEFAULT current_timestamp(),
  `Montant` decimal(10,2) NOT NULL CHECK (`Montant` > 0),
  `Mode_Paiement` varchar(20) NOT NULL DEFAULT 'ESPECE' CHECK (`Mode_Paiement` IN ('ESPECE','BANQUE','CHEQUE','ASSURANCE','CARTE')),
  `FK_ID_Facture` int(11) NOT NULL,
  PRIMARY KEY (`ID_Paiement`),
  KEY `fk_paiement_facture` (`FK_ID_Facture`),
  CONSTRAINT `fk_paiement_facture` FOREIGN KEY (`FK_ID_Facture`) REFERENCES `facture` (`ID_Facture`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `medecin`
  ADD COLUMN IF NOT EXISTS `FK_ID_Service` int(11) DEFAULT NULL;

ALTER TABLE `infirmier`
  ADD COLUMN IF NOT EXISTS `Date_Naissance` date DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `Sexe` char(1) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `Email` varchar(100) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `Adresse` varchar(150) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `Specialite` varchar(100) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `Date_Embauche` date DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `FK_ID_Service` int(11) DEFAULT NULL;

ALTER TABLE `consultation`
  ADD COLUMN IF NOT EXISTS `FK_ID_Patient` int(11) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `FK_ID_Medecin` int(11) DEFAULT NULL;

ALTER TABLE `hospitalisation`
  ADD COLUMN IF NOT EXISTS `FK_ID_Lit` int(11) DEFAULT NULL;

CREATE OR REPLACE VIEW `vue_patients_avec_age` AS
SELECT
  `p`.`ID_Patient`,
  `p`.`Nom`,
  `p`.`Prenom`,
  `p`.`Sexe`,
  `p`.`Adresse`,
  `p`.`Date_Naissance`,
  `p`.`Telephone`,
  `p`.`Type_Assurance`,
  `p`.`Numero_Assurance`,
  `p`.`Type_Travail`,
  TIMESTAMPDIFF(YEAR, `p`.`Date_Naissance`, CURDATE()) AS `Age`
FROM `patient` AS `p`;

INSERT IGNORE INTO `specialite` (`ID_Specialite`, `Nom_Specialite`, `Description`) VALUES
(1, 'Cardiologie', 'Diagnostic et prise en charge des pathologies cardiovasculaires, hypertension et insuffisance cardiaque.'),
(2, 'Neurologie', 'Exploration et traitement des troubles du système nerveux central, migraines et AVC.'),
(3, 'Orthopédie & Traumatologie', 'Chirurgie osseuse, prothèses articulaires, traumatologie du sport et rééducation.'),
(4, 'Pédiatrie', 'Suivi néonatal, vaccinations et prise en charge complète de l\'enfant et l\'adolescent.'),
(5, 'Médecine Interne', 'Diagnostic des maladies complexes, diabétologie et suivi pluridisciplinaire.'),
(6, 'Chirurgie Générale', 'Interventions viscérales, laparoscopie mini-invasive et suivi post-opératoire.'),
(7, 'Gynécologie-Obstétrique', 'Suivi de grossesse, accouchements et pathologies de l\'appareil génital féminin.'),
(8, 'Pneumologie', 'Prise en charge de l\'asthme, BPCO, infections respiratoires et apnée du sommeil.'),
(9, 'Dermatologie', 'Diagnostic et traitement des maladies de la peau, des muqueuses et des phanères.'),
(10, 'Ophtalmologie', 'Chirurgie de la cataracte, glaucome, rétinopathies et correction visuelle.'),
(11, 'Gastro-Entérologie', 'Endoscopie digestive, hépatologie et pathologies inflammatoires intestinales.'),
(12, 'Urgences & Réanimation', 'Prise en charge immédiate des détresses vitales, polytraumatismes et soins critiques.');

INSERT IGNORE INTO `service` (`ID_Service`, `Nom_Service`, `Description`) VALUES
(1, 'Cardiologie', 'Unité de cardiologie clinique, échocardiographie et soins intensifs cardiaques'),
(2, 'Neurologie', 'Service des pathologies neurologiques, EEG et unité neuro-vasculaire'),
(3, 'Orthopédie & Traumatologie', 'Bloc orthopédique, traumatologie et suivi de rééducation'),
(4, 'Pédiatrie', 'Service de pédiatrie générale, urgences pédiatriques et néonatologie'),
(5, 'Médecine Interne', 'Service de médecine interne, endocrinologie et diabétologie'),
(6, 'Chirurgie Générale', 'Bloc opératoire viscéral et unité de surveillance post-opératoire'),
(7, 'Maternité & Gynécologie', 'Salles de naissance, consultations prénatales et chirurgie gynécologique'),
(8, 'Pneumologie', 'Exploration fonctionnelle respiratoire et hospitalisation pulmonaire'),
(9, 'Dermatologie', 'Consultations dermatologiques, allergologie cutanée et petite chirurgie'),
(10, 'Ophtalmologie', 'Plateforme laser, chirurgie ambulatoire et explorations rétiniennes'),
(11, 'Gastro-Entérologie', 'Plateau d\'endoscopie digestive et unité d\'hépatologie'),
(12, 'Urgences & Réanimation', 'Accueil des urgences 24h/24, déchocage et réanimation polyvalente');

INSERT IGNORE INTO `patient` (`ID_Patient`, `Nom`, `Prenom`, `Sexe`, `Adresse`, `Date_Naissance`, `Telephone`, `Type_Assurance`, `Numero_Assurance`, `Type_Travail`) VALUES
(1, 'El Mansouri', 'Amine', 'M', '14 Avenue Mohammed VI, Casablanca', '1990-05-12', '0662000001', 'CNSS', 'CNSS-884920', 'PRIVE'),
(2, 'Bennani', 'Kenza', 'F', '28 Boulevard Zerktouni, Casablanca', '1985-11-03', '0662000002', 'CNOPS', 'CNOPS-552190', 'FONCTIONNAIRE D\'ETAT'),
(3, 'Ouazzani', 'Rachid', 'M', '9 Rue Ibn Tachfine, Marrakech', '1972-02-19', '0662000003', 'PRIVEE', 'AXA-990412', 'PRIVE'),
(4, 'Tounsi', 'Meryem', 'F', '42 Avenue Hassan II, Rabat', '1998-07-25', '0662000004', 'CNSS', 'CNSS-441028', 'AUTRE'),
(5, 'Kabbaj', 'Tariq', 'M', '5 Lotissement Les Palmiers, Tanger', '1964-09-14', '0662000005', 'CNOPS', 'CNOPS-118734', 'FONCTIONNAIRE PUBLIC'),
(6, 'Sefrioui', 'Lina', 'F', '17 Rue de la Liberté, Casablanca', '2016-03-30', '0662000006', 'PRIVEE', 'SAHAM-772310', NULL),
(7, 'NIZAR', 'EL HARCHI', 'M', 'Allal El Fasi, MARRAKECH', '2006-05-22', '0600324316', 'CNSS', NULL, 'FONCTIONNAIRE PUBLIC'),
(8, 'Chakir', 'Youssef', 'M', '22 Avenue Allal Ben Abdellah, Rabat', '1979-08-11', '0662000008', 'CNSS', 'CNSS-310945', 'PRIVE'),
(9, 'Benjelloun', 'Salma', 'F', '11 Rue Moulay Ismail, Fès', '1992-01-27', '0662000009', 'CNOPS', 'CNOPS-784512', 'FONCTIONNAIRE D\'ETAT'),
(10, 'Idrissi', 'Hicham', 'M', '75 Boulevard Mohammed V, Marrakech', '1968-12-04', '0662000010', 'PRIVEE', 'WAF-449821', 'PRIVE'),
(11, 'Alami', 'Zineb', 'F', '33 Résidence Al Massira, Agadir', '1995-04-16', '0662000011', 'CNSS', 'CNSS-665410', 'PRIVE'),
(12, 'Fassi', 'Adil', 'M', '8 Rue Omar Ibn Khattab, Meknès', '1983-06-29', '0662000012', 'CNOPS', 'CNOPS-239841', 'FONCTIONNAIRE PUBLIC'),
(13, 'Berrada', 'Houda', 'F', '19 Avenue des FAR, Casablanca', '1988-10-08', '0662000013', 'PRIVEE', 'RMA-512098', 'PRIVE'),
(14, 'Mekouar', 'Samir', 'M', '41 Quartier Guéliz, Marrakech', '1959-03-21', '0662000014', 'CNOPS', 'CNOPS-104599', 'FONCTIONNAIRE D\'ETAT'),
(15, 'Tazi', 'Ghita', 'F', '6 Lotissement Hay Riad, Rabat', '2001-09-02', '0662000015', 'CNSS', 'CNSS-992104', 'AUTRE'),
(16, 'Slaoui', 'Anass', 'M', '12 Rue Tariq Ibn Ziad, Oujda', '1994-11-18', '0662000016', 'CNSS', 'CNSS-773219', 'PRIVE'),
(17, 'Kettani', 'Nadia', 'F', '54 Boulevard Anfa, Casablanca', '1976-07-07', '0662000017', 'PRIVEE', 'AXA-883410', 'PRIVE'),
(18, 'Lahlou', 'Othmane', 'M', '3 Rue Targa, Marrakech', '2018-02-14', '0662000018', 'CNOPS', 'CNOPS-650122', NULL),
(19, 'Bouzidi', 'Kawtar', 'F', '27 Avenue Hassan I, Tétouan', '1991-05-23', '0662000019', 'CNSS', 'CNSS-518290', 'PRIVE'),
(20, 'Rahmouni', 'Khalid', 'M', '88 Quartier Daoudiate, Marrakech', '1966-01-09', '0662000020', 'AUTRE', 'AMO-334901', 'AUTRE'),
(21, 'Sabri', 'Ines', 'F', '15 Rue Abderrahmane Sahraoui, Casablanca', '2014-08-19', '0662000021', 'PRIVEE', 'SANLAM-201944', NULL),
(22, 'Zouhair', 'Mourad', 'M', '63 Avenue Mohammed VI, Tanger', '1981-04-05', '0662000022', 'CNSS', 'CNSS-409112', 'PRIVE'),
(23, 'Amrani', 'Amina', 'F', '10 Lotissement Semlalia, Marrakech', '1970-12-28', '0662000023', 'CNOPS', 'CNOPS-309811', 'FONCTIONNAIRE PUBLIC'),
(24, 'El Guerrouj', 'Bilal', 'M', '29 Rue Al Qods, Fès', '1997-03-13', '0662000024', 'CNSS', 'CNSS-812345', 'PRIVE'),
(25, 'Hariri', 'Malika', 'F', '48 Quartier Hivernage, Marrakech', '1962-06-17', '0662000025', 'PRIVEE', 'AXA-602188', 'PRIVE'),
(26, 'Mouline', 'Reda', 'M', '7 Avenue Fal Ould Oumeir, Rabat', '1987-09-24', '0662000026', 'CNOPS', 'CNOPS-719283', 'FONCTIONNAIRE D\'ETAT'),
(27, 'Belkacem', 'Soukaina', 'F', '31 Boulevard Al Massira, Marrakech', '1993-02-11', '0662000027', 'CNSS', 'CNSS-294810', 'PRIVE'),
(28, 'Jebli', 'Hassan', 'M', '92 Hay Mohammadi, Casablanca', '1957-10-30', '0662000028', 'AUTRE', 'AMO-908712', 'AUTRE'),
(29, 'Naciri', 'Wiam', 'F', '18 Rue de la Plage, Essaouira', '2003-07-06', '0662000029', 'CNSS', 'CNSS-611029', 'AUTRE'),
(30, 'El Ouali', 'Mustapha', 'M', '44 Avenue Prince Moulay Abdellah, Marrakech', '1974-11-20', '0662000030', 'CNOPS', 'CNOPS-482019', 'FONCTIONNAIRE PUBLIC');

INSERT IGNORE INTO `dossier_medical` (`ID_Dossier`, `Antecedents`, `Traitement`, `Allergies`, `Groupe_Sanguin`, `FK_ID_Patient`) VALUES
(1, 'Asthme léger depuis l\'enfance', 'Ventoline en cas de crise', 'Pénicilline', 'O+', 1),
(2, 'Migraine chronique', 'Sumatriptan 50mg au besoin', 'AUCUNE ALLERGIE', 'A+', 2),
(3, 'Hypertension artérielle stade 1', 'Amlodipine 5mg/jour', 'Aspirine', 'B+', 3),
(4, 'Fracture clavicule droite (2021)', 'AUCUN TRAITEMENT', 'Latex', 'AB+', 4),
(5, 'Diabète type 2 équilibré', 'Metformine 850mg x2/jour', 'Iode', 'O-', 5),
(6, 'AUCUN ANTECEDENT', 'Vitamine D', 'AUCUNE ALLERGIE', 'A-', 6),
(7, 'AUCUN ANTECEDENT', 'AUCUN TRAITEMENT', 'AUCUNE ALLERGIE', 'O+', 7),
(8, 'Dyslipidémie familiale', 'Atorvastatine 20mg le soir', 'AUCUNE ALLERGIE', 'A+', 8),
(9, 'Hypothyroïdie subclinique', 'Lévothyroxine 50µg/jour', 'Sulfamides', 'B+', 9),
(10, 'Angor stable traité (2023)', 'Bisoprolol 5mg + Kardégic 75mg', 'AUCUNE ALLERGIE', 'O+', 10),
(11, 'Grossesse en cours (2e trimestre)', 'Fer + Acide folique', 'AUCUNE ALLERGIE', 'A+', 11),
(12, 'Reflux gastro-œsophagien chronique', 'Oméprazole 20mg/jour', 'Ibuprofène', 'B-', 12),
(13, 'Eczéma atopique', 'Crème dermocorticoïde au besoin', 'Pollen', 'AB-', 13),
(14, 'BPCO modérée (ancien fumeur)', 'Tiotropium inhalé 1x/jour', 'AUCUNE ALLERGIE', 'O+', 14),
(15, 'Anémie ferriprive légère', 'Fumarate ferreux 200mg/jour', 'AUCUNE ALLERGIE', 'A+', 15),
(16, 'Appendicectomie (2015)', 'AUCUN TRAITEMENT', 'Amoxicilline', 'B+', 16),
(17, 'Glaucome chronique à angle ouvert', 'Collyre Latanoprost le soir', 'AUCUNE ALLERGIE', 'O-', 17),
(18, 'Otites récidivantes de la petite enfance', 'AUCUN TRAITEMENT', 'Arachides', 'A+', 18),
(19, 'Colopathie fonctionnelle', 'Trimébutine en cure courte', 'AUCUNE ALLERGIE', 'O+', 19),
(20, 'Insuffisance rénale chronique stade 2', 'Losartan 50mg/jour', 'AINS', 'AB+', 20),
(21, 'Asthme allergique pédiatrique', 'Budesonide inhalé matin et soir', 'Acariens', 'A-', 21),
(22, 'Hernie discale L4-L5', 'Kinésithérapie + Paracétamol si douleur', 'AUCUNE ALLERGIE', 'O+', 22),
(23, 'Hypertension + Diabète type 2', 'Metformine 1000mg + Ramipril 5mg', 'Pénicilline', 'B+', 23),
(24, 'Entorse cheville gauche (2024)', 'AUCUN TRAITEMENT', 'AUCUNE ALLERGIE', 'A+', 24),
(25, 'Ostéoporose post-ménopausique', 'Calcium + Vitamine D3', 'Aspirine', 'O+', 25),
(26, 'Calculs rénaux (2022)', 'Hydratation renforcée', 'AUCUNE ALLERGIE', 'B-', 26),
(27, 'Endométriose modérée', 'Traitement hormonal progestatif', 'AUCUNE ALLERGIE', 'A+', 27),
(28, 'Fibrillation auriculaire paroxystique', 'Apixaban 5mg x2/jour', 'Iode', 'O-', 28),
(29, 'Myopie forte bilatérale', 'Correction optique', 'AUCUNE ALLERGIE', 'AB+', 29),
(30, 'Ulcère gastrique guéri (2020)', 'Esoméprazole 20mg au besoin', 'AUCUNE ALLERGIE', 'A+', 30);

INSERT IGNORE INTO `medecin` (`ID_Medecin`, `Nom`, `Prenom`, `Email`, `Telephone`, `Affectation`, `FK_ID_Specialite`, `FK_ID_Service`) VALUES
(1, 'Benali', 'Karim', 'k.benali@chu-atlas.ma', '0661100001', 'Active', 1, 1),
(2, 'Chraibi', 'Nadia', 'n.chraibi@chu-atlas.ma', '0661100002', 'Active', 2, 2),
(3, 'El Idrissi', 'Salma', 's.elidrissi@chu-atlas.ma', '0661100003', 'Active', 3, 3),
(4, 'Tazi', 'Youssef', 'y.tazi@chu-atlas.ma', '0661100004', 'Active', 4, 4),
(5, 'Berrada', 'Mehdi', 'm.berrada@chu-atlas.ma', '0661100005', 'Active', 5, 5),
(6, 'Alaoui', 'Hajar', 'h.alaoui@chu-atlas.ma', '0661100006', 'Active', 6, 6),
(7, 'Fassi Fihri', 'Omar', 'o.fassi@chu-atlas.ma', '0661100007', 'Active', 1, 1),
(8, 'Lahlou', 'Sanae', 's.lahlou@chu-atlas.ma', '0661100008', 'Non Active', 4, 4),
(9, 'Kettani', 'Driss', 'd.kettani@chu-atlas.ma', '0661100009', 'Active', 2, 2),
(10, 'Benmoussa', 'Rachida', 'r.benmoussa@chu-atlas.ma', '0661100010', 'Active', 3, 3),
(11, 'El Amrani', 'Tarik', 't.elamrani@chu-atlas.ma', '0661100011', 'Active', 5, 5),
(12, 'Bennani', 'Nabil', 'n.bennani@chu-atlas.ma', '0661100012', 'Active', 6, 6),
(13, 'Sefrioui', 'Meryem', 'm.sefrioui@chu-atlas.ma', '0661100013', 'Active', 7, 7),
(14, 'Cherkaoui', 'Asmae', 'a.cherkaoui@chu-atlas.ma', '0661100014', 'Active', 7, 7),
(15, 'Moussaoui', 'Adnane', 'a.moussaoui@chu-atlas.ma', '0661100015', 'Active', 8, 8),
(16, 'Rami', 'Loubna', 'l.rami@chu-atlas.ma', '0661100016', 'Active', 8, 8),
(17, 'Ziani', 'Kenza', 'k.ziani@chu-atlas.ma', '0661100017', 'Active', 9, 9),
(18, 'Bakkali', 'Hamid', 'h.bakkali@chu-atlas.ma', '0661100018', 'Non Active', 9, 9),
(19, 'Ouali', 'Souad', 's.ouali@chu-atlas.ma', '0661100019', 'Active', 10, 10),
(20, 'Ghazi', 'Yassine', 'y.ghazi@chu-atlas.ma', '0661100020', 'Active', 10, 10),
(21, 'Mansouri', 'Jamal', 'j.mansouri@chu-atlas.ma', '0661100021', 'Active', 11, 11),
(22, 'Haddad', 'Imane', 'i.haddad@chu-atlas.ma', '0661100022', 'Active', 11, 11),
(23, 'Boutaleb', 'Saad', 's.boutaleb@chu-atlas.ma', '0661100023', 'Active', 12, 12),
(24, 'El Khatib', 'Zineb', 'z.elkhatib@chu-atlas.ma', '0661100024', 'Active', 12, 12);

INSERT IGNORE INTO `infirmier` (`ID_Infirmier`, `Nom`, `Prenom`, `Date_Naissance`, `Sexe`, `Telephone`, `Email`, `Adresse`, `Specialite`, `Date_Embauche`, `Service`, `Statut`, `FK_ID_Service`) VALUES
(1, 'Naciri', 'Imane', '1993-04-10', 'F', '0663000001', 'i.naciri@chu-atlas.ma', 'Guéliz, Marrakech', 'Soins Cardiaques', '2020-09-01', 'Cardiologie', 'ASSIGNE', 1),
(2, 'Zaki', 'Hamza', '1991-08-22', 'M', '0663000002', 'h.zaki@chu-atlas.ma', 'Hivernage, Marrakech', 'Soins Post-Opératoires', '2019-03-15', 'Chirurgie Générale', 'ASSIGNE', 6),
(3, 'Rami', 'Fatima Zahra', '1996-01-17', 'F', '0663000003', 'f.rami@chu-atlas.ma', 'Semlalia, Marrakech', 'Pédiatrie', '2022-06-01', 'Pédiatrie', 'NON ASSIGNE', 4),
(4, 'Haddad', 'Soufiane', '1989-11-05', 'M', '0663000004', 's.haddad@chu-atlas.ma', 'Daoudiate, Marrakech', 'Traumatologie', '2018-01-10', 'Orthopédie & Traumatologie', 'ASSIGNE', 3),
(5, 'Moussaoui', 'Nawal', '1994-07-30', 'F', '0663000005', 'n.moussaoui@chu-atlas.ma', 'Allal El Fassi, Marrakech', 'Médecine Interne', '2021-10-01', 'Médecine Interne', 'NON ASSIGNE', 5),
(6, 'Khalfi', 'Ayoub', '1992-03-12', 'M', '0663000006', 'a.khalfi@chu-atlas.ma', 'Targa, Marrakech', 'Soins Intensifs Cardiaques', '2020-02-01', 'Cardiologie', 'ASSIGNE', 1),
(7, 'El Fassi', 'Samira', '1990-06-25', 'F', '0663000007', 's.elfassi@chu-atlas.ma', 'Massira I, Marrakech', 'Soins Neurologiques', '2019-09-01', 'Neurologie', 'ASSIGNE', 2),
(8, 'Oukili', 'Zakaria', '1995-12-03', 'M', '0663000008', 'z.oukili@chu-atlas.ma', 'Iziki, Marrakech', 'Bloc Orthopédique', '2021-04-15', 'Orthopédie & Traumatologie', 'ASSIGNE', 3),
(9, 'Bennis', 'Khadija', '1997-02-19', 'F', '0663000009', 'k.bennis@chu-atlas.ma', 'Amerchich, Marrakech', 'Néonatologie', '2023-01-10', 'Pédiatrie', 'ASSIGNE', 4),
(10, 'Chahidi', 'Badr', '1988-09-14', 'M', '0663000010', 'b.chahidi@chu-atlas.ma', 'Guéliz, Marrakech', 'Diabétologie & Éducation', '2017-05-20', 'Médecine Interne', 'ASSIGNE', 5),
(11, 'Karimi', 'Saloua', '1993-10-08', 'F', '0663000011', 's.karimi@chu-atlas.ma', 'Sidi Youssef, Marrakech', 'Anesthésie & Bloc', '2020-11-01', 'Chirurgie Générale', 'ASSIGNE', 6),
(12, 'El Bahri', 'Hajar', '1995-05-27', 'F', '0663000012', 'h.elbahri@chu-atlas.ma', 'Mhamid, Marrakech', 'Obstétrique & Maternité', '2021-07-01', 'Maternité & Gynécologie', 'ASSIGNE', 7),
(13, 'Joundi', 'Meriem', '1992-08-11', 'F', '0663000013', 'm.joundi@chu-atlas.ma', 'Semlalia, Marrakech', 'Suivi Post-Partum', '2019-11-15', 'Maternité & Gynécologie', 'NON ASSIGNE', 7),
(14, 'Taleb', 'Youssef', '1990-01-29', 'M', '0663000014', 'y.taleb@chu-atlas.ma', 'Daoudiate, Marrakech', 'Soins Respiratoires', '2018-06-01', 'Pneumologie', 'ASSIGNE', 8),
(15, 'Ait Ali', 'Nisrine', '1998-04-04', 'F', '0663000015', 'n.aitali@chu-atlas.ma', 'Targa, Marrakech', 'Soins Dermatologiques', '2023-09-01', 'Dermatologie', 'NON ASSIGNE', 9),
(16, 'Bouazza', 'Mehdi', '1991-07-16', 'M', '0663000016', 'm.bouazza@chu-atlas.ma', 'Guéliz, Marrakech', 'Chirurgie Ambulatoire', '2020-01-15', 'Ophtalmologie', 'ASSIGNE', 10),
(17, 'Sbai', 'Houria', '1987-11-21', 'F', '0663000017', 'h.sbai@chu-atlas.ma', 'Hivernage, Marrakech', 'Endoscopie Digestive', '2016-03-01', 'Gastro-Entérologie', 'ASSIGNE', 11),
(18, 'El Idrissi', 'Amine', '1994-03-09', 'M', '0663000018', 'a.elidrissi@chu-atlas.ma', 'Allal El Fassi, Marrakech', 'Réanimation Polyvalente', '2020-05-01', 'Urgences & Réanimation', 'ASSIGNE', 12),
(19, 'Lazrak', 'Chaimae', '1996-09-23', 'F', '0663000019', 'c.lazrak@chu-atlas.ma', 'Massira II, Marrakech', 'Triage Urgences', '2022-02-01', 'Urgences & Réanimation', 'ASSIGNE', 12),
(20, 'Farah', 'Oussama', '1993-12-18', 'M', '0663000020', 'o.farah@chu-atlas.ma', 'Semlalia, Marrakech', 'Soins Critiques', '2021-01-10', 'Urgences & Réanimation', 'ASSIGNE', 12);

INSERT IGNORE INTO `personnel` (`ID_Personnel`, `Nom`, `Prenom`, `Fonction`, `Telephone`, `FK_ID_Service`) VALUES
(1, 'Berrada', 'Salma', 'Secrétaire Médicale', '0664000001', 1),
(2, 'Chakib', 'Yassine', 'Technicien de Laboratoire', '0664000002', 5),
(3, 'Amrani', 'Khadija', 'Agent d\'Accueil & Admission', '0664000003', 12),
(4, 'El Mouden', 'Brahim', 'Brancardier', '0664000004', 12),
(5, 'Benali', 'Sanae', 'Secrétaire Médicale', '0664000005', 2),
(6, 'Kaddouri', 'Hassan', 'Pharmacien Hospitalier', '0664000006', 5),
(7, 'Saadi', 'Laila', 'Gestionnaire Facturation & Mutuelles', '0664000007', NULL),
(8, 'Ouarzazi', 'Noureddine', 'Technicien Biomédical', '0664000008', 6),
(9, 'Malki', 'Wafa', 'Biologiste Médicale', '0664000009', 5),
(10, 'Bouchikhi', 'Rachid', 'Agent de Sécurité', '0664000010', 12),
(11, 'Tijani', 'Zhor', 'Secrétaire Médicale', '0664000011', 7),
(12, 'El Yazidi', 'Kamal', 'Manipulateur Radiologie', '0664000012', 3),
(13, 'Fakir', 'Mounia', 'Préparatrice en Pharmacie', '0664000013', 4),
(14, 'Gharbi', 'Abdelaziz', 'Administrateur Système SIH', '0664000014', NULL),
(15, 'Bennour', 'Hanane', 'Responsable Qualité & Hygiène', '0664000015', NULL),
(16, 'Azzouzi', 'Said', 'Brancardier', '0664000016', 3),
(17, 'Rguibi', 'Naima', 'Secrétaire Médicale', '0664000017', 8),
(18, 'El Ouardi', 'Fouad', 'Technicien de Laboratoire', '0664000018', 11),
(19, 'Hachimi', 'Siham', 'Caissière Principale', '0664000019', NULL),
(20, 'Darif', 'Mohamed', 'Responsable Logistique & Lits', '0664000020', 6);

INSERT IGNORE INTO `chambre` (`ID_Chambre`, `Numero`, `Type`, `Capacite`, `FK_ID_Service`) VALUES
(1, 204, 'SOINS INTENSIFS', 1, 1),
(2, 412, 'INDIVIDUELLE', 1, 3),
(3, 308, 'DOUBLE', 2, 5),
(4, 101, 'STANDARD', 2, 4),
(5, 102, 'INDIVIDUELLE', 1, 4),
(6, 105, 'DOUBLE', 2, 7),
(7, 110, 'INDIVIDUELLE', 1, 7),
(8, 201, 'INDIVIDUELLE', 1, 1),
(9, 202, 'DOUBLE', 2, 1),
(10, 205, 'DOUBLE', 2, 2),
(11, 210, 'INDIVIDUELLE', 1, 2),
(12, 301, 'STANDARD', 2, 5),
(13, 302, 'INDIVIDUELLE', 1, 5),
(14, 305, 'DOUBLE', 2, 8),
(15, 310, 'SOINS INTENSIFS', 1, 8),
(16, 401, 'DOUBLE', 2, 3),
(17, 402, 'STANDARD', 2, 3),
(18, 405, 'INDIVIDUELLE', 1, 6),
(19, 410, 'DOUBLE', 2, 6),
(20, 501, 'INDIVIDUELLE', 1, 10),
(21, 502, 'DOUBLE', 2, 11),
(22, 505, 'STANDARD', 2, 9),
(23, 601, 'URGENCE', 2, 12),
(24, 602, 'SOINS INTENSIFS', 2, 12);

INSERT IGNORE INTO `lit` (`ID_Lit`, `Numero_Lit`, `Etat`, `FK_ID_Chambre`) VALUES
(1, '204-A', 'LIBRE', 1),
(2, '412-A', 'OCCUPE', 2),
(3, '308-A', 'OCCUPE', 3),
(4, '308-B', 'LIBRE', 3),
(5, '101-A', 'OCCUPE', 4),
(6, '101-B', 'LIBRE', 4),
(7, '102-A', 'LIBRE', 5),
(8, '105-A', 'OCCUPE', 6),
(9, '105-B', 'LIBRE', 6),
(10, '110-A', 'OCCUPE', 7),
(11, '201-A', 'OCCUPE', 8),
(12, '202-A', 'LIBRE', 9),
(13, '202-B', 'OCCUPE', 9),
(14, '205-A', 'OCCUPE', 10),
(15, '205-B', 'MAINTENANCE', 10),
(16, '210-A', 'LIBRE', 11),
(17, '301-A', 'LIBRE', 12),
(18, '301-B', 'LIBRE', 12),
(19, '302-A', 'OCCUPE', 13),
(20, '305-A', 'OCCUPE', 14),
(21, '305-B', 'LIBRE', 14),
(22, '310-A', 'OCCUPE', 15),
(23, '401-A', 'LIBRE', 16),
(24, '401-B', 'LIBRE', 16),
(25, '402-A', 'MAINTENANCE', 17),
(26, '402-B', 'LIBRE', 17),
(27, '405-A', 'OCCUPE', 18),
(28, '410-A', 'OCCUPE', 19),
(29, '410-B', 'LIBRE', 19),
(30, '501-A', 'LIBRE', 20),
(31, '502-A', 'OCCUPE', 21),
(32, '502-B', 'LIBRE', 21),
(33, '505-A', 'LIBRE', 22),
(34, '505-B', 'LIBRE', 22),
(35, '601-A', 'OCCUPE', 23),
(36, '601-B', 'LIBRE', 23),
(37, '602-A', 'OCCUPE', 24),
(38, '602-B', 'OCCUPE', 24),
(39, '601-C', 'MAINTENANCE', 23),
(40, '301-C', 'LIBRE', 12);

INSERT IGNORE INTO `medicament` (`ID_Medicament`, `Nom`, `Dosage`, `Forme`, `Description`, `Prix`, `Quantite`) VALUES
(1, 'Amlodipine', '5 mg', 'Comprimé', 'Inhibiteur calcique pour l\'hypertension artérielle', 42.50, 140),
(2, 'Amoxicilline + Acide Clavulanique', '1 g', 'Comprimé pelliculé', 'Antibiotique à large spectre', 78.00, 120),
(3, 'Paracétamol', '1000 mg', 'Comprimé effervescent', 'Antalgique et antipyrétique', 18.00, 320),
(4, 'Metformine', '850 mg', 'Comprimé', 'Antidiabétique oral de première intention', 34.00, 195),
(5, 'Sumatriptan', '50 mg', 'Comprimé', 'Traitement de la crise migraineuse', 115.00, 48),
(6, 'Enoxaparine', '4000 UI', 'Seringue préremplie', 'Anticoagulant prophylactique post-opératoire', 165.00, 75),
(7, 'Oméprazole', '20 mg', 'Gélule gastro-résistante', 'Inhibiteur de la pompe à protons', 54.00, 180),
(8, 'Atorvastatine', '20 mg', 'Comprimé', 'Hypolipémiant de la famille des statines', 68.00, 160),
(9, 'Bisoprolol', '5 mg', 'Comprimé sécable', 'Bêtabloquant cardiosélectif', 49.00, 130),
(10, 'Ramipril', '5 mg', 'Comprimé', 'Inhibiteur de l\'enzyme de conversion (IEC)', 56.00, 110),
(11, 'Losartan', '50 mg', 'Comprimé pelliculé', 'Antagoniste des récepteurs de l\'angiotensine II', 72.00, 90),
(12, 'Apixaban', '5 mg', 'Comprimé pelliculé', 'Anticoagulant oral direct (AOD)', 390.00, 45),
(13, 'Salbutamol (Ventoline)', '100 µg', 'Aérosol-doseur', 'Bronchodilatateur bêta-2 mimétique d\'action rapide', 46.00, 85),
(14, 'Budésonide + Formotérol', '200/6 µg', 'Poudre pour inhalation', 'Traitement de fond de l\'asthme et de la BPCO', 245.00, 60),
(15, 'Azithromycine', '500 mg', 'Comprimé', 'Antibiotique macrolide pour infections respiratoires', 84.00, 95),
(16, 'Ciprofloxacine', '500 mg', 'Comprimé', 'Fluoroquinolone pour infections urinaires et digestives', 92.00, 70),
(17, 'Ceftriaxone', '1 g', 'Poudre injectable', 'Céphalosporine de 3e génération IV/IM', 65.00, 150),
(18, 'Prednisolone', '20 mg', 'Comprimé orodispersible', 'Corticoïde anti-inflammatoire systémique', 38.00, 140),
(19, 'Lévothyroxine', '50 µg', 'Comprimé sécable', 'Hormone thyroïdienne de substitution', 32.00, 210),
(20, 'Insuline Glargine', '100 UI/mL', 'Stylo prérempli', 'Insuline basale d\'action prolongée', 320.00, 55),
(21, 'Furosémide', '40 mg', 'Comprimé', 'Diurétique de l\'anse pour œdèmes et insuffisance cardiaque', 24.00, 175),
(22, 'Kardégic (Acide Acétylsalicylique)', '75 mg', 'Sachet-dose', 'Antiagrégant plaquettaire cardiovasculaire', 29.00, 260),
(23, 'Tramadol + Paracétamol', '37.5/325 mg', 'Comprimé', 'Antalgique de palier 2 pour douleurs modérées à sévères', 64.00, 80),
(24, 'Latanoprost', '50 µg/mL', 'Collyre en solution', 'Réduction de la pression intraoculaire (glaucome)', 135.00, 40),
(25, 'Bétaméthasone Crème', '0.05%', 'Tube 30 g', 'Dermocorticoïde pour eczéma et dermatoses inflammatoires', 41.00, 95),
(26, 'Trimébutine', '200 mg', 'Comprimé', 'Antispasmodique digestif pour colopathie', 58.00, 115),
(27, 'Fumarate Ferreux + Acide Folique', '200 mg', 'Comprimé', 'Supplémentation martiale et grossesse', 45.00, 190),
(28, 'Cholécalciférol (Vitamine D3)', '100 000 UI', 'Ampoule buvable', 'Prévention et traitement de la carence en vitamine D', 36.00, 220),
(29, 'Sérum Physiologique NaCl 0.9%', '500 mL', 'Poche de perfusion', 'Réhydratation et vecteur de perfusions IV', 15.00, 450),
(30, 'Cétirizine', '10 mg', 'Comprimé pelliculé', 'Antihistaminique H1 pour allergies respiratoires et cutanées', 31.00, 185);

INSERT IGNORE INTO `rendez_vous` (`ID_RDV`, `Date_Heure`, `Motif`, `Statut`, `FK_ID_Patient`, `FK_ID_Medecin`) VALUES
(1, '2026-11-28 09:30:00', 'Bilan tensionnel et ECG de contrôle', 'ACHEVE', 3, 1),
(2, '2026-11-29 11:00:00', 'Suivi migraines persistantes', 'ACHEVE', 2, 2),
(3, '2026-11-30 14:30:00', 'Douleur genou droit suite chute', 'ACHEVE', 4, 3),
(4, '2026-12-01 10:00:00', 'Contrôle glycémie trimestriel', 'CONFIRME', 5, 5),
(5, '2026-12-02 15:00:00', 'Visite pédiatrique annuelle', 'CONFIRME', 6, 4),
(6, '2026-12-03 09:00:00', 'Essoufflement à l\'effort', 'EN ATTENTE', 1, 1),
(7, '2026-12-04 16:00:00', 'Consultation pré-opératoire', 'EN ATTENTE', 3, 6),
(8, '2027-05-22 14:00:00', 'Bilan', 'EN ATTENTE', 7, 5),
(9, '2026-11-10 09:00:00', 'Contrôle lipidique et tension artérielle', 'ACHEVE', 8, 1),
(10, '2026-11-10 10:30:00', 'Bilan thyroïdien et fatigue chronique', 'ACHEVE', 9, 5),
(11, '2026-11-11 09:30:00', 'Douleur thoracique à l\'effort', 'ACHEVE', 10, 7),
(12, '2026-11-12 11:00:00', 'Suivi de grossesse 24 SA + échographie', 'ACHEVE', 11, 13),
(13, '2026-11-13 14:00:00', 'Brûlures épigastriques persistantes', 'ACHEVE', 12, 21),
(14, '2026-11-14 10:00:00', 'Poussée d\'eczéma sur les avant-bras', 'ACHEVE', 13, 17),
(15, '2026-11-15 09:00:00', 'Exacerbation BPCO et dyspnée', 'ACHEVE', 14, 15),
(16, '2026-11-16 11:30:00', 'Pâleur, vertiges et bilan ferrique', 'ACHEVE', 15, 11),
(17, '2026-11-17 15:00:00', 'Douleur fosse iliaque droite aiguë', 'ACHEVE', 16, 6),
(18, '2026-11-18 09:30:00', 'Mesure pression intraoculaire et fond d\'œil', 'ACHEVE', 17, 19),
(19, '2026-11-19 10:30:00', 'Fièvre élevée et toux persistante enfant', 'ACHEVE', 18, 4),
(20, '2026-11-20 14:30:00', 'Douleurs abdominales et ballonnements', 'ACHEVE', 19, 22),
(21, '2026-11-21 09:00:00', 'Suivi fonction rénale et œdèmes membres inférieurs', 'ACHEVE', 20, 5),
(22, '2026-11-22 11:00:00', 'Crise d\'asthme nocturne répétée', 'ACHEVE', 21, 16),
(23, '2026-11-23 15:30:00', 'Sciatique hyperalgique L5 droite', 'ACHEVE', 22, 10),
(24, '2026-11-24 09:30:00', 'Déséquilibre glycémique et HTA', 'ACHEVE', 23, 11),
(25, '2026-11-25 11:00:00', 'Traumatisme épaule droite lors d\'un match', 'ACHEVE', 24, 3),
(26, '2026-11-26 14:00:00', 'Chute domestique et suspicion fracture col fémoral', 'ACHEVE', 25, 10),
(27, '2026-11-26 16:00:00', 'Colique néphrétique gauche aiguë', 'ACHEVE', 26, 23),
(28, '2026-11-27 10:00:00', 'Douleurs pelviennes et suivi endométriose', 'ACHEVE', 27, 14),
(29, '2026-11-27 15:00:00', 'Palpitations rapides et essoufflement', 'ACHEVE', 28, 7),
(30, '2026-11-28 11:30:00', 'Bilan visuel et adaptation verres myopie', 'ACHEVE', 29, 20),
(31, '2026-12-10 09:00:00', 'Contrôle post-hospitalisation cardiologie', 'CONFIRME', 3, 1),
(32, '2026-12-10 11:00:00', 'Suivi échographique 3e trimestre', 'CONFIRME', 11, 13),
(33, '2026-12-11 10:00:00', 'Contrôle fibroscopie digestive', 'CONFIRME', 30, 21),
(34, '2026-12-11 14:30:00', 'Réévaluation traitement antiépileptique / céphalées', 'CONFIRME', 2, 9),
(35, '2026-12-12 09:30:00', 'Contrôle post-opératoire arthroscopie', 'CONFIRME', 4, 3),
(36, '2026-12-13 11:00:00', 'Spirométrie de contrôle BPCO', 'EN ATTENTE', 14, 15),
(37, '2026-12-14 15:00:00', 'Suivi dermatologique eczéma', 'EN ATTENTE', 13, 17),
(38, '2026-12-15 10:30:00', 'Bilan cardiologique complet annuel', 'EN ATTENTE', 10, 7),
(39, '2026-12-16 14:00:00', 'Vaccination rappel pédiatrique', 'EN ATTENTE', 18, 4),
(40, '2026-12-17 09:00:00', 'Contrôle tension oculaire', 'EN ATTENTE', 17, 19),
(41, '2026-11-18 16:00:00', 'Bilan de santé général', 'ANNULE', 8, 5),
(42, '2026-11-21 15:00:00', 'Consultation dermatologie esthétique', 'ANNULE', 15, 17),
(43, '2026-11-24 16:30:00', 'Contrôle orthopédique cheville', 'ANNULE', 24, 3),
(44, '2026-12-05 11:00:00', 'Consultation gastro de suivi', 'ANNULE', 19, 22),
(45, '2026-12-06 10:00:00', 'Bilan ophtalmologique annuel', 'ANNULE', 26, 20);

INSERT IGNORE INTO `consultation` (`ID_Consultation`, `Date_Consultation`, `Diagnostic`, `Observation`, `FK_ID_RDV`, `FK_ID_Patient`, `FK_ID_Medecin`) VALUES
(1, '2026-11-28 09:45:00', 'Hypertension artérielle mal contrôlée (160/95)', 'Surveillance hospitalière de 48h recommandée pour ajustement thérapeutique.', 1, 3, 1),
(2, '2026-11-29 11:20:00', 'Migraine sans aura fréquente', 'Prescription de traitement de crise et tenue d\'un calendrier céphalées.', 2, 2, 2),
(3, '2026-11-30 14:50:00', 'Entorse grave du ligament croisé antérieur', 'Immobilisation et hospitalisation courte pour arthroscopie diagnostique.', 3, 4, 3),
(4, '2026-11-10 09:25:00', 'Hypercholestérolémie modérée stabilisée', 'Maintien Atorvastatine 20mg et régime méditerranéen.', 9, 8, 1),
(5, '2026-11-10 10:55:00', 'Hypothyroïdie légèrement sous-dosée', 'Bilan TSH demandé, réajustement éventuel Lévothyroxine.', 10, 9, 5),
(6, '2026-11-11 09:55:00', 'Syndrome coronarien suspect — angor instable', 'Hospitalisation immédiate en soins intensifs cardiaques pour surveillance troponine.', 11, 10, 7),
(7, '2026-11-12 11:30:00', 'Grossesse normo-évolutive à 24 SA', 'Croissance fœtale normale, maintien fer et acide folique.', 12, 11, 13),
(8, '2026-11-13 14:25:00', 'Gastrite chronique associée à RGO', 'Cure d\'Oméprazole 20mg pendant 8 semaines et fibroscopie si persistance.', 13, 12, 21),
(9, '2026-11-14 10:20:00', 'Dermatite atopique en poussée modérée', 'Application locale de Bétaméthasone 10 jours + émollient quotidien.', 14, 13, 17),
(10, '2026-11-15 09:30:00', 'Exacerbation aiguë de BPCO surinfectée', 'Hospitalisation en pneumologie pour oxygénothérapie, corticoïdes et antibiothérapie.', 15, 14, 15),
(11, '2026-11-16 11:55:00', 'Anémie ferriprive confirmée', 'Supplémentation en fer oral pendant 3 mois avec contrôle NFS et ferritine.', 16, 15, 11),
(12, '2026-11-17 15:25:00', 'Appendicite aiguë non compliquée', 'Indication opératoire urgente — hospitalisation en chirurgie générale.', 17, 16, 6),
(13, '2026-11-18 09:50:00', 'Glaucome équilibré sous monothérapie', 'PIO à 15 mmHg ODG, poursuite Latanoprost sans modification.', 18, 17, 19),
(14, '2026-11-19 10:55:00', 'Pneumopathie bactérienne communautaire pédiatrique', 'Hospitalisation en pédiatrie pour antibiothérapie IV et surveillance saturation.', 19, 18, 4),
(15, '2026-11-20 14:55:00', 'Syndrome de l\'intestin irritable', 'Antispasmodique + mesures hygiéno-diététiques pauvres en FODMAP.', 20, 19, 22),
(16, '2026-11-21 09:30:00', 'Décompensation œdémateuse sur IRC stade 2', 'Hospitalisation courte en médecine interne pour diurétiques et bilan ionogramme.', 21, 20, 5),
(17, '2026-11-22 11:25:00', 'Asthme persistant non contrôlé', 'Renforcement traitement de fond par Budésonide/Formotérol et plan d\'action écrit.', 22, 21, 16),
(18, '2026-11-23 15:55:00', 'Lombosciatique L5 hyperalgique rebelle', 'Hospitalisation en orthopédie pour antalgiques IV et infiltration programmée.', 23, 22, 10),
(19, '2026-11-24 10:00:00', 'Diabète type 2 déséquilibré (HbA1c élevée)', 'Introduction d\'insuline basale Glargine le soir avec éducation thérapeutique.', 24, 23, 11),
(20, '2026-11-25 11:20:00', 'Luxation antéro-interne épaule droite réduite', 'Immobilisation coude au corps 3 semaines et antalgiques.', 25, 24, 3),
(21, '2026-11-26 14:25:00', 'Fracture déplacée du col fémoral gauche', 'Hospitalisation urgente en orthopédie pour prothèse totale de hanche.', 26, 25, 10),
(22, '2026-11-26 16:30:00', 'Colique néphrétique gauche obstructive', 'Mise en observation aux urgences, hydratation IV et antalgiques.', 27, 26, 23),
(23, '2026-11-27 10:25:00', 'Endométriose pelvienne symptomatique', 'Ajustement traitement hormonal et bilan échographique pelvien.', 28, 27, 14),
(24, '2026-11-27 15:30:00', 'Fibrillation auriculaire rapide mal tolérée', 'Hospitalisation en cardiologie pour contrôle de fréquence et anticoagulation.', 29, 28, 7),
(25, '2026-11-28 11:50:00', 'Myopie stable sans lésion rétinienne', 'Renouvellement d\'ordonnance optique, contrôle dans 1 an.', 30, 29, 20);

INSERT IGNORE INTO `hospitalisation` (`ID_Hospitalisation`, `Type_De_Paiement`, `Date_Admission`, `Date_Sortie`, `Motif`, `Numero_Chambre`, `Statut`, `FK_ID_Patient`, `FK_ID_Consultation`, `FK_ID_Lit`) VALUES
(1, 'ASSURANCE', '2026-11-28 12:00:00', '2026-11-30 10:00:00', 'Surveillance tensionnelle continue 48h', 204, 'TERMINE', 3, 1, 1),
(2, 'ASSURANCE', '2026-11-30 16:00:00', NULL, 'Arthroscopie genou droit et suivi post-op', 412, 'EN COURS', 4, 3, 2),
(3, 'BANQUE', '2026-12-01 08:30:00', NULL, 'Équilibration glycémique en médecine interne', 308, 'EN COURS', 5, NULL, 3),
(4, 'ASSURANCE', '2026-11-11 11:00:00', '2026-11-15 10:00:00', 'Surveillance syndrome coronarien aigu en USIC', 201, 'TERMINE', 10, 6, 11),
(5, 'ASSURANCE', '2026-11-15 11:30:00', '2026-11-20 09:30:00', 'Oxygénothérapie et antibiothérapie BPCO', 310, 'TERMINE', 14, 10, 22),
(6, 'ASSURANCE', '2026-11-17 17:00:00', '2026-11-20 14:00:00', 'Appendicectomie cœlioscopique et suivi post-op', 405, 'TERMINE', 16, 12, 27),
(7, 'ASSURANCE', '2026-11-19 12:30:00', '2026-11-23 11:00:00', 'Pneumopathie pédiatrique sous Ceftriaxone IV', 101, 'TERMINE', 18, 14, 5),
(8, 'ESPECE', '2026-11-21 11:00:00', '2026-11-25 10:00:00', 'Décompensation œdémateuse et rééquilibrage ionique', 302, 'TERMINE', 20, 16, 19),
(9, 'ASSURANCE', '2026-11-23 17:30:00', '2026-11-27 12:00:00', 'Sciatique hyperalgique sous perfusion antalgique', 401, 'TERMINE', 22, 18, 23),
(10, 'ASSURANCE', '2026-11-26 16:00:00', NULL, 'Prothèse totale de hanche gauche et rééducation', 410, 'EN COURS', 25, 21, 28),
(11, 'BANQUE', '2026-11-26 18:00:00', '2026-11-28 09:00:00', 'Observation urgences pour colique néphrétique', 601, 'TERMINE', 26, 22, 35),
(12, 'ASSURANCE', '2026-11-27 17:00:00', NULL, 'Cardioversion et surveillance fibrillation auriculaire', 202, 'EN COURS', 28, 24, 13),
(13, 'ASSURANCE', '2026-12-02 07:45:00', NULL, 'Surveillance grossesse à risque (menace d\'accouchement)', 105, 'EN COURS', 11, NULL, 8),
(14, 'CHEQUE', '2026-12-03 14:20:00', NULL, 'Bilan neurologique approfondi et IRM sous surveillance', 205, 'EN COURS', 2, NULL, 14),
(15, 'ASSURANCE', '2026-12-04 10:15:00', NULL, 'Hémorragie digestive haute sur ulcère récidivant', 502, 'EN COURS', 30, NULL, 31),
(16, 'BANQUE', '2026-12-05 21:00:00', NULL, 'Détresse respiratoire aiguë aux urgences', 602, 'EN COURS', 1, NULL, 37),
(17, 'ASSURANCE', '2026-12-06 09:00:00', NULL, 'Mise sous insuline et surveillance glycémique 72h', 305, 'EN COURS', 23, NULL, 20),
(18, 'ESPECE', '2026-12-07 03:30:00', NULL, 'Traumatisme crânien léger post-AVP en observation', 602, 'EN COURS', 8, NULL, 38);

UPDATE `hospitalisation` SET `Type_De_Paiement` = 'ASSURANCE' WHERE `ID_Hospitalisation` = 4 AND `Type_De_Paiement` NOT IN ('ESPECE','BANQUE','CHEQUE','ASSURANCE');

INSERT IGNORE INTO `soin` (`ID_Soin`, `Date_Soin`, `Type_Soin`, `Description`, `FK_ID_Hospitalisation`, `FK_ID_Infirmier`) VALUES
(1, '2026-11-28 18:00:00', 'Monitoring Tensionnel', 'Prise de tension artérielle toutes les 4h + ECG de contrôle.', 1, 1),
(2, '2026-11-30 19:00:00', 'Pansement Post-Opératoire', 'Réfection stérile du pansement genou droit + injection Enoxaparine.', 2, 4),
(3, '2026-12-01 09:30:00', 'Glycémie Capillaire', 'Contrôle glycémie pré-prandiale et éducation thérapeutique.', 3, 2),
(4, '2026-11-11 14:00:00', 'ECG & Scope Cardiaque', 'Mise sous télémétrie continue et prélèvement troponine H0/H3.', 4, 1),
(5, '2026-11-12 08:00:00', 'Administration Anticoagulant', 'Injection sous-cutanée Enoxaparine et contrôle TA.', 4, 6),
(6, '2026-11-15 13:00:00', 'Oxygénothérapie & Aérosol', 'Lunettes O2 2L/min + nébulisation Salbutamol.', 5, 14),
(7, '2026-11-16 09:00:00', 'Perfusion Antibiotique', 'Administration Ceftriaxone 1g IV lent et contrôle SpO2.', 5, 14),
(8, '2026-11-17 22:00:00', 'Surveillance Post-Opératoire', 'Contrôle constantes, douleur EVA et cicatrice abdominale.', 6, 2),
(9, '2026-11-18 10:00:00', 'Pansement Abdominal', 'Nettoyage antiseptique des orifices de cœlioscopie.', 6, 11),
(10, '2026-11-19 15:00:00', 'Pose Voie Veineuse Pédiatrique', 'Pose cathéter périphérique et perfusion Ceftriaxone.', 7, 9),
(11, '2026-11-20 08:30:00', 'Surveillance Fièvre & SpO2', 'Prise température toutes les 4h et kinésithérapie respiratoire.', 7, 3),
(12, '2026-11-21 14:00:00', 'Diurèse & Bilan Entrées/Sorties', 'Injection Furosémide IV et pesée quotidienne.', 8, 10),
(13, '2026-11-22 09:00:00', 'Prélèvement Ionogramme', 'Contrôle kaliémie et créatinine post-diurétiques.', 8, 5),
(14, '2026-11-23 19:00:00', 'Perfusion Antalgique', 'Paracétamol 1g + Tramadol IV sur 30 min, évaluation EVA.', 9, 4),
(15, '2026-11-24 10:00:00', 'Mobilisation Assistée', 'Premier lever encadré avec ceinture lombaire.', 9, 8),
(16, '2026-11-26 20:00:00', 'Préparation Bloc Opératoire', 'Douche antiseptique, bilan pré-opératoire et jeûne strict.', 10, 4),
(17, '2026-11-27 16:00:00', 'Soin Post-Opératoire Hanche', 'Surveillance drain de Redon, pansement stérile et Enoxaparine.', 10, 8),
(18, '2026-11-29 09:30:00', 'Anticoagulation & Lever', 'Prévention escarres et aide au fauteuil.', 10, 4),
(19, '2026-11-26 19:00:00', 'Perfusion Antispasmodique', 'Hydratation NaCl 0.9% + antalgiques IV et filtration urines.', 11, 19),
(20, '2026-11-27 07:30:00', 'Bandelette Urinaire', 'Contrôle hématurie et évaluation douleur résiduelle.', 11, 18),
(21, '2026-11-27 18:30:00', 'Monitoring Rythme Cardiaque', 'Scope continu, prise de fréquence cardiaque et ECG 12 dérivations.', 12, 6),
(22, '2026-11-28 08:00:00', 'Administration Bisoprolol & Apixaban', 'Vérification tolérance hémodynamique et absence de saignement.', 12, 1),
(23, '2026-12-02 09:00:00', 'Monitoring Fœtal (RCF)', 'Enregistrement du rythme cardiaque fœtal et contractions utérines.', 13, 12),
(24, '2026-12-03 08:00:00', 'Contrôle Tensionnel Maternité', 'Prise TA matin/soir et bandelette protéinurie.', 13, 13),
(25, '2026-12-03 16:00:00', 'Surveillance Neurologique', 'Évaluation score de Glasgow, pupilles et réflexes.', 14, 7),
(26, '2026-12-04 10:00:00', 'Préparation IRM Cérébrale', 'Vérification absence de contre-indications métalliques.', 14, 7),
(27, '2026-12-04 12:00:00', 'Perfusion IPP Haute Dose', 'Oméprazole IV continu et surveillance hémoglobine.', 15, 17),
(28, '2026-12-05 08:30:00', 'Préparation Endoscopie', 'Jeûne strict et pose double voie veineuse périphérique.', 15, 17),
(29, '2026-12-05 21:30:00', 'Nébulisation Urgence', 'Aérosol Salbutamol + corticoïde IV et monitoring SpO2.', 16, 18),
(30, '2026-12-06 07:00:00', 'Gazométrie & Constantes', 'Contrôle fréquence respiratoire et sevrage progressif O2.', 16, 20),
(31, '2026-12-06 11:00:00', 'Éducation Stylo Insuline', 'Apprentissage injection Insuline Glargine et auto-surveillance.', 17, 10),
(32, '2026-12-07 07:30:00', 'Cycle Glycémique 4 Points', 'Mesures à jeun et post-prandiales avec carnet de suivi.', 17, 5),
(33, '2026-12-07 04:00:00', 'Surveillance Glasgow Horaire', 'Contrôle conscience, pupilles et tension toutes les heures.', 18, 20),
(34, '2026-12-07 14:00:00', 'Soin Plaie Arcade', 'Nettoyage antiseptique et pansement stérile frontal.', 18, 19),
(35, '2026-12-08 09:00:00', 'Pansement & Mobilisation Genou', 'Vérification cicatrice arthroscopie et cryothérapie locale.', 2, 8);

INSERT IGNORE INTO `infirmier_patient` (`FK_ID_Infirmier`, `FK_ID_Patient`, `Date_Affectation`) VALUES
(1, 3, '2026-11-28 12:00:00'),
(1, 10, '2026-11-11 11:00:00'),
(1, 28, '2026-11-27 17:00:00'),
(2, 5, '2026-12-01 08:30:00'),
(2, 16, '2026-11-17 17:00:00'),
(3, 6, '2026-12-02 15:00:00'),
(3, 18, '2026-11-19 12:30:00'),
(4, 4, '2026-11-30 16:00:00'),
(4, 22, '2026-11-23 17:30:00'),
(4, 25, '2026-11-26 16:00:00'),
(5, 9, '2026-11-10 10:30:00'),
(5, 20, '2026-11-21 11:00:00'),
(5, 23, '2026-12-06 09:00:00'),
(6, 10, '2026-11-12 08:00:00'),
(6, 28, '2026-11-27 18:00:00'),
(7, 2, '2026-12-03 14:20:00'),
(8, 4, '2026-12-01 09:00:00'),
(8, 22, '2026-11-24 09:00:00'),
(8, 25, '2026-11-27 15:00:00'),
(9, 18, '2026-11-19 13:00:00'),
(10, 5, '2026-12-01 10:00:00'),
(10, 20, '2026-11-21 12:00:00'),
(10, 23, '2026-12-06 10:00:00'),
(11, 16, '2026-11-18 08:00:00'),
(12, 11, '2026-12-02 07:45:00'),
(13, 11, '2026-12-03 08:00:00'),
(14, 14, '2026-11-15 11:30:00'),
(14, 21, '2026-11-22 11:30:00'),
(15, 13, '2026-11-14 10:30:00'),
(16, 17, '2026-11-18 10:00:00'),
(17, 30, '2026-12-04 10:15:00'),
(18, 1, '2026-12-05 21:00:00'),
(18, 26, '2026-11-26 18:30:00'),
(19, 8, '2026-12-07 03:30:00'),
(20, 1, '2026-12-06 07:00:00');

INSERT IGNORE INTO `infirmier_hospitalisation` (`FK_ID_Infirmier`, `FK_ID_Hospitalisation`, `Role_Suivi`, `Date_Affectation`) VALUES
(1, 1, 'Surveillance tensionnelle', '2026-11-28 12:00:00'),
(4, 2, 'Soins post-opératoires', '2026-11-30 16:00:00'),
(8, 2, 'Rééducation & pansements', '2026-12-01 08:00:00'),
(2, 3, 'Suivi glycémique', '2026-12-01 08:30:00'),
(10, 3, 'Éducation diabétologique', '2026-12-01 10:00:00'),
(1, 4, 'Monitoring USIC jour', '2026-11-11 11:00:00'),
(6, 4, 'Monitoring USIC nuit', '2026-11-11 20:00:00'),
(14, 5, 'Oxygénothérapie & aérosols', '2026-11-15 11:30:00'),
(2, 6, 'Suivi post-opératoire viscéral', '2026-11-17 17:00:00'),
(11, 6, 'Soins cicatrice cœlioscopie', '2026-11-18 08:00:00'),
(9, 7, 'Antibiothérapie pédiatrique IV', '2026-11-19 12:30:00'),
(3, 7, 'Surveillance constantes enfant', '2026-11-19 20:00:00'),
(10, 8, 'Suivi diurèse & perfusion', '2026-11-21 11:00:00'),
(5, 8, 'Prélèvements biologiques', '2026-11-22 07:00:00'),
(4, 9, 'Perfusions antalgiques', '2026-11-23 17:30:00'),
(8, 9, 'Mobilisation assistée', '2026-11-24 09:00:00'),
(4, 10, 'Préparation bloc & suivi PTH', '2026-11-26 16:00:00'),
(8, 10, 'Pansements & anticoagulation', '2026-11-27 14:00:00'),
(19, 11, 'Accueil & antalgie urgences', '2026-11-26 18:00:00'),
(18, 11, 'Surveillance nocturne urgences', '2026-11-26 22:00:00'),
(6, 12, 'Scope cardiaque continu', '2026-11-27 17:00:00'),
(1, 12, 'Suivi antiarythmique', '2026-11-28 08:00:00'),
(12, 13, 'Monitoring fœtal RCF', '2026-12-02 07:45:00'),
(13, 13, 'Surveillance maternité', '2026-12-03 08:00:00'),
(7, 14, 'Surveillance neurologique', '2026-12-03 14:20:00'),
(17, 15, 'Perfusion IPP & préparation endoscopie', '2026-12-04 10:15:00'),
(18, 16, 'Prise en charge détresse respiratoire', '2026-12-05 21:00:00'),
(20, 16, 'Surveillance réanimation', '2026-12-06 07:00:00'),
(10, 17, 'Titration insuline & glycémies', '2026-12-06 09:00:00'),
(20, 18, 'Surveillance Glasgow urgences', '2026-12-07 03:30:00');

INSERT IGNORE INTO `prescription` (`ID_Prescription`, `Date_Prescription`, `Posologie`, `Duree_Traitement`, `Commentaire`, `FK_ID_Consultation`, `FK_ID_Medicament`) VALUES
(1, '2026-11-28 09:50:00', '1 comprimé le matin', '30 jours', 'Prendre à heure fixe avec contrôle tensionnel', 1, 1),
(2, '2026-11-29 11:25:00', '1 comprimé dès le début de la crise', '15 jours', 'Ne pas dépasser 2 comprimés par 24h', 2, 5),
(3, '2026-11-30 15:00:00', '1 comprimé toutes les 8h si douleur', '7 jours', 'Après les repas', 3, 3),
(4, '2026-11-30 15:02:00', '1 injection sous-cutanée par jour', '10 jours', 'Prévention thrombo-embolique', 3, 6),
(5, '2026-11-10 09:30:00', '1 comprimé le soir', '90 jours', 'Contrôle bilan lipidique dans 3 mois', 4, 8),
(6, '2026-11-10 11:00:00', '1 comprimé à jeun 30 min avant petit-déjeuner', '90 jours', 'Ne pas associer au fer au même moment', 5, 19),
(7, '2026-11-11 10:00:00', '1 comprimé le matin', '30 jours', 'Surveiller fréquence cardiaque > 55 bpm', 6, 9),
(8, '2026-11-11 10:02:00', '1 sachet le midi', '90 jours', 'Antiagrégant au long cours', 6, 22),
(9, '2026-11-11 10:05:00', '1 injection SC toutes les 12h', '5 jours', 'En milieu hospitalier', 6, 6),
(10, '2026-11-12 11:35:00', '1 comprimé le matin', '60 jours', 'Supplémentation grossesse 2e trimestre', 7, 27),
(11, '2026-11-12 11:37:00', '1 ampoule dose unique', '1 jour', 'Prévention carence vitamine D', 7, 28),
(12, '2026-11-13 14:30:00', '1 gélule 30 min avant le repas du matin', '56 jours', 'Éviter repas gras et caféine le soir', 8, 7),
(13, '2026-11-14 10:25:00', '1 application locale le soir', '10 jours', 'Couche fine sur les plaques uniquement', 9, 25),
(14, '2026-11-14 10:27:00', '1 comprimé le soir si prurit', '15 jours', 'Antihistaminique en appoint', 9, 30),
(15, '2026-11-15 09:35:00', '1 comprimé par jour', '5 jours', 'Antibiothérapie exacerbation BPCO', 10, 15),
(16, '2026-11-15 09:37:00', '2 comprimés le matin', '5 jours', 'Cure courte corticoïdes', 10, 18),
(17, '2026-11-15 09:40:00', '2 bouffées matin et soir', '30 jours', 'Rincer la bouche après inhalation', 10, 14),
(18, '2026-11-16 12:00:00', '1 comprimé matin et soir pendant les repas', '90 jours', 'Contrôle NFS et ferritine à M3', 11, 27),
(19, '2026-11-17 15:30:00', '1 g IV toutes les 24h', '3 jours', 'Antibioprophylaxie péri-opératoire', 12, 17),
(20, '2026-11-17 15:32:00', '1 comprimé toutes les 6h si douleur', '7 jours', 'Antalgique post-opératoire', 12, 3),
(21, '2026-11-18 09:55:00', '1 goutte dans chaque œil le soir', '90 jours', 'Conserver à l\'abri de la chaleur', 13, 24),
(22, '2026-11-19 11:00:00', '1 g IV par jour', '5 jours', 'Adaptation au poids en pédiatrie', 14, 17),
(23, '2026-11-19 11:03:00', '1/2 comprimé toutes les 6h si fièvre > 38.5°C', '5 jours', 'Bonne hydratation orale', 14, 3),
(24, '2026-11-20 15:00:00', '1 comprimé 3 fois par jour avant les repas', '14 jours', 'Traitement symptomatique des spasmes', 15, 26),
(25, '2026-11-21 09:35:00', '1 comprimé le matin', '15 jours', 'Surveiller kaliémie et pression artérielle', 16, 21),
(26, '2026-11-21 09:38:00', '1 comprimé le matin', '60 jours', 'Protection néphrologique et tensionnelle', 16, 11),
(27, '2026-11-22 11:30:00', '1 inhalation matin et soir', '60 jours', 'Traitement de fond asthme', 17, 14),
(28, '2026-11-22 11:32:00', '2 bouffées en cas de crise', '60 jours', 'Toujours garder sur soi', 17, 13),
(29, '2026-11-23 16:00:00', '1 comprimé toutes les 8h', '10 jours', 'Attention somnolence', 18, 23),
(30, '2026-11-23 16:02:00', '1 gélule le matin', '10 jours', 'Protection gastrique associée', 18, 7),
(31, '2026-11-24 10:05:00', '16 UI sous-cutanée à 21h', '90 jours', 'Adapter selon glycémie à jeun', 19, 20),
(32, '2026-11-24 10:07:00', '1 comprimé matin et soir', '90 jours', 'Poursuite Metformine', 19, 4),
(33, '2026-11-24 10:10:00', '1 comprimé le matin', '90 jours', 'Poursuite Ramipril', 19, 10),
(34, '2026-11-25 11:25:00', '1 comprimé toutes les 8h si douleur', '7 jours', 'Avec immobilisation épaule', 20, 23),
(35, '2026-11-26 14:30:00', '1 injection SC par jour', '35 jours', 'Prévention phlébite post-PTH', 21, 6),
(36, '2026-11-26 14:32:00', '1 comprimé toutes les 6h', '14 jours', 'Antalgie post-chirurgicale', 21, 3),
(37, '2026-11-26 16:35:00', '500 mL IV en perfusion', '1 jour', 'Réhydratation aux urgences', 22, 29),
(38, '2026-11-26 16:37:00', '1 comprimé matin et soir', '7 jours', 'Couverture infection urinaire associée', 22, 16),
(39, '2026-11-27 15:35:00', '1 comprimé matin et soir', '90 jours', 'Anticoagulation préventive AVC sur FA', 24, 12),
(40, '2026-11-27 15:37:00', '1 comprimé le matin', '90 jours', 'Contrôle fréquence cardiaque', 24, 9);

INSERT IGNORE INTO `analyse` (`ID_Analyse`, `Nom_Analyse`, `Description`) VALUES
(1, 'NFS (Numération Formule Sanguine)', 'Analyse complète des globules rouges, globules blancs, hémoglobine et plaquettes'),
(2, 'Glycémie à jeun', 'Mesure du taux de glucose sanguin à jeun'),
(3, 'Créatininémie', 'Évaluation de la fonction rénale et estimation du DFG'),
(4, 'Bilan Lipidique (Cholestérol Total)', 'Dosage du cholestérol total, HDL, LDL et triglycérides'),
(5, 'Hémoglobine Glyquée (HbA1c)', 'Reflet de l\'équilibre glycémique sur les 3 derniers mois'),
(6, 'CRP (Protéine C-Réactive)', 'Marqueur biologique de l\'inflammation et d\'infection aiguë'),
(7, 'TSH Ultra-Sensible', 'Évaluation de la fonction thyroïdienne'),
(8, 'Troponine I Haute Sensibilité', 'Marqueur de souffrance myocardique aiguë'),
(9, 'Ionogramme Sanguin (Potassium)', 'Dosage des électrolytes sanguins (Na+, K+, Cl-)'),
(10, 'Transaminases (ALAT)', 'Évaluation de la cytolyse hépatique'),
(11, 'Ferritinémie', 'Évaluation des réserves en fer de l\'organisme'),
(12, 'Vitamine D (25-OH)', 'Dosage du statut vitaminique D'),
(13, 'D-Dimères', 'Exclusion de thrombose veineuse profonde ou embolie pulmonaire'),
(14, 'TP / INR', 'Évaluation de la coagulation sanguine'),
(15, 'ECBU (Examen Cytobactériologique des Urines)', 'Recherche d\'infection urinaire et antibiogramme'),
(16, 'Urée Sanguine', 'Évaluation complémentaire de la fonction rénale'),
(17, 'Acide Urique', 'Dépistage d\'hyperuricémie et goutte'),
(18, 'BNP / NT-proBNP', 'Marqueur d\'insuffisance cardiaque'),
(19, 'Bilirubine Totale', 'Exploration hépatobiliaire et ictères'),
(20, 'Gazométrie Artérielle (PaO2)', 'Évaluation des échanges gazeux respiratoires');

INSERT IGNORE INTO `demande_analyse` (`ID_Demande`, `Date_Demande`, `Statut`, `FK_ID_Patient`, `FK_ID_Medecin`) VALUES
(1, '2026-11-28 10:00:00', 'TERMINE', 3, 1),
(2, '2026-12-01 09:00:00', 'TERMINE', 5, 5),
(3, '2026-11-10 09:35:00', 'TERMINE', 8, 1),
(4, '2026-11-10 11:05:00', 'TERMINE', 9, 5),
(5, '2026-11-11 10:10:00', 'TERMINE', 10, 7),
(6, '2026-11-12 11:40:00', 'TERMINE', 11, 13),
(7, '2026-11-15 09:45:00', 'TERMINE', 14, 15),
(8, '2026-11-16 12:05:00', 'TERMINE', 15, 11),
(9, '2026-11-17 15:35:00', 'TERMINE', 16, 6),
(10, '2026-11-19 11:05:00', 'TERMINE', 18, 4),
(11, '2026-11-21 09:40:00', 'TERMINE', 20, 5),
(12, '2026-11-24 10:15:00', 'TERMINE', 23, 11),
(13, '2026-11-26 14:40:00', 'TERMINE', 25, 10),
(14, '2026-11-26 16:40:00', 'TERMINE', 26, 23),
(15, '2026-11-27 15:40:00', 'TERMINE', 28, 7),
(16, '2026-11-30 15:10:00', 'TERMINE', 4, 3),
(17, '2026-12-02 08:30:00', 'TERMINE', 11, 13),
(18, '2026-12-04 11:00:00', 'TERMINE', 30, 21),
(19, '2026-12-05 21:15:00', 'TERMINE', 1, 23),
(20, '2026-12-06 09:30:00', 'TERMINE', 23, 5),
(21, '2026-12-07 08:00:00', 'EN COURS', 8, 24),
(22, '2026-12-08 09:15:00', 'EN COURS', 2, 9),
(23, '2026-12-08 11:00:00', 'EN ATTENTE', 7, 5),
(24, '2026-12-09 08:45:00', 'EN ATTENTE', 12, 21),
(25, '2026-12-09 10:20:00', 'ANNULE', 19, 22);

INSERT IGNORE INTO `resultat_analyse` (`ID_Resultat`, `Valeur`, `Unite`, `Date_Resultat`, `FK_ID_Demande`, `FK_ID_Analyse`) VALUES
(1, '9.8', 'mg/L', '2026-11-28 15:30:00', 1, 3),
(2, '1.85', 'g/L', '2026-11-28 15:30:00', 1, 4),
(3, '4.1', 'mmol/L', '2026-11-28 15:35:00', 1, 9),
(4, '1.28', 'g/L', '2026-12-01 13:00:00', 2, 2),
(5, '7.4', '%', '2026-12-01 13:05:00', 2, 5),
(6, '10.2', 'mg/L', '2026-12-01 13:10:00', 2, 3),
(7, '2.05', 'g/L', '2026-11-10 15:00:00', 3, 4),
(8, '0.96', 'g/L', '2026-11-10 15:05:00', 3, 2),
(9, '34', 'UI/L', '2026-11-10 15:10:00', 3, 10),
(10, '5.8', 'mUI/L', '2026-11-10 16:30:00', 4, 7),
(11, '12.6', 'g/dL', '2026-11-10 16:35:00', 4, 1),
(12, '21', 'ng/mL', '2026-11-10 16:40:00', 4, 12),
(13, '48', 'ng/L', '2026-11-11 12:15:00', 5, 8),
(14, '320', 'pg/mL', '2026-11-11 12:20:00', 5, 18),
(15, '2.18', 'g/L', '2026-11-11 12:25:00', 5, 4),
(16, '11.4', 'g/dL', '2026-11-12 16:00:00', 6, 1),
(17, '0.84', 'g/L', '2026-11-12 16:05:00', 6, 2),
(18, '28', 'ng/mL', '2026-11-12 16:10:00', 6, 11),
(19, '68', 'mg/L', '2026-11-15 13:30:00', 7, 6),
(20, '64', 'mmHg', '2026-11-15 13:35:00', 7, 20),
(21, '13.8', 'g/dL', '2026-11-15 13:40:00', 7, 1),
(22, '9.8', 'g/dL', '2026-11-16 16:30:00', 8, 1),
(23, '9', 'ng/mL', '2026-11-16 16:35:00', 8, 11),
(24, '92', 'mg/L', '2026-11-17 17:15:00', 9, 6),
(25, '15400', '/mm3', '2026-11-17 17:20:00', 9, 1),
(26, '88', '%', '2026-11-17 17:25:00', 9, 14),
(27, '74', 'mg/L', '2026-11-19 14:30:00', 10, 6),
(28, '14200', '/mm3', '2026-11-19 14:35:00', 10, 1),
(29, '16.4', 'mg/L', '2026-11-21 13:30:00', 11, 3),
(30, '0.62', 'g/L', '2026-11-21 13:35:00', 11, 16),
(31, '4.8', 'mmol/L', '2026-11-21 13:40:00', 11, 9),
(32, '1.94', 'g/L', '2026-11-24 14:45:00', 12, 2),
(33, '8.9', '%', '2026-11-24 14:50:00', 12, 5),
(34, '11.2', 'mg/L', '2026-11-26 17:00:00', 13, 1),
(35, '94', '%', '2026-11-26 17:05:00', 13, 14),
(36, '19', 'ng/mL', '2026-11-26 17:10:00', 13, 12),
(37, 'Positif E. coli', 'UFC/mL', '2026-11-27 10:00:00', 14, 15),
(38, '11.5', 'mg/L', '2026-11-26 19:00:00', 14, 3),
(39, '410', 'ng/mL', '2026-11-27 18:15:00', 15, 13),
(40, '1.1', 'INR', '2026-11-27 18:20:00', 15, 14),
(41, '13.2', 'g/dL', '2026-11-30 17:00:00', 16, 1),
(42, 'Négatif', 'UFC/mL', '2026-12-02 15:00:00', 17, 15),
(43, '8.7', 'g/dL', '2026-12-04 13:00:00', 18, 1),
(44, '72', 'mmHg', '2026-12-05 22:30:00', 19, 20),
(45, '1.42', 'g/L', '2026-12-06 13:00:00', 20, 2);

INSERT IGNORE INTO `facture` (`ID_Facture`, `Montant`, `Date_Facture`, `Mode_De_Paiement`, `Statut`, `FK_ID_Patient`, `FK_ID_Hospitalisation`) VALUES
(1, 4250.00, '2026-11-30 10:30:00', 'ASSURANCE', 'PAYE', 3, 1),
(2, 6800.00, '2026-12-01 11:00:00', 'ASSURANCE', 'NON PAYE', 4, 2),
(3, 350.00, '2026-11-29 11:40:00', 'ESPECE', 'PAYE', 2, NULL),
(4, 2900.00, '2026-12-01 14:00:00', 'BANQUE', 'NON PAYE', 5, 3),
(5, 9400.00, '2026-11-15 11:00:00', 'ASSURANCE', 'PAYE', 10, 4),
(6, 7200.00, '2026-11-20 10:30:00', 'ASSURANCE', 'PAYE', 14, 5),
(7, 11500.00, '2026-11-20 15:00:00', 'ASSURANCE', 'PAYE', 16, 6),
(8, 5600.00, '2026-11-23 12:00:00', 'ASSURANCE', 'PAYE', 18, 7),
(9, 4800.00, '2026-11-25 11:00:00', 'ESPECE', 'PAYE', 20, 8),
(10, 5100.00, '2026-11-27 13:00:00', 'ASSURANCE', 'PAYE', 22, 9),
(11, 24500.00, '2026-12-02 10:00:00', 'ASSURANCE', 'NON PAYE', 25, 10),
(12, 2350.00, '2026-11-28 10:00:00', 'BANQUE', 'PAYE', 26, 11),
(13, 8900.00, '2026-12-03 11:00:00', 'ASSURANCE', 'NON PAYE', 28, 12),
(14, 4600.00, '2026-12-05 09:30:00', 'ASSURANCE', 'NON PAYE', 11, 13),
(15, 3850.00, '2026-12-06 14:00:00', 'CHEQUE', 'NON PAYE', 2, 14),
(16, 7400.00, '2026-12-07 10:00:00', 'ASSURANCE', 'NON PAYE', 30, 15),
(17, 4100.00, '2026-12-08 09:00:00', 'BANQUE', 'NON PAYE', 1, 16),
(18, 3200.00, '2026-12-08 15:00:00', 'ASSURANCE', 'NON PAYE', 23, 17),
(19, 2750.00, '2026-12-09 09:00:00', 'ESPECE', 'NON PAYE', 8, 18),
(20, 520.00, '2026-11-10 10:00:00', 'BANQUE', 'PAYE', 8, NULL),
(21, 680.00, '2026-11-10 11:30:00', 'ASSURANCE', 'PAYE', 9, NULL),
(22, 650.00, '2026-11-12 12:00:00', 'ASSURANCE', 'PAYE', 11, NULL),
(23, 400.00, '2026-11-13 15:00:00', 'ESPECE', 'PAYE', 12, NULL),
(24, 380.00, '2026-11-14 11:00:00', 'BANQUE', 'PAYE', 13, NULL),
(25, 590.00, '2026-11-16 12:30:00', 'ESPECE', 'PAYE', 15, NULL),
(26, 450.00, '2026-11-18 10:30:00', 'ASSURANCE', 'PAYE', 17, NULL),
(27, 350.00, '2026-11-20 15:30:00', 'ESPECE', 'PAYE', 19, NULL),
(28, 480.00, '2026-11-22 12:00:00', 'ASSURANCE', 'PAYE', 21, NULL),
(29, 750.00, '2026-11-25 12:00:00', 'BANQUE', 'PAYE', 24, NULL),
(30, 420.00, '2026-11-28 12:30:00', 'ESPECE', 'PAYE', 29, NULL);

INSERT IGNORE INTO `paiement` (`ID_Paiement`, `Date_Paiement`, `Montant`, `Mode_Paiement`, `FK_ID_Facture`) VALUES
(1, '2026-11-30 10:35:00', 4250.00, 'ASSURANCE', 1),
(2, '2026-11-29 11:45:00', 350.00, 'ESPECE', 3),
(3, '2026-12-01 11:15:00', 2000.00, 'CARTE', 2),
(4, '2026-12-01 14:20:00', 1000.00, 'BANQUE', 4),
(5, '2026-11-15 11:10:00', 7520.00, 'ASSURANCE', 5),
(6, '2026-11-15 11:15:00', 1880.00, 'CARTE', 5),
(7, '2026-11-20 10:40:00', 5760.00, 'ASSURANCE', 6),
(8, '2026-11-20 10:45:00', 1440.00, 'ESPECE', 6),
(9, '2026-11-20 15:15:00', 9200.00, 'ASSURANCE', 7),
(10, '2026-11-20 15:20:00', 2300.00, 'BANQUE', 7),
(11, '2026-11-23 12:10:00', 4480.00, 'ASSURANCE', 8),
(12, '2026-11-23 12:15:00', 1120.00, 'CARTE', 8),
(13, '2026-11-25 11:10:00', 4800.00, 'ESPECE', 9),
(14, '2026-11-27 13:15:00', 4080.00, 'ASSURANCE', 10),
(15, '2026-11-27 13:20:00', 1020.00, 'ESPECE', 10),
(16, '2026-12-02 10:30:00', 5000.00, 'CHEQUE', 11),
(17, '2026-11-28 10:15:00', 2350.00, 'BANQUE', 12),
(18, '2026-12-03 11:30:00', 2500.00, 'CARTE', 13),
(19, '2026-12-05 10:00:00', 1500.00, 'ESPECE', 14),
(20, '2026-12-06 14:30:00', 1000.00, 'CHEQUE', 15),
(21, '2026-12-07 10:30:00', 2000.00, 'CARTE', 16),
(22, '2026-11-10 10:05:00', 520.00, 'BANQUE', 20),
(23, '2026-11-10 11:35:00', 680.00, 'ASSURANCE', 21),
(24, '2026-11-12 12:10:00', 650.00, 'ASSURANCE', 22),
(25, '2026-11-13 15:05:00', 400.00, 'ESPECE', 23),
(26, '2026-11-14 11:05:00', 380.00, 'CARTE', 24),
(27, '2026-11-16 12:35:00', 590.00, 'ESPECE', 25),
(28, '2026-11-18 10:35:00', 450.00, 'ASSURANCE', 26),
(29, '2026-11-20 15:35:00', 350.00, 'ESPECE', 27),
(30, '2026-11-22 12:05:00', 480.00, 'ASSURANCE', 28),
(31, '2026-11-25 12:05:00', 750.00, 'BANQUE', 29),
(32, '2026-11-28 12:35:00', 420.00, 'ESPECE', 30);

UPDATE `medecin` SET `FK_ID_Service` = `FK_ID_Specialite` WHERE `FK_ID_Service` IS NULL;
UPDATE `consultation` `c` JOIN `rendez_vous` `r` ON `c`.`FK_ID_RDV` = `r`.`ID_RDV` SET `c`.`FK_ID_Patient` = `r`.`FK_ID_Patient`, `c`.`FK_ID_Medecin` = `r`.`FK_ID_Medecin` WHERE `c`.`FK_ID_Patient` IS NULL OR `c`.`FK_ID_Medecin` IS NULL;
UPDATE `hospitalisation` SET `FK_ID_Lit` = `ID_Hospitalisation` WHERE `ID_Hospitalisation` IN (1,2,3) AND `FK_ID_Lit` IS NULL;
UPDATE `infirmier` SET `FK_ID_Service` = CASE `ID_Infirmier` WHEN 1 THEN 1 WHEN 2 THEN 6 WHEN 3 THEN 4 WHEN 4 THEN 3 WHEN 5 THEN 5 ELSE `FK_ID_Service` END WHERE `FK_ID_Service` IS NULL;

SET FOREIGN_KEY_CHECKS = 1;
COMMIT;
-- ============================================================================
-- KARDIá / CHU Atlas Santé — Migration RBAC, Authentification Dynamique & Clinique
-- Compatible avec la base existante `hopital` (MySQL 8 / MariaDB 10.4+ / XAMPP)
-- Sûr et idempotent : NE DÉTRUIT AUCUNE DONNÉE EXISTANTE.
-- ============================================================================

USE `hopital`;

-- ----------------------------------------------------------------------------
-- 1. Table `Utilisateur` : Comptes du personnel avec mots de passe dynamiques
--    Les mots de passe ne sont JAMAIS stockés en clair : uniquement un hash
--    bcrypt/password_hash() mis à jour dynamiquement à chaque création,
--    changement ou réinitialisation.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Utilisateur` (
    `ID_Utilisateur`        INT AUTO_INCREMENT PRIMARY KEY,
    `Username`              VARCHAR(60) NOT NULL UNIQUE,
    `Email`                 VARCHAR(120) NULL UNIQUE,
    `Nom_Complet`           VARCHAR(120) NOT NULL,
    `Password_Hash`         VARCHAR(255) NOT NULL,
    `Role`                  ENUM('SUPER_ADMIN', 'ADMIN', 'MEDECIN', 'INFIRMIER') NOT NULL,
    `Statut`                ENUM('ACTIF', 'INACTIF', 'SUSPENDU') NOT NULL DEFAULT 'ACTIF',
    `Must_Change_Password`  TINYINT(1) NOT NULL DEFAULT 1,
    `Session_Version`       INT NOT NULL DEFAULT 1,
    `Failed_Attempts`       INT NOT NULL DEFAULT 0,
    `Locked_Until`          DATETIME NULL,
    `FK_ID_Medecin`         INT NULL UNIQUE,
    `FK_ID_Infirmier`       INT NULL UNIQUE,
    `Last_Login`            DATETIME NULL,
    `Password_Updated_At`   DATETIME NULL,
    `Created_By`            INT NULL,
    `Created_At`            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `Updated_At`            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_user_medecin`
        FOREIGN KEY (`FK_ID_Medecin`) REFERENCES `Medecin`(`ID_Medecin`) ON DELETE SET NULL,
    CONSTRAINT `fk_user_infirmier`
        FOREIGN KEY (`FK_ID_Infirmier`) REFERENCES `Infirmier`(`ID_Infirmier`) ON DELETE SET NULL,
    CONSTRAINT `fk_user_creator`
        FOREIGN KEY (`Created_By`) REFERENCES `Utilisateur`(`ID_Utilisateur`) ON DELETE SET NULL,
    INDEX `idx_user_role_statut` (`Role`, `Statut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Table `Password_Reset_Token` : Liens dynamiques d'activation / reset
--    Utilisée par les Administrateurs et Super Administrateurs pour émettre
--    des procédures de réinitialisation sécurisées sans connaître le mot de passe.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Password_Reset_Token` (
    `ID_Token`          INT AUTO_INCREMENT PRIMARY KEY,
    `FK_ID_Utilisateur` INT NOT NULL,
    `Token_Hash`        CHAR(64) NOT NULL UNIQUE,
    `Purpose`           ENUM('INVITE', 'RESET') NOT NULL DEFAULT 'RESET',
    `Requested_By`      INT NULL,
    `Status`            ENUM('PENDING', 'USED', 'REVOKED', 'EXPIRED') NOT NULL DEFAULT 'PENDING',
    `Expires_At`        DATETIME NOT NULL,
    `Used_At`           DATETIME NULL,
    `Created_At`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_prt_user`
        FOREIGN KEY (`FK_ID_Utilisateur`) REFERENCES `Utilisateur`(`ID_Utilisateur`) ON DELETE CASCADE,
    CONSTRAINT `fk_prt_requester`
        FOREIGN KEY (`Requested_By`) REFERENCES `Utilisateur`(`ID_Utilisateur`) ON DELETE SET NULL,
    INDEX `idx_prt_user_status` (`FK_ID_Utilisateur`, `Status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Table `Password_History` : Historique dynamique des rotations de mots de passe
--    Empêche la réutilisation immédiate d'anciens mots de passe et trace la méthode.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Password_History` (
    `ID_History`        INT AUTO_INCREMENT PRIMARY KEY,
    `FK_ID_Utilisateur` INT NOT NULL,
    `Password_Hash`     VARCHAR(255) NOT NULL,
    `Set_Method`        ENUM('INITIAL_SEED', 'SUPER_ADMIN_TEMP', 'USER_SELF_CHANGE', 'RESET_TOKEN') NOT NULL,
    `Changed_By`        INT NULL,
    `Created_At`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_ph_user`
        FOREIGN KEY (`FK_ID_Utilisateur`) REFERENCES `Utilisateur`(`ID_Utilisateur`) ON DELETE CASCADE,
    CONSTRAINT `fk_ph_actor`
        FOREIGN KEY (`Changed_By`) REFERENCES `Utilisateur`(`ID_Utilisateur`) ON DELETE SET NULL,
    INDEX `idx_ph_user_date` (`FK_ID_Utilisateur`, `Created_At`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Table `System_Security_Settings` : Politique de sécurité (Super Admin uniquement)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `System_Security_Settings` (
    `Setting_Key`   VARCHAR(60) PRIMARY KEY,
    `Setting_Value` VARCHAR(255) NOT NULL,
    `Description`   VARCHAR(255) NULL,
    `Updated_By`    INT NULL,
    `Updated_At`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_sec_updater`
        FOREIGN KEY (`Updated_By`) REFERENCES `Utilisateur`(`ID_Utilisateur`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `System_Security_Settings` (`Setting_Key`, `Setting_Value`, `Description`) VALUES
('min_password_length',       '8',  'Longueur minimale requise pour les mots de passe utilisateurs'),
('reset_token_ttl_hours',     '24', 'Durée de validité (en heures) des liens de réinitialisation'),
('session_timeout_minutes',   '60', 'Expiration de session après inactivité (en minutes)'),
('max_login_attempts',        '5',  'Nombre maximal de tentatives de connexion avant verrouillage temporaire'),
('lockout_minutes',           '15', 'Durée du verrouillage temporaire après échecs répétés (en minutes)'),
('require_initial_pw_change', '1',  'Imposer le changement du mot de passe initial à la première connexion (1=Oui, 0=Non)'),
('password_history_depth',    '3',  'Nombre d anciens mots de passe interdits à la réutilisation');

-- ----------------------------------------------------------------------------
-- 5. Table `Patient_Assignment` : Affectation Médecin / Infirmier aux Patients
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Patient_Assignment` (
    `ID_Assignment`     INT AUTO_INCREMENT PRIMARY KEY,
    `FK_ID_Patient`     INT NOT NULL,
    `FK_ID_Medecin`     INT NULL,
    `FK_ID_Infirmier`   INT NULL,
    `Instructions_Soin` TEXT NULL,
    `Statut`            ENUM('ACTIF', 'TERMINE') NOT NULL DEFAULT 'ACTIF',
    `Assigned_By`       INT NULL,
    `Assigned_At`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pa_patient`
        FOREIGN KEY (`FK_ID_Patient`) REFERENCES `Patient`(`ID_Patient`) ON DELETE CASCADE,
    CONSTRAINT `fk_pa_medecin`
        FOREIGN KEY (`FK_ID_Medecin`) REFERENCES `Medecin`(`ID_Medecin`) ON DELETE SET NULL,
    CONSTRAINT `fk_pa_infirmier`
        FOREIGN KEY (`FK_ID_Infirmier`) REFERENCES `Infirmier`(`ID_Infirmier`) ON DELETE SET NULL,
    CONSTRAINT `fk_pa_assigned_by`
        FOREIGN KEY (`Assigned_By`) REFERENCES `Utilisateur`(`ID_Utilisateur`) ON DELETE SET NULL,
    INDEX `idx_pa_med_stat` (`FK_ID_Medecin`, `Statut`),
    INDEX `idx_pa_inf_stat` (`FK_ID_Infirmier`, `Statut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Table `Examen_Medical` : Demandes & Résultats d'Examens (Espace Médecin)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Examen_Medical` (
    `ID_Examen`          INT AUTO_INCREMENT PRIMARY KEY,
    `FK_ID_Patient`      INT NOT NULL,
    `FK_ID_Medecin`      INT NOT NULL,
    `FK_ID_Consultation` INT NULL,
    `Type_Examen`        VARCHAR(120) NOT NULL,
    `Motif`              VARCHAR(255) NULL,
    `Statut`             ENUM('DEMANDE', 'EN COURS', 'TERMINE') NOT NULL DEFAULT 'DEMANDE',
    `Resultat`           TEXT NULL,
    `Date_Demande`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `Date_Resultat`      DATETIME NULL,
    CONSTRAINT `fk_ex_patient`
        FOREIGN KEY (`FK_ID_Patient`) REFERENCES `Patient`(`ID_Patient`) ON DELETE CASCADE,
    CONSTRAINT `fk_ex_medecin`
        FOREIGN KEY (`FK_ID_Medecin`) REFERENCES `Medecin`(`ID_Medecin`) ON DELETE RESTRICT,
    CONSTRAINT `fk_ex_consultation`
        FOREIGN KEY (`FK_ID_Consultation`) REFERENCES `Consultation`(`ID_Consultation`) ON DELETE SET NULL,
    INDEX `idx_ex_med_stat` (`FK_ID_Medecin`, `Statut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Table `Constante_Vitale` : Signes Vitaux & Surveillance (Espace Infirmier)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Constante_Vitale` (
    `ID_Constante`           INT AUTO_INCREMENT PRIMARY KEY,
    `FK_ID_Patient`          INT NOT NULL,
    `FK_ID_Hospitalisation`  INT NULL,
    `FK_ID_Infirmier`        INT NOT NULL,
    `Temperature`            DECIMAL(4,1) NULL,
    `Tension_Arterielle`     VARCHAR(20) NULL,
    `Frequence_Cardiaque`    INT NULL,
    `Saturation_O2`          INT NULL,
    `Frequence_Respiratoire` INT NULL,
    `Statut_Patient`         ENUM('STABLE', 'A SURVEILLER', 'CRITIQUE') NOT NULL DEFAULT 'STABLE',
    `Observation`            TEXT NULL,
    `Date_Mesure`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_cv_patient`
        FOREIGN KEY (`FK_ID_Patient`) REFERENCES `Patient`(`ID_Patient`) ON DELETE CASCADE,
    CONSTRAINT `fk_cv_hosp`
        FOREIGN KEY (`FK_ID_Hospitalisation`) REFERENCES `Hospitalisation`(`ID_Hospitalisation`) ON DELETE SET NULL,
    CONSTRAINT `fk_cv_infirmier`
        FOREIGN KEY (`FK_ID_Infirmier`) REFERENCES `Infirmier`(`ID_Infirmier`) ON DELETE RESTRICT,
    INDEX `idx_cv_patient_date` (`FK_ID_Patient`, `Date_Mesure`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Table `Administration_Medicament` : Suivi d'administration (Infirmier)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Administration_Medicament` (
    `ID_Administration`   INT AUTO_INCREMENT PRIMARY KEY,
    `FK_ID_Prescription`  INT NOT NULL,
    `FK_ID_Patient`       INT NOT NULL,
    `FK_ID_Infirmier`     INT NOT NULL,
    `Dose_Administree`    VARCHAR(100) NOT NULL,
    `Statut`              ENUM('ADMINISTRE', 'REPORTE', 'REFUSE') NOT NULL DEFAULT 'ADMINISTRE',
    `Note`                VARCHAR(255) NULL,
    `Date_Administration` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_am_presc`
        FOREIGN KEY (`FK_ID_Prescription`) REFERENCES `Prescription`(`ID_Prescription`) ON DELETE CASCADE,
    CONSTRAINT `fk_am_patient`
        FOREIGN KEY (`FK_ID_Patient`) REFERENCES `Patient`(`ID_Patient`) ON DELETE CASCADE,
    CONSTRAINT `fk_am_infirmier`
        FOREIGN KEY (`FK_ID_Infirmier`) REFERENCES `Infirmier`(`ID_Infirmier`) ON DELETE RESTRICT,
    INDEX `idx_am_patient_date` (`FK_ID_Patient`, `Date_Administration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Table `Garde_Infirmier` : Planning des Gardes et Postes Infirmiers
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Garde_Infirmier` (
    `ID_Garde`        INT AUTO_INCREMENT PRIMARY KEY,
    `FK_ID_Infirmier` INT NOT NULL,
    `Service`         VARCHAR(100) NOT NULL,
    `Date_Garde`      DATE NOT NULL,
    `Creneau`         ENUM('MATIN (07h-15h)', 'SOIR (15h-23h)', 'NUIT (23h-07h)') NOT NULL,
    `Statut`          ENUM('PLANIFIEE', 'EN COURS', 'TERMINEE') NOT NULL DEFAULT 'PLANIFIEE',
    `Notes`           VARCHAR(255) NULL,
    CONSTRAINT `fk_gi_infirmier`
        FOREIGN KEY (`FK_ID_Infirmier`) REFERENCES `Infirmier`(`ID_Infirmier`) ON DELETE CASCADE,
    INDEX `idx_gi_inf_date` (`FK_ID_Infirmier`, `Date_Garde`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. Table `Audit_Log` : Journal d'audit des actions sensibles
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Audit_Log` (
    `ID_Audit`          INT AUTO_INCREMENT PRIMARY KEY,
    `FK_ID_Utilisateur` INT NULL,
    `Actor_Username`    VARCHAR(60) NULL,
    `Actor_Role`        VARCHAR(20) NULL,
    `Action`            VARCHAR(80) NOT NULL,
    `Target_Type`       VARCHAR(50) NULL,
    `Target_ID`         INT NULL,
    `Details`           TEXT NULL,
    `IP_Address`        VARCHAR(45) NULL,
    `Created_At`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_audit_user`
        FOREIGN KEY (`FK_ID_Utilisateur`) REFERENCES `Utilisateur`(`ID_Utilisateur`) ON DELETE SET NULL,
    INDEX `idx_audit_date` (`Created_At`),
    INDEX `idx_audit_action` (`Action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. Table `Notification` : Alertes et Notifications internes par utilisateur
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Notification` (
    `ID_Notification`   INT AUTO_INCREMENT PRIMARY KEY,
    `FK_ID_Utilisateur` INT NOT NULL,
    `Titre`             VARCHAR(120) NOT NULL,
    `Message`           TEXT NOT NULL,
    `Niveau`            ENUM('INFO', 'ALERTE', 'URGENT') NOT NULL DEFAULT 'INFO',
    `Is_Read`           TINYINT(1) NOT NULL DEFAULT 0,
    `Created_At`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_notif_user`
        FOREIGN KEY (`FK_ID_Utilisateur`) REFERENCES `Utilisateur`(`ID_Utilisateur`) ON DELETE CASCADE,
    INDEX `idx_notif_user_read` (`FK_ID_Utilisateur`, `Is_Read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. Initialisation sécurisée du Super Administrateur unique
--     (Hash bcrypt salé uniquement — aucun mot de passe en clair stocké.
--      Must_Change_Password = 1 impose le renouvellement après la 1re connexion.)
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `Utilisateur`
    (`Username`, `Email`, `Nom_Complet`, `Password_Hash`, `Role`, `Statut`, `Must_Change_Password`, `Password_Updated_At`)
VALUES
    ('superadmin', 'superadmin@atlas-sante.ma', 'Super Administrateur SIH',
     '$2y$10$Hfob6dOcB6y7XScLUnKa8uGa2GGDSr0xFe8.UK7ywqPzO/18B8QCK',
     'SUPER_ADMIN', 'ACTIF', 1, NOW());

INSERT INTO `Password_History` (`FK_ID_Utilisateur`, `Password_Hash`, `Set_Method`)
SELECT u.ID_Utilisateur, u.Password_Hash, 'INITIAL_SEED'
FROM `Utilisateur` u
WHERE u.Username = 'superadmin'
  AND NOT EXISTS (
      SELECT 1 FROM `Password_History` ph WHERE ph.FK_ID_Utilisateur = u.ID_Utilisateur
  );
