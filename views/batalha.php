<?php
session_start();
require_once __DIR__ . "/../config/bootstrap.php";

$idPartida = $_GET['id'] ?? $_SESSION['id_partida'] ?? '';
$meuJogador = isset($_GET['jogador']) ? (int) $_GET['jogador'] : (isset($_SESSION['jogador']) ? $_SESSION['jogador'] : null);

if (!$idPartida || !in_array($meuJogador, [0, 1])) {
    if ($idPartida) header("Location: batalha.php?id=" . urlencode($idPartida) . "&jogador=0");
    else header("Location: jogar.php");
    exit;
}

$_SESSION['id_partida'] = $idPartida;
$_SESSION['jogador'] = $meuJogador;

$partida = carregarPartida($idPartida);
if (!$partida) die("<div style='color:white; text-align:center; margin-top:50px;'><h2>❌ Partida não encontrada</h2></div>");

$jogador = $meuJogador;
$outro = 1 - $jogador;

$chave = 'jogador' . ($meuJogador + 1) . '_conectado';
if (empty($partida[$chave])) {
    $partida[$chave] = true;
    salvarPartida($idPartida, $partida);
}

$meuCampo = $partida['campo'][$jogador];
$meuMao = $partida['mao'][$jogador];
$meuDeckCount = count($partida['deck'][$jogador]);
$meuCemiterioCount = count($partida['cemiterio'][$jogador]);

$opCampo = $partida['campo'][$outro];
$opPontos = $partida['pontos'][$outro];
$opDeckCount = count($partida['deck'][$outro]);
$opCemiterioCount = count($partida['cemiterio'][$outro]);

$turnoSetup = ($partida['turno'] === 0);
$meuTurno = ($jogador == $partida['jogadorAtual']);
$oponenteConectado = !empty($partida['jogador' . ($outro + 1) . '_conectado']);
$meuSetupFeito = $partida['setup'][$jogador] ?? false;
$opSetupFeito = $partida['setup'][$outro] ?? false;
$aguardandoTroca = ($partida['aguardando_troca'] ?? null) === $jogador;

$fimJogo = !empty($partida['fim_jogo']);
$venceu = $fimJogo && ($partida['vencedor'] == $jogador);

// Função auxiliar para gerar o HTML dos detalhes da carta (evita repetição de código)
function renderCardDetails($c) {
    $elems = htmlspecialchars($c['elemento1'] ?? '');
    if (!empty($c['elemento2'])) $elems .= ' / ' . htmlspecialchars($c['elemento2']);
    $simbolos = htmlspecialchars($c['simbolos'] ?? 'Nenhum');
    
    $html = '<div class="card-name">' . htmlspecialchars($c['nome']) . '</div>';
    $html .= '<div class="card-element">' . $elems . '</div>';
    $html .= '<div class="card-stats">';
    $html .= '<span>❤️ ' . $c['hp'] . '/' . $c['hp_max'] . '</span>';
    $html .= '<span>⚔️ ' . $c['atk'] . '</span>';
    $html .= '<span>✨ ' . $c['magia'] . '</span>';
    $html .= '</div>';
    $html .= '<div class="card-symbols" title="' . $simbolos . '">' . $simbolos . '</div>';
    
    if (!empty($c['ataques_equipados'])) {
        $qtd = count($c['ataques_equipados']);
        $html .= '<div class="qtd-ataques">' . $qtd . '</div>';
    }
    return $html;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Batalha - Jogador <?= $jogador + 1 ?></title>
    <link rel="stylesheet" href="../public/css/estilo.css">
    <style>
        body, html { margin: 0; padding: 0; width: 100vw; height: 100vh; background-color: #121212; overflow: hidden; font-family: Arial, sans-serif; color: white; user-select: none; }
        .layout-3-colunas { display: flex; width: 100%; height: 100%; }
        .coluna-lateral { width: 240px; min-width: 240px; background-color: #1a1a24; display: flex; flex-direction: column; padding: 20px 15px; box-sizing: border-box; gap: 15px; z-index: 10; box-shadow: 0 0 20px rgba(0,0,0,0.5); }
        .coluna-lateral.esquerda { border-right: 2px solid #2a2a3c; }
        .coluna-lateral.direita { border-left: 2px solid #2a2a3c; }
        .info-box { background: #2a2a3c; padding: 10px; border-radius: 15px; text-align: center; border: 2px solid #444; font-size: 14px; }
        .info-box h3 { margin: 0 0 5px 0; font-size: 16px; color: #ddd; }
        .pontos-destaque { font-size: 28px; color: gold; font-weight: bold; display: block; margin: 5px 0;}
        .btn-lateral { padding: 15px; border-radius: 15px; border: 2px solid #444; font-weight: bold; cursor: pointer; font-size: 15px; width: 100%; color: white; transition: 0.2s; display: flex; align-items: center; justify-content: center; gap: 8px;}
        .btn-deck { background: #28a745; border-color: #1e7e34; }
        .btn-deck:hover:not(:disabled) { background: #218838; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(40,167,69,0.4); }
        .btn-deck:disabled { background: #333; border-color: #555; cursor: not-allowed; color: #777; }
        .btn-cemiterio { background: #6c757d; border-color: #5a6268; }
        .btn-cemiterio:hover { background: #5a6268; transform: translateY(-2px); }
        .btn-passar { background: #ff4444; border-color: #cc0000; margin-top: auto;}
        .btn-passar:hover:not(:disabled) { background: #cc0000; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(255,68,68,0.4);}
        .btn-passar:disabled { background: #333; border-color: #555; color: #777; cursor: not-allowed; }
        
        .coluna-centro { flex: 1; display: flex; flex-direction: column; justify-content: space-between; background: radial-gradient(circle at center, #1e1e2e 0%, #121212 100%); padding: 15px; position: relative; }
        .linha-campo { display: flex; flex-direction: column; align-items: center; gap: 10px; }
        .banco { display: flex; gap: 20px; justify-content: center; width: 100%; }
        
        .slot { width: 110px; height: 155px; background: rgba(42, 48, 64, 0.5); border-radius: 12px; border: 2px dashed #555; position: relative; cursor: pointer; transition: 0.2s; display: flex; justify-content: center; align-items: center; flex-shrink: 0; overflow: hidden;}
        .slot.ocupado { background: #2a3040; border: 2px solid #ffcc00; box-shadow: 0 4px 15px rgba(255, 204, 0, 0.2); }
        .slot.ativo { width: 140px; height: 195px; transform: scale(1.05); z-index: 2; border-width: 3px; margin: 5px 0;}
        .slot img { width: 100%; height: 100%; object-fit: cover; border-radius: 10px; pointer-events: none; }
        
        /* INFORMAÇÕES DA CARTA */
.card-name, .card-element, .card-stats, .card-symbols {
    position: absolute;
    z-index: 5;
    text-shadow: 1px 1px 2px #000, 0 0 3px #000;
    pointer-events: none;
    box-sizing: border-box;
}

/* NOME NO CANTO SUPERIOR ESQUERDO */
.card-name {
    top: 4px;
    left: 4px;
    font-size: 10px;
    font-weight: bold;
    color: #fff;
    background: rgba(0,0,0,0.6);
    padding: 2px 4px;
    border-radius: 4px;
    max-width: calc(100% - 42px);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* ELEMENTO ABAIXO DA BOLINHA, ALINHADO À DIREITA */
.card-element {
    top: 25px;
    right: 4px;
    font-size: 10px;
    color: #ffd700;
    background: rgba(0,0,0,0.6);
    padding: 2px 4px;
    border-radius: 4px;
    font-weight: bold;
    text-align: right;
    max-width: calc(100% - 8px);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* ATRIBUTOS */
.card-stats {
    bottom: 4px;
    left: 4px;
    display: flex;
    flex-direction: column;
    gap: 1px;
    font-size: 11px;
    font-weight: bold;
    color: #fff;
    background: rgba(0,0,0,0.5);
    padding: 3px;
    border-radius: 4px;
}

.card-stats span {
    line-height: 1;
}

/* SÍMBOLOS */
.card-symbols {
    bottom: 4px;
    right: 4px;
    font-size: 9px;
    color: #ffb3b3;
    background: rgba(0,0,0,0.6);
    padding: 2px 4px;
    border-radius: 4px;
    max-width: 60px;
    text-align: right;
    line-height: 1.1;
    font-weight: bold;
}

/* BOLINHA DE QUANTIDADE DE ATAQUES */
.qtd-ataques {
    position: absolute;
    top: 4px;
    right: 4px;
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: #ff3333;
    color: white;
    border: 1px solid white;
    font-size: 10px;
    font-weight: bold;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 10;
    box-sizing: border-box;
    text-shadow: none;
    box-shadow: 0 0 4px rgba(255,0,0,0.7);
}
        /*.qtd-ataques { position: absolute; top: -10px; left: -10px; background: #ff4444; color: white; font-size: 12px; font-weight: bold; width: 24px; height: 24px; border-radius: 50%; display: flex; justify-content: center; align-items: center; border: 2px solid #fff; z-index: 15; box-shadow: 0 0 10px rgba(0,0,0,0.5);} */

        .linha-central { display: flex; align-items: center; justify-content: center; width: 100%; padding: 10px 0; }
        .placar { background: #1a1a24; padding: 10px 30px; border-radius: 30px; border: 1px solid #333; font-size: 18px; font-weight: bold; display: flex; gap: 30px; align-items: center;}
        .placar .vs { color: #555; font-style: italic; font-size: 14px;}
        
        /* MÃO */
        .area-mao { display: flex; justify-content: center; width: 100%; height: 180px; margin-top: 10px; }
        .mao { display: flex; gap: 10px; justify-content: center; width: 100%; max-width: 850px; height: 100%;}
        .slot-mao { width: 110px; height: 165px; border-radius: 10px; border: 2px dashed transparent; transition: 0.2s; display: flex; justify-content: center; flex-shrink: 0;}
        .slot-mao.vazio { border-color: #2a2a3c; background: rgba(42, 48, 64, 0.1); }
        
        .carta-mao { width: 100%; height: 100%; background: #2a3040; border-radius: 8px; cursor: grab; transition: 0.2s; border: 2px solid #555; position: relative; overflow: hidden;}
        .carta-mao:hover { transform: scale(1.1) translateY(-15px); border-color: gold; box-shadow: 0 10px 25px rgba(0,0,0,0.8); z-index: 100;}
        .carta-mao img { width: 100%; height: 100%; object-fit: cover; border-radius: 6px; pointer-events: none; }

        /* MODAIS E OVERLAYS (MANTIDOS) */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.85); z-index: 2000; justify-content: center; align-items: center; }
        .modal-conteudo { background: #1e1e2f; border-radius: 20px; padding: 20px; max-width: 450px; width: 90%; text-align: center; border: 2px solid gold; color: white; max-height: 80vh; overflow-y: auto; box-shadow: 0 0 30px rgba(255,204,0,0.2);}
        .modal-conteudo h3 { color: gold; margin-top: 0; }
        .modal-conteudo button { margin: 8px auto; padding: 12px; background: #ff9800; border: none; border-radius: 10px; cursor: pointer; font-weight: bold; width: 90%; display: block; font-size: 16px; transition: 0.2s;}
        .modal-conteudo button:hover { background: #e68a00; transform: scale(1.02);}
        .btn-fechar { background: #555 !important; color: white;}
        .overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); z-index: 1000; display: flex; justify-content: center; align-items: center; }
        .overlay-content { background: #1e1e2f; padding: 40px; border-radius: 20px; text-align: center; border: 2px solid gold;}
        .alvo-selecionavel { border: 3px solid red !important; cursor: crosshair !important; box-shadow: 0 0 20px red; animation: pulse 1s infinite; }
        .slot-drop-hover { border: 3px dashed #00ff00 !important; background: rgba(0,255,0,0.1) !important; }
        @keyframes pulse { 0% { box-shadow: 0 0 10px red; } 50% { box-shadow: 0 0 25px red; } 100% { box-shadow: 0 0 10px red; } }
        
        .carta-inicial { width: 120px; height: 180px; background: #2a3040; border-radius: 10px; cursor: pointer; transition: 0.2s; display: inline-block; margin: 10px; position: relative; border: 2px solid #555; overflow: hidden;}
        .carta-inicial:hover { transform: scale(1.1); border-color: gold; box-shadow: 0 0 20px rgba(255,204,0,0.5);}
        .carta-inicial img { width: 100%; height: 100%; object-fit: cover; }
    </style>
</head>
<body>

    <!-- TELA DE VITÓRIA / DERROTA -->
    <?php if ($fimJogo): ?>
        <div class="overlay" style="z-index: 9999; background: rgba(0,0,0,0.95);">
            <div class="overlay-content" style="border-color: <?= $venceu ? '#28a745' : '#ff4444' ?>; box-shadow: 0 0 50px <?= $venceu ? 'rgba(40,167,69,0.5)' : 'rgba(255,68,68,0.5)' ?>;">
                <h1 style="font-size: 50px; margin: 0; color: <?= $venceu ? '#28a745' : '#ff4444' ?>;"><?= $venceu ? '🏆 VOCÊ VENCEU!' : '💀 VOCÊ PERDEU' ?></h1>
                <p style="font-size: 20px; color: #aaa;">A partida chegou ao fim.</p>
                <div style="margin-top: 30px;">
                    <a href="jogar.php" style="padding: 15px 30px; background: gold; color: black; text-decoration: none; font-weight: bold; border-radius: 10px; font-size: 18px;">Voltar ao Menu</a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- OVERLAY DE AGUARDANDO OPONENTE -->
    <?php if (!$oponenteConectado && !$fimJogo): ?>
        <div class="overlay">
            <div class="overlay-content">
                <h2>⏳ AGUARDANDO OPONENTE</h2>
                <h1 style="background:#2a2a3c; padding: 10px; border-radius: 10px; letter-spacing: 2px;"><?= htmlspecialchars($idPartida) ?></h1>
            </div>
        </div>
    <?php endif; ?>

    <!-- OVERLAY DE TROCA OBRIGATÓRIA -->
    <?php if ($aguardandoTroca && !$fimJogo): ?>
        <div class="overlay" style="z-index: 3000;">
            <div class="overlay-content" style="border-color: #ff4444; box-shadow: 0 0 30px rgba(255,0,0,0.4);">
                <h2 style="color: #ff4444; margin-bottom: 10px;">⚠️ MONSTRO ATIVO DERROTADO</h2>
                <p>Escolha um monstro do seu banco para entrar no campo:</p>
                <div style="display: flex; gap: 15px; justify-content: center; margin-top: 20px;">
                    <?php foreach ($meuCampo['banco'] as $i => $c): if ($c): ?>
                        <div class="slot ocupado" style="cursor: pointer;" onclick="acao('substituir_ativo', { indiceBanco: <?= $i ?> })">
                            <img src="../public/img/<?= htmlspecialchars($c['imagem']) ?>">
                            <?= renderCardDetails($c) ?>
                        </div>
                    <?php endif; endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- SETUP INICIAL -->
    <?php if ($turnoSetup && $oponenteConectado && !$meuSetupFeito && !$fimJogo): 
        $temBasico = false;
        foreach ($meuMao as $c) { if ($c['evolucao'] == 0) { $temBasico = true; break; } }
    ?>
        <div class="overlay" style="z-index: 2500;">
            <div class="overlay-content">
                <h2 style="color: gold; margin-bottom: 30px;">⚔️ Escolha seu Monstro Inicial</h2>
                <?php if (!$temBasico): ?>
                    <p style="color:red;">Nenhum monstro básico na mão!</p>
                <?php else: ?>
                    <div style="display:flex; gap:20px; flex-wrap:wrap; justify-content:center;">
                        <?php foreach ($meuMao as $i => $c): if ($c['evolucao'] == 0): ?>
                            <div class="carta-inicial" onclick="escolherInicial(<?= $i ?>)">
                                <img src="../public/img/<?= htmlspecialchars($c['imagem']) ?>">
                                <?= renderCardDetails($c) ?>
                            </div>
                        <?php endif; endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php elseif ($turnoSetup && $meuSetupFeito && !$opSetupFeito && !$fimJogo): ?>
        <div class="overlay" style="z-index: 2500;"><div class="overlay-content"><h2>Aguardando oponente escolher...</h2></div></div>
    <?php endif; ?>

    <div class="layout-3-colunas">
        <!-- COLUNA ESQUERDA: OPONENTE -->
        <div class="coluna-lateral esquerda">
            <div class="info-box">
                <h3>JOGADOR <?= $outro + 1 ?> (OPONENTE)</h3>
                <span class="pontos-destaque">⭐ <?= $opPontos ?></span>
                <div style="font-size: 12px; color: #aaa;">📚 Deck: <?= $opDeckCount ?></div>
            </div>
            <button class="btn-lateral btn-cemiterio" onclick="verCemiterio(<?= $outro ?>)">
                💀 Cemitério (<?= $opCemiterioCount ?>)
            </button>
        </div>

        <!-- COLUNA CENTRAL: TABULEIRO DE BATALHA -->
        <div class="coluna-centro">
            <div class="linha-campo">
                <div class="banco">
                    <?php for ($i = 2; $i >= 0; $i--): ?>
                        <div class="slot <?= $opCampo['banco'][$i] ? 'ocupado alvo-inimigo' : '' ?>" data-slot="banco" data-indice="<?= $i ?>" onclick="abrirMenuInimigo('banco', <?= $i ?>)">
                            <?php if ($opCampo['banco'][$i]): $c = $opCampo['banco'][$i]; ?>
                                <img src="../public/img/<?= htmlspecialchars($c['imagem']) ?>">
                                <?= renderCardDetails($c) ?>
                            <?php endif; ?>
                        </div>
                    <?php endfor; ?>
                </div>
                <div class="slot ativo <?= $opCampo['ativo'] ? 'ocupado alvo-inimigo' : '' ?>" data-slot="ativo" data-indice="0" onclick="abrirMenuInimigo('ativo', 0)">
                    <?php if ($opCampo['ativo']): $c = $opCampo['ativo']; ?>
                        <img src="../public/img/<?= htmlspecialchars($c['imagem']) ?>">
                        <?= renderCardDetails($c) ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="linha-central">
                <div class="placar">
                    <span>OPONENTE: <?= $opPontos ?> PTS</span>
                    <span class="vs">VS</span>
                    <span>VOCÊ: <?= $partida['pontos'][$jogador] ?> PTS</span>
                </div>
            </div>

            <div class="linha-campo">
                <div class="slot ativo meu-monstro <?= $meuCampo['ativo'] ? 'ocupado' : '' ?>" data-tipo="ativo" data-indice="0" onclick="abrirMenuMonstro('ativo', 0)">
                    <?php if ($meuCampo['ativo']): $c = $meuCampo['ativo']; ?>
                        <img src="../public/img/<?= htmlspecialchars($c['imagem']) ?>">
                        <?= renderCardDetails($c) ?>
                    <?php endif; ?>
                </div>
                <div class="banco">
                    <?php for ($i = 0; $i < 3; $i++): ?>
                        <div class="slot meu-monstro <?= $meuCampo['banco'][$i] ? 'ocupado' : '' ?>" data-tipo="banco" data-indice="<?= $i ?>" onclick="abrirMenuMonstro('banco', <?= $i ?>)">
                            <?php if ($meuCampo['banco'][$i]): $c = $meuCampo['banco'][$i]; ?>
                                <img src="../public/img/<?= htmlspecialchars($c['imagem']) ?>">
                                <?= renderCardDetails($c) ?>
                            <?php endif; ?>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <div class="area-mao">
                <div class="mao">
                    <?php for ($i = 0; $i < 7; $i++): ?>
                        <?php if (isset($meuMao[$i])): $carta = $meuMao[$i]; ?>
                            <div class="slot-mao">
                                <div class="carta-mao" draggable="<?= ($meuTurno && !$turnoSetup && !$aguardandoTroca && !$fimJogo) ? 'true' : 'false' ?>" data-indice="<?= $i ?>">
                                    <img src="../public/img/<?= htmlspecialchars($carta['imagem']) ?>">
                                    <?= renderCardDetails($carta) ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="slot-mao vazio"></div>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>
            </div>
        </div>

        <!-- COLUNA DIREITA: AÇÕES DO JOGADOR -->
        <div class="coluna-lateral direita">
            <div class="info-box">
                <h3>JOGADOR <?= $jogador + 1 ?> (VOCÊ)</h3>
                <span class="pontos-destaque">⭐ <?= $partida['pontos'][$jogador] ?></span>
                <div style="font-size: 12px; color: #aaa;">Turno <?= $partida['turno'] + 1 ?></div>
            </div>

            <?php if (count($meuMao) >= 7 && !$partida['comprou'] && !$fimJogo): ?>
                <button class="btn-lateral btn-deck" onclick="abrirMenuDescarte()" <?= (!$meuTurno || $turnoSetup) ? 'disabled' : '' ?> style="background: #ff9800; border-color: #e68a00;">
                    ✋ Mão Cheia! Descartar
                </button>
            <?php else: ?>
                <button class="btn-lateral btn-deck" onclick="comprarCarta()" <?= (!$meuTurno || $turnoSetup || $partida['comprou'] || $meuDeckCount == 0 || $fimJogo) ? 'disabled' : '' ?>>
                    📚 Comprar (<?= $meuDeckCount ?>)
                </button>
            <?php endif; ?>

            <button class="btn-lateral btn-cemiterio" onclick="verCemiterio(<?= $jogador ?>)">
                💀 Cemitério (<?= $meuCemiterioCount ?>)
            </button>

            <button class="btn-lateral btn-passar" onclick="acao('passar_turno')" <?= (!$meuTurno || $turnoSetup || $fimJogo) ? 'disabled' : '' ?>>
                ⏭️ PASSAR TURNO
            </button>
        </div>
    </div>

    <!-- MODAIS -->
    <div id="modalAcoes" class="modal">
        <div class="modal-conteudo">
            <h3 id="modalMonstroNome"></h3>
            <div id="modalMonstroStats" style="color:#ddd; margin-bottom:15px; font-size:15px; line-height: 1.6;"></div>
            <div id="listaAtaquesEquipados" style="text-align: left; background: #2a2a3c; padding: 12px; border-radius: 10px; margin-bottom: 15px; font-size: 13px;"></div>
            <div id="modalBotoesAcoes" style="display:flex; flex-direction:column; align-items:center;"></div>
            <button class="btn-fechar" onclick="fecharModal('modalAcoes')">Fechar</button>
        </div>
    </div>

    <div id="modalInimigo" class="modal">
        <div class="modal-conteudo">
            <h3 id="modalInimigoNome"></h3>
            <div id="modalInimigoStats" style="color:#ddd; font-size:15px; line-height: 1.6;"></div>
            <div id="listaAtaquesInimigo" style="text-align: left; background: #2a2a3c; padding: 12px; border-radius: 10px; margin-top: 15px; font-size: 13px;"></div>
            <button class="btn-fechar" onclick="fecharModal('modalInimigo')">Fechar</button>
        </div>
    </div>

    <div id="modalAtaques" class="modal">
        <div class="modal-conteudo">
            <h3>Equipar Ataque</h3>
            <div id="listaAtaques" style="max-height: 350px; overflow-y: auto;"></div>
            <button class="btn-fechar" onclick="fecharModal('modalAtaques')">Cancelar</button>
        </div>
    </div>

    <div id="modalSelecionarAtaque" class="modal">
        <div class="modal-conteudo">
            <h3>Qual ataque usar?</h3>
            <div id="listaAtaquesUsar"></div>
            <button class="btn-fechar" onclick="fecharModal('modalSelecionarAtaque')">Cancelar</button>
        </div>
    </div>

    <div id="modalTrocar" class="modal">
        <div class="modal-conteudo">
            <h3>Trocar Monstro Ativo</h3>
            <div id="listaBancoTroca"></div>
            <button class="btn-fechar" onclick="fecharModal('modalTrocar')">Cancelar</button>
        </div>
    </div>

    <div id="modalDescarte" class="modal">
        <div class="modal-conteudo">
            <h3>Descartar e Comprar</h3>
            <p>Mão cheia! Clique em uma carta para descartá-la e comprar outra.</p>
            <div id="listaDescarte" style="display:flex; flex-wrap:wrap; gap:10px; justify-content:center;"></div>
            <button class="btn-fechar" onclick="fecharModal('modalDescarte')">Cancelar</button>
        </div>
    </div>

    <div id="modalCemiterio" class="modal">
        <div class="modal-conteudo">
            <h3 id="tituloCemiterio"></h3>
            <div id="listaCemiterio" style="display:flex; flex-wrap:wrap; gap:10px; justify-content:center;"></div>
            <button class="btn-fechar" onclick="fecharModal('modalCemiterio')" style="margin-top:20px;">Fechar</button>
        </div>
    </div>

    <script>
        const idPartida = "<?= $idPartida ?>";
        const meuJogador = <?= $jogador ?>;
        const ehMeuTurno = <?= ($meuTurno && !$turnoSetup) ? 'true' : 'false' ?>;
        const aguardandoTroca = <?= $aguardandoTroca ? 'true' : 'false' ?>;
        let aguardandoAlvo = false;
        let indiceAtaqueSelecionado = null;
        let monstroParaEquipar = null; 
        
        const estadoPartida = <?= json_encode($partida) ?>;

        function acao(act, params = {}) {
            let formData = new URLSearchParams();
            formData.append("id_partida", idPartida);
            formData.append("jogador", meuJogador);
            formData.append("acao", act);
            for (let [k, v] of Object.entries(params)) formData.append(k, v);

            fetch("../acao.php", { method: "POST", headers: { "Content-Type": "application/x-www-form-urlencoded" }, body: formData })
                .then(r => r.text())
                .then(text => {
                    try {
                        let res = JSON.parse(text);
                        if (res.ok) {
                            if (res.fim_jogo) { alert("Fim de jogo! Vencedor: Jogador " + (res.vencedor + 1)); window.location.reload(); }
                            else { location.reload(); }
                        } else { alert("Erro: " + res.erro); }
                    } catch (e) { console.error("PHP:", text); alert("Erro no servidor. Veja o console (F12)."); }
                }).catch(() => alert("Erro de conexão."));
        }

        function escolherInicial(indice) { acao("escolher_inicial", { indice: indice }); }
        function comprarCarta() { if(!ehMeuTurno) return alert("Não é seu turno"); acao("comprar"); }
        function fecharModal(id) { document.getElementById(id).style.display = "none"; }

        function abrirMenuDescarte() {
            let container = document.getElementById("listaDescarte");
            container.innerHTML = "";
            estadoPartida.mao[meuJogador].forEach((carta, i) => {
                let div = document.createElement("div");
                div.style.cursor = "pointer";
                div.style.background = "#2a2a3c";
                div.style.padding = "5px";
                div.style.borderRadius = "8px";
                div.style.position = "relative";
                div.style.width = "80px";
                div.style.height = "120px";
                div.style.overflow = "hidden";
                div.innerHTML = `<img src="../public/img/${carta.imagem}" style="width:100%;height:100%;object-fit:cover;border-radius:5px;">
                                 <div style="position:absolute; bottom:0; left:0; right:0; background:rgba(0,0,0,0.8); text-align:center; font-size:10px; padding:2px;">${carta.nome}</div>`;
                div.onclick = () => {
                    fecharModal("modalDescarte");
                    acao("descartar_e_comprar", { indice_descarte: i });
                };
                container.appendChild(div);
            });
            document.getElementById("modalDescarte").style.display = "flex";
        }

        function abrirMenuMonstro(tipo, indice) {
            if (aguardandoTroca) return alert("Você precisa escolher um substituto primeiro!");
            if (!ehMeuTurno) return alert("Não é seu turno");
            let c = tipo === 'ativo' ? estadoPartida.campo[meuJogador].ativo : estadoPartida.campo[meuJogador].banco[indice];
            if (!c) return;

            document.getElementById("modalMonstroNome").innerText = c.nome;
            let elems = c.elemento1 + (c.elemento2 ? ' / ' + c.elemento2 : '');
            document.getElementById("modalMonstroStats").innerHTML = `
                ❤️ Vida: ${c.hp}/${c.hp_max} | ⚔️ Atk: ${c.atk} | ✨ Mag: ${c.magia}<br>
                <span style="color:#8af;">🔮 Elemento: ${elems}</span> | <span style="color:#fa8;">⚡ Símbolos: ${c.simbolos || 'Nenhum'}</span>
            `;

            let ataques = c.ataques_equipados || [];
            let divAtaques = document.getElementById("listaAtaquesEquipados");
            divAtaques.innerHTML = "<b>Inventário de Ataques:</b><br>";
            if (ataques.length === 0) divAtaques.innerHTML += "<i>Nenhum ataque equipado.</i>";
            else ataques.forEach((a) => { divAtaques.innerHTML += `⚔️ ${a.nome} (Dano: ${a.dano})<br>`; });

            let container = document.getElementById("modalBotoesAcoes");
            container.innerHTML = "";

            if (tipo === "ativo" && ataques.length > 0) {
                let btnAtacar = document.createElement("button");
                btnAtacar.innerText = "⚔️ ESCOLHER ATAQUE E ATACAR";
                btnAtacar.style.background = "#ff4444"; btnAtacar.style.color = "white";
                btnAtacar.onclick = () => { fecharModal("modalAcoes"); iniciarAtaque(ataques); };
                container.appendChild(btnAtacar);
            }

            if (estadoPartida.equipou_turno) {
                let txt = document.createElement("p"); txt.innerText = "(Você já equipou um ataque neste turno)"; txt.style.color = "#888"; txt.style.fontSize = "13px"; txt.style.margin = "10px 0 0 0"; container.appendChild(txt);
            } else if (estadoPartida.comprou && ataques.length > 0) {
                let txt = document.createElement("p"); txt.innerText = "(Você comprou uma carta, não pode equipar em quem já tem ataque)"; txt.style.color = "#888"; txt.style.fontSize = "13px"; txt.style.margin = "10px 0 0 0"; container.appendChild(txt);
            } else {
                let btnEquipar = document.createElement("button"); btnEquipar.innerText = "⚡ Equipar Novo Ataque"; btnEquipar.style.background = "gold";
                btnEquipar.onclick = () => { fecharModal("modalAcoes"); monstroParaEquipar = { tipo: tipo, indice: indice, id_monstro: c.id }; abrirMenuAtaques(); };
                container.appendChild(btnEquipar);
            }

            if (tipo === "ativo") {
                let btnTrocar = document.createElement("button"); btnTrocar.innerText = "🔄 Trocar com Banco"; btnTrocar.style.background = "#6c757d";
                btnTrocar.onclick = () => { fecharModal("modalAcoes"); abrirMenuTroca(); };
                container.appendChild(btnTrocar);
            }
            document.getElementById("modalAcoes").style.display = "flex";
        }

        function abrirMenuInimigo(tipo, indice) {
            if (aguardandoTroca) return;
            let c = tipo === 'ativo' ? estadoPartida.campo[1 - meuJogador].ativo : estadoPartida.campo[1 - meuJogador].banco[indice];
            if (!c) {
                if (aguardandoAlvo) alert("Não há monstro neste slot!");
                return;
            }

            if (aguardandoAlvo) {
                let tipoAlvo = tipo === 'ativo' ? 'ativo' : 'banco';
                aguardandoAlvo = false;
                document.querySelectorAll(".alvo-inimigo").forEach(s => s.classList.remove("alvo-selecionavel"));
                acao("atacar", { tipoAlvo: tipoAlvo, indiceAlvo: indice, indice_ataque: indiceAtaqueSelecionado });
                return;
            }

            document.getElementById("modalInimigoNome").innerText = c.nome;
            let elemsOp = c.elemento1 + (c.elemento2 ? ' / ' + c.elemento2 : '');
            document.getElementById("modalInimigoStats").innerHTML = `
                ❤️ Vida: ${c.hp}/${c.hp_max} | ⚔️ Atk: ${c.atk} | ✨ Mag: ${c.magia}<br>
                <span style="color:#8af;">🔮 Elemento: ${elemsOp}</span> | <span style="color:#fa8;">⚡ Símbolos: ${c.simbolos || 'Nenhum'}</span>
            `;
            
            let ataquesOp = c.ataques_equipados || [];
            let divAtaques = document.getElementById("listaAtaquesInimigo");
            divAtaques.innerHTML = "<b>Ataques Equipados:</b><br>";
            if (ataquesOp.length === 0) divAtaques.innerHTML += "<i>Nenhum.</i>";
            else ataquesOp.forEach(a => divAtaques.innerHTML += `⚔️ ${a.nome} (Dano: ${a.dano})<br>`);

            document.getElementById("modalInimigo").style.display = "flex";
        }

        function iniciarAtaque(ataques) {
            if (ataques.length === 1) {
                indiceAtaqueSelecionado = 0;
                verificarTipoAlvo(ataques[0]);
            } else {
                let container = document.getElementById("listaAtaquesUsar");
                container.innerHTML = "";
                ataques.forEach((a, i) => {
                    let btn = document.createElement("button");
                    btn.innerHTML = `⚔️ ${a.nome} <br> <small>(${a.descricao || 'Dano: ' + a.dano})</small>`;
                    btn.onclick = () => { 
                        indiceAtaqueSelecionado = i; 
                        fecharModal("modalSelecionarAtaque");
                        verificarTipoAlvo(a); 
                    };
                    container.appendChild(btn);
                });
                document.getElementById("modalSelecionarAtaque").style.display = "flex";
            }
        }

        function verificarTipoAlvo(ataque) {
            let alvoTipo = ataque.alvo || 'Ativo';
            if (alvoTipo === 'Ativo') {
                acao("atacar", { tipoAlvo: 'ativo', indiceAlvo: 0, indice_ataque: indiceAtaqueSelecionado });
            } else if (alvoTipo === 'TodosOponente' || alvoTipo === 'ProprioBanco') {
                acao("atacar", { tipoAlvo: 'auto', indiceAlvo: 0, indice_ataque: indiceAtaqueSelecionado });
            } else {
                ativarModoAlvo();
            }
        }

        function ativarModoAlvo() {
            aguardandoAlvo = true;
            document.querySelectorAll(".alvo-inimigo").forEach(el => el.classList.add("alvo-selecionavel"));
        }

        function abrirMenuTroca() {
            let banco = estadoPartida.campo[meuJogador].banco;
            let container = document.getElementById("listaBancoTroca");
            container.innerHTML = "";
            let temMonstro = false;
            banco.forEach((monstro, idx) => {
                if (monstro) {
                    temMonstro = true;
                    let btn = document.createElement("button");
                    btn.innerText = monstro.nome + " (❤️" + monstro.hp + " ⚔️" + monstro.atk + ")";
                    btn.onclick = () => { fecharModal("modalTrocar"); acao("trocar_monstro", { indiceBanco: idx }); };
                    container.appendChild(btn);
                }
            });
            if (!temMonstro) container.innerHTML = "<p>Banco vazio.</p>";
            document.getElementById("modalTrocar").style.display = "flex";
        }

        function abrirMenuAtaques() {
            if (!monstroParaEquipar) return;
            let container = document.getElementById("listaAtaques");
            container.innerHTML = "<p style='color:white;'>Carregando...</p>";
            document.getElementById("modalAtaques").style.display = "flex";
            let formData = new URLSearchParams();
            formData.append("id_partida", idPartida); formData.append("jogador", meuJogador);
            formData.append("id_monstro", monstroParaEquipar.id_monstro); formData.append("tipo", monstroParaEquipar.tipo); formData.append("indice", monstroParaEquipar.indice);

            fetch("../api/obter_ataques.php", { method: "POST", body: formData })
                .then(r => r.json())
                .then(data => {
                    container.innerHTML = "";
                    if (data.ok && data.ataques.length > 0) {
                        data.ataques.forEach(a => {
                            let btn = document.createElement("button");
                            btn.innerHTML = `${a.nome} <br> <small>(⚔️${a.dano} | ✨${a.mag_min} | 💪${a.atk_min})</small><br><small style="color:#aaa;">${a.descricao || ''}</small>`;
                            btn.onclick = () => { acao("equipar_ataque", { tipo: monstroParaEquipar.tipo, indice: monstroParaEquipar.indice, id_ataque: a.id }); monstroParaEquipar = null; fecharModal("modalAtaques"); };
                            container.appendChild(btn);
                        });
                    } else { container.innerHTML = "<p>Nenhum ataque compatível.</p>"; }
                }).catch(() => container.innerHTML = "<p>Erro ao carregar.</p>");
        }

        function verCemiterio(jogadorAlvo) {
            let cartas = estadoPartida.cemiterio[jogadorAlvo] || [];
            document.getElementById("tituloCemiterio").innerText = jogadorAlvo === meuJogador ? "Seu Cemitério" : "Cemitério do Oponente";
            let container = document.getElementById("listaCemiterio");
            container.innerHTML = "";
            if (cartas.length === 0) container.innerHTML = "<p>Vazio.</p>";
            else {
                cartas.forEach(c => {
                    let div = document.createElement("div"); 
                    div.style.position = "relative"; div.style.width = "80px"; div.style.height = "120px"; div.style.borderRadius = "8px"; div.style.overflow = "hidden";
                    div.innerHTML = `<img src="../public/img/${c.imagem}" style="width:100%;height:100%;object-fit:cover;">
                                     <div style="position:absolute; bottom:0; left:0; right:0; background:rgba(0,0,0,0.8); text-align:center; font-size:10px; padding:2px;">${c.nome}</div>`;
                    container.appendChild(div);
                });
            }
            document.getElementById("modalCemiterio").style.display = "flex";
        }

        document.querySelectorAll('.carta-mao').forEach(carta => {
            carta.addEventListener('dragstart', (e) => { e.dataTransfer.setData('text/plain', carta.dataset.indice); setTimeout(() => carta.style.opacity = '0.5', 0); });
            carta.addEventListener('dragend', (e) => carta.style.opacity = '1');
        });
        document.querySelectorAll('.meu-monstro').forEach(slot => {
            slot.addEventListener('dragover', (e) => { e.preventDefault(); if (ehMeuTurno && !aguardandoTroca) slot.classList.add('slot-drop-hover'); });
            slot.addEventListener('dragleave', () => slot.classList.remove('slot-drop-hover'));
            slot.addEventListener('drop', (e) => {
                e.preventDefault(); slot.classList.remove('slot-drop-hover');
                if (!ehMeuTurno || aguardandoTroca) return alert("Ação bloqueada.");
                acao("invocar", { indice: e.dataTransfer.getData('text/plain'), slot: slot.dataset.tipo, indiceSlot: slot.dataset.indice });
            });
        });

        let lastTimestamp = <?= (Partida::verificar($idPartida)['timestamp'] ?? 0) ?>;
        setInterval(() => {
            if (document.hidden) return;
            fetch("../api/verificar_partida.php", { method: "POST", headers: { "Content-Type": "application/x-www-form-urlencoded" }, body: "id=" + encodeURIComponent(idPartida) + "&timestamp=" + lastTimestamp })
                .then(r => r.json()).then(data => { if (data.timestamp) lastTimestamp = data.timestamp; if (data.atualizada) location.reload(); }).catch(() => {});
        }, 2000);
    </script>
</body>
</html>