-- ============================================================================
-- KARDIà - CENTRE HOSPITALIER — Migration V2 (Portail Patient, Triage Clinique,
-- Disponibilités Médecins, Documents Privés, Emails Automatisés, Avis & Références)
-- Idempotent & Non Destructif — Compatible MySQL 8.0+ / MariaDB 10.4+ (XAMPP)
-- Prérequis : base `hopital` + `migration_rbac_auth.sql` déjà importés.
-- ============================================================================

USE `hopital`;

-- 1. Mettre à jour le domaine email du personnel existant vers @kardia-ho.ma
UPDATE `Utilisateur`
SET `Email` = 'superadmin@kardia-ho.ma', `Nom_Complet` = 'Super Administrateur KARDIà'
WHERE `Username` = 'superadmin' AND (`Email` LIKE '%@atlas-sante.ma' OR `Email` LIKE '%@chu-atlas.ma' OR `Email` IS NULL);

UPDATE `Utilisateur`
SET `Email` = REPLACE(REPLACE(`Email`, '@chu-atlas.ma', '@kardia-ho.ma'), '@atlas-sante.ma', '@kardia-ho.ma')
WHERE `Email` LIKE '%@chu-atlas.ma' OR `Email` LIKE '%@atlas-sante.ma';

UPDATE `Medecin`
SET `Email` = REPLACE(REPLACE(`Email`, '@chu-atlas.ma', '@kardia-ho.ma'), '@atlas-sante.ma', '@kardia-ho.ma')
WHERE `Email` LIKE '%@chu-atlas.ma' OR `Email` LIKE '%@atlas-sante.ma';

-- 2. Étendre le rôle Utilisateur pour inclure PATIENT + lien 1:1 vers Patient
ALTER TABLE `Utilisateur`
    MODIFY COLUMN `Role` ENUM('SUPER_ADMIN', 'ADMIN', 'MEDECIN', 'INFIRMIER', 'PATIENT') NOT NULL;

SET @col_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Utilisateur' AND COLUMN_NAME = 'FK_ID_Patient'
);
SET @sql_stmt := IF(@col_exists = 0,
    'ALTER TABLE `Utilisateur` ADD COLUMN `FK_ID_Patient` INT NULL UNIQUE AFTER `FK_ID_Infirmier`, ADD CONSTRAINT `fk_user_patient` FOREIGN KEY (`FK_ID_Patient`) REFERENCES `Patient`(`ID_Patient`) ON DELETE SET NULL',
    'SELECT 1');
PREPARE s1 FROM @sql_stmt; EXECUTE s1; DEALLOCATE PREPARE s1;

-- 3. Ajouter Email sur Patient (pour notifications automatiques & rappels)
SET @col_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Patient' AND COLUMN_NAME = 'Email'
);
SET @sql_stmt := IF(@col_exists = 0,
    'ALTER TABLE `Patient` ADD COLUMN `Email` VARCHAR(120) NULL AFTER `Telephone`, ADD INDEX `idx_patient_email` (`Email`)',
    'SELECT 1');
PREPARE s2 FROM @sql_stmt; EXECUTE s2; DEALLOCATE PREPARE s2;

-- 4. Étendre Rendez_Vous (Référence, Statuts enrichis compatibles, Triage clinique, Reprogrammation)
ALTER TABLE `Rendez_Vous`
    MODIFY COLUMN `Statut` ENUM(
        'EN ATTENTE', 'EN REVISION', 'ATTENTE DOCUMENTS',
        'CONFIRME', 'REPROGRAMMATION', 'ACHEVE', 'ANNULE', 'REFUSE'
    ) NOT NULL DEFAULT 'EN ATTENTE';

SET @col_exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Rendez_Vous' AND COLUMN_NAME = 'Reference_Code');
SET @sql_stmt := IF(@col_exists = 0,
    'ALTER TABLE `Rendez_Vous`
     ADD COLUMN `Reference_Code` VARCHAR(32) NULL UNIQUE AFTER `ID_RDV`,
     ADD COLUMN `Clinical_Priority` ENUM(''URGENCE'',''URGENT'',''ELEVEE'',''NORMALE'',''ROUTINE'') NOT NULL DEFAULT ''NORMALE'' AFTER `Statut`,
     ADD COLUMN `Priority_Updated_By` INT NULL AFTER `Clinical_Priority`,
     ADD COLUMN `Priority_Updated_At` DATETIME NULL AFTER `Priority_Updated_By`,
     ADD COLUMN `Proposed_Date_Heure` DATETIME NULL AFTER `Priority_Updated_At`,
     ADD COLUMN `Reschedule_Token_Hash` CHAR(64) NULL AFTER `Proposed_Date_Heure`,
     ADD COLUMN `Reschedule_Note` VARCHAR(255) NULL AFTER `Reschedule_Token_Hash`,
     ADD COLUMN `Completed_At` DATETIME NULL AFTER `Reschedule_Note`,
     ADD INDEX `idx_rdv_priority_statut` (`Clinical_Priority`, `Statut`)',
    'SELECT 1');
PREPARE s3 FROM @sql_stmt; EXECUTE s3; DEALLOCATE PREPARE s3;

-- Générer des références pour les RDV existants
UPDATE `Rendez_Vous`
SET `Reference_Code` = CONCAT('KRD-', YEAR(Date_Heure), '-', LPAD(ID_RDV, 5, '0'))
WHERE `Reference_Code` IS NULL;

-- 5. Table Appointment_Intake : Formulaire clinique pré-consultation (1:1 avec Rendez_Vous)
CREATE TABLE IF NOT EXISTS `Appointment_Intake` (
    `ID_Intake`                 INT AUTO_INCREMENT PRIMARY KEY,
    `FK_ID_RDV`                 INT NOT NULL UNIQUE,
    `Reason_Type`               ENUM('PREMIERE_CONSULTATION','SUIVI','SECOND_AVIS','BILAN') NOT NULL DEFAULT 'PREMIERE_CONSULTATION',
    `Symptoms_Description`      TEXT NULL,
    `Symptom_Onset_Date`        DATE NULL,
    `Symptom_Duration`          VARCHAR(80) NULL,
    `Symptoms_Worsening`        ENUM('OUI','NON','INCONNU') NOT NULL DEFAULT 'NON',
    `Existing_Diagnosis`        ENUM('OUI','NON','EN_INVESTIGATION','INCERTAIN') NOT NULL DEFAULT 'NON',
    `Rare_Disease_Diagnosed`    ENUM('OUI','NON','INCERTAIN') NOT NULL DEFAULT 'NON',
    `Chronic_Condition`         ENUM('OUI','NON','INCERTAIN') NOT NULL DEFAULT 'NON',
    `Previous_Treatment_Plan`   ENUM('OUI','NON') NOT NULL DEFAULT 'NON',
    `Currently_Under_Treatment` ENUM('OUI','NON') NOT NULL DEFAULT 'NON',
    `Clinician_Told_Notes`      TEXT NULL,
    `Medical_History_Notes`     TEXT NULL,
    `Patient_Urgency`           ENUM('ROUTINE','PREOCCUPANT','AGGRAVATION','RAPIDE') NOT NULL DEFAULT 'ROUTINE',
    `Additional_Comments`       TEXT NULL,
    `Created_At`                TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_intake_rdv`
        FOREIGN KEY (`FK_ID_RDV`) REFERENCES `Rendez_Vous`(`ID_RDV`) ON DELETE CASCADE,
    INDEX `idx_intake_flags` (`Rare_Disease_Diagnosed`, `Chronic_Condition`, `Existing_Diagnosis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Table Doctor_Schedule : Disponibilités réelles des médecins
CREATE TABLE IF NOT EXISTS `Doctor_Schedule` (
    `ID_Schedule`   INT AUTO_INCREMENT PRIMARY KEY,
    `FK_ID_Medecin` INT NOT NULL,
    `Day_Of_Week`   TINYINT NOT NULL COMMENT '1=Lundi .. 7=Dimanche',
    `Start_Time`    TIME NOT NULL,
    `End_Time`      TIME NOT NULL,
    `Slot_Minutes`  SMALLINT NOT NULL DEFAULT 30,
    `Is_Active`     TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT `fk_sched_medecin`
        FOREIGN KEY (`FK_ID_Medecin`) REFERENCES `Medecin`(`ID_Medecin`) ON DELETE CASCADE,
    UNIQUE KEY `uq_doc_day_start` (`FK_ID_Medecin`, `Day_Of_Week`, `Start_Time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Initialiser des horaires par défaut (Lun–Ven, 09h00–17h00, créneaux de 30 min) pour chaque médecin actif sans planning
INSERT IGNORE INTO `Doctor_Schedule` (`FK_ID_Medecin`, `Day_Of_Week`, `Start_Time`, `End_Time`, `Slot_Minutes`, `Is_Active`)
SELECT m.ID_Medecin, d.dow, '09:00:00', '17:00:00', 30, 1
FROM `Medecin` m
CROSS JOIN (SELECT 1 AS dow UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5) d
WHERE m.Affectation = 'Active'
  AND NOT EXISTS (SELECT 1 FROM `Doctor_Schedule` ds WHERE ds.FK_ID_Medecin = m.ID_Medecin);

-- 7. Table Medical_Document : Métadonnées sécurisées des documents médicaux privés
CREATE TABLE IF NOT EXISTS `Medical_Document` (
    `ID_Document`       INT AUTO_INCREMENT PRIMARY KEY,
    `FK_ID_Patient`     INT NOT NULL,
    `FK_ID_RDV`         INT NULL,
    `Category`          VARCHAR(80) NOT NULL,
    `Original_Filename` VARCHAR(255) NOT NULL,
    `Storage_Key`       VARCHAR(120) NOT NULL UNIQUE,
    `Mime_Type`         VARCHAR(100) NOT NULL,
    `File_Size`         INT NOT NULL,
    `Is_Encrypted`      TINYINT(1) NOT NULL DEFAULT 0,
    `Uploaded_By`       INT NULL,
    `Uploaded_At`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_doc_patient`
        FOREIGN KEY (`FK_ID_Patient`) REFERENCES `Patient`(`ID_Patient`) ON DELETE CASCADE,
    CONSTRAINT `fk_doc_rdv`
        FOREIGN KEY (`FK_ID_RDV`) REFERENCES `Rendez_Vous`(`ID_RDV`) ON DELETE SET NULL,
    CONSTRAINT `fk_doc_uploader`
        FOREIGN KEY (`Uploaded_By`) REFERENCES `Utilisateur`(`ID_Utilisateur`) ON DELETE SET NULL,
    INDEX `idx_doc_patient_rdv` (`FK_ID_Patient`, `FK_ID_RDV`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Table Email_Notification_Log : File d'attente, idempotence & suivi d'envoi
CREATE TABLE IF NOT EXISTS `Email_Notification_Log` (
    `ID_Log`              INT AUTO_INCREMENT PRIMARY KEY,
    `Notification_Type`   VARCHAR(40) NOT NULL,
    `Recipient_Email`     VARCHAR(150) NOT NULL,
    `FK_ID_Patient`       INT NULL,
    `FK_ID_RDV`           INT NULL,
    `Subject`             VARCHAR(200) NOT NULL,
    `Body_HTML`           MEDIUMTEXT NOT NULL,
    `Status`              ENUM('QUEUED','ACCEPTED_BY_PROVIDER','DELIVERED','BOUNCED','FAILED') NOT NULL DEFAULT 'QUEUED',
    `Provider_Message_ID` VARCHAR(160) NULL,
    `Idempotency_Key`     VARCHAR(120) NOT NULL UNIQUE,
    `Retry_Count`         TINYINT NOT NULL DEFAULT 0,
    `Scheduled_For`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `Sent_At`             DATETIME NULL,
    `Failure_Reason`      TEXT NULL,
    `Created_At`          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_eml_patient`
        FOREIGN KEY (`FK_ID_Patient`) REFERENCES `Patient`(`ID_Patient`) ON DELETE SET NULL,
    CONSTRAINT `fk_eml_rdv`
        FOREIGN KEY (`FK_ID_RDV`) REFERENCES `Rendez_Vous`(`ID_RDV`) ON DELETE SET NULL,
    INDEX `idx_eml_status_sched` (`Status`, `Scheduled_For`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Table Patient_Review : Avis patients post-consultation (1 avis / RDV achevé)
CREATE TABLE IF NOT EXISTS `Patient_Review` (
    `ID_Review`            INT AUTO_INCREMENT PRIMARY KEY,
    `FK_ID_RDV`            INT NOT NULL UNIQUE,
    `FK_ID_Patient`        INT NOT NULL,
    `FK_ID_Medecin`        INT NOT NULL,
    `FK_ID_Specialite`     INT NOT NULL,
    `Token_Hash`           CHAR(64) NOT NULL UNIQUE,
    `Token_Expires_At`     DATETIME NOT NULL,
    `Invite_Scheduled_At`  DATETIME NOT NULL,
    `Overall_Rating`       TINYINT NULL,
    `Rating_Booking`       TINYINT NULL,
    `Rating_Wait`          TINYINT NULL,
    `Rating_Staff`         TINYINT NULL,
    `Rating_Communication` TINYINT NULL,
    `Rating_Experience`    TINYINT NULL,
    `Went_Well`            TEXT NULL,
    `To_Improve`           TEXT NULL,
    `Comments`             TEXT NULL,
    `Would_Recommend`      ENUM('OUI','NON') NULL,
    `Public_Consent`       TINYINT(1) NOT NULL DEFAULT 0,
    `Moderation_Status`    ENUM('PENDING_SUBMISSION','SUBMITTED','APPROVED_PUBLIC','HIDDEN') NOT NULL DEFAULT 'PENDING_SUBMISSION',
    `Submitted_At`         DATETIME NULL,
    `Created_At`           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_rev_rdv`
        FOREIGN KEY (`FK_ID_RDV`) REFERENCES `Rendez_Vous`(`ID_RDV`) ON DELETE CASCADE,
    CONSTRAINT `fk_rev_patient`
        FOREIGN KEY (`FK_ID_Patient`) REFERENCES `Patient`(`ID_Patient`) ON DELETE CASCADE,
    CONSTRAINT `fk_rev_medecin`
        FOREIGN KEY (`FK_ID_Medecin`) REFERENCES `Medecin`(`ID_Medecin`) ON DELETE CASCADE,
    CONSTRAINT `fk_rev_spec`
        FOREIGN KEY (`FK_ID_Specialite`) REFERENCES `Specialite`(`ID_Specialite`) ON DELETE CASCADE,
    INDEX `idx_rev_mod_date` (`Moderation_Status`, `Submitted_At`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Table Referral : Orientations inter-spécialités médecin -> médecin
CREATE TABLE IF NOT EXISTS `Referral` (
    `ID_Referral`      INT AUTO_INCREMENT PRIMARY KEY,
    `FK_ID_Patient`    INT NOT NULL,
    `From_Medecin_ID`  INT NOT NULL,
    `To_Medecin_ID`    INT NOT NULL,
    `FK_ID_Specialite` INT NOT NULL,
    `Urgency`          ENUM('URGENT','ELEVEE','NORMALE') NOT NULL DEFAULT 'NORMALE',
    `Reason`           TEXT NOT NULL,
    `Status`           ENUM('ENVOYEE','ACCEPTEE','TERMINEE') NOT NULL DEFAULT 'ENVOYEE',
    `Created_At`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_ref_patient` FOREIGN KEY (`FK_ID_Patient`) REFERENCES `Patient`(`ID_Patient`) ON DELETE CASCADE,
    CONSTRAINT `fk_ref_from`    FOREIGN KEY (`From_Medecin_ID`) REFERENCES `Medecin`(`ID_Medecin`) ON DELETE CASCADE,
    CONSTRAINT `fk_ref_to`      FOREIGN KEY (`To_Medecin_ID`) REFERENCES `Medecin`(`ID_Medecin`) ON DELETE CASCADE,
    CONSTRAINT `fk_ref_spec`    FOREIGN KEY (`FK_ID_Specialite`) REFERENCES `Specialite`(`ID_Specialite`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Table Chat_Usage_Log : Télémétrie et anti-abus Chatbot Gemini (aucune donnée clinique stockée)
CREATE TABLE IF NOT EXISTS `Chat_Usage_Log` (
    `ID_Chat_Log`       INT AUTO_INCREMENT PRIMARY KEY,
    `FK_ID_Utilisateur` INT NULL,
    `Role`              VARCHAR(20) NOT NULL DEFAULT 'GUEST',
    `IP_Address`        VARCHAR(45) NOT NULL,
    `Status`            ENUM('OK','FALLBACK','RATE_LIMITED','SAFETY_REDIRECT','ERROR') NOT NULL DEFAULT 'OK',
    `Latency_Ms`        INT NULL,
    `Created_At`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_chat_ip_time` (`IP_Address`, `Created_At`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Nouveaux paramètres d'automatisation (Super Administrateur)
INSERT IGNORE INTO `System_Security_Settings` (`Setting_Key`, `Setting_Value`, `Description`) VALUES
('review_invite_delay_hours', '3', 'Délai (en heures) après achèvement d un RDV avant envoi du lien d avis patient'),
('reminder_48h_enabled',      '1', 'Activer les rappels automatiques 48h avant rendez-vous confirmé (1=Oui, 0=Non)'),
('reminder_24h_enabled',      '1', 'Activer les rappels automatiques 24h avant rendez-vous confirmé (1=Oui, 0=Non)');
