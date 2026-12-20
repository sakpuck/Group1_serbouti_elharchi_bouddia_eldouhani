<?php
// actions/review_handler.php — Traitement sécurisé et unique des avis patients post-consultation

require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}
verify_csrf();

$rawToken = trim($_POST['token'] ?? '');
$overall  = (int)($_POST['overall_rating'] ?? 0);
$rBook    = !empty($_POST['rating_booking']) ? max(1, min(5, (int)$_POST['rating_booking'])) : null;
$rWait    = !empty($_POST['rating_wait']) ? max(1, min(5, (int)$_POST['rating_wait'])) : null;
$rStaff   = !empty($_POST['rating_staff']) ? max(1, min(5, (int)$_POST['rating_staff'])) : null;
$rComm    = !empty($_POST['rating_communication']) ? max(1, min(5, (int)$_POST['rating_communication'])) : null;
$rExp     = !empty($_POST['rating_experience']) ? max(1, min(5, (int)$_POST['rating_experience'])) : null;
$wentWell = trim($_POST['went_well'] ?? '') ?: null;
$toImpr   = trim($_POST['to_improve'] ?? '') ?: null;
$comments = trim($_POST['comments'] ?? '') ?: null;
$recomm   = in_array($_POST['would_recommend'] ?? '', ['OUI', 'NON'], true) ? $_POST['would_recommend'] : null;
$consent  = isset($_POST['public_consent']) ? 1 : 0;

if ($rawToken === '' || $overall < 1 || $overall > 5) {
    set_flash('error', 'Veuillez attribuer une note globale entre 1 et 5 étoiles.');
    header('Location: ../review.php?token=' . urlencode($rawToken));
    exit;
}

// Honeypot anti-spam
if (!empty($_POST['website_hp'])) {
    header('Location: ../index.php');
    exit;
}

$tokenHash = hash('sha256', $rawToken);
$st = $conn->prepare(
    "SELECT ID_Review, FK_ID_RDV, Moderation_Status, Token_Expires_At
     FROM Patient_Review WHERE Token_Hash = ? LIMIT 1"
);
$st->bind_param("s", $tokenHash);
$st->execute();
$rev = $st->get_result()->fetch_assoc();

if (!$rev || $rev['Moderation_Status'] !== 'PENDING_SUBMISSION' || strtotime($rev['Token_Expires_At']) < time()) {
    set_flash('error', 'Ce lien d’évaluation est invalide, expiré ou a déjà été utilisé.');
    header('Location: ../review.php?token=' . urlencode($rawToken));
    exit;
}

$up = $conn->prepare(
    "UPDATE Patient_Review
     SET Overall_Rating = ?, Rating_Booking = ?, Rating_Wait = ?, Rating_Staff = ?, Rating_Communication = ?,
         Rating_Experience = ?, Went_Well = ?, To_Improve = ?, Comments = ?, Would_Recommend = ?,
         Public_Consent = ?, Moderation_Status = 'SUBMITTED', Submitted_At = NOW()
     WHERE ID_Review = ? AND Moderation_Status = 'PENDING_SUBMISSION'"
);
$up->bind_param(
    "iiiiiissssii",
    $overall, $rBook, $rWait, $rStaff, $rComm, $rExp,
    $wentWell, $toImpr, $comments, $recomm, $consent, $rev['ID_Review']
);
$up->execute();

log_audit($conn, current_user($conn), 'PATIENT_REVIEW_SUBMITTED', 'Patient_Review', (int)$rev['ID_Review'], "RDV=#{$rev['FK_ID_RDV']}, Note={$overall}/5");
set_flash('success', 'Merci pour votre retour ! Votre évaluation a bien été enregistrée.');
header('Location: ../review.php?submitted=1');
exit;
