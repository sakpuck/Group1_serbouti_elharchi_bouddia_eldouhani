<?php
// pages/actions/patient_create.php — CREATE Patient (Inscription)
session_start();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../signup.php");
    exit;
}

require_once "../config/database.php";
require_once "../classes/Patient.php";

$nom         = trim($_POST["nom"] ?? "");
$prenom      = trim($_POST["prenom"] ?? "");
$email       = strtolower(trim($_POST["email"] ?? ""));
$telephone   = trim($_POST["telephone"] ?? "");
$sexe        = $_POST["sexe"] ?? "M";
$dateNaiss   = $_POST["date_naissance"] ?? "";
$adresse     = trim($_POST["adresse"] ?? "");
$typeAss     = $_POST["type_assurance"] ?? "";
$numAss      = trim($_POST["numero_assurance"] ?? "");
$typeTravail = $_POST["type_travail"] ?? "";
$mdp         = $_POST["mot_de_passe"] ?? "";
$confirmMdp  = $_POST["confirm_mdp"] ?? "";

$erreurs = [];

// Validation PHP avec Regex + règles du Dictionnaire de Données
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
    $erreurs[] = "Veuillez saisir un numéro de téléphone valide (ex: 0612345678).";
}
if (!in_array($sexe, ["M", "F"], true)) {
    $erreurs[] = "Veuillez choisir un sexe valide.";
}
if (empty($dateNaiss)) {
    $erreurs[] = "La date de naissance est obligatoire.";
} elseif ($dateNaiss > date("Y-m-d")) {
    $erreurs[] = "La date de naissance doit être inférieure ou égale à la date du jour.";
}
if (strlen($adresse) < 5) {
    $erreurs[] = "L'adresse est obligatoire (minimum 5 caractères).";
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
    $patient = new Patient(
        $nom,
        $prenom,
        $email,
        $mdp,
        $sexe,
        $adresse,
        $dateNaiss,
        $telephone,
        $typeAss,
        $numAss,
        $typeTravail
    );

    if ($patient->inscrire($conn)) {
        $_SESSION["flash_success"] = Patient::$successMsg;
        header("Location: ../login.php");
        exit;
    } else {
        $erreurs[] = Patient::$errorMsg;
    }
}

// En cas d'erreur, on renvoie vers signup.php en gardant les champs saisis (sans mots de passe)
$old = $_POST;
unset($old["mot_de_passe"], $old["confirm_mdp"]);
$_SESSION["signup_errors"] = $erreurs;
$_SESSION["signup_old"]    = $old;

header("Location: ../signup.php");
exit;
?>
