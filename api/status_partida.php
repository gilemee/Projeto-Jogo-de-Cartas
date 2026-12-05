<?php
session_start();
require_once __DIR__ . "/../config/bootstrap.php";
header('Content-Type: application/json');

$idPartida = $_POST['id_partida'] ?? '';
if (!$idPartida) {
    echo json_encode(["erro" => "ID não fornecido"]);
    exit;
}

$partida = Partida::carregar($idPartida);
if (!$partida) {
    echo json_encode(["erro" => "Partida não encontrada"]);
    exit;
}

$info = Partida::verificar($idPartida);

echo json_encode([
    "jogador1_conectado" => $partida['jogador1_conectado'] ?? false,
    "jogador2_conectado" => $partida['jogador2_conectado'] ?? false,
    "turno"              => $partida['turno'] ?? 0,
    "jogadorAtual"       => $partida['jogadorAtual'] ?? 0,
    "setup_concluido"    => $partida['setup'] ?? [false, false],
    "timestamp"          => $info['timestamp'] ?? 0,
]);