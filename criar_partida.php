<?php
session_start();
require_once __DIR__ . '/config/bootstrap.php';

if(!isset($_POST['id_deck'])) {
    header("Location: views/jogar.php");
    exit;
}

$idDeck = (int)$_POST['id_deck'];
$deck = carregarDeck($pdo, $idDeck);
$idPartida = criarPartida($deck);

$_SESSION['id_partida'] = $idPartida;
$_SESSION['jogador'] = 0;

header("Location: views/batalha.php?id=" . urlencode($idPartida) . "&jogador=0");
exit;
?>