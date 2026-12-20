<?php
// actions/user_handler.php — Gestion RBAC des comptes, mots de passe dynamiques, affectations & sécurité

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../hms.php');
    exit;
}
verify_csrf();

$actor   = require_role($conn, [ROLE_SUPER_ADMIN, ROLE_ADMIN]);
$isSuper = ($actor['Role'] === ROLE_SUPER_ADMIN);
$action  = $_POST['action'] ?? '';
$tab     = preg_replace('/[^a-z_]/', '', $_POST['redirect_tab'] ?? 'users');
$backUrl = '../' . role_dashboard_url($actor['Role']) . '?tab=' . $tab;

try {
    switch ($action) {
        case 'create_user':
            $username   = strtolower(trim($_POST['username'] ?? ''));
            $nomComplet = trim($_POST['nom_complet'] ?? '');
            $email      = strtolower(trim($_POST['email'] ?? '')) ?: ($username . '@' . HOSPITAL_EMAIL_DOMAIN);
            $role       = $_POST['role'] ?? '';
            $fkMed      = !empty($_POST['fk_medecin']) ? (int)$_POST['fk_medecin'] : null;
            $fkInf      = !empty($_POST['fk_infirmier']) ? (int)$_POST['fk_infirmier'] : null;
            $credMode   = $_POST['credential_mode'] ?? 'reset_link';

            if (!preg_match('/^[a-z0-9._-]{3,50}$/', $username) || $nomComplet === '') {
                throw new Exception('Identifiant invalide (3–50 caractères alphanumériques, . _ -) ou nom manquant.');
            }
            if ($role === ROLE_SUPER_ADMIN) {
                throw new Exception('Création d’un autre Super Administrateur strictement interdite.');
            }

            $allowedRoles = $isSuper
                ? [ROLE_ADMIN, ROLE_MEDECIN, ROLE_INFIRMIER]
                : [ROLE_MEDECIN, ROLE_INFIRMIER];

            if (!in_array($role, $allowedRoles, true)) {
                log_audit($conn, $actor, 'PRIVILEGE_ESCALATION_BLOCKED', 'Utilisateur', null, "Tentative création rôle {$role}");
                throw new Exception('Vous n’êtes pas autorisé à créer un compte avec ce rôle.');
            }

            if ($role !== ROLE_MEDECIN)   { $fkMed = null; }
            if ($role !== ROLE_INFIRMIER) { $fkInf = null; }
            if ($role === ROLE_MEDECIN && !$fkMed)   throw new Exception('Veuillez associer ce compte Médecin à un praticien existant.');
            if ($role === ROLE_INFIRMIER && !$fkInf) throw new Exception('Veuillez associer ce compte Infirmier à un infirmier existant.');
            if (!$isSuper) $credMode = 'reset_link';

            $conn->begin_transaction();

            if ($credMode === 'temp_password' && $isSuper) {
                $tempPassword = generate_secure_temp_password(12);
                $hash         = password_hash($tempPassword, PASSWORD_DEFAULT);
            } else {
                $hash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
            }

            $ins = $conn->prepare(
                "INSERT INTO Utilisateur
                 (Username, Email, Nom_Complet, Password_Hash, Role, Statut, Must_Change_Password, FK_ID_Medecin, FK_ID_Infirmier, Created_By, Password_Updated_At)
                 VALUES (?, ?, ?, ?, ?, 'ACTIF', 1, ?, ?, ?, NOW())"
            );
            $ins->bind_param("sssssiii", $username, $email, $nomComplet, $hash, $role, $fkMed, $fkInf, $actor['ID_Utilisateur']);
            $ins->execute();
            $newUid = (int)$ins->insert_id;

            $tokInfo = null;
            if ($credMode === 'temp_password' && $isSuper) {
                $ph = $conn->prepare("INSERT INTO Password_History (FK_ID_Utilisateur, Password_Hash, Set_Method, Changed_By) VALUES (?, ?, 'SUPER_ADMIN_TEMP', ?)");
                $ph->bind_param("isi", $newUid, $hash, $actor['ID_Utilisateur']);
                $ph->execute();

                set_one_time_secret([
                    'type'     => 'temp_password',
                    'username' => $username,
                    'role'     => role_label($role),
                    'value'    => $tempPassword,
                    'note'     => 'Mot de passe temporaire dynamique (changement obligatoire imposé à la 1re connexion). Il ne sera plus affiché.',
                ]);
            } else {
                $tokInfo = create_password_reset_token($conn, $newUid, (int)$actor['ID_Utilisateur'], 'INVITE');
                set_one_time_secret([
                    'type'       => 'reset_link',
                    'username'   => $username,
                    'role'       => role_label($role),
                    'value'      => $tokInfo['url'],
                    'expires_at' => $tokInfo['expires_at'],
                    'note'       => "Lien d'activation dynamique (expire le {$tokInfo['expires_at']}). L'utilisateur définira son propre mot de passe.",
                ]);
            }

            notify_user($conn, $newUid, 'Bienvenue à ' . HOSPITAL_NAME, 'Votre compte ' . role_label($role) . " ({$email}) a été créé.", 'INFO');
            log_audit($conn, $actor, 'USER_CREATED', 'Utilisateur', $newUid, "Username={$username}, Email={$email}, Role={$role}, Mode={$credMode}");
            $conn->commit();

            if ($tokInfo && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                send_password_reset_email($conn, $email, $username, $tokInfo['url'], 'INVITE');
            }

            set_flash('success', "Compte « {$username} » ({$email} — " . role_label($role) . ') créé avec succès.');
            break;

        case 'update_user':
            $targetId   = (int)($_POST['user_id'] ?? 0);
            $nomComplet = trim($_POST['nom_complet'] ?? '');
            $email      = strtolower(trim($_POST['email'] ?? '')) ?: null;
            $newRole    = $_POST['role'] ?? '';

            $st = $conn->prepare("SELECT * FROM Utilisateur WHERE ID_Utilisateur = ?");
            $st->bind_param("i", $targetId);
            $st->execute();
            $target = $st->get_result()->fetch_assoc();
            if (!$target) throw new Exception('Utilisateur introuvable.');

            if ($target['Role'] === ROLE_SUPER_ADMIN && !$isSuper) {
                log_audit($conn, $actor, 'PRIVILEGE_ESCALATION_BLOCKED', 'Utilisateur', $targetId, 'Admin a tenté de modifier SUPER_ADMIN');
                throw new Exception('Action interdite sur le compte Super Administrateur.');
            }
            if (!$isSuper && $target['Role'] === ROLE_ADMIN) {
                throw new Exception('Un Administrateur ne peut pas modifier un autre Administrateur.');
            }
            if ($target['Role'] === ROLE_SUPER_ADMIN) {
                $newRole = ROLE_SUPER_ADMIN;
            } elseif ($target['Role'] === ROLE_PATIENT) {
                $newRole = ROLE_PATIENT;
            } else {
                if ($newRole === ROLE_SUPER_ADMIN) throw new Exception('Promotion au rang de Super Administrateur strictement interdite.');
                $allowedRoles = $isSuper ? [ROLE_ADMIN, ROLE_MEDECIN, ROLE_INFIRMIER] : [ROLE_MEDECIN, ROLE_INFIRMIER];
                if (!in_array($newRole, $allowedRoles, true)) throw new Exception('Attribution de rôle non autorisée.');
            }

            $up = $conn->prepare("UPDATE Utilisateur SET Nom_Complet = ?, Email = ?, Role = ? WHERE ID_Utilisateur = ?");
            $up->bind_param("sssi", $nomComplet, $email, $newRole, $targetId);
            $up->execute();
            log_audit($conn, $actor, 'USER_UPDATED', 'Utilisateur', $targetId, "Nom={$nomComplet}, Role={$newRole}");
            set_flash('success', 'Informations du compte mises à jour.');
            break;

        case 'set_user_status':
            $targetId = (int)($_POST['user_id'] ?? 0);
            $status   = $_POST['statut'] ?? '';
            if (!in_array($status, ['ACTIF', 'INACTIF', 'SUSPENDU'], true)) throw new Exception('Statut invalide.');

            $st = $conn->prepare("SELECT * FROM Utilisateur WHERE ID_Utilisateur = ?");
            $st->bind_param("i", $targetId);
            $st->execute();
            $target = $st->get_result()->fetch_assoc();
            if (!$target) throw new Exception('Utilisateur introuvable.');
            if ($target['Role'] === ROLE_SUPER_ADMIN) throw new Exception('Le compte Super Administrateur ne peut pas être désactivé ou suspendu.');
            if (!$isSuper && $target['Role'] === ROLE_ADMIN) throw new Exception('Un Administrateur ne peut pas modifier le statut d’un autre Administrateur.');

            $bump = ($status !== 'ACTIF') ? ', Session_Version = Session_Version + 1' : '';
            $up = $conn->prepare("UPDATE Utilisateur SET Statut = ?{$bump} WHERE ID_Utilisateur = ?");
            $up->bind_param("si", $status, $targetId);
            $up->execute();
            log_audit($conn, $actor, 'USER_STATUS_CHANGED', 'Utilisateur', $targetId, "Statut -> {$status}");
            set_flash('success', "Statut du compte « {$target['Username']} » changé en {$status}.");
            break;

        case 'super_reset_password':
            if (!$isSuper) {
                log_audit($conn, $actor, 'PRIVILEGE_ESCALATION_BLOCKED', 'Utilisateur', (int)($_POST['user_id'] ?? 0), 'Admin a tenté super_reset_password');
                throw new Exception('Réservé au Super Administrateur.');
            }
            $targetId = (int)($_POST['user_id'] ?? 0);
            if ($targetId === (int)$actor['ID_Utilisateur']) throw new Exception('Utilisez « Mot de passe & Sécurité » pour votre propre compte.');

            $st = $conn->prepare("SELECT * FROM Utilisateur WHERE ID_Utilisateur = ?");
            $st->bind_param("i", $targetId);
            $st->execute();
            $target = $st->get_result()->fetch_assoc();
            if (!$target) throw new Exception('Utilisateur introuvable.');

            $tempPassword = generate_secure_temp_password(12);
            $conn->begin_transaction();
            update_user_password_dynamic($conn, $targetId, $tempPassword, 'SUPER_ADMIN_TEMP', (int)$actor['ID_Utilisateur'], true);
            $conn->commit();

            set_one_time_secret([
                'type'     => 'temp_password',
                'username' => $target['Username'],
                'role'     => role_label($target['Role']),
                'value'    => $tempPassword,
                'note'     => 'Nouveau mot de passe temporaire dynamique (sessions précédentes révoquées; changement imposé au prochain login).',
            ]);
            notify_user($conn, $targetId, 'Réinitialisation de sécurité', 'Un mot de passe temporaire a été émis par le Super Administrateur.', 'ALERTE');
            log_audit($conn, $actor, 'SUPER_ADMIN_TEMP_PASSWORD_ISSUED', 'Utilisateur', $targetId, "Target={$target['Username']}");
            set_flash('success', "Mot de passe temporaire généré pour « {$target['Username']} ».");
            break;

        case 'initiate_password_reset':
            $targetId = (int)($_POST['user_id'] ?? 0);
            $st = $conn->prepare("SELECT * FROM Utilisateur WHERE ID_Utilisateur = ?");
            $st->bind_param("i", $targetId);
            $st->execute();
            $target = $st->get_result()->fetch_assoc();
            if (!$target) throw new Exception('Utilisateur introuvable.');
            if ($target['Role'] === ROLE_SUPER_ADMIN) throw new Exception('Action interdite sur le Super Administrateur.');
            if (!$isSuper && $target['Role'] === ROLE_ADMIN) throw new Exception('Action interdite sur un autre Administrateur.');

            $conn->begin_transaction();
            $up = $conn->prepare("UPDATE Utilisateur SET Must_Change_Password = 1, Session_Version = Session_Version + 1 WHERE ID_Utilisateur = ?");
            $up->bind_param("i", $targetId);
            $up->execute();
            $tokInfo = create_password_reset_token($conn, $targetId, (int)$actor['ID_Utilisateur'], 'RESET');
            $conn->commit();

            if (!empty($target['Email'])) {
                send_password_reset_email($conn, $target['Email'], $target['Username'], $tokInfo['url'], 'RESET');
            }

            set_one_time_secret([
                'type'       => 'reset_link',
                'username'   => $target['Username'],
                'role'       => role_label($target['Role']),
                'value'      => $tokInfo['url'],
                'expires_at' => $tokInfo['expires_at'],
                'note'       => "Lien sécurisé dynamique (valide {$tokInfo['ttl_hours']}h, usage unique). Sessions existantes révoquées.",
            ]);
            notify_user($conn, $targetId, 'Demande de réinitialisation de mot de passe', 'Une procédure de réinitialisation a été initiée pour votre compte.', 'ALERTE');
            log_audit($conn, $actor, 'PASSWORD_RESET_LINK_ISSUED', 'Utilisateur', $targetId, "Target={$target['Username']}");
            set_flash('success', "Lien sécurisé de réinitialisation généré pour « {$target['Username']} ».");
            break;

        case 'revoke_sessions':
            $targetId = (int)($_POST['user_id'] ?? 0);
            $st = $conn->prepare("SELECT * FROM Utilisateur WHERE ID_Utilisateur = ?");
            $st->bind_param("i", $targetId);
            $st->execute();
            $target = $st->get_result()->fetch_assoc();
            if (!$target) throw new Exception('Utilisateur introuvable.');
            if (!$isSuper && in_array($target['Role'], [ROLE_SUPER_ADMIN, ROLE_ADMIN], true)) throw new Exception('Révocation non autorisée sur ce compte.');

            $up = $conn->prepare("UPDATE Utilisateur SET Session_Version = Session_Version + 1 WHERE ID_Utilisateur = ?");
            $up->bind_param("i", $targetId);
            $up->execute();
            log_audit($conn, $actor, 'SESSIONS_REVOKED', 'Utilisateur', $targetId, "Target={$target['Username']}");
            set_flash('success', "Sessions actives de « {$target['Username']} » révoquées.");
            break;

        case 'update_security_settings':
            if (!$isSuper) {
                log_audit($conn, $actor, 'PRIVILEGE_ESCALATION_BLOCKED', 'SecuritySettings', null, 'Admin a tenté update_security_settings');
                throw new Exception('Réservé au Super Administrateur.');
            }
            $bounds = [
                'min_password_length'       => [8, 32],
                'reset_token_ttl_hours'     => [1, 168],
                'session_timeout_minutes'   => [10, 480],
                'max_login_attempts'        => [3, 15],
                'lockout_minutes'           => [1, 120],
                'require_initial_pw_change' => [0, 1],
                'password_history_depth'    => [1, 10],
                'review_invite_delay_hours' => [1, 48],
                'reminder_48h_enabled'      => [0, 1],
                'reminder_24h_enabled'      => [0, 1],
            ];
            $up = $conn->prepare("INSERT INTO System_Security_Settings (Setting_Key, Setting_Value, Updated_By) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE Setting_Value = VALUES(Setting_Value), Updated_By = VALUES(Updated_By)");
            foreach ($bounds as $key => [$min, $max]) {
                if (isset($_POST[$key])) {
                    $val = (string)max($min, min($max, (int)$_POST[$key]));
                    $up->bind_param("ssi", $key, $val, $actor['ID_Utilisateur']);
                    $up->execute();
                }
            }
            log_audit($conn, $actor, 'SECURITY_SETTINGS_UPDATED', 'System_Security_Settings', null, 'Politique de sécurité & automatisation MAJ');
            set_flash('success', 'Paramètres de sécurité et d’automatisation enregistrés.');
            break;

        case 'assign_patient':
            $pid  = (int)($_POST['fk_patient'] ?? 0);
            $mid  = !empty($_POST['fk_medecin']) ? (int)$_POST['fk_medecin'] : null;
            $iid  = !empty($_POST['fk_infirmier']) ? (int)$_POST['fk_infirmier'] : null;
            $inst = trim($_POST['instructions_soin'] ?? '');
            if ($pid <= 0 || (!$mid && !$iid)) throw new Exception('Choisissez un patient et au moins un soignant.');

            $ins = $conn->prepare("INSERT INTO Patient_Assignment (FK_ID_Patient, FK_ID_Medecin, FK_ID_Infirmier, Instructions_Soin, Assigned_By) VALUES (?, ?, ?, ?, ?)");
            $ins->bind_param("iiisi", $pid, $mid, $iid, $inst, $actor['ID_Utilisateur']);
            $ins->execute();
            log_audit($conn, $actor, 'PATIENT_ASSIGNED', 'Patient', $pid, "Medecin={$mid}, Infirmier={$iid}");
            set_flash('success', 'Affectation patient enregistrée.');
            break;

        case 'close_assignment':
            $aid = (int)($_POST['assignment_id'] ?? 0);
            $up  = $conn->prepare("UPDATE Patient_Assignment SET Statut = 'TERMINE' WHERE ID_Assignment = ?");
            $up->bind_param("i", $aid);
            $up->execute();
            log_audit($conn, $actor, 'ASSIGNMENT_CLOSED', 'Patient_Assignment', $aid);
            set_flash('success', 'Affectation clôturée.');
            break;

        case 'add_garde':
            $iid     = (int)($_POST['fk_infirmier'] ?? 0);
            $service = trim($_POST['service'] ?? '');
            $dateG   = $_POST['date_garde'] ?? '';
            $creneau = $_POST['creneau'] ?? 'MATIN (07h-15h)';
            $notes   = trim($_POST['notes'] ?? '');
            if (!in_array($creneau, ['MATIN (07h-15h)', 'SOIR (15h-23h)', 'NUIT (23h-07h)'], true)) throw new Exception('Créneau invalide.');
            $ins = $conn->prepare("INSERT INTO Garde_Infirmier (FK_ID_Infirmier, Service, Date_Garde, Creneau, Notes) VALUES (?, ?, ?, ?, ?)");
            $ins->bind_param("issss", $iid, $service, $dateG, $creneau, $notes);
            $ins->execute();
            log_audit($conn, $actor, 'GARDE_SCHEDULED', 'Infirmier', $iid, "{$dateG} {$creneau}");
            set_flash('success', 'Garde infirmière planifiée.');
            break;

        default:
            set_flash('error', 'Action administrative non reconnue.');
    }
} catch (Throwable $e) {
    try { $conn->rollback(); } catch (Throwable $_) {}
    $msg = ($e instanceof mysqli_sql_exception && $e->getCode() === 1062)
        ? 'Conflit d’unicité : cet identifiant, email ou lien Médecin/Infirmier est déjà attribué.'
        : $e->getMessage();
    set_flash('error', $msg);
}

header("Location: {$backUrl}");
exit;
