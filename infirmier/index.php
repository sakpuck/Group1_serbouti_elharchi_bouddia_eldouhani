<?php
// infirmier/index.php
session_start();

if (isset($_SESSION["infirmier_id"])) {
    header("Location: dashboard.php");
} else {
    header("Location: login.php");
}
exit;
?>
