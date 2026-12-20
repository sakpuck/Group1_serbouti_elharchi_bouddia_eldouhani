<?php
require_once 'includes/auth.php';
require_login();
$title = 'Patients';
$q = trim($_GET['q'] ?? '');
$st = $pdo->prepare(
    "SELECT ID_Patient AS id, Nom AS nom, Prenom AS prenom, Date_Naissance AS date_naissance,
            Sexe AS sexe, Telephone AS telephone
     FROM patient
     WHERE Nom LIKE ? OR Prenom LIKE ? OR Telephone LIKE ?
     ORDER BY Nom, Prenom"
);
$like = "%$q%";
$st->execute([$like, $like, $like]);
$patients = $st->fetchAll();
include 'includes/header.php';
?>
<h1>Patients</h1>
<form method="get" class="filters">
  <label>Recherche<input type="search" name="q" value="<?= h($q) ?>" placeholder="Nom, prénom ou téléphone"></label>
  <button class="btn" type="submit">Rechercher</button>
</form>
<?php if (!$patients): ?>
  <p class="empty">Aucun patient trouvé.</p>
<?php else: ?>
<table>
  <thead><tr><th>Nom</th><th>Âge</th><th>Sexe</th><th>Téléphone</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($patients as $p): ?>
    <tr>
      <td><?= h($p['nom'].' '.$p['prenom']) ?></td>
      <td><?= age($p['date_naissance']) ?> ans</td>
      <td><?= h($p['sexe']) ?></td>
      <td><?= h($p['telephone']) ?></td>
      <td><a class="btn small" href="patient.php?id=<?= (int)$p['id'] ?>">Ouvrir le dossier</a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
