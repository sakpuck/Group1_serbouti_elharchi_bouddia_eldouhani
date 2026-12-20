<?php
// infirmier/actions/hosp_sortie.php — UPDATE Hospitalisation (Autorisation de sortie + Libération lit + Facture auto)
session_start();

if (!isset($_SESSION["infirmier_id"]) || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../hospitalisations.php");
    exit;
}

require_once "../config/database.php";

$idHosp = (int) ($_POST["id_hospitalisation"] ?? 0);

$stH = $conn->prepare(
    "SELECT h.*, DATEDIFF(NOW(), h.Date_Admission) AS Nb_Jours
     FROM hospitalisation h
     WHERE h.ID_Hospitalisation = ? AND h.Statut = 'EN COURS'"
);
$stH->bind_param("i", $idHosp);
$stH->execute();
$hosp = mysqli_fetch_assoc($stH->get_result());
$stH->close();

if (!$hosp) {
    $_SESSION["inf_flash_error"] = "Hospitalisation introuvable ou déjà terminée.";
    header("Location: ../hospitalisations.php");
    exit;
}

// 1. Clôturer l'hospitalisation
$upH = $conn->prepare("UPDATE hospitalisation SET Statut = 'TERMINE', Date_Sortie = NOW() WHERE ID_Hospitalisation = ?");
$upH->bind_param("i", $idHosp);
$upH->execute();
$upH->close();

// 2. Libérer automatiquement le lit associé
if (!empty($hosp["FK_ID_Lit"])) {
    $idLit = (int) $hosp["FK_ID_Lit"];
    $upLit = $conn->prepare("UPDATE lit SET Etat = 'LIBRE' WHERE ID_Lit = ?");
    $upLit->bind_param("i", $idLit);
    $upLit->execute();
    $upLit->close();
}

// 3. Générer automatiquement la facture si inexistante (MCC Flux [14])
$chkF = $conn->prepare("SELECT ID_Facture FROM facture WHERE FK_ID_Hospitalisation = ?");
$chkF->bind_param("i", $idHosp);
$chkF->execute();
$hasFact = mysqli_num_rows($chkF->get_result()) > 0;
$chkF->close();

$msgFact = "";
if (!$hasFact) {
    $jours = max(1, (int) $hosp["Nb_Jours"]);
    $stS = $conn->prepare("SELECT COUNT(*) AS nb FROM soin WHERE FK_ID_Hospitalisation = ?");
    $stS->bind_param("i", $idHosp);
    $stS->execute();
    $nbSoins = (int) (mysqli_fetch_assoc($stS->get_result())["nb"] ?? 0);
    $stS->close();

    $montant = ($jours * 800) + ($nbSoins * 150);
    $mode    = $hosp["Type_De_Paiement"] ?: "ESPECE";
    $idPat   = (int) $hosp["FK_ID_Patient"];

    $insF = $conn->prepare(
        "INSERT INTO facture (Montant, Date_Facture, Mode_De_Paiement, Statut, FK_ID_Patient, FK_ID_Hospitalisation)
         VALUES (?, NOW(), ?, 'NON PAYE', ?, ?)"
    );
    $insF->bind_param("dsii", $montant, $mode, $idPat, $idHosp);
    $insF->execute();
    $insF->close();
    $msgFact = " Facture de " . number_format($montant, 2, ",", " ") . " DH émise automatiquement.";
}

$_SESSION["inf_flash_success"] = "Sortie autorisée avec succès : lit libéré." . $msgFact;
header("Location: ../hospitalisations.php");
exit;
?>
