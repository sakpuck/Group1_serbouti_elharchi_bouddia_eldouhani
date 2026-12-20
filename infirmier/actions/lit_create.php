<?php
// infirmier/actions/lit_create.php — CREATE Lit
session_start();

if (!isset($_SESSION["infirmier_id"]) || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../chambres.php");
    exit;
}

require_once "../config/database.php";

$idChambre = (int) ($_POST["fk_chambre"] ?? 0);
$codeLit   = strtoupper(trim($_POST["code_lit"] ?? ""));

if ($idChambre > 0 && strlen($codeLit) >= 3) {
    $stmt = $conn->prepare("INSERT INTO lit (Numero_Lit, Etat, FK_ID_Chambre) VALUES (?, 'LIBRE', ?)");
    $stmt->bind_param("si", $codeLit, $idChambre);
    try {
        if ($stmt->execute()) {
            $_SESSION["inf_flash_success"] = "Nouveau lit " . $codeLit . " ajouté avec succès.";
        }
    } catch (mysqli_sql_exception $e) {
        $_SESSION["inf_flash_error"] = "Ce code de lit existe déjà.";
    }
    $stmt->close();
} else {
    $_SESSION["inf_flash_error"] = "Veuillez choisir une chambre et saisir un code de lit (ex: CH210-L3).";
}

header("Location: ../chambres.php");
exit;
?>
