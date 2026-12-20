<?php
// index.php — Portail Public KARDIà - CENTRE HOSPITALIER
require_once __DIR__ . '/config/auth.php';

$authUser = current_user($conn);
$prefillPatient = null;
$loggedPatId = !empty($_SESSION['patient_id']) ? (int)$_SESSION['patient_id'] : (($authUser && $authUser['Role'] === ROLE_PATIENT && !empty($authUser['FK_ID_Patient'])) ? (int)$authUser['FK_ID_Patient'] : 0);
if ($loggedPatId > 0) {
    $stP = $conn->prepare("SELECT * FROM Vue_Patients_Avec_Age WHERE ID_Patient = ?");
    $stP->bind_param("i", $loggedPatId);
    $stP->execute();
    $prefillPatient = $stP->get_result()->fetch_assoc();
}



$specialites = $conn->query(
    "SELECT s.ID_Specialite, s.Nom_Specialite, s.Description, COUNT(m.ID_Medecin) AS Nb_Medecins
     FROM Specialite s
     LEFT JOIN Medecin m ON s.ID_Specialite = m.FK_ID_Specialite AND m.Affectation = 'Active'
     GROUP BY s.ID_Specialite ORDER BY s.Nom_Specialite ASC"
)->fetch_all(MYSQLI_ASSOC);
  
$medecins = $conn->query(
    "SELECT m.ID_Medecin, m.Nom, m.Prenom, m.Email, m.Telephone, s.Nom_Specialite
     FROM Medecin m INNER JOIN Specialite s ON m.FK_ID_Specialite = s.ID_Specialite
     WHERE m.Affectation = 'Active' ORDER BY m.Nom ASC"
)->fetch_all(MYSQLI_ASSOC);

$totalNurses = (int)$conn->query("SELECT COUNT(*) c FROM Infirmier")->fetch_assoc()['c'];

// Avis publics approuvés avec consentement explicite
$publicReviews = [];
if (table_exists($conn, 'Patient_Review')) {
    $publicReviews = $conn->query(
        "SELECT r.Overall_Rating, r.Went_Well, r.Submitted_At, s.Nom_Specialite
         FROM Patient_Review r
         JOIN Specialite s ON r.FK_ID_Specialite = s.ID_Specialite
         WHERE r.Moderation_Status = 'APPROVED_PUBLIC' AND r.Public_Consent = 1
         ORDER BY r.Submitted_At DESC LIMIT 3"
    )->fetch_all(MYSQLI_ASSOC);
}

// Vérification rapide dossier (rétro-compatible POST Téléphone + Date de naissance)
$portalPatient = $portalDossier = null;
$portalRdvs = $portalPresc = $portalFactures = [];
$portalError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['portal_lookup'] ?? '') === '1') {
    verify_csrf();
    $tel = trim($_POST['portal_tel'] ?? '');
    $dob = trim($_POST['portal_dob'] ?? '');

    $stP = $conn->prepare("SELECT * FROM Vue_Patients_Avec_Age WHERE Telephone = ? AND Date_Naissance = ?");
    $stP->bind_param("ss", $tel, $dob);
    $stP->execute();
    $portalPatient = $stP->get_result()->fetch_assoc();

    if (!$portalPatient) {
        $portalError = "Aucun dossier ne correspond à cette combinaison téléphone + date de naissance.";
    } else {
        $pid = (int)$portalPatient['ID_Patient'];

        $st = $conn->prepare("SELECT * FROM Dossier_Medical WHERE FK_ID_Patient = ?");
        $st->bind_param("i", $pid); $st->execute();
        $portalDossier = $st->get_result()->fetch_assoc();

        $st = $conn->prepare(
            "SELECT r.Reference_Code, r.Date_Heure, r.Motif, r.Statut, m.Nom AS MedNom, s.Nom_Specialite
             FROM Rendez_Vous r
             JOIN Medecin m ON r.FK_ID_Medecin = m.ID_Medecin
             JOIN Specialite s ON m.FK_ID_Specialite = s.ID_Specialite
             WHERE r.FK_ID_Patient = ? ORDER BY r.Date_Heure DESC LIMIT 6"
        );
        $st->bind_param("i", $pid); $st->execute();
        $portalRdvs = $st->get_result()->fetch_all(MYSQLI_ASSOC);

        $st = $conn->prepare(
            "SELECT p.Date_Prescription, p.Posologie, p.Duree_Traitement, med.Nom AS MedName, med.Dosage
             FROM Prescription p
             JOIN Consultation c ON p.FK_ID_Consultation = c.ID_Consultation
             JOIN Rendez_Vous r ON c.FK_ID_RDV = r.ID_RDV
             JOIN Medicament med ON p.FK_ID_Medicament = med.ID_Medicament
             WHERE r.FK_ID_Patient = ? ORDER BY p.Date_Prescription DESC LIMIT 6"
        );
        $st->bind_param("i", $pid); $st->execute();
        $portalPresc = $st->get_result()->fetch_all(MYSQLI_ASSOC);

        $st = $conn->prepare("SELECT ID_Facture, Montant, Date_Facture, Mode_De_Paiement, Statut FROM Facture WHERE FK_ID_Patient = ? ORDER BY Date_Facture DESC LIMIT 6");
        $st->bind_param("i", $pid); $st->execute();
        $portalFactures = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e(HOSPITAL_NAME) ?> — Portail Patient &amp; Parcours de Soins</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Newsreader:ital,opsz,wght@0,6..72,500;0,6..72,600;1,6..72,500&family=Atkinson+Hyperlegible:wght@400;700&display=swap" rel="stylesheet">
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
<body>

  <?php $a11yCompact = false; require __DIR__ . '/includes/a11y_bar.php'; ?>

  <header class="site-header">
    <a href="index.php" class="brand">
      <span class="brand-mark">
       <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true">
         <path d="M12 2v9M7.5 6.5h9"/>
         <path d="M12 22C10 20 3 15.5 3 10C3 5 9 3 12 8C15 3 21 5 21 10C21 15.5 14 20 12 22Z"/>
       </svg>
      </span>
      <span style="line-height:1.12;">
        <span style="display:block; font-size:1.08rem;"><?= e(HOSPITAL_SHORT) ?></span>
        <span style="display:block; font-size:0.65rem; letter-spacing:0.12em; color:var(--muted); font-weight:700;">CENTRE HOSPITALIER</span>
      </span>
    </a>
    <nav class="site-nav" aria-label="Navigation principale">
      <a href="#specialites">Spécialités</a>
      <a href="#medecins">Médecins</a>
      <a href="patient/">Espace Patient</a>
      <a href="medecin/">Espace Médecin</a>
      <a href="infirmier/">Espace Infirmier</a>
      <?php if ($authUser): ?>
        <a href="<?= e(role_dashboard_url($authUser['Role'])) ?>" class="btn btn-outline btn-sm">Mon Tableau de bord</a>
      <?php else: ?>
        <a href="hms.php" class="btn btn-outline btn-sm">Connexion SIH / Patient</a>
      <?php endif; ?>
      <a href="#rendez-vous" class="btn btn-primary btn-sm">Prendre Rendez-vous</a>
    </nav>
  </header>

  <main id="main-content" tabindex="-1">
  <!-- HERO : Ancien canvas 3D remplacé par le Hub Clinique Care-Pathway (léger, rapide, WCAG, haute confiance) -->
  <section class="hero">
    <div class="hero-grid">
      <div>
        <span class="eyebrow"><?= e(HOSPITAL_NAME) ?> &bull; CNSS / CNOPS / Privée</span>
        <h1>L'excellence médicale, <em>orchestrée</em> autour de chaque patient.</h1>
        <p class="hero-lead">
          Trouvez votre spécialiste, consultez les créneaux réellement disponibles, transmettez vos examens en toute confidentialité et suivez votre parcours de soins en temps réel.
        </p>

        <div class="search-shell">
          <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
          <input type="text" id="globalSearch" placeholder="Rechercher un médecin ou une spécialité..." aria-label="Rechercher un médecin ou une spécialité" oninput="filterDirectory()" />
          <a href="#medecins" class="btn btn-primary btn-sm">Rechercher</a>
        </div>

        <div class="kpi-row">
          <div class="kpi-chip"><strong><?= count($specialites) ?></strong><span>Spécialités actives</span></div>
          <div class="kpi-chip"><strong><?= count($medecins) ?></strong><span>Médecins disponibles</span></div>
          <div class="kpi-chip"><strong><?= $totalNurses ?></strong><span>Infirmiers de soin</span></div>
        </div>
      </div>

      <!-- Hub Clinique Remplaçant la 3D -->
      <aside class="clinical-hub" aria-label="Accès rapides et continuité des soins">
        <div class="clinical-hub-bg" aria-hidden="true">
          <svg viewBox="0 0 420 420" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="340" cy="70" r="140" stroke="currentColor" stroke-opacity="0.09" stroke-width="1.5"/>
            <circle cx="340" cy="70" r="95" stroke="currentColor" stroke-opacity="0.12" stroke-width="1.5" stroke-dasharray="5 5"/>
            <path d="M24 345h75l22-48 28 84 26-62 18 26h205" stroke="currentColor" stroke-opacity="0.16" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </div>

        <div class="clinical-hub-head">
          <span class="badge badge-teal"><span class="pulse-dot" style="width:7px;height:7px;"></span> Accueil &amp; Triage Ouverts</span>
          <span class="cell-sub"><?= e(HOSPITAL_SHORT) ?> SIH</span>
        </div>

        <h2 class="clinical-hub-title">Parcours Patient Numérique</h2>
        <p class="cell-sub" style="margin-bottom:1.15rem;">Choisissez votre démarche pour une prise en charge rapide et sécurisée.</p>

        <div class="pathway-list">
          <a href="#rendez-vous" class="pathway-item">
            <div class="pathway-ico">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            </div>
            <div>
              <strong>Demander une Consultation</strong>
              <span>Questionnaire pré-consultation + créneaux réels + dépôt d'analyses</span>
            </div>
          </a>

          <a href="patient/" class="pathway-item">
            <div class="pathway-ico">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </div>
            <div>
              <strong>Accéder à l'Espace Patient</strong>
              <span>Suivi des RDV, ordonnances imprimables et documents médicaux privés</span>
            </div>
          </a>

          <a href="hms.php" class="pathway-item">
            <div class="pathway-ico">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </div>
            <div>
              <strong>Portail Personnel &amp; Soignants</strong>
              <span>Accès RBAC sécurisé : Médecins, Infirmiers &amp; Administration</span>
            </div>
          </a>
        </div>

        <div class="clinical-hub-emergency">
          <div>
            <div style="font-size:0.72rem; text-transform:uppercase; letter-spacing:0.08em; font-weight:700;">Urgences 24h/24 &bull; 7j/7</div>
            <div style="font-weight:700; font-size:0.95rem;"><?= e(HOSPITAL_PHONE) ?> &mdash; SAMU 141</div>
          </div>
          <span class="badge badge-danger">Priorité vitale</span>
        </div>
      </aside>
    </div>
  </section>

  <!-- Specialties -->
  <section id="specialites" class="pub-section">
    <div class="container">
      <div class="section-head reveal">
        <div>
          <span class="kicker">Pôles cliniques</span>
          <h2>Nos Spécialités Médicales</h2>
        </div>
        <p>Équipes médicales actives au sein de <?= e(HOSPITAL_NAME) ?> avec sélection directe des praticiens.</p>
      </div>
      <div class="grid-cards">
        <?php foreach ($specialites as $sp): ?>
          <article class="tilt-card spec-card reveal">
            <div class="tilt-glare"></div>
            <div class="spec-card-body">
              <span class="badge badge-teal" style="margin-bottom:0.8rem;"><?= (int)$sp['Nb_Medecins'] ?> médecin(s) actif(s)</span>
              <h3 class="spec-card-title"><?= e($sp['Nom_Specialite']) ?></h3>
              <p class="spec-card-desc"><?= e($sp['Description']) ?></p>
            </div>
            <div class="spec-card-foot">
              <button type="button" class="btn btn-outline btn-sm" onclick="filterBySpecialty('<?= e($sp['Nom_Specialite']) ?>')">Voir les médecins &rarr;</button>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Doctors Directory -->
  <section id="medecins" class="pub-section pub-surface-band">
    <div class="container">
      <div class="section-head reveal">
        <div>
          <span class="kicker">Corps médical</span>
          <h2>Annuaire des Praticiens</h2>
        </div>
        <p>Filtrez par spécialité et sélectionnez un médecin pour consulter ses créneaux disponibles.</p>
      </div>

      <div class="filter-pills-row">
        <button type="button" class="btn btn-outline btn-sm pill-btn active" onclick="filterBySpecialty('ALL', this)">Toutes</button>
        <?php foreach ($specialites as $sp): ?>
          <button type="button" class="btn btn-outline btn-sm pill-btn" onclick="filterBySpecialty('<?= e($sp['Nom_Specialite']) ?>', this)"><?= e($sp['Nom_Specialite']) ?></button>
        <?php endforeach; ?>
      </div>

      <div class="grid-cards" id="doctorGrid">
        <?php foreach ($medecins as $doc):
          $init = strtoupper(substr($doc['Prenom'], 0, 1) . substr($doc['Nom'], 0, 1));
        ?>
          <article class="tilt-card doc-card reveal"
                   data-name="<?= strtolower(e($doc['Prenom'].' '.$doc['Nom'].' '.$doc['Nom_Specialite'])) ?>"
                   data-spec="<?= e($doc['Nom_Specialite']) ?>">
            <div class="tilt-glare"></div>
            <div class="doc-card-head">
              <div class="doc-avatar" aria-hidden="true"><?= $init ?></div>
              <div class="doc-card-info">
                <h3 class="doc-name" title="Dr. <?= e($doc['Prenom'].' '.$doc['Nom']) ?>">Dr. <?= e($doc['Prenom'].' '.$doc['Nom']) ?></h3>
                <span class="badge badge-blue" title="<?= e($doc['Nom_Specialite']) ?>"><?= e($doc['Nom_Specialite']) ?></span>
              </div>
            </div>
            <div class="doc-meta">
              <div class="doc-meta-row"><span>Tél :</span> <strong><?= e($doc['Telephone']) ?></strong></div>
              <?php if ($doc['Email']): ?>
                <div class="doc-meta-row" title="<?= e($doc['Email']) ?>"><span>Email :</span> <?= e($doc['Email']) ?></div>
              <?php endif; ?>
            </div>
            <div class="doc-card-foot">
              <button type="button" class="btn btn-primary btn-sm" style="width:100%;" onclick="selectDoctor(<?= (int)$doc['ID_Medecin'] ?>)">Voir les disponibilités</button>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Patient Portal Section -->
  <section id="portail" class="pub-section portal-section">
    <div class="container">
      <div class="section-head reveal">
        <div>
          <span class="kicker" style="color:var(--portal-kicker, #5EEAD4);">Accès sécurisé</span>
          <h2>Espace Patient Personnel</h2>
        </div>
        <div style="display:flex; gap:0.6rem; flex-wrap:wrap;">
          <a href="patient/login.php" class="btn btn-teal btn-sm">Connexion Patient</a>
          <a href="patient/signup.php" class="btn btn-outline btn-sm">Créer un Compte Patient</a>
          <a href="medecin/login.php" class="btn btn-outline btn-sm">Espace Médecin</a>
          <a href="infirmier/login.php" class="btn btn-outline btn-sm">Espace Infirmier</a>
        </div>
      </div>

      <div class="portal-glass reveal">
        <p style="font-size:0.88rem; margin-bottom:1rem; opacity:0.88;">Consultation rapide ponctuelle (sans compte) via téléphone + date de naissance :</p>
        <form method="POST" action="#portail" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:0.85rem; max-width:780px; align-items:end;">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="portal_lookup" value="1">
          <div>
            <label for="portal_tel" style="color:#CBD5E1;">Téléphone enregistré</label>
            <input type="text" id="portal_tel" name="portal_tel" required placeholder="Ex: 0662000003" class="portal-input">
          </div>
          <div>
            <label for="portal_dob" style="color:#CBD5E1;">Date de naissance</label>
            <input type="date" id="portal_dob" name="portal_dob" required class="portal-input">
          </div>
          <button type="submit" class="btn btn-teal">Consulter mon dossier</button>
        </form>

        <?php if ($portalError): ?>
          <p style="margin-top:1.15rem; color:#FDA4AF; font-weight:600;"><?= e($portalError) ?></p>
        <?php elseif ($portalPatient): ?>
          <div class="portal-grid">
            <div class="portal-tile">
              <h4>Identité &amp; Assurance</h4>
              <p style="font-size:1.1rem; font-weight:700;"><?= e($portalPatient['Prenom'].' '.$portalPatient['Nom']) ?></p>
              <p style="color:#CBD5E1; font-size:0.88rem;"><?= (int)$portalPatient['Age'] ?> ans &bull; Sexe <?= e($portalPatient['Sexe']) ?></p>
              <p style="color:#CBD5E1; font-size:0.86rem; margin-top:0.35rem;">Assurance : <?= e($portalPatient['Type_Assurance'] ?? 'Aucune') ?></p>
            </div>
            <div class="portal-tile">
              <h4>Dossier Médical</h4>
              <?php if ($portalDossier): ?>
                <p>Groupe : <strong style="color:#FDA4AF;"><?= e($portalDossier['Groupe_Sanguin']) ?></strong></p>
                <p style="font-size:0.86rem; color:#CBD5E1;">Allergies : <?= e($portalDossier['Allergies']) ?></p>
                <p style="font-size:0.86rem; color:#CBD5E1;">Antécédents : <?= e($portalDossier['Antecedents']) ?></p>
              <?php else: ?><p style="color:#94A3B8;">Dossier non initialisé.</p><?php endif; ?>
            </div>
            <div class="portal-tile">
              <h4>Rendez-vous &amp; Ordonnances</h4>
              <?php foreach ($portalRdvs as $r): ?>
                <div style="font-size:0.84rem; margin-bottom:0.45rem; border-bottom:1px solid rgba(255,255,255,0.08); padding-bottom:0.35rem;">
                  <strong><?= e($r['Date_Heure']) ?></strong> &mdash; Dr. <?= e($r['MedNom']) ?> <span class="badge badge-teal"><?= e($r['Statut']) ?></span>
                </div>
              <?php endforeach; ?>
              <?php if ($portalPresc): ?>
                <div style="margin-top:0.7rem; font-size:0.8rem; color:#5EEAD4; font-weight:700;">PRESCRIPTIONS</div>
                <?php foreach ($portalPresc as $pr): ?>
                  <div style="font-size:0.82rem; color:#CBD5E1;"><?= e($pr['MedName'].' '.$pr['Dosage']) ?> — <?= e($pr['Posologie']) ?></div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
            <div class="portal-tile">
              <h4>Facturation</h4>
              <?php if (!$portalFactures): ?><p style="color:#94A3B8;">Aucune facture.</p><?php else: foreach ($portalFactures as $f): ?>
                <div style="font-size:0.85rem; margin-bottom:0.5rem;">
                  <strong>#<?= (int)$f['ID_Facture'] ?></strong> : <?= number_format((float)$f['Montant'], 2) ?> DH — <span class="badge <?= $f['Statut']==='PAYE'?'badge-success':'badge-warning' ?>"><?= e($f['Statut']) ?></span>
                </div>
              <?php endforeach; endif; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- Guided Appointment Booking Studio -->
  <section id="rendez-vous" class="pub-section">
    <div class="container">
      <div class="section-head reveal">
        <div>
          <span class="kicker">Parcours de réservation structuré</span>
          <h2>Prendre Rendez-vous en Ligne</h2>
        </div>
        <p>Indiquez vos symptômes, antécédents et documents utiles afin de permettre une évaluation médicale préparée.</p>
      </div>

      <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>"><?= e($flash['msg']) ?></div>
      <?php endif; ?>

      <?php $formSource = 'public'; require __DIR__ . '/includes/appointment_form.php'; ?>
    </div>
  </section>

  <?php if ($publicReviews): ?>
  <section class="pub-section pub-surface-band">
    <div class="container">
      <div class="section-head reveal">
        <div>
          <span class="kicker">Retours vérifiés après consultation</span>
          <h2>Témoignages Patients</h2>
        </div>
        <p>Avis publiés uniquement avec le consentement explicite des patients après une consultation achevée.</p>
      </div>
      <div class="grid-cards">
        <?php foreach ($publicReviews as $pr): ?>
          <article class="panel review-card reveal">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.65rem;">
              <span class="badge badge-blue"><?= e($pr['Nom_Specialite']) ?></span>
              <strong style="color:#D97706;"><?= str_repeat('★', (int)$pr['Overall_Rating']) . str_repeat('☆', 5 - (int)$pr['Overall_Rating']) ?></strong>
            </div>
            <p style="font-size:0.92rem; margin-bottom:0.65rem;">« <?= e($pr['Went_Well'] ?: 'Excellente prise en charge.') ?> »</p>
            <div class="cell-sub" style="margin-top:auto;">Consultation vérifiée &bull; <?= e(substr((string)$pr['Submitted_At'], 0, 10)) ?></div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>
  </main>

  <footer class="site-footer">
    &copy; <?= date('Y') ?> <?= e(HOSPITAL_NAME) ?> &mdash; <?= e(HOSPITAL_ADDRESS) ?> &bull;
    <a href="hms.php">Administration</a> &bull;
    <a href="medecin/">Espace Médecin</a> &bull;
    <a href="infirmier/">Espace Infirmier</a> &bull;
    <a href="patient/">Espace Patient</a> &bull;
    <a href="patient/signup.php">Inscription Patient</a>
  </footer>

  <?php require __DIR__ . '/includes/chatbot_widget.php'; ?>
  <script src="assets/js/hms.js"></script>
</body>
</html>
