<?php
// infirmier/actions/infirmier_create.php — CREATE Infirmier (Inscription)
session_start();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../signup.php");
    exit;
}

require_once "../config/database.php";
require_once "../classes/Infirmier.php";

$nom           = trim($_POST["nom"] ?? "");
$prenom        = trim($_POST["prenom"] ?? "");
$email         = strtolower(trim($_POST["email"] ?? ""));
$telephone     = trim($_POST["telephone"] ?? "");
$sexe          = $_POST["sexe"] ?? "F";
$dateNaissance = $_POST["date_naissance"] ?? "";
$adresse       = trim($_POST["adresse"] ?? "");
$fkIdService   = (int) ($_POST["fk_id_service"] ?? 0);
$specialite    = trim($_POST["specialite"] ?? "");
$dateEmbauche  = $_POST["date_embauche"] ?? "";
$mdp           = $_POST["mot_de_passe"] ?? "";
$confirmMdp    = $_POST["confirm_mdp"] ?? "";

$erreurs = [];

if (!preg_match("/^[a-zA-ZÀ-ÿ\s'-]{2,50}$/", $nom)) {
    $erreurs[] = "Le nom doit contenir au moins 2 lettres.";
}
if (!preg_match("/^[a-zA-ZÀ-ÿ\s'-]{2,50}$/", $prenom)) {
    $erreurs[] = "Le prénom doit contenir au moins 2 lettres.";
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $erreurs[] = "Veuillez saisir une adresse email valide.";
}
if (!preg_match("/^[0-9+\s-]{10,20}$/", $telephone)) {
    $erreurs[] = "Veuillez saisir un numéro de téléphone valide.";
}
if ($fkIdService <= 0) {
    $erreurs[] = "Veuillez sélectionner votre service.";
}
if (strlen($mdp) < 6) {
    $erreurs[] = "Le mot de passe doit contenir au moins 6 caractères.";
} elseif (!preg_match("/[A-Z]/", $mdp)) {
    $erreurs[] = "Le mot de passe doit contenir au moins une lettre majuscule.";
}
if ($mdp !== $confirmMdp) {
    $erreurs[] = "Les deux mots de passe ne correspondent pas.";
}

if (empty($erreurs)) {
    $inf = new Infirmier(
        $nom,
        $prenom,
        $email,
        $mdp,
        $sexe,
        $dateNaissance,
        $adresse,
        $dateEmbauche,
        $fkIdService,
        "",
        $specialite,
        "NON ASSIGNE",
        $telephone
    );

    if ($inf->inscrire($conn)) {
        $_SESSION["inf_flash_success"] = Infirmier::$successMsg;
        header("Location: ../login.php");
        exit;
    } else {
        $erreurs[] = Infirmier::$errorMsg;
    }
}

$old = $_POST;
unset($old["mot_de_passe"], $old["confirm_mdp"]);
$_SESSION["inf_signup_errors"] = $erreurs;
$_SESSION["inf_signup_old"]    = $old;

header("Location: ../signup.php");
exit;
?>
