<?php
// dashboard_super_admin.php — Espace Super Administrateur (Autorité maximale)
require_once __DIR__ . '/config/auth.php';
$user = require_role($conn, [ROLE_SUPER_ADMIN]);

$tab = $_GET['tab'] ?? 'overview';
$allowedTabs = [
    'overview', 'users', 'security', 'emails', 'reviews', 'assignments',
    'patients', 'rdv', 'hospitalisation', 'factures', 'pharmacie', 'personnel', 'specialites'
];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'overview';
}

$counts = [
    'users'      => (int)$conn->query("SELECT COUNT(*) c FROM Utilisateur")->fetch_assoc()['c'],
    'patients'   => (int)$conn->query("SELECT COUNT(*) c FROM Patient")->fetch_assoc()['c'],
    'rdv_wait'   => (int)$conn->query("SELECT COUNT(*) c FROM Rendez_Vous WHERE Statut='EN ATTENTE'")->fetch_assoc()['c'],
    'hosp_now'   => (int)$conn->query("SELECT COUNT(*) c FROM Hospitalisation WHERE Statut='EN COURS'")->fetch_assoc()['c'],
    'low_stock'  => (int)$conn->query("SELECT COUNT(*) c FROM Medicament WHERE Quantite <= 20")->fetch_assoc()['c'],
    'unpaid_cnt' => (int)$conn->query("SELECT COUNT(*) c FROM Facture WHERE Statut='NON PAYE'")->fetch_assoc()['c'],
    'rev_paid'   => (float)$conn->query("SELECT COALESCE(SUM(Montant),0) s FROM Facture WHERE Statut='PAYE'")->fetch_assoc()['s'],
    'rev_unpaid' => (float)$conn->query("SELECT COALESCE(SUM(Montant),0) s FROM Facture WHERE Statut='NON PAYE'")->fetch_assoc()['s'],
];

$navGroups = [
    'Gouvernance SIH' => [
        ['tab' => 'overview',    'label' => 'Vue d’Ensemble & Analytique'],
        ['tab' => 'users',       'label' => 'Comptes & Rôles', 'count' => $counts['users']],
        ['tab' => 'security',    'label' => 'Sécurité & Journal d’Audit'],
        ['tab' => 'emails',      'label' => 'Emails & Automatisation'],
        ['tab' => 'reviews',     'label' => 'Avis & Satisfaction'],
        ['tab' => 'assignments', 'label' => 'Affectations & Gardes'],
    ],
    'Gestion Hospitalière' => [
        ['tab' => 'patients',        'label' => 'Patients & Dossiers', 'count' => $counts['patients']],
        ['tab' => 'rdv',             'label' => 'Rendez-Vous', 'count' => $counts['rdv_wait']],
        ['tab' => 'hospitalisation', 'label' => 'Hospitalisations', 'count' => $counts['hosp_now']],
        ['tab' => 'factures',        'label' => 'Facturation', 'count' => $counts['unpaid_cnt']],
        ['tab' => 'pharmacie',       'label' => 'Pharmacie', 'count' => $counts['low_stock']],
        ['tab' => 'personnel',       'label' => 'Médecins & Infirmiers'],
        ['tab' => 'specialites',     'label' => 'Spécialités'],
    ],
];

$titles = [
    'overview'        => 'Pilotage Super Administrateur',
    'users'           => 'Gestion Complète des Utilisateurs & Rôles',
    'security'        => 'Politique de Sécurité & Journal d’Audit',
    'emails'          => 'Emails Automatisés & Tâches Planifiées',
    'reviews'         => 'Avis Patients & Analytique Qualité',
    'assignments'     => 'Affectations Cliniques & Gardes',
    'patients'        => 'Patients & Dossiers Médicaux',
    'rdv'             => 'Gestion des Rendez-Vous',
    'hospitalisation' => 'Hospitalisations',
    'factures'        => 'Facturation & Paiements',
    'pharmacie'       => 'Inventaire Pharmacie',
    'personnel'       => 'Corps Médical & Infirmier',
    'specialites'     => 'Spécialités Hospitalières',
];
$pageTitle = $titles[$tab];
$activeTab = $tab;

require __DIR__ . '/includes/hms_layout_top.php';

if ($tab === 'overview'):
    $rdvStats  = $conn->query("SELECT Statut, COUNT(*) AS nb FROM Rendez_Vous GROUP BY Statut")->fetch_all(MYSQLI_ASSOC);
    $roleStats = $conn->query("SELECT Role, COUNT(*) AS nb FROM Utilisateur GROUP BY Role")->fetch_all(MYSQLI_ASSOC);
    $recentAudits = $conn->query("SELECT * FROM Audit_Log ORDER BY ID_Audit DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);
    $lowMeds   = $conn->query("SELECT Nom, Quantite FROM Medicament WHERE Quantite <= 20 ORDER BY Quantite ASC")->fetch_all(MYSQLI_ASSOC);
?>
  <div class="stat-grid">
    <div class="stat-card"><div class="stat-label">Comptes SIH actifs</div><div class="stat-value"><?= $counts['users'] ?></div><div class="stat-sub"><a href="?tab=users">Gérer les comptes &rarr;</a></div></div>
    <div class="stat-card"><div class="stat-label">Patients inscrits</div><div class="stat-value"><?= $counts['patients'] ?></div><div class="stat-sub">Base clinique unifiée</div></div>
    <div class="stat-card"><div class="stat-label">Hospitalisations</div><div class="stat-value"><?= $counts['hosp_now'] ?></div><div class="stat-sub">RDV en attente : <?= $counts['rdv_wait'] ?></div></div>
    <div class="stat-card"><div class="stat-label">Recettes encaissées</div><div class="stat-value"><?= number_format($counts['rev_paid'], 0, ',', ' ') ?> DH</div><div class="stat-sub">Impayés : <?= number_format($counts['rev_unpaid'], 0, ',', ' ') ?> DH</div></div>
  </div>

  <?php if ($lowMeds): ?>
    <div class="alert alert-error" style="justify-content:space-between; flex-wrap:wrap;">
      <span><strong>Alerte Pharmacie :</strong> <?= count($lowMeds) ?> médicament(s) &le; 20 unités : <?= e(implode(', ', array_map(fn($m) => $m['Nom'].' ('.$m['Quantite'].')', $lowMeds))) ?>.</span>
      <a href="?tab=pharmacie" class="btn btn-sm btn-outline">Gérer le stock</a>
    </div>
  <?php endif; ?>

  <div class="chart-grid">
    <div class="panel chart-panel"><h3>Répartition des Comptes par Rôle</h3><div class="chart-box"><canvas id="chartRoles"></canvas></div></div>
    <div class="panel chart-panel"><h3>Statuts des Rendez-Vous</h3><div class="chart-box"><canvas id="chartRdv"></canvas></div></div>
    <div class="panel chart-panel"><h3>Facturation (DH)</h3><div class="chart-box"><canvas id="chartBill"></canvas></div></div>
  </div>

  <div class="panel">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
      <h3>Activité &amp; Audit Récent</h3>
      <a href="?tab=security" class="btn btn-sm btn-outline">Journal complet &rarr;</a>
    </div>
    <div class="table-wrap">
      <table class="hms-table">
        <thead><tr><th>Date</th><th>Utilisateur</th><th>Rôle</th><th>Action</th><th>Détails</th></tr></thead>
        <tbody>
          <?php foreach ($recentAudits as $al): ?>
            <tr>
              <td><?= e($al['Created_At']) ?></td>
              <td><strong><?= e($al['Actor_Username']) ?></strong></td>
              <td><span class="badge badge-blue"><?= e($al['Actor_Role']) ?></span></td>
              <td><code><?= e($al['Action']) ?></code></td>
              <td><?= e($al['Details'] ?: '—') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <script>
    new Chart(document.getElementById('chartRoles'), {
      type: 'doughnut',
      data: {
        labels: <?= json_encode(array_column($roleStats, 'Role')) ?>,
        datasets: [{ data: <?= json_encode(array_map('intval', array_column($roleStats, 'nb'))) ?>, backgroundColor: ['#12345A','#2477C8','#16A6A1','#B2A667'] }]
      }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });
    new Chart(document.getElementById('chartRdv'), {
      type: 'doughnut',
      data: {
        labels: <?= json_encode(array_column($rdvStats, 'Statut')) ?>,
        datasets: [{ data: <?= json_encode(array_map('intval', array_column($rdvStats, 'nb'))) ?>, backgroundColor: ['#F59E0B','#2477C8','#16A6A1','#E11D48'] }]
      }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });
    new Chart(document.getElementById('chartBill'), {
      type: 'bar',
      data: {
        labels: ['Payé (DH)', 'Non Payé (DH)'],
        datasets: [{ label: 'Montant (DH)', data: [<?= $counts['rev_paid'] ?>, <?= $counts['rev_unpaid'] ?>], backgroundColor: ['#16A6A1','#E11D48'], borderRadius: 8 }]
      }, options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
    });
  </script>

<?php elseif ($tab === 'users'):
    $users = $conn->query(
        "SELECT u.*, m.Nom AS MNom, m.Prenom AS MPrenom, i.Nom AS INom, i.Prenom AS IPrenom
         FROM Utilisateur u
         LEFT JOIN Medecin m ON u.FK_ID_Medecin = m.ID_Medecin
         LEFT JOIN Infirmier i ON u.FK_ID_Infirmier = i.ID_Infirmier
         ORDER BY FIELD(u.Role,'SUPER_ADMIN','ADMIN','MEDECIN','INFIRMIER','PATIENT'), u.Created_At DESC"
    )->fetch_all(MYSQLI_ASSOC);
    $freeMedecins = $conn->query(
        "SELECT m.ID_Medecin, m.Nom, m.Prenom, s.Nom_Specialite
         FROM Medecin m JOIN Specialite s ON m.FK_ID_Specialite = s.ID_Specialite
         LEFT JOIN Utilisateur u ON u.FK_ID_Medecin = m.ID_Medecin
         WHERE u.ID_Utilisateur IS NULL ORDER BY m.Nom"
    )->fetch_all(MYSQLI_ASSOC);
    $freeInfirmiers = $conn->query(
        "SELECT i.ID_Infirmier, i.Nom, i.Prenom, i.Service
         FROM Infirmier i LEFT JOIN Utilisateur u ON u.FK_ID_Infirmier = i.ID_Infirmier
         WHERE u.ID_Utilisateur IS NULL ORDER BY i.Nom"
    )->fetch_all(MYSQLI_ASSOC);
?>
  <div class="panel" style="margin-bottom:1.5rem;">
    <h3 style="margin-bottom:0.5rem;">Créer un Compte Utilisateur (Administrateur, Médecin ou Infirmier)</h3>
    <p class="cell-sub" style="margin-bottom:1rem;">Les mots de passe sont générés dynamiquement côté serveur et stockés uniquement sous forme de hash salé. Le compte Super Administrateur unique ne peut pas être dupliqué.</p>
    <form method="POST" action="actions/user_handler.php">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="create_user">
      <input type="hidden" name="redirect_tab" value="users">
      <div class="form-grid">
        <div><label>Identifiant (Username) *</label><input name="username" required placeholder="dr.alami"></div>
        <div><label>Nom complet *</label><input name="nom_complet" required placeholder="Dr. Karim Alami"></div>
        <div><label>Email professionnel</label><input type="email" name="email" placeholder="prenom.nom@<?= e(HOSPITAL_EMAIL_DOMAIN) ?>"></div>
        <div>
          <label>Rôle attribué *</label>
          <select name="role" id="saRoleSelect" required onchange="toggleClinicalLinkFields('saRoleSelect','saMedWrap','saInfWrap')">
            <option value="ADMIN">Administrateur</option>
            <option value="MEDECIN">Médecin</option>
            <option value="INFIRMIER">Infirmier / Infirmière</option>
          </select>
        </div>
        <div id="saMedWrap" style="display:none;">
          <label>Profil Médecin associé *</label>
          <select name="fk_medecin">
            <option value="">-- Sélectionner un médecin --</option>
            <?php foreach ($freeMedecins as $fm): ?>
              <option value="<?= (int)$fm['ID_Medecin'] ?>">Dr. <?= e($fm['Prenom'].' '.$fm['Nom'].' ('.$fm['Nom_Specialite'].')') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div id="saInfWrap" style="display:none;">
          <label>Profil Infirmier associé *</label>
          <select name="fk_infirmier">
            <option value="">-- Sélectionner un infirmier --</option>
            <?php foreach ($freeInfirmiers as $fi): ?>
              <option value="<?= (int)$fi['ID_Infirmier'] ?>"><?= e($fi['Prenom'].' '.$fi['Nom'].' ('.$fi['Service'].')') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label>Procédure de mot de passe dynamique *</label>
          <select name="credential_mode">
            <option value="temp_password">Générer mot de passe temporaire (changement 1re connexion)</option>
            <option value="reset_link">Générer un lien sécurisé d’activation (usage unique)</option>
          </select>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-sm" style="margin-top:1rem;">Créer le compte</button>
    </form>
  </div>

  <div class="table-toolbar">
    <h3>Annuaire des Comptes Utilisateurs</h3>
    <input type="search" placeholder="Rechercher identifiant, nom, rôle..." oninput="filterTable(this,'tblUsers')">
  </div>
  <div class="table-wrap">
    <table class="hms-table" id="tblUsers">
      <thead><tr><th>Utilisateur</th><th>Rôle &amp; Lien Clinique</th><th>Statut</th><th>Dernière connexion / Sécurité</th><th>Actions Super Admin</th></tr></thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td>
              <strong><?= e($u['Nom_Complet']) ?></strong>
              <div class="cell-sub">@<?= e($u['Username']) ?> <?= $u['Email'] ? '&bull; '.e($u['Email']) : '' ?></div>
            </td>
            <td>
              <span class="role-chip role-<?= strtolower($u['Role']) ?>"><?= e(role_label($u['Role'])) ?></span>
              <?php if ($u['MNom']): ?><div class="cell-sub">Médecin : Dr. <?= e($u['MPrenom'].' '.$u['MNom']) ?></div><?php endif; ?>
              <?php if ($u['INom']): ?><div class="cell-sub">Infirmier : <?= e($u['IPrenom'].' '.$u['INom']) ?></div><?php endif; ?>
            </td>
            <td>
              <span class="badge <?= $u['Statut']==='ACTIF'?'badge-success':($u['Statut']==='SUSPENDU'?'badge-danger':'badge-slate') ?>"><?= e($u['Statut']) ?></span>
              <?php if ((int)$u['Must_Change_Password'] === 1): ?>
                <div class="cell-sub"><span class="badge badge-warning">Changement MDP requis</span></div>
              <?php endif; ?>
            </td>
            <td>
              <div><?= e($u['Last_Login'] ?? 'Jamais connecté') ?></div>
              <div class="cell-sub">MDP MAJ : <?= e($u['Password_Updated_At'] ?? '—') ?> &bull; Sess. v<?= (int)$u['Session_Version'] ?></div>
            </td>
            <td>
              <?php if ($u['Role'] === ROLE_SUPER_ADMIN): ?>
                <span class="badge badge-slate">Compte protégé</span>
              <?php else: ?>
                <div class="table-actions">
                  <!-- Modifier rôle / infos -->
                  <form method="POST" action="actions/user_handler.php" class="inline-control">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="update_user">
                    <input type="hidden" name="redirect_tab" value="users">
                    <input type="hidden" name="user_id" value="<?= (int)$u['ID_Utilisateur'] ?>">
                    <input type="hidden" name="nom_complet" value="<?= e($u['Nom_Complet']) ?>">
                    <input type="hidden" name="email" value="<?= e($u['Email'] ?? '') ?>">
                    <select name="role" class="ctrl-sm">
                      <option value="ADMIN" <?= $u['Role']==='ADMIN'?'selected':'' ?>>Admin</option>
                      <option value="MEDECIN" <?= $u['Role']==='MEDECIN'?'selected':'' ?>>Médecin</option>
                      <option value="INFIRMIER" <?= $u['Role']==='INFIRMIER'?'selected':'' ?>>Infirmier</option>
                    </select>
                    <button class="btn btn-sm btn-outline" onclick="return confirm('Confirmer le changement de rôle de <?= e($u['Username']) ?> ?')">Rôle</button>
                  </form>

                  <!-- Statut -->
                  <form method="POST" action="actions/user_handler.php" class="inline-control">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="set_user_status">
                    <input type="hidden" name="redirect_tab" value="users">
                    <input type="hidden" name="user_id" value="<?= (int)$u['ID_Utilisateur'] ?>">
                    <select name="statut" class="ctrl-sm">
                      <option value="ACTIF" <?= $u['Statut']==='ACTIF'?'selected':'' ?>>ACTIF</option>
                      <option value="INACTIF" <?= $u['Statut']==='INACTIF'?'selected':'' ?>>INACTIF</option>
                      <option value="SUSPENDU" <?= $u['Statut']==='SUSPENDU'?'selected':'' ?>>SUSPENDU</option>
                    </select>
                    <button class="btn btn-sm btn-outline">OK</button>
                  </form>

                  <!-- Reset Temp Password (Super Admin) -->
                  <form method="POST" action="actions/user_handler.php" onsubmit="return confirm('Générer un nouveau mot de passe temporaire dynamique et révoquer les sessions de <?= e($u['Username']) ?> ?');">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="super_reset_password">
                    <input type="hidden" name="redirect_tab" value="users">
                    <input type="hidden" name="user_id" value="<?= (int)$u['ID_Utilisateur'] ?>">
                    <button class="btn btn-sm btn-teal">MDP Temp.</button>
                  </form>

                  <!-- Lien Reset -->
                  <form method="POST" action="actions/user_handler.php" onsubmit="return confirm('Émettre un lien de réinitialisation sécurisé pour <?= e($u['Username']) ?> ?');">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="initiate_password_reset">
                    <input type="hidden" name="redirect_tab" value="users">
                    <input type="hidden" name="user_id" value="<?= (int)$u['ID_Utilisateur'] ?>">
                    <button class="btn btn-sm btn-outline">Lien Reset</button>
                  </form>
                </div>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

<?php elseif ($tab === 'security'):
    $sec = get_security_settings($conn);
    $audits = $conn->query("SELECT * FROM Audit_Log ORDER BY ID_Audit DESC LIMIT 80")->fetch_all(MYSQLI_ASSOC);
    $tokens = $conn->query(
        "SELECT t.ID_Token, t.Purpose, t.Status, t.Expires_At, t.Created_At, u.Username, req.Username AS ReqBy
         FROM Password_Reset_Token t
         JOIN Utilisateur u ON t.FK_ID_Utilisateur = u.ID_Utilisateur
         LEFT JOIN Utilisateur req ON t.Requested_By = req.ID_Utilisateur
         ORDER BY t.ID_Token DESC LIMIT 25"
    )->fetch_all(MYSQLI_ASSOC);
?>
  <div class="panel" style="margin-bottom:1.5rem;">
    <h3 style="margin-bottom:0.4rem;">Paramètres de Sécurité Système (Exclusif Super Administrateur)</h3>
    <p class="cell-sub" style="margin-bottom:1rem;">Ces règles sont appliquées dynamiquement par le moteur d’authentification à chaque connexion et changement de mot de passe.</p>
    <form method="POST" action="actions/user_handler.php">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="update_security_settings">
      <input type="hidden" name="redirect_tab" value="security">
      <div class="form-grid">
        <div><label>Longueur min. mot de passe (8–32)</label><input type="number" name="min_password_length" min="8" max="32" value="<?= (int)$sec['min_password_length'] ?>"></div>
        <div><label>Validité lien reset (heures, 1–168)</label><input type="number" name="reset_token_ttl_hours" min="1" max="168" value="<?= (int)$sec['reset_token_ttl_hours'] ?>"></div>
        <div><label>Expiration session inactivité (min.)</label><input type="number" name="session_timeout_minutes" min="10" max="480" value="<?= (int)$sec['session_timeout_minutes'] ?>"></div>
        <div><label>Tentatives max avant verrouillage</label><input type="number" name="max_login_attempts" min="3" max="15" value="<?= (int)$sec['max_login_attempts'] ?>"></div>
        <div><label>Durée verrouillage (minutes)</label><input type="number" name="lockout_minutes" min="1" max="120" value="<?= (int)$sec['lockout_minutes'] ?>"></div>
        <div><label>Historique mots de passe interdits</label><input type="number" name="password_history_depth" min="1" max="10" value="<?= (int)$sec['password_history_depth'] ?>"></div>
        <div><label>Délai invitation avis patient (heures, 1–48)</label><input type="number" name="review_invite_delay_hours" min="1" max="48" value="<?= (int)$sec['review_invite_delay_hours'] ?>"></div>
        <div><label>Rappel automatique 48h avant RDV</label><select name="reminder_48h_enabled"><option value="1" <?= (int)$sec['reminder_48h_enabled']===1?'selected':'' ?>>Activé</option><option value="0" <?= (int)$sec['reminder_48h_enabled']===0?'selected':'' ?>>Désactivé</option></select></div>
        <div><label>Rappel automatique 24h avant RDV</label><select name="reminder_24h_enabled"><option value="1" <?= (int)$sec['reminder_24h_enabled']===1?'selected':'' ?>>Activé</option><option value="0" <?= (int)$sec['reminder_24h_enabled']===0?'selected':'' ?>>Désactivé</option></select></div>
        <div>
          <label>Changement obligatoire au 1er login</label>
          <select name="require_initial_pw_change">
            <option value="1" <?= (int)$sec['require_initial_pw_change']===1?'selected':'' ?>>Activé (Recommandé)</option>
            <option value="0" <?= (int)$sec['require_initial_pw_change']===0?'selected':'' ?>>Désactivé</option>
          </select>
        </div>
      </div>
      <button class="btn btn-primary btn-sm" style="margin-top:1rem;">Enregistrer la politique de sécurité</button>
    </form>
  </div>

  <h3 style="margin-bottom:0.75rem;">Demandes &amp; Jetons de Réinitialisation Récents</h3>
  <div class="table-wrap" style="margin-bottom:1.5rem;">
    <table class="hms-table">
      <thead><tr><th>#</th><th>Compte cible</th><th>Type</th><th>Demandé par</th><th>Expire le</th><th>Statut</th></tr></thead>
      <tbody>
        <?php foreach ($tokens as $tk): ?>
          <tr>
            <td>#<?= (int)$tk['ID_Token'] ?></td>
            <td><strong>@<?= e($tk['Username']) ?></strong></td>
            <td><?= e($tk['Purpose']) ?></td>
            <td><?= e($tk['ReqBy'] ?? 'Système') ?></td>
            <td><?= e($tk['Expires_At']) ?></td>
            <td><span class="badge <?= $tk['Status']==='USED'?'badge-success':($tk['Status']==='PENDING'?'badge-warning':'badge-slate') ?>"><?= e($tk['Status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="table-toolbar">
    <h3>Journal d’Audit de Sécurité (80 derniers événements)</h3>
    <input type="search" placeholder="Filtrer par action, acteur, détail..." oninput="filterTable(this,'tblAudit')">
  </div>
  <div class="table-wrap">
    <table class="hms-table" id="tblAudit">
      <thead><tr><th>Date</th><th>Acteur</th><th>Rôle</th><th>Action</th><th>Cible</th><th>Détails</th><th>IP</th></tr></thead>
      <tbody>
        <?php foreach ($audits as $al): ?>
          <tr>
            <td><?= e($al['Created_At']) ?></td>
            <td><strong><?= e($al['Actor_Username']) ?></strong></td>
            <td><span class="badge badge-blue"><?= e($al['Actor_Role']) ?></span></td>
            <td><code><?= e($al['Action']) ?></code></td>
            <td><?= e(($al['Target_Type'] ?? '').($al['Target_ID'] ? ' #'.$al['Target_ID'] : '')) ?></td>
            <td><?= e($al['Details'] ?: '—') ?></td>
            <td><?= e($al['IP_Address']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

<?php else:
    require __DIR__ . '/includes/hms_operational_tabs.php';
endif;

require __DIR__ . '/includes/hms_layout_bottom.php';
