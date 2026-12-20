<?php
// hms.php — Authentification RBAC sécurisée & routage automatique (5 rôles)
require_once __DIR__ . '/config/auth.php';

$migrationMissing = !rbac_tables_ready($conn);
if (!$migrationMissing) {
    ensure_super_admin_seeded($conn);
    $user = current_user($conn);
    if ($user) {
        $settings = get_security_settings($conn);
        if ((int)$user['Must_Change_Password'] === 1 && ((int)$settings['require_initial_pw_change'] === 1 || $user['Role'] !== ROLE_SUPER_ADMIN)) {
            header('Location: change_password.php');
            exit;
        }
        header('Location: ' . role_dashboard_url($user['Role']));
        exit;
    }
}
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Connexion — <?= e(HOSPITAL_NAME) ?></title>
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
    <div class="panel auth-card">
      <div style="display:flex; align-items:center; gap:0.75rem; margin-bottom:1.35rem;">
        <span class="brand-mark">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true">
            <path d="M12 2v9M7.5 6.5h9"/>
            <path d="M12 22C10 20 3 15.5 3 10C3 5 9 3 12 8C15 3 21 5 21 10C21 15.5 14 20 12 22Z"/>
          </svg>
        </span>
        <div>
          <div style="font-weight:800; font-size:1.05rem;"><?= e(HOSPITAL_NAME) ?></div>
          <div class="cell-sub">Authentification sécurisée par rôle</div>
        </div>
      </div>

      <?php if ($migrationMissing): ?>
        <div class="alert alert-error">
          <strong>Migration SQL requise :</strong> importez <code>database/hopital_enhanced.sql</code>, <code>database/migration_v2_kardia_pro.sql</code> et <code>database/migration_unified_modules.sql</code> (ou lancez <a href="database/setup_unified.php"><code>database/setup_unified.php</code></a>).
        </div>
      <?php endif; ?>

      <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="status"><?= e($flash['msg']) ?></div>
      <?php endif; ?>

      <form method="POST" action="actions/auth_handler.php" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="login">

        <div style="margin-bottom:0.95rem;">
          <label for="username">Identifiant ou Email (ex. nom@<?= e(HOSPITAL_EMAIL_DOMAIN) ?>)</label>
          <input type="text" id="username" name="username" required autofocus autocomplete="username" placeholder="Identifiant ou adresse email">
        </div>

        <div style="margin-bottom:1.25rem;">
          <label for="password">Mot de passe</label>
          <input type="password" id="password" name="password" value="" required autocomplete="current-password">
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;" <?= $migrationMissing ? 'disabled' : '' ?>>
          Se connecter à mon espace
        </button>
      </form>

      <div style="margin-top:1.2rem; padding-top:1rem; border-top:1px solid var(--border); font-size:0.82rem; color:var(--muted); text-align:center;">
        <div>Espaces dédiés : <a href="patient/login.php" style="font-weight:700;">Patient</a> &bull; <a href="medecin/login.php" style="font-weight:700;">Médecin</a> &bull; <a href="infirmier/login.php" style="font-weight:700;">Infirmier</a></div>
        <div style="margin-top:0.4rem;">Nouveau patient ? <a href="patient/signup.php" style="font-weight:700;">Créer un compte patient</a></div>
        <div style="margin-top:0.55rem;">
          <a href="index.php" style="text-decoration:none; font-weight:600;">&larr; Retour au portail public</a>
        </div>
      </div>
    </div>
  </main>

  <script src="assets/js/hms.js"></script>
</body>
</html>
