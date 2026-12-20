<?php
// infirmier/actions/lit_delete.php — DELETE Lit (non occupé)
session_start();

if (!isset($_SESSION["infirmier_id"]) || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../chambres.php");
    exit;
}

require_once "../config/database.php";

$idLit = (int) ($_POST["id_lit"] ?? 0);

if ($idLit > 0) {
    $stmt = $conn->prepare("DELETE FROM lit WHERE ID_Lit = ? AND Etat != 'OCCUPE'");
    $stmt->bind_param("i", $idLit);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $_SESSION["inf_flash_success"] = "Lit supprimé avec succès.";
    } else {
        $_SESSION["inf_flash_error"] = "Impossible de supprimer un lit actuellement occupé.";
    }
    $stmt->close();
}

header("Location: ../chambres.php");
exit;
?>
