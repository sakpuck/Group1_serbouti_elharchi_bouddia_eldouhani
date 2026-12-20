<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['medecin'])) { http_response_code(401); echo json_encode(['ok'=>false,'message'=>'Non connecté']); exit; }
$data = json_decode(file_get_contents('php://input'), true) ?? [];
if (!csrf_check($data['csrf'] ?? '')) { http_response_code(403); echo json_encode(['ok'=>false,'message'=>'Jeton invalide']); exit; }

$id = (int)($data['id'] ?? 0);
$statut = $data['statut'] ?? '';
if (!in_array($statut, ['confirme', 'annule'], true)) {
    http_response_code(400);
    echo json_encode(['ok'=>false,'message'=>'Statut invalide']);
    exit;
}

$sqlStatut = ($statut === 'confirme') ? 'CONFIRME' : 'ANNULE';
$st = $pdo->prepare(
    "UPDATE rendez_vous SET Statut = ?
     WHERE ID_RDV = ? AND FK_ID_Medecin = ?
       AND Statut IN ('EN ATTENTE','EN REVISION','ATTENTE DOCUMENTS','CONFIRME','REPROGRAMMATION')"
);
$st->execute([$sqlStatut, $id, (int)medecin()['id']]);

echo json_encode([
    'ok'      => $st->rowCount() > 0,
    'statut'  => $statut,
    'label'   => statut_label($statut),
    'message' => $st->rowCount() ? 'Rendez-vous mis à jour' : 'Modification impossible',
]);
