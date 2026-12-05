<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . "/../config/bootstrap.php";


$idPartida = $_POST['id_partida'] ?? '';
$jogador = (int)($_POST['jogador'] ?? -1);
if(!$idPartida || $jogador<0) {
    echo json_encode(['temSlotVazio'=>false]);
    exit;
}
$partida = Partida::carregar($idPartida);
if(!$partida) {
    echo json_encode(['temSlotVazio'=>false]);
    exit;
}
$temVazio = false;
foreach($partida['campo'][$jogador]['banco'] as $slot) {
    if($slot === null) { $temVazio = true; break; }
}
echo json_encode(['temSlotVazio'=>$temVazio]);
?>