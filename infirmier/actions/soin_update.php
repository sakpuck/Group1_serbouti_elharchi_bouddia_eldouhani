<?php
// infirmier/actions/soin_update.php — UPDATE Soin infirmier
session_start();

if (!isset($_SESSION["infirmier_id"]) || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../soins.php");
    exit;
}

require_once "../config/database.php";
require_once "../classes/Soin.php";

$infirmierId = (int) $_SESSION["infirmier_id"];
$idSoin      = (int) ($_POST["id_soin"] ?? 0);

$soin = new Soin(
    $_POST["type_soin"] ?? "",
    $_POST["description"] ?? "",
    (int) ($_POST["fk_hosp"] ?? 0),
    $infirmierId,
    $_POST["date_soin"] ?? ""
);

if ($soin->modifier($conn, $idSoin)) {
    $_SESSION["inf_flash_success"] = Soin::$successMsg;
} else {
    $_SESSION["inf_flash_error"] = Soin::$errorMsg;
}

header("Location: ../soins.php");
exit;
?>
