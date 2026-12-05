<?php
session_start();
require_once __DIR__ . '/config/bootstrap.php';

$idPartida = $_GET['id'] ?? '';
if(!$idPartida) {
    header("Location: views/jogar.php");
    exit;
}

$idPartida = preg_replace('/[^a-zA-Z0-9]/', '', $idPartida);
$partida = carregarPartida($idPartida);

if(!$partida) die("Partida não encontrada!");
if($partida['jogador2_conectado']) die("Partida já está cheia!");

// Redireciona para seleção de deck do jogador 2
header("Location: views/selecionar_deck_entrar.php?id=" . urlencode($idPartida));
exit;
?>