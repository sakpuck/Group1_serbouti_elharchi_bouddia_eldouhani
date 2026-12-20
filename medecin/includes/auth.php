<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';

// Pont de session automatique si le médecin s'est connecté via ../hms.php
if (empty($_SESSION['medecin']) && !empty($_SESSION['auth_user_id']) && ($_SESSION['auth_role'] ?? '') === 'MEDECIN') {
    $stBridge = $pdo->prepare(
        "SELECT m.ID_Medecin AS id, m.Nom AS nom, m.Prenom AS prenom,
                COALESCE(m.Email, u.Email) AS email, s.Nom_Specialite AS specialite
         FROM Utilisateur u
         JOIN medecin m ON m.ID_Medecin = u.FK_ID_Medecin
         JOIN specialite s ON s.ID_Specialite = m.FK_ID_Specialite
         WHERE u.ID_Utilisateur = ? AND u.Statut = 'ACTIF' LIMIT 1"
    );
    $stBridge->execute([(int)$_SESSION['auth_user_id']]);
    if ($bm = $stBridge->fetch()) {
        $_SESSION['medecin'] = $bm;
    }
}

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function require_login() {
    if (empty($_SESSION['medecin'])) { header('Location: login.php'); exit; }
}
function medecin() { return $_SESSION['medecin']; }
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_check($t) { return hash_equals($_SESSION['csrf'] ?? '', $t ?? ''); }

function statut_css($s) {
    $u = strtoupper((string)$s);
    if (in_array($u, ['EN ATTENTE', 'EN REVISION', 'ATTENTE DOCUMENTS', 'REPROGRAMMATION'], true)) return 'en_attente';
    if ($u === 'CONFIRME') return 'confirme';
    if ($u === 'ACHEVE') return 'termine';
    if (in_array($u, ['ANNULE', 'REFUSE'], true)) return 'annule';
    return 'en_attente';
}

function statut_label($s) {
    $map = [
        'EN ATTENTE'        => 'En attente',
        'EN REVISION'       => 'En révision',
        'ATTENTE DOCUMENTS' => 'Attente docs',
        'CONFIRME'          => 'Confirmé',
        'REPROGRAMMATION'   => 'Reprogrammation',
        'ACHEVE'            => 'Terminé',
        'ANNULE'            => 'Annulé',
        'REFUSE'            => 'Refusé',
        'en_attente'        => 'En attente',
        'confirme'          => 'Confirmé',
        'termine'           => 'Terminé',
        'annule'            => 'Annulé',
    ];
    return $map[$s] ?? $s;
}

function is_open_statut($s) {
    return in_array(strtoupper((string)$s), ['EN ATTENTE', 'EN REVISION', 'ATTENTE DOCUMENTS', 'CONFIRME', 'REPROGRAMMATION'], true);
}

function age($date) {
    if (!$date) return 0;
    return (new DateTime($date))->diff(new DateTime())->y;
}
