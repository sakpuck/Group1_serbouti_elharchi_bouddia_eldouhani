<?php
// config/mailer.php — Moteur d'automatisation d'emails (SMTP TLS/STARTTLS + Queue idempotente + Journal)

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../includes/email_templates/layout.php';

/**
 * Client SMTP authentifié léger (TLS / STARTTLS) sans dépendance externe.
 * Retourne ['ok' => bool, 'message_id' => ?string, 'error' => ?string].
 */
function smtp_dispatch_raw(string $toEmail, string $subject, string $htmlBody): array {
    $enabled = env_val('SMTP_ENABLED', '0') === '1';
    $host    = env_val('SMTP_HOST', '');
    $port    = (int)env_val('SMTP_PORT', '587');
    $enc     = strtolower(env_val('SMTP_ENCRYPTION', 'tls'));
    $user    = env_val('SMTP_USER', '');
    $pass    = env_val('SMTP_PASS', '');
    $from    = env_val('MAIL_FROM_EMAIL', 'no-reply@' . HOSPITAL_EMAIL_DOMAIN);
    $fromNm  = env_val('MAIL_FROM_NAME', HOSPITAL_NAME);

    if (!$enabled || $host === '') {
        return ['ok' => false, 'queued_only' => true, 'message_id' => null, 'error' => 'SMTP non activé (SMTP_ENABLED=0 dans .env) — email conservé en file d’attente.'];
    }

    $msgId = '<' . bin2hex(random_bytes(12)) . '@' . HOSPITAL_EMAIL_DOMAIN . '>';
    $target = ($enc === 'ssl') ? "ssl://{$host}:{$port}" : "tcp://{$host}:{$port}";
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
    $fp = @stream_socket_client($target, $errno, $errstr, 12, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        return ['ok' => false, 'message_id' => null, 'error' => "Connexion SMTP impossible ({$errno}: {$errstr})"];
    }
    stream_set_timeout($fp, 12);

    $read = function () use ($fp): string {
        $resp = '';
        while ($line = fgets($fp, 515)) {
            $resp .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        return $resp;
    };
    $cmd = function (string $c, array $okCodes) use ($fp, $read): string {
        fwrite($fp, $c . "\r\n");
        $r = $read();
        $code = (int)substr($r, 0, 3);
        if (!in_array($code, $okCodes, true)) {
            throw new Exception("Erreur SMTP ({$code}): " . trim($r));
        }
        return $r;
    };

    try {
        $greet = $read();
        if ((int)substr($greet, 0, 3) !== 220) {
            throw new Exception('Réponse initiale SMTP inattendue : ' . trim($greet));
        }
        $ehloHost = HOSPITAL_EMAIL_DOMAIN;
        $cmd("EHLO {$ehloHost}", [250]);

        if ($enc === 'tls') {
            $cmd("STARTTLS", [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new Exception('Négociation STARTTLS échouée.');
            }
            $cmd("EHLO {$ehloHost}", [250]);
        }

        if ($user !== '') {
            $cmd("AUTH LOGIN", [334]);
            $cmd(base64_encode($user), [334]);
            $cmd(base64_encode($pass), [235]);
        }

        $cmd("MAIL FROM:<{$from}>", [250]);
        $cmd("RCPT TO:<{$toEmail}>", [250, 251]);
        $cmd("DATA", [354]);

        $encodedSubj = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $encodedFrom = '=?UTF-8?B?' . base64_encode($fromNm) . '?=';
        $headers = [
            "Date: " . date('r'),
            "Message-ID: {$msgId}",
            "From: {$encodedFrom} <{$from}>",
            "To: <{$toEmail}>",
            "Subject: {$encodedSubj}",
            "MIME-Version: 1.0",
            "Content-Type: text/html; charset=UTF-8",
            "Content-Transfer-Encoding: base64",
        ];
        $bodyB64 = chunk_split(base64_encode($htmlBody));
        $rawData = implode("\r\n", $headers) . "\r\n\r\n" . $bodyB64 . "\r\n.";
        $cmd($rawData, [250]);
        @fwrite($fp, "QUIT\r\n");
        fclose($fp);

        return ['ok' => true, 'message_id' => $msgId, 'error' => null];
    } catch (Throwable $e) {
        @fclose($fp);
        return ['ok' => false, 'message_id' => null, 'error' => $e->getMessage()];
    }
}

/**
 * Enfile et (si immédiat) tente d'envoyer un email avec garantie d'idempotence.
 * Ne prétend jamais "DELIVERED" sans webhook : utilise "ACCEPTED_BY_PROVIDER".
 */
function queue_and_send_email(
    mysqli $conn,
    string $type,
    string $recipientEmail,
    string $subject,
    string $htmlBody,
    string $idempotencyKey,
    ?int $patientId = null,
    ?int $rdvId = null,
    ?string $scheduledFor = null
): array {
    if (!table_exists($conn, 'Email_Notification_Log')) {
        return ['logged' => false, 'status' => 'SKIPPED'];
    }
    $recipientEmail = trim($recipientEmail);
    if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
        return ['logged' => false, 'status' => 'INVALID_EMAIL'];
    }

    // Idempotence : éviter les doublons
    $chk = $conn->prepare("SELECT ID_Log, Status FROM Email_Notification_Log WHERE Idempotency_Key = ? LIMIT 1");
    $chk->bind_param("s", $idempotencyKey);
    $chk->execute();
    if ($existing = $chk->get_result()->fetch_assoc()) {
        return ['logged' => true, 'duplicate' => true, 'status' => $existing['Status'], 'id' => (int)$existing['ID_Log']];
    }

    $sched = $scheduledFor ?: date('Y-m-d H:i:s');
    $ins = $conn->prepare(
        "INSERT INTO Email_Notification_Log
         (Notification_Type, Recipient_Email, FK_ID_Patient, FK_ID_RDV, Subject, Body_HTML, Status, Idempotency_Key, Scheduled_For)
         VALUES (?, ?, ?, ?, ?, ?, 'QUEUED', ?, ?)"
    );
    $ins->bind_param("ssiissss", $type, $recipientEmail, $patientId, $rdvId, $subject, $htmlBody, $idempotencyKey, $sched);
    $ins->execute();
    $logId = (int)$ins->insert_id;

    // Si planifié pour plus tard (ex. rappel 48h ou avis +3h), laisser en QUEUED pour cron/run_jobs.php
    if (strtotime($sched) > time() + 30) {
        return ['logged' => true, 'status' => 'QUEUED', 'id' => $logId];
    }

    return dispatch_logged_email($conn, $logId);
}

function dispatch_logged_email(mysqli $conn, int $logId): array {
    $st = $conn->prepare("SELECT * FROM Email_Notification_Log WHERE ID_Log = ? LIMIT 1");
    $st->bind_param("i", $logId);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    if (!$row) {
        return ['status' => 'NOT_FOUND'];
    }

    $res = smtp_dispatch_raw($row['Recipient_Email'], $row['Subject'], $row['Body_HTML']);
    if ($res['ok']) {
        $up = $conn->prepare("UPDATE Email_Notification_Log SET Status = 'ACCEPTED_BY_PROVIDER', Provider_Message_ID = ?, Sent_At = NOW(), Failure_Reason = NULL WHERE ID_Log = ?");
        $up->bind_param("si", $res['message_id'], $logId);
        $up->execute();
        return ['status' => 'ACCEPTED_BY_PROVIDER', 'id' => $logId];
    }

    $newStatus = !empty($res['queued_only']) ? 'QUEUED' : 'FAILED';
    $err       = substr((string)$res['error'], 0, 500);
    $up = $conn->prepare("UPDATE Email_Notification_Log SET Status = ?, Retry_Count = Retry_Count + 1, Failure_Reason = ? WHERE ID_Log = ?");
    $up->bind_param("ssi", $newStatus, $err, $logId);
    $up->execute();
    return ['status' => $newStatus, 'id' => $logId, 'error' => $err];
}

function fetch_rdv_email_context(mysqli $conn, int $rdvId): ?array {
    $st = $conn->prepare(
        "SELECT r.*, p.Nom AS PNom, p.Prenom AS PPrenom, p.Email AS PEmail, p.Telephone AS PTel,
                m.Nom AS MNom, m.Prenom AS MPrenom, s.Nom_Specialite
         FROM Rendez_Vous r
         JOIN Patient p ON r.FK_ID_Patient = p.ID_Patient
         JOIN Medecin m ON r.FK_ID_Medecin = m.ID_Medecin
         JOIN Specialite s ON m.FK_ID_Specialite = s.ID_Specialite
         WHERE r.ID_RDV = ? LIMIT 1"
    );
    $st->bind_param("i", $rdvId);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    if (!$row) {
        return null;
    }
    if (empty($row['PEmail']) && table_exists($conn, 'Utilisateur')) {
        $u = $conn->prepare("SELECT Email FROM Utilisateur WHERE FK_ID_Patient = ? AND Email IS NOT NULL LIMIT 1");
        $u->bind_param("i", $row['FK_ID_Patient']);
        $u->execute();
        if ($ur = $u->get_result()->fetch_assoc()) {
            $row['PEmail'] = $ur['Email'];
        }
    }
    return $row;
}

function send_appointment_received_email(mysqli $conn, int $rdvId): void {
    $ctx = fetch_rdv_email_context($conn, $rdvId);
    if (!$ctx || empty($ctx['PEmail'])) return;
    $ref = $ctx['Reference_Code'] ?: ('RDV-' . $rdvId);
    $body = '<p>Bonjour <strong>' . e($ctx['PPrenom'] . ' ' . $ctx['PNom']) . '</strong>,</p>'
          . '<p>Nous avons bien reçu votre demande de rendez-vous auprès de <strong>' . e(HOSPITAL_NAME) . '</strong>.</p>'
          . '<ul>'
          . '<li><strong>Référence :</strong> ' . e($ref) . '</li>'
          . '<li><strong>Spécialité demandée :</strong> ' . e($ctx['Nom_Specialite']) . ' (Dr. ' . e($ctx['MPrenom'] . ' ' . $ctx['MNom']) . ')</li>'
          . '<li><strong>Date souhaitée :</strong> ' . e($ctx['Date_Heure']) . '</li>'
          . '<li><strong>Statut actuel :</strong> ' . e($ctx['Statut']) . '</li>'
          . '</ul>'
          . '<p style="padding:12px;background:#FEF3C7;border-radius:10px;color:#92400E;"><strong>Important :</strong> Votre rendez-vous <strong>n’est pas encore confirmé</strong>. L’équipe médicale examine votre demande et vous recevrez un second courriel dès sa validation.</p>';
    $html = render_email_html("Accusé de réception — Demande {$ref}", $body, app_base_url() . '/hms.php', 'Suivre ma demande');
    queue_and_send_email($conn, 'RDV_RECEIVED', $ctx['PEmail'], "[KARDIà] Demande de rendez-vous reçue ({$ref})", $html, "rdv_received_{$rdvId}", (int)$ctx['FK_ID_Patient'], $rdvId);
}

function send_appointment_confirmed_email(mysqli $conn, int $rdvId): void {
    $ctx = fetch_rdv_email_context($conn, $rdvId);
    if (!$ctx || empty($ctx['PEmail'])) return;
    $ref = $ctx['Reference_Code'] ?: ('RDV-' . $rdvId);
    $body = '<p>Bonjour <strong>' . e($ctx['PPrenom'] . ' ' . $ctx['PNom']) . '</strong>,</p>'
          . '<p>Votre rendez-vous au sein de <strong>' . e(HOSPITAL_NAME) . '</strong> est désormais <strong style="color:#15803D;">CONFIRMÉ</strong>.</p>'
          . '<ul>'
          . '<li><strong>Référence :</strong> ' . e($ref) . '</li>'
          . '<li><strong>Date &amp; Heure :</strong> ' . e($ctx['Date_Heure']) . '</li>'
          . '<li><strong>Praticien :</strong> Dr. ' . e($ctx['MPrenom'] . ' ' . $ctx['MNom']) . '</li>'
          . '<li><strong>Service / Spécialité :</strong> ' . e($ctx['Nom_Specialite']) . '</li>'
          . '<li><strong>Adresse :</strong> ' . e(HOSPITAL_ADDRESS) . '</li>'
          . '</ul>'
          . '<p><strong>Préparation :</strong> Merci de vous présenter 15 minutes avant l’horaire muni(e) de votre pièce d’identité, carte d’assurance (CNSS/CNOPS/Privée) et vos examens récents si non téléversés.</p>';
    $html = render_email_html("Rendez-vous confirmé — {$ref}", $body, app_base_url() . '/hms.php', 'Accéder à mon espace patient');
    queue_and_send_email($conn, 'RDV_CONFIRMED', $ctx['PEmail'], "[KARDIà] Confirmation de rendez-vous ({$ref})", $html, "rdv_confirmed_{$rdvId}_" . md5($ctx['Date_Heure']), (int)$ctx['FK_ID_Patient'], $rdvId);
}

function send_appointment_reschedule_email(mysqli $conn, int $rdvId, string $proposedDt, string $rawToken, string $note = ''): void {
    $ctx = fetch_rdv_email_context($conn, $rdvId);
    if (!$ctx || empty($ctx['PEmail'])) return;
    $ref = $ctx['Reference_Code'] ?: ('RDV-' . $rdvId);
    $url = app_base_url() . '/confirm_reschedule.php?token=' . urlencode($rawToken);
    $body = '<p>Bonjour <strong>' . e($ctx['PPrenom'] . ' ' . $ctx['PNom']) . '</strong>,</p>'
          . '<p>Un nouveau créneau vous est proposé pour votre rendez-vous <strong>' . e($ref) . '</strong> avec Dr. ' . e($ctx['MPrenom'] . ' ' . $ctx['MNom']) . ' (' . e($ctx['Nom_Specialite']) . ').</p>'
          . '<p><strong>Nouvelle date proposée :</strong> ' . e($proposedDt) . '</p>'
          . ($note !== '' ? '<p><strong>Message du service :</strong> ' . e($note) . '</p>' : '')
          . '<p>Votre rendez-vous ne sera confirmé qu’après votre validation explicite via le lien sécurisé ci-dessous.</p>';
    $html = render_email_html("Proposition de reprogrammation — {$ref}", $body, $url, 'Accepter ou refuser ce créneau');
    queue_and_send_email($conn, 'RDV_RESCHEDULE', $ctx['PEmail'], "[KARDIà] Proposition d'un nouveau créneau ({$ref})", $html, "rdv_resched_{$rdvId}_" . md5($proposedDt . $rawToken), (int)$ctx['FK_ID_Patient'], $rdvId);
}

function send_appointment_cancelled_email(mysqli $conn, int $rdvId, string $reason = ''): void {
    $ctx = fetch_rdv_email_context($conn, $rdvId);
    if (!$ctx || empty($ctx['PEmail'])) return;
    $ref = $ctx['Reference_Code'] ?: ('RDV-' . $rdvId);
    $body = '<p>Bonjour <strong>' . e($ctx['PPrenom'] . ' ' . $ctx['PNom']) . '</strong>,</p>'
          . '<p>Votre rendez-vous <strong>' . e($ref) . '</strong> prévu le ' . e($ctx['Date_Heure']) . ' avec Dr. ' . e($ctx['MPrenom'] . ' ' . $ctx['MNom']) . ' a été annulé.</p>'
          . ($reason !== '' ? '<p><strong>Précision :</strong> ' . e($reason) . '</p>' : '')
          . '<p>Vous pouvez soumettre une nouvelle demande de créneau à tout moment depuis notre portail en ligne.</p>';
    $html = render_email_html("Annulation de rendez-vous — {$ref}", $body, app_base_url() . '/index.php#rendez-vous', 'Prendre un nouveau rendez-vous');
    queue_and_send_email($conn, 'RDV_CANCELLED', $ctx['PEmail'], "[KARDIà] Annulation de rendez-vous ({$ref})", $html, "rdv_cancelled_{$rdvId}_" . date('YmdH'), (int)$ctx['FK_ID_Patient'], $rdvId);
}

function send_appointment_reminder_email(mysqli $conn, int $rdvId, int $hoursBefore): void {
    $ctx = fetch_rdv_email_context($conn, $rdvId);
    if (!$ctx || empty($ctx['PEmail'])) return;
    $ref = $ctx['Reference_Code'] ?: ('RDV-' . $rdvId);
    $body = '<p>Bonjour <strong>' . e($ctx['PPrenom'] . ' ' . $ctx['PNom']) . '</strong>,</p>'
          . '<p>Ceci est un rappel automatique (J-' . $hoursBefore . 'h) pour votre rendez-vous confirmé :</p>'
          . '<ul>'
          . '<li><strong>Référence :</strong> ' . e($ref) . '</li>'
          . '<li><strong>Date &amp; Heure :</strong> ' . e($ctx['Date_Heure']) . '</li>'
          . '<li><strong>Praticien :</strong> Dr. ' . e($ctx['MPrenom'] . ' ' . $ctx['MNom']) . ' (' . e($ctx['Nom_Specialite']) . ')</li>'
          . '<li><strong>Lieu :</strong> ' . e(HOSPITAL_ADDRESS) . '</li>'
          . '</ul>';
    $html = render_email_html("Rappel de rendez-vous ({$hoursBefore}h) — {$ref}", $body, app_base_url() . '/hms.php', 'Consulter mon rendez-vous');
    queue_and_send_email($conn, "RDV_REMINDER_{$hoursBefore}H", $ctx['PEmail'], "[KARDIà] Rappel : votre rendez-vous dans {$hoursBefore}h ({$ref})", $html, "rdv_rem_{$hoursBefore}h_{$rdvId}", (int)$ctx['FK_ID_Patient'], $rdvId);
}

function schedule_post_consultation_review(mysqli $conn, int $rdvId): ?string {
    if (!table_exists($conn, 'Patient_Review')) return null;
    $ctx = fetch_rdv_email_context($conn, $rdvId);
    if (!$ctx) return null;

    // 1 seul avis par rendez-vous achevé
    $chk = $conn->prepare("SELECT ID_Review FROM Patient_Review WHERE FK_ID_RDV = ? LIMIT 1");
    $chk->bind_param("i", $rdvId);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        return null;
    }

    $settings   = get_security_settings($conn);
    $delayHours = max(1, min(48, (int)$settings['review_invite_delay_hours']));
    $rawToken   = bin2hex(random_bytes(32));
    $tokenHash  = hash('sha256', $rawToken);
    $schedAt    = date('Y-m-d H:i:s', time() + ($delayHours * 3600));
    $expiresAt  = date('Y-m-d H:i:s', time() + (7 * 86400));

    $spQ = $conn->prepare("SELECT FK_ID_Specialite FROM Medecin WHERE ID_Medecin = ?");
    $spQ->bind_param("i", $ctx['FK_ID_Medecin']);
    $spQ->execute();
    $specId = (int)($spQ->get_result()->fetch_assoc()['FK_ID_Specialite'] ?? 0);

    $ins = $conn->prepare(
        "INSERT INTO Patient_Review
         (FK_ID_RDV, FK_ID_Patient, FK_ID_Medecin, FK_ID_Specialite, Token_Hash, Token_Expires_At, Invite_Scheduled_At)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $ins->bind_param("iiiisss", $rdvId, $ctx['FK_ID_Patient'], $ctx['FK_ID_Medecin'], $specId, $tokenHash, $expiresAt, $schedAt);
    $ins->execute();

    $reviewUrl = app_base_url() . '/review.php?token=' . urlencode($rawToken);
    if (!empty($ctx['PEmail'])) {
        $ref  = $ctx['Reference_Code'] ?: ('RDV-' . $rdvId);
        $body = '<p>Bonjour <strong>' . e($ctx['PPrenom'] . ' ' . $ctx['PNom']) . '</strong>,</p>'
              . '<p>Merci pour votre visite au sein de <strong>' . e(HOSPITAL_NAME) . '</strong> (consultation ' . e($ref) . ' — ' . e($ctx['Nom_Specialite']) . ').</p>'
              . '<p>Votre retour nous aide à améliorer continuellement la qualité de nos soins. Ce lien personnel est valable 7 jours et à usage unique.</p>';
        $html = render_email_html('Votre avis compte — Questionnaire de satisfaction', $body, $reviewUrl, 'Donner mon avis (1 min)');
        queue_and_send_email($conn, 'REVIEW_INVITE', $ctx['PEmail'], '[KARDIà] Comment s’est passée votre consultation ?', $html, "review_invite_{$rdvId}", (int)$ctx['FK_ID_Patient'], $rdvId, $schedAt);
    }
    return $reviewUrl;
}

function send_password_reset_email(mysqli $conn, string $email, string $username, string $resetUrl, string $purpose = 'RESET'): array {
    $title = ($purpose === 'INVITE') ? 'Activation de votre compte personnel' : 'Réinitialisation de votre mot de passe';
    $body  = '<p>Bonjour,</p>'
           . '<p>Une procédure sécurisée a été initiée pour le compte <strong>@' . e($username) . '</strong> sur le SIH de <strong>' . e(HOSPITAL_NAME) . '</strong>.</p>'
           . '<p>Utilisez le lien ci-dessous (valide temporairement, usage unique) pour définir votre mot de passe personnel :</p>';
    $html  = render_email_html($title, $body, $resetUrl, 'Définir mon mot de passe');
    return queue_and_send_email($conn, 'PASSWORD_' . $purpose, $email, "[KARDIà] {$title}", $html, "pw_{$purpose}_{$username}_" . date('YmdHi'));
}
