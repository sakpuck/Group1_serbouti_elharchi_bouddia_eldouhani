<?php
// includes/hms_operational_tabs.php
// Rend les onglets opérationnels hospitaliers (patients, rdv, hospitalisation, factures, pharmacie, personnel, specialites, assignments)
// selon les permissions réelles de l'utilisateur ($user).

$allPatients    = $conn->query("SELECT * FROM Vue_Patients_Avec_Age ORDER BY ID_Patient DESC")->fetch_all(MYSQLI_ASSOC);
$allSpecialites = $conn->query("SELECT s.*, COUNT(m.ID_Medecin) AS Nb_Med FROM Specialite s LEFT JOIN Medecin m ON s.ID_Specialite=m.FK_ID_Specialite GROUP BY s.ID_Specialite ORDER BY s.Nom_Specialite")->fetch_all(MYSQLI_ASSOC);
$allMedecins    = $conn->query("SELECT m.*, s.Nom_Specialite FROM Medecin m JOIN Specialite s ON m.FK_ID_Specialite=s.ID_Specialite ORDER BY m.Nom")->fetch_all(MYSQLI_ASSOC);
$allInfirmiers  = $conn->query("SELECT * FROM Infirmier ORDER BY Nom")->fetch_all(MYSQLI_ASSOC);
$allMedicaments = $conn->query("SELECT * FROM Medicament ORDER BY Quantite ASC, Nom ASC")->fetch_all(MYSQLI_ASSOC);

if ($tab === 'patients'):
    $dossiersByPid = [];
    foreach ($conn->query("SELECT * FROM Dossier_Medical")->fetch_all(MYSQLI_ASSOC) as $dm) {
        $dossiersByPid[(int)$dm['FK_ID_Patient']] = $dm;
    }
    $canEditDossier = has_permission($user, 'hospital.view_clinique');
?>
  <div class="chart-grid <?= $canEditDossier ? 'split-60-40' : 'split-single' ?>">
    <div class="panel">
      <h3 style="margin-bottom:1rem;">Nouveau Patient</h3>
      <form method="POST" action="actions/hms_handler.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="add_patient">
        <input type="hidden" name="redirect_tab" value="patients">
        <div class="form-grid">
          <div><label>Nom *</label><input name="nom" required></div>
          <div><label>Prénom *</label><input name="prenom" required></div>
          <div><label>Sexe *</label><select name="sexe"><option value="F">F</option><option value="M">M</option></select></div>
          <div><label>Date Naissance *</label><input type="date" name="date_naissance" required></div>
          <div><label>Téléphone *</label><input name="telephone" required></div>
          <div><label>Email</label><input type="email" name="email" placeholder="patient@exemple.com"></div>
          <div><label>Adresse *</label><input name="adresse" required></div>
          <div><label>Assurance</label><select name="type_assurance"><option value="">Aucune</option><option>CNSS</option><option>CNOPS</option><option>PRIVEE</option><option>AUTRE</option></select></div>
          <div><label>N° Assurance</label><input name="numero_assurance"></div>
          <div><label>Travail</label><select name="type_travail"><option value="">--</option><option>FONCTIONNAIRE PUBLIC</option><option value="FONCTIONNAIRE D'ETAT">FONCTIONNAIRE D'ETAT</option><option>PRIVE</option><option>AUTRE</option></select></div>
        </div>
        <button class="btn btn-primary btn-sm" style="margin-top:1rem;">Créer le patient</button>
      </form>
    </div>

    <?php if ($canEditDossier): ?>
      <div class="panel">
        <h3 style="margin-bottom:1rem;">Initialiser / Mettre à jour un Dossier Médical (1:1)</h3>
        <form method="POST" action="actions/hms_handler.php">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="save_dossier">
          <input type="hidden" name="redirect_tab" value="patients">
          <div class="form-grid">
            <div>
              <label>Patient *</label>
              <select name="fk_patient" required>
                <?php foreach ($allPatients as $p): ?><option value="<?= (int)$p['ID_Patient'] ?>"><?= e($p['Nom'].' '.$p['Prenom']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div>
              <label>Groupe Sanguin *</label>
              <select name="groupe_sanguin" required>
                <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $g): ?><option><?= $g ?></option><?php endforeach; ?>
              </select>
            </div>
            <div><label>Antécédents</label><input name="antecedents" placeholder="AUCUN ANTECEDENT"></div>
            <div><label>Traitement</label><input name="traitement" placeholder="AUCUN TRAITEMENT"></div>
            <div><label>Allergies</label><input name="allergies" placeholder="AUCUNE ALLERGIE"></div>
          </div>
          <button class="btn btn-teal btn-sm" style="margin-top:1rem;">Enregistrer le dossier</button>
        </form>
      </div>
    
    <?php endif; ?>

  </div>

  <div class="table-toolbar">
    <h3>Registre des Patients (Vue_Patients_Avec_Age)</h3>
    <input type="search" placeholder="Filtrer par nom, téléphone, assurance..." oninput="filterTable(this,'tblPatients')">
  </div>
  <div class="table-wrap">
    <table class="hms-table" id="tblPatients">
      <thead><tr><th>Patient</th><th>Âge / Sexe</th><th>Téléphone</th><th>Assurance</th><th>Dossier Médical</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($allPatients as $p): $dm = $dossiersByPid[(int)$p['ID_Patient']] ?? null; ?>
          <tr>
            <td><strong><?= e($p['Nom'].' '.$p['Prenom']) ?></strong><div class="cell-sub"><?= e($p['Adresse']) ?></div></td>
            <td><?= (int)$p['Age'] ?> ans &bull; <?= e($p['Sexe']) ?></td>
            <td><?= e($p['Telephone']) ?></td>
            <td><span class="badge badge-blue"><?= e($p['Type_Assurance'] ?? 'Aucune') ?></span></td>
            <td>
              <?php if ($dm): ?>
                <span class="badge badge-danger"><?= e($dm['Groupe_Sanguin']) ?></span>
                <?php if ($canEditDossier): ?><div class="cell-sub">Allergies : <?= e($dm['Allergies']) ?></div><?php endif; ?>
              <?php else: ?><span class="badge badge-slate">Non créé</span><?php endif; ?>
            </td>
            <td>
              <form method="POST" action="actions/hms_handler.php" onsubmit="return confirm('Supprimer ce patient ?');">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete_patient">
                <input type="hidden" name="redirect_tab" value="patients">
                <input type="hidden" name="id" value="<?= (int)$p['ID_Patient'] ?>">
                <button class="btn btn-sm btn-danger-soft">Supprimer</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

<?php elseif ($tab === 'assignments'):
    $assignments = $conn->query(
        "SELECT pa.*, p.Nom AS PNom, p.Prenom AS PPrenom,
                m.Nom AS MNom, m.Prenom AS MPrenom,
                i.Nom AS INom, i.Prenom AS IPrenom, i.Service AS IService
         FROM Patient_Assignment pa
         JOIN Patient p ON pa.FK_ID_Patient = p.ID_Patient
         LEFT JOIN Medecin m ON pa.FK_ID_Medecin = m.ID_Medecin
         LEFT JOIN Infirmier i ON pa.FK_ID_Infirmier = i.ID_Infirmier
         ORDER BY pa.Assigned_At DESC"
    )->fetch_all(MYSQLI_ASSOC);
    $gardes = $conn->query(
        "SELECT g.*, i.Nom AS INom, i.Prenom AS IPrenom
         FROM Garde_Infirmier g
         JOIN Infirmier i ON g.FK_ID_Infirmier = i.ID_Infirmier
         ORDER BY g.Date_Garde DESC LIMIT 30"
    )->fetch_all(MYSQLI_ASSOC);
?>
  <div class="chart-grid">
    <div class="panel">
      <h3 style="margin-bottom:1rem;">Affecter un Patient à un Médecin / Infirmier</h3>
      <form method="POST" action="actions/user_handler.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="assign_patient">
        <input type="hidden" name="redirect_tab" value="assignments">
        <div class="form-grid">
          <div><label>Patient *</label><select name="fk_patient" required><?php foreach ($allPatients as $p): ?><option value="<?= (int)$p['ID_Patient'] ?>"><?= e($p['Nom'].' '.$p['Prenom']) ?></option><?php endforeach; ?></select></div>
          <div><label>Médecin référent</label><select name="fk_medecin"><option value="">-- Aucun --</option><?php foreach ($allMedecins as $m): ?><option value="<?= (int)$m['ID_Medecin'] ?>">Dr. <?= e($m['Prenom'].' '.$m['Nom'].' ('.$m['Nom_Specialite'].')') ?></option><?php endforeach; ?></select></div>
          <div><label>Infirmier assigné</label><select name="fk_infirmier"><option value="">-- Aucun --</option><?php foreach ($allInfirmiers as $inf): ?><option value="<?= (int)$inf['ID_Infirmier'] ?>"><?= e($inf['Prenom'].' '.$inf['Nom'].' ('.$inf['Service'].')') ?></option><?php endforeach; ?></select></div>
        </div>
        <div style="margin-top:0.85rem;"><label>Consignes de soin / Suivi</label><textarea name="instructions_soin" rows="2" placeholder="Surveillance glycémie, prise de tension toutes les 4h..."></textarea></div>
        <button class="btn btn-primary btn-sm" style="margin-top:1rem;">Enregistrer l’affectation</button>
      </form>
    </div>

    <div class="panel">
      <h3 style="margin-bottom:1rem;">Planifier une Garde Infirmière</h3>
      <form method="POST" action="actions/user_handler.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="add_garde">
        <input type="hidden" name="redirect_tab" value="assignments">
        <div class="form-grid">
          <div><label>Infirmier *</label><select name="fk_infirmier" required><?php foreach ($allInfirmiers as $inf): ?><option value="<?= (int)$inf['ID_Infirmier'] ?>"><?= e($inf['Prenom'].' '.$inf['Nom']) ?></option><?php endforeach; ?></select></div>
          <div><label>Service *</label><input name="service" required placeholder="Cardiologie, Urgences..."></div>
          <div><label>Date *</label><input type="date" name="date_garde" required value="<?= date('Y-m-d') ?>"></div>
          <div><label>Créneau *</label><select name="creneau"><option>MATIN (07h-15h)</option><option>SOIR (15h-23h)</option><option>NUIT (23h-07h)</option></select></div>
          <div><label>Notes</label><input name="notes" placeholder="Poste de garde..."></div>
        </div>
        <button class="btn btn-teal btn-sm" style="margin-top:1rem;">Planifier la garde</button>
      </form>
    </div>
  </div>

  <h3 style="margin-bottom:0.75rem;">Affectations Patients Actives &amp; Historique</h3>
  <div class="table-wrap" style="margin-bottom:1.5rem;">
    <table class="hms-table">
      <thead><tr><th>Patient</th><th>Médecin</th><th>Infirmier</th><th>Consignes</th><th>Statut</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($assignments as $a): ?>
          <tr>
            <td><strong><?= e($a['PPrenom'].' '.$a['PNom']) ?></strong></td>
            <td><?= $a['MNom'] ? 'Dr. '.e($a['MPrenom'].' '.$a['MNom']) : '—' ?></td>
            <td><?= $a['INom'] ? e($a['IPrenom'].' '.$a['INom'].' ('.$a['IService'].')') : '—' ?></td>
            <td><?= e($a['Instructions_Soin'] ?: '—') ?></td>
            <td><span class="badge <?= $a['Statut']==='ACTIF'?'badge-success':'badge-slate' ?>"><?= e($a['Statut']) ?></span></td>
            <td>
              <?php if ($a['Statut'] === 'ACTIF'): ?>
                <form method="POST" action="actions/user_handler.php">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="close_assignment">
                  <input type="hidden" name="redirect_tab" value="assignments">
                  <input type="hidden" name="assignment_id" value="<?= (int)$a['ID_Assignment'] ?>">
                  <button class="btn btn-sm btn-outline">Clôturer</button>
                </form>
              <?php else: ?>—<?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <h3 style="margin-bottom:0.75rem;">Planning des Gardes Infirmières</h3>
  <div class="table-wrap">
    <table class="hms-table">
      <thead><tr><th>Date</th><th>Créneau</th><th>Infirmier</th><th>Service</th><th>Notes</th></tr></thead>
      <tbody>
        <?php foreach ($gardes as $g): ?>
          <tr>
            <td><strong><?= e($g['Date_Garde']) ?></strong></td>
            <td><span class="badge badge-blue"><?= e($g['Creneau']) ?></span></td>
            <td><?= e($g['IPrenom'].' '.$g['INom']) ?></td>
            <td><?= e($g['Service']) ?></td>
            <td><?= e($g['Notes'] ?: '—') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

<?php elseif ($tab === 'rdv'):
    $fStatus = $_GET['f_status'] ?? '';
    $fPrio   = $_GET['f_priority'] ?? '';
    $fSpec   = (int)($_GET['f_spec'] ?? 0);
    $where   = ["1=1"];
    $types   = "";
    $params  = [];
    if (in_array($fStatus, ['EN ATTENTE','EN REVISION','ATTENTE DOCUMENTS','CONFIRME','REPROGRAMMATION','ACHEVE','ANNULE','REFUSE'], true)) {
        $where[] = "r.Statut = ?"; $types .= "s"; $params[] = $fStatus;
    }
    if (in_array($fPrio, ['URGENCE','URGENT','ELEVEE','NORMALE','ROUTINE'], true)) {
        $where[] = "r.Clinical_Priority = ?"; $types .= "s"; $params[] = $fPrio;
    }
    if ($fSpec > 0) {
        $where[] = "s.ID_Specialite = ?"; $types .= "i"; $params[] = $fSpec;
    }
    $sqlR = "SELECT r.*, p.Nom AS PNom, p.Prenom AS PPrenom, m.Nom AS MNom, m.Prenom AS MPrenom, s.Nom_Specialite
             FROM Rendez_Vous r
             JOIN Patient p ON r.FK_ID_Patient=p.ID_Patient
             JOIN Medecin m ON r.FK_ID_Medecin=m.ID_Medecin
             JOIN Specialite s ON m.FK_ID_Specialite=s.ID_Specialite
             WHERE " . implode(' AND ', $where) . "
             ORDER BY r.Date_Heure DESC LIMIT 120";
    $stR = $conn->prepare($sqlR);
    if ($types !== '') $stR->bind_param($types, ...$params);
    $stR->execute();
    $rdvs = $stR->get_result()->fetch_all(MYSQLI_ASSOC);
?>
  <div class="panel" style="margin-bottom:1.25rem;">
    <h3 style="margin-bottom:1rem;">Planifier un Rendez-Vous</h3>
    <form method="POST" action="actions/hms_handler.php">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="add_rdv"><input type="hidden" name="redirect_tab" value="rdv">
      <div class="form-grid">
        <div><label>Patient *</label><select name="fk_patient" required><?php foreach ($allPatients as $p): ?><option value="<?= (int)$p['ID_Patient'] ?>"><?= e($p['Nom'].' '.$p['Prenom']) ?></option><?php endforeach; ?></select></div>
        <div><label>Médecin *</label><select name="fk_medecin" required><?php foreach ($allMedecins as $m): if ($m['Affectation']==='Active'): ?><option value="<?= (int)$m['ID_Medecin'] ?>">Dr. <?= e($m['Nom'].' — '.$m['Nom_Specialite']) ?></option><?php endif; endforeach; ?></select></div>
        <div><label>Date &amp; Heure *</label><input type="datetime-local" name="date_heure" required></div>
        <div><label>Motif</label><input name="motif" placeholder="Consultation..."></div>
      </div>
      <button class="btn btn-primary btn-sm" style="margin-top:1rem;">Ajouter le rendez-vous</button>
    </form>
  </div>

  <div class="panel" style="margin-bottom:1.25rem;">
    <form method="GET" class="filter-bar">
      <input type="hidden" name="tab" value="rdv">
      <div>
        <label>Spécialité</label>
        <select name="f_spec">
          <option value="0">Toutes</option>
          <?php foreach ($allSpecialites as $sp): ?><option value="<?= (int)$sp['ID_Specialite'] ?>" <?= $fSpec===(int)$sp['ID_Specialite']?'selected':'' ?>><?= e($sp['Nom_Specialite']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div>
        <label>Priorité clinique</label>
        <select name="f_priority">
          <option value="">Toutes</option>
          <?php foreach (['URGENCE','URGENT','ELEVEE','NORMALE','ROUTINE'] as $po): ?><option <?= $fPrio===$po?'selected':'' ?>><?= $po ?></option><?php endforeach; ?>
        </select>
      </div>
      <div>
        <label>Statut</label>
        <select name="f_status">
          <option value="">Tous</option>
          <?php foreach (['EN ATTENTE','EN REVISION','ATTENTE DOCUMENTS','CONFIRME','REPROGRAMMATION','ACHEVE','ANNULE','REFUSE'] as $so): ?><option <?= $fStatus===$so?'selected':'' ?>><?= $so ?></option><?php endforeach; ?>
        </select>
      </div>
      <button class="btn btn-primary btn-sm">Filtrer</button>
      <a href="?tab=rdv" class="btn btn-outline btn-sm">Réinitialiser</a>
    </form>
  </div>

  <div class="table-wrap">
    <table class="hms-table">
      <thead><tr><th>Réf. &amp; Date</th><th>Patient</th><th>Médecin</th><th>Priorité &amp; Statut</th><th>Action (avec Email Auto)</th></tr></thead>
      <tbody>
        <?php foreach ($rdvs as $r): ?>
          <tr>
            <td><code><?= e($r['Reference_Code'] ?? ('#'.$r['ID_RDV'])) ?></code><div><strong><?= e($r['Date_Heure']) ?></strong></div></td>
            <td><?= e($r['PPrenom'].' '.$r['PNom']) ?><div class="cell-sub"><?= e($r['Motif']) ?></div></td>
            <td>Dr. <?= e($r['MPrenom'].' '.$r['MNom']) ?><div class="cell-sub"><?= e($r['Nom_Specialite']) ?></div></td>
            <td>
              <span class="badge <?= priority_badge_class($r['Clinical_Priority'] ?? 'NORMALE') ?>"><?= e($r['Clinical_Priority'] ?? 'NORMALE') ?></span>
              <span class="badge <?= rdv_status_badge_class($r['Statut']) ?>"><?= e($r['Statut']) ?></span>
            </td>
            <td>
              <form method="POST" action="actions/hms_handler.php" class="table-actions">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="update_rdv_statut"><input type="hidden" name="redirect_tab" value="rdv">
                <input type="hidden" name="id" value="<?= (int)$r['ID_RDV'] ?>">
                <select name="statut" class="ctrl-sm">
                  <?php foreach (['EN ATTENTE','EN REVISION','ATTENTE DOCUMENTS','CONFIRME','REPROGRAMMATION','ACHEVE','ANNULE','REFUSE'] as $stOpt): ?>
                    <option <?= $r['Statut']===$stOpt?'selected':'' ?>><?= $stOpt ?></option>
                  <?php endforeach; ?>
                </select>
                <input type="datetime-local" name="proposed_date_heure" class="ctrl-sm" title="Si REPROGRAMMATION">
                <button class="btn btn-sm btn-outline">OK</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

<?php elseif ($tab === 'hospitalisation'):
    $hosps = $conn->query("SELECT h.*, p.Nom AS PNom, p.Prenom AS PPrenom FROM Hospitalisation h JOIN Patient p ON h.FK_ID_Patient=p.ID_Patient ORDER BY h.Date_Admission DESC")->fetch_all(MYSQLI_ASSOC);
    $consultList = $conn->query("SELECT c.ID_Consultation, p.Nom FROM Consultation c JOIN Rendez_Vous r ON c.FK_ID_RDV=r.ID_RDV JOIN Patient p ON r.FK_ID_Patient=p.ID_Patient ORDER BY c.ID_Consultation DESC")->fetch_all(MYSQLI_ASSOC);
?>
  <div class="panel" style="margin-bottom:1.5rem;">
    <h3 style="margin-bottom:1rem;">Admission Hospitalière</h3>
    <form method="POST" action="actions/hms_handler.php">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="add_hospitalisation"><input type="hidden" name="redirect_tab" value="hospitalisation">
      <div class="form-grid">
        <div><label>Patient *</label><select name="fk_patient" required><?php foreach ($allPatients as $p): ?><option value="<?= (int)$p['ID_Patient'] ?>"><?= e($p['Nom'].' '.$p['Prenom']) ?></option><?php endforeach; ?></select></div>
        <div><label>Chambre (1–2000) *</label><input type="number" name="numero_chambre" min="1" max="2000" required></div>
        <div><label>Paiement *</label><select name="type_de_paiement"><option>ASSURANCE</option><option>ESPECE</option><option>BANQUE</option><option>CHEQUE</option></select></div>
        <div><label>Consultation liée (opt.)</label><select name="fk_consultation"><option value="">Aucune</option><?php foreach ($consultList as $cl): ?><option value="<?= (int)$cl['ID_Consultation'] ?>">#<?= (int)$cl['ID_Consultation'] ?> (<?= e($cl['Nom']) ?>)</option><?php endforeach; ?></select></div>
        <div><label>Motif *</label><input name="motif" required></div>
      </div>
      <button class="btn btn-primary btn-sm" style="margin-top:1rem;">Admettre le patient</button>
    </form>
  </div>

  <div class="table-wrap">
    <table class="hms-table">
      <thead><tr><th>Chambre</th><th>Patient</th><th>Admission</th><th>Sortie</th><th>Paiement</th><th>Statut</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($hosps as $h): ?>
          <tr>
            <td><strong>Ch. <?= (int)$h['Numero_Chambre'] ?></strong></td>
            <td><?= e($h['PPrenom'].' '.$h['PNom']) ?><div class="cell-sub"><?= e($h['Motif']) ?></div></td>
            <td><?= e($h['Date_Admission']) ?></td>
            <td><?= e($h['Date_Sortie'] ?? '—') ?></td>
            <td><?= e($h['Type_De_Paiement']) ?></td>
            <td><span class="badge <?= $h['Statut']==='EN COURS'?'badge-warning':'badge-success' ?>"><?= e($h['Statut']) ?></span></td>
            <td>
              <?php if ($h['Statut']==='EN COURS'): ?>
                <form method="POST" action="actions/hms_handler.php">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="discharge_hospitalisation"><input type="hidden" name="redirect_tab" value="hospitalisation">
                  <input type="hidden" name="id" value="<?= (int)$h['ID_Hospitalisation'] ?>">
                  <button class="btn btn-sm btn-teal">Valider sortie</button>
                </form>
              <?php else: ?>—<?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

<?php elseif ($tab === 'factures'):
    $factures = $conn->query("SELECT f.*, p.Nom AS PNom, p.Prenom AS PPrenom, p.Type_Assurance FROM Facture f JOIN Patient p ON f.FK_ID_Patient=p.ID_Patient ORDER BY f.Date_Facture DESC")->fetch_all(MYSQLI_ASSOC);
    $unbilledHosps = $conn->query("SELECT h.ID_Hospitalisation, h.Numero_Chambre, p.Nom FROM Hospitalisation h LEFT JOIN Facture f ON h.ID_Hospitalisation=f.FK_ID_Hospitalisation JOIN Patient p ON h.FK_ID_Patient=p.ID_Patient WHERE f.ID_Facture IS NULL")->fetch_all(MYSQLI_ASSOC);
?>
  <div class="panel" style="margin-bottom:1.5rem;">
    <h3 style="margin-bottom:1rem;">Émettre une Facture</h3>
    <form method="POST" action="actions/hms_handler.php">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="add_facture"><input type="hidden" name="redirect_tab" value="factures">
      <div class="form-grid">
        <div><label>Patient *</label><select name="fk_patient" required><?php foreach ($allPatients as $p): ?><option value="<?= (int)$p['ID_Patient'] ?>"><?= e($p['Nom'].' '.$p['Prenom']) ?></option><?php endforeach; ?></select></div>
        <div><label>Montant (DH) *</label><input type="number" step="0.01" min="0" name="montant" required></div>
        <div><label>Mode de paiement *</label><select name="mode_de_paiement"><option>ESPECE</option><option>BANQUE</option><option>CHEQUE</option><option>ASSURANCE</option></select></div>
        <div><label>Statut *</label><select name="statut"><option>NON PAYE</option><option>PAYE</option></select></div>
        <div><label>Hospitalisation (opt., unique)</label><select name="fk_hospitalisation"><option value="">Aucune</option><?php foreach ($unbilledHosps as $uh): ?><option value="<?= (int)$uh['ID_Hospitalisation'] ?>">#<?= (int)$uh['ID_Hospitalisation'] ?> — Ch. <?= (int)$uh['Numero_Chambre'] ?> (<?= e($uh['Nom']) ?>)</option><?php endforeach; ?></select></div>
      </div>
      <button class="btn btn-primary btn-sm" style="margin-top:1rem;">Créer la facture</button>
    </form>
  </div>

  <div class="table-wrap">
    <table class="hms-table">
      <thead><tr><th>Facture</th><th>Date</th><th>Patient</th><th>Montant</th><th>Mode</th><th>Statut</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($factures as $f): ?>
          <tr>
            <td><strong>#<?= (int)$f['ID_Facture'] ?></strong></td>
            <td><?= e($f['Date_Facture']) ?></td>
            <td><?= e($f['PPrenom'].' '.$f['PNom']) ?></td>
            <td><strong><?= number_format((float)$f['Montant'], 2) ?> DH</strong></td>
            <td><?= e($f['Mode_De_Paiement']) ?></td>
            <td><span class="badge <?= $f['Statut']==='PAYE'?'badge-success':'badge-danger' ?>"><?= e($f['Statut']) ?></span></td>
            <td><div class="table-actions">
              <form method="POST" action="actions/hms_handler.php">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="toggle_facture"><input type="hidden" name="redirect_tab" value="factures">
                <input type="hidden" name="id" value="<?= (int)$f['ID_Facture'] ?>">
                <button class="btn btn-sm btn-outline"><?= $f['Statut']==='PAYE'?'Marquer impayée':'Encaisser' ?></button>
              </form>
              <button class="btn btn-sm btn-teal" onclick='openInvoicePrint(<?= json_encode([
                "id"=>$f["ID_Facture"],"date"=>$f["Date_Facture"],"patient"=>$f["PPrenom"]." ".$f["PNom"],
                "assurance"=>$f["Type_Assurance"],"mode"=>$f["Mode_De_Paiement"],"hosp"=>$f["FK_ID_Hospitalisation"],
                "montant"=>$f["Montant"],"statut"=>$f["Statut"]
              ]) ?>)'>Imprimer</button></div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="modal-backdrop" id="invoiceModal">
    <div class="modal-card" id="printInvoiceArea">
      <div style="display:flex; justify-content:space-between; border-bottom:2px solid var(--navy); padding-bottom:1rem; margin-bottom:1.25rem;">
        <div><h2><?= e(HOSPITAL_NAME) ?></h2><div class="cell-sub">Facture Officielle Hospitalière</div></div>
        <div style="text-align:right;"><strong id="invId"></strong><div id="invDate" class="cell-sub"></div></div>
      </div>
      <p><strong>Patient :</strong> <span id="invPatient"></span></p>
      <p><strong>Couverture :</strong> <span id="invAssurance"></span></p>
      <p><strong>Prestation :</strong> <span id="invHosp"></span></p>
      <p><strong>Mode de règlement :</strong> <span id="invMode"></span></p>
      <div style="margin:1.5rem 0; padding:1rem; background:var(--bg); border-radius:12px; display:flex; justify-content:space-between; align-items:center;">
        <span><strong>TOTAL NET À PAYER</strong> (<span id="invStatut"></span>)</span>
        <strong id="invMontant" style="font-size:1.5rem;"></strong>
      </div>
      <div class="no-print" style="display:flex; gap:0.65rem; justify-content:flex-end;">
        <button class="btn btn-outline btn-sm" onclick="closeModal('invoiceModal')">Fermer</button>
        <button class="btn btn-primary btn-sm" onclick="window.print()">Imprimer / PDF</button>
      </div>
    </div>
  </div>

<?php elseif ($tab === 'pharmacie'): ?>
  <div class="panel" style="margin-bottom:1.5rem;">
    <h3 style="margin-bottom:1rem;">Référencer un Médicament</h3>
    <form method="POST" action="actions/hms_handler.php">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="add_medicament"><input type="hidden" name="redirect_tab" value="pharmacie">
      <div class="form-grid">
        <div><label>Nom *</label><input name="nom" required></div>
        <div><label>Dosage *</label><input name="dosage" required placeholder="500 mg"></div>
        <div><label>Forme</label><input name="forme" placeholder="Comprimé, Sirop..."></div>
        <div><label>Prix (DH) *</label><input type="number" step="0.01" min="0" name="prix" required></div>
        <div><label>Quantité *</label><input type="number" min="0" name="quantite" required></div>
        <div><label>Description</label><input name="description"></div>
      </div>
      <button class="btn btn-primary btn-sm" style="margin-top:1rem;">Ajouter au stock</button>
    </form>
  </div>
  <div class="table-wrap">
    <table class="hms-table">
      <thead><tr><th>Médicament</th><th>Forme</th><th>Prix</th><th>Stock</th><th>Ajuster Stock</th></tr></thead>
      <tbody>
        <?php foreach ($allMedicaments as $m): ?>
          <tr>
            <td><strong><?= e($m['Nom']) ?></strong> (<?= e($m['Dosage']) ?>)<div class="cell-sub"><?= e($m['Description']) ?></div></td>
            <td><?= e($m['Forme']) ?></td>
            <td><?= number_format((float)$m['Prix'], 2) ?> DH</td>
            <td><span class="badge <?= (int)$m['Quantite']<=20?'badge-danger':'badge-success' ?>"><?= (int)$m['Quantite'] ?> unités</span></td>
            <td>
              <form method="POST" action="actions/hms_handler.php" class="inline-control">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="update_stock"><input type="hidden" name="redirect_tab" value="pharmacie">
                <input type="hidden" name="id" value="<?= (int)$m['ID_Medicament'] ?>">
                <input type="number" name="quantite" min="0" value="<?= (int)$m['Quantite'] ?>" class="ctrl-sm" style="width:78px !important;">
                <button class="btn btn-sm btn-outline">MAJ</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

<?php elseif ($tab === 'personnel'): ?>
  <div class="chart-grid">
    <div class="panel">
      <h3 style="margin-bottom:1rem;">Ajouter un Médecin</h3>
      <form method="POST" action="actions/hms_handler.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="add_medecin"><input type="hidden" name="redirect_tab" value="personnel">
        <div class="form-grid">
          <div><label>Nom *</label><input name="nom" required></div>
          <div><label>Prénom *</label><input name="prenom" required></div>
          <div><label>Téléphone *</label><input name="telephone" required></div>
          <div><label>Email professionnel (@<?= e(HOSPITAL_EMAIL_DOMAIN) ?>)</label><input type="email" name="email" placeholder="dr.nom@<?= e(HOSPITAL_EMAIL_DOMAIN) ?>"></div>
          <div><label>Spécialité *</label><select name="fk_specialite" required><?php foreach ($allSpecialites as $sp): ?><option value="<?= (int)$sp['ID_Specialite'] ?>"><?= e($sp['Nom_Specialite']) ?></option><?php endforeach; ?></select></div>
          <div><label>Affectation</label><select name="affectation"><option>Active</option><option>Non Active</option></select></div>
        </div>
        <button class="btn btn-primary btn-sm" style="margin-top:1rem;">Enregistrer</button>
      </form>
    </div>

    <div class="panel">
      <h3 style="margin-bottom:1rem;">Ajouter un Infirmier</h3>
      <form method="POST" action="actions/hms_handler.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="add_infirmier"><input type="hidden" name="redirect_tab" value="personnel">
        <div class="form-grid">
          <div><label>Nom *</label><input name="nom" required></div>
          <div><label>Prénom *</label><input name="prenom" required></div>
          <div><label>Service *</label><input name="service" required placeholder="Cardiologie, Pédiatrie..."></div>
          <div><label>Téléphone</label><input name="telephone"></div>
          <div><label>Statut</label><select name="statut"><option>NON ASSIGNE</option><option>ASSIGNE</option></select></div>
        </div>
        <button class="btn btn-teal btn-sm" style="margin-top:1rem;">Enregistrer</button>
      </form>
    </div>
  </div>

  <h3 style="margin-bottom:0.75rem;">Médecins</h3>
  <div class="table-wrap" style="margin-bottom:1.5rem;">
    <table class="hms-table">
      <thead><tr><th>Médecin</th><th>Spécialité</th><th>Contact</th><th>Affectation</th><th>Action</th></tr></thead>
      <tbody><?php foreach ($allMedecins as $m): ?><tr><td><strong>Dr. <?= e($m['Prenom'].' '.$m['Nom']) ?></strong></td><td><?= e($m['Nom_Specialite']) ?></td><td><?= e($m['Telephone']) ?> / <?= e($m['Email'] ?? '—') ?></td><td><span class="badge <?= $m['Affectation']==='Active'?'badge-success':'badge-slate' ?>"><?= e($m['Affectation']) ?></span></td><td><form method="POST" action="actions/hms_handler.php"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle_medecin"><input type="hidden" name="redirect_tab" value="personnel"><input type="hidden" name="id" value="<?= (int)$m['ID_Medecin'] ?>"><button class="btn btn-sm btn-outline">Basculer</button></form></td></tr><?php endforeach; ?></tbody>
    </table>
  </div>

  <h3 style="margin-bottom:0.75rem;">Infirmiers</h3>
  <div class="table-wrap">
    <table class="hms-table">
      <thead><tr><th>Infirmier</th><th>Service</th><th>Téléphone</th><th>Statut</th><th>Action</th></tr></thead>
      <tbody><?php foreach ($allInfirmiers as $i): ?><tr><td><strong><?= e($i['Prenom'].' '.$i['Nom']) ?></strong></td><td><?= e($i['Service']) ?></td><td><?= e($i['Telephone'] ?? '—') ?></td><td><span class="badge <?= $i['Statut']==='ASSIGNE'?'badge-teal':'badge-slate' ?>"><?= e($i['Statut']) ?></span></td><td><form method="POST" action="actions/hms_handler.php"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle_infirmier"><input type="hidden" name="redirect_tab" value="personnel"><input type="hidden" name="id" value="<?= (int)$i['ID_Infirmier'] ?>"><button class="btn btn-sm btn-outline">Basculer</button></form></td></tr><?php endforeach; ?></tbody>
    </table>
  </div>

<?php elseif ($tab === 'specialites'): ?>
  <div class="panel" style="margin-bottom:1.5rem;">
    <h3 style="margin-bottom:1rem;">Nouvelle Spécialité</h3>
    <form method="POST" action="actions/hms_handler.php">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="add_specialite"><input type="hidden" name="redirect_tab" value="specialites">
      <div class="form-grid">
        <div><label>Nom Spécialité *</label><input name="nom_specialite" required></div>
        <div><label>Description</label><input name="description" placeholder="Description clinique..."></div>
      </div>
      <button class="btn btn-primary btn-sm" style="margin-top:1rem;">Ajouter</button>
    </form>
  </div>
  <div class="table-wrap">
    <table class="hms-table">
      <thead><tr><th>Spécialité</th><th>Description</th><th>Médecins</th><th>Action</th></tr></thead>
      <tbody><?php foreach ($allSpecialites as $sp): ?><tr><td><strong><?= e($sp['Nom_Specialite']) ?></strong></td><td><?= e($sp['Description']) ?></td><td><span class="badge badge-blue"><?= (int)$sp['Nb_Med'] ?></span></td><td><form method="POST" action="actions/hms_handler.php" onsubmit="return confirm('Supprimer cette spécialité ?');"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_specialite"><input type="hidden" name="redirect_tab" value="specialites"><input type="hidden" name="id" value="<?= (int)$sp['ID_Specialite'] ?>"><button class="btn btn-sm btn-danger-soft">Supprimer</button></form></td></tr><?php endforeach; ?></tbody>
    </table>
  </div>

<?php elseif ($tab === 'emails'):
    $logs = table_exists($conn, 'Email_Notification_Log')
        ? $conn->query("SELECT * FROM Email_Notification_Log ORDER BY ID_Log DESC LIMIT 80")->fetch_all(MYSQLI_ASSOC)
        : [];
    $smtpActive = env_val('SMTP_ENABLED', '0') === '1';
?>
  <div class="panel" style="margin-bottom:1.5rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>
      <h3>File d’Envoi &amp; Automatisation des Emails</h3>
      <div class="cell-sub">
        Statut SMTP : <span class="badge <?= $smtpActive ? 'badge-success' : 'badge-warning' ?>"><?= $smtpActive ? 'ACTIF (' . e(env_val('SMTP_HOST')) . ')' : 'MODE FILE LOCALE (Configurez SMTP dans .env)' ?></span>
        &bull; Expéditeur : <code><?= e(env_val('MAIL_FROM_EMAIL', 'no-reply@' . HOSPITAL_EMAIL_DOMAIN)) ?></code>
      </div>
    </div>
    <?php if (has_permission($user, 'cron.run')): ?>
      <form method="POST" action="actions/hms_handler.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="run_cron_manual">
        <input type="hidden" name="redirect_tab" value="emails">
        <button class="btn btn-primary btn-sm">Exécuter les tâches (Rappels 48h/24h &amp; Avis)</button>
      </form>
    <?php endif; ?>
  </div>

  <div class="table-wrap">
    <table class="hms-table">
      <thead><tr><th>#</th><th>Type</th><th>Destinataire</th><th>Objet</th><th>Statut</th><th>Planifié / Envoyé</th><th>Action</th></tr></thead>
      <tbody>
        <?php if (!$logs): ?>
          <tr><td colspan="7" class="cell-sub">Aucune notification email enregistrée pour le moment.</td></tr>
        <?php else: foreach ($logs as $lg): ?>
          <tr>
            <td>#<?= (int)$lg['ID_Log'] ?></td>
            <td><code><?= e($lg['Notification_Type']) ?></code></td>
            <td><?= e($lg['Recipient_Email']) ?></td>
            <td><strong><?= e($lg['Subject']) ?></strong><?php if ($lg['Failure_Reason']): ?><div class="cell-sub" style="color:var(--danger);"><?= e($lg['Failure_Reason']) ?></div><?php endif; ?></td>
            <td>
              <span class="badge <?= in_array($lg['Status'], ['ACCEPTED_BY_PROVIDER','DELIVERED'], true)?'badge-success':($lg['Status']==='QUEUED'?'badge-warning':'badge-danger') ?>"><?= e($lg['Status']) ?></span>
              <div class="cell-sub">Essais : <?= (int)$lg['Retry_Count'] ?></div>
            </td>
            <td><div><?= e($lg['Scheduled_For']) ?></div><div class="cell-sub"><?= e($lg['Sent_At'] ?? '—') ?></div></td>
            <td>
              <?php if (in_array($lg['Status'], ['QUEUED', 'FAILED'], true)): ?>
                <form method="POST" action="actions/hms_handler.php">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="retry_email">
                  <input type="hidden" name="redirect_tab" value="emails">
                  <input type="hidden" name="id_log" value="<?= (int)$lg['ID_Log'] ?>">
                  <button class="btn btn-sm btn-outline">Relancer</button>
                </form>
              <?php else: ?>—<?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

<?php elseif ($tab === 'reviews'):
    $fSpecR = (int)($_GET['f_spec'] ?? 0);
    $fRatR  = (int)($_GET['f_rating'] ?? 0);
    $fModR  = $_GET['f_mod'] ?? '';
    $reviews = [];
    $summary = ['total' => 0, 'avg' => 0, 'rec_yes' => 0];
    $dist    = [5=>0, 4=>0, 3=>0, 2=>0, 1=>0];
    $deptAvg = [];

    if (table_exists($conn, 'Patient_Review')) {
        $where = ["pr.Moderation_Status <> 'PENDING_SUBMISSION'"];
        $types = ""; $params = [];
        if ($fSpecR > 0) { $where[] = "pr.FK_ID_Specialite = ?"; $types .= "i"; $params[] = $fSpecR; }
        if ($fRatR >= 1 && $fRatR <= 5) { $where[] = "pr.Overall_Rating = ?"; $types .= "i"; $params[] = $fRatR; }
        if (in_array($fModR, ['SUBMITTED','APPROVED_PUBLIC','HIDDEN'], true)) { $where[] = "pr.Moderation_Status = ?"; $types .= "s"; $params[] = $fModR; }

        $st = $conn->prepare(
            "SELECT pr.*, r.Reference_Code, s.Nom_Specialite, m.Nom AS MNom, m.Prenom AS MPrenom
             FROM Patient_Review pr
             JOIN Rendez_Vous r ON pr.FK_ID_RDV = r.ID_RDV
             JOIN Specialite s ON pr.FK_ID_Specialite = s.ID_Specialite
             JOIN Medecin m ON pr.FK_ID_Medecin = m.ID_Medecin
             WHERE " . implode(' AND ', $where) . "
             ORDER BY pr.Submitted_At DESC"
        );
        if ($types !== '') $st->bind_param($types, ...$params);
        $st->execute();
        $reviews = $st->get_result()->fetch_all(MYSQLI_ASSOC);

        $allSub = $conn->query("SELECT Overall_Rating, Would_Recommend FROM Patient_Review WHERE Moderation_Status <> 'PENDING_SUBMISSION'")->fetch_all(MYSQLI_ASSOC);
        $summary['total'] = count($allSub);
        if ($summary['total'] > 0) {
            $sum = 0;
            foreach ($allSub as $a) {
                $rVal = (int)$a['Overall_Rating'];
                $sum += $rVal;
                if (isset($dist[$rVal])) $dist[$rVal]++;
                if (($a['Would_Recommend'] ?? '') === 'OUI') $summary['rec_yes']++;
            }
            $summary['avg'] = round($sum / $summary['total'], 2);
        }
        $deptAvg = $conn->query(
            "SELECT s.Nom_Specialite, COUNT(pr.ID_Review) AS nb, ROUND(AVG(pr.Overall_Rating), 2) AS avg_note
             FROM Patient_Review pr JOIN Specialite s ON pr.FK_ID_Specialite = s.ID_Specialite
             WHERE pr.Moderation_Status <> 'PENDING_SUBMISSION'
             GROUP BY s.ID_Specialite ORDER BY nb DESC"
        )->fetch_all(MYSQLI_ASSOC);
    }
?>
  <div class="stat-grid">
    <div class="stat-card"><div class="stat-label">Avis soumis</div><div class="stat-value"><?= $summary['total'] ?></div><div class="stat-sub">1 avis max / RDV achevé</div></div>
    <div class="stat-card"><div class="stat-label">Note moyenne globale</div><div class="stat-value"><?= $summary['total'] ? $summary['avg'].' / 5' : '—' ?></div><div class="stat-sub">Intégrité préservée</div></div>
    <div class="stat-card"><div class="stat-label">Recommandation</div><div class="stat-value"><?= $summary['total'] ? round(($summary['rec_yes']/$summary['total'])*100).'%' : '—' ?></div><div class="stat-sub">Patients recommandant <?= e(HOSPITAL_SHORT) ?></div></div>
  </div>

  <?php if ($summary['total'] > 0 && $summary['total'] < 10): ?>
    <div class="alert alert-error" style="background:var(--warning-bg); color:var(--warning); border-color:var(--warning);">
      <strong>Prudence statistique :</strong> L’échantillon actuel compte moins de 10 avis (n = <?= $summary['total'] ?>). Ne pas interpréter ces moyennes comme un classement de performance statistiquement fiable.
    </div>
  <?php endif; ?>

  <div class="chart-grid">
    <div class="panel chart-panel"><h3>Distribution des Notes (1 à 5 ★)</h3><div class="chart-box"><canvas id="chartRevDist"></canvas></div></div>
    <div class="panel">
      <h3 style="margin-bottom:1rem;">Retours par Spécialité</h3>
      <div class="table-wrap">
        <table class="hms-table">
          <thead><tr><th>Spécialité</th><th>Avis (n)</th><th>Moyenne</th></tr></thead>
          <tbody>
            <?php if (!$deptAvg): ?><tr><td colspan="3" class="cell-sub">Aucun avis encore soumis.</td></tr><?php else: foreach ($deptAvg as $da): ?>
              <tr><td><strong><?= e($da['Nom_Specialite']) ?></strong></td><td><?= (int)$da['nb'] ?></td><td><?= e($da['avg_note']) ?> / 5</td></tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="panel" style="margin-bottom:1.25rem;">
    <form method="GET" class="filter-bar">
      <input type="hidden" name="tab" value="reviews">
      <div><label>Spécialité</label><select name="f_spec"><option value="0">Toutes</option><?php foreach ($allSpecialites as $sp): ?><option value="<?= (int)$sp['ID_Specialite'] ?>" <?= $fSpecR===(int)$sp['ID_Specialite']?'selected':'' ?>><?= e($sp['Nom_Specialite']) ?></option><?php endforeach; ?></select></div>
      <div><label>Note</label><select name="f_rating"><option value="0">Toutes</option><?php for($i=5;$i>=1;$i--): ?><option value="<?= $i ?>" <?= $fRatR===$i?'selected':'' ?>><?= $i ?> ★</option><?php endfor; ?></select></div>
      <div><label>Modération</label><select name="f_mod"><option value="">Tous</option><option value="SUBMITTED" <?= $fModR==='SUBMITTED'?'selected':'' ?>>Soumis</option><option value="APPROVED_PUBLIC" <?= $fModR==='APPROVED_PUBLIC'?'selected':'' ?>>Publié</option><option value="HIDDEN" <?= $fModR==='HIDDEN'?'selected':'' ?>>Masqué</option></select></div>
      <button class="btn btn-primary btn-sm">Filtrer</button>
    </form>
  </div>

  <div class="table-wrap">
    <table class="hms-table">
      <thead><tr><th>Date &amp; Réf.</th><th>Spécialité / Médecin</th><th>Note</th><th>Commentaire original (immuable)</th><th>Modération</th></tr></thead>
      <tbody>
        <?php if (!$reviews): ?><tr><td colspan="5" class="cell-sub">Aucun avis soumis pour ces critères.</td></tr><?php else: foreach ($reviews as $rv): ?>
          <tr>
            <td><?= e($rv['Submitted_At']) ?><div class="cell-sub"><code><?= e($rv['Reference_Code']) ?></code></div></td>
            <td><strong><?= e($rv['Nom_Specialite']) ?></strong><div class="cell-sub">Dr. <?= e($rv['MPrenom'].' '.$rv['MNom']) ?></div></td>
            <td><strong><?= (int)$rv['Overall_Rating'] ?> / 5 ★</strong><div class="cell-sub">Consent. public : <?= (int)$rv['Public_Consent']===1?'Oui':'Non' ?></div></td>
            <td>
              <?php if ($rv['Went_Well']): ?><div><strong>Points forts :</strong> <?= e($rv['Went_Well']) ?></div><?php endif; ?>
              <?php if ($rv['To_Improve']): ?><div class="cell-sub"><strong>À améliorer :</strong> <?= e($rv['To_Improve']) ?></div><?php endif; ?>
              <?php if ($rv['Comments']): ?><div class="cell-sub"><?= e($rv['Comments']) ?></div><?php endif; ?>
            </td>
            <td>
              <form method="POST" action="actions/hms_handler.php" class="inline-control">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="moderate_review"><input type="hidden" name="redirect_tab" value="reviews">
                <input type="hidden" name="id_review" value="<?= (int)$rv['ID_Review'] ?>">
                <select name="moderation_status" class="ctrl-sm">
                  <option value="SUBMITTED" <?= $rv['Moderation_Status']==='SUBMITTED'?'selected':'' ?>>Soumis (interne)</option>
                  <?php if ((int)$rv['Public_Consent'] === 1): ?>
                    <option value="APPROVED_PUBLIC" <?= $rv['Moderation_Status']==='APPROVED_PUBLIC'?'selected':'' ?>>Approuvé public</option>
                  <?php endif; ?>
                  <option value="HIDDEN" <?= $rv['Moderation_Status']==='HIDDEN'?'selected':'' ?>>Masqué</option>
                </select>
                <button class="btn btn-sm btn-outline">OK</button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <script>
    if (document.getElementById('chartRevDist')) {
      new Chart(document.getElementById('chartRevDist'), {
        type: 'bar',
        data: {
          labels: ['5 ★', '4 ★', '3 ★', '2 ★', '1 ★'],
          datasets: [{ label: 'Nombre d’avis', data: [<?= $dist[5] ?>, <?= $dist[4] ?>, <?= $dist[3] ?>, <?= $dist[2] ?>, <?= $dist[1] ?>], backgroundColor: '#16A6A1', borderRadius: 8 }]
        },
        options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
    }
  </script>
<?php endif; ?>