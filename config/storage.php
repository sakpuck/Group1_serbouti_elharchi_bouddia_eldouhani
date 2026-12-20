<?php
// config/storage.php — Stockage privé sécurisé des documents médicaux + Chiffrement AES-256-GCM optionnel

require_once __DIR__ . '/db.php';

const MEDICAL_DOCS_DIR      = __DIR__ . '/../storage/medical_docs';
const MEDICAL_DOC_MAX_BYTES = 10 * 1024 * 1024; // 10 Mo par fichier

function allowed_document_categories(): array {
    return [
        'Résultats laboratoire',
        'Analyses sanguines',
        'Rapport examen médical',
        'Compte-rendu radiologie',
        'Imagerie médicale',
        'Ordonnance précédente',
        'Lettre d’orientation',
        'Compte-rendu sortie',
        'Rapport consultation précédente',
        'Autre document médical',
    ];
}

function allowed_document_mimes(): array {
    return [
        'pdf'  => ['application/pdf'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'dcm'  => ['application/dicom', 'application/octet-stream'],
    ];
}

function storage_encryption_key(): ?string {
    $hex = env_val('APP_FILE_ENCRYPTION_KEY', '');
    if (strlen($hex) === 64 && ctype_xdigit($hex)) {
        return hex2bin($hex);
    }
    return null;
}

/**
 * Valide et enregistre un fichier médical uploadé dans le dossier privé.
 */
function store_medical_document(
    mysqli $conn,
    array $file,
    int $patientId,
    ?int $rdvId,
    string $category,
    ?int $uploadedByUserId
): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new Exception('Erreur lors du téléversement du fichier.');
    }
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > MEDICAL_DOC_MAX_BYTES) {
        throw new Exception('Taille de fichier invalide (maximum 10 Mo par document).');
    }

    $origName = basename((string)($file['name'] ?? 'document'));
    $origName = preg_replace('/[^\p{L}\p{N}._\-\s]/u', '_', $origName);
    $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowed  = allowed_document_mimes();

    if (!isset($allowed[$ext])) {
        throw new Exception("Format non pris en charge (.{$ext}). Formats acceptés : PDF, JPG, JPEG, PNG, DCM.");
    }

    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $realMime = $finfo->file($file['tmp_name']) ?: 'application/octet-stream';
    if (!in_array($realMime, $allowed[$ext], true)) {
        throw new Exception("Le contenu réel du fichier ({$realMime}) ne correspond pas à l'extension .{$ext}.");
    }

    if (!in_array($category, allowed_document_categories(), true)) {
        $category = 'Autre document médical';
    }

    if (!is_dir(MEDICAL_DOCS_DIR)) {
        mkdir(MEDICAL_DOCS_DIR, 0750, true);
    }

    $rawBytes   = file_get_contents($file['tmp_name']);
    if ($rawBytes === false) {
        throw new Exception('Impossible de lire le fichier temporaire.');
    }

    $storageKey  = date('Ym') . '_' . bin2hex(random_bytes(16)) . '.dat';
    $destPath    = MEDICAL_DOCS_DIR . '/' . $storageKey;
    $encKey      = storage_encryption_key();
    $isEncrypted = 0;

    if ($encKey !== null && function_exists('openssl_encrypt')) {
        $iv  = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($rawBytes, 'aes-256-gcm', $encKey, OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new Exception('Échec du chiffrement du document.');
        }
        $payload = "KRDENC1" . $iv . $tag . $cipher;
        file_put_contents($destPath, $payload, LOCK_EX);
        $isEncrypted = 1;
    } else {
        file_put_contents($destPath, $rawBytes, LOCK_EX);
    }

    $ins = $conn->prepare(
        "INSERT INTO Medical_Document
         (FK_ID_Patient, FK_ID_RDV, Category, Original_Filename, Storage_Key, Mime_Type, File_Size, Is_Encrypted, Uploaded_By)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $ins->bind_param("iissssiii", $patientId, $rdvId, $category, $origName, $storageKey, $realMime, $size, $isEncrypted, $uploadedByUserId);
    $ins->execute();

    return [
        'id'       => (int)$ins->insert_id,
        'filename' => $origName,
        'category' => $category,
        'size'     => $size,
    ];
}

function read_medical_document_bytes(array $doc): string {
    $path = MEDICAL_DOCS_DIR . '/' . basename($doc['Storage_Key']);
    if (!is_readable($path)) {
        throw new Exception('Fichier introuvable dans le stockage privé.');
    }
    $bytes = file_get_contents($path);
    if ($bytes === false) {
        throw new Exception('Impossible de lire le document.');
    }
    if ((int)$doc['Is_Encrypted'] === 1) {
        $encKey = storage_encryption_key();
        if ($encKey === null || !str_starts_with($bytes, 'KRDENC1')) {
            throw new Exception('Clé de déchiffrement absente ou invalide (APP_FILE_ENCRYPTION_KEY).');
        }
        $iv     = substr($bytes, 7, 12);
        $tag    = substr($bytes, 19, 16);
        $cipher = substr($bytes, 35);
        $plain  = openssl_decrypt($cipher, 'aes-256-gcm', $encKey, OPENSSL_RAW_DATA, $iv, $tag);
        if ($plain === false) {
            throw new Exception('Intégrité du document chiffré compromise.');
        }
        return $plain;
    }
    return $bytes;
}
