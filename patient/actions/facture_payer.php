<?php
// pages/actions/facture_payer.php — UPDATE Facture (PAYE) + CREATE Paiement (Quittance)
session_start();

if (!isset($_SESSION["patient_id"]) || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../factures.php");
    exit;
}

require_once "../config/database.php";

$patientId    = (int) $_SESSION["patient_id"];
$idFacture    = (int) ($_POST["id_facture"] ?? 0);
$mode         = $_POST["mode_paiement"] ?? "BANQUE";
$modesValides = ["ESPECE", "BANQUE", "CHEQUE", "ASSURANCE"];

if ($idFacture <= 0 || !in_array($mode, $modesValides, true)) {
    $_SESSION["flash_error"] = "Mode de paiement invalide.";
    header("Location: ../factures.php");
    exit;
}

$stF = $conn->prepare("SELECT Montant FROM facture WHERE ID_Facture = ? AND FK_ID_Patient = ? AND Statut = 'NON PAYE'");
$stF->bind_param("ii", $idFacture, $patientId);
$stF->execute();
$rowF = mysqli_fetch_assoc($stF->get_result());
$stF->close();

if ($rowF) {
    $montantPaye = (float) $rowF["Montant"];

    $stmt = $conn->prepare(
        "UPDATE facture
         SET Statut = 'PAYE', Mode_De_Paiement = ?
         WHERE ID_Facture = ? AND FK_ID_Patient = ? AND Statut = 'NON PAYE'"
    );
    $stmt->bind_param("sii", $mode, $idFacture, $patientId);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $stmt->close();
        $insP = $conn->prepare(
            "INSERT INTO paiement (Date_Paiement, Montant, Mode_Paiement, FK_ID_Facture)
             VALUES (NOW(), ?, ?, ?)"
        );
        $insP->bind_param("dsi", $montantPaye, $mode, $idFacture);
        $insP->execute();
        $insP->close();

        $_SESSION["flash_success"] = "Facture #FAC-" . $idFacture . " réglée (" . $mode . ") et quittance enregistrée.";
    } else {
        $stmt->close();
        $_SESSION["flash_error"] = "Impossible de valider le paiement.";
    }
} else {
    $_SESSION["flash_error"] = "Cette facture est déjà payée ou introuvable.";
}

header("Location: ../factures.php");
exit;
?>
