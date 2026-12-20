<?php
// pages/factures.php
// Page "Mes factures" : Consultation, paiement (UPDATE), filtrage JS (filter/reduce) et impression
session_start();

if (!isset($_SESSION["patient_id"])) {
    header("Location: login.php");
    exit;
}

require_once "config/database.php";

$patientId  = (int) $_SESSION["patient_id"];
$activePage = "factures";
$succes     = "";
$erreur     = "";

// UPDATE : Régler une facture impayée
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "payer_facture") {
    $idFacture = (int) ($_POST["id_facture"] ?? 0);
    $mode      = $_POST["mode_paiement"] ?? "BANQUE";
    $modesValides = ["ESPECE", "BANQUE", "CHEQUE", "ASSURANCE"];

    if ($idFacture > 0 && in_array($mode, $modesValides, true)) {
        $stmt = $conn->prepare(
            "UPDATE facture
             SET Statut = 'PAYE', Mode_De_Paiement = ?
             WHERE ID_Facture = ? AND FK_ID_Patient = ? AND Statut = 'NON PAYE'"
        );
        $stmt->bind_param("sii", $mode, $idFacture, $patientId);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $succes = "Facture #FAC-" . $idFacture . " marquée comme PAYÉE (" . $mode . ").";
        } else {
            $erreur = "Cette facture est déjà payée ou introuvable.";
        }
        $stmt->close();
    } else {
        $erreur = "Mode de paiement invalide.";
    }
}

// READ : Charger toutes les factures du patient (avec info d'hospitalisation si présente)
$stmt = $conn->prepare(
    "SELECT f.ID_Facture, f.Montant, f.Date_Facture, f.Mode_De_Paiement, f.Statut,
            h.Numero_Chambre, h.Motif AS Motif_Hosp
     FROM facture f
     LEFT JOIN hospitalisation h ON f.FK_ID_Hospitalisation = h.ID_Hospitalisation
     WHERE f.FK_ID_Patient = ?
     ORDER BY f.Date_Facture DESC"
);
$stmt->bind_param("i", $patientId);
$stmt->execute();
$res = $stmt->get_result();

$factures = [];
$totalGeneral = 0.0;
$totalPaye    = 0.0;
$totalImpaye  = 0.0;

while ($row = mysqli_fetch_assoc($res)) {
    $factures[] = $row;
    $m = (float) $row["Montant"];
    $totalGeneral += $m;
    if ($row["Statut"] === "PAYE") {
        $totalPaye += $m;
    } else {
        $totalImpaye += $m;
    }
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes factures — CH KARDIà</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/app.js" defer></script>
    <script src="js/factures.js" defer></script>
</head>
<body>
    <div class="app-layout">
        <?php include("includes/navbar.php"); ?>

        <main class="main-content">
            <div class="topbar">
                <div class="topbar-left">
                    <button type="button" class="menu-toggle" id="menuToggle">☰</button>
                    <div>
                        <h1 class="page-title">Mes Factures</h1>
                        <p class="page-subtitle">Suivez vos règlements hospitaliers et imprimez vos reçus</p>
                    </div>
                </div>
                <button type="button" id="btnImprimerPage" class="btn btn-outline no-print">
                    Imprimer le relevé
                </button>
            </div>

            <?php if ($succes !== ""): ?>
                <div class="alert alert-success alert-auto-hide"><?php echo htmlspecialchars($succes); ?></div>
            <?php endif; ?>

            <?php if ($erreur !== ""): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($erreur); ?></div>
            <?php endif; ?>

            <!-- Cartes KPI Facturation -->
            <section class="stats-grid">
                <div class="stat-card blue">
                    <div class="stat-label">Total facturé</div>
                    <div class="stat-value"><?php echo number_format($totalGeneral, 2, ",", " "); ?> DH</div>
                    <div class="stat-sub"><?php echo count($factures); ?> facture(s) au total</div>
                </div>

                <div class="stat-card teal">
                    <div class="stat-label">Déjà payé</div>
                    <div class="stat-value"><?php echo number_format($totalPaye, 2, ",", " "); ?> DH</div>
                    <div class="stat-sub">Factures réglées</div>
                </div>

                <div class="stat-card red">
                    <div class="stat-label">Reste à payer</div>
                    <div class="stat-value"><?php echo number_format($totalImpaye, 2, ",", " "); ?> DH</div>
                    <div class="stat-sub">Factures en attente de règlement</div>
                </div>
            </section>

            <!-- Liste des factures avec filtres JS (filter + reduce) -->
            <section class="panel">
                <div class="panel-header">
                    <h2>Détail de mes factures</h2>
                    <div style="font-size: 0.9rem; color: var(--muted);">
                        Affiché : <strong id="nbFiltre">0 facture(s)</strong> — Total filtré :
                        <strong id="totalFiltre" style="color: var(--primary);">0,00 DH</strong>
                    </div>
                </div>

                <div class="panel-body no-print" style="padding-bottom: 0;">
                    <div class="toolbar">
                        <select id="filterStatutFacture">
                            <option value="ALL">Tous les statuts</option>
                            <option value="NON PAYE">Non payée</option>
                            <option value="PAYE">Payée</option>
                        </select>

                        <select id="filterModeFacture">
                            <option value="ALL">Tous les modes de paiement</option>
                            <option value="ESPECE">Espèce</option>
                            <option value="BANQUE">Banque</option>
                            <option value="CHEQUE">Chèque</option>
                            <option value="ASSURANCE">Assurance</option>
                        </select>
                    </div>
                </div>

                <div class="table-wrap">
                    <?php if (empty($factures)): ?>
                        <div class="empty-state">
                            Aucune facture n'est enregistrée sur votre compte pour le moment.
                        </div>
                    <?php else: ?>
                        <table id="facturesTable">
                            <thead>
                                <tr>
                                    <th>N° Facture</th>
                                    <th>Date</th>
                                    <th>Objet</th>
                                    <th>Mode de paiement</th>
                                    <th>Montant</th>
                                    <th>Statut</th>
                                    <th class="no-print">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($factures as $f):
                                    $objet = $f["Numero_Chambre"]
                                        ? "Hospitalisation (Ch. " . $f["Numero_Chambre"] . ")" . ($f["Motif_Hosp"] ? " — " . $f["Motif_Hosp"] : "")
                                        : "Consultation / Soins ambulatoires";
                                    $montantFmt = number_format((float) $f["Montant"], 2, ",", " ");
                                    $dateFmt    = date("d/m/Y H:i", strtotime($f["Date_Facture"]));
                                ?>
                                    <tr
                                        data-facture-row
                                        data-statut="<?php echo htmlspecialchars($f["Statut"]); ?>"
                                        data-mode="<?php echo htmlspecialchars($f["Mode_De_Paiement"]); ?>"
                                        data-montant="<?php echo (float) $f["Montant"]; ?>"
                                    >
                                        <td><strong>#FAC-<?php echo (int) $f["ID_Facture"]; ?></strong></td>
                                        <td><?php echo $dateFmt; ?></td>
                                        <td><?php echo htmlspecialchars($objet); ?></td>
                                        <td><?php echo htmlspecialchars($f["Mode_De_Paiement"]); ?></td>
                                        <td><strong><?php echo $montantFmt; ?> DH</strong></td>
                                        <td>
                                            <span class="badge <?php echo ($f["Statut"] === "PAYE") ? "badge-success" : "badge-danger"; ?>">
                                                <?php echo htmlspecialchars($f["Statut"]); ?>
                                            </span>
                                        </td>
                                        <td class="no-print">
                                            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                                <?php if ($f["Statut"] === "NON PAYE"): ?>
                                                    <button
                                                        type="button"
                                                        class="btn btn-primary btn-sm btn-payer-facture"
                                                        data-id="<?php echo (int) $f["ID_Facture"]; ?>"
                                                        data-mode="<?php echo htmlspecialchars($f["Mode_De_Paiement"]); ?>"
                                                        data-montant-fmt="<?php echo htmlspecialchars($montantFmt); ?>"
                                                    >
                                                        Payer
                                                    </button>
                                                <?php endif; ?>
                                                <button
                                                    type="button"
                                                    class="btn btn-outline btn-sm btn-recu-facture"
                                                    data-id="<?php echo (int) $f["ID_Facture"]; ?>"
                                                    data-date="<?php echo htmlspecialchars($dateFmt); ?>"
                                                    data-objet="<?php echo htmlspecialchars($objet); ?>"
                                                    data-mode="<?php echo htmlspecialchars($f["Mode_De_Paiement"]); ?>"
                                                    data-statut="<?php echo htmlspecialchars($f["Statut"]); ?>"
                                                    data-montant-fmt="<?php echo htmlspecialchars($montantFmt); ?>"
                                                >
                                                    Reçu
                                                </button>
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

    <!-- MODALE 1 : Payer une facture -->
    <div class="modal-backdrop no-print" id="modalPayer">
        <div class="modal">
            <div class="modal-header">
                <h3>Régler la facture <span id="pay_num_label"></span></h3>
                <button type="button" class="modal-close" data-close-modal>&times;</button>
            </div>
            <div class="modal-body">
                <form method="post">
                    <input type="hidden" name="action" value="payer_facture">
                    <input type="hidden" name="id_facture" id="pay_id_facture">

                    <p style="margin-bottom: 14px;">
                        Montant à régler : <strong id="pay_montant_label" style="color: var(--primary); font-size: 1.15rem;"></strong>
                    </p>

                    <div class="form-group">
                        <label for="pay_mode">Mode de paiement</label>
                        <select id="pay_mode" name="mode_paiement" required>
                            <option value="BANQUE">Carte / Virement Bancaire (BANQUE)</option>
                            <option value="ASSURANCE">Prise en charge Assurance (ASSURANCE)</option>
                            <option value="CHEQUE">Chèque (CHEQUE)</option>
                            <option value="ESPECE">Espèces (ESPECE)</option>
                        </select>
                    </div>

                    <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 16px;">
                        <button type="button" class="btn btn-secondary" data-close-modal>Annuler</button>
                        <button type="submit" class="btn btn-primary">Confirmer le paiement</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODALE 2 : Reçu détaillé imprimable -->
    <div class="modal-backdrop" id="modalRecu">
        <div class="modal">
            <div class="modal-header">
                <h3>Reçu CH KARDIà</h3>
                <button type="button" class="modal-close no-print" data-close-modal>&times;</button>
            </div>
            <div class="modal-body">
                <ul class="info-list">
                    <li><span>Patient</span><strong><?php echo htmlspecialchars($_SESSION["patient_prenom"] . " " . $_SESSION["patient_nom"]); ?></strong></li>
                    <li><span>N° Facture</span><strong id="recu_numero"></strong></li>
                    <li><span>Date</span><strong id="recu_date"></strong></li>
                    <li><span>Objet</span><strong id="recu_objet"></strong></li>
                    <li><span>Mode de paiement</span><strong id="recu_mode"></strong></li>
                    <li><span>Statut</span><strong id="recu_statut"></strong></li>
                    <li><span>Montant total</span><strong id="recu_montant" style="color: var(--primary); font-size: 1.1rem;"></strong></li>
                </ul>
                <div class="no-print" style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 18px;">
                    <button type="button" class="btn btn-secondary" data-close-modal>Fermer</button>
                    <button type="button" id="btnImprimerRecu" class="btn btn-primary">Imprimer ce reçu</button>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
