-- ============================================================================
-- CH KARDIà — Migration Unifiée (Admin + Médecin + Infirmier + Patient)
-- Idempotente et non destructive — Compatible MySQL 8.0+ / MariaDB 10.4+ (XAMPP)
-- Prérequis : importer `hopital_enhanced.sql` puis `migration_v2_kardia_pro.sql`
-- ============================================================================

USE `hopital`;

-- 1. Colonnes d'authentification pour les modules patient/, infirmier/, medecin/
SET @c := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) = 'patient' AND LOWER(COLUMN_NAME) = 'email');
SET @sql := IF(@c = 0, 'ALTER TABLE `patient` ADD COLUMN `Email` VARCHAR(120) NULL AFTER `Telephone`', 'SELECT 1');
PREPARE s1 FROM @sql; EXECUTE s1; DEALLOCATE PREPARE s1;

SET @c := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) = 'patient' AND LOWER(COLUMN_NAME) = 'mot_de_passe');
SET @sql := IF(@c = 0, 'ALTER TABLE `patient` ADD COLUMN `Mot_De_Passe` VARCHAR(255) NULL AFTER `Email`', 'SELECT 1');
PREPARE s2 FROM @sql; EXECUTE s2; DEALLOCATE PREPARE s2;

SET @c := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) = 'infirmier' AND LOWER(COLUMN_NAME) = 'mot_de_passe');
SET @sql := IF(@c = 0, 'ALTER TABLE `infirmier` ADD COLUMN `Mot_De_Passe` VARCHAR(255) NULL AFTER `Email`', 'SELECT 1');
PREPARE s3 FROM @sql; EXECUTE s3; DEALLOCATE PREPARE s3;

SET @c := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) = 'medecin' AND LOWER(COLUMN_NAME) = 'mot_de_passe');
SET @sql := IF(@c = 0, 'ALTER TABLE `medecin` ADD COLUMN `Mot_De_Passe` VARCHAR(255) NULL AFTER `Email`', 'SELECT 1');
PREPARE s4 FROM @sql; EXECUTE s4; DEALLOCATE PREPARE s4;

-- 2. Table `ordonnances` utilisée par medecin/consultation.php et medecin/imprimer.php
CREATE TABLE IF NOT EXISTS `ordonnances` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `consultation_id` INT NOT NULL,
    `medicaments` TEXT NOT NULL,
    `instructions` TEXT NULL,
    CONSTRAINT `fk_ordo_consult` FOREIGN KEY (`consultation_id`) REFERENCES `consultation`(`ID_Consultation`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Mise à jour de `vue_patients_avec_age` pour inclure la colonne `Email`
CREATE OR REPLACE VIEW `vue_patients_avec_age` AS
SELECT p.ID_Patient, p.Nom, p.Prenom, p.Sexe, p.Adresse, p.Date_Naissance,
       p.Telephone, p.Email, p.Type_Assurance, p.Numero_Assurance, p.Type_Travail,
       TIMESTAMPDIFF(YEAR, p.Date_Naissance, CURDATE()) AS Age
FROM `patient` AS p;

-- 4. Normalisation des domaines email (@kardia-ho.ma) et mots de passe initiaux (password) si vides
UPDATE `medecin`
SET `Email` = REPLACE(REPLACE(`Email`, '@chu-atlas.ma', '@kardia-ho.ma'), '@atlas-sante.ma', '@kardia-ho.ma')
WHERE `Email` LIKE '%@chu-atlas.ma' OR `Email` LIKE '%@atlas-sante.ma';

UPDATE `infirmier`
SET `Email` = REPLACE(REPLACE(`Email`, '@chu-atlas.ma', '@kardia-ho.ma'), '@atlas-sante.ma', '@kardia-ho.ma')
WHERE `Email` LIKE '%@chu-atlas.ma' OR `Email` LIKE '%@atlas-sante.ma';

UPDATE `patient`
SET `Email` = CONCAT('patient', ID_Patient, '@kardia-ho.ma')
WHERE `Email` IS NULL OR `Email` = '';

UPDATE `medecin`   SET `Mot_De_Passe` = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' WHERE `Mot_De_Passe` IS NULL OR `Mot_De_Passe` = '';
UPDATE `infirmier` SET `Mot_De_Passe` = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' WHERE `Mot_De_Passe` IS NULL OR `Mot_De_Passe` = '';
UPDATE `patient`   SET `Mot_De_Passe` = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' WHERE `Mot_De_Passe` IS NULL OR `Mot_De_Passe` = '';
