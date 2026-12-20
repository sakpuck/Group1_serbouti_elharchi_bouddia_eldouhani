<?php
// includes/appointment_form.php — Formulaire structuré pré-consultation (Partagé index.php & patient/rendez_vous.php)
// Variables attendues : $medecins, $specialites, $prefillPatient (nullable array), $formSource ('public'|'patient_dashboard')
require_once __DIR__ . '/../config/storage.php';
$prefillPatient = $prefillPatient ?? null;
$formSource     = $formSource ?? 'public';
$docCats        = allowed_document_categories();
?>

<div class="emergency-notice" role="alert">
  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true" style="flex-shrink:0;">
    <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
    <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
  </svg>
  <div>
    <strong>Ce formulaire n’est pas un service d’urgence médicale.</strong>
    Si vous présentez une douleur thoracique intense, une difficulté respiratoire aiguë, une paralysie ou une hémorragie, appelez immédiatement les <strong>Urgences 24h/24 de <?= e(HOSPITAL_NAME) ?> au <?= e(HOSPITAL_PHONE) ?></strong> ou le <strong>SAMU (141)</strong>.
  </div>
</div>

<div class="booking-layout">
  <div class="panel reveal">
    <!-- Indicateur d'étapes -->
    <div class="wizard-steps" role="tablist" aria-label="Étapes de la demande de rendez-vous">
      <button type="button" class="wiz-step active" data-step="1" onclick="KARDIA_WIZ.go(1)"><span>1</span> Coordonnées &amp; Créneau</button>
      <button type="button" class="wiz-step" data-step="2" onclick="KARDIA_WIZ.go(2)"><span>2</span> Motif &amp; Symptômes</button>
      <button type="button" class="wiz-step" data-step="3" onclick="KARDIA_WIZ.go(3)"><span>3</span> Antécédents &amp; Diagnostic</button>
      <button type="button" class="wiz-step" data-step="4" onclick="KARDIA_WIZ.go(4)"><span>4</span> Documents &amp; Validation</button>
    </div>

    <form method="POST" action="actions/book_rdv.php" enctype="multipart/form-data" id="guidedBookingForm">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="source" value="<?= e($formSource) ?>">

      <!-- ÉTAPE 1 : Patient + Spécialité + Médecin + Créneau réel -->
      <div class="wiz-pane active" data-pane="1">
        <h3 style="margin-bottom:0.85rem;">1. Informations Patient &amp; Choix du Créneau</h3>
        <?php if ($prefillPatient): ?>
          <div class="prefill-banner">
            <div>
              <strong><?= e($prefillPatient['Prenom'] . ' ' . $prefillPatient['Nom']) ?></strong>
              <span class="cell-sub"> &bull; Réf. Patient #<?= (int)$prefillPatient['ID_Patient'] ?> &bull; Né(e) le <?= e($prefillPatient['Date_Naissance']) ?> &bull; Tél : <?= e($prefillPatient['Telephone']) ?></span>
            </div>
            <span class="badge badge-success">Compte vérifié</span>
          </div>
          <input type="hidden" id="nom" value="<?= e($prefillPatient['Nom']) ?>">
          <input type="hidden" id="prenom" value="<?= e($prefillPatient['Prenom']) ?>">
          <input type="hidden" id="type_assurance" value="<?= e($prefillPatient['Type_Assurance'] ?? '') ?>">
          <div class="form-grid" style="margin-bottom:1rem;">
            <div>
              <label for="booking_email">Email de confirmation &amp; rappels *</label>
              <input type="email" id="booking_email" name="email" required value="<?= e($prefillPatient['Email'] ?? '') ?>" placeholder="prenom.nom@email.com">
            </div>
          </div>
        <?php else: ?>
          <div class="form-grid" style="margin-bottom:1.1rem;">
            <div><label for="nom">Nom *</label><input id="nom" name="nom" required oninput="updateLivePass()"></div>
            <div><label for="prenom">Prénom *</label><input id="prenom" name="prenom" required oninput="updateLivePass()"></div>
            <div><label for="sexe">Sexe *</label><select id="sexe" name="sexe"><option value="F">Féminin (F)</option><option value="M">Masculin (M)</option></select></div>
            <div><label for="date_naissance">Date de naissance *</label><input type="date" id="date_naissance" name="date_naissance" required></div>
            <div><label for="telephone">Téléphone *</label><input id="telephone" name="telephone" required placeholder="06XXXXXXXX"></div>
            <div><label for="email">Email (notifications &amp; rappels) *</label><input type="email" id="email" name="email" required placeholder="patient@exemple.com"></div>
            <div><label for="adresse">Adresse *</label><input id="adresse" name="adresse" required></div>
            <div>
              <label for="type_assurance">Assurance</label>
              <select id="type_assurance" name="type_assurance" onchange="updateLivePass()">
                <option value="">Aucune</option><option value="CNSS">CNSS</option><option value="CNOPS">CNOPS</option><option value="PRIVEE">PRIVEE</option><option value="AUTRE">AUTRE</option>
              </select>
            </div>
            <div><label for="numero_assurance">N° d'Assurance</label><input id="numero_assurance" name="numero_assurance"></div>
            <div>
              <label for="type_travail">Catégorie Pro</label>
              <select id="type_travail" name="type_travail">
                <option value="">Non spécifié</option>
                <option value="FONCTIONNAIRE PUBLIC">FONCTIONNAIRE PUBLIC</option>
                <option value="FONCTIONNAIRE D'ETAT">FONCTIONNAIRE D'ETAT</option>
                <option value="PRIVE">PRIVE</option>
                <option value="AUTRE">AUTRE</option>
              </select>
            </div>
          </div>
        <?php endif; ?>

        <div class="form-grid">
          <div>
            <label for="filter_spec_booking">Service / Spécialité</label>
            <select id="filter_spec_booking" onchange="KARDIA_SLOTS.filterDoctorsBySpec()">
              <option value="">Toutes les spécialités</option>
              <?php foreach ($specialites as $sp): ?>
                <option value="<?= e($sp['Nom_Specialite']) ?>"><?= e($sp['Nom_Specialite']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="id_medecin">Médecin souhaité *</label>
            <select id="id_medecin" name="id_medecin" required onchange="KARDIA_SLOTS.load(); updateLivePass();">
              <option value="">-- Choisir un praticien --</option>
              <?php foreach ($medecins as $d): ?>
                <option value="<?= (int)$d['ID_Medecin'] ?>" data-spec="<?= e($d['Nom_Specialite']) ?>">
                  Dr. <?= e($d['Prenom'] . ' ' . $d['Nom'] . ' — ' . $d['Nom_Specialite']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="preferred_date">Date souhaitée *</label>
            <input type="date" id="preferred_date" name="preferred_date" min="<?= date('Y-m-d') ?>" required onchange="KARDIA_SLOTS.load(); updateLivePass();">
          </div>
          <div>
            <label for="preferred_time">Créneau disponible réel *</label>
            <select id="preferred_time" name="preferred_time" required onchange="updateLivePass()">
              <option value="">-- Choisissez médecin &amp; date --</option>
            </select>
            <div id="slotStatusHint" class="cell-sub" style="margin-top:0.25rem;">Les créneaux déjà réservés sont masqués automatiquement.</div>
          </div>
        </div>

        <div class="wiz-nav">
          <span></span>
          <button type="button" class="btn btn-primary btn-sm" onclick="KARDIA_WIZ.next()">Continuer vers Symptômes &rarr;</button>
        </div>
      </div>

      <!-- ÉTAPE 2 : Motif, Symptômes & Urgence perçue -->
      <div class="wiz-pane" data-pane="2">
        <h3 style="margin-bottom:0.85rem;">2. Motif de Consultation &amp; Symptômes</h3>
        <div class="form-grid" style="margin-bottom:1rem;">
          <div>
            <label for="reason_type">Type de consultation *</label>
            <select id="reason_type" name="reason_type">
              <option value="PREMIERE_CONSULTATION">Première consultation</option>
              <option value="SUIVI">Consultation de suivi</option>
              <option value="SECOND_AVIS">Second avis médical</option>
              <option value="BILAN">Bilan préventif / contrôle</option>
            </select>
          </div>
          <div>
            <label for="motif">Motif principal *</label>
            <input id="motif" name="motif" required placeholder="Ex : Douleurs articulaires, suivi tension..." oninput="updateLivePass()">
          </div>
          <div>
            <label for="symptom_onset_date">Date d'apparition des symptômes</label>
            <input type="date" id="symptom_onset_date" name="symptom_onset_date" max="<?= date('Y-m-d') ?>">
          </div>
          <div>
            <label for="symptom_duration">Durée approximative</label>
            <input id="symptom_duration" name="symptom_duration" placeholder="Ex : 3 jours, 2 semaines, plusieurs mois...">
          </div>
          <div>
            <label for="symptoms_worsening">Les symptômes s'aggravent-ils ?</label>
            <select id="symptoms_worsening" name="symptoms_worsening">
              <option value="NON">Non / Stables</option>
              <option value="OUI">Oui, en aggravation</option>
              <option value="INCONNU">Je ne sais pas</option>
            </select>
          </div>
          <div>
            <label for="patient_urgency">Urgence ressentie (évaluation patient)</label>
            <select id="patient_urgency" name="patient_urgency">
              <option value="ROUTINE">Consultation de routine</option>
              <option value="PREOCCUPANT">Symptômes préoccupants</option>
              <option value="AGGRAVATION">Symptômes en aggravation</option>
              <option value="RAPIDE">Besoin d’un avis médical dès que possible</option>
            </select>
            <div class="cell-sub" style="margin-top:0.2rem;">La priorité clinique finale est toujours évaluée par le médecin.</div>
          </div>
        </div>
        <div>
          <label for="symptoms_description">Description de vos symptômes</label>
          <textarea id="symptoms_description" name="symptoms_description" rows="3" placeholder="Décrivez brièvement ce que vous ressentez, la fréquence, les facteurs déclenchants..."></textarea>
        </div>

        <div class="wiz-nav">
          <button type="button" class="btn btn-outline btn-sm" onclick="KARDIA_WIZ.prev()">&larr; Retour</button>
          <button type="button" class="btn btn-primary btn-sm" onclick="KARDIA_WIZ.next()">Continuer vers Diagnostic &rarr;</button>
        </div>
      </div>

      <!-- ÉTAPE 3 : Informations Pathologie & Antécédents -->
      <div class="wiz-pane" data-pane="3">
        <h3 style="margin-bottom:0.4rem;">3. Informations Médicales Préalables</h3>
        <p class="cell-sub" style="margin-bottom:1rem;">Ces questions aident le médecin à préparer votre consultation. Elles ne constituent pas une interprétation médicale.</p>

        <div class="form-grid" style="margin-bottom:1rem;">
          <div>
            <label for="existing_diagnosis">Avez-vous déjà un diagnostic établi ?</label>
            <select id="existing_diagnosis" name="existing_diagnosis">
              <option value="NON">Non</option>
              <option value="OUI">Oui</option>
              <option value="EN_INVESTIGATION">Je suis actuellement en cours d’examens</option>
              <option value="INCERTAIN">Je ne suis pas sûr(e)</option>
            </select>
          </div>
          <div>
            <label for="rare_disease_diagnosed">Un médecin vous a-t-il diagnostiqué une maladie rare ?</label>
            <select id="rare_disease_diagnosed" name="rare_disease_diagnosed">
              <option value="NON">Non</option>
              <option value="OUI">Oui</option>
              <option value="INCERTAIN">Incertain(e)</option>
            </select>
          </div>
          <div>
            <label for="chronic_condition">S’agit-il d’une maladie chronique / longue durée ?</label>
            <select id="chronic_condition" name="chronic_condition">
              <option value="NON">Non</option>
              <option value="OUI">Oui</option>
              <option value="INCERTAIN">Incertain(e)</option>
            </select>
          </div>
          <div>
            <label for="previous_treatment_plan">Avez-vous déjà reçu un plan de traitement ?</label>
            <select id="previous_treatment_plan" name="previous_treatment_plan">
              <option value="NON">Non</option>
              <option value="OUI">Oui</option>
            </select>
          </div>
          <div>
            <label for="currently_under_treatment">Suivez-vous actuellement un traitement ?</label>
            <select id="currently_under_treatment" name="currently_under_treatment">
              <option value="NON">Non</option>
              <option value="OUI">Oui</option>
            </select>
          </div>
        </div>

        <div class="form-grid">
          <div>
            <label for="clinician_told_notes">Informations communiquées par un médecin précédent (optionnel)</label>
            <textarea id="clinician_told_notes" name="clinician_told_notes" rows="2" placeholder="Indiquez uniquement ce qu’un professionnel de santé vous a communiqué..."></textarea>
          </div>
          <div>
            <label for="medical_history_notes">Antécédents médicaux / allergies / chirurgies</label>
            <textarea id="medical_history_notes" name="medical_history_notes" rows="2" placeholder="Allergies connues, antécédents pertinents..."></textarea>
          </div>
        </div>

        <div class="wiz-nav">
          <button type="button" class="btn btn-outline btn-sm" onclick="KARDIA_WIZ.prev()">&larr; Retour</button>
          <button type="button" class="btn btn-primary btn-sm" onclick="KARDIA_WIZ.next()">Continuer vers Documents &rarr;</button>
        </div>
      </div>

      <!-- ÉTAPE 4 : Upload Documents Médicaux (Drag & Drop) + Validation -->
      <div class="wiz-pane" data-pane="4">
        <h3 style="margin-bottom:0.4rem;">4. Documents Médicaux Justificatifs (Optionnel)</h3>
        <p class="cell-sub" style="margin-bottom:1rem;">Formats acceptés : <strong>PDF, JPG, JPEG, PNG, DICOM (.dcm)</strong> — max 10 Mo par fichier. Stockés dans un espace privé chiffré réservé à votre équipe médicale.</p>

        <div class="dropzone-box" id="bookingDropzone" tabindex="0" role="button" aria-label="Déposer vos documents médicaux ou cliquer pour parcourir">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
          </svg>
          <div><strong>Glissez-déposez vos fichiers ici</strong> ou <span style="color:var(--blue); text-decoration:underline;">parcourez votre appareil</span></div>
          <div class="cell-sub">Analyses sanguines, comptes-rendus radiologiques, ordonnances, lettres d’orientation...</div>
          <input type="file" id="bookingFilesInput" name="medical_docs[]" multiple accept=".pdf,.jpg,.jpeg,.png,.dcm" hidden>
        </div>

        <div id="bookingFileList" class="upload-file-list" data-categories='<?= e(json_encode($docCats)) ?>'></div>

        <div style="margin-top:1rem;">
          <label for="additional_comments">Commentaires complémentaires pour le service</label>
          <textarea id="additional_comments" name="additional_comments" rows="2" placeholder="Disponibilités alternatives, besoin d'accessibilité particulière..."></textarea>
        </div>

        <div class="consent-note">
          En soumettant cette demande, vous acceptez le traitement sécurisé de vos informations par <strong><?= e(HOSPITAL_NAME) ?></strong> aux fins de prise en charge médicale (conformément aux principes de protection des données de santé).
        </div>

        <div class="wiz-nav">
          <button type="button" class="btn btn-outline btn-sm" onclick="KARDIA_WIZ.prev()">&larr; Retour</button>
          <button type="submit" class="btn btn-primary">Soumettre ma demande de rendez-vous</button>
        </div>
      </div>
    </form>
  </div>

  <!-- Carte Récapitulative Temps Réel -->
  <aside class="live-pass reveal">
    <div class="pass-header">
      <div>
        <div style="font-size:0.7rem; letter-spacing:0.12em; color:#5EEAD4;">DEMANDE CONSULTATION</div>
        <div style="font-family:'Newsreader',serif; font-size:1.22rem;"><?= e(HOSPITAL_NAME) ?></div>
      </div>
      <span class="badge badge-teal">EN ATTENTE</span>
    </div>
    <div class="pass-row"><div class="pass-label">Patient</div><div class="pass-val" id="passPatient"><?= $prefillPatient ? e($prefillPatient['Prenom'].' '.$prefillPatient['Nom']) : 'Votre Nom Complet' ?></div></div>
    <div class="pass-row"><div class="pass-label">Praticien</div><div class="pass-val" id="passDoctor">Non sélectionné</div></div>
    <div class="pass-row"><div class="pass-label">Date &amp; Créneau</div><div class="pass-val" id="passDate">À définir</div></div>
    <div class="pass-row"><div class="pass-label">Couverture</div><div class="pass-val" id="passInsurance"><?= ($prefillPatient && !empty($prefillPatient['Type_Assurance'])) ? 'Prise en charge ' . e($prefillPatient['Type_Assurance']) : 'Sans assurance' ?></div></div>
    <div class="pass-row"><div class="pass-label">Motif</div><div class="pass-val" id="passMotif" style="font-weight:400; opacity:0.86;">Consultation médicale</div></div>
    <div class="pass-row"><div class="pass-label">Documents joints</div><div class="pass-val" id="passDocs">Aucun document</div></div>
    <div style="margin-top:1rem; padding-top:0.85rem; border-top:1px dashed rgba(255,255,255,0.22); font-size:0.76rem; opacity:0.85;">
      Un accusé de réception automatique vous est envoyé dès soumission. Le rendez-vous devient confirmé après validation médicale.
    </div>
  </aside>
</div>
