<?php
// pages/dashboard.php
session_start();

if (!isset($_SESSION["patient_id"])) {
    header("Location: login.php");
    exit;
}

require_once "config/database.php";
require_once "classes/Patient.php";

$patientId = (int) $_SESSION["patient_id"];
$activePage = "dashboard";

// 1. Infos du patient connecté (POO)
$patient = Patient::selectById($conn, $patientId);
if (!$patient) {
    header("Location: logout.php");
    exit;
}

// 2. Dossier médical du patient (si existant)
$stmtDossier = $conn->prepare("SELECT * FROM dossier_medical WHERE FK_ID_Patient = ?");
$stmtDossier->bind_param("i", $patientId);
$stmtDossier->execute();
$resDossier = $stmtDossier->get_result();
$dossier = (mysqli_num_rows($resDossier) > 0) ? mysqli_fetch_assoc($resDossier) : null;
$stmtDossier->close();

// 3. Statistiques des rendez-vous
$stmtRdvCount = $conn->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN Statut IN ('EN ATTENTE', 'CONFIRME') THEN 1 ELSE 0 END) AS actifs
     FROM rendez_vous
     WHERE FK_ID_Patient = ?"
);
$stmtRdvCount->bind_param("i", $patientId);
$stmtRdvCount->execute();
$statsRdv = mysqli_fetch_assoc($stmtRdvCount->get_result());
$stmtRdvCount->close();

// 4. Derniers rendez-vous (avec nom du médecin et spécialité)
$stmtRdvs = $conn->prepare(
    "SELECT r.ID_RDV, r.Date_Heure, r.Motif, r.Statut,
            m.Nom AS Medecin_Nom, m.Prenom AS Medecin_Prenom,
            s.Nom_Specialite
     FROM rendez_vous r
     JOIN medecin m ON r.FK_ID_Medecin = m.ID_Medecin
     JOIN specialite s ON m.FK_ID_Specialite = s.ID_Specialite
     WHERE r.FK_ID_Patient = ?
     ORDER BY r.Date_Heure DESC
     LIMIT 5"
);
$stmtRdvs->bind_param("i", $patientId);
$stmtRdvs->execute();
$resRdvs = $stmtRdvs->get_result();
$derniersRdvs = [];
while ($row = mysqli_fetch_assoc($resRdvs)) {
    $derniersRdvs[] = $row;
}
$stmtRdvs->close();

// 5. Statistiques et dernières factures
$stmtFactStats = $conn->prepare(
    "SELECT
        COUNT(*) AS total_factures,
        SUM(CASE WHEN Statut = 'NON PAYE' THEN 1 ELSE 0 END) AS nb_impayees,
        COALESCE(SUM(CASE WHEN Statut = 'NON PAYE' THEN Montant ELSE 0 END), 0) AS montant_impaye
     FROM facture
     WHERE FK_ID_Patient = ?"
);
$stmtFactStats->bind_param("i", $patientId);
$stmtFactStats->execute();
$statsFact = mysqli_fetch_assoc($stmtFactStats->get_result());
$stmtFactStats->close();

$stmtFacts = $conn->prepare(
    "SELECT ID_Facture, Montant, Date_Facture, Mode_De_Paiement, Statut
     FROM facture
     WHERE FK_ID_Patient = ?
     ORDER BY Date_Facture DESC
     LIMIT 5"
);
$stmtFacts->bind_param("i", $patientId);
$stmtFacts->execute();
$resFacts = $stmtFacts->get_result();
$dernieresFactures = [];
while ($row = mysqli_fetch_assoc($resFacts)) {
    $dernieresFactures[] = $row;
}
$stmtFacts->close();

// Petite fonction PHP pour choisir la couleur du badge selon le statut
function classeBadge($statut) {
    switch ($statut) {
        case "CONFIRME":
        case "PAYE":
            return "badge-success";
        case "EN ATTENTE":
            return "badge-warning";
        case "ANNULE":
        case "NON PAYE":
            return "badge-danger";
        case "ACHEVE":
            return "badge-info";
        default:
            return "badge-neutral";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Espace Patient</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/app.js" defer></script>
</head>
<body>
    <div class="app-layout">
        <?php include("includes/navbar.php"); ?>

        <main class="main-content">
            <div class="topbar">
                <div class="topbar-left">
                    <button type="button" class="menu-toggle" id="menuToggle">☰</button>
                    <div>
                        <h1 class="page-title">
                            Bonjour, <?php echo htmlspecialchars($patient["Prenom"] . " " . $patient["Nom"]); ?>
                        </h1>
                        <p class="page-subtitle" id="liveDate">Bienvenue dans votre espace patient</p>
                    </div>
                </div>
                <a href="rendez_vous.php" class="btn btn-primary">+ Prendre un rendez-vous</a>
            </div>

            <!-- 4 Cartes de résumé (KPI) -->
            <section class="stats-grid">
                <div class="stat-card teal">
                    <div class="stat-label">Rendez-vous actifs</div>
                    <div class="stat-value"><?php echo (int) ($statsRdv["actifs"] ?? 0); ?></div>
                    <div class="stat-sub">Sur <?php echo (int) ($statsRdv["total"] ?? 0); ?> rendez-vous au total</div>
                </div>

                <div class="stat-card red">
                    <div class="stat-label">Factures impayées</div>
                    <div class="stat-value"><?php echo (int) ($statsFact["nb_impayees"] ?? 0); ?></div>
                    <div class="stat-sub">
                        Montant dû : <strong><?php echo number_format((float) $statsFact["montant_impaye"], 2, ",", " "); ?> DH</strong>
                    </div>
                </div>

                <div class="stat-card blue">
                    <div class="stat-label">Dossier médical</div>
                    <div class="stat-value">
                        <?php echo $dossier ? htmlspecialchars($dossier["Groupe_Sanguin"]) : "—"; ?>
                    </div>
                    <div class="stat-sub">
                        <?php echo $dossier ? "Groupe sanguin enregistré" : "Dossier non créé — à compléter"; ?>
                    </div>
                </div>

                <div class="stat-card amber">
                    <div class="stat-label">Assurance</div>
                    <div class="stat-value" style="font-size: 22px;">
                        <?php echo htmlspecialchars($patient["Type_Assurance"] ?: "Aucune"); ?>
                    </div>
                    <div class="stat-sub">
                        <?php echo htmlspecialchars($patient["Numero_Assurance"] ?: "Aucun numéro renseigné"); ?>
                    </div>
                </div>
            </section>

            <!-- Grille principale : Derniers RDV + Résumé profil -->
            <section class="dashboard-grid">
                <div class="panel">
                    <div class="panel-header">
                        <h2>Mes derniers rendez-vous</h2>
                        <a href="rendez_vous.php" class="btn btn-outline btn-sm">Voir tout</a>
                    </div>
                    <div class="table-wrap">
                        <?php if (empty($derniersRdvs)): ?>
                            <div class="empty-state">
                                <p>Vous n'avez aucun rendez-vous pour le moment.</p>
                                <a href="rendez_vous.php" class="btn btn-primary btn-sm" style="margin-top: 12px;">
                                    Prendre mon premier RDV
                                </a>
                            </div>
                        <?php else: ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Date & Heure</th>
                                        <th>Médecin</th>
                                        <th>Spécialité</th>
                                        <th>Motif</th>
                                        <th>Statut</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($derniersRdvs as $rdv): ?>
                                        <tr>
                                            <td><?php echo date("d/m/Y H:i", strtotime($rdv["Date_Heure"])); ?></td>
                                            <td>Dr. <?php echo htmlspecialchars($rdv["Medecin_Nom"] . " " . $rdv["Medecin_Prenom"]); ?></td>
                                            <td><?php echo htmlspecialchars($rdv["Nom_Specialite"]); ?></td>
                                            <td><?php echo htmlspecialchars($rdv["Motif"] ?: "—"); ?></td>
                                            <td>
                                                <span class="badge <?php echo classeBadge($rdv["Statut"]); ?>">
                                                    <?php echo htmlspecialchars($rdv["Statut"]); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-header">
                        <h2>Mon profil rapide</h2>
                        <a href="dossier.php" class="btn btn-outline btn-sm">Modifier</a>
                    </div>
                    <div class="panel-body">
                        <ul class="info-list">
                            <li><span>Âge</span><strong><?php echo (int) $patient["Age"]; ?> ans</strong></li>
                            <li><span>Sexe</span><strong><?php echo ($patient["Sexe"] === "F") ? "Féminin" : "Masculin"; ?></strong></li>
                            <li><span>Téléphone</span><strong><?php echo htmlspecialchars($patient["Telephone"]); ?></strong></li>
                            <li><span>Email</span><strong><?php echo htmlspecialchars($patient["Email"] ?: "—"); ?></strong></li>
                            <li><span>Travail</span><strong><?php echo htmlspecialchars($patient["Type_Travail"] ?: "Non précisé"); ?></strong></li>
                            <li>
                                <span>Allergies</span>
                                <strong><?php echo $dossier ? htmlspecialchars($dossier["Allergies"]) : "Non renseigné"; ?></strong>
                            </li>
                        </ul>
                    </div>
                </div>
            </section>

            <!-- Dernières factures -->
            <section class="panel">
                <div class="panel-header">
                    <h2>Mes dernières factures</h2>
                    <a href="factures.php" class="btn btn-outline btn-sm">Voir toutes mes factures</a>
                </div>
                <div class="table-wrap">
                    <?php if (empty($dernieresFactures)): ?>
                        <div class="empty-state">
                            <p>Aucune facture enregistrée sur votre compte.</p>
                        </div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>N° Facture</th>
                                    <th>Date</th>
                                    <th>Mode de paiement</th>
                                    <th>Montant</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dernieresFactures as $fact): ?>
                                    <tr>
                                        <td>#FAC-<?php echo (int) $fact["ID_Facture"]; ?></td>
                                        <td><?php echo date("d/m/Y", strtotime($fact["Date_Facture"])); ?></td>
                                        <td><?php echo htmlspecialchars($fact["Mode_De_Paiement"]); ?></td>
                                        <td><strong><?php echo number_format((float) $fact["Montant"], 2, ",", " "); ?> DH</strong></td>
                                        <td>
                                            <span class="badge <?php echo classeBadge($fact["Statut"]); ?>">
                                                <?php echo htmlspecialchars($fact["Statut"]); ?>
                                            </span>
                                        </td>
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
