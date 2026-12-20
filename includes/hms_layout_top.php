<?php
// includes/hms_layout_top.php — Coque de navigation RBAC unifiée KARDIà - CENTRE HOSPITALIER
$oneTimeSecret = $oneTimeSecret ?? get_one_time_secret();
$flash         = $flash ?? get_flash();
$unreadNotifs  = 0;
try {
    if (table_exists($conn, 'Notification')) {
        $stN = $conn->prepare("SELECT COUNT(*) AS c FROM Notification WHERE FK_ID_Utilisateur = ? AND Is_Read = 0");
        $stN->bind_param("i", $user['ID_Utilisateur']);
        $stN->execute();
        $unreadNotifs = (int)$stN->get_result()->fetch_assoc()['c'];
    }
} catch (Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — <?= e(HOSPITAL_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Newsreader:wght@600&family=Atkinson+Hyperlegible:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/hms.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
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
<body>
<?php $a11yCompact = true; require __DIR__ . '/a11y_bar.php'; ?>

<div class="hms-shell">
  <aside class="hms-sidebar" aria-label="Navigation principale SIH">
    <a href="<?= e(role_dashboard_url($user['Role'])) ?>" class="brand">
      <span class="brand-mark">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true">
          <path d="M12 2v9M7.5 6.5h9"/>
          <path d="M12 22C10 20 3 15.5 3 10C3 5 9 3 12 8C15 3 21 5 21 10C21 15.5 14 20 12 22Z"/>
        </svg>
      </span>
      <span style="line-height:1.15;">
        <span style="display:block; font-size:1.05rem;"><?= e(HOSPITAL_SHORT) ?></span>
        <span style="display:block; font-size:0.64rem; letter-spacing:0.1em; opacity:0.75;">CENTRE HOSPITALIER</span>
      </span>
    </a>

    <div class="sidebar-user-card">
      <div class="sidebar-user-name"><?= e($user['Nom_Complet']) ?></div>
      <div class="sidebar-user-meta">
        <span class="role-chip role-<?= strtolower($user['Role']) ?>"><?= e(role_label($user['Role'])) ?></span>
        <?php if ($unreadNotifs > 0): ?>
          <span class="notif-dot" title="<?= $unreadNotifs ?> notification(s) non lue(s)"><?= $unreadNotifs ?></span>
        <?php endif; ?>
      </div>
    </div>

    <?php foreach ($navGroups as $groupLabel => $links): ?>
      <div class="nav-group-label"><?= e($groupLabel) ?></div>
      <?php foreach ($links as $item): ?>
        <a class="side-link <?= $activeTab === $item['tab'] ? 'active' : '' ?>" href="?tab=<?= e($item['tab']) ?>">
          <span><?= e($item['label']) ?></span>
          <?php if (isset($item['count'])): ?>
            <span class="side-count"><?= (int)$item['count'] ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>

    <div style="margin-top:auto; padding-top:1.25rem; border-top:1px solid rgba(255,255,255,0.12); display:grid; gap:0.45rem;">
      <a href="change_password.php" class="side-link" style="justify-content:center; background:rgba(255,255,255,0.06);">Mot de passe &amp; Sécurité</a>
      <a href="index.php" class="side-link" style="justify-content:center; background:rgba(255,255,255,0.04);">Portail public</a>
      <div style="display:flex; gap:0.35rem; justify-content:center; font-size:0.74rem; margin:0.15rem 0;">
        <a href="medecin/" style="color:inherit; opacity:0.85;">Médecin</a> &bull;
        <a href="infirmier/" style="color:inherit; opacity:0.85;">Infirmier</a> &bull;
        <a href="patient/" style="color:inherit; opacity:0.85;">Patient</a>
      </div>
      <form method="POST" action="actions/auth_handler.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="logout">
        <button type="submit" class="btn btn-sm btn-danger-soft" style="width:100%;">Déconnexion</button>
      </form>
    </div>
  </aside>

  <main class="hms-main" id="main-content" tabindex="-1">
    <div class="hms-topbar">
      <div>
        <span class="kicker"><?= e(HOSPITAL_NAME) ?> &bull; <?= e(role_label($user['Role'])) ?></span>
        <h1 style="font-size:1.85rem;"><?= e($pageTitle) ?></h1>
      </div>
      <div class="hms-topbar-meta">
        <span><?= date('d/m/Y H:i') ?></span>
        <span>&bull;</span>
        <span>@<?= e($user['Username']) ?></span>
      </div>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="status"><?= e($flash['msg']) ?></div>
    <?php endif; ?>

    <?php if ($oneTimeSecret): ?>
      <div class="secret-banner" role="alert">
        <div class="secret-banner-head">
          <strong><?= $oneTimeSecret['type'] === 'temp_password' ? 'Mot de passe temporaire dynamique généré (affichage unique)' : 'Lien sécurisé dynamique généré (affichage unique)' ?></strong>
          <span class="badge badge-warning">Compte : <?= e($oneTimeSecret['username']) ?> (<?= e($oneTimeSecret['role']) ?>)</span>
        </div>
        <p style="font-size:0.86rem; margin:0.45rem 0 0.75rem;"><?= e($oneTimeSecret['note']) ?></p>
        <div style="display:flex; gap:0.5rem; flex-wrap:wrap; align-items:center;">
          <input type="text" readonly id="oneTimeSecretField" value="<?= e($oneTimeSecret['value']) ?>" style="flex:1; min-width:260px; font-family:monospace; font-weight:700;">
          <button type="button" class="btn btn-sm btn-primary" onclick="copyOneTimeSecret()">Copier</button>
        </div>
      </div>
    <?php endif; ?>
