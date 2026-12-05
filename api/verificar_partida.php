<?php
session_start();
require_once __DIR__ . "/../config/bootstrap.php"; 
header('Content-Type: application/json');

$id = $_POST['id'] ?? '';
$timestamp = (int) ($_POST['timestamp'] ?? 0);

if (!$id) {
    echo json_encode(['existe' => false, 'atualizada' => false]);
    exit;
}

$info = Partida::verificar($id, $timestamp);
echo json_encode($info);
exit;
?>