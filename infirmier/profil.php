<?php
// infirmier/profil.php
// Gestion du profil Infirmier (UPDATE) et du statut d'affectation (ASSIGNE / NON ASSIGNE)
session_start();

if (!isset($_SESSION["infirmier_id"])) {
    header("Location: login.php");
    exit;
}

require_once "config/database.php";
require_once "classes/Infirmier.php";

$infirmierId = (int) $_SESSION["infirmier_id"];
$activePage  = "profil";
$services    = Infirmier::getServices($conn);
$succes      = $_SESSION["inf_flash_success"] ?? "";
$erreur      = $_SESSION["inf_flash_error"] ?? "";
unset($_SESSION["inf_flash_success"], $_SESSION["inf_flash_error"]);

// Les actions UPDATE et DELETE sont séparées dans infirmier/actions/infirmier_*.php

$inf = Infirmier::selectById($conn, $infirmierId);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon profil — Espace Infirmier</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/app.js" defer></script>
</head>
<body>
    <div class="app-layout">
        <?php include("includes/navbar.php"); ?>

        <main class="main-content">
            <div class="topbar">
                <div class="topbar-left">
                    <button type="button" class="menu-toggle" id="menuToggle">☰</button>
                    <div>
                        <h1 class="page-title">Mon Profil Infirmier</h1>
                        <p class="page-subtitle">Modifiez vos coordonnées, votre service ou votre statut d'affectation</p>
                    </div>
                </div>
            </div>

            <?php if ($succes !== ""): ?>
                <div class="alert alert-success alert-auto-hide"><?php echo htmlspecialchars($succes); ?></div>
            <?php endif; ?>

            <?php if ($erreur !== ""): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($erreur); ?></div>
            <?php endif; ?>

            <section class="panel" style="max-width: 780px;">
                <div class="panel-header">
                    <h2>Informations personnelles &amp; affectation</h2>
                    <span class="badge <?php echo ($inf["Statut"] === "ASSIGNE") ? "badge-success" : "badge-warning"; ?>">
                        <?php echo htmlspecialchars($inf["Statut"] ?: "NON ASSIGNE"); ?>
                    </span>
                </div>
                <div class="panel-body">
                    <form method="post" action="actions/infirmier_update.php">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="nom">Nom *</label>
                                <input type="text" id="nom" name="nom" value="<?php echo htmlspecialchars($inf["Nom"]); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="prenom">Prénom *</label>
                                <input type="text" id="prenom" name="prenom" value="<?php echo htmlspecialchars($inf["Prenom"]); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="email">Email *</label>
                                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($inf["Email"] ?? ""); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="telephone">Téléphone *</label>
                                <input type="tel" id="telephone" name="telephone" value="<?php echo htmlspecialchars($inf["Telephone"] ?? ""); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="service">Service  *</label>
                                <select id="service" name="fk_id_service" required>
                                    <?php foreach ($services as $srv): ?>
                                        <option value="<?php echo (int) $srv["ID_Service"]; ?>" <?php echo ((int) ($inf["FK_ID_Service"] ?? 0) === (int) $srv["ID_Service"] || $inf["Service"] === $srv["Nom_Service"]) ? "selected" : ""; ?>>
                                            <?php echo htmlspecialchars($srv["Nom_Service"]); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="specialite">Spécialité infirmière</label>
                                <input type="text" id="specialite" name="specialite" placeholder="Ex: Soins intensifs, Cardiologie..." value="<?php echo htmlspecialchars($inf["Specialite"] ?? ""); ?>">
                            </div>
                            <div class="form-group">
                                <label for="statut">Statut d'affectation</label>
                                <select id="statut" name="statut">
                                    <?php foreach (Infirmier::$statutsValides as $st): ?>
                                        <option value="<?php echo $st; ?>" <?php echo (($inf["Statut"] ?? "") === $st) ? "selected" : ""; ?>>
                                            <?php echo $st; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="sexe">Sexe</label>
                                <select id="sexe" name="sexe">
                                    <option value="F" <?php echo (($inf["Sexe"] ?? "F") === "F") ? "selected" : ""; ?>>Féminin (F)</option>
                                    <option value="M" <?php echo (($inf["Sexe"] ?? "") === "M") ? "selected" : ""; ?>>Masculin (M)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="date_naissance">Date de naissance</label>
                                <input type="date" id="date_naissance" name="date_naissance" value="<?php echo htmlspecialchars($inf["Date_Naissance"] ?? ""); ?>">
                            </div>
                            <div class="form-group">
                                <label for="date_embauche">Date d'embauche</label>
                                <input type="date" id="date_embauche" name="date_embauche" value="<?php echo htmlspecialchars($inf["Date_Embauche"] ?? ""); ?>">
                            </div>
                            <div class="form-group full">
                                <label for="adresse">Adresse</label>
                                <input type="text" id="adresse" name="adresse" value="<?php echo htmlspecialchars($inf["Adresse"] ?? ""); ?>">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary" style="margin-top: 8px;">Enregistrer les modifications</button>
                    </form>

                    <div style="margin-top: 22px; padding-top: 16px; border-top: 1px solid var(--border);">
                        <form method="post" action="actions/infirmier_delete.php" class="confirm-form" data-confirm="Supprimer définitivement votre compte infirmier ?">
                            <button type="submit" class="btn btn-danger btn-sm">Supprimer mon compte infirmier</button>
                        </form>
                    </div>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
