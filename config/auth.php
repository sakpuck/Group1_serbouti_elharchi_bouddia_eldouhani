<?php
// config/auth.php — Moteur RBAC 5 rôles (Super Admin, Admin, Médecin, Infirmier, Patient),
//                   Authentification dynamique, Politique de sécurité, Scope médical & Audit

require_once __DIR__ . '/db.php';

const ROLE_SUPER_ADMIN = 'SUPER_ADMIN';
const ROLE_ADMIN       = 'ADMIN';
const ROLE_MEDECIN     = 'MEDECIN';
const ROLE_INFIRMIER   = 'INFIRMIER';
const ROLE_PATIENT     = 'PATIENT';

// Hash bcrypt salé initial du Super Administrateur unique (jamais stocké en clair)
const SUPER_ADMIN_INITIAL_SEED_HASH = '$2y$10$Hfob6dOcB6y7XScLUnKa8uGa2GGDSr0xFe8.UK7ywqPzO/18B8QCK';

function role_permissions_map(): array {
    return [
        ROLE_SUPER_ADMIN => [
            'users.view', 'users.create_admin', 'users.create_clinical',
            'users.edit_all', 'users.toggle_all', 'users.reset_password_direct',
            'users.initiate_reset', 'users.revoke_sessions',
            'security.manage', 'audit.view', 'emails.manage', 'reviews.manage', 'cron.run',
            'hospital.manage_patients', 'hospital.manage_rdv',
            'hospital.manage_hosp', 'hospital.manage_factures',
            'hospital.manage_pharmacie', 'hospital.manage_personnel',
            'hospital.manage_specialites', 'hospital.manage_assignments',
            'hospital.manage_gardes', 'hospital.view_clinique',
        ],
        ROLE_ADMIN => [
            'users.view', 'users.create_clinical',
            'users.edit_clinical', 'users.toggle_clinical',
            'users.initiate_reset', 'users.revoke_sessions',
            'emails.manage', 'reviews.manage',
            'hospital.manage_patients', 'hospital.manage_rdv',
            'hospital.manage_hosp', 'hospital.manage_factures',
            'hospital.manage_pharmacie', 'hospital.manage_personnel',
            'hospital.manage_specialites', 'hospital.manage_assignments',
            'hospital.manage_gardes',
        ],
        ROLE_MEDECIN => [
            'doctor.dashboard', 'doctor.view_assigned_patients',
            'doctor.manage_consultations', 'doctor.manage_prescriptions',
            'doctor.manage_dossiers', 'doctor.manage_exams',
            'doctor.manage_own_rdv', 'doctor.triage_rdv',
            'doctor.manage_schedule', 'doctor.create_referral',
            'documents.view_assigned',
        ],
        ROLE_INFIRMIER => [
            'nurse.dashboard', 'nurse.view_assigned_patients',
            'nurse.record_vitals', 'nurse.record_soins',
            'nurse.administer_meds', 'nurse.view_gardes',
            'documents.view_care',
        ],
        ROLE_PATIENT => [
            'patient.dashboard', 'patient.book_rdv',
            'patient.view_own_records', 'patient.upload_documents',
            'patient.respond_reschedule', 'patient.submit_review',
        ],
    ];
}

function role_label(string $role): string {
    return [
        ROLE_SUPER_ADMIN => 'Super Administrateur',
        ROLE_ADMIN       => 'Administrateur',
        ROLE_MEDECIN     => 'Médecin',
        ROLE_INFIRMIER   => 'Infirmier / Infirmière',
        ROLE_PATIENT     => 'Patient',
    ][$role] ?? $role;
}

function role_dashboard_url(string $role): string {
    return [
        ROLE_SUPER_ADMIN => 'dashboard_super_admin.php',
        ROLE_ADMIN       => 'dashboard_admin.php',
        ROLE_MEDECIN     => 'medecin/dashboard.php',
        ROLE_INFIRMIER   => 'infirmier/dashboard.php',
        ROLE_PATIENT     => 'patient/dashboard.php',
    ][$role] ?? 'hms.php';
}

function has_permission(?array $user, string $permission): bool {
    if (!$user || ($user['Statut'] ?? '') !== 'ACTIF') {
        return false;
    }
    $perms = role_permissions_map()[$user['Role']] ?? [];
    return in_array($permission, $perms, true);
}   

function rbac_tables_ready(mysqli $conn): bool {
    return table_exists($conn, 'Utilisateur');
}

function v2_tables_ready(mysqli $conn): bool {
    return table_exists($conn, 'Appointment_Intake') && table_exists($conn, 'Medical_Document');
}

/**
 * Initialise le Super Administrateur unique côté serveur (domaine @kardia-ho.ma).
 */ 
function ensure_super_admin_seeded(mysqli $conn): void {
    if (!rbac_tables_ready($conn)) {
        return;
    }
    $res = $conn->query("SELECT COUNT(*) AS c FROM Utilisateur WHERE Role = 'SUPER_ADMIN'");
    if ((int)$res->fetch_assoc()['c'] > 0) {
        return;
    }
    $hash  = SUPER_ADMIN_INITIAL_SEED_HASH;
    $email = 'superadmin@' . HOSPITAL_EMAIL_DOMAIN;
    $st = $conn->prepare(
        "INSERT IGNORE INTO Utilisateur
         (Username, Email, Nom_Complet, Password_Hash, Role, Statut, Must_Change_Password, Password_Updated_At)
         VALUES ('superadmin', ?, 'Super Administrateur KARDIà', ?, 'SUPER_ADMIN', 'ACTIF', 1, NOW())"
    );
    $st->bind_param("ss", $email, $hash);
    $st->execute();
    if ($st->insert_id > 0) {
        $uid = (int)$st->insert_id;
        $ph = $conn->prepare("INSERT INTO Password_History (FK_ID_Utilisateur, Password_Hash, Set_Method) VALUES (?, ?, 'INITIAL_SEED')");
        $ph->bind_param("is", $uid, $hash);
        $ph->execute();
    }
}

function get_security_settings(mysqli $conn): array {
    $defaults = [
        'min_password_length'       => 8,
        'reset_token_ttl_hours'     => 24,
        'session_timeout_minutes'   => 60,
        'max_login_attempts'        => 5,
        'lockout_minutes'           => 15,
        'require_initial_pw_change' => 1,
        'password_history_depth'    => 3,
        'review_invite_delay_hours' => 3,
        'reminder_48h_enabled'      => 1,
        'reminder_24h_enabled'      => 1,
    ];
    if (!table_exists($conn, 'System_Security_Settings')) {
        return $defaults;
    }
    try {
        $rows = $conn->query("SELECT Setting_Key, Setting_Value FROM System_Security_Settings")->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as $row) {
            if (array_key_exists($row['Setting_Key'], $defaults)) {
                $defaults[$row['Setting_Key']] = (int)$row['Setting_Value'];
            }
        }
    } catch (Throwable $e) {
    }
    return $defaults;
}

function current_user(mysqli $conn): ?array {
    if (empty($_SESSION['auth_user_id']) || !rbac_tables_ready($conn)) {
        return null;
    }
    $settings = get_security_settings($conn);
    $timeoutSec = max(5, (int)$settings['session_timeout_minutes']) * 60;
    if (!empty($_SESSION['last_activity']) && (time() - (int)$_SESSION['last_activity']) > $timeoutSec) {
        logout_current_session();
        set_flash('error', 'Votre session a expiré pour inactivité. Veuillez vous reconnecter.');
        return null;
    }

    $uid = (int)$_SESSION['auth_user_id'];
    $st = $conn->prepare("SELECT * FROM Utilisateur WHERE ID_Utilisateur = ? LIMIT 1");
    $st->bind_param("i", $uid);
    $st->execute();
    $user = $st->get_result()->fetch_assoc();

    if (!$user || $user['Statut'] !== 'ACTIF') {
        logout_current_session();
        return null;
    }
    if ((int)($_SESSION['auth_session_ver'] ?? -1) !== (int)$user['Session_Version']) {
        logout_current_session();
        set_flash('error', 'Votre session a été révoquée ou votre mot de passe a été modifié.');
        return null;
    }

    $_SESSION['last_activity'] = time();
    return $user;
}

function establish_user_session(array $user): void {
    session_regenerate_id(true);
    $_SESSION['auth_user_id']     = (int)$user['ID_Utilisateur'];
    $_SESSION['auth_role']        = $user['Role'];
    $_SESSION['auth_session_ver'] = (int)$user['Session_Version'];
    $_SESSION['last_activity']    = time();
}

function logout_current_session(): void {
    unset(
        $_SESSION['auth_user_id'],
        $_SESSION['auth_role'],
        $_SESSION['auth_session_ver'],
        $_SESSION['last_activity'],
        $_SESSION['hms_auth'],
        $_SESSION['medecin'],
        $_SESSION['patient_id'],
        $_SESSION['patient_nom'],
        $_SESSION['patient_prenom'],
        $_SESSION['patient_email'],
        $_SESSION['infirmier_id'],
        $_SESSION['infirmier_nom'],
        $_SESSION['infirmier_prenom'],
        $_SESSION['infirmier_email'],
        $_SESSION['infirmier_service']
    );
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

function require_auth(mysqli $conn, bool $allowForcedPasswordPage = false): array {
    $user = current_user($conn);
    if (!$user) {
        header('Location: hms.php');
        exit;
    }
    $settings = get_security_settings($conn);
    if (
        !$allowForcedPasswordPage
        && (int)$user['Must_Change_Password'] === 1
        && ((int)$settings['require_initial_pw_change'] === 1 || $user['Role'] !== ROLE_SUPER_ADMIN)
    ) {
        header('Location: change_password.php');
        exit;
    }
    return $user;
}
 
function require_role(mysqli $conn, array $allowedRoles): array {
    $user = require_auth($conn);
    if (!in_array($user['Role'], $allowedRoles, true)) {
        log_audit($conn, $user, 'UNAUTHORIZED_ROUTE_ACCESS', 'Route', null, 'Tentative accès ' . ($_SERVER['REQUEST_URI'] ?? ''));
        set_flash('error', 'Accès refusé : votre rôle (' . role_label($user['Role']) . ') ne permet pas d’ouvrir cette page.');
        header('Location: ' . role_dashboard_url($user['Role']));
        exit;
    }
    return $user;
}

function validate_new_password(mysqli $conn, int $userId, string $password): ?string {
    $settings = get_security_settings($conn); 
    $minLen = max(8, (int)$settings['min_password_length']);
    if (strlen($password) < $minLen) {
        return "Le mot de passe doit contenir au moins {$minLen} caractères.";
    }
    if (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return 'Le mot de passe doit inclure au moins une majuscule, une minuscule et un chiffre.';
    }
    if ($userId > 0 && table_exists($conn, 'Password_History')) {
        $depth = max(1, (int)$settings['password_history_depth']);
        $st = $conn->prepare("SELECT Password_Hash FROM Password_History WHERE FK_ID_Utilisateur = ? ORDER BY ID_History DESC LIMIT ?");
        $st->bind_param("ii", $userId, $depth);
        $st->execute();
        foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $h) {
            if (password_verify($password, $h['Password_Hash'])) {
                return "Ce mot de passe a déjà été utilisé récemment (les {$depth} derniers sont interdits).";
            }
        }
    }
    return null;
}

function update_user_password_dynamic(
    mysqli $conn,
    int $targetUserId,
    string $plainPassword,
    string $method,
    ?int $actorUserId,
    bool $mustChangeNextLogin = false
): void {
    $newHash  = password_hash($plainPassword, PASSWORD_DEFAULT);
    $mustFlag = $mustChangeNextLogin ? 1 : 0;

    $st = $conn->prepare(
        "UPDATE Utilisateur
         SET Password_Hash = ?, Must_Change_Password = ?, Session_Version = Session_Version + 1,
             Failed_Attempts = 0, Locked_Until = NULL, Password_Updated_At = NOW()
         WHERE ID_Utilisateur = ?"
    );
    $st->bind_param("sii", $newHash, $mustFlag, $targetUserId);
    $st->execute();

    if (table_exists($conn, 'Password_History')) {
        $ph = $conn->prepare("INSERT INTO Password_History (FK_ID_Utilisateur, Password_Hash, Set_Method, Changed_By) VALUES (?, ?, ?, ?)");
        $ph->bind_param("issi", $targetUserId, $newHash, $method, $actorUserId);
        $ph->execute();
    }
}

function generate_secure_temp_password(int $length = 12): string {
    $upper  = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    $lower  = 'abcdefghijkmnopqrstuvwxyz';
    $digits = '23456789';
    $sym    = '@#$%&*!';
    $all    = $upper . $lower . $digits . $sym;
    $chars = [
        $upper[random_int(0, strlen($upper) - 1)],
        $lower[random_int(0, strlen($lower) - 1)],
        $digits[random_int(0, strlen($digits) - 1)],
        $sym[random_int(0, strlen($sym) - 1)],
    ];
    for ($i = count($chars); $i < $length; $i++) {
        $chars[] = $all[random_int(0, strlen($all) - 1)];
    }
    for ($i = count($chars) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
    }
    return implode('', $chars);
}

function create_password_reset_token(mysqli $conn, int $targetUserId, int $actorUserId, string $purpose = 'RESET'): array {
    $settings = get_security_settings($conn);
    $ttlHours = max(1, (int)$settings['reset_token_ttl_hours']);

    $rev = $conn->prepare("UPDATE Password_Reset_Token SET Status = 'REVOKED' WHERE FK_ID_Utilisateur = ? AND Status = 'PENDING'");
    $rev->bind_param("i", $targetUserId);
    $rev->execute();

    $rawToken  = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);
    $expiresAt = date('Y-m-d H:i:s', time() + ($ttlHours * 3600));

    $ins = $conn->prepare(
        "INSERT INTO Password_Reset_Token (FK_ID_Utilisateur, Token_Hash, Purpose, Requested_By, Expires_At)
         VALUES (?, ?, ?, ?, ?)"
    );
    $ins->bind_param("issis", $targetUserId, $tokenHash, $purpose, $actorUserId, $expiresAt);
    $ins->execute();

    $url = app_base_url() . '/reset_password.php?token=' . urlencode($rawToken);
    return ['url' => $url, 'expires_at' => $expiresAt, 'ttl_hours' => $ttlHours];
}

function log_audit(
    mysqli $conn,
    ?array $actor,
    string $action,
    ?string $targetType = null,
    ?int $targetId = null,
    ?string $details = null
): void {
    if (!table_exists($conn, 'Audit_Log')) {
        return;
    }
    try {
        $uid   = $actor ? (int)$actor['ID_Utilisateur'] : null;
        $uname = $actor['Username'] ?? 'system';
        $role  = $actor['Role'] ?? 'GUEST';
        $ip    = client_ip();
        $st = $conn->prepare(
            "INSERT INTO Audit_Log (FK_ID_Utilisateur, Actor_Username, Actor_Role, Action, Target_Type, Target_ID, Details, IP_Address)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $st->bind_param("issssiss", $uid, $uname, $role, $action, $targetType, $targetId, $details, $ip);
        $st->execute();
    } catch (Throwable $e) {
        error_log('[KARDIA AUDIT ERROR] ' . $e->getMessage());
    }
}

function notify_user(mysqli $conn, int $userId, string $title, string $message, string $level = 'INFO'): void {
    if (!table_exists($conn, 'Notification') || $userId <= 0) {
        return;
    }
    try {
        $st = $conn->prepare("INSERT INTO Notification (FK_ID_Utilisateur, Titre, Message, Niveau) VALUES (?, ?, ?, ?)");
        $st->bind_param("isss", $userId, $title, $message, $level);
        $st->execute();
    } catch (Throwable $e) {
        error_log('[KARDIA NOTIF ERROR] ' . $e->getMessage());
    }
}

function doctor_can_access_patient(mysqli $conn, int $medecinId, int $patientId): bool {
    if ($medecinId <= 0 || $patientId <= 0) {
        return false;
    }
    $st = $conn->prepare(
        "SELECT 1 FROM Patient_Assignment WHERE FK_ID_Medecin = ? AND FK_ID_Patient = ? AND Statut = 'ACTIF'
         UNION
         SELECT 1 FROM Rendez_Vous WHERE FK_ID_Medecin = ? AND FK_ID_Patient = ?
         LIMIT 1"
    );
    $st->bind_param("iiii", $medecinId, $patientId, $medecinId, $patientId);
    $st->execute();
    return $st->get_result()->num_rows > 0;
}

function nurse_can_access_patient(mysqli $conn, int $infirmierId, int $patientId): bool {
    if ($infirmierId <= 0 || $patientId <= 0) {
        return false;
    }
    $st = $conn->prepare(
        "SELECT 1 FROM Patient_Assignment WHERE FK_ID_Infirmier = ? AND FK_ID_Patient = ? AND Statut = 'ACTIF'
         UNION
         SELECT 1 FROM Soin s JOIN Hospitalisation h ON s.FK_ID_Hospitalisation = h.ID_Hospitalisation
         WHERE s.FK_ID_Infirmier = ? AND h.FK_ID_Patient = ?
         UNION
         SELECT 1 FROM Hospitalisation WHERE FK_ID_Patient = ? AND Statut = 'EN COURS'
         LIMIT 1"
    );
    $st->bind_param("iiiii", $infirmierId, $patientId, $infirmierId, $patientId, $patientId);
    $st->execute();
    return $st->get_result()->num_rows > 0;
}

/**
 * Contrôle d'autorisation strict pour l'accès aux documents médicaux privés.
 */
function can_access_document(mysqli $conn, array $user, array $doc): bool {
    $pid = (int)$doc['FK_ID_Patient'];
    switch ($user['Role']) {
        case ROLE_PATIENT:
            return !empty($user['FK_ID_Patient']) && (int)$user['FK_ID_Patient'] === $pid;
        case ROLE_MEDECIN:
            return !empty($user['FK_ID_Medecin']) && doctor_can_access_patient($conn, (int)$user['FK_ID_Medecin'], $pid);
        case ROLE_INFIRMIER:
            $allowedNurseCats = ['Ordonnance précédente', 'Compte-rendu sortie', 'Résultats laboratoire', 'Analyses sanguines', 'Autre document médical'];
            return !empty($user['FK_ID_Infirmier'])
                && nurse_can_access_patient($conn, (int)$user['FK_ID_Infirmier'], $pid)
                && in_array($doc['Category'], $allowedNurseCats, true);
        case ROLE_SUPER_ADMIN:
            return true;
        default:
            // Administrateur : métadonnées uniquement, pas d'accès au contenu médical privé
            return false;
    }
}

/**
 * Génère une référence unique lisible pour un rendez-vous (ex: KRD-2026-8F4A2B).
 */
function generate_rdv_reference(): string {
    return 'KRD-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

function rdv_status_badge_class(string $status): string {
    return match ($status) {
        'CONFIRME', 'ACHEVE'             => 'badge-success',
        'EN ATTENTE', 'EN REVISION'      => 'badge-warning',
        'ATTENTE DOCUMENTS', 'REPROGRAMMATION' => 'badge-blue',
        'ANNULE', 'REFUSE'               => 'badge-danger',
        default                          => 'badge-slate',
    };
}

function priority_badge_class(string $priority): string {
    return match ($priority) {
        'URGENCE' => 'badge-danger',
        'URGENT'  => 'badge-danger',
        'ELEVEE'  => 'badge-warning',
        'NORMALE' => 'badge-blue',
        'ROUTINE' => 'badge-teal',
        default   => 'badge-slate',
    };
}

/**
 * Synchronise la session unifiée KARDIà avec les modules dédiés (medecin/, infirmier/, patient/).
 */
function sync_role_module_session(mysqli $conn, array $user): void {
    if ($user['Role'] === ROLE_MEDECIN && !empty($user['FK_ID_Medecin'])) {
        $st = $conn->prepare(
            "SELECT m.ID_Medecin AS id, m.Nom AS nom, m.Prenom AS prenom,
                    COALESCE(m.Email, ?) AS email, s.Nom_Specialite AS specialite
             FROM medecin m
             JOIN specialite s ON s.ID_Specialite = m.FK_ID_Specialite
             WHERE m.ID_Medecin = ? LIMIT 1"
        );
        $emailFallback = $user['Email'] ?? '';
        $mid = (int)$user['FK_ID_Medecin'];
        $st->bind_param("si", $emailFallback, $mid);
        $st->execute();
        if ($m = $st->get_result()->fetch_assoc()) {
            $_SESSION['medecin'] = $m;
        }
    } elseif ($user['Role'] === ROLE_INFIRMIER && !empty($user['FK_ID_Infirmier'])) {
        $st = $conn->prepare("SELECT ID_Infirmier, Nom, Prenom, Email, Service FROM infirmier WHERE ID_Infirmier = ? LIMIT 1");
        $iid = (int)$user['FK_ID_Infirmier'];
        $st->bind_param("i", $iid);
        $st->execute();
        if ($inf = $st->get_result()->fetch_assoc()) {
            $_SESSION['infirmier_id']      = (int)$inf['ID_Infirmier'];
            $_SESSION['infirmier_nom']     = $inf['Nom'];
            $_SESSION['infirmier_prenom']  = $inf['Prenom'];
            $_SESSION['infirmier_email']   = $inf['Email'] ?: ($user['Email'] ?? '');
            $_SESSION['infirmier_service'] = $inf['Service'] ?? '';
        }
    } elseif ($user['Role'] === ROLE_PATIENT && !empty($user['FK_ID_Patient'])) {
        $st = $conn->prepare("SELECT ID_Patient, Nom, Prenom, Email FROM patient WHERE ID_Patient = ? LIMIT 1");
        $pid = (int)$user['FK_ID_Patient'];
        $st->bind_param("i", $pid);
        $st->execute();
        if ($pat = $st->get_result()->fetch_assoc()) {
            $_SESSION['patient_id']     = (int)$pat['ID_Patient'];
            $_SESSION['patient_nom']    = $pat['Nom'];
            $_SESSION['patient_prenom'] = $pat['Prenom'];
            $_SESSION['patient_email']  = $pat['Email'] ?: ($user['Email'] ?? '');
        }
    }
}
