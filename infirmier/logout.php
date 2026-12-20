<?php
session_start();
unset(
    $_SESSION["infirmier_id"],
    $_SESSION["infirmier_nom"],
    $_SESSION["infirmier_prenom"],
    $_SESSION["infirmier_email"],
    $_SESSION["infirmier_service"],
    $_SESSION["auth_user_id"],
    $_SESSION["auth_role"],
    $_SESSION["auth_session_ver"],
    $_SESSION["last_activity"]
);
header("Location: login.php");
exit;
