<?php
require_once __DIR__ . '/../../config/env.php';

$DB_HOST = env_val('HMS_DB_HOST', 'localhost');
$DB_PORT = env_val('HMS_DB_PORT', '3306');
$DB_NAME = env_val('HMS_DB_NAME', 'hopital');
$DB_USER = env_val('HMS_DB_USER', 'root');
$DB_PASS = getenv('HMS_DB_PASS') !== false ? (string)getenv('HMS_DB_PASS') : '';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Erreur de connexion à la base de données.');
}
