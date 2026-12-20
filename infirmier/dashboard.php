<?php
// infirmier/dashboard.php
session_start();

if (!isset($_SESSION["infirmier_id"])) {
    header("Location: login.php");
    exit;
}

require_once "config/database.php";
require_once "classes/Infirmier.php";
require_once "classes/Soin.php";

$infirmierId = (int) $_SESSION["infirmier_id"];
$activePage  = "dashboard";

$infirmier = Infirmier::selectById($conn, $infirmierId);
if (!$infirmier) {
    header("Location: logout.php");
    exit;
}

// 1. Nombre d'hospitalisations en cours + Lits libres/total
$resHospCount = mysqli_query($conn, "SELECT COUNT(*) AS nb FROM hospitalisation WHERE Statut = 'EN COURS'");
$nbHospEnCours = (int) (mysqli_fetch_assoc($resHospCount)["nb"] ?? 0);

$resLitsStats = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total, SUM(CASE WHEN Etat = 'LIBRE' THEN 1 ELSE 0 END) AS libres FROM lit"
);
$litsStats = mysqli_fetch_assoc($resLitsStats);
$litsLibresCount = (int) ($litsStats["libres"] ?? 0);
$litsTotalCount  = (int) ($litsStats["total"] ?? 0);

// 2. Soins réalisés par cet infirmier
$mesSoins = Soin::getByInfirmier($conn, $infirmierId);
$nbMesSoins = count($mesSoins);

// 3. Nombre de patients distincts suivis par cet infirmier (via soins)
$patientsUniques = [];
foreach ($mesSoins as $s) {
    $patientsUniques[$s["ID_Patient"]] = true;
}
$nbPatientsSuivis = count($patientsUniques);

// 4. Hospitalisations en cours (aperçu)
$hospsEnCours = [];
$sqlHosp = "SELECT h.ID_Hospitalisation, h.Numero_Chambre, h.Date_Admission, h.Motif, h.Statut,
                   p.Nom AS PatNom, p.Prenom AS PatPrenom, d.Groupe_Sanguin, d.Allergies
            FROM hospitalisation h
            JOIN patient p ON h.FK_ID_Patient = p.ID_Patient
            LEFT JOIN dossier_medical d ON d.FK_ID_Patient = p.ID_Patient
            WHERE h.Statut = 'EN COURS'
            ORDER BY h.Date_Admission DESC
            LIMIT 5";
$resHosp = mysqli_query($conn, $sqlHosp);
while ($row = mysqli_fetch_assoc($resHosp)) {
    $hospsEnCours[] = $row;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Infirmier — CH KARDIà</title>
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
                            Bonjour, <?php echo htmlspecialchars($infirmier["Prenom"] . " " . $infirmier["Nom"]); ?>
                        </h1>
                        <p class="page-subtitle">
                            Service : <strong><?php echo htmlspecialchars($infirmier["Service"]); ?></strong> —
                            <span id="liveDate"></span>
                        </p>
                    </div>
                </div>
                <a href="soins.php" class="btn btn-primary">+ Enregistrer un soin</a>
            </div>

            <!-- 4 Cartes KPI Infirmier -->
            <section class="stats-grid">
                <div class="stat-card teal">
                    <div class="stat-label">Hospitalisations en cours</div>
                    <div class="stat-value"><?php echo $nbHospEnCours; ?></div>
                    <div class="stat-sub">Chambres actuellement occupées</div>
                </div>

                <div class="stat-card blue">
                    <div class="stat-label">Mes soins enregistrés</div>
                    <div class="stat-value"><?php echo $nbMesSoins; ?></div>
                    <div class="stat-sub">Actes infirmiers saisis</div>
                </div>

                <div class="stat-card amber">
                    <div class="stat-label">Lits disponibles</div>
                    <div class="stat-value"><?php echo $litsLibresCount; ?> / <?php echo $litsTotalCount; ?></div>
                    <div class="stat-sub"><a href="chambres.php" style="color: var(--primary); font-weight: 600; text-decoration: none;">Gérer chambres &amp; lits →</a></div>
                </div>

                <div class="stat-card <?php echo ($infirmier["Statut"] === "ASSIGNE") ? "teal" : "red"; ?>">
                    <div class="stat-label">Mon statut d'affectation</div>
                    <div class="stat-value" style="font-size: 1.5rem;">
                        <?php echo htmlspecialchars($infirmier["Statut"] ?: "NON ASSIGNE"); ?>
                    </div>
                    <div class="stat-sub">Service <?php echo htmlspecialchars($infirmier["Service"]); ?></div>
                </div>
            </section>

            <!-- Hospitalisations en cours -->
            <section class="panel">
                <div class="panel-header">
                    <h2>Patients hospitalisés en cours</h2>
                    <a href="hospitalisations.php" class="btn btn-outline btn-sm">Voir toutes les hospitalisations</a>
                </div>
                <div class="table-wrap">
                    <?php if (empty($hospsEnCours)): ?>
                        <div class="empty-state">Aucune hospitalisation en cours actuellement.</div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Chambre</th>
                                    <th>Patient</th>
                                    <th>Groupe / Allergies</th>
                                    <th>Motif</th>
                                    <th>Admission</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($hospsEnCours as $h): ?>
                                    <tr>
                                        <td><span class="badge badge-info">Ch. <?php echo (int) $h["Numero_Chambre"]; ?></span></td>
                                        <td><strong><?php echo htmlspecialchars($h["PatPrenom"] . " " . $h["PatNom"]); ?></strong></td>
                                        <td>
                                            <?php if (!empty($h["Groupe_Sanguin"])): ?>
                                                <span class="blood-badge"><?php echo htmlspecialchars($h["Groupe_Sanguin"]); ?></span>
                                            <?php endif; ?>
                                            <small style="color: var(--muted); display:block; margin-top:3px;">
                                                <?php echo htmlspecialchars($h["Allergies"] ?: "Allergies non renseignées"); ?>
                                            </small>
                                        </td>
                                        <td><?php echo htmlspecialchars($h["Motif"] ?: "—"); ?></td>
                                        <td><?php echo date("d/m/Y H:i", strtotime($h["Date_Admission"])); ?></td>
                                        <td>
                                            <a href="soins.php?hosp=<?php echo (int) $h["ID_Hospitalisation"]; ?>" class="btn btn-primary btn-sm">
                                                + Soin
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Derniers soins réalisés par l'infirmier -->
            <section class="panel">
                <div class="panel-header">
                    <h2>Mes derniers soins réalisés</h2>
                    <a href="soins.php" class="btn btn-outline btn-sm">Gérer mes soins</a>
                </div>
                <div class="table-wrap">
                    <?php if (empty($mesSoins)): ?>
                        <div class="empty-state">
                            Vous n'avez pas encore enregistré de soin infirmier.
                            <div style="margin-top: 12px;">
                                <a href="soins.php" class="btn btn-primary btn-sm">+ Ajouter mon premier soin</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Patient (Chambre)</th>
                                    <th>Type de soin</th>
                                    <th>Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($mesSoins, 0, 5) as $s): ?>
                                    <tr>
                                        <td><?php echo date("d/m/Y H:i", strtotime($s["Date_Soin"])); ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($s["PatPrenom"] . " " . $s["PatNom"]); ?></strong>
                                            <span class="badge badge-info" style="margin-left: 6px;">Ch. <?php echo (int) $s["Numero_Chambre"]; ?></span>
                                        </td>
                                        <td><strong><?php echo htmlspecialchars($s["Type_Soin"]); ?></strong></td>
                                        <td><?php echo htmlspecialchars($s["Description"]); ?></td>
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
