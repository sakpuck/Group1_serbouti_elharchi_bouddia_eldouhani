<?php $page = basename($_SERVER['PHP_SELF']); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title ?? 'Espace médecin') ?> – CH KARDIà</title>
<link rel="stylesheet" href="assets/css/style.css">
<meta name="csrf" content="<?= csrf_token() ?>">
</head>
<body>
<aside class="sidebar">
  <div class="brand">CH KARDIà<span>Espace médecin</span></div>
  <nav>
    <a href="dashboard.php" class="<?= $page==='dashboard.php'?'active':'' ?>">Tableau de bord</a>
    <a href="rendez_vous.php" class="<?= $page==='rendez_vous.php'?'active':'' ?>">Rendez-vous</a>
    <a href="patients.php" class="<?= in_array($page,['patients.php','patient.php'])?'active':'' ?>">Patients</a>
    <a href="../index.php" style="margin-top:16px; opacity:.85;">← Portail public</a>
    <a href="../hms.php" style="opacity:.85;">Administration</a>
    <a href="../infirmier/" style="opacity:.85;">Espace Infirmier</a>
    <a href="../patient/" style="opacity:.85;">Espace Patient</a>
  </nav>
  <div class="user">
    Dr <?= h(medecin()['prenom'].' '.medecin()['nom']) ?>
    <small><?= h(medecin()['specialite']) ?></small>
    <a href="logout.php">Se déconnecter</a>
  </div>
</aside>
<main class="content">
