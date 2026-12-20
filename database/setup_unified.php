<?php
// database/setup_unified.php
// Script PHP idempotent (sans fichier .sql) pour aligner la base `hopital` avec tous les modules :
// Admin/Super Admin + medecin/ + infirmier/ + patient/
// À exécuter une fois via navigateur (http://localhost/.../database/setup_unified.php) ou CLI : php database/setup_unified.php

require_once __DIR__ . '/../config/db.php';

$log = [];
$exec = function (string $label, string $sql) use ($conn, &$log): void {
    try {
        $conn->query($sql);
        $log[] = "[OK] {$label}";
    } catch (Throwable $e) {
        $log[] = "[INFO] {$label} : " . $e->getMessage();
    }
};

$addCol = function (string $table, string $col, string $def) use ($conn, $exec): void {
    $st = $conn->prepare(
        "SELECT COUNT(*) c FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) = LOWER(?) AND LOWER(COLUMN_NAME) = LOWER(?)"
    );
    $st->bind_param("ss", $table, $col);
    $st->execute();
    $exists = (int)$st->get_result()->fetch_assoc()['c'] > 0;
    if (!$exists) {
        $exec("ALTER {$table} ADD {$col}", "ALTER TABLE `{$table}` ADD COLUMN `{$col}` {$def}");
    }
};

// 1. Colonnes d'authentification pour les modules patient/, infirmier/, medecin/
$addCol('patient',   'Email',        'VARCHAR(120) NULL AFTER `Telephone`');
$addCol('patient',   'Mot_De_Passe', 'VARCHAR(255) NULL AFTER `Email`');
$addCol('infirmier', 'Mot_De_Passe', 'VARCHAR(255) NULL AFTER `Email`');
$addCol('medecin',   'Mot_De_Passe', 'VARCHAR(255) NULL AFTER `Email`');

// 2. Table `ordonnances` pour le module medecin/consultation.php & medecin/imprimer.php
$exec('CREATE TABLE ordonnances', "
CREATE TABLE IF NOT EXISTS `ordonnances` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `consultation_id` INT NOT NULL,
    `medicaments` TEXT NOT NULL,
    `instructions` TEXT NULL,
    CONSTRAINT `fk_ordo_consult` FOREIGN KEY (`consultation_id`) REFERENCES `consultation`(`ID_Consultation`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// 3. Vue `vue_patients_avec_age` incluant `Email`
$exec('CREATE OR REPLACE VIEW vue_patients_avec_age', "
CREATE OR REPLACE VIEW `vue_patients_avec_age` AS
SELECT p.ID_Patient, p.Nom, p.Prenom, p.Sexe, p.Adresse, p.Date_Naissance,
       p.Telephone, p.Email, p.Type_Assurance, p.Numero_Assurance, p.Type_Travail,
       TIMESTAMPDIFF(YEAR, p.Date_Naissance, CURDATE()) AS Age
FROM `patient` AS p");

// 4. Extensions KARDIà V2
$exec('Utilisateur Role ENUM 5 roles', "ALTER TABLE `Utilisateur` MODIFY COLUMN `Role` ENUM('SUPER_ADMIN','ADMIN','MEDECIN','INFIRMIER','PATIENT') NOT NULL");
$addCol('Utilisateur', 'FK_ID_Patient', 'INT NULL UNIQUE AFTER `FK_ID_Infirmier`');

$exec('Rendez_Vous Statut ENUM 8 etats', "
ALTER TABLE `rendez_vous`
MODIFY COLUMN `Statut` ENUM('EN ATTENTE','EN REVISION','ATTENTE DOCUMENTS','CONFIRME','REPROGRAMMATION','ACHEVE','ANNULE','REFUSE') NOT NULL DEFAULT 'EN ATTENTE'");
$addCol('rendez_vous', 'Reference_Code',        'VARCHAR(32) NULL UNIQUE AFTER `ID_RDV`');
$addCol('rendez_vous', 'Clinical_Priority',     "ENUM('URGENCE','URGENT','ELEVEE','NORMALE','ROUTINE') NOT NULL DEFAULT 'NORMALE' AFTER `Statut`");
$addCol('rendez_vous', 'Priority_Updated_By',   'INT NULL AFTER `Clinical_Priority`');
$addCol('rendez_vous', 'Priority_Updated_At',   'DATETIME NULL AFTER `Priority_Updated_By`');
$addCol('rendez_vous', 'Proposed_Date_Heure',   'DATETIME NULL AFTER `Priority_Updated_At`');
$addCol('rendez_vous', 'Reschedule_Token_Hash', 'CHAR(64) NULL AFTER `Proposed_Date_Heure`');
$addCol('rendez_vous', 'Reschedule_Note',       'VARCHAR(255) NULL AFTER `Reschedule_Token_Hash`');
$addCol('rendez_vous', 'Completed_At',          'DATETIME NULL AFTER `Reschedule_Note`');

$exec('Backfill Reference_Code', "
UPDATE `rendez_vous` SET `Reference_Code` = CONCAT('KRD-', YEAR(Date_Heure), '-', LPAD(ID_RDV, 5, '0')) WHERE `Reference_Code` IS NULL");

$exec('CREATE TABLE Appointment_Intake', "
CREATE TABLE IF NOT EXISTS `Appointment_Intake` (
    `ID_Intake` INT AUTO_INCREMENT PRIMARY KEY,
    `FK_ID_RDV` INT NOT NULL UNIQUE,
    `Reason_Type` ENUM('PREMIERE_CONSULTATION','SUIVI','SECOND_AVIS','BILAN') NOT NULL DEFAULT 'PREMIERE_CONSULTATION',
    `Symptoms_Description` TEXT NULL,
    `Symptom_Onset_Date` DATE NULL,
    `Symptom_Duration` VARCHAR(80) NULL,
    `Symptoms_Worsening` ENUM('OUI','NON','INCONNU') NOT NULL DEFAULT 'NON',
    `Existing_Diagnosis` ENUM('OUI','NON','EN_INVESTIGATION','INCERTAIN') NOT NULL DEFAULT 'NON',
    `Rare_Disease_Diagnosed` ENUM('OUI','NON','INCERTAIN') NOT NULL DEFAULT 'NON',
    `Chronic_Condition` ENUM('OUI','NON','INCERTAIN') NOT NULL DEFAULT 'NON',
    `Previous_Treatment_Plan` ENUM('OUI','NON') NOT NULL DEFAULT 'NON',
    `Currently_Under_Treatment` ENUM('OUI','NON') NOT NULL DEFAULT 'NON',
    `Clinician_Told_Notes` TEXT NULL,
    `Medical_History_Notes` TEXT NULL,
    `Patient_Urgency` ENUM('ROUTINE','PREOCCUPANT','AGGRAVATION','RAPIDE') NOT NULL DEFAULT 'ROUTINE',
    `Additional_Comments` TEXT NULL,
    `Created_At` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_intake_rdv` FOREIGN KEY (`FK_ID_RDV`) REFERENCES `rendez_vous`(`ID_RDV`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$exec('CREATE TABLE Doctor_Schedule', "
CREATE TABLE IF NOT EXISTS `Doctor_Schedule` (
    `ID_Schedule` INT AUTO_INCREMENT PRIMARY KEY,
    `FK_ID_Medecin` INT NOT NULL,
    `Day_Of_Week` TINYINT NOT NULL,
    `Start_Time` TIME NOT NULL,
    `End_Time` TIME NOT NULL,
    `Slot_Minutes` SMALLINT NOT NULL DEFAULT 30,
    `Is_Active` TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT `fk_sched_medecin` FOREIGN KEY (`FK_ID_Medecin`) REFERENCES `medecin`(`ID_Medecin`) ON DELETE CASCADE,
    UNIQUE KEY `uq_doc_day_start` (`FK_ID_Medecin`, `Day_Of_Week`, `Start_Time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$exec('CREATE TABLE Medical_Document', "
CREATE TABLE IF NOT EXISTS `Medical_Document` (
    `ID_Document` INT AUTO_INCREMENT PRIMARY KEY,
    `FK_ID_Patient` INT NOT NULL,
    `FK_ID_RDV` INT NULL,
    `Category` VARCHAR(80) NOT NULL,
    `Original_Filename` VARCHAR(255) NOT NULL,
    `Storage_Key` VARCHAR(120) NOT NULL UNIQUE,
    `Mime_Type` VARCHAR(100) NOT NULL,
    `File_Size` INT NOT NULL,
    `Is_Encrypted` TINYINT(1) NOT NULL DEFAULT 0,
    `Uploaded_By` INT NULL,
    `Uploaded_At` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_doc_patient` FOREIGN KEY (`FK_ID_Patient`) REFERENCES `patient`(`ID_Patient`) ON DELETE CASCADE,
    CONSTRAINT `fk_doc_rdv` FOREIGN KEY (`FK_ID_RDV`) REFERENCES `rendez_vous`(`ID_RDV`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$exec('CREATE TABLE Email_Notification_Log', "
CREATE TABLE IF NOT EXISTS `Email_Notification_Log` (
    `ID_Log` INT AUTO_INCREMENT PRIMARY KEY,
    `Notification_Type` VARCHAR(40) NOT NULL,
    `Recipient_Email` VARCHAR(150) NOT NULL,
    `FK_ID_Patient` INT NULL,
    `FK_ID_RDV` INT NULL,
    `Subject` VARCHAR(200) NOT NULL,
    `Body_HTML` MEDIUMTEXT NOT NULL,
    `Status` ENUM('QUEUED','ACCEPTED_BY_PROVIDER','DELIVERED','BOUNCED','FAILED') NOT NULL DEFAULT 'QUEUED',
    `Provider_Message_ID` VARCHAR(160) NULL,
    `Idempotency_Key` VARCHAR(120) NOT NULL UNIQUE,
    `Retry_Count` TINYINT NOT NULL DEFAULT 0,
    `Scheduled_For` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `Sent_At` DATETIME NULL,
    `Failure_Reason` TEXT NULL,
    `Created_At` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$exec('CREATE TABLE Patient_Review', "
CREATE TABLE IF NOT EXISTS `Patient_Review` (
    `ID_Review` INT AUTO_INCREMENT PRIMARY KEY,
    `FK_ID_RDV` INT NOT NULL UNIQUE,
    `FK_ID_Patient` INT NOT NULL,
    `FK_ID_Medecin` INT NOT NULL,
    `FK_ID_Specialite` INT NOT NULL,
    `Token_Hash` CHAR(64) NOT NULL UNIQUE,
    `Token_Expires_At` DATETIME NOT NULL,
    `Invite_Scheduled_At` DATETIME NOT NULL,
    `Overall_Rating` TINYINT NULL,
    `Rating_Booking` TINYINT NULL,
    `Rating_Wait` TINYINT NULL,
    `Rating_Staff` TINYINT NULL,
    `Rating_Communication` TINYINT NULL,
    `Rating_Experience` TINYINT NULL,
    `Went_Well` TEXT NULL,
    `To_Improve` TEXT NULL,
    `Comments` TEXT NULL,
    `Would_Recommend` ENUM('OUI','NON') NULL,
    `Public_Consent` TINYINT(1) NOT NULL DEFAULT 0,
    `Moderation_Status` ENUM('PENDING_SUBMISSION','SUBMITTED','APPROVED_PUBLIC','HIDDEN') NOT NULL DEFAULT 'PENDING_SUBMISSION',
    `Submitted_At` DATETIME NULL,
    `Created_At` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$exec('CREATE TABLE Referral', "
CREATE TABLE IF NOT EXISTS `Referral` (
    `ID_Referral` INT AUTO_INCREMENT PRIMARY KEY,
    `FK_ID_Patient` INT NOT NULL,
    `From_Medecin_ID` INT NOT NULL,
    `To_Medecin_ID` INT NOT NULL,
    `FK_ID_Specialite` INT NOT NULL,
    `Urgency` ENUM('URGENT','ELEVEE','NORMALE') NOT NULL DEFAULT 'NORMALE',
    `Reason` TEXT NOT NULL,
    `Status` ENUM('ENVOYEE','ACCEPTEE','TERMINEE') NOT NULL DEFAULT 'ENVOYEE',
    `Created_At` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$exec('CREATE TABLE Chat_Usage_Log', "
CREATE TABLE IF NOT EXISTS `Chat_Usage_Log` (
    `ID_Chat_Log` INT AUTO_INCREMENT PRIMARY KEY,
    `FK_ID_Utilisateur` INT NULL,
    `Role` VARCHAR(20) NOT NULL DEFAULT 'GUEST',
    `IP_Address` VARCHAR(45) NOT NULL,
    `Status` ENUM('OK','FALLBACK','RATE_LIMITED','SAFETY_REDIRECT','ERROR') NOT NULL DEFAULT 'OK',
    `Latency_Ms` INT NULL,
    `Created_At` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// 5. Normaliser domaine email @kardia-ho.ma + mot de passe de test par défaut ("Password123") uniquement sur les lignes sans mot de passe
$defaultHash = password_hash('Password123', PASSWORD_DEFAULT);
$stM = $conn->prepare("UPDATE `medecin` SET `Mot_De_Passe` = ? WHERE `Mot_De_Passe` IS NULL OR `Mot_De_Passe` = ''");
$stM->bind_param("s", $defaultHash);
$stM->execute();
$log[] = "[OK] Mots de passe initiaux médecins définis (Password123 si vide) : " . $stM->affected_rows . " ligne(s)";

$stI = $conn->prepare("UPDATE `infirmier` SET `Mot_De_Passe` = ? WHERE `Mot_De_Passe` IS NULL OR `Mot_De_Passe` = ''");
$stI->bind_param("s", $defaultHash);
$stI->execute();
$log[] = "[OK] Mots de passe initiaux infirmiers définis (Password123 si vide) : " . $stI->affected_rows . " ligne(s)";

$exec('Emails patients par défaut si vides', "
UPDATE `patient` SET `Email` = CONCAT('patient', ID_Patient, '@kardia-ho.ma') WHERE `Email` IS NULL OR `Email` = ''");
$stP = $conn->prepare("UPDATE `patient` SET `Mot_De_Passe` = ? WHERE `Mot_De_Passe` IS NULL OR `Mot_De_Passe` = ''");
$stP->bind_param("s", $defaultHash);
$stP->execute();
$log[] = "[OK] Mots de passe initiaux patients définis (Password123 si vide) : " . $stP->affected_rows . " ligne(s)";

$exec('Domaine email medecin -> @kardia-ho.ma', "
UPDATE `medecin` SET `Email` = REPLACE(REPLACE(`Email`, '@chu-atlas.ma', '@kardia-ho.ma'), '@atlas-sante.ma', '@kardia-ho.ma')
WHERE `Email` LIKE '%@chu-atlas.ma' OR `Email` LIKE '%@atlas-sante.ma'");
$exec('Domaine email infirmier -> @kardia-ho.ma', "
UPDATE `infirmier` SET `Email` = REPLACE(REPLACE(`Email`, '@chu-atlas.ma', '@kardia-ho.ma'), '@atlas-sante.ma', '@kardia-ho.ma')
WHERE `Email` LIKE '%@chu-atlas.ma' OR `Email` LIKE '%@atlas-sante.ma'");

$exec('Paramètres automatisation System_Security_Settings', "
INSERT IGNORE INTO `System_Security_Settings` (`Setting_Key`, `Setting_Value`, `Description`) VALUES
('review_invite_delay_hours', '3', 'Délai (en heures) après achèvement d un RDV avant envoi du lien d avis patient'),
('reminder_48h_enabled',      '1', 'Activer les rappels automatiques 48h avant rendez-vous confirmé'),
('reminder_24h_enabled',      '1', 'Activer les rappels automatiques 24h avant rendez-vous confirmé')");

if (PHP_SAPI === 'cli') {
    echo implode(PHP_EOL, $log) . PHP_EOL;
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Initialisation Base Unifiée — CH KARDIà</title>
  <link rel="stylesheet" href="../assets/css/hms.css">
</head>
<body class="auth-page-body">
  <main class="auth-center-wrap">
    <div class="panel auth-card" style="max-width:720px;">
      <h2>Initialisation de la base unifiée CH KARDIà</h2>
      <ul style="margin:1rem 0 1.25rem 1.2rem; font-family:monospace; font-size:0.85rem; line-height:1.6;">
        <?php foreach ($log as $line): ?>
          <li><?= e($line) ?></li>
        <?php endforeach; ?>
      </ul>
      <div style="display:flex; gap:0.6rem; flex-wrap:wrap;">
        <a href="../index.php" class="btn btn-primary btn-sm">Portail Public</a>
        <a href="../hms.php" class="btn btn-teal btn-sm">Administration</a>
        <a href="../medecin/login.php" class="btn btn-outline btn-sm">Espace Médecin</a>
        <a href="../infirmier/login.php" class="btn btn-outline btn-sm">Espace Infirmier</a>
        <a href="../patient/login.php" class="btn btn-outline btn-sm">Espace Patient</a>
      </div>
    </div>
  </main>
</body>
</html>
