<?php
require_once("environments.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die(json_encode(['ok' => false, 'erro' => 'BD: ' . $e->getMessage()]));
}

// ---- Pasta de dados (JSON das partidas) ----
define('PARTIDAS_DIR', dirname(__DIR__) . '/data/partidas/');
if (!is_dir(PARTIDAS_DIR)) @mkdir(PARTIDAS_DIR, 0777, true);

// ---- Incluir Classe de Partida e Funções ----
require_once __DIR__ . '/Partida.php';
require_once dirname(__DIR__) . '/src/funcoes.php';