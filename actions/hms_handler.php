<?php
// actions/hms_handler.php — Opérations hospitalières administratives RBAC + Automatisation

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/mailer.php';
require_once __DIR__ . '/../cron/run_jobs.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../hms.php');
    exit;
}
verify_csrf();

$user    = require_role($conn, [ROLE_SUPER_ADMIN, ROLE_ADMIN]);
$action  = $_POST['action'] ?? '';
$tab     = preg_replace('/[^a-z_]/', '', $_POST['redirect_tab'] ?? 'overview');
$backUrl = '../' . role_dashboard_url($user['Role']) . '?tab=' . $tab;

$actionPerms = [
    'add_specialite'            => 'hospital.manage_specialites',
    'delete_specialite'         => 'hospital.manage_specialites',
    'add_medecin'               => 'hospital.manage_personnel',
    'toggle_medecin'            => 'hospital.manage_personnel',
    'add_infirmier'             => 'hospital.manage_personnel',
    'toggle_infirmier'          => 'hospital.manage_personnel',
    'add_patient'               => 'hospital.manage_patients',
    'delete_patient'            => 'hospital.manage_patients',
    'save_dossier'              => 'hospital.view_clinique',
    'add_medicament'            => 'hospital.manage_pharmacie',
    'update_stock'              => 'hospital.manage_pharmacie',
    'add_rdv'                   => 'hospital.manage_rdv',
    'update_rdv_statut'         => 'hospital.manage_rdv',
    'add_hospitalisation'       => 'hospital.manage_hosp',
    'discharge_hospitalisation' => 'hospital.manage_hosp',
    'add_facture'               => 'hospital.manage_factures',
    'toggle_facture'            => 'hospital.manage_factures',
    'moderate_review'           => 'reviews.manage',
    'retry_email'               => 'emails.manage',
    'run_cron_manual'           => 'cron.run',
];

if (!isset($actionPerms[$action]) || !has_permission($user, $actionPerms[$action])) {
    log_audit($conn, $user, 'HMS_ACTION_DENIED', 'Action', null, "Action={$action}");
    http_response_code(403);
    set_flash('error', 'Action hospitalière non autorisée pour votre rôle.');
    header("Location: {$backUrl}");
    exit;
}

try {
    switch ($action) {
        case 'add_specialite':
            $nom  = trim($_POST['nom_specialite'] ?? '');
            $desc = trim($_POST['description'] ?? '') ?: 'NOT SET';
            $st = $conn->prepare("INSERT INTO Specialite (Nom_Specialite, Description) VALUES (?, ?)");
            $st->bind_param("ss", $nom, $desc);
            $st->execute();
            log_audit($conn, $user, 'SPECIALITE_ADDED', 'Specialite', (int)$st->insert_id, $nom);
            set_flash('success', 'Spécialité ajoutée.');
            break;

        case 'delete_specialite':
            $id = (int)$_POST['id'];
            $st = $conn->prepare("DELETE FROM Specialite WHERE ID_Specialite = ?");
            $st->bind_param("i", $id);
            $st->execute();
            log_audit($conn, $user, 'SPECIALITE_DELETED', 'Specialite', $id);
            set_flash('success', 'Spécialité supprimée.');
            break;

        case 'add_medecin':
            $email = !empty($_POST['email']) ? trim($_POST['email']) : null;
            $aff   = (($_POST['affectation'] ?? '') === 'Non Active') ? 'Non Active' : 'Active';
            $fk    = (int)$_POST['fk_specialite'];
            $st = $conn->prepare("INSERT INTO Medecin (Nom, Prenom, Email, Telephone, Affectation, FK_ID_Specialite) VALUES (?, ?, ?, ?, ?, ?)");
            $st->bind_param("sssssi", $_POST['nom'], $_POST['prenom'], $email, $_POST['telephone'], $aff, $fk);
            $st->execute();
            $mid = (int)$st->insert_id;
            // Créer automatiquement des horaires par défaut Lun-Ven 09:00-17:00
            if (table_exists($conn, 'Doctor_Schedule')) {
                $sc = $conn->prepare("INSERT IGNORE INTO Doctor_Schedule (FK_ID_Medecin, Day_Of_Week, Start_Time, End_Time, Slot_Minutes, Is_Active) VALUES (?, ?, '09:00:00', '17:00:00', 30, 1)");
                for ($d = 1; $d <= 5; $d++) { $sc->bind_param("ii", $mid, $d); $sc->execute(); }
            }
            log_audit($conn, $user, 'MEDECIN_ADDED', 'Medecin', $mid, $_POST['nom']);
            set_flash('success', 'Médecin enregistré avec planning par défaut (Lun–Ven 09h–17h).');
            break;

        case 'toggle_medecin':
            $id = (int)$_POST['id'];
            $st = $conn->prepare("UPDATE Medecin SET Affectation = IF(Affectation = 'Active', 'Non Active', 'Active') WHERE ID_Medecin = ?");
            $st->bind_param("i", $id);
            $st->execute();
            log_audit($conn, $user, 'MEDECIN_TOGGLED', 'Medecin', $id);
            set_flash('success', 'Statut du médecin mis à jour.');
            break;

        case 'add_patient':
            $email = !empty($_POST['email']) ? trim($_POST['email']) : null;
            $assur = in_array($_POST['type_assurance'] ?? '', ['CNSS','CNOPS','PRIVEE','AUTRE'], true) ? $_POST['type_assurance'] : null;
            $numA  = !empty($_POST['numero_assurance']) ? trim($_POST['numero_assurance']) : null;
            $trav  = in_array($_POST['type_travail'] ?? '', ['FONCTIONNAIRE PUBLIC',"FONCTIONNAIRE D'ETAT",'PRIVE','AUTRE'], true) ? $_POST['type_travail'] : null;
            $st = $conn->prepare("INSERT INTO Patient (Nom, Prenom, Sexe, Adresse, Date_Naissance, Telephone, Email, Type_Assurance, Numero_Assurance, Type_Travail) VALUES (?,?,?,?,?,?,?,?,?,?)");
            $st->bind_param("ssssssssss", $_POST['nom'], $_POST['prenom'], $_POST['sexe'], $_POST['adresse'], $_POST['date_naissance'], $_POST['telephone'], $email, $assur, $numA, $trav);
            $st->execute();
            log_audit($conn, $user, 'PATIENT_ADDED', 'Patient', (int)$st->insert_id, $_POST['nom']);
            set_flash('success', 'Patient créé avec succès.');
            break;

        case 'delete_patient':
            $id = (int)$_POST['id'];
            $st = $conn->prepare("DELETE FROM Patient WHERE ID_Patient = ?");
            $st->bind_param("i", $id);
            $st->execute();
            log_audit($conn, $user, 'PATIENT_DELETED', 'Patient', $id);
            set_flash('success', 'Patient supprimé.');
            break;

        case 'save_dossier':
            $pid = (int)$_POST['fk_patient'];
            $ant = trim($_POST['antecedents'] ?: 'AUCUN ANTECEDENT');
            $trt = trim($_POST['traitement'] ?: 'AUCUN TRAITEMENT');
            $all = trim($_POST['allergies'] ?: 'AUCUNE ALLERGIE');
            $gs  = $_POST['groupe_sanguin'];
            $st  = $conn->prepare(
                "INSERT INTO Dossier_Medical (Antecedents, Traitement, Allergies, Groupe_Sanguin, FK_ID_Patient)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE Antecedents=VALUES(Antecedents), Traitement=VALUES(Traitement), Allergies=VALUES(Allergies), Groupe_Sanguin=VALUES(Groupe_Sanguin)"
            );
            $st->bind_param("ssssi", $ant, $trt, $all, $gs, $pid);
            $st->execute();
            log_audit($conn, $user, 'DOSSIER_SAVED', 'Patient', $pid);
            set_flash('success', 'Dossier médical enregistré / mis à jour.');
            break;

        case 'add_infirmier':
            $tel  = !empty($_POST['telephone']) ? trim($_POST['telephone']) : null;
            $stat = (($_POST['statut'] ?? '') === 'ASSIGNE') ? 'ASSIGNE' : 'NON ASSIGNE';
            $st = $conn->prepare("INSERT INTO Infirmier (Nom, Prenom, Service, Statut, Telephone) VALUES (?, ?, ?, ?, ?)");
            $st->bind_param("sssss", $_POST['nom'], $_POST['prenom'], $_POST['service'], $stat, $tel);
            $st->execute();
            log_audit($conn, $user, 'INFIRMIER_ADDED', 'Infirmier', (int)$st->insert_id, $_POST['nom']);
            set_flash('success', 'Infirmier ajouté.');
            break;

        case 'toggle_infirmier':
            $id = (int)$_POST['id'];
            $st = $conn->prepare("UPDATE Infirmier SET Statut = IF(Statut = 'ASSIGNE', 'NON ASSIGNE', 'ASSIGNE') WHERE ID_Infirmier = ?");
            $st->bind_param("i", $id);
            $st->execute();
            log_audit($conn, $user, 'INFIRMIER_TOGGLED', 'Infirmier', $id);
            set_flash('success', 'Affectation infirmier mise à jour.');
            break;

        case 'add_medicament':
            $prix = max(0, (float)$_POST['prix']);
            $qte  = max(0, (int)$_POST['quantite']);
            $st = $conn->prepare("INSERT INTO Medicament (Nom, Dosage, Forme, Description, Prix, Quantite) VALUES (?, ?, ?, ?, ?, ?)");
            $st->bind_param("ssssdi", $_POST['nom'], $_POST['dosage'], $_POST['forme'], $_POST['description'], $prix, $qte);
            $st->execute();
            log_audit($conn, $user, 'MEDICAMENT_ADDED', 'Medicament', (int)$st->insert_id, $_POST['nom']);
            set_flash('success', 'Médicament ajouté au stock.');
            break;

        case 'update_stock':
            $qte = max(0, (int)$_POST['quantite']);
            $id  = (int)$_POST['id'];
            $st  = $conn->prepare("UPDATE Medicament SET Quantite = ? WHERE ID_Medicament = ?");
            $st->bind_param("ii", $qte, $id);
            $st->execute();
            log_audit($conn, $user, 'STOCK_UPDATED', 'Medicament', $id, "Quantite={$qte}");
            set_flash('success', 'Stock mis à jour.');
            break;

        case 'add_rdv':
            $rawDt = trim($_POST['date_heure'] ?? '');
            $dt    = str_replace('T', ' ', $rawDt) . (strlen($rawDt) === 16 ? ':00' : '');
            $pid   = (int)$_POST['fk_patient'];
            $mid   = (int)$_POST['fk_medecin'];
            $ref   = generate_rdv_reference();
            $st    = $conn->prepare("INSERT INTO Rendez_Vous (Reference_Code, Date_Heure, Motif, Statut, FK_ID_Patient, FK_ID_Medecin) VALUES (?, ?, ?, 'EN ATTENTE', ?, ?)");
            $st->bind_param("sssii", $ref, $dt, $_POST['motif'], $pid, $mid);
            $st->execute();
            $rid = (int)$st->insert_id;
            send_appointment_received_email($conn, $rid);
            log_audit($conn, $user, 'RDV_CREATED', 'Rendez_Vous', $rid, "Ref={$ref}");
            set_flash('success', "Rendez-vous {$ref} planifié.");
            break;

        case 'update_rdv_statut':
            $id   = (int)$_POST['id'];
            $stat = $_POST['statut'] ?? '';
            $valid = ['EN ATTENTE','EN REVISION','ATTENTE DOCUMENTS','CONFIRME','REPROGRAMMATION','ACHEVE','ANNULE','REFUSE'];
            if (!in_array($stat, $valid, true)) throw new Exception('Statut invalide.');

            $oldQ = $conn->prepare("SELECT Statut FROM Rendez_Vous WHERE ID_RDV = ?");
            $oldQ->bind_param("i", $id); $oldQ->execute();
            $oldStat = $oldQ->get_result()->fetch_assoc()['Statut'] ?? '';

            $propRaw = trim($_POST['proposed_date_heure'] ?? '');
            if ($stat === 'REPROGRAMMATION' && $propRaw !== '') {
                $propDt  = str_replace('T', ' ', $propRaw) . (strlen($propRaw) === 16 ? ':00' : '');
                $rawTok  = bin2hex(random_bytes(32));
                $tokHash = hash('sha256', $rawTok);
                $st = $conn->prepare("UPDATE Rendez_Vous SET Statut = 'REPROGRAMMATION', Proposed_Date_Heure = ?, Reschedule_Token_Hash = ? WHERE ID_RDV = ?");
                $st->bind_param("ssi", $propDt, $tokHash, $id);
                $st->execute();
                send_appointment_reschedule_email($conn, $id, $propDt, $rawTok, 'Proposition administrative');
            } else {
                $completedSql = ($stat === 'ACHEVE') ? ', Completed_At = COALESCE(Completed_At, NOW())' : '';
                $st = $conn->prepare("UPDATE Rendez_Vous SET Statut = ?{$completedSql} WHERE ID_RDV = ?");
                $st->bind_param("si", $stat, $id);
                $st->execute();
                if ($stat === 'CONFIRME' && $oldStat !== 'CONFIRME') send_appointment_confirmed_email($conn, $id);
                if (in_array($stat, ['ANNULE','REFUSE'], true)) send_appointment_cancelled_email($conn, $id);
                if ($stat === 'ACHEVE' && $oldStat !== 'ACHEVE') schedule_post_consultation_review($conn, $id);
            }
            log_audit($conn, $user, 'RDV_STATUS_UPDATED', 'Rendez_Vous', $id, $stat);
            set_flash('success', "Statut du rendez-vous mis à jour ({$stat}).");
            break;

        case 'add_hospitalisation':
            $chambre = (int)$_POST['numero_chambre'];
            if ($chambre < 1 || $chambre > 2000) throw new Exception('Le numéro de chambre doit être entre 1 et 2000.');
            $pid  = (int)$_POST['fk_patient'];
            $cid  = !empty($_POST['fk_consultation']) ? (int)$_POST['fk_consultation'] : null;
            $type = $_POST['type_de_paiement'];
            $st   = $conn->prepare("INSERT INTO Hospitalisation (Type_De_Paiement, Motif, Numero_Chambre, FK_ID_Patient, FK_ID_Consultation) VALUES (?, ?, ?, ?, ?)");
            $st->bind_param("ssiii", $type, $_POST['motif'], $chambre, $pid, $cid);
            $st->execute();
            log_audit($conn, $user, 'HOSPITALISATION_ADDED', 'Hospitalisation', (int)$st->insert_id, "Chambre={$chambre}");
            set_flash('success', "Patient admis en chambre n°{$chambre}.");
            break;

        case 'discharge_hospitalisation':
            $id = (int)$_POST['id'];
            $st = $conn->prepare("UPDATE Hospitalisation SET Statut = 'TERMINE', Date_Sortie = NOW() WHERE ID_Hospitalisation = ?");
            $st->bind_param("i", $id);
            $st->execute();
            log_audit($conn, $user, 'HOSPITALISATION_DISCHARGED', 'Hospitalisation', $id);
            set_flash('success', 'Sortie hospitalière validée.');
            break;

        case 'add_facture':
            $montant = max(0, (float)$_POST['montant']);
            $pid     = (int)$_POST['fk_patient'];
            $hid     = !empty($_POST['fk_hospitalisation']) ? (int)$_POST['fk_hospitalisation'] : null;
            $mode    = $_POST['mode_de_paiement'];
            $stat    = (($_POST['statut'] ?? '') === 'PAYE') ? 'PAYE' : 'NON PAYE';
            $st      = $conn->prepare("INSERT INTO Facture (Montant, Mode_De_Paiement, Statut, FK_ID_Patient, FK_ID_Hospitalisation) VALUES (?, ?, ?, ?, ?)");
            $st->bind_param("dssii", $montant, $mode, $stat, $pid, $hid);
            $st->execute();
            log_audit($conn, $user, 'FACTURE_CREATED', 'Facture', (int)$st->insert_id, "Montant={$montant}");
            set_flash('success', 'Facture émise avec succès.');
            break;

        case 'toggle_facture':
            $id = (int)$_POST['id'];
            $st = $conn->prepare("UPDATE Facture SET Statut = IF(Statut = 'PAYE', 'NON PAYE', 'PAYE') WHERE ID_Facture = ?");
            $st->bind_param("i", $id);
            $st->execute();
            log_audit($conn, $user, 'FACTURE_TOGGLED', 'Facture', $id);
            set_flash('success', 'Statut de paiement mis à jour.');
            break;

        case 'moderate_review':
            // Ne modifie JAMAIS la note ni le texte original du patient — uniquement le statut de visibilité
            $rid = (int)($_POST['id_review'] ?? 0);
            $mod = $_POST['moderation_status'] ?? '';
            if (!in_array($mod, ['SUBMITTED', 'APPROVED_PUBLIC', 'HIDDEN'], true)) {
                throw new Exception('Statut de modération invalide.');
            }
            $up = $conn->prepare("UPDATE Patient_Review SET Moderation_Status = ? WHERE ID_Review = ? AND Moderation_Status <> 'PENDING_SUBMISSION'");
            $up->bind_param("si", $mod, $rid);
            $up->execute();
            log_audit($conn, $user, 'REVIEW_MODERATED', 'Patient_Review', $rid, "Moderation={$mod}");
            set_flash('success', "Statut de modération mis à jour ({$mod}). Le texte original est préservé intégralement.");
            break;

        case 'retry_email':
            $lid = (int)($_POST['id_log'] ?? 0);
            $res = dispatch_logged_email($conn, $lid);
            log_audit($conn, $user, 'EMAIL_RETRIED', 'Email_Notification_Log', $lid, "Result={$res['status']}");
            set_flash($res['status'] === 'ACCEPTED_BY_PROVIDER' ? 'success' : 'error', "Résultat de la relance email #{$lid} : {$res['status']}" . (!empty($res['error']) ? " — {$res['error']}" : ''));
            break;

        case 'run_cron_manual':
            $stats = run_kardia_background_jobs($conn);
            log_audit($conn, $user, 'CRON_MANUAL_RUN', 'System', null, json_encode($stats));
            set_flash('success', "Tâches exécutées : {$stats['reminders_48h']} rappels 48h, {$stats['reminders_24h']} rappels 24h, {$stats['queued_dispatched']} file traitée, {$stats['retried_failed']} reprises.");
            break;
    }
} catch (Throwable $e) {
    try { $conn->rollback(); } catch (Throwable $_) {}
    $msg = ($e instanceof mysqli_sql_exception && $e->getCode() === 1062)
        ? 'Conflit d’unicité (doublon détecté).'
        : (($e instanceof mysqli_sql_exception && $e->getCode() === 1451)
            ? 'Suppression impossible : cet enregistrement est référencé par d’autres données.'
            : $e->getMessage());
    set_flash('error', $msg);
}

header("Location: {$backUrl}");
exit;
