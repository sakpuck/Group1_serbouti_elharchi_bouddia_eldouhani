<?php
// pages/signup.php
session_start();

if (isset($_SESSION["patient_id"])) {
    header("Location: dashboard.php");
    exit;
}

require_once "config/database.php";
require_once "classes/Patient.php";

$erreurs = [];
$old = $_POST;

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["submit"])) {
    $nom         = trim($_POST["nom"] ?? "");
    $prenom      = trim($_POST["prenom"] ?? "");
    $email       = strtolower(trim($_POST["email"] ?? ""));
    $telephone   = trim($_POST["telephone"] ?? "");
    $sexe        = $_POST["sexe"] ?? "M";
    $dateNaiss   = $_POST["date_naissance"] ?? "";
    $adresse     = trim($_POST["adresse"] ?? "");
    $typeAss     = $_POST["type_assurance"] ?? "";
    $numAss      = trim($_POST["numero_assurance"] ?? "");
    $typeTravail = $_POST["type_travail"] ?? "";
    $mdp         = $_POST["mot_de_passe"] ?? "";
    $confirmMdp  = $_POST["confirm_mdp"] ?? "";

    // Validation PHP avec Regex (TP 2 - Chapitre 3 & Exemple CRUD - Chapitre 4)
    if (!preg_match("/^[a-zA-ZÀ-ÿ\s'-]{2,50}$/", $nom)) {
        $erreurs[] = "Le nom doit contenir au moins 2 lettres.";
    }
    if (!preg_match("/^[a-zA-ZÀ-ÿ\s'-]{2,50}$/", $prenom)) {
        $erreurs[] = "Le prénom doit contenir au moins 2 lettres.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "Veuillez saisir une adresse email valide.";
    }
    if (!preg_match("/^[0-9+\s-]{10,20}$/", $telephone)) {
        $erreurs[] = "Veuillez saisir un numéro de téléphone valide (ex: 0612345678).";
    }
    if (!in_array($sexe, ["M", "F"], true)) {
        $erreurs[] = "Veuillez choisir un sexe valide.";
    }
    if (empty($dateNaiss)) {
        $erreurs[] = "La date de naissance est obligatoire.";
    }
    if (strlen($adresse) < 5) {
        $erreurs[] = "L'adresse est obligatoire (minimum 5 caractères).";
    }
    if (strlen($mdp) < 6) {
        $erreurs[] = "Le mot de passe doit contenir au moins 6 caractères.";
    } elseif (!preg_match("/[A-Z]/", $mdp)) {
        $erreurs[] = "Le mot de passe doit contenir au moins une lettre majuscule.";
    }
    if ($mdp !== $confirmMdp) {
        $erreurs[] = "Les deux mots de passe ne correspondent pas.";
    }

    // Création de l'objet Patient et insertion en base (POO - Chapitre 5)
    if (empty($erreurs)) {
        $patient = new Patient(
            $nom,
            $prenom,
            $email,
            $mdp,
            $sexe,
            $adresse,
            $dateNaiss,
            $telephone,
            $typeAss,
            $numAss,
            $typeTravail
        );

        if ($patient->inscrire($conn)) {
            $_SESSION["flash_success"] = Patient::$successMsg;
            header("Location: login.php");
            exit;
        } else {
            $erreurs[] = Patient::$errorMsg;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription Patient — CH KARDIà</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="js/auth.js" defer></script>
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
            <h1>Créer un compte Patient</h1>
            <p>CH KARDIà — Accédez à vos rendez-vous, factures et dossier médical</p>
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

        <form id="signupForm" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" novalidate>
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
                    <input type="email" id="email" name="email" placeholder="exemple@email.com" value="<?php echo htmlspecialchars($old["email"] ?? ""); ?>" required>
                    <span class="field-error" id="err-email"></span>
                </div>

                <div class="form-group">
                    <label for="telephone">Téléphone *</label>
                    <input type="tel" id="telephone" name="telephone" placeholder="0612345678" value="<?php echo htmlspecialchars($old["telephone"] ?? ""); ?>" required>
                    <span class="field-error" id="err-telephone"></span>
                </div>

                <div class="form-group">
                    <label for="sexe">Sexe *</label>
                    <select id="sexe" name="sexe" required>
                        <option value="M" <?php echo (($old["sexe"] ?? "") === "M") ? "selected" : ""; ?>>Masculin (M)</option>
                        <option value="F" <?php echo (($old["sexe"] ?? "") === "F") ? "selected" : ""; ?>>Féminin (F)</option>
                    </select>
                    <span class="field-error" id="err-sexe"></span>
                </div>

                <div class="form-group">
                    <label for="date_naissance">Date de naissance *</label>
                    <input type="date" id="date_naissance" name="date_naissance" value="<?php echo htmlspecialchars($old["date_naissance"] ?? ""); ?>" required>
                    <span class="field-error" id="err-date_naissance"></span>
                </div>

                <div class="form-group full">
                    <label for="adresse">Adresse *</label>
                    <input type="text" id="adresse" name="adresse" placeholder="Ex: 14 Avenue Mohammed VI, Casablanca" value="<?php echo htmlspecialchars($old["adresse"] ?? ""); ?>" required>
                    <span class="field-error" id="err-adresse"></span>
                </div>

                <div class="form-group">
                    <label for="type_assurance">Type d'assurance (optionnel)</label>
                    <select id="type_assurance" name="type_assurance">
                        <option value="">-- Aucune --</option>
                        <?php foreach (["CNSS", "CNOPS", "PRIVEE", "AUTRE"] as $ass): ?>
                            <option value="<?php echo $ass; ?>" <?php echo (($old["type_assurance"] ?? "") === $ass) ? "selected" : ""; ?>>
                                <?php echo $ass; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="numero_assurance">Numéro d'assurance (optionnel)</label>
                    <input type="text" id="numero_assurance" name="numero_assurance" placeholder="Ex: CNSS-123456" value="<?php echo htmlspecialchars($old["numero_assurance"] ?? ""); ?>">
                </div>

                <div class="form-group full">
                    <label for="type_travail">Type de travail (optionnel)</label>
                    <select id="type_travail" name="type_travail">
                        <option value="">-- Non précisé --</option>
                        <?php foreach (["FONCTIONNAIRE PUBLIC", "FONCTIONNAIRE D'ETAT", "PRIVE", "AUTRE"] as $trv): ?>
                            <option value="<?php echo htmlspecialchars($trv); ?>" <?php echo (($old["type_travail"] ?? "") === $trv) ? "selected" : ""; ?>>
                                <?php echo htmlspecialchars($trv); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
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
                Créer mon compte
            </button>
        </form>

        <div class="auth-footer">
            Vous avez déjà un compte ? <a href="login.php">Se connecter</a><br>
            <a href="../index.php" style="display:inline-block; margin-top:8px; color:#64748b; font-weight:500;">← Portail CH KARDIà</a> &middot; <a href="../medecin/" style="color:#64748b; font-weight:500;">Médecin</a> &middot; <a href="../infirmier/" style="color:#64748b; font-weight:500;">Infirmier</a> &middot; <a href="../hms.php" style="color:#64748b; font-weight:500;">Admin</a>
        </div>
    </div>
</body>
</html>
