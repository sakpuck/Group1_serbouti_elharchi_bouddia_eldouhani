<?php
// pages/rendez_vous.php
// Page "Mes rendez-vous" : CRUD complet (Prendre, Afficher, Modifier, Annuler, Supprimer)
session_start();

if (!isset($_SESSION["patient_id"])) {
    header("Location: login.php");
    exit;
}

require_once "config/database.php";

$patientId  = (int) $_SESSION["patient_id"];
$activePage = "rendez_vous";
$succes     = "";
$erreur     = "";

// Traitement des actions CRUD en POST
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";

    // 1. CREATE : Prendre un nouveau rendez-vous
    if ($action === "create_rdv") {
        $idMedecin = (int) ($_POST["id_medecin"] ?? 0);
        $dateRaw   = trim($_POST["date_heure"] ?? "");
        $motif     = trim($_POST["motif"] ?? "");

        if ($idMedecin <= 0 || $dateRaw === "" || strlen($motif) < 3) {
            $erreur = "Veuillez remplir tous les champs (médecin, date/heure et motif).";
        } else {
            $dateSql = date("Y-m-d H:i:s", strtotime(str_replace("T", " ", $dateRaw)));

            // Vérifier la contrainte uq_medecin_creneau avant d'insérer
            $check = $conn->prepare("SELECT ID_RDV FROM rendez_vous WHERE FK_ID_Medecin = ? AND Date_Heure = ?");
            $check->bind_param("is", $idMedecin, $dateSql);
            $check->execute();
            $existe = mysqli_num_rows($check->get_result()) > 0;
            $check->close();

            if ($existe) {
                $erreur = "Ce créneau est déjà occupé pour ce médecin. Veuillez choisir une autre heure.";
            } else {
                $statut = "EN ATTENTE";
                $stmt = $conn->prepare(
                    "INSERT INTO rendez_vous (Date_Heure, Motif, Statut, FK_ID_Patient, FK_ID_Medecin)
                     VALUES (?, ?, ?, ?, ?)"
                );
                $stmt->bind_param("sssii", $dateSql, $motif, $statut, $patientId, $idMedecin);

                if ($stmt->execute()) {
                    $succes = "Rendez-vous enregistré avec succès (statut : EN ATTENTE).";
                } else {
                    $erreur = "Erreur lors de la réservation : " . $stmt->error;
                }
                $stmt->close();
            }
        }
    }

    // 2. UPDATE : Modifier un rendez-vous (uniquement s'il est EN ATTENTE)
    if ($action === "update_rdv") {
        $idRdv     = (int) ($_POST["id_rdv"] ?? 0);
        $idMedecin = (int) ($_POST["id_medecin"] ?? 0);
        $dateRaw   = trim($_POST["date_heure"] ?? "");
        $motif     = trim($_POST["motif"] ?? "");

        if ($idRdv <= 0 || $idMedecin <= 0 || $dateRaw === "" || strlen($motif) < 3) {
            $erreur = "Tous les champs sont requis pour modifier le rendez-vous.";
        } else {
            $dateSql = date("Y-m-d H:i:s", strtotime(str_replace("T", " ", $dateRaw)));

            $check = $conn->prepare(
                "SELECT ID_RDV FROM rendez_vous WHERE FK_ID_Medecin = ? AND Date_Heure = ? AND ID_RDV != ?"
            );
            $check->bind_param("isi", $idMedecin, $dateSql, $idRdv);
            $check->execute();
            $existe = mysqli_num_rows($check->get_result()) > 0;
            $check->close();

            if ($existe) {
                $erreur = "Ce créneau est déjà pris pour ce médecin.";
            } else {
                $stmt = $conn->prepare(
                    "UPDATE rendez_vous
                     SET FK_ID_Medecin = ?, Date_Heure = ?, Motif = ?
                     WHERE ID_RDV = ? AND FK_ID_Patient = ? AND Statut = 'EN ATTENTE'"
                );
                $stmt->bind_param("issii", $idMedecin, $dateSql, $motif, $idRdv, $patientId);

                if ($stmt->execute() && $stmt->affected_rows >= 0) {
                    $succes = "Rendez-vous modifié avec succès.";
                } else {
                    $erreur = "Impossible de modifier ce rendez-vous.";
                }
                $stmt->close();
            }
        }
    }

    // 3. UPDATE (Annuler) : Passer le statut à 'ANNULE'
    if ($action === "cancel_rdv") {
        $idRdv = (int) ($_POST["id_rdv"] ?? 0);
        $stmt = $conn->prepare(
            "UPDATE rendez_vous
             SET Statut = 'ANNULE'
             WHERE ID_RDV = ? AND FK_ID_Patient = ? AND Statut IN ('EN ATTENTE', 'CONFIRME')"
        );
        $stmt->bind_param("ii", $idRdv, $patientId);
        if ($stmt->execute()) {
            $succes = "Rendez-vous annulé.";
        } else {
            $erreur = "Impossible d'annuler ce rendez-vous.";
        }
        $stmt->close();
    }

    // 4. DELETE : Supprimer un rendez-vous (non lié à une consultation)
    if ($action === "delete_rdv") {
        $idRdv = (int) ($_POST["id_rdv"] ?? 0);
        $stmt = $conn->prepare(
            "DELETE FROM rendez_vous
             WHERE ID_RDV = ? AND FK_ID_Patient = ? AND Statut IN ('EN ATTENTE', 'ANNULE')"
        );
        $stmt->bind_param("ii", $idRdv, $patientId);
        try {
            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $succes = "Rendez-vous supprimé définitivement.";
            } else {
                $erreur = "Seuls les rendez-vous EN ATTENTE ou ANNULE peuvent être supprimés.";
            }
        } catch (mysqli_sql_exception $e) {
            $erreur = "Ce rendez-vous est déjà lié à une consultation médicale et ne peut pas être supprimé.";
        }
        $stmt->close();
    }
}

// Charger la liste des médecins actifs avec leurs spécialités (pour le formulaire)
$medecins = [];
$sqlMed = "SELECT m.ID_Medecin, m.Nom, m.Prenom, s.Nom_Specialite
           FROM medecin m
           JOIN specialite s ON m.FK_ID_Specialite = s.ID_Specialite
           WHERE m.Affectation = 'Active'
           ORDER BY s.Nom_Specialite, m.Nom";
$resMed = mysqli_query($conn, $sqlMed);
while ($row = mysqli_fetch_assoc($resMed)) {
    $medecins[] = $row;
}

// READ : Charger tous les rendez-vous du patient connecté
$stmtList = $conn->prepare(
    "SELECT r.ID_RDV, r.Date_Heure, r.Motif, r.Statut, r.FK_ID_Medecin,
            m.Nom AS MedNom, m.Prenom AS MedPrenom, s.Nom_Specialite
     FROM rendez_vous r
     JOIN medecin m ON r.FK_ID_Medecin = m.ID_Medecin
     JOIN specialite s ON m.FK_ID_Specialite = s.ID_Specialite
     WHERE r.FK_ID_Patient = ?
     ORDER BY r.Date_Heure DESC"
);
$stmtList->bind_param("i", $patientId);
$stmtList->execute();
$resList = $stmtList->get_result();
$rdvs = [];
while ($row = mysqli_fetch_assoc($resList)) {
    $rdvs[] = $row;
}
$stmtList->close();

function badgeRdv($statut) {
    switch ($statut) {
        case "CONFIRME":   return "badge-success";
        case "EN ATTENTE": return "badge-warning";
        case "ANNULE":     return "badge-danger";
        case "ACHEVE":     return "badge-info";
        default:           return "badge-neutral";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes rendez-vous — CH KARDIà</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/app.js" defer></script>
    <script src="js/rendez_vous.js" defer></script>
</head>
<body>
    <div class="app-layout">
        <?php include("includes/navbar.php"); ?>

        <main class="main-content">
            <div class="topbar">
                <div class="topbar-left">
                    <button type="button" class="menu-toggle" id="menuToggle">☰</button>
                    <div>
                        <h1 class="page-title">Mes Rendez-vous</h1>
                        <p class="page-subtitle">Prenez, modifiez, filtrez ou annulez vos consultations</p>
                    </div>
                </div>
            </div>

            <?php if ($succes !== ""): ?>
                <div class="alert alert-success alert-auto-hide"><?php echo htmlspecialchars($succes); ?></div>
            <?php endif; ?>

            <?php if ($erreur !== ""): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($erreur); ?></div>
            <?php endif; ?>

            <!-- Formulaire CREATE : Prendre un nouveau RDV -->
            <section class="panel">
                <div class="panel-header">
                    <h2>Prendre un nouveau rendez-vous</h2>
                </div>
                <div class="panel-body">
                    <form id="newRdvForm" method="post" novalidate>
                        <input type="hidden" name="action" value="create_rdv">
                        <p class="field-error" id="err-new-rdv" style="margin-bottom: 10px;"></p>

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="id_medecin">Médecin &amp; Spécialité *</label>
                                <select id="id_medecin" name="id_medecin" required>
                                    <option value="">-- Choisir un médecin --</option>
                                    <?php foreach ($medecins as $m): ?>
                                        <option value="<?php echo (int) $m["ID_Medecin"]; ?>">
                                            Dr. <?php echo htmlspecialchars($m["Prenom"] . " " . $m["Nom"] . " — " . $m["Nom_Specialite"]); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="date_heure">Date &amp; Heure *</label>
                                <input type="datetime-local" id="date_heure" name="date_heure" required>
                                <small id="creneauStatus" style="display:block; margin-top:4px; font-weight:600; font-size:12px;"></small>
                            </div>

                            <div class="form-group full">
                                <label for="motif">Motif de consultation *</label>
                                <input type="text" id="motif" name="motif" placeholder="Ex: Bilan cardiologique, suivi migraine..." required>
                            </div>
                        </div>

                        <button type="submit" id="btnConfirmerRdv" class="btn btn-primary">
                            Confirmer le rendez-vous
                        </button>
                    </form>
                </div>
            </section>

            <!-- Liste READ + Recherche / Filtre JS + Actions UPDATE / DELETE -->
            <section class="panel">
                <div class="panel-header">
                    <h2>Historique de mes rendez-vous</h2>
                    <span id="rdvCount" style="font-size: 0.85rem; color: var(--muted); font-weight: 600;"></span>
                </div>
                <div class="panel-body" style="padding-bottom: 0;">
                    <div class="toolbar">
                        <input type="text" id="searchRdv" placeholder="Rechercher un médecin, spécialité, motif...">
                        <select id="filterStatutRdv">
                            <option value="ALL">Tous les statuts</option>
                            <option value="EN ATTENTE">En attente</option>
                            <option value="CONFIRME">Confirmé</option>
                            <option value="ACHEVE">Achevé</option>
                            <option value="ANNULE">Annulé</option>
                        </select>
                    </div>
                </div>

                <div class="table-wrap">
                    <?php if (empty($rdvs)): ?>
                        <div class="empty-state">
                            Vous n'avez encore aucun rendez-vous. Utilisez le formulaire ci-dessus pour en réserver un !
                        </div>
                    <?php else: ?>
                        <table id="rdvTable">
                            <thead>
                                <tr>
                                    <th>Date &amp; Heure</th>
                                    <th>Médecin</th>
                                    <th>Spécialité</th>
                                    <th>Motif</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rdvs as $r):
                                    $dateInputVal = date("Y-m-d\TH:i", strtotime($r["Date_Heure"]));
                                    $searchText = $r["MedNom"] . " " . $r["MedPrenom"] . " " . $r["Nom_Specialite"] . " " . ($r["Motif"] ?? "");
                                ?>
                                    <tr
                                        data-rdv-row
                                        data-statut="<?php echo htmlspecialchars($r["Statut"]); ?>"
                                        data-search="<?php echo htmlspecialchars($searchText); ?>"
                                    >
                                        <td><strong><?php echo date("d/m/Y H:i", strtotime($r["Date_Heure"])); ?></strong></td>
                                        <td>Dr. <?php echo htmlspecialchars($r["MedPrenom"] . " " . $r["MedNom"]); ?></td>
                                        <td><?php echo htmlspecialchars($r["Nom_Specialite"]); ?></td>
                                        <td><?php echo htmlspecialchars($r["Motif"] ?: "—"); ?></td>
                                        <td>
                                            <span class="badge <?php echo badgeRdv($r["Statut"]); ?>">
                                                <?php echo htmlspecialchars($r["Statut"]); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                                <?php if ($r["Statut"] === "EN ATTENTE"): ?>
                                                    <button
                                                        type="button"
                                                        class="btn btn-outline btn-sm btn-edit-rdv"
                                                        data-id="<?php echo (int) $r["ID_RDV"]; ?>"
                                                        data-medecin="<?php echo (int) $r["FK_ID_Medecin"]; ?>"
                                                        data-date="<?php echo htmlspecialchars($dateInputVal); ?>"
                                                        data-motif="<?php echo htmlspecialchars($r["Motif"] ?? ""); ?>"
                                                    >
                                                        Modifier
                                                    </button>
                                                <?php endif; ?>

                                                <?php if (in_array($r["Statut"], ["EN ATTENTE", "CONFIRME"], true)): ?>
                                                    <form method="post" class="confirm-form" data-confirm="Annuler ce rendez-vous ?">
                                                        <input type="hidden" name="action" value="cancel_rdv">
                                                        <input type="hidden" name="id_rdv" value="<?php echo (int) $r["ID_RDV"]; ?>">
                                                        <button type="submit" class="btn btn-secondary btn-sm">Annuler</button>
                                                    </form>
                                                <?php endif; ?>

                                                <?php if (in_array($r["Statut"], ["EN ATTENTE", "ANNULE"], true)): ?>
                                                    <form method="post" class="confirm-form" data-confirm="Supprimer définitivement ce rendez-vous ?">
                                                        <input type="hidden" name="action" value="delete_rdv">
                                                        <input type="hidden" name="id_rdv" value="<?php echo (int) $r["ID_RDV"]; ?>">
                                                        <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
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

    <!-- MODALE : Modifier un rendez-vous (UPDATE) -->
    <div class="modal-backdrop" id="modalEditRdv">
        <div class="modal">
            <div class="modal-header">
                <h3>Modifier mon rendez-vous</h3>
                <button type="button" class="modal-close" data-close-modal>&times;</button>
            </div>
            <div class="modal-body">
                <form method="post">
                    <input type="hidden" name="action" value="update_rdv">
                    <input type="hidden" name="id_rdv" id="edit_id_rdv">

                    <div class="form-group">
                        <label for="edit_medecin">Médecin *</label>
                        <select id="edit_medecin" name="id_medecin" required>
                            <?php foreach ($medecins as $m): ?>
                                <option value="<?php echo (int) $m["ID_Medecin"]; ?>">
                                    Dr. <?php echo htmlspecialchars($m["Prenom"] . " " . $m["Nom"] . " — " . $m["Nom_Specialite"]); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit_date_heure">Date &amp; Heure *</label>
                        <input type="datetime-local" id="edit_date_heure" name="date_heure" required>
                    </div>

                    <div class="form-group">
                        <label for="edit_motif">Motif *</label>
                        <input type="text" id="edit_motif" name="motif" required>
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
