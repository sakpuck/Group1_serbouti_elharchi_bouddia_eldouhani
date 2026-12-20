<?php
// pages/actions/rdv_delete.php — DELETE Rendez-vous
session_start();

if (!isset($_SESSION["patient_id"]) || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../rendez_vous.php");
    exit;
}

require_once "../config/database.php";

$patientId = (int) $_SESSION["patient_id"];
$idRdv     = (int) ($_POST["id_rdv"] ?? 0);

$stmt = $conn->prepare(
    "DELETE FROM rendez_vous
     WHERE ID_RDV = ? AND FK_ID_Patient = ? AND Statut IN ('EN ATTENTE', 'ANNULE')"
);
$stmt->bind_param("ii", $idRdv, $patientId);

try {
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $_SESSION["flash_success"] = "Rendez-vous supprimé définitivement.";
    } else {
        $_SESSION["flash_error"] = "Seuls les rendez-vous EN ATTENTE ou ANNULE peuvent être supprimés.";
    }
} catch (mysqli_sql_exception $e) {
    $_SESSION["flash_error"] = "Ce rendez-vous est lié à une consultation médicale et ne peut pas être supprimé.";
}
$stmt->close();

header("Location: ../rendez_vous.php");
exit;
?>
