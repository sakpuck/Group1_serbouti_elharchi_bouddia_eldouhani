<?php
// infirmier/chambres.php
// Gestion des Chambres & Lits (conforme au DD, MCD & MCTA : etat_lit = Libre / Occupé / Maintenance)
session_start();

if (!isset($_SESSION["infirmier_id"])) {
    header("Location: login.php");
    exit;
}

require_once "config/database.php";

$activePage = "chambres";
$succes = $_SESSION["inf_flash_success"] ?? "";
$erreur = $_SESSION["inf_flash_error"] ?? "";
unset($_SESSION["inf_flash_success"], $_SESSION["inf_flash_error"]);

// Les actions CRUD (CREATE / UPDATE / DELETE) sont séparées dans infirmier/actions/lit_*.php

// Charger les chambres
$chambres = [];
$resCh = mysqli_query(
    $conn,
    "SELECT c.ID_Chambre, c.Numero, c.Type AS Type_Chambre, c.Capacite, s.Nom_Service
     FROM chambre c
     LEFT JOIN service s ON c.FK_ID_Service = s.ID_Service
     ORDER BY c.Numero ASC"
);
while ($r = mysqli_fetch_assoc($resCh)) {
    $chambres[] = $r;
}

// Charger tous les lits avec leur chambre, service et patient occupant éventuel
$lits = [];
$stats = ["LIBRE" => 0, "OCCUPE" => 0, "MAINTENANCE" => 0];
$sqlLits = "SELECT l.ID_Lit, l.Numero_Lit AS Code_Lit, l.Etat AS Etat_Lit,
                   c.Numero, c.Type AS Type_Chambre, c.Capacite, s.Nom_Service,
                   p.Nom AS PatNom, p.Prenom AS PatPrenom, h.ID_Hospitalisation
            FROM lit l
            JOIN chambre c ON l.FK_ID_Chambre = c.ID_Chambre
            LEFT JOIN service s ON c.FK_ID_Service = s.ID_Service
            LEFT JOIN hospitalisation h ON h.FK_ID_Lit = l.ID_Lit AND h.Statut = 'EN COURS'
            LEFT JOIN patient p ON h.FK_ID_Patient = p.ID_Patient
            ORDER BY c.Numero ASC, l.Numero_Lit ASC";
$resL = mysqli_query($conn, $sqlLits);
while ($r = mysqli_fetch_assoc($resL)) {
    $lits[] = $r;
    if (isset($stats[$r["Etat_Lit"]])) {
        $stats[$r["Etat_Lit"]]++;
    }
}

function badgeLit($etat) {
    switch ($etat) {
        case "LIBRE":       return "badge-success";
        case "OCCUPE":      return "badge-danger";
        case "MAINTENANCE": return "badge-warning";
        default:            return "badge-neutral";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chambres &amp; Lits — Espace Infirmier</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/app.js" defer></script>
    <script src="js/infirmier.js" defer></script>
</head>
<body>
    <div class="app-layout">
        <?php include("includes/navbar.php"); ?>

        <main class="main-content">
            <div class="topbar">
                <div class="topbar-left">
                    <button type="button" class="menu-toggle" id="menuToggle">☰</button>
                    <div>
                        <h1 class="page-title">Chambres &amp; Lits</h1>
                        <p class="page-subtitle">Disponibilité des lits en temps réel (Libre / Occupé / Maintenance)</p>
                    </div>
                </div>
                <a href="hospitalisations.php" class="btn btn-primary">+ Admettre un patient</a>
            </div>

            <?php if ($succes !== ""): ?>
                <div class="alert alert-success alert-auto-hide"><?php echo htmlspecialchars($succes); ?></div>
            <?php endif; ?>
            <?php if ($erreur !== ""): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($erreur); ?></div>
            <?php endif; ?>

            <section class="stats-grid">
                <div class="stat-card teal">
                    <div class="stat-label">Lits libres</div>
                    <div class="stat-value"><?php echo $stats["LIBRE"]; ?></div>
                    <div class="stat-sub">Disponibles pour admission</div>
                </div>
                <div class="stat-card red">
                    <div class="stat-label">Lits occupés</div>
                    <div class="stat-value"><?php echo $stats["OCCUPE"]; ?></div>
                    <div class="stat-sub">Patients hospitalisés</div>
                </div>
                <div class="stat-card amber">
                    <div class="stat-label">En maintenance</div>
                    <div class="stat-value"><?php echo $stats["MAINTENANCE"]; ?></div>
                    <div class="stat-sub">Indisponibles temporairement</div>
                </div>
            </section>

            <!-- Liste des lits -->
            <section class="panel">
                <div class="panel-header">
                    <h2>État de tous les lits</h2>
                    <span id="litCount" style="font-size: 0.85rem; color: var(--muted); font-weight: 600;"></span>
                </div>

                <div class="table-wrap">
                    <table id="litsTable">
                        <thead>
                            <tr>
                                <th>Code Lit</th>
                                <th>Chambre</th>
                                <th>Type</th>
                                <th>Service</th>
                                <th>Patient occupant</th>
                                <th>État</th>
                                <th>Changer l'état</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lits as $l): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($l["Code_Lit"]); ?></strong></td>
                                    <td><span class="badge badge-info">Ch. <?php echo (int) $l["Numero"]; ?></span></td>
                                    <td><?php echo htmlspecialchars($l["Type_Chambre"]); ?></td>
                                    <td><?php echo htmlspecialchars($l["Nom_Service"] ?: "Général"); ?></td>
                                    <td>
                                        <?php if (!empty($l["PatNom"])): ?>
                                            <strong><?php echo htmlspecialchars($l["PatPrenom"] . " " . $l["PatNom"]); ?></strong>
                                        <?php else: ?>
                                            <span style="color: var(--muted);">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo badgeLit($l["Etat_Lit"]); ?>">
                                            <?php echo htmlspecialchars($l["Etat_Lit"]); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
                                            <form method="post" action="actions/lit_update.php" style="display: flex; gap: 6px; align-items: center;">
                                                <input type="hidden" name="id_lit" value="<?php echo (int) $l["ID_Lit"]; ?>">
                                                <select name="etat_lit" style="padding: 5px 8px; font-size: 0.82rem; max-width: 130px;">
                                                    <?php foreach (["LIBRE", "OCCUPE", "MAINTENANCE"] as $et): ?>
                                                        <option value="<?php echo $et; ?>" <?php echo ($l["Etat_Lit"] === $et) ? "selected" : ""; ?>>
                                                            <?php echo $et; ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="btn btn-outline btn-sm">OK</button>
                                            </form>
                                            <?php if ($l["Etat_Lit"] !== "OCCUPE"): ?>
                                                <form method="post" action="actions/lit_delete.php" class="confirm-form" data-confirm="Supprimer ce lit ?">
                                                    <input type="hidden" name="id_lit" value="<?php echo (int) $l["ID_Lit"]; ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm">Suppr.</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Ajouter un lit -->
            <section class="panel" style="max-width: 640px;">
                <div class="panel-header">
                    <h2>Ajouter un nouveau lit dans une chambre</h2>
                </div>
                <div class="panel-body">
                    <form method="post" action="actions/lit_create.php">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="fk_chambre">Chambre *</label>
                                <select id="fk_chambre" name="fk_chambre" required>
                                    <option value="">-- Choisir --</option>
                                    <?php foreach ($chambres as $c): ?>
                                        <option value="<?php echo (int) $c["ID_Chambre"]; ?>">
                                            Ch. <?php echo (int) $c["Numero"]; ?> — <?php echo htmlspecialchars($c["Type_Chambre"] . " (" . ($c["Nom_Service"] ?: "Général") . ")"); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="code_lit">Code du lit *</label>
                                <input type="text" id="code_lit" name="code_lit" placeholder="Ex: CH210-L3" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Ajouter ce lit</button>
                    </form>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
