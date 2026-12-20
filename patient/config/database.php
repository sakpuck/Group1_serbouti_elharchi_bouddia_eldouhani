<?php
// patient/config/database.php
require_once __DIR__ . '/../../config/env.php';

$servername = env_val('HMS_DB_HOST', 'localhost');
$username   = env_val('HMS_DB_USER', 'root');
$password   = getenv('HMS_DB_PASS') !== false ? (string)getenv('HMS_DB_PASS') : '';
$dbname     = env_val('HMS_DB_NAME', 'hopital');
$port       = (int)env_val('HMS_DB_PORT', '3306');

$conn = mysqli_connect($servername, $username, $password, $dbname, $port);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8mb4");

// Pont de session automatique si le patient s'est connecté via ../hms.php
if (session_status() === PHP_SESSION_ACTIVE && empty($_SESSION['patient_id']) && !empty($_SESSION['auth_user_id']) && ($_SESSION['auth_role'] ?? '') === 'PATIENT') {
    $stB = $conn->prepare(
        "SELECT p.ID_Patient, p.Nom, p.Prenom, COALESCE(p.Email, u.Email) AS Email
         FROM Utilisateur u JOIN patient p ON p.ID_Patient = u.FK_ID_Patient
         WHERE u.ID_Utilisateur = ? AND u.Statut = 'ACTIF' LIMIT 1"
    );
    if ($stB) {
        $uid = (int)$_SESSION['auth_user_id'];
        $stB->bind_param("i", $uid);
        $stB->execute();
        if ($bp = mysqli_fetch_assoc($stB->get_result())) {
            $_SESSION['patient_id']     = (int)$bp['ID_Patient'];
            $_SESSION['patient_nom']    = $bp['Nom'];
            $_SESSION['patient_prenom'] = $bp['Prenom'];
            $_SESSION['patient_email']  = $bp['Email'] ?? '';
        }
        $stB->close();
    }
}
?>
