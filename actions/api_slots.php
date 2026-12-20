<?php
// actions/api_slots.php — Retourne les créneaux disponibles réels d'un médecin pour une date donnée

require_once __DIR__ . '/../config/auth.php';

header('Content-Type: application/json; charset=utf-8');

$medId = (int)($_GET['id_medecin'] ?? 0);
$date  = trim($_GET['date'] ?? '');

if ($medId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(['slots' => [], 'message' => 'Sélectionnez un médecin et une date valide.']);
    exit;
}

if (strtotime($date) < strtotime(date('Y-m-d'))) {
    echo json_encode(['slots' => [], 'message' => 'Veuillez choisir une date à partir d’aujourd’hui.']);
    exit;
}

$dow = (int)date('N', strtotime($date)); // 1=Lundi .. 7=Dimanche

// Récupérer les plages horaires du médecin (fallback Lun-Ven 09:00-17:00 si table vide)
$schedules = [];
if (table_exists($conn, 'Doctor_Schedule')) {
    $st = $conn->prepare("SELECT Start_Time, End_Time, Slot_Minutes FROM Doctor_Schedule WHERE FK_ID_Medecin = ? AND Day_Of_Week = ? AND Is_Active = 1 ORDER BY Start_Time ASC");
    $st->bind_param("ii", $medId, $dow);
    $st->execute();
    $schedules = $st->get_result()->fetch_all(MYSQLI_ASSOC);
}
if (!$schedules && $dow <= 5) {
    $schedules = [['Start_Time' => '09:00:00', 'End_Time' => '17:00:00', 'Slot_Minutes' => 30]];
}

// Créneaux déjà réservés (hors annulés/refusés)
$booked = [];
$stB = $conn->prepare(
    "SELECT DATE_FORMAT(Date_Heure, '%H:%i') AS hm FROM Rendez_Vous
     WHERE FK_ID_Medecin = ? AND DATE(Date_Heure) = ? AND Statut NOT IN ('ANNULE','REFUSE')"
);
$stB->bind_param("is", $medId, $date);
$stB->execute();
foreach ($stB->get_result()->fetch_all(MYSQLI_ASSOC) as $b) {
    $booked[$b['hm']] = true;
}

$slots = [];
$nowTs = time();
foreach ($schedules as $sc) {
    $step = max(15, min(120, (int)$sc['Slot_Minutes'])) * 60;
    $cur  = strtotime("{$date} {$sc['Start_Time']}");
    $end  = strtotime("{$date} {$sc['End_Time']}");
    while ($cur + $step <= $end) {
        $hm = date('H:i', $cur);
        $isPast   = ($cur <= $nowTs + 900);
        $isBooked = isset($booked[$hm]);
        if (!$isPast && !$isBooked) {
            $slots[] = ['time' => $hm, 'datetime' => "{$date} {$hm}:00"];
        }
        $cur += $step;
    }
}

echo json_encode([
    'slots'   => $slots,
    'message' => $slots ? count($slots) . ' créneau(x) disponible(s).' : 'Aucun créneau disponible pour ce jour. Essayez une autre date.',
]);
