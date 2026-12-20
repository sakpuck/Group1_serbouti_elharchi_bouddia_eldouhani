<?php
// infirmier/login.php
session_start();

if (isset($_SESSION["infirmier_id"])) {
    header("Location: dashboard.php");
    exit;
}

require_once "config/database.php";
require_once "classes/Infirmier.php";

$erreur = "";
$succes = $_SESSION["inf_flash_success"] ?? "";
unset($_SESSION["inf_flash_success"]);

$emailSauvegarde = $_COOKIE["infirmier_email"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["submit"])) {
    $email = trim($_POST["email"] ?? "");
    $mdp   = $_POST["mot_de_passe"] ?? "";

    if (empty($email) || empty($mdp)) {
        $erreur = "Veuillez remplir tous les champs.";
    } else {
        $inf = Infirmier::connecter($conn, $email, $mdp);
        if ($inf) {
            $_SESSION["infirmier_id"]      = $inf["ID_Infirmier"];
            $_SESSION["infirmier_nom"]     = $inf["Nom"];
            $_SESSION["infirmier_prenom"]  = $inf["Prenom"];
            $_SESSION["infirmier_email"]   = $inf["Email"];
            $_SESSION["infirmier_service"] = $inf["Service"];

            if (isset($_POST["remember"])) {
                setcookie("infirmier_email", $inf["Email"], time() + (86400 * 30), "/");
            } else {
                setcookie("infirmier_email", "", time() - 3600, "/");
            }

            header("Location: dashboard.php");
            exit;
        } else {
            $erreur = Infirmier::$errorMsg;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Infirmier — CH KARDIà</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="js/auth_infirmier.js" defer></script>
</head>
<body class="auth-body">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-logo">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
                    <path d="M12 2v9M7.5 6.5h9"/>
                    <path d="M12 22C10 20 3 15.5 3 10C3 5 9 3 12 8C15 3 21 5 21 10C21 15.5 14 20 12 22Z"/>
                </svg>
            </div>
            <h1>Espace Infirmier(ère)</h1>
            <p>CH KARDIà — Accédez aux hospitalisations et soins</p>
        </div>

        <?php if ($succes !== ""): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($succes); ?></div>
        <?php endif; ?>

        <?php if ($erreur !== ""): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($erreur); ?></div>
        <?php endif; ?>

        <form id="infirmierLoginForm" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" novalidate>
            <div class="form-group">
                <label for="email">Adresse email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="infirmier@kardia-ho.ma"
                    value="<?php echo htmlspecialchars($_POST["email"] ?? $emailSauvegarde); ?>"
                    required
                >
                <span class="field-error" id="err-email"></span>
            </div>

            <div class="form-group">
                <label for="mot_de_passe">Mot de passe</label>
                <div class="password-wrapper">
                    <input type="password" id="mot_de_passe" name="mot_de_passe" required>
                    <button type="button" class="toggle-password" data-target="mot_de_passe">Afficher</button>
                </div>
                <span class="field-error" id="err-mot_de_passe"></span>
            </div>

            <div class="form-group" style="display: flex; align-items: center; gap: 8px;">
                <input
                    type="checkbox"
                    id="remember"
                    name="remember"
                    style="width: auto;"
                    <?php echo ($emailSauvegarde !== "") ? "checked" : ""; ?>
                >
                <label for="remember" style="margin: 0; font-weight: normal; cursor: pointer;">
                    Se souvenir de mon email
                </label>
            </div>

            <button type="submit" name="submit" class="btn btn-primary btn-block">Se connecter</button>
        </form>

        <div class="auth-footer">
            Pas encore de compte infirmier ? <a href="signup.php">Créer un compte</a><br>
            <a href="../index.php" style="display:inline-block; margin-top:8px; color:#64748b; font-weight:500;">← Portail CH KARDIà</a> &middot; <a href="../medecin/" style="color:#64748b; font-weight:500;">Médecin</a> &middot; <a href="../patient/" style="color:#64748b; font-weight:500;">Patient</a> &middot; <a href="../hms.php" style="color:#64748b; font-weight:500;">Admin</a>
        </div>
    </div>
</body>
</html>
