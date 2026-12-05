<?php
session_start();
require_once __DIR__ . "/../config/bootstrap.php";


header('Content-Type: application/json');

$idPartida = $_POST['id_partida'] ?? '';
$jogador = (int)($_POST['jogador'] ?? -1);

if (!$idPartida || $jogador == -1) {
    echo json_encode(['ok' => false, 'erro' => 'Parâmetros inválidos']);
    exit;
}

$partida = Partida::carregar($idPartida);
if (!$partida) {
    echo json_encode(['ok' => false, 'erro' => 'Partida não encontrada']);
    exit;
}

$banco = [];
foreach ($partida['campo'][$jogador]['banco'] as $monstro) {
    $banco[] = $monstro ? [
        'nome' => $monstro['nome'],
        'atk' => $monstro['atk'],
        'hp' => $monstro['hp'],
        'hp_max' => $monstro['hp_max'],
        'id' => $monstro['id']
    ] : null;
}
echo json_encode(['ok' => true, 'banco' => $banco]);
exit;
?>