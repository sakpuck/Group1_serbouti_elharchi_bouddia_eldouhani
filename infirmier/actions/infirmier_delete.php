<?php
// infirmier/actions/infirmier_delete.php — DELETE Compte Infirmier
session_start();

if (!isset($_SESSION["infirmier_id"]) || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../profil.php");
    exit;
}

require_once "../config/database.php";
require_once "../classes/Infirmier.php";

$infirmierId = (int) $_SESSION["infirmier_id"];

if (Infirmier::supprimer($conn, $infirmierId)) {
    unset(
        $_SESSION["infirmier_id"],
        $_SESSION["infirmier_nom"],
        $_SESSION["infirmier_prenom"],
        $_SESSION["infirmier_email"],
        $_SESSION["infirmier_service"]
    );
    header("Location: ../signup.php");
    exit;
}

$_SESSION["inf_flash_error"] = Infirmier::$errorMsg;
header("Location: ../profil.php");
exit;
?>
