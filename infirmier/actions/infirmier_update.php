<?php
// infirmier/actions/infirmier_update.php — UPDATE Profil Infirmier
session_start();

if (!isset($_SESSION["infirmier_id"]) || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../profil.php");
    exit;
}

require_once "../config/database.php";
require_once "../classes/Infirmier.php";

$infirmierId = (int) $_SESSION["infirmier_id"];

$infObj = new Infirmier(
    $_POST["nom"] ?? "",
    $_POST["prenom"] ?? "",
    $_POST["email"] ?? "",
    "",
    $_POST["sexe"] ?? "F",
    $_POST["date_naissance"] ?? "",
    $_POST["adresse"] ?? "",
    $_POST["date_embauche"] ?? "",
    (int) ($_POST["fk_id_service"] ?? 0),
    "",
    $_POST["specialite"] ?? "",
    $_POST["statut"] ?? "NON ASSIGNE",
    $_POST["telephone"] ?? ""
);

if ($infObj->modifier($conn, $infirmierId)) {
    $_SESSION["infirmier_nom"]     = $infObj->getNom();
    $_SESSION["infirmier_prenom"]  = $infObj->getPrenom();
    $_SESSION["infirmier_email"]   = $infObj->getEmail();
    $_SESSION["infirmier_service"] = $infObj->getService();
    $_SESSION["inf_flash_success"] = Infirmier::$successMsg;
} else {
    $_SESSION["inf_flash_error"] = Infirmier::$errorMsg;
}

header("Location: ../profil.php");
exit;
?>
