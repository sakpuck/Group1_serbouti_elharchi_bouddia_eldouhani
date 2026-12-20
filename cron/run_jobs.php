<?php
// cron/run_jobs.php — Exécuteur de tâches planifiées (Rappels 48h/24h, Invitations d'avis, Reprises d'emails)
// Usage CLI : php cron/run_jobs.php

require_once __DIR__ . '/../config/mailer.php';

function run_kardia_background_jobs(mysqli $conn): array {
    $stats = ['reminders_48h' => 0, 'reminders_24h' => 0, 'queued_dispatched' => 0, 'retried_failed' => 0];
    $settings = get_security_settings($conn);

    // 1. Rappels 48h avant RDV confirmé (fenêtre 47h..49h)
    if ((int)$settings['reminder_48h_enabled'] === 1) {
        $rows = $conn->query(
            "SELECT ID_RDV FROM Rendez_Vous
             WHERE Statut = 'CONFIRME'
               AND Date_Heure BETWEEN DATE_ADD(NOW(), INTERVAL 47 HOUR) AND DATE_ADD(NOW(), INTERVAL 49 HOUR)"
        )->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as $r) {
            send_appointment_reminder_email($conn, (int)$r['ID_RDV'], 48);
            $stats['reminders_48h']++;
        }
    }

    // 2. Rappels 24h avant RDV confirmé (fenêtre 23h..25h)
    if ((int)$settings['reminder_24h_enabled'] === 1) {
        $rows = $conn->query(
            "SELECT ID_RDV FROM Rendez_Vous
             WHERE Statut = 'CONFIRME'
               AND Date_Heure BETWEEN DATE_ADD(NOW(), INTERVAL 23 HOUR) AND DATE_ADD(NOW(), INTERVAL 25 HOUR)"
        )->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as $r) {
            send_appointment_reminder_email($conn, (int)$r['ID_RDV'], 24);
            $stats['reminders_24h']++;
        }
    }

    // 3. Traiter la file d'attente échue (invitations d'avis différées 2-4h + emails en attente)
    if (table_exists($conn, 'Email_Notification_Log')) {
        $due = $conn->query(
            "SELECT ID_Log FROM Email_Notification_Log
             WHERE Status = 'QUEUED' AND Scheduled_For <= NOW()
             ORDER BY ID_Log ASC LIMIT 30"
        )->fetch_all(MYSQLI_ASSOC);
        foreach ($due as $d) {
            dispatch_logged_email($conn, (int)$d['ID_Log']);
            $stats['queued_dispatched']++;
        }

        // 4. Réessayer les échecs temporaires (max 3 tentatives)
        $failed = $conn->query(
            "SELECT ID_Log FROM Email_Notification_Log
             WHERE Status = 'FAILED' AND Retry_Count < 3 AND Created_At >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
             ORDER BY ID_Log ASC LIMIT 15"
        )->fetch_all(MYSQLI_ASSOC);
        foreach ($failed as $f) {
            dispatch_logged_email($conn, (int)$f['ID_Log']);
            $stats['retried_failed']++;
        }
    }

    return $stats;
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $res = run_kardia_background_jobs($conn);
    echo '[KARDIà CRON ' . date('Y-m-d H:i:s') . '] ' . json_encode($res) . PHP_EOL;
}
