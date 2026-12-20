<?php
// dashboard_admin.php — Espace Administrateur (Gestion opérationnelle, sans accès Super Admin ni choix direct de MDP)
require_once __DIR__ . '/config/auth.php';
$user = require_role($conn, [ROLE_ADMIN]);

$tab = $_GET['tab'] ?? 'overview';
$allowedTabs = [
    'overview', 'users', 'emails', 'reviews', 'assignments',
    'patients', 'rdv', 'hospitalisation', 'factures', 'pharmacie', 'personnel', 'specialites'
];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'overview';
}

$counts = [
    'clinical_users' => (int)$conn->query("SELECT COUNT(*) c FROM Utilisateur WHERE Role IN ('MEDECIN','INFIRMIER')")->fetch_assoc()['c'],
    'patients'       => (int)$conn->query("SELECT COUNT(*) c FROM Patient")->fetch_assoc()['c'],
    'rdv_wait'       => (int)$conn->query("SELECT COUNT(*) c FROM Rendez_Vous WHERE Statut='EN ATTENTE'")->fetch_assoc()['c'],
    'hosp_now'       => (int)$conn->query("SELECT COUNT(*) c FROM Hospitalisation WHERE Statut='EN COURS'")->fetch_assoc()['c'],
    'low_stock'      => (int)$conn->query("SELECT COUNT(*) c FROM Medicament WHERE Quantite <= 20")->fetch_assoc()['c'],
    'unpaid_cnt'     => (int)$conn->query("SELECT COUNT(*) c FROM Facture WHERE Statut='NON PAYE'")->fetch_assoc()['c'],
    'rev_paid'       => (float)$conn->query("SELECT COALESCE(SUM(Montant),0) s FROM Facture WHERE Statut='PAYE'")->fetch_assoc()['s'],
    'rev_unpaid'     => (float)$conn->query("SELECT COALESCE(SUM(Montant),0) s FROM Facture WHERE Statut='NON PAYE'")->fetch_assoc()['s'],
];

$navGroups = [
    'Administration' => [
        ['tab' => 'overview',    'label' => 'Tableau de bord'],
        ['tab' => 'users',       'label' => 'Comptes Soignants', 'count' => $counts['clinical_users']],
        ['tab' => 'emails',      'label' => 'Notifications Email'],
        ['tab' => 'reviews',     'label' => 'Avis Patients'],
        ['tab' => 'assignments', 'label' => 'Affectations & Gardes'],
    ],
    'Exploitation Hospitalière' => [
        ['tab' => 'patients',        'label' => 'Patients', 'count' => $counts['patients']],
        ['tab' => 'rdv',             'label' => 'Rendez-Vous', 'count' => $counts['rdv_wait']],
        ['tab' => 'hospitalisation', 'label' => 'Hospitalisations', 'count' => $counts['hosp_now']],
        ['tab' => 'factures',        'label' => 'Facturation', 'count' => $counts['unpaid_cnt']],
        ['tab' => 'pharmacie',       'label' => 'Pharmacie', 'count' => $counts['low_stock']],
        ['tab' => 'personnel',       'label' => 'Médecins & Infirmiers'],
        ['tab' => 'specialites',     'label' => 'Spécialités'],
    ],
];

$titles = [
    'overview'        => 'Pilotage Administrateur',
    'users'           => 'Gestion des Comptes (Médecins & Infirmiers)',
    'emails'          => 'Suivi des Emails Automatisés',
    'reviews'         => 'Satisfaction & Avis Patients',
    'assignments'     => 'Affectations Patients & Gardes',
    'patients'        => 'Registre des Patients',
    'rdv'             => 'Gestion des Rendez-Vous',
    'hospitalisation' => 'Admissions & Hospitalisations',
    'factures'        => 'Facturation & Paiements',
    'pharmacie'       => 'Stock Pharmacie',
    'personnel'       => 'Annuaire Médecins & Infirmiers',
    'specialites'     => 'Spécialités Hospitalières',
];
$pageTitle = $titles[$tab];
$activeTab = $tab;

require __DIR__ . '/includes/hms_layout_top.php';

if ($tab === 'overview'):
    $rdvStats  = $conn->query("SELECT Statut, COUNT(*) AS nb FROM Rendez_Vous GROUP BY Statut")->fetch_all(MYSQLI_ASSOC);
    $specStats = $conn->query("SELECT s.Nom_Specialite, COUNT(r.ID_RDV) AS nb FROM Specialite s LEFT JOIN Medecin m ON s.ID_Specialite=m.FK_ID_Specialite LEFT JOIN Rendez_Vous r ON m.ID_Medecin=r.FK_ID_Medecin GROUP BY s.ID_Specialite")->fetch_all(MYSQLI_ASSOC);
    $lowMeds   = $conn->query("SELECT Nom, Quantite FROM Medicament WHERE Quantite <= 20")->fetch_all(MYSQLI_ASSOC);
?>
  <div class="stat-grid">
    <div class="stat-card"><div class="stat-label">Comptes soignants</div><div class="stat-value"><?= $counts['clinical_users'] ?></div><div class="stat-sub"><a href="?tab=users">Gérer Médecins &amp; Infirmiers &rarr;</a></div></div>
    <div class="stat-card"><div class="stat-label">Patients</div><div class="stat-value"><?= $counts['patients'] ?></div><div class="stat-sub">RDV en attente : <?= $counts['rdv_wait'] ?></div></div>
    <div class="stat-card"><div class="stat-label">Hospitalisations</div><div class="stat-value"><?= $counts['hosp_now'] ?></div><div class="stat-sub">Chambres actives</div></div>
    <div class="stat-card"><div class="stat-label">Recettes encaissées</div><div class="stat-value"><?= number_format($counts['rev_paid'], 0, ',', ' ') ?> DH</div><div class="stat-sub">Impayés : <?= number_format($counts['rev_unpaid'], 0, ',', ' ') ?> DH</div></div>
  </div>

  <?php if ($lowMeds): ?>
    <div class="alert alert-error" style="justify-content:space-between; flex-wrap:wrap;">
      <span><strong>Alerte Pharmacie :</strong> <?= count($lowMeds) ?> médicament(s) &le; 20 unités.</span>
      <a href="?tab=pharmacie" class="btn btn-sm btn-outline">Voir la pharmacie</a>
    </div>
  <?php endif; ?>

  <div class="chart-grid">
    <div class="panel chart-panel"><h3>Statuts des Rendez-Vous</h3><div class="chart-box"><canvas id="chartRdv"></canvas></div></div>
    <div class="panel chart-panel"><h3>Activité par Spécialité</h3><div class="chart-box"><canvas id="chartSpec"></canvas></div></div>
  </div>

  <script>
    new Chart(document.getElementById('chartRdv'), {
      type: 'doughnut',
      data: {
        labels: <?= json_encode(array_column($rdvStats, 'Statut')) ?>,
        datasets: [{ data: <?= json_encode(array_map('intval', array_column($rdvStats, 'nb'))) ?>, backgroundColor: ['#F59E0B','#2477C8','#16A6A1','#E11D48'] }]
      }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });
    new Chart(document.getElementById('chartSpec'), {
      type: 'bar',
      data: {
        labels: <?= json_encode(array_column($specStats, 'Nom_Specialite')) ?>,
        datasets: [{ label: 'RDV', data: <?= json_encode(array_map('intval', array_column($specStats, 'nb'))) ?>, backgroundColor: '#12345A', borderRadius: 8 }]
      }, options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
  </script>

<?php elseif ($tab === 'users'):
    $users = $conn->query(
        "SELECT u.ID_Utilisateur, u.Username, u.Email, u.Nom_Complet, u.Role, u.Statut, u.Must_Change_Password, u.Last_Login,
                m.Nom AS MNom, m.Prenom AS MPrenom, i.Nom AS INom, i.Prenom AS IPrenom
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
    <h3 style="margin-bottom:0.4rem;">Créer un Compte Médecin ou Infirmier</h3>
    <p class="cell-sub" style="margin-bottom:1rem;">
      Conformément à la politique de moindre privilège : un Administrateur crée uniquement des comptes <strong>Médecin</strong> ou <strong>Infirmier</strong> et ne choisit jamais leur mot de passe. Un lien dynamique d’activation à usage unique est généré automatiquement.
    </p>
    <form method="POST" action="actions/user_handler.php">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="create_user">
      <input type="hidden" name="redirect_tab" value="users">
      <input type="hidden" name="credential_mode" value="reset_link">
      <div class="form-grid">
        <div><label>Identifiant (Username) *</label><input name="username" required placeholder="inf.salma"></div>
        <div><label>Nom complet *</label><input name="nom_complet" required></div>
        <div><label>Email professionnel (@<?= e(HOSPITAL_EMAIL_DOMAIN) ?>)</label><input type="email" name="email" placeholder="prenom.nom@<?= e(HOSPITAL_EMAIL_DOMAIN) ?>"></div>
        <div>
          <label>Rôle autorisé *</label>
          <select name="role" id="admRoleSelect" required onchange="toggleClinicalLinkFields('admRoleSelect','admMedWrap','admInfWrap')">
            <option value="MEDECIN">Médecin</option>
            <option value="INFIRMIER">Infirmier / Infirmière</option>
          </select>
        </div>
        <div id="admMedWrap">
          <label>Profil Médecin associé *</label>
          <select name="fk_medecin">
            <option value="">-- Sélectionner un médecin --</option>
            <?php foreach ($freeMedecins as $fm): ?>
              <option value="<?= (int)$fm['ID_Medecin'] ?>">Dr. <?= e($fm['Prenom'].' '.$fm['Nom'].' ('.$fm['Nom_Specialite'].')') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div id="admInfWrap" style="display:none;">
          <label>Profil Infirmier associé *</label>
          <select name="fk_infirmier">
            <option value="">-- Sélectionner un infirmier --</option>
            <?php foreach ($freeInfirmiers as $fi): ?>
              <option value="<?= (int)$fi['ID_Infirmier'] ?>"><?= e($fi['Prenom'].' '.$fi['Nom'].' ('.$fi['Service'].')') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-sm" style="margin-top:1rem;">Créer &amp; générer le lien d’activation</button>
    </form>
  </div>

  <div class="table-toolbar">
    <h3>Utilisateurs Enregistrés</h3>
    <input type="search" placeholder="Filtrer..." oninput="filterTable(this,'tblAdminUsers')">
  </div>
  <div class="table-wrap">
    <table class="hms-table" id="tblAdminUsers">
      <thead><tr><th>Utilisateur</th><th>Rôle</th><th>Statut</th><th>Dernière connexion</th><th>Actions autorisées</th></tr></thead>
      <tbody>
        <?php foreach ($users as $u):
            $canManage = in_array($u['Role'], [ROLE_MEDECIN, ROLE_INFIRMIER], true);
        ?>
          <tr>
            <td><strong><?= e($u['Nom_Complet']) ?></strong><div class="cell-sub">@<?= e($u['Username']) ?></div></td>
            <td>
              <span class="role-chip role-<?= strtolower($u['Role']) ?>"><?= e(role_label($u['Role'])) ?></span>
              <?php if ($u['MNom']): ?><div class="cell-sub">Dr. <?= e($u['MPrenom'].' '.$u['MNom']) ?></div><?php endif; ?>
              <?php if ($u['INom']): ?><div class="cell-sub"><?= e($u['IPrenom'].' '.$u['INom']) ?></div><?php endif; ?>
            </td>
            <td>
              <span class="badge <?= $u['Statut']==='ACTIF'?'badge-success':($u['Statut']==='SUSPENDU'?'badge-danger':'badge-slate') ?>"><?= e($u['Statut']) ?></span>
              <?php if ((int)$u['Must_Change_Password']===1): ?><div class="cell-sub"><span class="badge badge-warning">Reset requis</span></div><?php endif; ?>
            </td>
            <td><?= e($u['Last_Login'] ?? 'Jamais') ?></td>
            <td>
              <?php if (!$canManage): ?>
                <span class="badge badge-slate">Réservé Super Admin</span>
              <?php else: ?>
                <div class="table-actions">
                  <form method="POST" action="actions/user_handler.php" class="inline-control">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="set_user_status">
                    <input type="hidden" name="redirect_tab" value="users">
                    <input type="hidden" name="user_id" value="<?= (int)$u['ID_Utilisateur'] ?>">
                    <select name="statut" class="ctrl-sm">
                      <option value="ACTIF" <?= $u['Statut']==='ACTIF'?'selected':'' ?>>ACTIF</option>
                      <option value="INACTIF" <?= $u['Statut']==='INACTIF'?'selected':'' ?>>INACTIF</option>
                    </select>
                    <button class="btn btn-sm btn-outline">OK</button>
                  </form>

                  <form method="POST" action="actions/user_handler.php" onsubmit="return confirm('Initier une demande de réinitialisation sécurisée (lien temporaire) et révoquer la session de <?= e($u['Username']) ?> ?');">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="initiate_password_reset">
                    <input type="hidden" name="redirect_tab" value="users">
                    <input type="hidden" name="user_id" value="<?= (int)$u['ID_Utilisateur'] ?>">
                    <button class="btn btn-sm btn-teal">Demander Reset MDP</button>
                  </form>

                  <form method="POST" action="actions/user_handler.php" onsubmit="return confirm('Révoquer toutes les sessions actives de <?= e($u['Username']) ?> ?');">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="revoke_sessions">
                    <input type="hidden" name="redirect_tab" value="users">
                    <input type="hidden" name="user_id" value="<?= (int)$u['ID_Utilisateur'] ?>">
                    <button class="btn btn-sm btn-danger-soft">Révoquer session</button>
                  </form>
                </div>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

<?php else:
    require __DIR__ . '/includes/hms_operational_tabs.php';
endif;

require __DIR__ . '/includes/hms_layout_bottom.php';
