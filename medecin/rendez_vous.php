<?php
require_once 'includes/auth.php';
require_login();
$id = (int)medecin()['id'];
$title = 'Rendez-vous';

$statut = $_GET['statut'] ?? '';
$date   = $_GET['date'] ?? '';
$sql = "SELECT r.ID_RDV AS id, r.FK_ID_Patient AS patient_id, r.Date_Heure AS date_rdv,
               r.Motif AS motif, r.Statut AS statut, p.Nom AS nom, p.Prenom AS prenom
        FROM rendez_vous r
        JOIN patient p ON p.ID_Patient = r.FK_ID_Patient
        WHERE r.FK_ID_Medecin = ?";
$params = [$id];

$statutMap = [
    'en_attente' => ['EN ATTENTE', 'EN REVISION', 'ATTENTE DOCUMENTS', 'REPROGRAMMATION'],
    'confirme'   => ['CONFIRME'],
    'termine'    => ['ACHEVE'],
    'annule'     => ['ANNULE', 'REFUSE'],
];
if (isset($statutMap[$statut])) {
    $placeholders = implode(',', array_fill(0, count($statutMap[$statut]), '?'));
    $sql .= " AND r.Statut IN ($placeholders)";
    $params = array_merge($params, $statutMap[$statut]);
}
if ($date) {
    $sql .= " AND DATE(r.Date_Heure) = ?";
    $params[] = $date;
}
$sql .= " ORDER BY r.Date_Heure DESC";
$st = $pdo->prepare($sql);
$st->execute($params);
$rdvs = $st->fetchAll();

include 'includes/header.php';
?>
<h1>Rendez-vous</h1>
<form method="get" class="filters">
  <label>Date<input type="date" name="date" value="<?= h($date) ?>"></label>
  <label>Statut
    <select name="statut">
      <option value="">Tous</option>
      <?php foreach (['en_attente','confirme','termine','annule'] as $s): ?>
        <option value="<?= $s ?>" <?= $statut===$s?'selected':'' ?>><?= statut_label($s) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <button class="btn" type="submit">Filtrer</button>
  <a class="btn ghost" href="rendez_vous.php">Réinitialiser</a>
</form>

<?php if (!$rdvs): ?>
  <p class="empty">Aucun rendez-vous ne correspond à ces filtres.</p>
<?php else: ?>
<table>
  <thead><tr><th>Date</th><th>Patient</th><th>Motif</th><th>Statut</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($rdvs as $r): $css = statut_css($r['statut']); ?>
    <tr data-id="<?= (int)$r['id'] ?>">
      <td><?= date('d/m/Y H:i', strtotime($r['date_rdv'])) ?></td>
      <td><a href="patient.php?id=<?= (int)$r['patient_id'] ?>"><?= h($r['prenom'].' '.$r['nom']) ?></a></td>
      <td><?= h($r['motif']) ?></td>
      <td><span class="badge <?= $css ?>"><?= h(statut_label($r['statut'])) ?></span></td>
      <td class="actions">
        <?php if ($css === 'en_attente'): ?>
          <button class="btn small js-statut" data-statut="confirme">Confirmer</button>
        <?php endif; ?>
        <?php if (in_array($css, ['en_attente', 'confirme'], true)): ?>
          <a class="btn small" href="consultation.php?rdv=<?= (int)$r['id'] ?>">Consulter</a>
          <button class="btn small danger js-statut" data-statut="annule">Annuler</button>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
