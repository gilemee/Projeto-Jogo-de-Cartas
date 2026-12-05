<?php
session_start();
require_once __DIR__ . '/config/bootstrap.php';

$idPartida = $_POST['id_partida'] ?? '';
$idDeck = (int)($_POST['id_deck'] ?? 0);

if(!$idPartida || !$idDeck) die("Parâmetros inválidos.");

$idPartida = preg_replace('/[^a-zA-Z0-9]/', '', $idPartida);
$partida = carregarPartida($idPartida);
if(!$partida) die("Partida não existe.");
if($partida['jogador2_conectado']) die("Partida já cheia.");

// Carregar deck do jogador 2
$deck2 = carregarDeck($pdo, $idDeck);
$partida['deck'][1] = $deck2;
$partida['mao'][1] = array_slice($deck2, 0, 5);
$partida['deck'][1] = array_slice($deck2, 5);
$partida['jogador2_conectado'] = true;

salvarPartida($idPartida, $partida);

$_SESSION['id_partida'] = $idPartida;
$_SESSION['jogador'] = 1;

header("Location: views/batalha.php?id=" . urlencode($idPartida) . "&jogador=1");
exit;
?>