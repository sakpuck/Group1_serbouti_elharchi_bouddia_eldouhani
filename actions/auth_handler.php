<?php
// actions/auth_handler.php — Connexion, Déconnexion, Inscription Patient, Changement & Réinitialisation MDP

require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../hms.php');
    exit;
}
verify_csrf();
ensure_super_admin_seeded($conn);

$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'login':
            $username = trim($_POST['username'] ?? '');
            $password = (string)($_POST['password'] ?? '');

            if ($username === '' || $password === '') {
                set_flash('error', 'Veuillez saisir votre identifiant et votre mot de passe.');
                header('Location: ../hms.php');
                exit;
            }

            $st = $conn->prepare("SELECT * FROM Utilisateur WHERE Username = ? OR Email = ? LIMIT 1");
            $st->bind_param("ss", $username, $username);
            $st->execute();
            $user = $st->get_result()->fetch_assoc();

            $settings    = get_security_settings($conn);
            $maxAttempts = max(3, (int)$settings['max_login_attempts']);
            $lockMinutes = max(1, (int)$settings['lockout_minutes']);

            if (!$user) {
                log_audit($conn, null, 'LOGIN_FAILED', 'Utilisateur', null, "Identifiant inconnu : {$username}");
                set_flash('error', 'Identifiants invalides.');
                header('Location: ../hms.php');
                exit;
            }

            if ($user['Statut'] !== 'ACTIF') {
                log_audit($conn, $user, 'LOGIN_BLOCKED_STATUS', 'Utilisateur', (int)$user['ID_Utilisateur'], "Statut : {$user['Statut']}");
                set_flash('error', 'Ce compte est actuellement ' . strtolower($user['Statut']) . '. Contactez un administrateur.');
                header('Location: ../hms.php');
                exit;
            }

            if (!empty($user['Locked_Until']) && strtotime($user['Locked_Until']) > time()) {
                set_flash('error', 'Compte temporairement verrouillé après plusieurs échecs. Réessayez plus tard.');
                header('Location: ../hms.php');
                exit;
            }

            if (!password_verify($password, $user['Password_Hash'])) {
                $attempts  = (int)$user['Failed_Attempts'] + 1;
                $lockUntil = ($attempts >= $maxAttempts) ? date('Y-m-d H:i:s', time() + $lockMinutes * 60) : null;
                $up = $conn->prepare("UPDATE Utilisateur SET Failed_Attempts = ?, Locked_Until = ? WHERE ID_Utilisateur = ?");
                $up->bind_param("isi", $attempts, $lockUntil, $user['ID_Utilisateur']);
                $up->execute();

                log_audit($conn, $user, 'LOGIN_FAILED', 'Utilisateur', (int)$user['ID_Utilisateur'], "Tentative #{$attempts}");
                set_flash('error', $lockUntil
                    ? "Trop de tentatives échouées. Compte verrouillé pendant {$lockMinutes} minutes."
                    : 'Identifiants invalides.'
                );
                header('Location: ../hms.php');
                exit;
            }

            if (password_needs_rehash($user['Password_Hash'], PASSWORD_DEFAULT)) {
                $rehash = password_hash($password, PASSWORD_DEFAULT);
                $rh = $conn->prepare("UPDATE Utilisateur SET Password_Hash = ? WHERE ID_Utilisateur = ?");
                $rh->bind_param("si", $rehash, $user['ID_Utilisateur']);
                $rh->execute();
            }

            $up = $conn->prepare("UPDATE Utilisateur SET Failed_Attempts = 0, Locked_Until = NULL, Last_Login = NOW() WHERE ID_Utilisateur = ?");
            $up->bind_param("i", $user['ID_Utilisateur']);
            $up->execute();

            establish_user_session($user);
            sync_role_module_session($conn, $user);
            log_audit($conn, $user, 'LOGIN_SUCCESS', 'Utilisateur', (int)$user['ID_Utilisateur'], 'Connexion réussie');

            if (
                (int)$user['Must_Change_Password'] === 1
                && ((int)$settings['require_initial_pw_change'] === 1 || $user['Role'] !== ROLE_SUPER_ADMIN)
            ) {
                set_flash('success', 'Connexion réussie. Veuillez définir votre nouveau mot de passe personnel.');
                header('Location: ../change_password.php');
                exit;
            }

            set_flash('success', 'Bienvenue, ' . $user['Nom_Complet'] . ' (' . role_label($user['Role']) . ').');
            header('Location: ../' . role_dashboard_url($user['Role']));
            exit;

        case 'register_patient':
            $nom        = trim($_POST['nom'] ?? '');
            $prenom     = trim($_POST['prenom'] ?? '');
            $sexe       = in_array($_POST['sexe'] ?? '', ['F', 'M'], true) ? $_POST['sexe'] : 'M';
            $dob        = trim($_POST['date_naissance'] ?? '');
            $telephone  = trim($_POST['telephone'] ?? '');
            $adresse    = trim($_POST['adresse'] ?? '');
            $email      = strtolower(trim($_POST['email'] ?? ''));
            $username   = strtolower(trim($_POST['username'] ?? ''));
            $password   = (string)($_POST['password'] ?? '');
            $confirmPw  = (string)($_POST['confirm_password'] ?? '');
            $assurance  = in_array($_POST['type_assurance'] ?? '', ['CNSS', 'CNOPS', 'PRIVEE', 'AUTRE'], true) ? $_POST['type_assurance'] : null;
            $numAssur   = trim($_POST['numero_assurance'] ?? '') ?: null;
            $travail    = in_array($_POST['type_travail'] ?? '', ['FONCTIONNAIRE PUBLIC', "FONCTIONNAIRE D'ETAT", 'PRIVE', 'AUTRE'], true) ? $_POST['type_travail'] : null;

            if (!$nom || !$prenom || !$dob || !$telephone || !$adresse || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                set_flash('error', 'Veuillez remplir tous les champs obligatoires avec une adresse email valide.');
                header('Location: ../patient/signup.php');
                exit;
            }
            if (!preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
                set_flash('error', 'Identifiant invalide (3 à 50 caractères : lettres, chiffres, . _ -).');
                header('Location: ../patient/signup.php');
                exit;
            }
            if ($password !== $confirmPw) {
                set_flash('error', 'Les mots de passe saisis ne correspondent pas.');
                header('Location: ../patient/signup.php');
                exit;
            }
            $pwErr = validate_new_password($conn, 0, $password);
            if ($pwErr !== null) {
                set_flash('error', $pwErr);
                header('Location: ../patient/signup.php');
                exit;
            }

            $conn->begin_transaction();

            // Associer à une fiche Patient existante (même téléphone + date de naissance) ou créer
            $stP = $conn->prepare("SELECT ID_Patient, Date_Naissance FROM Patient WHERE Telephone = ? LIMIT 1");
            $stP->bind_param("s", $telephone);
            $stP->execute();
            $existingP = $stP->get_result()->fetch_assoc();

            if ($existingP) {
                if ($existingP['Date_Naissance'] !== $dob) {
                    $conn->rollback();
                    set_flash('error', 'Ce numéro de téléphone est déjà enregistré avec une autre date de naissance. Contactez l’accueil.');
                    header('Location: ../patient/signup.php');
                    exit;
                }
                $patientId = (int)$existingP['ID_Patient'];
                $upP = $conn->prepare("UPDATE Patient SET Email = COALESCE(Email, ?), Adresse = ?, Type_Assurance = COALESCE(?, Type_Assurance), Numero_Assurance = COALESCE(?, Numero_Assurance) WHERE ID_Patient = ?");
                $upP->bind_param("ssssi", $email, $adresse, $assurance, $numAssur, $patientId);
                $upP->execute();
            } else {
                $insP = $conn->prepare(
                    "INSERT INTO Patient (Nom, Prenom, Sexe, Adresse, Date_Naissance, Telephone, Email, Type_Assurance, Numero_Assurance, Type_Travail)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $insP->bind_param("ssssssssss", $nom, $prenom, $sexe, $adresse, $dob, $telephone, $email, $assurance, $numAssur, $travail);
                $insP->execute();
                $patientId = (int)$insP->insert_id;
            }

            $nomComplet = $prenom . ' ' . $nom;
            $hash       = password_hash($password, PASSWORD_DEFAULT);
            $insU = $conn->prepare(
                "INSERT INTO Utilisateur
                 (Username, Email, Nom_Complet, Password_Hash, Role, Statut, Must_Change_Password, FK_ID_Patient, Password_Updated_At)
                 VALUES (?, ?, ?, ?, 'PATIENT', 'ACTIF', 0, ?, NOW())"
            );
            $insU->bind_param("ssssi", $username, $email, $nomComplet, $hash, $patientId);
            $insU->execute();
            $newUid = (int)$insU->insert_id;

            $ph = $conn->prepare("INSERT INTO Password_History (FK_ID_Utilisateur, Password_Hash, Set_Method, Changed_By) VALUES (?, ?, 'USER_SELF_CHANGE', ?)");
            $ph->bind_param("isi", $newUid, $hash, $newUid);
            $ph->execute();

            notify_user($conn, $newUid, 'Bienvenue à ' . HOSPITAL_NAME, 'Votre espace patient sécurisé est prêt. Vous pouvez demander un rendez-vous et déposer vos documents médicaux.', 'INFO');
            $conn->commit();

            $stNew = $conn->prepare("SELECT * FROM Utilisateur WHERE ID_Utilisateur = ?");
            $stNew->bind_param("i", $newUid);
            $stNew->execute();
            $freshUser = $stNew->get_result()->fetch_assoc();
            establish_user_session($freshUser);
            sync_role_module_session($conn, $freshUser);
            log_audit($conn, $freshUser, 'PATIENT_REGISTERED', 'Patient', $patientId, "Username={$username}");

            set_flash('success', 'Compte patient créé avec succès. Bienvenue à ' . HOSPITAL_NAME . ' !');
            header('Location: ../patient/dashboard.php');
            exit;

        case 'update_patient_profile':
            $user = require_role($conn, [ROLE_PATIENT]);
            $pid  = (int)$user['FK_ID_Patient'];
            $email   = strtolower(trim($_POST['email'] ?? ''));
            $adresse = trim($_POST['adresse'] ?? '');
            $assur   = in_array($_POST['type_assurance'] ?? '', ['CNSS', 'CNOPS', 'PRIVEE', 'AUTRE'], true) ? $_POST['type_assurance'] : null;
            $numA    = trim($_POST['numero_assurance'] ?? '') ?: null;
            $trav    = in_array($_POST['type_travail'] ?? '', ['FONCTIONNAIRE PUBLIC', "FONCTIONNAIRE D'ETAT", 'PRIVE', 'AUTRE'], true) ? $_POST['type_travail'] : null;

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $adresse === '') {
                set_flash('error', 'Email valide et adresse requis.');
                header('Location: ../patient/dossier.php');
                exit;
            }
            $conn->begin_transaction();
            $upP = $conn->prepare("UPDATE Patient SET Email = ?, Adresse = ?, Type_Assurance = ?, Numero_Assurance = ?, Type_Travail = ? WHERE ID_Patient = ?");
            $upP->bind_param("sssssi", $email, $adresse, $assur, $numA, $trav, $pid);
            $upP->execute();
            $upU = $conn->prepare("UPDATE Utilisateur SET Email = ? WHERE ID_Utilisateur = ?");
            $upU->bind_param("si", $email, $user['ID_Utilisateur']);
            $upU->execute();
            $conn->commit();
            log_audit($conn, $user, 'PATIENT_PROFILE_UPDATED', 'Patient', $pid);
            set_flash('success', 'Votre profil a été mis à jour.');
            header('Location: ../patient/dossier.php');
            exit;

        case 'logout':
            $user = current_user($conn);
            if ($user) {
                log_audit($conn, $user, 'LOGOUT', 'Utilisateur', (int)$user['ID_Utilisateur'], 'Déconnexion volontaire');
            }
            logout_current_session();
            set_flash('success', 'Vous avez été déconnecté en toute sécurité.');
            header('Location: ../hms.php');
            exit;

        case 'change_password':
            $user      = require_auth($conn, true);
            $currentPw = (string)($_POST['current_password'] ?? '');
            $newPw     = (string)($_POST['new_password'] ?? '');
            $confirmPw = (string)($_POST['confirm_password'] ?? '');

            if (!password_verify($currentPw, $user['Password_Hash'])) {
                set_flash('error', 'Le mot de passe actuel est incorrect.');
                header('Location: ../change_password.php');
                exit;
            }
            if ($newPw !== $confirmPw) {
                set_flash('error', 'La confirmation ne correspond pas au nouveau mot de passe.');
                header('Location: ../change_password.php');
                exit;
            }
            if ($newPw === $currentPw) {
                set_flash('error', 'Le nouveau mot de passe doit être différent de l’actuel.');
                header('Location: ../change_password.php');
                exit;
            }
            $err = validate_new_password($conn, (int)$user['ID_Utilisateur'], $newPw);
            if ($err !== null) {
                set_flash('error', $err);
                header('Location: ../change_password.php');
                exit;
            }

            $conn->begin_transaction();
            update_user_password_dynamic($conn, (int)$user['ID_Utilisateur'], $newPw, 'USER_SELF_CHANGE', (int)$user['ID_Utilisateur'], false);
            $conn->commit();

            $st = $conn->prepare("SELECT * FROM Utilisateur WHERE ID_Utilisateur = ?");
            $st->bind_param("i", $user['ID_Utilisateur']);
            $st->execute();
            $fresh = $st->get_result()->fetch_assoc();
            establish_user_session($fresh);

            log_audit($conn, $fresh, 'PASSWORD_CHANGED', 'Utilisateur', (int)$fresh['ID_Utilisateur'], 'Mot de passe mis à jour par l utilisateur');
            set_flash('success', 'Votre mot de passe a été mis à jour avec succès.');
            header('Location: ../' . role_dashboard_url($fresh['Role']));
            exit;

        case 'complete_password_reset':
            $rawToken  = trim($_POST['token'] ?? '');
            $newPw     = (string)($_POST['new_password'] ?? '');
            $confirmPw = (string)($_POST['confirm_password'] ?? '');

            if ($rawToken === '' || $newPw === '') {
                set_flash('error', 'Requête incomplète.');
                header('Location: ../reset_password.php?token=' . urlencode($rawToken));
                exit;
            }
            if ($newPw !== $confirmPw) {
                set_flash('error', 'Les mots de passe saisis ne correspondent pas.');
                header('Location: ../reset_password.php?token=' . urlencode($rawToken));
                exit;
            }

            $tokenHash = hash('sha256', $rawToken);
            $st = $conn->prepare(
                "SELECT t.*, u.Username, u.Role, u.Statut AS UserStatut
                 FROM Password_Reset_Token t
                 JOIN Utilisateur u ON t.FK_ID_Utilisateur = u.ID_Utilisateur
                 WHERE t.Token_Hash = ? AND t.Status = 'PENDING' AND t.Expires_At > NOW()
                 LIMIT 1"
            );
            $st->bind_param("s", $tokenHash);
            $st->execute();
            $tok = $st->get_result()->fetch_assoc();

            if (!$tok || $tok['UserStatut'] !== 'ACTIF') {
                set_flash('error', 'Ce lien de réinitialisation est invalide, expiré ou le compte est inactif.');
                header('Location: ../hms.php');
                exit;
            }

            $targetUid = (int)$tok['FK_ID_Utilisateur'];
            $err = validate_new_password($conn, $targetUid, $newPw);
            if ($err !== null) {
                set_flash('error', $err);
                header('Location: ../reset_password.php?token=' . urlencode($rawToken));
                exit;
            }

            $conn->begin_transaction();
            update_user_password_dynamic($conn, $targetUid, $newPw, 'RESET_TOKEN', $targetUid, false);
            $upTok = $conn->prepare("UPDATE Password_Reset_Token SET Status = 'USED', Used_At = NOW() WHERE ID_Token = ?");
            $upTok->bind_param("i", $tok['ID_Token']);
            $upTok->execute();
            $conn->commit();

            log_audit($conn, ['ID_Utilisateur' => $targetUid, 'Username' => $tok['Username'], 'Role' => $tok['Role']], 'PASSWORD_RESET_COMPLETED', 'Utilisateur', $targetUid, 'Mot de passe défini via lien sécurisé');
            set_flash('success', 'Votre nouveau mot de passe a été enregistré. Vous pouvez maintenant vous connecter.');
            header('Location: ../hms.php');
            exit;

        case 'mark_notification_read':
            $user = require_auth($conn);
            $nid  = (int)($_POST['notification_id'] ?? 0);
            $st   = $conn->prepare("UPDATE Notification SET Is_Read = 1 WHERE ID_Notification = ? AND FK_ID_Utilisateur = ?");
            $st->bind_param("ii", $nid, $user['ID_Utilisateur']);
            $st->execute();
            $redir = basename($_POST['redirect'] ?? role_dashboard_url($user['Role']));
            header('Location: ../' . $redir);
            exit;

        default:
            set_flash('error', 'Action d’authentification non reconnue.');
            header('Location: ../hms.php');
            exit;
    }
} catch (Throwable $e) {
    try { $conn->rollback(); } catch (Throwable $_) {}
    $msg = ($e instanceof mysqli_sql_exception && $e->getCode() === 1062)
        ? 'Cet identifiant, cette adresse email ou ce compte patient est déjà enregistré.'
        : 'Une erreur interne est survenue lors du traitement de votre demande.';
    error_log('[KARDIA AUTH ERROR] ' . $e->getMessage());
    set_flash('error', $msg);
    header('Location: ' . ($action === 'register_patient' ? '../patient/signup.php' : '../hms.php'));
    exit;
}
