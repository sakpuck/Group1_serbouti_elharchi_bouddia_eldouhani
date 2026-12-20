<?php
// confirm_reschedule.php — Validation explicite par le patient d'un créneau reprogrammé
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/mailer.php';

$rawToken = trim($_GET['token'] ?? ($_POST['token'] ?? ''));
$rdv      = null;

if ($rawToken !== '') {
    $tokHash = hash('sha256', $rawToken);
    $st = $conn->prepare(
        "SELECT r.*, p.Nom AS PNom, p.Prenom AS PPrenom, m.Nom AS MNom, m.Prenom AS MPrenom, s.Nom_Specialite
         FROM Rendez_Vous r
         JOIN Patient p ON r.FK_ID_Patient = p.ID_Patient
         JOIN Medecin m ON r.FK_ID_Medecin = m.ID_Medecin
         JOIN Specialite s ON m.FK_ID_Specialite = s.ID_Specialite
         WHERE r.Reschedule_Token_Hash = ? AND r.Statut = 'REPROGRAMMATION' AND r.Proposed_Date_Heure IS NOT NULL
         LIMIT 1"
    );
    $st->bind_param("s", $tokHash);
    $st->execute();
    $rdv = $st->get_result()->fetch_assoc();
}

$doneMessage = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $rdv) {
    verify_csrf();
    $decision = $_POST['decision'] ?? '';
    $rdvId    = (int)$rdv['ID_RDV'];

    if ($decision === 'accept') {
        $newDt = $rdv['Proposed_Date_Heure'];
        // Vérifier conflit avant confirmation
        $chk = $conn->prepare("SELECT ID_RDV FROM Rendez_Vous WHERE FK_ID_Medecin = ? AND Date_Heure = ? AND ID_RDV <> ? AND Statut NOT IN ('ANNULE','REFUSE') LIMIT 1");
        $chk->bind_param("isi", $rdv['FK_ID_Medecin'], $newDt, $rdvId);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            set_flash('error', 'Ce créneau proposé n’est malheureusement plus libre. Contactez l’accueil ou demandez un nouveau créneau.');
        } else {
            $up = $conn->prepare("UPDATE Rendez_Vous SET Date_Heure = ?, Statut = 'CONFIRME', Proposed_Date_Heure = NULL, Reschedule_Token_Hash = NULL WHERE ID_RDV = ?");
            $up->bind_param("si", $newDt, $rdvId);
            $up->execute();
            send_appointment_confirmed_email($conn, $rdvId);
            log_audit($conn, current_user($conn), 'RESCHEDULE_ACCEPTED', 'Rendez_Vous', $rdvId, "Nouvelle date={$newDt}");
            $doneMessage = "Votre nouveau créneau du {$newDt} avec Dr. {$rdv['MPrenom']} {$rdv['MNom']} est désormais CONFIRMÉ.";
            $rdv = null;
        }
    } elseif ($decision === 'decline') {
        $up = $conn->prepare("UPDATE Rendez_Vous SET Statut = 'ANNULE', Proposed_Date_Heure = NULL, Reschedule_Token_Hash = NULL WHERE ID_RDV = ?");
        $up->bind_param("i", $rdvId);
        $up->execute();
        send_appointment_cancelled_email($conn, $rdvId, 'Créneau reprogrammé décliné par le patient.');
        log_audit($conn, current_user($conn), 'RESCHEDULE_DECLINED', 'Rendez_Vous', $rdvId);
        $doneMessage = 'Vous avez décliné la proposition. Le rendez-vous a été annulé ; vous pouvez réserver un autre créneau sur le portail.';
        $rdv = null;
    }
}
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reprogrammation de Rendez-vous — <?= e(HOSPITAL_NAME) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Newsreader:wght@600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/hms.css">
</head>
<body class="auth-page-body">
  <?php $a11yCompact = true; require __DIR__ . '/includes/a11y_bar.php'; ?>
  <main id="main-content" class="auth-center-wrap">
    <div class="panel auth-card" style="max-width:520px;">
      <span class="kicker"><?= e(HOSPITAL_NAME) ?></span>
      <h2 style="margin-bottom:0.65rem;">Validation d’un créneau reprogrammé</h2>

      <?php if ($flash): ?><div class="alert alert-<?= $flash['type']==='success'?'success':'error' ?>"><?= e($flash['msg']) ?></div><?php endif; ?>

      <?php if ($doneMessage): ?>
        <div class="alert alert-success"><?= e($doneMessage) ?></div>
        <a href="index.php" class="btn btn-primary" style="width:100%;">Retour au portail</a>
      <?php elseif (!$rdv): ?>
        <div class="alert alert-error">Ce lien de reprogrammation est invalide, expiré ou a déjà été traité.</div>
        <a href="hms.php" class="btn btn-primary" style="width:100%;">Accéder à mon espace</a>
      <?php else: ?>
        <p style="margin-bottom:0.9rem;">Bonjour <strong><?= e($rdv['PPrenom'].' '.$rdv['PNom']) ?></strong>,</p>
        <div class="panel" style="background:var(--bg); margin-bottom:1.15rem; padding:1rem;">
          <div><strong>Référence :</strong> <?= e($rdv['Reference_Code']) ?></div>
          <div><strong>Praticien :</strong> Dr. <?= e($rdv['MPrenom'].' '.$rdv['MNom']) ?> (<?= e($rdv['Nom_Specialite']) ?>)</div>
          <div><strong>Ancienne date :</strong> <s><?= e($rdv['Date_Heure']) ?></s></div>
          <div style="margin-top:0.4rem;"><strong>Nouveau créneau proposé :</strong> <span class="badge badge-teal"><?= e($rdv['Proposed_Date_Heure']) ?></span></div>
          <?php if (!empty($rdv['Reschedule_Note'])): ?><div class="cell-sub" style="margin-top:0.4rem;">Note : <?= e($rdv['Reschedule_Note']) ?></div><?php endif; ?>
        </div>

        <form method="POST" style="display:flex; gap:0.75rem; flex-wrap:wrap;">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="token" value="<?= e($rawToken) ?>">
          <button type="submit" name="decision" value="accept" class="btn btn-primary" style="flex:1;">Accepter et confirmer</button>
          <button type="submit" name="decision" value="decline" class="btn btn-danger-soft" style="flex:1;" onclick="return confirm('Refuser ce créneau et annuler la demande ?');">Décliner</button>
        </form>
      <?php endif; ?>
    </div>
  </main>
  <script src="assets/js/hms.js"></script>
</body>
</html>
