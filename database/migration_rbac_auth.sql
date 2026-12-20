-- ============================================================================
-- KARDIà - CENTRE HOSPITALIER — Migration RBAC, Authentification Dynamique & Clinique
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
    ('superadmin', 'superadmin@kardia-ho.ma', 'Super Administrateur KARDIà',
     '$2y$10$Hfob6dOcB6y7XScLUnKa8uGa2GGDSr0xFe8.UK7ywqPzO/18B8QCK',
     'SUPER_ADMIN', 'ACTIF', 1, NOW());

INSERT INTO `Password_History` (`FK_ID_Utilisateur`, `Password_Hash`, `Set_Method`)
SELECT u.ID_Utilisateur, u.Password_Hash, 'INITIAL_SEED'
FROM `Utilisateur` u
WHERE u.Username = 'superadmin'
  AND NOT EXISTS (
      SELECT 1 FROM `Password_History` ph WHERE ph.FK_ID_Utilisateur = u.ID_Utilisateur
  );
