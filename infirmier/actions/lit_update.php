<?php
// infirmier/actions/lit_update.php — UPDATE État du Lit
session_start();

if (!isset($_SESSION["infirmier_id"]) || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../chambres.php");
    exit;
}

require_once "../config/database.php";

$idLit = (int) ($_POST["id_lit"] ?? 0);
$etat  = $_POST["etat_lit"] ?? "";

if ($idLit > 0 && in_array($etat, ["LIBRE", "OCCUPE", "MAINTENANCE"], true)) {
    $stmt = $conn->prepare("UPDATE lit SET Etat = ? WHERE ID_Lit = ?");
    $stmt->bind_param("si", $etat, $idLit);
    if ($stmt->execute()) {
        $_SESSION["inf_flash_success"] = "État du lit mis à jour (" . $etat . ").";
    } else {
        $_SESSION["inf_flash_error"] = "Erreur lors de la mise à jour du lit.";
    }
    $stmt->close();
}

header("Location: ../chambres.php");
exit;
?>
