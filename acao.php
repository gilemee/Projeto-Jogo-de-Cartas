<?php
session_start();
require_once __DIR__ . '/config/bootstrap.php';


header('Content-Type: application/json');

function responder($ok, $mensagem, $dados = []) {
    echo json_encode(array_merge(['ok' => $ok, 'erro' => $mensagem], $dados));
    exit;
}

$idPartida = $_POST['id_partida'] ?? $_SESSION['id_partida'] ?? '';
$jogador = (int)($_POST['jogador'] ?? $_SESSION['jogador'] ?? -1);
$acao = $_POST['acao'] ?? '';

if (!$idPartida || $jogador == -1) responder(false, 'Partida ou jogador não identificado');

$partida = carregarPartida($idPartida);
if (!$partida) responder(false, 'Partida não encontrada');

// ======================== ESCOLHER INICIAL ========================
if ($acao == 'escolher_inicial') {
    $indice = (int)$_POST['indice'];
    if ($partida['turno'] != 0) responder(false, 'Jogo já começou');
    if ($partida['setup'][$jogador]) responder(false, 'Você já escolheu');
    if (!isset($partida['mao'][$jogador][$indice])) responder(false, 'Carta inválida');
    
    $carta = $partida['mao'][$jogador][$indice];
    if ($carta['evolucao'] != 0) responder(false, 'Só pode escolher monstro básico');
    
    $partida['campo'][$jogador]['ativo'] = $carta;
    array_splice($partida['mao'][$jogador], $indice, 1);
    $partida['setup'][$jogador] = true;
    
    if ($partida['setup'][0] && $partida['setup'][1]) {
        $partida['turno'] = 1;
        $partida['jogadorAtual'] = 0;
        $partida['comprou'] = false;
        $partida['usouAtaque'] = false;
    }
    salvarPartida($idPartida, $partida);
    responder(true, 'Monstro inicial escolhido');
}

// ======================== COMPRAR CARTA ========================
if ($acao == 'comprar') {
    if ($jogador != $partida['jogadorAtual']) responder(false, 'Não é seu turno');
    if ($partida['turno'] == 0) responder(false, 'Aguardando setup');
    
    $validacao = podeComprar($partida, $jogador);
    if (!$validacao['ok']) responder(false, $validacao['erro']);

    // REGRA DE FADIGA
    if (empty($partida['deck'][$jogador])) {
        $oponente = 1 - $jogador;
        $partida['pontos'][$oponente] += 1;
        $partida['comprou'] = true;
        
        $fim_jogo = false; $vencedor = null;
        if ($partida['pontos'][$oponente] >= 10) { $fim_jogo = true; $vencedor = $oponente; }
        
        salvarPartida($idPartida, $partida);
        responder(true, 'Deck vazio! Oponente ganhou 1 ponto.', ['fim_jogo' => $fim_jogo, 'vencedor' => $vencedor]);
    }

    $carta = array_pop($partida['deck'][$jogador]);
    $partida['mao'][$jogador][] = $carta;
    $partida['comprou'] = true;
    salvarPartida($idPartida, $partida);
    responder(true, 'Carta comprada');
}

// ======================== DESCARTAR E COMPRAR ========================
if ($acao == 'descartar_e_comprar') {
    if ($jogador != $partida['jogadorAtual']) responder(false, 'Não é seu turno');
    if (!empty($partida['comprou'])) responder(false, 'Já comprou neste turno');
    
    $indiceDescarte = (int)$_POST['indice_descarte'];
    if (!isset($partida['mao'][$jogador][$indiceDescarte])) responder(false, 'Carta inválida para descarte');
    
    // Descarta
    array_splice($partida['mao'][$jogador], $indiceDescarte, 1);
    
    // Compra
    if (empty($partida['deck'][$jogador])) {
        $oponente = 1 - $jogador;
        $partida['pontos'][$oponente] += 1;
        $partida['comprou'] = true;
        $fim_jogo = ($partida['pontos'][$oponente] >= 10);
        if($fim_jogo) { $partida['fim_jogo'] = true; $partida['vencedor'] = $oponente; }
        salvarPartida($idPartida, $partida);
        responder(true, 'Deck vazio! Oponente ganhou 1 ponto.', ['fim_jogo' => $fim_jogo, 'vencedor' => $oponente]);
    }
    
    $carta = array_pop($partida['deck'][$jogador]);
    $partida['mao'][$jogador][] = $carta;
    $partida['comprou'] = true;
    salvarPartida($idPartida, $partida);
    responder(true, 'Carta descartada e comprada');
}



// ======================== SUBSTITUIR ATIVO ========================
if ($acao == 'substituir_ativo') {
    $indiceBanco = (int)$_POST['indiceBanco'];
    
    if (($partida['aguardando_troca'] ?? null) !== $jogador) {
        responder(false, 'Você não precisa trocar de monstro agora.');
    }
    if (empty($partida['campo'][$jogador]['banco'][$indiceBanco])) {
        responder(false, 'Monstro do banco inválido.');
    }

    $partida['campo'][$jogador]['ativo'] = $partida['campo'][$jogador]['banco'][$indiceBanco];
    $partida['campo'][$jogador]['banco'][$indiceBanco] = null;
    $partida['aguardando_troca'] = null;

    salvarPartida($idPartida, $partida);
    responder(true, 'Monstro substituído com sucesso!');
}

// ======================== INVOCAR / EVOLUIR ========================
if ($acao == 'invocar') {
    $indiceMao = (int)$_POST['indice'];
    $tipoDestino = $_POST['slot'];
    $indiceSlot = (int)$_POST['indiceSlot'];
    
    if ($jogador != $partida['jogadorAtual']) responder(false, 'Não é seu turno');
    if (!isset($partida['mao'][$jogador][$indiceMao])) responder(false, 'Carta inválida');
    
    $carta = $partida['mao'][$jogador][$indiceMao];
    
    if ($tipoDestino == 'ativo') {
        $slotAtual = &$partida['campo'][$jogador]['ativo'];
    } else {
        if ($indiceSlot < 0 || $indiceSlot > 2) responder(false, 'Banco inválido');
        $slotAtual = &$partida['campo'][$jogador]['banco'][$indiceSlot];
    }
    
    $validacao = podeInvocar($partida, $jogador, $carta, $tipoDestino, $slotAtual);
    if (!$validacao['ok']) responder(false, $validacao['erro']);
    
    if ($validacao['tipo'] == 'evolucao') {
        $antigo = $slotAtual;
        $danoSofrido = $antigo['hp_max'] - $antigo['hp'];
        
        $slotAtual = $carta;
        $slotAtual['hp'] = $carta['hp_max'] - $danoSofrido;
        if ($slotAtual['hp'] < 1) $slotAtual['hp'] = 1; // Sobrevive com no mínimo 1
        
        // Carrega os ataques e restrições do monstro antigo
        $slotAtual['ataques_equipados'] = $antigo['ataques_equipados'] ?? [];
        $slotAtual['equipou_turno'] = $antigo['equipou_turno'] ?? false;
        $partida['cemiterio'][$jogador][] = $antigo;
    } else {
        $slotAtual = $carta;
        $slotAtual['ataques_equipados'] = [];
    }
    $slotAtual['turnosNoCampo'] = 0;
    array_splice($partida['mao'][$jogador], $indiceMao, 1);
    salvarPartida($idPartida, $partida);
    responder(true, 'Monstro invocado/evoluído');
}

// ======================== EQUIPAR ATAQUE ========================
if ($acao == 'equipar_ataque') {
    $tipo = $_POST['tipo']; 
    $indice = (int)$_POST['indice'];
    $idAtaque = (int)$_POST['id_ataque'];
    
    if ($jogador != $partida['jogadorAtual']) responder(false, 'Não é seu turno');
    if (!empty($partida['equipou_turno'])) responder(false, 'Você já equipou um ataque neste turno.');
    
    if ($tipo == 'ativo') {
        $monstro = &$partida['campo'][$jogador]['ativo'];
    } else {
        $monstro = &$partida['campo'][$jogador]['banco'][$indice];
    }
    if (!$monstro) responder(false, 'Monstro não encontrado');

    $ataquesEquipados = $monstro['ataques_equipados'] ?? [];
    
    if (in_array($idAtaque, array_column($ataquesEquipados, 'id'))) {
        responder(false, 'Este monstro já possui este ataque equipado.');
    }
    if (!empty($partida['comprou']) && count($ataquesEquipados) > 0) {
        responder(false, 'Como você comprou uma carta, só pode equipar ataques em monstros sem ataques.');
    }
    
    global $pdo;
    // CORREÇÃO AQUI: Adicionado descricao e alvo no SELECT
    $stmt = $pdo->prepare("SELECT id, nome, descricao, alvo, dano_base as dano, custo_magia as mag_min, COALESCE(custo_ataque,0) as atk_min FROM Ataque WHERE id = ?");
    $stmt->execute([$idAtaque]);
    $ataqueBD = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$ataqueBD) responder(false, 'Ataque não encontrado');
    
    // CORREÇÃO AQUI: Salvando descricao e alvo no JSON
    $ataque = [
        'id' => $ataqueBD['id'],
        'nome' => $ataqueBD['nome'],
        'descricao' => $ataqueBD['descricao'],
        'alvo' => $ataqueBD['alvo'],
        'dano' => (int)$ataqueBD['dano'],
        'mag_min' => (int)$ataqueBD['mag_min'],
        'atk_min' => (int)$ataqueBD['atk_min']
    ];
    
    $validacao = podeEquiparAtaque($partida, $jogador, $monstro, $ataque, $pdo);
    if (!$validacao['ok']) responder(false, $validacao['erro']);
    
    $monstro['ataques_equipados'][] = $ataque;
    $partida['equipou_turno'] = true; 

    salvarPartida($idPartida, $partida);
    responder(true, 'Ataque equipado com sucesso');
}

// ======================== ATACAR ========================
if ($acao == 'atacar') {
    if ($jogador != $partida['jogadorAtual']) responder(false, 'Não é seu turno');
    if (!empty($partida['aguardando_troca'])) responder(false, 'Você precisa substituir seu monstro ativo primeiro!');
    
    $indiceAtaque = (int)($_POST['indice_ataque'] ?? 0);
    $tipoAlvo = $_POST['tipoAlvo'] ?? 'ativo';
    $indiceAlvo = (int)($_POST['indiceAlvo'] ?? 0);

    $resultado = executarAtaque($partida, $jogador, 'ativo', $indiceAtaque, $tipoAlvo, $indiceAlvo);
    if (!$resultado['ok']) responder(false, $resultado['erro']);
    
    if (empty($partida['aguardando_troca'])) {
        $partida['jogadorAtual'] = 1 - $jogador;
        $partida['turno']++;
        $partida['comprou'] = false;
        $partida['usouAtaque'] = false;
        $partida['equipou_turno'] = false;
        atualizarTurnosCampo($partida);
    }

    salvarPartida($idPartida, $partida);
    responder(true, 'Ataque realizado.', $resultado);
}

// ======================== PASSAR TURNO ========================
if ($acao == 'passar_turno') {
    if ($jogador != $partida['jogadorAtual']) responder(false, 'Não é seu turno');
    if (!empty($partida['aguardando_troca'])) responder(false, 'Você precisa substituir seu monstro ativo primeiro!');
    
    $partida['jogadorAtual'] = 1 - $jogador;
    $partida['turno']++;
    $partida['comprou'] = false;
    $partida['usouAtaque'] = false;
    $partida['equipou_turno'] = false;
    atualizarTurnosCampo($partida);
    salvarPartida($idPartida, $partida);
    responder(true, 'Turno passado');
}
// ======================== TROCAR MONSTRO (ATIVO ↔ BANCO) ========================
if ($acao == 'trocar_monstro') {
    $indiceBanco = (int)$_POST['indiceBanco'];
    if ($jogador != $partida['jogadorAtual']) responder(false, 'Não é seu turno');
    if ($partida['turno'] == 0) responder(false, 'Aguardando setup');
    if (!$partida['campo'][$jogador]['ativo']) responder(false, 'Sem monstro ativo');
    if (!isset($partida['campo'][$jogador]['banco'][$indiceBanco]) || !$partida['campo'][$jogador]['banco'][$indiceBanco]) {
        responder(false, 'Banco vazio ou índice inválido');
    }
    
    $temp = $partida['campo'][$jogador]['ativo'];
    $partida['campo'][$jogador]['ativo'] = $partida['campo'][$jogador]['banco'][$indiceBanco];
    $partida['campo'][$jogador]['banco'][$indiceBanco] = $temp;
    salvarPartida($idPartida, $partida);
    responder(true, 'Monstro trocado');
}

// ======================== RECUAR (ATIVO → BANCO + PROMOVE DO BANCO) ========================
if ($acao == 'recuar_monstro') {
    if ($jogador != $partida['jogadorAtual']) responder(false, 'Não é seu turno');
    if ($partida['turno'] == 0) responder(false, 'Aguardando setup');
    if (!$partida['campo'][$jogador]['ativo']) responder(false, 'Não há monstro ativo');
    
    // Encontra primeiro slot livre no banco
    $slotLivre = -1;
    for ($i = 0; $i < 3; $i++) {
        if ($partida['campo'][$jogador]['banco'][$i] === null) {
            $slotLivre = $i;
            break;
        }
    }
    if ($slotLivre == -1) responder(false, 'Banco cheio, não é possível recuar');
    
    // Encontra primeiro monstro no banco para promover (diferente do slot livre)
    $indicePromover = -1;
    for ($i = 0; $i < 3; $i++) {
        if ($i != $slotLivre && $partida['campo'][$jogador]['banco'][$i] !== null) {
            $indicePromover = $i;
            break;
        }
    }
    if ($indicePromover == -1) responder(false, 'Não há monstro no banco para ocupar o lugar do ativo');
    
    // Move ativo para slot livre
    $partida['campo'][$jogador]['banco'][$slotLivre] = $partida['campo'][$jogador]['ativo'];
    // Promove monstro do banco para ativo
    $partida['campo'][$jogador]['ativo'] = $partida['campo'][$jogador]['banco'][$indicePromover];
    $partida['campo'][$jogador]['banco'][$indicePromover] = null;
    salvarPartida($idPartida, $partida);
    responder(true, 'Monstro recuado');
}

responder(false, 'Ação desconhecida');
?>