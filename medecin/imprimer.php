<?php
require_once 'includes/auth.php';
require_login();

$hasOrdoTbl = false;
try {
    $hasOrdoTbl = (bool)$pdo->query("SHOW TABLES LIKE 'ordonnances'")->fetchColumn();
} catch (Throwable $e) {}

$ordoJoin = $hasOrdoTbl ? "LEFT JOIN ordonnances o ON o.consultation_id = c.ID_Consultation" : "";
$ordoCols = $hasOrdoTbl ? "o.medicaments, o.instructions" : "NULL AS medicaments, NULL AS instructions";

$st = $pdo->prepare(
    "SELECT c.ID_Consultation AS id, c.Date_Consultation AS date_consultation,
            c.Diagnostic AS diagnostic, c.Observation AS notes,
            p.ID_Patient AS patient_id, p.Nom AS nom, p.Prenom AS prenom,
            p.Date_Naissance AS date_naissance, p.Sexe AS sexe, p.Telephone AS telephone,
            dm.Allergies AS allergies,
            m.Nom AS mnom, m.Prenom AS mprenom, s.Nom_Specialite AS specialite,
            {$ordoCols}
     FROM consultation c
     JOIN rendez_vous r ON r.ID_RDV = c.FK_ID_RDV
     JOIN patient p ON p.ID_Patient = r.FK_ID_Patient
     LEFT JOIN dossier_medical dm ON dm.FK_ID_Patient = p.ID_Patient
     JOIN medecin m ON m.ID_Medecin = r.FK_ID_Medecin
     JOIN specialite s ON s.ID_Specialite = m.FK_ID_Specialite
     {$ordoJoin}
     WHERE c.ID_Consultation = ? AND r.FK_ID_Medecin = ?"
);
$st->execute([(int)($_GET['id'] ?? 0), (int)medecin()['id']]);
$c = $st->fetch();
if (!$c) { http_response_code(404); die('Consultation introuvable.'); }

if (empty($c['medicaments'])) {
    $stP = $pdo->prepare(
        "SELECT med.Nom AS mnom, med.Dosage, pr.Posologie, pr.Duree_Traitement, pr.Commentaire
         FROM prescription pr
         JOIN medicament med ON med.ID_Medicament = pr.FK_ID_Medicament
         WHERE pr.FK_ID_Consultation = ?"
    );
    $stP->execute([(int)$c['id']]);
    $lines = [];
    $instrs = [];
    foreach ($stP->fetchAll() as $pr) {
        $lines[] = trim($pr['mnom'] . ' ' . $pr['Dosage'] . ' - ' . $pr['Posologie'] . ' - ' . $pr['Duree_Traitement']);
        if (!empty($pr['Commentaire'])) $instrs[] = $pr['Commentaire'];
    }
    if ($lines) {
        $c['medicaments'] = implode("
", $lines);
        if (empty($c['instructions']) && $instrs) {
            $c['instructions'] = implode("
", $instrs);
        }
    }
}

$mode = ($_GET['mode'] ?? 'complet') === 'ordonnance' ? 'ordonnance' : 'complet';
if ($mode === 'ordonnance' && !$c['medicaments']) { die("Cette consultation n'a pas d'ordonnance."); }

$allergieText = (!empty($c['allergies']) && strtoupper($c['allergies']) !== 'AUCUNE ALLERGIE') ? $c['allergies'] : '';
$ref = 'CONS-' . str_pad((string)$c['id'], 5, '0', STR_PAD_LEFT);
$meds = array_filter(array_map('trim', explode("
", (string)$c['medicaments'])));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $mode === 'ordonnance' ? 'Ordonnance' : 'Consultation' ?> <?= h($ref) ?> – <?= h($c['prenom'].' '.$c['nom']) ?></title>
<link rel="stylesheet" href="assets/css/print.css">
</head>
<body>

<div class="toolbar no-print">
  <button onclick="window.print()">Imprimer</button>
  <button id="btn-pdf">Télécharger le PDF</button>
  <a href="patient.php?id=<?= (int)$c['patient_id'] ?>">Retour au dossier</a>
  <small>Dans la fenêtre d'impression, choisissez « Enregistrer au format PDF » comme imprimante.</small>
</div>

<div class="page">
  <header class="doc-head">
    <div>
      <h1>CH KARDIà</h1>
      <p>Dr <?= h($c['mprenom'].' '.$c['mnom']) ?><br><?= h($c['specialite']) ?></p>
    </div>
    <div class="right">
      <b><?= $mode === 'ordonnance' ? 'ORDONNANCE' : 'COMPTE RENDU DE CONSULTATION' ?></b><br>
      Réf. <?= h($ref) ?><br>
      Le <?= date('d/m/Y à H:i', strtotime($c['date_consultation'])) ?>
    </div>
  </header>

  <section class="patient">
    <h2>Patient</h2>
    <table>
      <tr><td>Nom et prénom</td><td><b><?= h($c['nom'].' '.$c['prenom']) ?></b></td></tr>
      <tr><td>Âge / Sexe</td><td><?= age($c['date_naissance']) ?> ans (né(e) le <?= date('d/m/Y', strtotime($c['date_naissance'])) ?>) – <?= h($c['sexe']) ?></td></tr>
      <tr><td>Téléphone</td><td><?= h($c['telephone'] ?: '—') ?></td></tr>
      <?php if ($allergieText): ?><tr><td>Allergies</td><td><b><?= h($allergieText) ?></b></td></tr><?php endif; ?>
    </table>
  </section>

  <?php if ($mode === 'complet'): ?>
  <section>
    <h2>Diagnostic</h2>
    <p><?= nl2br(h($c['diagnostic'])) ?></p>
  </section>
  <?php if ($c['notes']): ?>
  <section>
    <h2>Notes cliniques</h2>
    <p><?= nl2br(h($c['notes'])) ?></p>
  </section>
  <?php endif; ?>
  <?php endif; ?>

  <?php if ($c['medicaments']): ?>
  <section>
    <h2>Ordonnance</h2>
    <ol class="meds">
      <?php foreach ($meds as $m): ?><li><?= h($m) ?></li><?php endforeach; ?>
    </ol>
    <?php if ($c['instructions']): ?><p class="instr"><b>Instructions :</b> <?= nl2br(h($c['instructions'])) ?></p><?php endif; ?>
  </section>
  <?php endif; ?>

  <footer class="signature">
    <p>Fait le <?= date('d/m/Y') ?></p>
    <p>Signature et cachet du médecin</p>
  </footer>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
document.getElementById('btn-pdf').addEventListener('click', () => {
  const page = document.querySelector('.page');
  page.classList.add('exporting');
  html2pdf().set({
    margin: 0,
    filename: <?= json_encode($ref . ($mode === 'ordonnance' ? '-ordonnance' : '') . '.pdf') ?>,
    image: { type: 'jpeg', quality: 0.98 },
    html2canvas: { scale: 2, useCORS: true, scrollY: 0 },
    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
  }).from(page).save().then(() => page.classList.remove('exporting'));
});
</script>
</body>
</html>
