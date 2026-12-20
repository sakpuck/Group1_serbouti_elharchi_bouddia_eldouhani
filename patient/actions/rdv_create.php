<?php
// pages/actions/rdv_create.php — CREATE Rendez-vous
session_start();

if (!isset($_SESSION["patient_id"]) || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../rendez_vous.php");
    exit;
}

require_once "../config/database.php";

$patientId = (int) $_SESSION["patient_id"];
$idMedecin = (int) ($_POST["id_medecin"] ?? 0);
$dateRaw   = trim($_POST["date_heure"] ?? "");
$motif     = trim($_POST["motif"] ?? "");

if ($idMedecin <= 0 || $dateRaw === "" || strlen($motif) < 3) {
    $_SESSION["flash_error"] = "Veuillez remplir tous les champs (médecin, date/heure et motif).";
    header("Location: ../rendez_vous.php");
    exit;
}

$dateSql = date("Y-m-d H:i:s", strtotime(str_replace("T", " ", $dateRaw)));

if (strtotime($dateSql) <= time()) {
    $_SESSION["flash_error"] = "La date et l'heure du rendez-vous doivent être dans le futur.";
    header("Location: ../rendez_vous.php");
    exit;
}

$check = $conn->prepare("SELECT ID_RDV FROM rendez_vous WHERE FK_ID_Medecin = ? AND Date_Heure = ?");
$check->bind_param("is", $idMedecin, $dateSql);
$check->execute();
$existe = mysqli_num_rows($check->get_result()) > 0;
$check->close();

if ($existe) {
    $_SESSION["flash_error"] = "Ce créneau est déjà occupé pour ce médecin. Veuillez choisir une autre heure.";
} else {
    $statut = "EN ATTENTE";
    $stmt = $conn->prepare(
        "INSERT INTO rendez_vous (Date_Heure, Motif, Statut, FK_ID_Patient, FK_ID_Medecin)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("sssii", $dateSql, $motif, $statut, $patientId, $idMedecin);
    if ($stmt->execute()) {
        $_SESSION["flash_success"] = "Rendez-vous enregistré avec succès (statut : EN ATTENTE).";
    } else {
        $_SESSION["flash_error"] = "Erreur lors de la réservation : " . $stmt->error;
    }
    $stmt->close();
}

header("Location: ../rendez_vous.php");
exit;
?>
