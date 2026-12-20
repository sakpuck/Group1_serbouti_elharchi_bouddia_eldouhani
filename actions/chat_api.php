<?php
// actions/chat_api.php — Assistant IA KARDIà (Stage B : Proxy Gemini API côté serveur + Sécurité médicale)

require_once __DIR__ . '/../config/auth.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée.']);
    exit;
}

verify_csrf();

$raw  = file_get_contents('php://input');
$data = json_decode($raw ?: '', true) ?: $_POST;
$msg  = trim((string)($data['message'] ?? ''));
$hist = is_array($data['history'] ?? null) ? array_slice($data['history'], -6) : [];

if ($msg === '' || mb_strlen($msg) > 1000) {
    http_response_code(400);
    echo json_encode(['error' => 'Veuillez saisir un message (max 1000 caractères).']);
    exit;
}

$user = current_user($conn);
$role = $user['Role'] ?? 'GUEST';
$ip   = client_ip();
$t0   = microtime(true);

$logChat = function (string $status) use ($conn, $user, $role, $ip, $t0): void {
    if (!table_exists($conn, 'Chat_Usage_Log')) return;
    $ms  = (int)round((microtime(true) - $t0) * 1000);
    $uid = $user ? (int)$user['ID_Utilisateur'] : null;
    try {
        $st = $conn->prepare("INSERT INTO Chat_Usage_Log (FK_ID_Utilisateur, Role, IP_Address, Status, Latency_Ms) VALUES (?, ?, ?, ?, ?)");
        $st->bind_param("isssi", $uid, $role, $ip, $status, $ms);
        $st->execute();
    } catch (Throwable $e) {}
};

// Rate-limit : max 25 requêtes / 10 minutes par IP
if (table_exists($conn, 'Chat_Usage_Log')) {
    $rl = $conn->prepare("SELECT COUNT(*) c FROM Chat_Usage_Log WHERE IP_Address = ? AND Created_At >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
    $rl->bind_param("s", $ip);
    $rl->execute();
    if ((int)$rl->get_result()->fetch_assoc()['c'] >= 25) {
        $logChat('RATE_LIMITED');
        http_response_code(429);
        echo json_encode(['reply' => 'Vous avez atteint la limite temporaire de messages. Veuillez patienter quelques minutes ou appeler l’accueil au ' . HOSPITAL_PHONE . '.']);
        exit;
    }
}

// 1. Intercepteur déterministe d'urgence médicale (jamais délégué à l'IA seule)
$redFlags = '/(douleur\s+thoracique|douleur\s+poitrine|ne\s+respire\s+plus|difficult[eé]\s+[aà]\s+respirer|avc|paralysie|perte\s+de\s+connaissance|h[eé]morragie|suicide|envie\s+de\s+mourir|chest\s+pain|can\'t\s+breathe|unconscious|stroke)/iu';
if (preg_match($redFlags, $msg)) {
    $logChat('SAFETY_REDIRECT');
    echo json_encode([
        'safety_alert' => true,
        'reply' => "⚠️ **Urgence médicale potentielle détectée.**\n\n"
                 . "Cet assistant ne remplace pas un médecin et ne traite pas les urgences.\n"
                 . "• Appelez immédiatement les **Urgences 24h/24 de " . HOSPITAL_NAME . "** au **" . HOSPITAL_PHONE . "** ou le **SAMU (141) / Protection Civile (15)** au Maroc.\n"
                 . "• Rendez-vous au service des urgences le plus proche sans attendre une confirmation de rendez-vous en ligne.",
    ]);
    exit;
}

// 2. Contexte non sensible de l'établissement (jamais de Dossier_Medical ni de documents envoyés à Gemini)
$specs = $conn->query("SELECT Nom_Specialite FROM Specialite ORDER BY Nom_Specialite ASC")->fetch_all(MYSQLI_ASSOC);
$specList = implode(', ', array_column($specs, 'Nom_Specialite'));
$docCount = (int)$conn->query("SELECT COUNT(*) c FROM Medecin WHERE Affectation='Active'")->fetch_assoc()['c'];

$rdvContext = '';
if ($user && $role === ROLE_PATIENT && !empty($user['FK_ID_Patient'])) {
    // Uniquement le statut de haut niveau des rendez-vous de CE patient (aucune donnée clinique/symptôme)
    $stR = $conn->prepare("SELECT Reference_Code, Date_Heure, Statut FROM Rendez_Vous WHERE FK_ID_Patient = ? ORDER BY Date_Heure DESC LIMIT 3");
    $stR->bind_param("i", $user['FK_ID_Patient']);
    $stR->execute();
    $rows = $stR->get_result()->fetch_all(MYSQLI_ASSOC);
    if ($rows) {
        $items = array_map(fn($r) => "{$r['Reference_Code']} ({$r['Date_Heure']} : {$r['Statut']})", $rows);
        $rdvContext = "\nStatut des derniers rendez-vous de ce patient authentifié : " . implode(' ; ', $items) . '.';
    }
}

$apiKey = env_val('GEMINI_API_KEY', '');
$model  = env_val('GEMINI_MODEL', 'gemini-2.5-flash');

// 3. Repli intelligent si GEMINI_API_KEY n'est pas encore configurée (Stage A reste 100 % utile)
if ($apiKey === '') {
    $logChat('FALLBACK');
    $lower = mb_strtolower($msg);
    if (str_contains($lower, 'rendez-vous') || str_contains($lower, 'rdv') || str_contains($lower, 'réserv')) {
        $reply = "Pour prendre rendez-vous à **" . HOSPITAL_NAME . "** :\n1. Allez dans la section **Prendre Rendez-vous en Ligne** (ou votre **Espace Patient**).\n2. Choisissez votre spécialité ({$specList}), votre médecin et un créneau disponible.\n3. Remplissez le questionnaire pré-consultation et joignez vos documents (PDF/JPG/PNG).\nVotre demande sera ensuite évaluée et confirmée par le médecin." . $rdvContext;
    } elseif (str_contains($lower, 'document') || str_contains($lower, 'analyse') || str_contains($lower, 'radio') || str_contains($lower, 'pdf')) {
        $reply = "Vous pouvez téléverser vos documents médicaux (PDF, JPG, PNG, DICOM — max 10 Mo) lors de votre demande de rendez-vous ou depuis **Espace Patient → Mes Documents**. Ils sont stockés dans un espace privé chiffré et accessibles uniquement à votre équipe soignante autorisée.";
    } elseif (str_contains($lower, 'spécialit') || str_contains($lower, 'médecin') || str_contains($lower, 'docteur')) {
        $reply = HOSPITAL_NAME . " dispose actuellement de **{$docCount} médecin(s) actif(s)** dans les spécialités suivantes : {$specList}. Vous pouvez filtrer l'annuaire directement dans la section **Médecins**.";
    } elseif (str_contains($lower, 'statut') && $rdvContext !== '') {
        $reply = "Voici vos derniers rendez-vous enregistrés :" . $rdvContext;
    } else {
        $reply = "Bienvenue sur l'assistant **" . HOSPITAL_NAME . "** (mode guidé local — ajoutez `GEMINI_API_KEY` dans `.env` pour activer l'IA Gemini complète).\n\nJe peux vous guider sur :\n• Nos spécialités ({$specList})\n• La prise de rendez-vous et les créneaux disponibles\n• Le dépôt sécurisé de documents médicaux\n• L'accès à votre Espace Patient ou Espace Personnel.\n\nPour toute urgence 24h/24 : **" . HOSPITAL_PHONE . "**.";
    }
    echo json_encode(['reply' => $reply, 'mode' => 'local_fallback']);
    exit;
}

// 4. Appel officiel Google Gemini API côté serveur (clé jamais exposée au navigateur)
$systemInstruction = "Tu es l'assistant virtuel d'accueil et de navigation de " . HOSPITAL_NAME . " (" . HOSPITAL_ADDRESS . ", Tél urgences 24h/24 : " . HOSPITAL_PHONE . ").\n"
    . "Spécialités actives : {$specList}. Nombre de médecins actifs : {$docCount}.\n"
    . "Rôle actuel de l'utilisateur : {$role}.{$rdvContext}\n\n"
    . "RÈGLES DE SÉCURITÉ MÉDICALE STRICTES :\n"
    . "1. Tu N'ES PAS un médecin. Ne pose JAMAIS de diagnostic, ne prescris JAMAIS de médicament, ne te prononce JAMAIS sur la curabilité d'une maladie et n'attribue JAMAIS de priorité clinique.\n"
    . "2. Ne prétends jamais lire des dossiers médicaux ou fichiers joints.\n"
    . "3. Si l'utilisateur décrit des symptômes graves ou urgents, dirige-le immédiatement vers les urgences (" . HOSPITAL_PHONE . " / SAMU 141).\n"
    . "4. Aide uniquement sur : informations générales de l'hôpital, navigation sur le site, étapes de prise de rendez-vous, dépôt de documents médicaux, suivi de statut autorisé et orientation dans l'espace correspondant au rôle.\n"
    . "5. Réponds de manière claire, rassurante, concise et en français (ou dans la langue de l'utilisateur).";

$contents = [];
foreach ($hist as $h) {
    $hRole = (($h['role'] ?? '') === 'model') ? 'model' : 'user';
    $hText = mb_substr(trim((string)($h['text'] ?? '')), 0, 500);
    if ($hText !== '') {
        $contents[] = ['role' => $hRole, 'parts' => [['text' => $hText]]];
    }
}
$contents[] = ['role' => 'user', 'parts' => [['text' => $msg]]];

$payload = json_encode([
    'systemInstruction' => ['parts' => [['text' => $systemInstruction]]],
    'contents'          => $contents,
    'generationConfig'  => ['temperature' => 0.35, 'maxOutputTokens' => 500],
]);

$endpoint = "https://generativelanguage.googleapis.com/v1beta/models/" . rawurlencode($model) . ":generateContent?key=" . rawurlencode($apiKey);

$responseBody = null;
$httpCode     = 0;

if (function_exists('curl_init')) {
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_TIMEOUT        => 20,
    ]);
    $responseBody = curl_exec($ch);
    $httpCode     = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
} else {
    $ctx = stream_context_create([
        'http' => [
            'method'        => 'POST',
            'header'        => "Content-Type: application/json\r\n",
            'content'       => $payload,
            'timeout'       => 20,
            'ignore_errors' => true,
        ],
    ]);
    $responseBody = @file_get_contents($endpoint, false, $ctx);
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $httpCode = (int)$m[1];
    }
}

$decoded = json_decode((string)$responseBody, true);
$aiReply = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? null;

if ($httpCode >= 200 && $httpCode < 300 && $aiReply) {
    $logChat('OK');
    echo json_encode(['reply' => $aiReply, 'mode' => 'gemini']);
    exit;
}

$logChat('ERROR');
error_log('[KARDIA GEMINI ERROR] HTTP ' . $httpCode);
echo json_encode([
    'reply' => "L'assistant IA est momentanément indisponible. Vous pouvez consulter nos spécialités, prendre rendez-vous directement sur le portail ou contacter l'accueil au " . HOSPITAL_PHONE . ".",
    'mode'  => 'error_fallback',
]);
