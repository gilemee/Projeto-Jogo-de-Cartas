<?php
session_start();
require_once __DIR__ . "/../config/bootstrap.php";
header('Content-Type: application/json');

$idPartida = $_POST['id_partida'] ?? $_SESSION['id_partida'] ?? '';
if (!$idPartida) {
    echo json_encode(["ok" => false, "erro" => "ID da partida não encontrado"]);
    exit;
}

$partida = Partida::carregar($idPartida);
if (!$partida) {
    echo json_encode(["ok" => false, "erro" => "Partida não encontrada"]);
    exit;
}

$_SESSION["partida"]    = $partida;
$_SESSION["id_partida"] = $idPartida;

echo json_encode(["ok" => true, "estado" => $partida]);