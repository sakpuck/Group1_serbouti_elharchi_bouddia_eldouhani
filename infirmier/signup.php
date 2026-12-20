<?php
// infirmier/signup.php
session_start();

if (isset($_SESSION["infirmier_id"])) {
    header("Location: dashboard.php");
    exit;
}

require_once "config/database.php";
require_once "classes/Infirmier.php";

$services = Infirmier::getServices($conn);
$erreurs  = $_SESSION["inf_signup_errors"] ?? [];
$old      = $_SESSION["inf_signup_old"] ?? [];
unset($_SESSION["inf_signup_errors"], $_SESSION["inf_signup_old"]);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription Infirmier — CH KARDIà</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="js/auth_infirmier.js" defer></script>
</head>
<body class="auth-body">
    <div class="auth-card wide">
        <div class="auth-header">
            <div class="auth-logo">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
                    <path d="M12 2v9M7.5 6.5h9"/>
                    <path d="M12 22C10 20 3 15.5 3 10C3 5 9 3 12 8C15 3 21 5 21 10C21 15.5 14 20 12 22Z"/>
                </svg>
            </div>
            <h1>Créer un compte Infirmier(ère)</h1>
            <p>CH KARDIà — Suivi des hospitalisations, soins infirmiers et patients</p>
        </div>

        <?php if (!empty($erreurs)): ?>
            <div class="alert alert-error">
                <ul style="margin-left: 18px;">
                    <?php foreach ($erreurs as $err): ?>
                        <li><?php echo htmlspecialchars($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form id="infirmierSignupForm" action="actions/infirmier_create.php" method="post" novalidate>
            <div class="form-grid">
                <div class="form-group">
                    <label for="nom">Nom *</label>
                    <input type="text" id="nom" name="nom" value="<?php echo htmlspecialchars($old["nom"] ?? ""); ?>" required>
                    <span class="field-error" id="err-nom"></span>
                </div>

                <div class="form-group">
                    <label for="prenom">Prénom *</label>
                    <input type="text" id="prenom" name="prenom" value="<?php echo htmlspecialchars($old["prenom"] ?? ""); ?>" required>
                    <span class="field-error" id="err-prenom"></span>
                </div>

                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email" placeholder="infirmier@kardia-ho.ma" value="<?php echo htmlspecialchars($old["email"] ?? ""); ?>" required>
                    <span class="field-error" id="err-email"></span>
                </div>

                <div class="form-group">
                    <label for="telephone">Téléphone *</label>
                    <input type="tel" id="telephone" name="telephone" placeholder="0663000010" value="<?php echo htmlspecialchars($old["telephone"] ?? ""); ?>" required>
                    <span class="field-error" id="err-telephone"></span>
                </div>

                <div class="form-group">
                    <label for="service">Service (MCD) *</label>
                    <select id="service" name="fk_id_service" required>
                        <option value="">-- Choisir un service --</option>
                        <?php foreach ($services as $srv): ?>
                            <option value="<?php echo (int) $srv["ID_Service"]; ?>" <?php echo ((int) ($old["fk_id_service"] ?? 0) === (int) $srv["ID_Service"]) ? "selected" : ""; ?>>
                                <?php echo htmlspecialchars($srv["Nom_Service"]); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-error" id="err-service"></span>
                </div>

                <div class="form-group">
                    <label for="specialite">Spécialité infirmière</label>
                    <input type="text" id="specialite" name="specialite" placeholder="Ex: Soins intensifs, Pédiatrie, Bloc..." value="<?php echo htmlspecialchars($old["specialite"] ?? ""); ?>">
                </div>

                <div class="form-group">
                    <label for="sexe">Sexe</label>
                    <select id="sexe" name="sexe">
                        <option value="F" <?php echo (($old["sexe"] ?? "F") === "F") ? "selected" : ""; ?>>Féminin (F)</option>
                        <option value="M" <?php echo (($old["sexe"] ?? "") === "M") ? "selected" : ""; ?>>Masculin (M)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="date_naissance">Date de naissance</label>
                    <input type="date" id="date_naissance" name="date_naissance" value="<?php echo htmlspecialchars($old["date_naissance"] ?? ""); ?>">
                </div>

                <div class="form-group">
                    <label for="date_embauche">Date d'embauche</label>
                    <input type="date" id="date_embauche" name="date_embauche" value="<?php echo htmlspecialchars($old["date_embauche"] ?? date("Y-m-d")); ?>">
                </div>

                <div class="form-group full">
                    <label for="adresse">Adresse</label>
                    <input type="text" id="adresse" name="adresse" placeholder="Ville, Quartier..." value="<?php echo htmlspecialchars($old["adresse"] ?? ""); ?>">
                </div>

                <div class="form-group">
                    <label for="mot_de_passe">Mot de passe * (6+ car., 1 majuscule)</label>
                    <div class="password-wrapper">
                        <input type="password" id="mot_de_passe" name="mot_de_passe" required>
                        <button type="button" class="toggle-password" data-target="mot_de_passe">Afficher</button>
                    </div>
                    <span class="field-error" id="err-mot_de_passe"></span>
                </div>

                <div class="form-group">
                    <label for="confirm_mdp">Confirmer le mot de passe *</label>
                    <div class="password-wrapper">
                        <input type="password" id="confirm_mdp" name="confirm_mdp" required>
                        <button type="button" class="toggle-password" data-target="confirm_mdp">Afficher</button>
                    </div>
                    <span class="field-error" id="err-confirm_mdp"></span>
                </div>
            </div>

            <button type="submit" name="submit" class="btn btn-primary btn-block" style="margin-top: 8px;">
                Créer mon compte Infirmier
            </button>
        </form>

        <div class="auth-footer">
            Déjà un compte ? <a href="login.php">Se connecter</a><br>
            <a href="../index.php" style="display:inline-block; margin-top:8px; color:#64748b; font-weight:500;">← Portail CH KARDIà</a> &middot; <a href="../medecin/" style="color:#64748b; font-weight:500;">Médecin</a> &middot; <a href="../patient/" style="color:#64748b; font-weight:500;">Patient</a> &middot; <a href="../hms.php" style="color:#64748b; font-weight:500;">Admin</a>
        </div>
    </div>
</body>
</html>
