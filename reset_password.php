<?php
// reset_password.php — Définition dynamique du mot de passe via lien sécurisé à usage unique
require_once __DIR__ . '/config/auth.php';

$rawToken = trim($_GET['token'] ?? '');
$tokenRow = null;
$settings = get_security_settings($conn);
$flash    = get_flash();

if ($rawToken !== '' && rbac_tables_ready($conn)) {
    $tokenHash = hash('sha256', $rawToken);
    $st = $conn->prepare(
        "SELECT t.Purpose, t.Expires_At, u.Username, u.Nom_Complet, u.Role, u.Statut
         FROM Password_Reset_Token t
         JOIN Utilisateur u ON t.FK_ID_Utilisateur = u.ID_Utilisateur
         WHERE t.Token_Hash = ? AND t.Status = 'PENDING' AND t.Expires_At > NOW()
         LIMIT 1"
    );
    $st->bind_param("s", $tokenHash);
    $st->execute();
    $tokenRow = $st->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Réinitialisation de mot de passe — <?= e(HOSPITAL_NAME) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Newsreader:wght@600&family=Atkinson+Hyperlegible:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/hms.css">
  <script>
    (function(){
      try {
        var s = JSON.parse(localStorage.getItem('hms_a11y_v2') || '{}');
        if (s.theme === 'dark') document.documentElement.setAttribute('data-theme', 'dark');
        if (s.grayscale) document.documentElement.classList.add('a11y-grayscale');
        if (s.fontPx) document.documentElement.style.setProperty('--base-font', s.fontPx + 'px');
      } catch(e){}
    })();
  </script>
</head>
<body class="auth-page-body">
  <?php $a11yCompact = true; require __DIR__ . '/includes/a11y_bar.php'; ?>

  <main id="main-content" class="auth-center-wrap">
    <div class="panel auth-card" style="max-width:480px;">
      <span class="kicker">Procédure sécurisée dynamique</span>
      <h2 style="margin-bottom:0.4rem;">Définir un nouveau mot de passe</h2>

      <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>"><?= e($flash['msg']) ?></div>
      <?php endif; ?>

      <?php if (!$tokenRow || $tokenRow['Statut'] !== 'ACTIF'): ?>
        <div class="alert alert-error">
          Ce lien d’activation ou de réinitialisation est invalide, expiré ou a déjà été utilisé. Demandez un nouveau lien à votre administrateur.
        </div>
        <a href="hms.php" class="btn btn-primary" style="width:100%;">Retour à la connexion</a>
      <?php else: ?>
        <p class="cell-sub" style="margin-bottom:1.15rem;">
          Compte : <strong><?= e($tokenRow['Nom_Complet']) ?></strong> (@<?= e($tokenRow['Username']) ?> — <?= e(role_label($tokenRow['Role'])) ?>)<br>
          Valable jusqu’au : <?= e($tokenRow['Expires_At']) ?>
        </p>

        <form method="POST" action="actions/auth_handler.php" autocomplete="off">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="complete_password_reset">
          <input type="hidden" name="token" value="<?= e($rawToken) ?>">

          <div style="margin-bottom:0.9rem;">
            <label for="new_password">Nouveau mot de passe (min. <?= (int)$settings['min_password_length'] ?> car., majuscule, minuscule, chiffre)</label>
            <input type="password" id="new_password" name="new_password" value="" required minlength="<?= (int)$settings['min_password_length'] ?>" autocomplete="new-password">
          </div>
          <div style="margin-bottom:1.25rem;">
            <label for="confirm_password">Confirmer le mot de passe</label>
            <input type="password" id="confirm_password" name="confirm_password" value="" required minlength="<?= (int)$settings['min_password_length'] ?>" autocomplete="new-password">
          </div>

          <button type="submit" class="btn btn-primary" style="width:100%;">Activer mon mot de passe</button>
        </form>
      <?php endif; ?>
    </div>
  </main>

  <script src="assets/js/hms.js"></script>
</body>
</html>
