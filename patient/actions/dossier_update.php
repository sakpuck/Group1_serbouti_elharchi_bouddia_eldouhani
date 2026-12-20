<?php
// pages/actions/dossier_update.php — UPDATE DossierMedical
session_start();

if (!isset($_SESSION["patient_id"]) || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../dossier.php");
    exit;
}

require_once "../config/database.php";
require_once "../classes/DossierMedical.php";

$patientId = (int) $_SESSION["patient_id"];
$idDossier = (int) ($_POST["id_dossier"] ?? 0);

$dossierObj = new DossierMedical(
    $_POST["antecedents"] ?? "",
    $_POST["traitement"] ?? "",
    $_POST["allergies"] ?? "",
    $_POST["groupe_sanguin"] ?? "",
    $patientId
);

if ($dossierObj->modifier($conn, $idDossier)) {
    $_SESSION["flash_success"] = DossierMedical::$successMsg;
} else {
    $_SESSION["flash_error"] = DossierMedical::$errorMsg;
}

header("Location: ../dossier.php");
exit;
?>
