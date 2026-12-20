<?php
// actions/download_document.php — Proxy sécurisé de lecture/téléchargement de documents médicaux privés

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/storage.php';

$user  = require_auth($conn);
$docId = (int)($_GET['id'] ?? 0);
$mode  = (($_GET['mode'] ?? 'inline') === 'download') ? 'attachment' : 'inline';

$st = $conn->prepare("SELECT * FROM Medical_Document WHERE ID_Document = ? LIMIT 1");
$st->bind_param("i", $docId);
$st->execute();
$doc = $st->get_result()->fetch_assoc();

if (!$doc) {
    http_response_code(404);
    die('Document médical introuvable.');
}

if (!can_access_document($conn, $user, $doc)) {
    log_audit($conn, $user, 'DOCUMENT_ACCESS_DENIED', 'Medical_Document', $docId, 'Accès refusé');
    http_response_code(403);
    die('Accès refusé à ce document médical.');
}

try {
    $bytes = read_medical_document_bytes($doc);
    log_audit($conn, $user, 'DOCUMENT_ACCESSED', 'Medical_Document', $docId, $doc['Original_Filename']);

    $mime = $doc['Mime_Type'];
    // Pour DICOM, forcer téléchargement sécurisé
    if ($mime === 'application/dicom' || $mime === 'application/octet-stream') {
        $mode = 'attachment';
    }
    $safeName = str_replace(['"', "\r", "\n"], '', $doc['Original_Filename']);
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . strlen($bytes));
    header("Content-Disposition: {$mode}; filename=\"{$safeName}\"");
    header('Cache-Control: private, no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
    echo $bytes;
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    die('Erreur lors de la lecture sécurisée du document.');
}
