<?php
// infirmier/patients.php
// Annuaire des patients + consultation rapide de leur dossier médical (groupe sanguin, allergies, traitements)
session_start();

if (!isset($_SESSION["infirmier_id"])) {
    header("Location: login.php");
    exit;
}

require_once "config/database.php";

$activePage = "patients";

$sql = "SELECT p.ID_Patient, p.Nom, p.Prenom, p.Sexe, p.Telephone, p.Type_Assurance,
               TIMESTAMPDIFF(YEAR, p.Date_Naissance, CURDATE()) AS Age,
               d.Groupe_Sanguin, d.Allergies, d.Antecedents, d.Traitement
        FROM patient p
        LEFT JOIN dossier_medical d ON d.FK_ID_Patient = p.ID_Patient
        ORDER BY p.Nom ASC, p.Prenom ASC";
$res = mysqli_query($conn, $sql);
$patients = [];
while ($row = mysqli_fetch_assoc($res)) {
    $patients[] = $row;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patients &amp; Dossiers — Espace Infirmier</title>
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
                        <h1 class="page-title">Patients &amp; Dossiers Médicaux</h1>
                        <p class="page-subtitle">Consultez rapidement le groupe sanguin, les allergies et les traitements en cours</p>
                    </div>
                </div>
            </div>

            <section class="panel">
                <div class="panel-header">
                    <h2>Liste des patients</h2>
                    <span id="patientCount" style="font-size: 0.85rem; color: var(--muted); font-weight: 600;"></span>
                </div>

                <div class="panel-body" style="padding-bottom: 0;">
                    <div class="toolbar">
                        <input type="text" id="searchPatient" placeholder="Rechercher par nom, prénom, téléphone, allergie...">
                        <select id="filterGroupePatient">
                            <option value="ALL">Tous les groupes sanguins</option>
                            <?php foreach (["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"] as $gs): ?>
                                <option value="<?php echo $gs; ?>"><?php echo $gs; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="table-wrap">
                    <table id="patientsTable">
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Âge / Sexe</th>
                                <th>Téléphone</th>
                                <th>Groupe sanguin</th>
                                <th>Allergies</th>
                                <th>Dossier médical</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($patients as $p):
                                $nomComplet = $p["Prenom"] . " " . $p["Nom"];
                                $gs = $p["Groupe_Sanguin"] ?: "Non renseigné";
                                $searchText = $nomComplet . " " . $p["Telephone"] . " " . ($p["Allergies"] ?? "") . " " . ($p["Traitement"] ?? "");
                            ?>
                                <tr
                                    data-filter-row
                                    data-category="<?php echo htmlspecialchars($p["Groupe_Sanguin"] ?? ""); ?>"
                                    data-search="<?php echo htmlspecialchars($searchText); ?>"
                                >
                                    <td><strong><?php echo htmlspecialchars($nomComplet); ?></strong></td>
                                    <td><?php echo (int) $p["Age"]; ?> ans (<?php echo htmlspecialchars($p["Sexe"]); ?>)</td>
                                    <td><?php echo htmlspecialchars($p["Telephone"]); ?></td>
                                    <td>
                                        <?php if (!empty($p["Groupe_Sanguin"])): ?>
                                            <span class="blood-badge"><?php echo htmlspecialchars($p["Groupe_Sanguin"]); ?></span>
                                        <?php else: ?>
                                            <span class="badge badge-neutral">Non créé</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($p["Allergies"] ?: "—"); ?></td>
                                    <td>
                                        <button
                                            type="button"
                                            class="btn btn-outline btn-sm btn-voir-dossier"
                                            data-patient="<?php echo htmlspecialchars($nomComplet); ?>"
                                            data-groupe="<?php echo htmlspecialchars($gs); ?>"
                                            data-allergies="<?php echo htmlspecialchars($p["Allergies"] ?: "Non renseigné"); ?>"
                                            data-antecedents="<?php echo htmlspecialchars($p["Antecedents"] ?: "Non renseigné"); ?>"
                                            data-traitement="<?php echo htmlspecialchars($p["Traitement"] ?: "Non renseigné"); ?>"
                                        >
                                            Voir dossier
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <!-- MODALE : Consultation du Dossier Médical -->
    <div class="modal-backdrop" id="modalVoirDossier">
        <div class="modal">
            <div class="modal-header">
                <h3>Dossier Médical — <span id="dm_patient"></span></h3>
                <button type="button" class="modal-close" data-close-modal>&times;</button>
            </div>
            <div class="modal-body">
                <ul class="info-list">
                    <li><span>Groupe sanguin</span><span class="blood-badge" id="dm_groupe"></span></li>
                    <li><span>Allergies</span><strong id="dm_allergies" style="color: var(--danger);"></strong></li>
                    <li><span>Antécédents</span><strong id="dm_antecedents"></strong></li>
                    <li><span>Traitement en cours</span><strong id="dm_traitement"></strong></li>
                </ul>
                <div style="display: flex; justify-content: flex-end; margin-top: 16px;">
                    <button type="button" class="btn btn-primary" data-close-modal>Fermer</button>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
