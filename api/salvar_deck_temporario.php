<?php
session_start();
require_once __DIR__ . "/../config/bootstrap.php";

$data = json_decode(file_get_contents("php://input"), true);

$nome = $data["nome"] ?? 'Deck Importado';
$cartas = $data["cartas"] ?? [];
$idJogador = $data["id_jogador"] ?? 1; // recebe por parâmetro, padrão 1

if(count($cartas) != 30) {
    echo json_encode(["erro" => "Deck deve ter exatamente 30 cartas"]);
    exit;
}

$contagem = [];
foreach($cartas as $carta) {
    $id = $carta["id"];
    $contagem[$id] = ($contagem[$id] ?? 0) + 1;
    if($contagem[$id] > 3) {
        echo json_encode(["erro" => "Carta ID $id repetida mais de 3 vezes"]);
        exit;
    }
}

try {
    $pdo->beginTransaction();
    
    $stmt = $pdo->prepare("INSERT INTO Deck_Usuario (id_jogador, nome_deck) VALUES (?, ?)");
    $stmt->execute([$idJogador, $nome]);
    $idDeck = $pdo->lastInsertId();
    
    $stmt = $pdo->prepare("INSERT INTO Deck_Composicao (id_deck, id_monstro, quantidade) VALUES (?, ?, ?)");
    foreach($contagem as $idMonstro => $qtd) {
        $stmt->execute([$idDeck, $idMonstro, $qtd]);
    }
    
    $pdo->commit();
    echo json_encode(["mensagem" => "Deck importado com sucesso!", "id_deck" => $idDeck]);
} catch(Exception $e) {
    $pdo->rollBack();
    echo json_encode(["erro" => "Erro ao salvar: " . $e->getMessage()]);
}