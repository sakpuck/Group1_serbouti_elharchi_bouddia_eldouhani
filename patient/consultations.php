<?php
// pages/consultations.php
// Affiche les consultations réalisées par les médecins pour le patient connecté
// + les ordonnances / médicaments prescrits lors de chaque consultation
session_start();

if (!isset($_SESSION["patient_id"])) {
    header("Location: login.php");
    exit;
}

require_once "config/database.php";

$patientId  = (int) $_SESSION["patient_id"];
$activePage = "consultations";

// 1. Récupérer toutes les consultations du patient (JOIN rendez_vous -> medecin -> specialite)
$stmt = $conn->prepare(
    "SELECT c.ID_Consultation, c.Date_Consultation, c.Diagnostic, c.Observation,
            r.ID_RDV, r.Date_Heure AS Date_RDV, r.Motif,
            m.Nom AS MedNom, m.Prenom AS MedPrenom, m.Telephone AS MedTel, m.Email AS MedEmail,
            s.Nom_Specialite
     FROM consultation c
     JOIN rendez_vous r ON c.FK_ID_RDV = r.ID_RDV
     JOIN medecin m ON r.FK_ID_Medecin = m.ID_Medecin
     JOIN specialite s ON m.FK_ID_Specialite = s.ID_Specialite
     WHERE r.FK_ID_Patient = ?
     ORDER BY c.Date_Consultation DESC"
);
$stmt->bind_param("i", $patientId);
$stmt->execute();
$res = $stmt->get_result();

$consultations = [];
$specialites = [];
while ($row = mysqli_fetch_assoc($res)) {
    $consultations[] = $row;
    if (!in_array($row["Nom_Specialite"], $specialites, true)) {
        $specialites[] = $row["Nom_Specialite"];
    }
}
$stmt->close();

// 2. Récupérer toutes les prescriptions liées aux consultations de ce patient, regroupées par ID_Consultation
$prescriptionsParConsult = [];
$stmtPresc = $conn->prepare(
    "SELECT p.FK_ID_Consultation, p.Posologie, p.Duree_Traitement, p.Commentaire,
            med.Nom AS MedocNom, med.Dosage, med.Forme
     FROM prescription p
     JOIN consultation c ON p.FK_ID_Consultation = c.ID_Consultation
     JOIN rendez_vous r ON c.FK_ID_RDV = r.ID_RDV
     JOIN medicament med ON p.FK_ID_Medicament = med.ID_Medicament
     WHERE r.FK_ID_Patient = ?
     ORDER BY p.Date_Prescription DESC"
);
$stmtPresc->bind_param("i", $patientId);
$stmtPresc->execute();
$resPresc = $stmtPresc->get_result();
while ($row = mysqli_fetch_assoc($resPresc)) {
    $cid = (int) $row["FK_ID_Consultation"];
    $prescriptionsParConsult[$cid][] = $row;
}
$stmtPresc->close();

// 3. Demandes & Résultats d'Analyses Biologiques (MCC Flux [8] & MCTA OP_ANAL)
$analysesPatient = [];
$stmtAna = $conn->prepare(
    "SELECT da.ID_Demande, da.Date_Demande, da.Statut,
            a.Nom_Analyse, a.Description,
            m.Nom AS MedNom, m.Prenom AS MedPrenom,
            ra.Valeur, ra.Unite, ra.Date_Resultat
     FROM demande_analyse da
     JOIN medecin m ON da.FK_ID_Medecin = m.ID_Medecin
     LEFT JOIN resultat_analyse ra ON ra.FK_ID_Demande = da.ID_Demande
     LEFT JOIN analyse a ON ra.FK_ID_Analyse = a.ID_Analyse
     WHERE da.FK_ID_Patient = ?
     ORDER BY da.Date_Demande DESC"
);
$stmtAna->bind_param("i", $patientId);
$stmtAna->execute();
$resAna = $stmtAna->get_result();
while ($ra = mysqli_fetch_assoc($resAna)) {
    $analysesPatient[] = $ra;
}
$stmtAna->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes consultations — CH KARDIà</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/app.js" defer></script>
    <script src="js/consultations.js" defer></script>
</head>
<body>
    <div class="app-layout">
        <?php include("includes/navbar.php"); ?>

        <main class="main-content">
            <div class="topbar">
                <div class="topbar-left">
                    <button type="button" class="menu-toggle" id="menuToggle">☰</button>
                    <div>
                        <h1 class="page-title">Mes Consultations Médicales</h1>
                        <p class="page-subtitle">Diagnostics, observations et ordonnances rédigés par vos médecins</p>
                    </div>
                </div>
                <button type="button" id="btnImprimerConsult" class="btn btn-outline no-print">
                    Imprimer l'historique
                </button>
            </div>

            <!-- Filtres JS -->
            <?php if (!empty($consultations)): ?>
                <section class="panel no-print">
                    <div class="panel-body" style="padding: 16px 20px;">
                        <div class="toolbar" style="margin-bottom: 0; justify-content: space-between;">
                            <div style="display: flex; gap: 12px; flex-wrap: wrap; flex: 1;">
                                <input type="text" id="searchConsult" placeholder="Rechercher un médecin, diagnostic, médicament...">
                                <select id="filterSpecConsult">
                                    <option value="ALL">Toutes les spécialités</option>
                                    <?php foreach ($specialites as $sp): ?>
                                        <option value="<?php echo htmlspecialchars($sp); ?>">
                                            <?php echo htmlspecialchars($sp); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <span id="consultCount" style="font-size: 0.85rem; color: var(--muted); font-weight: 600;"></span>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <!-- Liste des consultations -->
            <?php if (empty($consultations)): ?>
                <section class="panel">
                    <div class="empty-state">
                        <p style="font-size: 1rem; margin-bottom: 8px;">Aucune consultation médicale n'a encore été enregistrée par un médecin pour votre compte.</p>
                        <p style="font-size: 0.88rem;">Dès qu'un médecin complète la consultation liée à l'un de vos rendez-vous, son diagnostic et son ordonnance apparaîtront automatiquement ici.</p>
                        <a href="rendez_vous.php" class="btn btn-primary btn-sm" style="margin-top: 14px;">Voir mes rendez-vous</a>
                    </div>
                </section>
            <?php else: ?>
                <?php foreach ($consultations as $c):
                    $cid = (int) $c["ID_Consultation"];
                    $prescs = $prescriptionsParConsult[$cid] ?? [];
                    $searchData = $c["MedNom"] . " " . $c["MedPrenom"] . " " . $c["Nom_Specialite"] . " " .
                                  ($c["Diagnostic"] ?? "") . " " . ($c["Observation"] ?? "") . " " . ($c["Motif"] ?? "");
                    foreach ($prescs as $pr) {
                        $searchData .= " " . $pr["MedocNom"];
                    }
                ?>
                    <article
                        class="panel consult-card"
                        id="consult-<?php echo $cid; ?>"
                        data-consult-card
                        data-spec="<?php echo htmlspecialchars($c["Nom_Specialite"]); ?>"
                        data-search="<?php echo htmlspecialchars($searchData); ?>"
                    >
                        <div class="panel-header">
                            <div>
                                <h2 style="margin-bottom: 2px;">
                                    Dr. <?php echo htmlspecialchars($c["MedPrenom"] . " " . $c["MedNom"]); ?>
                                    <span class="badge badge-info" style="margin-left: 8px; vertical-align: middle;">
                                        <?php echo htmlspecialchars($c["Nom_Specialite"]); ?>
                                    </span>
                                </h2>
                                <small style="color: var(--muted);">
                                    Consultation #<?php echo $cid; ?> (RDV #<?php echo (int) $c["ID_RDV"]; ?>) —
                                    <?php echo date("d/m/Y à H:i", strtotime($c["Date_Consultation"])); ?>
                                </small>
                            </div>
                            <span class="badge badge-success">Consultation terminée</span>
                        </div>

                        <div class="panel-body">
                            <ul class="info-list" style="margin-bottom: 16px;">
                                <li>
                                    <span>Motif du rendez-vous</span>
                                    <strong><?php echo htmlspecialchars($c["Motif"] ?: "Non précisé"); ?></strong>
                                </li>
                                <li>
                                    <span>Diagnostic du médecin</span>
                                    <strong style="color: var(--primary-dark); text-align: right;">
                                        <?php echo htmlspecialchars($c["Diagnostic"] ?: "Aucun diagnostic renseigné"); ?>
                                    </strong>
                                </li>
                                <li>
                                    <span>Observation &amp; recommandations</span>
                                    <span style="color: var(--text); text-align: right; max-width: 65%;">
                                        <?php echo htmlspecialchars($c["Observation"] ?: "Aucune observation"); ?>
                                    </span>
                                </li>
                                <li>
                                    <span>Contact médecin</span>
                                    <strong>
                                        <?php echo htmlspecialchars($c["MedTel"]); ?>
                                        <?php if (!empty($c["MedEmail"])): ?>
                                            • <?php echo htmlspecialchars($c["MedEmail"]); ?>
                                        <?php endif; ?>
                                    </strong>
                                </li>
                            </ul>

                            <!-- Ordonnance associée à cette consultation -->
                            <div style="background: #f8fafc; border: 1px solid var(--border); border-radius: 14px; padding: 14px 16px;">
                                <h3 style="font-size: 1rem; margin-bottom: 10px; color: var(--primary-dark);">
                                    Ordonnance / Médicaments prescrits (<?php echo count($prescs); ?>)
                                </h3>
                                <?php if (empty($prescs)): ?>
                                    <p style="font-size: 0.88rem; color: var(--muted);">Aucun médicament prescrit lors de cette consultation.</p>
                                <?php else: ?>
                                    <div class="table-wrap">
                                        <table>
                                            <thead>
                                                <tr>
                                                    <th>Médicament</th>
                                                    <th>Forme &amp; Dosage</th>
                                                    <th>Posologie</th>
                                                    <th>Durée</th>
                                                    <th>Commentaire</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($prescs as $pr): ?>
                                                    <tr>
                                                        <td><strong><?php echo htmlspecialchars($pr["MedocNom"]); ?></strong></td>
                                                        <td><?php echo htmlspecialchars(($pr["Forme"] ? $pr["Forme"] . " — " : "") . $pr["Dosage"]); ?></td>
                                                        <td><?php echo htmlspecialchars($pr["Posologie"]); ?></td>
                                                        <td><?php echo htmlspecialchars($pr["Duree_Traitement"]); ?></td>
                                                        <td><?php echo htmlspecialchars($pr["Commentaire"] ?: "—"); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
            <!-- Demandes & Résultats d'Analyses Biologiques (MCC Flux [8] & MCTA OP_ANAL) -->
            <section class="panel">
                <div class="panel-header">
                    <h2>Mes Analyses Biologiques &amp; Résultats (Laboratoire)</h2>
                </div>
                <div class="table-wrap">
                    <?php if (empty($analysesPatient)): ?>
                        <div class="empty-state">Aucune analyse biologique enregistrée pour le moment.</div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Date demande</th>
                                    <th>Analyse</th>
                                    <th>Prescrite par</th>
                                    <th>Statut</th>
                                    <th>Résultat</th>
                                    <th>Date résultat</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($analysesPatient as $an): ?>
                                    <tr>
                                        <td><?php echo date("d/m/Y H:i", strtotime($an["Date_Demande"])); ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($an["Nom_Analyse"]); ?></strong>
                                            <?php if (!empty($an["Description"])): ?>
                                                <small style="display:block; color: var(--muted);"><?php echo htmlspecialchars($an["Description"]); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>Dr. <?php echo htmlspecialchars($an["MedPrenom"] . " " . $an["MedNom"]); ?></td>
                                        <td>
                                            <span class="badge <?php echo ($an["Statut"] === "Validé") ? "badge-success" : "badge-warning"; ?>">
                                                <?php echo htmlspecialchars($an["Statut"]); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (!empty($an["Valeur"])): ?>
                                                <strong style="color: var(--primary-dark);">
                                                    <?php echo htmlspecialchars($an["Valeur"] . " " . ($an["Unite"] ?? "")); ?>
                                                </strong>
                                            <?php else: ?>
                                                <span style="color: var(--muted);">En attente</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo !empty($an["Date_Resultat"]) ? date("d/m/Y H:i", strtotime($an["Date_Resultat"])) : "—"; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
