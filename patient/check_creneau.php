<?php
// pages/check_creneau.php
// Petit endpoint JSON appelé par fetch() (async/await - Chapitre 3 JS de Pr. Baba)
// Vérifie en direct si un médecin est disponible à une date/heure donnée.
session_start();
header("Content-Type: application/json; charset=utf-8");

if (!isset($_SESSION["patient_id"])) {
    http_response_code(401);
    echo json_encode(["erreur" => "Non autorisé"]);
    exit;
}

require_once "config/database.php";

$idMedecin = (int) ($_GET["medecin"] ?? 0);
$dateHeure = trim($_GET["date_heure"] ?? "");
$excludeRdv = (int) ($_GET["exclude_id"] ?? 0);

if ($idMedecin <= 0 || $dateHeure === "") {
    echo json_encode(["disponible" => true, "message" => ""]);
    exit;
}

// Convertir "2026-12-10T10:30" (datetime-local) en "2026-12-10 10:30:00"
$dateSql = date("Y-m-d H:i:s", strtotime(str_replace("T", " ", $dateHeure)));

if ($excludeRdv > 0) {
    $stmt = $conn->prepare(
        "SELECT ID_RDV FROM rendez_vous
         WHERE FK_ID_Medecin = ? AND Date_Heure = ? AND Statut != 'ANNULE' AND ID_RDV != ?"
    );
    $stmt->bind_param("isi", $idMedecin, $dateSql, $excludeRdv);
} else {
    $stmt = $conn->prepare(
        "SELECT ID_RDV FROM rendez_vous
         WHERE FK_ID_Medecin = ? AND Date_Heure = ? AND Statut != 'ANNULE'"
    );
    $stmt->bind_param("is", $idMedecin, $dateSql);
}

$stmt->execute();
$res = $stmt->get_result();
$occupe = mysqli_num_rows($res) > 0;
$stmt->close();

echo json_encode([
    "disponible" => !$occupe,
    "message"    => $occupe
        ? "Ce créneau est déjà réservé pour ce médecin. Choisissez un autre horaire."
        : "Créneau disponible !"
]);
?>
