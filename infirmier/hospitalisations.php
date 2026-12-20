<?php
// infirmier/hospitalisations.php
// Conforme au MOTA & MCTA :
// - P_ORGAN_ADMISSION : Admettre un patient sur un lit libre (Lit -> Occupé)
// - P_ORGAN_AUTORISATION_SORTIE : Valider la sortie (Statut -> TERMINE, Date_Sortie = NOW(), Lit -> Libre, Avis de Facture généré)
session_start();

if (!isset($_SESSION["infirmier_id"])) {
    header("Location: login.php");
    exit;
}

require_once "config/database.php";

$activePage = "hospitalisations";
$succes = $_SESSION["inf_flash_success"] ?? "";
$erreur = $_SESSION["inf_flash_error"] ?? "";
unset($_SESSION["inf_flash_success"], $_SESSION["inf_flash_error"]);

// Les actions CRUD (admission / sortie) sont séparées dans infirmier/actions/hosp_*.php

// Charger la liste des patients et des lits libres pour le formulaire d'admission
$patientsList = [];
$resP = mysqli_query($conn, "SELECT ID_Patient, Nom, Prenom, Telephone FROM patient ORDER BY Nom ASC");
while ($r = mysqli_fetch_assoc($resP)) { $patientsList[] = $r; }

$litsLibres = [];
$resL = mysqli_query(
    $conn,
    "SELECT l.ID_Lit, l.Numero_Lit AS Code_Lit, c.Numero, c.Type AS Type_Chambre, s.Nom_Service
     FROM lit l
     JOIN chambre c ON l.FK_ID_Chambre = c.ID_Chambre
     LEFT JOIN service s ON c.FK_ID_Service = s.ID_Service
     WHERE l.Etat = 'LIBRE'
     ORDER BY c.Numero ASC, l.Numero_Lit ASC"
);
while ($r = mysqli_fetch_assoc($resL)) { $litsLibres[] = $r; }

// Charger toutes les hospitalisations
$sql = "SELECT h.ID_Hospitalisation, h.Numero_Chambre, h.Date_Admission, h.Date_Sortie,
               h.Motif, h.Statut, h.Type_De_Paiement, l.Numero_Lit AS Code_Lit,
               p.Nom AS PatNom, p.Prenom AS PatPrenom, p.Telephone AS PatTel,
               d.Groupe_Sanguin, d.Allergies,
               (SELECT COUNT(*) FROM soin s WHERE s.FK_ID_Hospitalisation = h.ID_Hospitalisation) AS Nb_Soins
        FROM hospitalisation h
        JOIN patient p ON h.FK_ID_Patient = p.ID_Patient
        LEFT JOIN lit l ON h.FK_ID_Lit = l.ID_Lit
        LEFT JOIN dossier_medical d ON d.FK_ID_Patient = p.ID_Patient
        ORDER BY FIELD(h.Statut, 'EN COURS', 'TERMINE', 'ANNULE'), h.Date_Admission DESC";
$res = mysqli_query($conn, $sql);
$hospitalisations = [];
while ($row = mysqli_fetch_assoc($res)) {
    $hospitalisations[] = $row;
}

function badgeHosp($statut) {
    switch ($statut) {
        case "EN COURS": return "badge-warning";
        case "TERMINE":  return "badge-success";
        case "ANNULE":   return "badge-danger";
        default:         return "badge-neutral";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospitalisations — Espace Infirmier</title>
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
                        <h1 class="page-title">Hospitalisations &amp; Sorties</h1>
                        <p class="page-subtitle">Admission sur lit libre, suivi des chambres et autorisation de sortie</p>
                    </div>
                </div>
                <a href="chambres.php" class="btn btn-outline">Voir les lits (<?php echo count($litsLibres); ?> libre(s))</a>
            </div>

            <?php if ($succes !== ""): ?>
                <div class="alert alert-success alert-auto-hide"><?php echo htmlspecialchars($succes); ?></div>
            <?php endif; ?>
            <?php if ($erreur !== ""): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($erreur); ?></div>
            <?php endif; ?>

            <!-- Formulaire d'Admission en chambre (MCTA OP_HOSP) -->
            <section class="panel">
                <div class="panel-header">
                    <h2>Nouvelle admission / Attribution de lit</h2>
                </div>
                <div class="panel-body">
                    <?php if (empty($litsLibres)): ?>
                        <div class="alert alert-error" style="margin-bottom: 0;">
                            Aucun lit libre disponible actuellement. Libérez un lit dans <a href="chambres.php">Chambres &amp; Lits</a>.
                        </div>
                    <?php else: ?>
                        <form method="post" action="actions/hosp_create.php">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="fk_patient">Patient *</label>
                                    <select id="fk_patient" name="fk_patient" required>
                                        <option value="">-- Choisir un patient --</option>
                                        <?php foreach ($patientsList as $p): ?>
                                            <option value="<?php echo (int) $p["ID_Patient"]; ?>">
                                                <?php echo htmlspecialchars($p["Nom"] . " " . $p["Prenom"] . " (" . $p["Telephone"] . ")"); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="fk_lit">Chambre &amp; Lit libre *</label>
                                    <select id="fk_lit" name="fk_lit" required>
                                        <option value="">-- Choisir un lit libre --</option>
                                        <?php foreach ($litsLibres as $l): ?>
                                            <option value="<?php echo (int) $l["ID_Lit"]; ?>">
                                                <?php echo htmlspecialchars($l["Code_Lit"] . " — Ch. " . $l["Numero"] . " (" . $l["Type_Chambre"] . " / " . ($l["Nom_Service"] ?: "Général") . ")"); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="type_paiement">Mode de prise en charge *</label>
                                    <select id="type_paiement" name="type_paiement" required>
                                        <option value="ASSURANCE">ASSURANCE</option>
                                        <option value="BANQUE">BANQUE</option>
                                        <option value="ESPECE">ESPECE</option>
                                        <option value="CHEQUE">CHEQUE</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="motif">Motif d'hospitalisation *</label>
                                    <input type="text" id="motif" name="motif" placeholder="Ex: Surveillance post-opératoire 48h..." required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">Confirmer l'admission</button>
                        </form>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Liste des hospitalisations -->
            <section class="panel">
                <div class="panel-header">
                    <h2>Liste des hospitalisations</h2>
                    <span id="hospCount" style="font-size: 0.85rem; color: var(--muted); font-weight: 600;"></span>
                </div>

                <div class="panel-body" style="padding-bottom: 0;">
                    <div class="toolbar">
                        <input type="text" id="searchHosp" placeholder="Rechercher un patient, chambre, motif...">
                        <select id="filterStatutHosp">
                            <option value="ALL">Tous les statuts</option>
                            <option value="EN COURS">En cours</option>
                            <option value="TERMINE">Terminé</option>
                            <option value="ANNULE">Annulé</option>
                        </select>
                    </div>
                </div>

                <div class="table-wrap">
                    <?php if (empty($hospitalisations)): ?>
                        <div class="empty-state">Aucune hospitalisation enregistrée.</div>
                    <?php else: ?>
                        <table id="hospTable">
                            <thead>
                                <tr>
                                    <th>Chambre / Lit</th>
                                    <th>Patient</th>
                                    <th>Groupe &amp; Allergies</th>
                                    <th>Admission / Sortie</th>
                                    <th>Motif</th>
                                    <th>Soins</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($hospitalisations as $h):
                                    $searchText = $h["PatNom"] . " " . $h["PatPrenom"] . " " . $h["Numero_Chambre"] . " " . ($h["Motif"] ?? "");
                                ?>
                                    <tr
                                        data-filter-row
                                        data-category="<?php echo htmlspecialchars($h["Statut"]); ?>"
                                        data-search="<?php echo htmlspecialchars($searchText); ?>"
                                    >
                                        <td>
                                            <span class="badge badge-info">Ch. <?php echo (int) $h["Numero_Chambre"]; ?></span>
                                            <?php if (!empty($h["Code_Lit"])): ?>
                                                <small style="display:block; color: var(--muted); margin-top: 3px;"><?php echo htmlspecialchars($h["Code_Lit"]); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($h["PatPrenom"] . " " . $h["PatNom"]); ?></strong>
                                            <small style="display:block; color: var(--muted);"><?php echo htmlspecialchars($h["PatTel"]); ?></small>
                                        </td>
                                        <td>
                                            <?php if (!empty($h["Groupe_Sanguin"])): ?>
                                                <span class="blood-badge"><?php echo htmlspecialchars($h["Groupe_Sanguin"]); ?></span>
                                            <?php else: ?>
                                                <span class="badge badge-neutral">—</span>
                                            <?php endif; ?>
                                            <small style="display:block; color: var(--muted); margin-top: 3px;">
                                                <?php echo htmlspecialchars($h["Allergies"] ?: "Non renseigné"); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div>Entrée : <?php echo date("d/m/Y H:i", strtotime($h["Date_Admission"])); ?></div>
                                            <small style="color: var(--muted);">
                                                Sortie : <?php echo $h["Date_Sortie"] ? date("d/m/Y H:i", strtotime($h["Date_Sortie"])) : "En cours"; ?>
                                            </small>
                                        </td>
                                        <td><?php echo htmlspecialchars($h["Motif"] ?: "—"); ?></td>
                                        <td><strong><?php echo (int) $h["Nb_Soins"]; ?></strong></td>
                                        <td>
                                            <span class="badge <?php echo badgeHosp($h["Statut"]); ?>">
                                                <?php echo htmlspecialchars($h["Statut"]); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                                <a href="soins.php?hosp=<?php echo (int) $h["ID_Hospitalisation"]; ?>" class="btn btn-primary btn-sm">
                                                    + Soin
                                                </a>
                                                <?php if ($h["Statut"] === "EN COURS"): ?>
                                                    <form method="post" action="actions/hosp_sortie.php" class="confirm-form" data-confirm="Autoriser la sortie de ce patient ? Le lit sera libéré et la facture émise automatiquement.">
                                                        <input type="hidden" name="id_hospitalisation" value="<?php echo (int) $h["ID_Hospitalisation"]; ?>">
                                                        <button type="submit" class="btn btn-outline btn-sm">Autoriser sortie</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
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
