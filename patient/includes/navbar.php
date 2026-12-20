<?php
// includes/navbar.php
// Menu latéral commun inclus sur toutes les pages de l'Espace Patient
// (Chapitre 3 : include("navbar.php") + $_SESSION)

$activePage = $activePage ?? "";
$prenom = $_SESSION["patient_prenom"] ?? "Patient";
$nom    = $_SESSION["patient_nom"] ?? "";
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
            <span>Espace Patient</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-link <?php echo ($activePage === "dashboard") ? "active" : ""; ?>">
            <span class="nav-icon">🏠</span>
            Dashboard
        </a>
        <a href="rendez_vous.php" class="nav-link <?php echo ($activePage === "rendez_vous") ? "active" : ""; ?>">
            <span class="nav-icon">📅</span>
            Mes rendez-vous
        </a>
        <a href="consultations.php" class="nav-link <?php echo ($activePage === "consultations") ? "active" : ""; ?>">
            <span class="nav-icon">🩺</span>
            Mes consultations
        </a>
        <a href="factures.php" class="nav-link <?php echo ($activePage === "factures") ? "active" : ""; ?>">
            <span class="nav-icon">🧾</span>
            Mes factures
        </a>
        <a href="dossier.php" class="nav-link <?php echo ($activePage === "dossier") ? "active" : ""; ?>">
            <span class="nav-icon">📁</span>
            Mon dossier
        </a>
        <a href="../index.php" class="nav-link" style="margin-top: auto; opacity: 0.85;">
            <span class="nav-icon">←</span>
            Portail CH KARDIà
        </a>
        <a href="../medecin/" class="nav-link" style="opacity: 0.85;">
            <span class="nav-icon">👨‍⚕️</span>
            Espace Médecin
        </a>
        <a href="../infirmier/" class="nav-link" style="opacity: 0.85;">
            <span class="nav-icon">💉</span>
            Espace Infirmier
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
                <span>Patient #<?php echo (int) ($_SESSION["patient_id"] ?? 0); ?></span>
            </div>
        </div>
        <a href="logout.php" class="btn btn-danger btn-block btn-sm">Déconnexion</a>
    </div>
</aside>
