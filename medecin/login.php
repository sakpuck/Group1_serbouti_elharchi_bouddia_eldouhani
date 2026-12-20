<?php
require_once 'includes/auth.php';
if (!empty($_SESSION['medecin'])) { header('Location: dashboard.php'); exit; }
$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = $_POST['mot_de_passe'] ?? '';

    $st = $pdo->prepare(
        "SELECT m.ID_Medecin AS id, m.Nom AS nom, m.Prenom AS prenom, m.Email AS email,
                m.Mot_De_Passe AS med_hash, s.Nom_Specialite AS specialite
         FROM medecin m
         JOIN specialite s ON s.ID_Specialite = m.FK_ID_Specialite
         WHERE LOWER(m.Email) = ? LIMIT 1"
    );
    $st->execute([$email]);
    $m = $st->fetch();

    $verified = false;
    if ($m) {
        if (!empty($m['med_hash']) && password_verify($pass, $m['med_hash'])) {
            $verified = true;
        } else {
            // Fallback sur le compte Utilisateur RBAC lié (créé par l'administration)
            try {
                $su = $pdo->prepare("SELECT Password_Hash, Statut FROM Utilisateur WHERE FK_ID_Medecin = ? LIMIT 1");
                $su->execute([$m['id']]);
                $u = $su->fetch();
                if ($u && $u['Statut'] === 'ACTIF' && password_verify($pass, $u['Password_Hash'])) {
                    $verified = true;
                }
            } catch (Throwable $e) {}
        }
    }

    if ($verified && $m) {
        session_regenerate_id(true);
        unset($m['med_hash']);
        $_SESSION['medecin'] = $m;
        header('Location: dashboard.php');
        exit;
    }
    $erreur = 'Email ou mot de passe incorrect.';
}
?>
<!DOCTYPE html>
<html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Connexion médecin – CH KARDIà</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
<form method="post" class="login-card">
  <h1>Connexion médecin</h1>
  <?php if ($erreur): ?><p class="alert"><?= h($erreur) ?></p><?php endif; ?>
  <label>Email<input type="email" name="email" required autofocus placeholder="k.benali@kardia-ho.ma"></label>
  <label>Mot de passe<input type="password" name="mot_de_passe" required></label>
  <button class="btn" type="submit">Se connecter</button>
  <p class="hint">
    <a href="../index.php">← Portail CH KARDIà</a> &middot;
    <a href="../hms.php">Admin</a> &middot;
    <a href="../infirmier/">Infirmier</a> &middot;
    <a href="../patient/">Patient</a>
  </p>
</form>
</body></html>
