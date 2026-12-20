<?php
require_once 'includes/auth.php';
require_login();
$id = (int)medecin()['id'];
$title = 'Tableau de bord';

function compter($pdo, $sql, $id) { $s = $pdo->prepare($sql); $s->execute([$id]); return (int)$s->fetchColumn(); }
$rdvJour     = compter($pdo, "SELECT COUNT(*) FROM rendez_vous WHERE FK_ID_Medecin=? AND DATE(Date_Heure)=CURDATE() AND Statut NOT IN ('ANNULE','REFUSE')", $id);
$attente     = compter($pdo, "SELECT COUNT(*) FROM rendez_vous WHERE FK_ID_Medecin=? AND Statut IN ('EN ATTENTE','EN REVISION','ATTENTE DOCUMENTS')", $id);
$patients    = compter($pdo, "SELECT COUNT(DISTINCT FK_ID_Patient) FROM rendez_vous WHERE FK_ID_Medecin=?", $id);
$consultMois = compter($pdo, "SELECT COUNT(*) FROM consultation c JOIN rendez_vous r ON r.ID_RDV=c.FK_ID_RDV WHERE r.FK_ID_Medecin=? AND MONTH(c.Date_Consultation)=MONTH(CURDATE()) AND YEAR(c.Date_Consultation)=YEAR(CURDATE())", $id);

$st = $pdo->prepare(
    "SELECT r.ID_RDV AS id, r.FK_ID_Patient AS patient_id, r.Date_Heure AS date_rdv,
            r.Motif AS motif, r.Statut AS statut, p.Nom AS nom, p.Prenom AS prenom
     FROM rendez_vous r
     JOIN patient p ON p.ID_Patient = r.FK_ID_Patient
     WHERE r.FK_ID_Medecin = ? AND DATE(r.Date_Heure) = CURDATE()
     ORDER BY r.Date_Heure"
);
$st->execute([$id]);
$jour = $st->fetchAll();

include 'includes/header.php';
?>
<h1>Bonjour Dr <?= h(medecin()['nom']) ?></h1>
<div class="stats">
  <div class="stat"><b><?= $rdvJour ?></b>Rendez-vous aujourd'hui</div>
  <div class="stat"><b><?= $attente ?></b>À confirmer</div>
  <div class="stat"><b><?= $patients ?></b>Patients suivis</div>
  <div class="stat"><b><?= $consultMois ?></b>Consultations ce mois</div>
</div>

<h2>Agenda du jour</h2>
<?php if (!$jour): ?>
  <p class="empty">Aucun rendez-vous aujourd'hui.</p>
<?php else: ?>
<table>
  <thead><tr><th>Heure</th><th>Patient</th><th>Motif</th><th>Statut</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($jour as $r): ?>
    <tr>
      <td><?= date('H:i', strtotime($r['date_rdv'])) ?></td>
      <td><a href="patient.php?id=<?= (int)$r['patient_id'] ?>"><?= h($r['prenom'].' '.$r['nom']) ?></a></td>
      <td><?= h($r['motif']) ?></td>
      <td><span class="badge <?= statut_css($r['statut']) ?>"><?= h(statut_label($r['statut'])) ?></span></td>
      <td><?php if (is_open_statut($r['statut'])): ?>
        <a class="btn small" href="consultation.php?rdv=<?= (int)$r['id'] ?>">Consulter</a><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
