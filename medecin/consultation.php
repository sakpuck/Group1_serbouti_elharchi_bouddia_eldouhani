<?php
require_once 'includes/auth.php';
require_login();
$mid = (int)medecin()['id'];

$st = $pdo->prepare(
    "SELECT r.ID_RDV AS id, r.FK_ID_Patient AS patient_id, r.Date_Heure AS date_rdv,
            r.Motif AS motif, r.Statut AS statut,
            p.Nom AS nom, p.Prenom AS prenom, p.Date_Naissance AS date_naissance,
            dm.Allergies AS allergies
     FROM rendez_vous r
     JOIN patient p ON p.ID_Patient = r.FK_ID_Patient
     LEFT JOIN dossier_medical dm ON dm.FK_ID_Patient = p.ID_Patient
     WHERE r.ID_RDV = ? AND r.FK_ID_Medecin = ?
       AND r.Statut IN ('EN ATTENTE','EN REVISION','ATTENTE DOCUMENTS','CONFIRME','REPROGRAMMATION')"
);
$st->execute([(int)($_GET['rdv'] ?? $_POST['rdv'] ?? 0), $mid]);
$rdv = $st->fetch();
if (!$rdv) { http_response_code(404); die('Rendez-vous introuvable ou déjà traité.'); }

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $diag = trim($_POST['diagnostic'] ?? '');
    if (!csrf_check($_POST['csrf'] ?? '')) {
        $erreur = 'Session expirée, rechargez la page.';
    } elseif ($diag === '') {
        $erreur = 'Le diagnostic est obligatoire.';
    } else {
        try {
            $pdo->beginTransaction();
            $pdo->prepare(
                "INSERT INTO consultation (FK_ID_RDV, FK_ID_Patient, FK_ID_Medecin, Diagnostic, Observation)
                 VALUES (?, ?, ?, ?, ?)"
            )->execute([$rdv['id'], $rdv['patient_id'], $mid, $diag, trim($_POST['notes'] ?? '')]);
            $cid = (int)$pdo->lastInsertId();

            $meds = trim($_POST['medicaments'] ?? '');
            if ($meds !== '') {
                $pdo->exec(
                    "CREATE TABLE IF NOT EXISTS ordonnances (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        consultation_id INT NOT NULL,
                        medicaments TEXT NOT NULL,
                        instructions TEXT,
                        FOREIGN KEY (consultation_id) REFERENCES consultation(ID_Consultation) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
                );
                $pdo->prepare("INSERT INTO ordonnances (consultation_id, medicaments, instructions) VALUES (?, ?, ?)")
                    ->execute([$cid, $meds, trim($_POST['instructions'] ?? '')]);
            }

            $pdo->prepare("UPDATE rendez_vous SET Statut = 'ACHEVE' WHERE ID_RDV = ?")->execute([$rdv['id']]);
            $pdo->commit();
            header('Location: patient.php?id=' . (int)$rdv['patient_id']);
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $erreur = "Erreur lors de l'enregistrement : " . $e->getMessage();
        }
    }
}
$allergieText = (!empty($rdv['allergies']) && strtoupper($rdv['allergies']) !== 'AUCUNE ALLERGIE') ? $rdv['allergies'] : '';
$title = 'Consultation';
include 'includes/header.php';
?>
<h1>Consultation – <?= h($rdv['prenom'].' '.$rdv['nom']) ?></h1>
<p>Rendez-vous du <?= date('d/m/Y à H:i', strtotime($rdv['date_rdv'])) ?> · <?= age($rdv['date_naissance']) ?> ans · Motif : <?= h($rdv['motif']) ?></p>
<?php if ($allergieText): ?><p class="alert">Allergies : <?= h($allergieText) ?></p><?php endif; ?>
<?php if ($erreur): ?><p class="alert"><?= h($erreur) ?></p><?php endif; ?>

<form method="post" class="form card">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <input type="hidden" name="rdv" value="<?= (int)$rdv['id'] ?>">
  <label>Diagnostic *<textarea name="diagnostic" rows="3" required><?= h($_POST['diagnostic'] ?? '') ?></textarea></label>
  <label>Notes cliniques<textarea name="notes" rows="3"><?= h($_POST['notes'] ?? '') ?></textarea></label>
  <fieldset>
    <legend>Ordonnance (facultative)</legend>
    <label>Médicaments (un par ligne)<textarea name="medicaments" rows="4" placeholder="Paracétamol 1 g – 3 fois par jour – 5 jours"><?= h($_POST['medicaments'] ?? '') ?></textarea></label>
    <label>Instructions<textarea name="instructions" rows="2"><?= h($_POST['instructions'] ?? '') ?></textarea></label>
  </fieldset>
  <div class="row">
    <button class="btn" type="submit">Enregistrer la consultation</button>
    <a class="btn ghost" href="rendez_vous.php">Annuler</a>
  </div>
</form>
<?php include 'includes/footer.php'; ?>
