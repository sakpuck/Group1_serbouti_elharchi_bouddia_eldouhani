<?php
// infirmier/soins.php
// CRUD complet sur les soins infirmiers réalisés par l'infirmier connecté (Classe POO Soin)
session_start();

if (!isset($_SESSION["infirmier_id"])) {
    header("Location: login.php");
    exit;
}

require_once "config/database.php";
require_once "classes/Soin.php";

$infirmierId   = (int) $_SESSION["infirmier_id"];
$activePage    = "soins";
$succes        = $_SESSION["inf_flash_success"] ?? "";
$erreur        = $_SESSION["inf_flash_error"] ?? "";
unset($_SESSION["inf_flash_success"], $_SESSION["inf_flash_error"]);
$hospPreselect = (int) ($_GET["hosp"] ?? 0);

// Les actions CRUD (CREATE / UPDATE / DELETE) sont séparées dans infirmier/actions/soin_*.php

// Charger les hospitalisations disponibles pour le <select>
$hosps = [];
$resH = mysqli_query(
    $conn,
    "SELECT h.ID_Hospitalisation, h.Numero_Chambre, h.Statut, p.Nom, p.Prenom
     FROM hospitalisation h
     JOIN patient p ON h.FK_ID_Patient = p.ID_Patient
     ORDER BY FIELD(h.Statut, 'EN COURS', 'TERMINE', 'ANNULE'), h.Date_Admission DESC"
);
while ($row = mysqli_fetch_assoc($resH)) {
    $hosps[] = $row;
}

// READ : Soins de l'infirmier connecté
$soins = Soin::getByInfirmier($conn, $infirmierId);

// MCC Flux [13] : Médicaments prescrits pour les patients hospitalisés en cours
$medocsHospitalises = [];
$resMedHosp = mysqli_query(
    $conn,
    "SELECT h.Numero_Chambre, p.Nom AS PatNom, p.Prenom AS PatPrenom,
            med.Nom AS MedocNom, med.Dosage, med.Quantite AS Stock,
            pr.Posologie, pr.Duree_Traitement
     FROM hospitalisation h
     JOIN patient p ON h.FK_ID_Patient = p.ID_Patient
     JOIN prescription pr ON pr.FK_ID_Consultation = h.FK_ID_Consultation
     JOIN medicament med ON pr.FK_ID_Medicament = med.ID_Medicament
     WHERE h.Statut = 'EN COURS'
     ORDER BY h.Numero_Chambre ASC"
);
if ($resMedHosp) {
    while ($rm = mysqli_fetch_assoc($resMedHosp)) {
        $medocsHospitalises[] = $rm;
    }
}

// Types de soins uniques pour le filtre
$typesUniques = [];
foreach ($soins as $s) {
    if (!in_array($s["Type_Soin"], $typesUniques, true)) {
        $typesUniques[] = $s["Type_Soin"];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Soins infirmiers — Espace Infirmier</title>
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
                        <h1 class="page-title">Soins Infirmiers</h1>
                        <p class="page-subtitle">Enregistrez, modifiez et suivez les actes réalisés sur vos patients hospitalisés</p>
                    </div>
                </div>
            </div>

            <?php if ($succes !== ""): ?>
                <div class="alert alert-success alert-auto-hide"><?php echo htmlspecialchars($succes); ?></div>
            <?php endif; ?>

            <?php if ($erreur !== ""): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($erreur); ?></div>
            <?php endif; ?>

            <!-- Formulaire CREATE -->
            <section class="panel">
                <div class="panel-header">
                    <h2>Enregistrer un nouveau soin</h2>
                </div>
                <div class="panel-body">
                    <form id="newSoinForm" method="post" action="actions/soin_create.php" novalidate>
                        <p class="field-error" id="err-soin" style="margin-bottom: 10px;"></p>

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="fk_hosp">Patient / Hospitalisation *</label>
                                <select id="fk_hosp" name="fk_hosp" required>
                                    <option value="">-- Choisir une hospitalisation --</option>
                                    <?php foreach ($hosps as $h): ?>
                                        <option
                                            value="<?php echo (int) $h["ID_Hospitalisation"]; ?>"
                                            <?php echo ($hospPreselect === (int) $h["ID_Hospitalisation"]) ? "selected" : ""; ?>
                                        >
                                            Ch. <?php echo (int) $h["Numero_Chambre"]; ?> —
                                            <?php echo htmlspecialchars($h["Prenom"] . " " . $h["Nom"] . " (" . $h["Statut"] . ")"); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="date_soin">Date &amp; Heure du soin *</label>
                                <input type="datetime-local" id="date_soin" name="date_soin" value="<?php echo date("Y-m-d\TH:i"); ?>" required>
                            </div>

                            <div class="form-group full">
                                <label for="type_soin">Type de soin *</label>
                                <input
                                    type="text"
                                    id="type_soin"
                                    name="type_soin"
                                    list="typesSoinSuggestions"
                                    placeholder="Ex: Monitoring Tensionnel, Pansement, Injection, Glycémie..."
                                    required
                                >
                                <datalist id="typesSoinSuggestions">
                                    <option value="Monitoring Tensionnel">
                                    <option value="Pansement Post-Opératoire">
                                    <option value="Glycémie Capillaire">
                                    <option value="Administration Médicament">
                                    <option value="Perfusion Intraveineuse">
                                    <option value="Prise de Constantes">
                                </datalist>
                            </div>

                            <div class="form-group full">
                                <label for="description">Description / Observations infirmières *</label>
                                <textarea id="description" name="description" placeholder="Détails du soin effectué, réactions du patient..." required></textarea>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary">Enregistrer le soin</button>
                    </form>
                </div>
            </section>

            <!-- MCC Flux [13] : Médicaments prescrits à administrer aux patients hospitalisés -->
            <section class="panel">
                <div class="panel-header">
                    <h2>Médicaments prescrits à administrer (Hospitalisations en cours)</h2>
                </div>
                <div class="table-wrap">
                    <?php if (empty($medocsHospitalises)): ?>
                        <div class="empty-state">Aucune prescription médicamenteuse liée aux hospitalisations en cours.</div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Chambre</th>
                                    <th>Patient</th>
                                    <th>Médicament</th>
                                    <th>Posologie &amp; Durée</th>
                                    <th>Stock Pharmacie</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($medocsHospitalises as $mh): ?>
                                    <tr>
                                        <td><span class="badge badge-info">Ch. <?php echo (int) $mh["Numero_Chambre"]; ?></span></td>
                                        <td><strong><?php echo htmlspecialchars($mh["PatPrenom"] . " " . $mh["PatNom"]); ?></strong></td>
                                        <td><strong><?php echo htmlspecialchars($mh["MedocNom"] . " (" . $mh["Dosage"] . ")"); ?></strong></td>
                                        <td><?php echo htmlspecialchars($mh["Posologie"] . " — " . $mh["Duree_Traitement"]); ?></td>
                                        <td>
                                            <span class="badge <?php echo ((int) $mh["Stock"] < 20) ? "badge-warning" : "badge-success"; ?>">
                                                <?php echo (int) $mh["Stock"]; ?> unités
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Liste READ + Filtre JS + UPDATE / DELETE -->
            <section class="panel">
                <div class="panel-header">
                    <h2>Mes soins enregistrés</h2>
                    <span id="soinCount" style="font-size: 0.85rem; color: var(--muted); font-weight: 600;"></span>
                </div>

                <div class="panel-body" style="padding-bottom: 0;">
                    <div class="toolbar">
                        <input type="text" id="searchSoin" placeholder="Rechercher un patient, chambre, description...">
                        <select id="filterTypeSoin">
                            <option value="ALL">Tous les types de soins</option>
                            <?php foreach ($typesUniques as $tp): ?>
                                <option value="<?php echo htmlspecialchars($tp); ?>"><?php echo htmlspecialchars($tp); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="table-wrap">
                    <?php if (empty($soins)): ?>
                        <div class="empty-state">Aucun soin enregistré pour le moment.</div>
                    <?php else: ?>
                        <table id="soinsTable">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Patient &amp; Chambre</th>
                                    <th>Type de soin</th>
                                    <th>Description</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($soins as $s):
                                    $dateVal = date("Y-m-d\TH:i", strtotime($s["Date_Soin"]));
                                    $searchText = $s["PatNom"] . " " . $s["PatPrenom"] . " " . $s["Numero_Chambre"] . " " . $s["Type_Soin"] . " " . $s["Description"];
                                ?>
                                    <tr
                                        data-filter-row
                                        data-category="<?php echo htmlspecialchars($s["Type_Soin"]); ?>"
                                        data-search="<?php echo htmlspecialchars($searchText); ?>"
                                    >
                                        <td><?php echo date("d/m/Y H:i", strtotime($s["Date_Soin"])); ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($s["PatPrenom"] . " " . $s["PatNom"]); ?></strong>
                                            <span class="badge badge-info" style="margin-left: 6px;">Ch. <?php echo (int) $s["Numero_Chambre"]; ?></span>
                                        </td>
                                        <td><strong><?php echo htmlspecialchars($s["Type_Soin"]); ?></strong></td>
                                        <td><?php echo htmlspecialchars($s["Description"]); ?></td>
                                        <td>
                                            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                                <button
                                                    type="button"
                                                    class="btn btn-outline btn-sm btn-edit-soin"
                                                    data-id="<?php echo (int) $s["ID_Soin"]; ?>"
                                                    data-hosp="<?php echo (int) $s["FK_ID_Hospitalisation"]; ?>"
                                                    data-date="<?php echo htmlspecialchars($dateVal); ?>"
                                                    data-type="<?php echo htmlspecialchars($s["Type_Soin"]); ?>"
                                                    data-desc="<?php echo htmlspecialchars($s["Description"]); ?>"
                                                >
                                                    Modifier
                                                </button>
                                                <form method="post" action="actions/soin_delete.php" class="confirm-form" data-confirm="Supprimer définitivement ce soin ?">
                                                    <input type="hidden" name="id_soin" value="<?php echo (int) $s["ID_Soin"]; ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                                </form>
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

    <!-- MODALE : Modifier un soin -->
    <div class="modal-backdrop" id="modalEditSoin">
        <div class="modal">
            <div class="modal-header">
                <h3>Modifier un soin infirmier</h3>
                <button type="button" class="modal-close" data-close-modal>&times;</button>
            </div>
            <div class="modal-body">
                <form method="post" action="actions/soin_update.php">
                    <input type="hidden" name="id_soin" id="edit_id_soin">

                    <div class="form-group">
                        <label for="edit_hosp">Hospitalisation *</label>
                        <select id="edit_hosp" name="fk_hosp" required>
                            <?php foreach ($hosps as $h): ?>
                                <option value="<?php echo (int) $h["ID_Hospitalisation"]; ?>">
                                    Ch. <?php echo (int) $h["Numero_Chambre"]; ?> —
                                    <?php echo htmlspecialchars($h["Prenom"] . " " . $h["Nom"]); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit_date">Date &amp; Heure *</label>
                        <input type="datetime-local" id="edit_date" name="date_soin" required>
                    </div>

                    <div class="form-group">
                        <label for="edit_type">Type de soin *</label>
                        <input type="text" id="edit_type" name="type_soin" required>
                    </div>

                    <div class="form-group">
                        <label for="edit_desc">Description *</label>
                        <textarea id="edit_desc" name="description" required></textarea>
                    </div>

                    <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 14px;">
                        <button type="button" class="btn btn-secondary" data-close-modal>Annuler</button>
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
