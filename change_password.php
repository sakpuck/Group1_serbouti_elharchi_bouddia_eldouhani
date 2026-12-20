<?php
// change_password.php — Mise à jour dynamique du mot de passe utilisateur
require_once __DIR__ . '/config/auth.php';

$user     = require_auth($conn, true);
$settings = get_security_settings($conn);
$forced   = ((int)$user['Must_Change_Password'] === 1);
$flash    = get_flash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Changement de mot de passe — <?= e(HOSPITAL_NAME) ?></title>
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
      <span class="kicker">Sécurité du compte</span>
      <h2 style="margin-bottom:0.35rem;">Définir votre mot de passe personnel</h2>
      <p class="cell-sub" style="margin-bottom:1.15rem;">
        Compte : <strong><?= e($user['Nom_Complet']) ?></strong> (@<?= e($user['Username']) ?> — <?= e(role_label($user['Role'])) ?>).
        <?php if ($forced): ?>
          <br>Un renouvellement obligatoire est requis avant d'accéder à votre tableau de bord.
        <?php endif; ?>
      </p>

      <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>"><?= e($flash['msg']) ?></div>
      <?php endif; ?>

      <form method="POST" action="actions/auth_handler.php" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="change_password">

        <div style="margin-bottom:0.9rem;">
          <label for="current_password">Mot de passe actuel</label>
          <input type="password" id="current_password" name="current_password" value="" required autocomplete="current-password">
        </div>
        <div style="margin-bottom:0.9rem;">
          <label for="new_password">Nouveau mot de passe (min. <?= (int)$settings['min_password_length'] ?> car., majuscule, minuscule, chiffre)</label>
          <input type="password" id="new_password" name="new_password" value="" required minlength="<?= (int)$settings['min_password_length'] ?>" autocomplete="new-password">
        </div>
        <div style="margin-bottom:1.25rem;">
          <label for="confirm_password">Confirmer le nouveau mot de passe</label>
          <input type="password" id="confirm_password" name="confirm_password" value="" required minlength="<?= (int)$settings['min_password_length'] ?>" autocomplete="new-password">
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;">Enregistrer mon nouveau mot de passe</button>
      </form>

      <div style="margin-top:1rem; display:flex; justify-content:space-between; align-items:center; font-size:0.82rem;">
        <?php if (!$forced): ?>
          <a href="<?= e(role_dashboard_url($user['Role'])) ?>" style="color:var(--blue); text-decoration:none; font-weight:600;">&larr; Retour au tableau de bord</a>
        <?php else: ?>
          <span class="cell-sub">Renouvellement requis</span>
        <?php endif; ?>
        <form method="POST" action="actions/auth_handler.php">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="logout">
          <button type="submit" class="btn btn-sm btn-outline">Déconnexion</button>
        </form>
      </div>
    </div>
  </main>

  <script src="assets/js/hms.js"></script>
</body>
</html>
