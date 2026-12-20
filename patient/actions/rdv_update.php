<?php
// pages/actions/rdv_update.php — UPDATE Rendez-vous (modifier ou annuler)
session_start();

if (!isset($_SESSION["patient_id"]) || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../rendez_vous.php");
    exit;
}

require_once "../config/database.php";

$patientId = (int) $_SESSION["patient_id"];
$mode      = $_POST["mode"] ?? "edit";
$idRdv     = (int) ($_POST["id_rdv"] ?? 0);

if ($mode === "cancel") {
    $stmt = $conn->prepare(
        "UPDATE rendez_vous
         SET Statut = 'ANNULE'
         WHERE ID_RDV = ? AND FK_ID_Patient = ? AND Statut IN ('EN ATTENTE', 'CONFIRME')"
    );
    $stmt->bind_param("ii", $idRdv, $patientId);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $_SESSION["flash_success"] = "Rendez-vous annulé.";
    } else {
        $_SESSION["flash_error"] = "Impossible d'annuler ce rendez-vous.";
    }
    $stmt->close();
} else {
    $idMedecin = (int) ($_POST["id_medecin"] ?? 0);
    $dateRaw   = trim($_POST["date_heure"] ?? "");
    $motif     = trim($_POST["motif"] ?? "");

    if ($idRdv <= 0 || $idMedecin <= 0 || $dateRaw === "" || strlen($motif) < 3) {
        $_SESSION["flash_error"] = "Tous les champs sont requis pour modifier le rendez-vous.";
        header("Location: ../rendez_vous.php");
        exit;
    }

    $dateSql = date("Y-m-d H:i:s", strtotime(str_replace("T", " ", $dateRaw)));

    $check = $conn->prepare(
        "SELECT ID_RDV FROM rendez_vous WHERE FK_ID_Medecin = ? AND Date_Heure = ? AND ID_RDV != ?"
    );
    $check->bind_param("isi", $idMedecin, $dateSql, $idRdv);
    $check->execute();
    $existe = mysqli_num_rows($check->get_result()) > 0;
    $check->close();

    if ($existe) {
        $_SESSION["flash_error"] = "Ce créneau est déjà pris pour ce médecin.";
    } else {
        $stmt = $conn->prepare(
            "UPDATE rendez_vous
             SET FK_ID_Medecin = ?, Date_Heure = ?, Motif = ?
             WHERE ID_RDV = ? AND FK_ID_Patient = ? AND Statut = 'EN ATTENTE'"
        );
        $stmt->bind_param("issii", $idMedecin, $dateSql, $motif, $idRdv, $patientId);
        if ($stmt->execute()) {
            $_SESSION["flash_success"] = "Rendez-vous modifié avec succès.";
        } else {
            $_SESSION["flash_error"] = "Impossible de modifier ce rendez-vous.";
        }
        $stmt->close();
    }
}

header("Location: ../rendez_vous.php");
exit;
?>
