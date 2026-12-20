<?php
// infirmier/config/database.php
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

// Pont de session automatique si l'infirmier s'est connecté via ../hms.php
if (session_status() === PHP_SESSION_ACTIVE && empty($_SESSION['infirmier_id']) && !empty($_SESSION['auth_user_id']) && ($_SESSION['auth_role'] ?? '') === 'INFIRMIER') {
    $stB = $conn->prepare(
        "SELECT i.ID_Infirmier, i.Nom, i.Prenom, COALESCE(i.Email, u.Email) AS Email, i.Service
         FROM Utilisateur u JOIN infirmier i ON i.ID_Infirmier = u.FK_ID_Infirmier
         WHERE u.ID_Utilisateur = ? AND u.Statut = 'ACTIF' LIMIT 1"
    );
    if ($stB) {
        $uid = (int)$_SESSION['auth_user_id'];
        $stB->bind_param("i", $uid);
        $stB->execute();
        if ($bi = mysqli_fetch_assoc($stB->get_result())) {
            $_SESSION['infirmier_id']      = (int)$bi['ID_Infirmier'];
            $_SESSION['infirmier_nom']     = $bi['Nom'];
            $_SESSION['infirmier_prenom']  = $bi['Prenom'];
            $_SESSION['infirmier_email']   = $bi['Email'] ?? '';
            $_SESSION['infirmier_service'] = $bi['Service'] ?? '';
        }
        $stB->close();
    }
}
?>
