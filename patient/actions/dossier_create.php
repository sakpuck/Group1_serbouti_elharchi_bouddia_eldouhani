<?php
// pages/actions/dossier_create.php — CREATE DossierMedical
session_start();

if (!isset($_SESSION["patient_id"]) || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../dossier.php");
    exit;
}

require_once "../config/database.php";
require_once "../classes/DossierMedical.php";

$patientId = (int) $_SESSION["patient_id"];

$dossierObj = new DossierMedical(
    $_POST["antecedents"] ?? "",
    $_POST["traitement"] ?? "",
    $_POST["allergies"] ?? "",
    $_POST["groupe_sanguin"] ?? "",
    $patientId
);

if ($dossierObj->creer($conn)) {
    $_SESSION["flash_success"] = DossierMedical::$successMsg;
} else {
    $_SESSION["flash_error"] = DossierMedical::$errorMsg;
}

header("Location: ../dossier.php");
exit;
?>
