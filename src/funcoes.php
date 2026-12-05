<?php
// src/funcoes.php

function carregarDeck($pdo, $idDeck)
{
    $sql = "SELECT m.id, m.nome, m.imagem, m.vida_base as hp, m.ataque_base as atk,
                   m.magia_base as magia, m.pontos_por_derrota as pontos,
                   COALESCE(m.id_origem_evolucao, 0) as evolucao, dc.quantidade,
                   e1.nome as elemento1, e2.nome as elemento2,
                   (SELECT GROUP_CONCAT(s.nome SEPARATOR ', ') FROM Monstro_Simbolo ms JOIN Simbolo s ON s.id = ms.id_simbolo WHERE ms.id_monstro = m.id) as simbolos
            FROM Deck_Composicao dc
            JOIN Monstro m ON m.id = dc.id_monstro
            LEFT JOIN Elemento e1 ON e1.id = m.id_elemento1
            LEFT JOIN Elemento e2 ON e2.id = m.id_elemento2
            WHERE dc.id_deck = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$idDeck]);
    $cartas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $deck = [];
    foreach ($cartas as $c) {
        for ($i = 0; $i < $c['quantidade']; $i++) {
            $deck[] = [
                'id' => $c['id'],
                'nome' => $c['nome'],
                'imagem' => $c['imagem'],
                'atk' => (int) $c['atk'],
                'hp' => (int) $c['hp'],
                'hp_max' => (int) $c['hp'],
                'magia' => (int) $c['magia'],
                'pontos' => (int) $c['pontos'],
                'evolucao' => (int) $c['evolucao'],
                'elemento1' => $c['elemento1'] ?? 'Normal',
                'elemento2' => $c['elemento2'] ?? '',
                'simbolos' => $c['simbolos'] ?? 'Nenhum',
                'turnosNoCampo' => 0
            ];
        }
    }
    shuffle($deck);
    return $deck;
}

function criarPartida($deckJogador1)
{
    $id = bin2hex(random_bytes(8));
    $estado = [
        'turno' => 0,
        'jogadorAtual' => 0,
        'pontos' => [0, 0],
        'campo' => [
            0 => ['ativo' => null, 'banco' => [null, null, null]],
            1 => ['ativo' => null, 'banco' => [null, null, null]]
        ],
        'mao' => [
            0 => array_slice($deckJogador1, 0, 5),
            1 => []
        ],
        'deck' => [
            0 => array_slice($deckJogador1, 5),
            1 => []
        ],
        'cemiterio' => [[], []],
        'setup' => [false, false],
        'comprou' => false,
        'usouAtaque' => false,
        'equipou_turno' => false, // <-- NOVA REGRA GLOBAL
        'jogador1_conectado' => true,
        'jogador2_conectado' => false
    ];
    
    Partida::criar($id, $estado);
    return $id;
}

function podeComprar($partida, $jogador)
{
    // Verifica se já comprou (usando empty para não quebrar se for partida antiga)
    if (!empty($partida['comprou'])) {
        return ['ok' => false, 'erro' => 'Já comprou neste turno'];
    }
    
    // Verifica se a mão já tem 7 cartas
    $qtdMao = isset($partida['mao'][$jogador]) ? count($partida['mao'][$jogador]) : 0;
    if ($qtdMao >= 7) {
        return ['ok' => false, 'erro' => 'Sua mão está cheia (máx 7)'];
    }
    
    return ['ok' => true];
}

function carregarPartida($id)
{
    return Partida::carregar($id);
}

function salvarPartida($id, $partida)
{
    return Partida::salvar($id, $partida);
}

function podeInvocar($partida, $jogador, $carta, $tipoDestino, $slotAtual)
{
    // Se a carta for uma evolução (id_origem_evolucao > 0)
    if ($carta['evolucao'] > 0) {
        if ($tipoDestino == 'banco') {
            return ['ok' => false, 'erro' => 'Evoluções só podem ser jogadas no campo Ativo'];
        }
        if ($slotAtual === null) {
            return ['ok' => false, 'erro' => 'Você precisa de um monstro básico no campo para evoluir'];
        }
        if ($carta['evolucao'] != $slotAtual['id']) {
            return ['ok' => false, 'erro' => 'Este monstro não é a evolução do monstro no campo'];
        }
        return ['ok' => true, 'tipo' => 'evolucao'];
    }

    // Se for um monstro básico, só pode ir para slot vazio
    if ($slotAtual !== null) {
        return ['ok' => false, 'erro' => 'Slot ocupado'];
    }
    
    return ['ok' => true, 'tipo' => 'normal'];
}

function podeEquiparAtaque($partida, $jogador, $monstro, $ataque, $pdo)
{
    if ($monstro['magia'] < $ataque['mag_min']) {
        return ['ok' => false, 'erro' => "Magia insuficiente (precisa {$ataque['mag_min']})"];
    }
    if ($monstro['atk'] < $ataque['atk_min']) {
        return ['ok' => false, 'erro' => "Ataque mínimo do monstro é {$ataque['atk_min']}"];
    }
    $stmt = $pdo->prepare("SELECT id_simbolo FROM Ataque_Simbolo WHERE id_ataque = ?");
    $stmt->execute([$ataque['id']]);
    $simbolosNecessarios = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (!empty($simbolosNecessarios)) {
        $stmt2 = $pdo->prepare("SELECT id_simbolo FROM Monstro_Simbolo WHERE id_monstro = ?");
        $stmt2->execute([$monstro['id']]);
        $simbolosMonstro = $stmt2->fetchAll(PDO::FETCH_COLUMN);
        
        $tem = false;
        foreach ($simbolosNecessarios as $s) {
            if (in_array($s, $simbolosMonstro)) {
                $tem = true;
                break;
            }
        }
        if (!$tem) return ['ok' => false, 'erro' => 'Monstro não possui os símbolos necessários'];
    }
    return ['ok' => true];
}

function executarAtaque(&$partida, $jogador, $indiceAtacante, $indiceAtaque, $tipoAlvoInput, $indiceAlvoInput)
{
    $atacante = &$partida['campo'][$jogador][$indiceAtacante];
    if (!$atacante || empty($atacante['ataques_equipados'][$indiceAtaque])) {
        return ['ok' => false, 'erro' => 'Ataque inválido'];
    }

    $ataque = $atacante['ataques_equipados'][$indiceAtaque];
    $alvoTipo = $ataque['alvo'] ?? 'Ativo';
    $dano = (int)$ataque['dano'];
    $oponente = 1 - $jogador;
    $ganhouPontos = 0;

    // Executa o ataque baseado no tipo
    if ($alvoTipo == 'TodosOponente') {
        if ($partida['campo'][$oponente]['ativo']) {
            $partida['campo'][$oponente]['ativo']['hp'] -= $dano;
        }
        foreach ($partida['campo'][$oponente]['banco'] as $i => $m) {
            if ($m) {
                $partida['campo'][$oponente]['banco'][$i]['hp'] -= $dano;
            }
        }
    } 
    else if ($alvoTipo == 'ProprioBanco') {
        foreach ($partida['campo'][$jogador]['banco'] as $i => &$m) {
            if ($m) {
                $m['hp'] += $dano;
                if ($m['hp'] > $m['hp_max']) $m['hp'] = $m['hp_max'];
            }
        }
        return ['ok' => true, 'dano' => 0, 'morreu' => false, 'pontos' => 0, 'fim_jogo' => false, 'vencedor' => null];
    } 
    else {
        if ($tipoAlvoInput == 'ativo') {
            if ($partida['campo'][$oponente]['ativo']) {
                $partida['campo'][$oponente]['ativo']['hp'] -= $dano;
            }
         } else if ($tipoAlvoInput == 'banco') {
            // CORREÇÃO: Bloqueia se o slot estiver vazio
            if (!empty($partida['campo'][$oponente]['banco'][$indiceAlvoInput])) {
                $partida['campo'][$oponente]['banco'][$indiceAlvoInput]['hp'] -= $dano;
            } else {
                return ['ok' => false, 'erro' => 'Não há monstro neste slot do banco!'];
            }
        }
    }

    // Processa mortes do Ativo
    if ($partida['campo'][$oponente]['ativo'] && $partida['campo'][$oponente]['ativo']['hp'] <= 0) {
        $alvoMorto = $partida['campo'][$oponente]['ativo'];
        $ganhouPontos += (int)($alvoMorto['pontos'] ?? 1);
        $partida['cemiterio'][$oponente][] = $alvoMorto;
        $partida['campo'][$oponente]['ativo'] = null;
    }

    // Processa mortes do Banco (se atacou o banco direto ou em área)
    foreach ($partida['campo'][$oponente]['banco'] as $i => $m) {
        if ($m && $m['hp'] <= 0) {
            $ganhouPontos += (int)($m['pontos'] ?? 1);
            $partida['cemiterio'][$oponente][] = $m;
            $partida['campo'][$oponente]['banco'][$i] = null;
        }
    }

    $partida['pontos'][$jogador] += $ganhouPontos;

    // Verifica se o oponente tem monstros para continuar
    $temAtivo = !empty($partida['campo'][$oponente]['ativo']);
    $temBanco = false;
    foreach ($partida['campo'][$oponente]['banco'] as $m) {
        if ($m) { $temBanco = true; break; }
    }

    $fim_jogo = false;
    $vencedor = null;

    if (!$temAtivo && $temBanco) {
        $partida['aguardando_troca'] = $oponente; // Força troca
    } else if (!$temAtivo && !$temBanco) {
        $fim_jogo = true;
        $vencedor = $jogador;
    }

    if (($partida['pontos'][$jogador] ?? 0) >= 10) {
        $fim_jogo = true;
        $vencedor = $jogador;
    }

    if ($fim_jogo) {
        $partida['fim_jogo'] = true;
        $partida['vencedor'] = $vencedor;
    }

    return ['ok' => true, 'dano' => $dano, 'morreu' => $ganhouPontos > 0, 'pontos' => $ganhouPontos, 'fim_jogo' => $fim_jogo, 'vencedor' => $vencedor];
}

// Adicione ou substitua esta função para resetar o limite de equipar
function resetarEquiparTurno(&$partida, $jogador) {
    foreach ($partida['campo'][$jogador]['banco'] as &$m) { if ($m) $m['equipou_turno'] = false; }
    if ($partida['campo'][$jogador]['ativo']) $partida['campo'][$jogador]['ativo']['equipou_turno'] = false;
}


function podePassarTurno($partida, $jogador)
{
    if ($jogador != $partida['jogadorAtual']) return ['ok' => false, 'erro' => 'Não é seu turno'];
    if (!$partida['comprou']) return ['ok' => false, 'erro' => 'Você precisa comprar pelo menos uma carta'];
    return ['ok' => true];
}

function atualizarTurnosCampo(&$partida)
{
    for ($j = 0; $j < 2; $j++) {
        if ($partida['campo'][$j]['ativo']) {
            $partida['campo'][$j]['ativo']['turnosNoCampo']++;
        }
        for ($i = 0; $i < 3; $i++) {
            if ($partida['campo'][$j]['banco'][$i]) {
                $partida['campo'][$j]['banco'][$i]['turnosNoCampo']++;
            }
        }
    }
}
?>