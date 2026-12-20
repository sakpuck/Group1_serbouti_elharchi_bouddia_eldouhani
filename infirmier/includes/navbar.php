<?php
// infirmier/includes/navbar.php
// Menu latéral commun à toutes les pages de l'Espace Infirmier

$activePage = $activePage ?? "";
$prenom  = $_SESSION["infirmier_prenom"] ?? "Infirmier";
$nom     = $_SESSION["infirmier_nom"] ?? "";
$service = $_SESSION["infirmier_service"] ?? "";
$initiales = strtoupper(substr($prenom, 0, 1) . substr($nom, 0, 1));
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round">
                <path d="M12 2v9M7.5 6.5h9"/>
                <path d="M12 22C10 20 3 15.5 3 10C3 5 9 3 12 8C15 3 21 5 21 10C21 15.5 14 20 12 22Z"/>
            </svg>
        </div>
        <div class="brand-text">
            <strong>CH KARDIà</strong>
            <span>Espace Infirmier</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-link <?php echo ($activePage === "dashboard") ? "active" : ""; ?>">
            <span class="nav-icon">🏠</span>
            Dashboard
        </a>
        <a href="hospitalisations.php" class="nav-link <?php echo ($activePage === "hospitalisations") ? "active" : ""; ?>">
            <span class="nav-icon">🏥</span>
            Hospitalisations
        </a>
        <a href="chambres.php" class="nav-link <?php echo ($activePage === "chambres") ? "active" : ""; ?>">
            <span class="nav-icon">🛏️</span>
            Chambres &amp; Lits
        </a>
        <a href="soins.php" class="nav-link <?php echo ($activePage === "soins") ? "active" : ""; ?>">
            <span class="nav-icon">💉</span>
            Soins infirmiers
        </a>
        <a href="patients.php" class="nav-link <?php echo ($activePage === "patients") ? "active" : ""; ?>">
            <span class="nav-icon">🧑‍🤝‍🧑</span>
            Patients &amp; Dossiers
        </a>
        <a href="profil.php" class="nav-link <?php echo ($activePage === "profil") ? "active" : ""; ?>">
            <span class="nav-icon">👤</span>
            Mon profil
        </a>
        <a href="../index.php" class="nav-link" style="margin-top: auto; opacity: 0.85;">
            <span class="nav-icon">←</span>
            Portail CH KARDIà
        </a>
        <a href="../medecin/" class="nav-link" style="opacity: 0.85;">
            <span class="nav-icon">👨‍⚕️</span>
            Espace Médecin
        </a>
        <a href="../patient/" class="nav-link" style="opacity: 0.85;">
            <span class="nav-icon">👤</span>
            Espace Patient
        </a>
        <a href="../hms.php" class="nav-link" style="opacity: 0.85;">
            <span class="nav-icon">⚙️</span>
            Administration
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="user-mini">
            <div class="user-avatar"><?php echo htmlspecialchars($initiales); ?></div>
            <div class="user-meta">
                <strong><?php echo htmlspecialchars($prenom . " " . $nom); ?></strong>
                <span><?php echo htmlspecialchars($service ?: ("Infirmier #" . (int) ($_SESSION["infirmier_id"] ?? 0))); ?></span>
            </div>
        </div>
        <a href="logout.php" class="btn btn-danger btn-block btn-sm">Déconnexion</a>
    </div>
</aside>
