<?php
// pages/actions/patient_update.php — UPDATE Patient
session_start();

if (!isset($_SESSION["patient_id"]) || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../dossier.php");
    exit;
}

require_once "../config/database.php";
require_once "../classes/Patient.php";

$patientId = (int) $_SESSION["patient_id"];
$dateNaiss = $_POST["date_naissance"] ?? "";

if (!empty($dateNaiss) && $dateNaiss > date("Y-m-d")) {
    $_SESSION["flash_error"] = "La date de naissance doit être inférieure ou égale à la date du jour.";
    header("Location: ../dossier.php");
    exit;
}

$patientObj = new Patient(
    $_POST["nom"] ?? "",
    $_POST["prenom"] ?? "",
    $_POST["email"] ?? "",
    "",
    $_POST["sexe"] ?? "M",
    $_POST["adresse"] ?? "",
    $dateNaiss,
    $_POST["telephone"] ?? "",
    $_POST["type_assurance"] ?? "",
    $_POST["numero_assurance"] ?? "",
    $_POST["type_travail"] ?? ""
);

if ($patientObj->modifier($conn, $patientId)) {
    $_SESSION["patient_nom"]    = $patientObj->getNom();
    $_SESSION["patient_prenom"] = $patientObj->getPrenom();
    $_SESSION["patient_email"]  = $patientObj->getEmail();
    $_SESSION["flash_success"]  = Patient::$successMsg;
} else {
    $_SESSION["flash_error"] = Patient::$errorMsg;
}

header("Location: ../dossier.php");
exit;
?>
