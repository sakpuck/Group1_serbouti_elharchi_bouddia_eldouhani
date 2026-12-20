<?php
// actions/book_rdv.php — Demande de rendez-vous enrichie (Intake clinique, créneaux vérifiés, documents privés, email auto)

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/storage.php';
require_once __DIR__ . '/../config/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}
verify_csrf();

$authUser  = current_user($conn);
$sessionPatientId = !empty($_SESSION['patient_id']) ? (int)$_SESSION['patient_id'] : (($authUser && $authUser['Role'] === ROLE_PATIENT && !empty($authUser['FK_ID_Patient'])) ? (int)$authUser['FK_ID_Patient'] : 0);
$isPatient = ($sessionPatientId > 0);
$returnUrl = ($isPatient && ($_POST['source'] ?? '') === 'patient_dashboard')
    ? '../patient/rendez_vous.php'
    : '../index.php#rendez-vous';

$idMedecin = (int)($_POST['id_medecin'] ?? 0);
$rawDate   = trim($_POST['preferred_date'] ?? '');
$rawTime   = trim($_POST['preferred_time'] ?? '');
$rawDt     = trim($_POST['date_heure'] ?? '');

if ($rawDate !== '' && $rawTime !== '') {
    $dateHeure = $rawDate . ' ' . (strlen($rawTime) === 5 ? $rawTime . ':00' : $rawTime);
} elseif ($rawDt !== '') {
    $dateHeure = str_replace('T', ' ', $rawDt) . (strlen($rawDt) === 16 ? ':00' : '');
} else {
    $dateHeure = '';
}

$motif = trim($_POST['motif'] ?? '') ?: 'Consultation médicale';

if ($idMedecin <= 0 || $dateHeure === '' || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $dateHeure)) {
    set_flash('error', 'Veuillez sélectionner un médecin, une date et un créneau horaire valide.');
    header("Location: {$returnUrl}");
    exit;
}

try {
    // Vérification explicite de disponibilité avant insertion
    $chkSlot = $conn->prepare(
        "SELECT ID_RDV FROM Rendez_Vous
         WHERE FK_ID_Medecin = ? AND Date_Heure = ? AND Statut NOT IN ('ANNULE','REFUSE') LIMIT 1"
    );
    $chkSlot->bind_param("is", $idMedecin, $dateHeure);
    $chkSlot->execute();
    if ($chkSlot->get_result()->num_rows > 0) {
        throw new Exception('Ce créneau vient d’être réservé. Veuillez choisir un autre horaire.');
    }

    $conn->begin_transaction();

    if ($isPatient) {
        $idPatient = $sessionPatientId;
        $emailPost = trim($_POST['email'] ?? '');
        if ($emailPost !== '' && filter_var($emailPost, FILTER_VALIDATE_EMAIL)) {
            $upE = $conn->prepare("UPDATE Patient SET Email = ? WHERE ID_Patient = ?");
            $upE->bind_param("si", $emailPost, $idPatient);
            $upE->execute();
        }
    } else {
        $nom        = trim($_POST['nom'] ?? '');
        $prenom     = trim($_POST['prenom'] ?? '');
        $sexe       = in_array($_POST['sexe'] ?? '', ['F', 'M'], true) ? $_POST['sexe'] : 'M';
        $adresse    = trim($_POST['adresse'] ?? '');
        $dob        = trim($_POST['date_naissance'] ?? '');
        $telephone  = trim($_POST['telephone'] ?? '');
        $email      = trim($_POST['email'] ?? '') ?: null;
        $assurance  = in_array($_POST['type_assurance'] ?? '', ['CNSS', 'CNOPS', 'PRIVEE', 'AUTRE'], true) ? $_POST['type_assurance'] : null;
        $numAssur   = trim($_POST['numero_assurance'] ?? '') ?: null;
        $travail    = in_array($_POST['type_travail'] ?? '', ['FONCTIONNAIRE PUBLIC', "FONCTIONNAIRE D'ETAT", 'PRIVE', 'AUTRE'], true) ? $_POST['type_travail'] : null;

        if (!$nom || !$prenom || !$adresse || !$dob || !$telephone) {
            throw new Exception('Veuillez renseigner vos coordonnées complètes (nom, prénom, date de naissance, téléphone, adresse).');
        }

        $stmt = $conn->prepare("SELECT ID_Patient FROM Patient WHERE Telephone = ? LIMIT 1");
        $stmt->bind_param("s", $telephone);
        $stmt->execute();
        if ($row = $stmt->get_result()->fetch_assoc()) {
            $idPatient = (int)$row['ID_Patient'];
            if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $upE = $conn->prepare("UPDATE Patient SET Email = COALESCE(Email, ?) WHERE ID_Patient = ?");
                $upE->bind_param("si", $email, $idPatient);
                $upE->execute();
            }
        } else {
            $insP = $conn->prepare(
                "INSERT INTO Patient (Nom, Prenom, Sexe, Adresse, Date_Naissance, Telephone, Email, Type_Assurance, Numero_Assurance, Type_Travail)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $insP->bind_param("ssssssssss", $nom, $prenom, $sexe, $adresse, $dob, $telephone, $email, $assurance, $numAssur, $travail);
            $insP->execute();
            $idPatient = (int)$insP->insert_id;
        }
    }

    $refCode = generate_rdv_reference();
    if (v2_tables_ready($conn)) {
        $insR = $conn->prepare(
            "INSERT INTO Rendez_Vous (Reference_Code, Date_Heure, Motif, Statut, Clinical_Priority, FK_ID_Patient, FK_ID_Medecin)
             VALUES (?, ?, ?, 'EN ATTENTE', 'NORMALE', ?, ?)"
        );
        $insR->bind_param("sssii", $refCode, $dateHeure, $motif, $idPatient, $idMedecin);
    } else {
        $insR = $conn->prepare("INSERT INTO Rendez_Vous (Date_Heure, Motif, FK_ID_Patient, FK_ID_Medecin) VALUES (?, ?, ?, ?)");
        $insR->bind_param("ssii", $dateHeure, $motif, $idPatient, $idMedecin);
    }
    $insR->execute();
    $rdvId = (int)$insR->insert_id;

    // Enregistrer les informations cliniques pré-consultation (Appointment_Intake)
    if (table_exists($conn, 'Appointment_Intake')) {
        $reasonType  = in_array($_POST['reason_type'] ?? '', ['PREMIERE_CONSULTATION','SUIVI','SECOND_AVIS','BILAN'], true) ? $_POST['reason_type'] : 'PREMIERE_CONSULTATION';
        $symptoms    = trim($_POST['symptoms_description'] ?? '') ?: null;
        $onset       = !empty($_POST['symptom_onset_date']) ? $_POST['symptom_onset_date'] : null;
        $duration    = trim($_POST['symptom_duration'] ?? '') ?: null;
        $worsening   = in_array($_POST['symptoms_worsening'] ?? '', ['OUI','NON','INCONNU'], true) ? $_POST['symptoms_worsening'] : 'NON';
        $existDiag   = in_array($_POST['existing_diagnosis'] ?? '', ['OUI','NON','EN_INVESTIGATION','INCERTAIN'], true) ? $_POST['existing_diagnosis'] : 'NON';
        $rareDisease = in_array($_POST['rare_disease_diagnosed'] ?? '', ['OUI','NON','INCERTAIN'], true) ? $_POST['rare_disease_diagnosed'] : 'NON';
        $chronic     = in_array($_POST['chronic_condition'] ?? '', ['OUI','NON','INCERTAIN'], true) ? $_POST['chronic_condition'] : 'NON';
        $prevTreat   = in_array($_POST['previous_treatment_plan'] ?? '', ['OUI','NON'], true) ? $_POST['previous_treatment_plan'] : 'NON';
        $currTreat   = in_array($_POST['currently_under_treatment'] ?? '', ['OUI','NON'], true) ? $_POST['currently_under_treatment'] : 'NON';
        $clinNotes   = trim($_POST['clinician_told_notes'] ?? '') ?: null;
        $histNotes   = trim($_POST['medical_history_notes'] ?? '') ?: null;
        $patUrgency  = in_array($_POST['patient_urgency'] ?? '', ['ROUTINE','PREOCCUPANT','AGGRAVATION','RAPIDE'], true) ? $_POST['patient_urgency'] : 'ROUTINE';
        $addComm     = trim($_POST['additional_comments'] ?? '') ?: null;

        $insI = $conn->prepare(
            "INSERT INTO Appointment_Intake
             (FK_ID_RDV, Reason_Type, Symptoms_Description, Symptom_Onset_Date, Symptom_Duration, Symptoms_Worsening,
              Existing_Diagnosis, Rare_Disease_Diagnosed, Chronic_Condition, Previous_Treatment_Plan,
              Currently_Under_Treatment, Clinician_Told_Notes, Medical_History_Notes, Patient_Urgency, Additional_Comments)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $insI->bind_param(
            "issssssssssssss",
            $rdvId, $reasonType, $symptoms, $onset, $duration, $worsening,
            $existDiag, $rareDisease, $chronic, $prevTreat,
            $currTreat, $clinNotes, $histNotes, $patUrgency, $addComm
        );
        $insI->execute();
    }

    // Documents médicaux joints durant la demande
    $uploadedCount = 0;
    if (table_exists($conn, 'Medical_Document') && !empty($_FILES['medical_docs']['name'][0])) {
        $cats = $_POST['doc_categories'] ?? [];
        $count = count($_FILES['medical_docs']['name']);
        for ($i = 0; $i < min($count, 8); $i++) {
            if ($_FILES['medical_docs']['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
            $single = [
                'name'     => $_FILES['medical_docs']['name'][$i],
                'type'     => $_FILES['medical_docs']['type'][$i],
                'tmp_name' => $_FILES['medical_docs']['tmp_name'][$i],
                'error'    => $_FILES['medical_docs']['error'][$i],
                'size'     => $_FILES['medical_docs']['size'][$i],
            ];
            $cat = $cats[$i] ?? 'Autre document médical';
            store_medical_document($conn, $single, $idPatient, $rdvId, $cat, $authUser ? (int)$authUser['ID_Utilisateur'] : null);
            $uploadedCount++;
        }
    }

    // Notifier le médecin concerné
    if (rbac_tables_ready($conn)) {
        $uDoc = $conn->prepare("SELECT ID_Utilisateur FROM Utilisateur WHERE FK_ID_Medecin = ? LIMIT 1");
        $uDoc->bind_param("i", $idMedecin);
        $uDoc->execute();
        if ($docAcc = $uDoc->get_result()->fetch_assoc()) {
            $docNote = "Nouvelle demande {$refCode} pour le {$dateHeure} ({$motif})" . ($uploadedCount ? " — {$uploadedCount} document(s) joint(s)." : '.');
            notify_user($conn, (int)$docAcc['ID_Utilisateur'], 'Nouvelle demande de rendez-vous', $docNote, 'INFO');
        }
    }

    $conn->commit();

    // Email automatique d'accusé de réception (hors transaction principale)
    send_appointment_received_email($conn, $rdvId);
    log_audit($conn, $authUser, 'APPOINTMENT_REQUESTED', 'Rendez_Vous', $rdvId, "Ref={$refCode}, Docs={$uploadedCount}");

    $docTxt = $uploadedCount > 0 ? " ({$uploadedCount} document(s) médical(aux) sécurisé(s))" : '';
    set_flash('success', "Demande {$refCode} enregistrée (EN ATTENTE de validation médicale) pour le {$dateHeure}{$docTxt}.");
} catch (Throwable $e) {
    try { $conn->rollback(); } catch (Throwable $_) {}
    if ($e instanceof mysqli_sql_exception && $e->getCode() === 1062) {
        set_flash('error', 'Ce créneau est déjà réservé pour ce médecin. Choisissez un autre horaire.');
    } else {
        set_flash('error', $e->getMessage());
    }
}

header("Location: {$returnUrl}");
exit;
