<?php
// review.php — Questionnaire de satisfaction patient post-consultation (token unique expirant)
require_once __DIR__ . '/config/auth.php';

$rawToken  = trim($_GET['token'] ?? '');
$submitted = ($_GET['submitted'] ?? '') === '1';
$rev       = null;

if ($rawToken !== '' && table_exists($conn, 'Patient_Review')) {
    $tokHash = hash('sha256', $rawToken);
    $st = $conn->prepare(
        "SELECT pr.*, r.Reference_Code, r.Date_Heure, m.Nom AS MNom, m.Prenom AS MPrenom, s.Nom_Specialite
         FROM Patient_Review pr
         JOIN Rendez_Vous r ON pr.FK_ID_RDV = r.ID_RDV
         JOIN Medecin m ON pr.FK_ID_Medecin = m.ID_Medecin
         JOIN Specialite s ON pr.FK_ID_Specialite = s.ID_Specialite
         WHERE pr.Token_Hash = ? AND pr.Moderation_Status = 'PENDING_SUBMISSION' AND pr.Token_Expires_At > NOW()
         LIMIT 1"
    );
    $st->bind_param("s", $tokHash);
    $st->execute();
    $rev = $st->get_result()->fetch_assoc();
}
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Votre Avis — <?= e(HOSPITAL_NAME) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Newsreader:wght@600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/hms.css">
</head>
<body class="auth-page-body">
  <?php $a11yCompact = true; require __DIR__ . '/includes/a11y_bar.php'; ?>
  <main id="main-content" class="auth-center-wrap">
    <div class="panel auth-card" style="max-width:640px;">
      <span class="kicker"><?= e(HOSPITAL_NAME) ?> &bull; Qualité des Soins</span>
      <h2 style="margin-bottom:0.4rem;">Évaluez votre expérience de consultation</h2>

      <?php if ($flash): ?><div class="alert alert-<?= $flash['type']==='success'?'success':'error' ?>"><?= e($flash['msg']) ?></div><?php endif; ?>

      <?php if ($submitted): ?>
        <p style="margin-bottom:1.25rem;">Votre évaluation contribue directement à l’amélioration continue des services de <strong><?= e(HOSPITAL_NAME) ?></strong>.</p>
        <a href="index.php" class="btn btn-primary" style="width:100%;">Retourner sur le portail</a>
      <?php elseif (!$rev): ?>
        <div class="alert alert-error">Ce lien d’évaluation est invalide, expiré ou a déjà été utilisé (1 avis par consultation achevée).</div>
        <a href="index.php" class="btn btn-primary" style="width:100%;">Retour à l’accueil</a>
      <?php else: ?>
        <p class="cell-sub" style="margin-bottom:1.15rem;">
          Consultation <strong><?= e($rev['Reference_Code']) ?></strong> &bull; Dr. <?= e($rev['MPrenom'].' '.$rev['MNom']) ?> (<?= e($rev['Nom_Specialite']) ?>) &bull; <?= e($rev['Date_Heure']) ?>
        </p>

        <form method="POST" action="actions/review_handler.php">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="token" value="<?= e($rawToken) ?>">
          <input type="text" name="website_hp" value="" style="display:none;" tabindex="-1" autocomplete="off">

          <div style="margin-bottom:1.15rem;">
            <label>Satisfaction globale *</label>
            <div class="star-picker" role="radiogroup" aria-label="Note globale sur 5">
              <?php for ($s = 5; $s >= 1; $s--): ?>
                <input type="radio" id="star<?= $s ?>" name="overall_rating" value="<?= $s ?>" required>
                <label for="star<?= $s ?>" title="<?= $s ?> étoile(s)">★</label>
              <?php endfor; ?>
            </div>
          </div>

          <div class="form-grid" style="margin-bottom:1rem;">
            <?php
              $cats = [
                'rating_booking'       => 'Prise de rendez-vous',
                'rating_wait'          => 'Temps d’attente',
                'rating_staff'         => 'Professionnalisme du personnel',
                'rating_communication' => 'Qualité de communication',
                'rating_experience'    => 'Expérience globale',
              ];
              foreach ($cats as $k => $lbl):
            ?>
              <div>
                <label for="<?= $k ?>"><?= $lbl ?> (opt.)</label>
                <select id="<?= $k ?>" name="<?= $k ?>">
                  <option value="">Non évalué</option>
                  <option value="5">5 — Excellent</option>
                  <option value="4">4 — Très bien</option>
                  <option value="3">3 — Satisfaisant</option>
                  <option value="2">2 — Moyen</option>
                  <option value="1">1 — À améliorer</option>
                </select>
              </div>
            <?php endforeach; ?>
            <div>
              <label for="would_recommend">Recommanderiez-vous <?= e(HOSPITAL_SHORT) ?> ?</label>
              <select id="would_recommend" name="would_recommend">
                <option value="">--</option>
                <option value="OUI">Oui, certainement</option>
                <option value="NON">Non</option>
              </select>
            </div>
          </div>

          <div style="display:grid; gap:0.85rem; margin-bottom:1rem;">
            <div><label for="went_well">Qu’est-ce qui s’est bien passé ?</label><textarea id="went_well" name="went_well" rows="2"></textarea></div>
            <div><label for="to_improve">Que pouvons-nous améliorer ?</label><textarea id="to_improve" name="to_improve" rows="2"></textarea></div>
            <div><label for="comments">Commentaires additionnels</label><textarea id="comments" name="comments" rows="2"></textarea></div>
          </div>

          <label style="display:flex; gap:0.55rem; align-items:flex-start; margin-bottom:1.25rem; font-weight:500; cursor:pointer;">
            <input type="checkbox" name="public_consent" value="1" style="width:auto; margin-top:0.2rem;">
            <span>J’autorise <?= e(HOSPITAL_NAME) ?> à publier mon témoignage de manière anonyme (sans nom ni donnée médicale) après modération.</span>
          </label>

          <button type="submit" class="btn btn-primary" style="width:100%;">Envoyer mon évaluation</button>
        </form>
      <?php endif; ?>
    </div>
  </main>
  <script src="assets/js/hms.js"></script>
</body>
</html>
