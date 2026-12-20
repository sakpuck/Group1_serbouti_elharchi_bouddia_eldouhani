<?php
// actions/document_handler.php — Téléversement et suppression de documents médicaux privés

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/storage.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../hms.php');
    exit;
}
verify_csrf();

$user   = require_role($conn, [ROLE_PATIENT, ROLE_MEDECIN, ROLE_SUPER_ADMIN]);
$action = $_POST['action'] ?? '';
$redir  = '../' . role_dashboard_url($user['Role']) . '?tab=' . preg_replace('/[^a-z_]/', '', $_POST['redirect_tab'] ?? 'documents');

try {
    if ($action === 'upload_documents') {
        if ($user['Role'] === ROLE_PATIENT) {
            $patientId = (int)$user['FK_ID_Patient'];
        } else {
            $patientId = (int)($_POST['fk_patient'] ?? 0);
            if ($user['Role'] === ROLE_MEDECIN && !doctor_can_access_patient($conn, (int)$user['FK_ID_Medecin'], $patientId)) {
                throw new Exception('Accès refusé : patient non assigné.');
            }
        }
        $rdvId = !empty($_POST['fk_rdv']) ? (int)$_POST['fk_rdv'] : null;
        if ($patientId <= 0 || empty($_FILES['medical_docs']['name'][0])) {
            throw new Exception('Veuillez sélectionner au moins un document médical.');
        }

        $cats = $_POST['doc_categories'] ?? [];
        $uploaded = 0;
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
            $cat = $cats[$i] ?? ($_POST['default_category'] ?? 'Autre document médical');
            $res = store_medical_document($conn, $single, $patientId, $rdvId, $cat, (int)$user['ID_Utilisateur']);
            log_audit($conn, $user, 'DOCUMENT_UPLOADED', 'Medical_Document', $res['id'], "{$res['category']} ({$res['filename']})");
            $uploaded++;
        }

        // Notifier les médecins du patient si un RDV est lié
        if ($rdvId && $uploaded > 0) {
            $mq = $conn->prepare("SELECT u.ID_Utilisateur FROM Rendez_Vous r JOIN Utilisateur u ON u.FK_ID_Medecin = r.FK_ID_Medecin WHERE r.ID_RDV = ? LIMIT 1");
            $mq->bind_param("i", $rdvId);
            $mq->execute();
            if ($mr = $mq->get_result()->fetch_assoc()) {
                notify_user($conn, (int)$mr['ID_Utilisateur'], 'Nouveaux documents médicaux', "{$uploaded} document(s) ajouté(s) pour le rendez-vous #{$rdvId}.", 'INFO');
            }
        }
        set_flash('success', "{$uploaded} document(s) médical(aux) téléversé(s) et protégé(s).");
    } elseif ($action === 'delete_document') {
        $docId = (int)($_POST['id_document'] ?? 0);
        $st = $conn->prepare("SELECT * FROM Medical_Document WHERE ID_Document = ? LIMIT 1");
        $st->bind_param("i", $docId);
        $st->execute();
        $doc = $st->get_result()->fetch_assoc();
        if (!$doc) throw new Exception('Document introuvable.');

        $canDelete = ($user['Role'] === ROLE_SUPER_ADMIN)
            || ($user['Role'] === ROLE_PATIENT && (int)$user['FK_ID_Patient'] === (int)$doc['FK_ID_Patient']);
        if (!$canDelete) {
            throw new Exception('Suppression non autorisée.');
        }

        $path = MEDICAL_DOCS_DIR . '/' . basename($doc['Storage_Key']);
        if (is_file($path)) {
            @unlink($path);
        }
        $del = $conn->prepare("DELETE FROM Medical_Document WHERE ID_Document = ?");
        $del->bind_param("i", $docId);
        $del->execute();
        log_audit($conn, $user, 'DOCUMENT_DELETED', 'Medical_Document', $docId, $doc['Original_Filename']);
        set_flash('success', 'Document médical supprimé.');
    }
} catch (Throwable $e) {
    set_flash('error', $e->getMessage());
}

header("Location: {$redir}");
exit;
