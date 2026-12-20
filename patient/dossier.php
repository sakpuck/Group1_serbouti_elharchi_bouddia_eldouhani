<?php
// pages/dossier.php
// Page "Mon dossier" : CRUD complet sur DossierMedical + Profil Patient (POO)
session_start();

if (!isset($_SESSION["patient_id"])) {
    header("Location: login.php");
    exit;
}

require_once "config/database.php";
require_once "classes/Patient.php";
require_once "classes/DossierMedical.php";

$patientId  = (int) $_SESSION["patient_id"];
$activePage = "dossier";
$erreur     = "";
$succes     = "";

// Traitement des actions POST (CRUD DossierMedical & Patient)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";

    // 1. CREATE ou UPDATE du Dossier Médical
    if ($action === "create_dossier" || $action === "update_dossier") {
        $dossierObj = new DossierMedical(
            $_POST["antecedents"] ?? "",
            $_POST["traitement"] ?? "",
            $_POST["allergies"] ?? "",
            $_POST["groupe_sanguin"] ?? "",
            $patientId
        );

        if ($action === "create_dossier") {
            if ($dossierObj->creer($conn)) {
                $succes = DossierMedical::$successMsg;
            } else {
                $erreur = DossierMedical::$errorMsg;
            }
        } else {
            $idDossier = (int) ($_POST["id_dossier"] ?? 0);
            if ($dossierObj->modifier($conn, $idDossier)) {
                $succes = DossierMedical::$successMsg;
            } else {
                $erreur = DossierMedical::$errorMsg;
            }
        }
    }

    // 2. DELETE du Dossier Médical
    if ($action === "delete_dossier") {
        $idDossier = (int) ($_POST["id_dossier"] ?? 0);
        if (DossierMedical::supprimer($conn, $idDossier, $patientId)) {
            $succes = DossierMedical::$successMsg;
        } else {
            $erreur = DossierMedical::$errorMsg;
        }
    }

    // 3. UPDATE du Profil Patient
    if ($action === "update_patient") {
        $patientObj = new Patient(
            $_POST["nom"] ?? "",
            $_POST["prenom"] ?? "",
            $_POST["email"] ?? "",
            "", // mot de passe non modifié ici
            $_POST["sexe"] ?? "M",
            $_POST["adresse"] ?? "",
            $_POST["date_naissance"] ?? "",
            $_POST["telephone"] ?? "",
            $_POST["type_assurance"] ?? "",
            $_POST["numero_assurance"] ?? "",
            $_POST["type_travail"] ?? ""
        );

        if ($patientObj->modifier($conn, $patientId)) {
            $_SESSION["patient_nom"]    = $patientObj->getNom();
            $_SESSION["patient_prenom"] = $patientObj->getPrenom();
            $_SESSION["patient_email"]  = $patientObj->getEmail();
            $succes = Patient::$successMsg;
        } else {
            $erreur = Patient::$errorMsg;
        }
    }

    // 4. DELETE du compte Patient
    if ($action === "delete_patient") {
        if (Patient::supprimer($conn, $patientId)) {
            session_unset();
            session_destroy();
            header("Location: signup.php");
            exit;
        } else {
            $erreur = Patient::$errorMsg;
        }
    }
}

// READ : Recharger les données à jour depuis MySQL
$patient = Patient::selectById($conn, $patientId);
$dossier = DossierMedical::getByPatientId($conn, $patientId);

// BONUS READ : Consultations & Prescriptions liées au patient
$stmtConsult = $conn->prepare(
    "SELECT c.ID_Consultation, c.Date_Consultation, c.Diagnostic, c.Observation,
            m.Nom AS MedNom, m.Prenom AS MedPrenom, s.Nom_Specialite
     FROM consultation c
     JOIN rendez_vous r ON c.FK_ID_RDV = r.ID_RDV
     JOIN medecin m ON r.FK_ID_Medecin = m.ID_Medecin
     JOIN specialite s ON m.FK_ID_Specialite = s.ID_Specialite
     WHERE r.FK_ID_Patient = ?
     ORDER BY c.Date_Consultation DESC"
);
$stmtConsult->bind_param("i", $patientId);
$stmtConsult->execute();
$resConsult = $stmtConsult->get_result();
$consultations = [];
while ($row = mysqli_fetch_assoc($resConsult)) {
    $consultations[] = $row;
}
$stmtConsult->close();

$stmtPresc = $conn->prepare(
    "SELECT p.Date_Prescription, p.Posologie, p.Duree_Traitement, p.Commentaire,
            med.Nom AS MedNom, med.Dosage, med.Forme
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
$prescriptions = [];
while ($row = mysqli_fetch_assoc($resPresc)) {
    $prescriptions[] = $row;
}
$stmtPresc->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon dossier — CH KARDIà</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/app.js" defer></script>
    <script src="js/dossier.js" defer></script>
</head>
<body>
    <div class="app-layout">
        <?php include("includes/navbar.php"); ?>

        <main class="main-content">
            <div class="topbar">
                <div class="topbar-left">
                    <button type="button" class="menu-toggle" id="menuToggle">☰</button>
                    <div>
                        <h1 class="page-title">Mon Dossier</h1>
                        <p class="page-subtitle">Gérez votre dossier médical et vos informations personnelles</p>
                    </div>
                </div>
                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <button type="button" class="btn btn-outline" data-open-modal="modalProfil">
                        Modifier mon profil
                    </button>
                    <button type="button" class="btn btn-primary" data-open-modal="modalDossier">
                        <?php echo $dossier ? "Modifier mon dossier médical" : "+ Créer mon dossier médical"; ?>
                    </button>
                </div>
            </div>

            <?php if ($succes !== ""): ?>
                <div class="alert alert-success alert-auto-hide"><?php echo htmlspecialchars($succes); ?></div>
            <?php endif; ?>

            <?php if ($erreur !== ""): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($erreur); ?></div>
            <?php endif; ?>

            <section class="dashboard-grid">
                <!-- Carte 1 : Dossier Médical (Classe DossierMedical) -->
                <div class="panel">
                    <div class="panel-header">
                        <h2>Dossier Médical</h2>
                        <?php if ($dossier): ?>
                            <div style="display: flex; gap: 8px;">
                                <button type="button" class="btn btn-outline btn-sm" data-open-modal="modalDossier">
                                    Modifier
                                </button>
                                <form method="post" class="confirm-form" data-confirm="Supprimer définitivement votre dossier médical ?">
                                    <input type="hidden" name="action" value="delete_dossier">
                                    <input type="hidden" name="id_dossier" value="<?php echo (int) $dossier["ID_Dossier"]; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="panel-body">
                        <?php if (!$dossier): ?>
                            <div class="empty-state">
                                <p>Vous n'avez pas encore rempli votre dossier médical.</p>
                                <button type="button" class="btn btn-primary btn-sm" style="margin-top: 12px;" data-open-modal="modalDossier">
                                    + Créer mon dossier médical
                                </button>
                            </div>
                        <?php else: ?>
                            <ul class="info-list">
                                <li>
                                    <span>N° Dossier</span>
                                    <strong>#DOS-<?php echo (int) $dossier["ID_Dossier"]; ?></strong>
                                </li>
                                <li>
                                    <span>Groupe sanguin</span>
                                    <span class="blood-badge"><?php echo htmlspecialchars($dossier["Groupe_Sanguin"]); ?></span>
                                </li>
                                <li>
                                    <span>Allergies</span>
                                    <strong><?php echo htmlspecialchars($dossier["Allergies"]); ?></strong>
                                </li>
                                <li>
                                    <span>Antécédents médicaux</span>
                                    <strong><?php echo htmlspecialchars($dossier["Antecedents"]); ?></strong>
                                </li>
                                <li>
                                    <span>Traitement en cours</span>
                                    <strong><?php echo htmlspecialchars($dossier["Traitement"]); ?></strong>
                                </li>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Carte 2 : Identité Patient (Classe Patient) -->
                <div class="panel">
                    <div class="panel-header">
                        <h2>Identité &amp; Assurance</h2>
                        <button type="button" class="btn btn-outline btn-sm" data-open-modal="modalProfil">Éditer</button>
                    </div>
                    <div class="panel-body">
                        <ul class="info-list">
                            <li><span>Nom complet</span><strong><?php echo htmlspecialchars($patient["Prenom"] . " " . $patient["Nom"]); ?></strong></li>
                            <li><span>Email</span><strong><?php echo htmlspecialchars($patient["Email"] ?: "—"); ?></strong></li>
                            <li><span>Téléphone</span><strong><?php echo htmlspecialchars($patient["Telephone"]); ?></strong></li>
                            <li><span>Naissance / Âge</span><strong><?php echo date("d/m/Y", strtotime($patient["Date_Naissance"])); ?> (<?php echo (int) $patient["Age"]; ?> ans)</strong></li>
                            <li><span>Sexe</span><strong><?php echo ($patient["Sexe"] === "F") ? "Féminin" : "Masculin"; ?></strong></li>
                            <li><span>Adresse</span><strong><?php echo htmlspecialchars($patient["Adresse"]); ?></strong></li>
                            <li><span>Assurance</span><strong><?php echo htmlspecialchars($patient["Type_Assurance"] ?: "Aucune"); ?></strong></li>
                            <li><span>N° Assurance</span><strong><?php echo htmlspecialchars($patient["Numero_Assurance"] ?: "—"); ?></strong></li>
                            <li><span>Travail</span><strong><?php echo htmlspecialchars($patient["Type_Travail"] ?: "Non précisé"); ?></strong></li>
                        </ul>

                        <div style="margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--border);">
                            <form method="post" class="confirm-form" data-confirm="Attention : cette action supprimera définitivement votre compte patient. Continuer ?">
                                <input type="hidden" name="action" value="delete_patient">
                                <button type="submit" class="btn btn-danger btn-sm btn-block">Supprimer mon compte</button>
                            </form>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Historique des consultations -->
            <section class="panel">
                <div class="panel-header">
                    <h2>Mes Consultations &amp; Diagnostics</h2>
                </div>
                <div class="table-wrap">
                    <?php if (empty($consultations)): ?>
                        <div class="empty-state">Aucune consultation médicale enregistrée pour le moment.</div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Médecin</th>
                                    <th>Spécialité</th>
                                    <th>Diagnostic</th>
                                    <th>Observation</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($consultations as $c): ?>
                                    <tr>
                                        <td><?php echo date("d/m/Y H:i", strtotime($c["Date_Consultation"])); ?></td>
                                        <td>Dr. <?php echo htmlspecialchars($c["MedNom"] . " " . $c["MedPrenom"]); ?></td>
                                        <td><?php echo htmlspecialchars($c["Nom_Specialite"]); ?></td>
                                        <td><strong><?php echo htmlspecialchars($c["Diagnostic"] ?: "—"); ?></strong></td>
                                        <td><?php echo htmlspecialchars($c["Observation"] ?: "—"); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Historique des prescriptions -->
            <section class="panel">
                <div class="panel-header">
                    <h2>Mes Ordonnances &amp; Médicaments</h2>
                </div>
                <div class="table-wrap">
                    <?php if (empty($prescriptions)): ?>
                        <div class="empty-state">Aucune ordonnance enregistrée pour le moment.</div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Médicament</th>
                                    <th>Posologie</th>
                                    <th>Durée</th>
                                    <th>Commentaire</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($prescriptions as $pr): ?>
                                    <tr>
                                        <td><?php echo date("d/m/Y", strtotime($pr["Date_Prescription"])); ?></td>
                                        <td><strong><?php echo htmlspecialchars($pr["MedNom"] . " (" . $pr["Dosage"] . ")"); ?></strong></td>
                                        <td><?php echo htmlspecialchars($pr["Posologie"]); ?></td>
                                        <td><?php echo htmlspecialchars($pr["Duree_Traitement"]); ?></td>
                                        <td><?php echo htmlspecialchars($pr["Commentaire"] ?: "—"); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>

    <!-- MODALE 1 : Créer / Modifier le Dossier Médical -->
    <div class="modal-backdrop" id="modalDossier">
        <div class="modal">
            <div class="modal-header">
                <h3><?php echo $dossier ? "Modifier mon dossier médical" : "Créer mon dossier médical"; ?></h3>
                <button type="button" class="modal-close" data-close-modal>&times;</button>
            </div>
            <div class="modal-body">
                <form id="dossierForm" method="post" novalidate>
                    <input type="hidden" name="action" value="<?php echo $dossier ? "update_dossier" : "create_dossier"; ?>">
                    <?php if ($dossier): ?>
                        <input type="hidden" name="id_dossier" value="<?php echo (int) $dossier["ID_Dossier"]; ?>">
                    <?php endif; ?>

                    <p class="field-error" id="err-dossier" style="margin-bottom: 10px;"></p>

                    <div class="form-group">
                        <label for="groupe_sanguin">Groupe sanguin *</label>
                        <select id="groupe_sanguin" name="groupe_sanguin" required>
                            <option value="">-- Choisir --</option>
                            <?php foreach (DossierMedical::$groupesValides as $gs): ?>
                                <option value="<?php echo $gs; ?>" <?php echo (($dossier["Groupe_Sanguin"] ?? "") === $gs) ? "selected" : ""; ?>>
                                    <?php echo $gs; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="allergies">Allergies (max 100 caractères)</label>
                        <input
                            type="text"
                            id="allergies"
                            name="allergies"
                            data-max-chars="100"
                            data-counter="cnt-allergies"
                            placeholder="Ex: Pénicilline, Latex (laisser vide si aucune)"
                            value="<?php echo htmlspecialchars($dossier["Allergies"] ?? ""); ?>"
                        >
                        <small id="cnt-allergies" style="color: #64748b; font-size: 12px;"></small>
                    </div>

                    <div class="form-group">
                        <label for="antecedents">Antécédents médicaux (max 255 caractères)</label>
                        <textarea
                            id="antecedents"
                            name="antecedents"
                            data-max-chars="255"
                            data-counter="cnt-antecedents"
                            placeholder="Ex: Asthme léger, opération..."
                        ><?php echo htmlspecialchars($dossier["Antecedents"] ?? ""); ?></textarea>
                        <small id="cnt-antecedents" style="color: #64748b; font-size: 12px;"></small>
                    </div>

                    <div class="form-group">
                        <label for="traitement">Traitement en cours (max 255 caractères)</label>
                        <textarea
                            id="traitement"
                            name="traitement"
                            data-max-chars="255"
                            data-counter="cnt-traitement"
                            placeholder="Ex: Vitamine D, Ventoline..."
                        ><?php echo htmlspecialchars($dossier["Traitement"] ?? ""); ?></textarea>
                        <small id="cnt-traitement" style="color: #64748b; font-size: 12px;"></small>
                    </div>

                    <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 16px;">
                        <button type="button" class="btn btn-secondary" data-close-modal>Annuler</button>
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODALE 2 : Modifier le Profil Patient -->
    <div class="modal-backdrop" id="modalProfil">
        <div class="modal">
            <div class="modal-header">
                <h3>Modifier mes informations</h3>
                <button type="button" class="modal-close" data-close-modal>&times;</button>
            </div>
            <div class="modal-body">
                <form id="profilForm" method="post" novalidate>
                    <input type="hidden" name="action" value="update_patient">
                    <p class="field-error" id="err-profil" style="margin-bottom: 10px;"></p>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="p_nom">Nom *</label>
                            <input type="text" id="p_nom" name="nom" value="<?php echo htmlspecialchars($patient["Nom"]); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="p_prenom">Prénom *</label>
                            <input type="text" id="p_prenom" name="prenom" value="<?php echo htmlspecialchars($patient["Prenom"]); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="p_email">Email *</label>
                            <input type="email" id="p_email" name="email" value="<?php echo htmlspecialchars($patient["Email"] ?? ""); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="p_telephone">Téléphone *</label>
                            <input type="tel" id="p_telephone" name="telephone" value="<?php echo htmlspecialchars($patient["Telephone"]); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="p_sexe">Sexe *</label>
                            <select id="p_sexe" name="sexe">
                                <option value="M" <?php echo ($patient["Sexe"] === "M") ? "selected" : ""; ?>>Masculin (M)</option>
                                <option value="F" <?php echo ($patient["Sexe"] === "F") ? "selected" : ""; ?>>Féminin (F)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="p_date">Date de naissance *</label>
                            <input type="date" id="p_date" name="date_naissance" value="<?php echo htmlspecialchars($patient["Date_Naissance"]); ?>" required>
                        </div>
                        <div class="form-group full">
                            <label for="p_adresse">Adresse *</label>
                            <input type="text" id="p_adresse" name="adresse" value="<?php echo htmlspecialchars($patient["Adresse"]); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="p_ass">Assurance</label>
                            <select id="p_ass" name="type_assurance">
                                <option value="">-- Aucune --</option>
                                <?php foreach (["CNSS", "CNOPS", "PRIVEE", "AUTRE"] as $ass): ?>
                                    <option value="<?php echo $ass; ?>" <?php echo (($patient["Type_Assurance"] ?? "") === $ass) ? "selected" : ""; ?>>
                                        <?php echo $ass; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="p_num_ass">N° Assurance</label>
                            <input type="text" id="p_num_ass" name="numero_assurance" value="<?php echo htmlspecialchars($patient["Numero_Assurance"] ?? ""); ?>">
                        </div>
                        <div class="form-group full">
                            <label for="p_travail">Type de travail</label>
                            <select id="p_travail" name="type_travail">
                                <option value="">-- Non précisé --</option>
                                <?php foreach (["FONCTIONNAIRE PUBLIC", "FONCTIONNAIRE D'ETAT", "PRIVE", "AUTRE"] as $trv): ?>
                                    <option value="<?php echo htmlspecialchars($trv); ?>" <?php echo (($patient["Type_Travail"] ?? "") === $trv) ? "selected" : ""; ?>>
                                        <?php echo htmlspecialchars($trv); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 16px;">
                        <button type="button" class="btn btn-secondary" data-close-modal>Annuler</button>
                        <button type="submit" class="btn btn-primary">Sauvegarder</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
