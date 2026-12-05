<?php
require_once __DIR__ . "/../config/bootstrap.php";

$data = json_decode(file_get_contents("php://input"), true);

$nome = $data["nome"];
$cartas = $data["cartas"];

$idJogador = 1; // Temporário - depois virá da sessão

// VALIDAÇÕES ANTES DE SALVAR
// 1. Verificar se tem 30 cartas
if(count($cartas) != 30) {
    echo json_encode(["erro" => "Deck deve ter exatamente 30 cartas"]);
    exit;
}

// 2. Verificar se alguma carta repete mais de 3 vezes
$contagem = [];
foreach($cartas as $carta) {
    $id = $carta["id"];
    if(!isset($contagem[$id])) {
        $contagem[$id] = 0;
    }
    $contagem[$id]++;
    
    // Se alguma carta repetir mais de 3, erro
    if($contagem[$id] > 3) {
        echo json_encode(["erro" => "Carta ID $id repetida mais de 3 vezes"]); 
        exit;
    }
}

try {
    $pdo->beginTransaction();
    
    // Inserir deck
    $stmt = $pdo->prepare("
        INSERT INTO Deck_Usuario (id_jogador, nome_deck)
        VALUES (?, ?)
    ");
    $stmt->execute([$idJogador, $nome]);
    $idDeck = $pdo->lastInsertId();
    
    // Inserir composição (já temos a contagem do loop acima)
    $stmt = $pdo->prepare("
        INSERT INTO Deck_Composicao (id_deck, id_monstro, quantidade)
        VALUES (?, ?, ?)
    ");
    
    foreach($contagem as $idMonstro => $qtd) {
        $stmt->execute([$idDeck, $idMonstro, $qtd]);
    }
    
    $pdo->commit();
    
    echo json_encode(["mensagem" => "Deck salvo com sucesso!"]);
    
} catch(Exception $e) {
    $pdo->rollBack();
    echo json_encode(["erro" => "Erro ao salvar deck: " . $e->getMessage()]);
}