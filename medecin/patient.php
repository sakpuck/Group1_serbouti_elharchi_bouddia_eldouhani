<?php
require_once 'includes/auth.php';
require_login();
$st = $pdo->prepare(
    "SELECT p.ID_Patient AS id, p.Nom AS nom, p.Prenom AS prenom, p.Date_Naissance AS date_naissance,
            p.Sexe AS sexe, p.Telephone AS telephone, p.Adresse AS adresse,
            dm.Allergies AS allergies, dm.Groupe_Sanguin AS groupe_sanguin, dm.Antecedents AS antecedents
     FROM patient p
     LEFT JOIN dossier_medical dm ON dm.FK_ID_Patient = p.ID_Patient
     WHERE p.ID_Patient = ?"
);
$st->execute([(int)($_GET['id'] ?? 0)]);
$p = $st->fetch();
if (!$p) { http_response_code(404); die('Patient introuvable.'); }
$title = $p['prenom'].' '.$p['nom'];

$hasOrdoTbl = false;
try {
    $hasOrdoTbl = (bool)$pdo->query("SHOW TABLES LIKE 'ordonnances'")->fetchColumn();
} catch (Throwable $e) {}

if ($hasOrdoTbl) {
    $st = $pdo->prepare(
        "SELECT c.ID_Consultation AS id, c.Date_Consultation AS date_consultation,
                c.Diagnostic AS diagnostic, c.Observation AS notes,
                o.medicaments, o.instructions, m.Nom AS mnom
         FROM consultation c
         JOIN rendez_vous r ON r.ID_RDV = c.FK_ID_RDV
         JOIN medecin m ON m.ID_Medecin = r.FK_ID_Medecin
         LEFT JOIN ordonnances o ON o.consultation_id = c.ID_Consultation
         WHERE r.FK_ID_Patient = ?
         ORDER BY c.Date_Consultation DESC"
    );
} else {
    $st = $pdo->prepare(
        "SELECT c.ID_Consultation AS id, c.Date_Consultation AS date_consultation,
                c.Diagnostic AS diagnostic, c.Observation AS notes,
                NULL AS medicaments, NULL AS instructions, m.Nom AS mnom
         FROM consultation c
         JOIN rendez_vous r ON r.ID_RDV = c.FK_ID_RDV
         JOIN medecin m ON m.ID_Medecin = r.FK_ID_Medecin
         WHERE r.FK_ID_Patient = ?
         ORDER BY c.Date_Consultation DESC"
    );
}
$st->execute([(int)$p['id']]);
$consults = $st->fetchAll();

// Compléter avec les prescriptions de la table `prescription` si `ordonnances` est vide pour cette consultation
$stPr = $pdo->prepare(
    "SELECT pr.FK_ID_Consultation, med.Nom AS mnom, med.Dosage, pr.Posologie, pr.Duree_Traitement, pr.Commentaire
     FROM prescription pr
     JOIN consultation c ON c.ID_Consultation = pr.FK_ID_Consultation
     JOIN rendez_vous r ON r.ID_RDV = c.FK_ID_RDV
     JOIN medicament med ON med.ID_Medicament = pr.FK_ID_Medicament
     WHERE r.FK_ID_Patient = ?"
);
$stPr->execute([(int)$p['id']]);
$prescByConsult = [];
foreach ($stPr->fetchAll() as $pr) {
    $line = trim($pr['mnom'] . ' ' . $pr['Dosage'] . ' - ' . $pr['Posologie'] . ' - ' . $pr['Duree_Traitement']);
    $prescByConsult[(int)$pr['FK_ID_Consultation']]['meds'][] = $line;
    if (!empty($pr['Commentaire'])) {
        $prescByConsult[(int)$pr['FK_ID_Consultation']]['instr'][] = $pr['Commentaire'];
    }
}
foreach ($consults as &$c) {
    $cid = (int)$c['id'];
    if (empty($c['medicaments']) && !empty($prescByConsult[$cid]['meds'])) {
        $c['medicaments'] = implode("
", $prescByConsult[$cid]['meds']);
        if (empty($c['instructions']) && !empty($prescByConsult[$cid]['instr'])) {
            $c['instructions'] = implode("
", $prescByConsult[$cid]['instr']);
        }
    }
}
unset($c);

$allergieText = (!empty($p['allergies']) && strtoupper($p['allergies']) !== 'AUCUNE ALLERGIE') ? $p['allergies'] : '';

include 'includes/header.php';
?>
<h1><?= h($p['prenom'].' '.$p['nom']) ?></h1>
<div class="card info">
  <div><b>Âge</b><?= age($p['date_naissance']) ?> ans (<?= date('d/m/Y', strtotime($p['date_naissance'])) ?>)</div>
  <div><b>Sexe</b><?= h($p['sexe']) ?></div>
  <div><b>Téléphone</b><?= h($p['telephone'] ?: '—') ?></div>
  <div><b>Adresse</b><?= h($p['adresse'] ?: '—') ?></div>
  <div class="<?= $allergieText ? 'allergie' : '' ?>"><b>Allergies</b><?= h($allergieText ?: 'Aucune connue') ?></div>
</div>

<h2>Historique des consultations</h2>
<?php if (!$consults): ?>
  <p class="empty">Aucune consultation enregistrée pour ce patient.</p>
<?php endif; ?>
<?php foreach ($consults as $c): ?>
  <article class="card">
    <header class="card-head">
      <span><b><?= date('d/m/Y H:i', strtotime($c['date_consultation'])) ?></b> – Dr <?= h($c['mnom']) ?></span>
      <span class="card-actions">
        <a class="btn small" href="imprimer.php?id=<?= (int)$c['id'] ?>" target="_blank">Imprimer la consultation</a>
        <?php if ($c['medicaments']): ?>
          <a class="btn small ghost" href="imprimer.php?id=<?= (int)$c['id'] ?>&mode=ordonnance" target="_blank">Imprimer l'ordonnance</a>
        <?php endif; ?>
      </span>
    </header>
    <p><b>Diagnostic :</b> <?= nl2br(h($c['diagnostic'])) ?></p>
    <?php if ($c['notes']): ?><p><b>Notes :</b> <?= nl2br(h($c['notes'])) ?></p><?php endif; ?>
    <?php if ($c['medicaments']): ?>
      <div class="ordo">
        <b>Ordonnance</b>
        <p><?= nl2br(h($c['medicaments'])) ?></p>
        <?php if ($c['instructions']): ?><p><i><?= nl2br(h($c['instructions'])) ?></i></p><?php endif; ?>
      </div>
    <?php endif; ?>
  </article>
<?php endforeach; ?>
<?php include 'includes/footer.php'; ?>
