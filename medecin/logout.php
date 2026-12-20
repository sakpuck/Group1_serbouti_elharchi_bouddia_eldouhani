<?php
session_start();
unset(
    $_SESSION['medecin'],
    $_SESSION['auth_user_id'],
    $_SESSION['auth_role'],
    $_SESSION['auth_session_ver'],
    $_SESSION['last_activity']
);
header('Location: login.php');
exit;
