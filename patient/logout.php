<?php
session_start();
unset(
    $_SESSION["patient_id"],
    $_SESSION["patient_nom"],
    $_SESSION["patient_prenom"],
    $_SESSION["patient_email"],
    $_SESSION["auth_user_id"],
    $_SESSION["auth_role"],
    $_SESSION["auth_session_ver"],
    $_SESSION["last_activity"]
);
header('Location: login.php');
exit;
