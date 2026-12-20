<?php
// pages/actions/patient_delete.php — DELETE Patient
session_start();

if (!isset($_SESSION["patient_id"]) || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../dossier.php");
    exit;
}

require_once "../config/database.php";
require_once "../classes/Patient.php";

$patientId = (int) $_SESSION["patient_id"];

if (Patient::supprimer($conn, $patientId)) {
    unset(
        $_SESSION["patient_id"],
        $_SESSION["patient_nom"],
        $_SESSION["patient_prenom"],
        $_SESSION["patient_email"]
    );
    header("Location: ../signup.php");
    exit;
}

$_SESSION["flash_error"] = Patient::$errorMsg;
header("Location: ../dossier.php");
exit;
?>
