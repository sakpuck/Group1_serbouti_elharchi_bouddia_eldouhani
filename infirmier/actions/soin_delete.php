<?php
// infirmier/actions/soin_delete.php — DELETE Soin infirmier
session_start();

if (!isset($_SESSION["infirmier_id"]) || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../soins.php");
    exit;
}

require_once "../config/database.php";
require_once "../classes/Soin.php";

$infirmierId = (int) $_SESSION["infirmier_id"];
$idSoin      = (int) ($_POST["id_soin"] ?? 0);

if (Soin::supprimer($conn, $idSoin, $infirmierId)) {
    $_SESSION["inf_flash_success"] = Soin::$successMsg;
} else {
    $_SESSION["inf_flash_error"] = Soin::$errorMsg;
}

header("Location: ../soins.php");
exit;
?>
