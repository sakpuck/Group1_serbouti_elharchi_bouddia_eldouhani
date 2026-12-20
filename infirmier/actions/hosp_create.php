<?php
// infirmier/actions/hosp_create.php — CREATE Hospitalisation (Admission + Lit -> Occupé)
session_start();

if (!isset($_SESSION["infirmier_id"]) || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../hospitalisations.php");
    exit;
}

require_once "../config/database.php";

$idPatient = (int) ($_POST["fk_patient"] ?? 0);
$idLit     = (int) ($_POST["fk_lit"] ?? 0);
$typePaie  = $_POST["type_paiement"] ?? "ESPECE";
$motif     = trim($_POST["motif"] ?? "");
$paiementsValides = ["ESPECE", "BANQUE", "CHEQUE", "ASSURANCE"];

if ($idPatient <= 0 || $idLit <= 0 || strlen($motif) < 3 || !in_array($typePaie, $paiementsValides, true)) {
    $_SESSION["inf_flash_error"] = "Veuillez sélectionner un patient, un lit libre et saisir un motif d'admission.";
    header("Location: ../hospitalisations.php");
    exit;
}

$stLit = $conn->prepare(
    "SELECT l.ID_Lit, l.Etat AS Etat_Lit, c.Numero
     FROM lit l
     JOIN chambre c ON l.FK_ID_Chambre = c.ID_Chambre
     WHERE l.ID_Lit = ?"
);
$stLit->bind_param("i", $idLit);
$stLit->execute();
$litRow = mysqli_fetch_assoc($stLit->get_result());
$stLit->close();

if (!$litRow || $litRow["Etat_Lit"] !== "LIBRE") {
    $_SESSION["inf_flash_error"] = "Ce lit n'est plus libre. Veuillez en choisir un autre.";
} else {
    $numChambre = (int) $litRow["Numero"];
    $stmt = $conn->prepare(
        "INSERT INTO hospitalisation (Type_De_Paiement, Date_Admission, Motif, Numero_Chambre, FK_ID_Lit, Statut, FK_ID_Patient)
         VALUES (?, NOW(), ?, ?, ?, 'EN COURS', ?)"
    );
    $stmt->bind_param("ssiii", $typePaie, $motif, $numChambre, $idLit, $idPatient);

    if ($stmt->execute()) {
        $stmt->close();
        $upLit = $conn->prepare("UPDATE lit SET Etat = 'OCCUPE' WHERE ID_Lit = ?");
        $upLit->bind_param("i", $idLit);
        $upLit->execute();
        $upLit->close();

        $_SESSION["inf_flash_success"] = "Patient admis en Chambre " . $numChambre . " (lit passé à Occupé).";
    } else {
        $_SESSION["inf_flash_error"] = "Erreur lors de l'admission : " . $stmt->error;
        $stmt->close();
    }
}

header("Location: ../hospitalisations.php");
exit;
?>
