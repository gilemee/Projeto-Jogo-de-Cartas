<?php
require_once __DIR__ . "/../config/bootstrap.php";

$cartas = $pdo->query("
    SELECT m.id, m.nome, m.imagem,
           m.vida_base AS hp, m.ataque_base AS atk, m.magia_base AS mag,
           m.pontos_por_derrota AS pontos, m.habilidade,
           m.id_origem_evolucao AS evolucao,
           e1.nome AS elemento1, e2.nome AS elemento2
    FROM Monstro m
    LEFT JOIN Elemento e1 ON e1.id = m.id_elemento1
    LEFT JOIN Elemento e2 ON e2.id = m.id_elemento2
    ORDER BY m.id
")->fetchAll(PDO::FETCH_ASSOC);

$elementos = $pdo->query("SELECT id, nome FROM Elemento ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
$simbolos = $pdo->query("SELECT id, nome FROM Simbolo  ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

$nomesMonstros = [];
foreach ($cartas as $c)
    $nomesMonstros[$c['id']] = $c['nome'];
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Cartas - O Jogo de Cartas</title>
    <link rel="stylesheet" href="../public/css/estilo.css">
    <style>
        .cartas-page {
            display: flex;
            gap: 18px;
            padding: 16px;
            flex: 1;
            min-height: 0;
        }

        .painel-filtros {
            width: 230px;
            flex-shrink: 0;
            background: #2b2b2b;
            border-radius: 12px;
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            overflow-y: auto;
        }

        .painel-filtros h3 {
            margin: 0 0 6px;
            color: #00c3ff;
            font-size: 15px;
        }

        .painel-filtros label {
            font-size: 13px;
            color: #ccc;
            display: block;
            margin-top: 8px;
        }

        .painel-filtros input,
        .painel-filtros select {
            width: 90%;
            padding: 7px;
            margin-top: 3px;
            border-radius: 6px;
            border: none;
            background: #1e1e1e;
            color: white;
            font-size: 13px;
        }

        .painel-filtros input[type="number"] {
            width: calc(50% - 6px);
        }

        .linha-range {
            display: flex;
            gap: 6px;
        }

        .btn-buscar {
            margin-top: 12px;
            width: 100%;
            background: #00c3ff;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 10px;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-limpar {
            width: 100%;
            background: #444;
            color: #ccc;
            border: none;
            border-radius: 8px;
            padding: 8px;
            cursor: pointer;
        }

        .area-resultado {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        .barra-topo {
            display: flex;
            gap: 10px;
            align-items: center;
            margin-bottom: 10px;
        }

        .barra-topo input {
            flex: 1;
            padding: 10px;
            border-radius: 8px;
            border: none;
            background: #2b2b2b;
            color: white;
        }

        .grid-cartas {
            flex: 1;
            overflow-y: auto;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            padding: 10px;
            background: #2b2b2b;
            border-radius: 12px;
        }

        .carta-item {
            width: 145px;
            height: 230px;
            background: #1e1e1e;
            border-radius: 10px;
            border: 2px solid #333;
            overflow: hidden;
            cursor: pointer;
            transition: .2s;
            position: relative;
        }

        .carta-item:hover {
            border-color: #00c3ff;
            transform: scale(1.04);
        }

        .carta-item img {
            width: 100%;
            height: 140px;
            object-fit: cover;
        }

        .carta-info {
            padding: 7px 8px 8px;
        }

        .carta-info .nome {
            font-weight: bold;
            font-size: 13px;
            color: white;
        }

        .carta-info .stats {
            font-size: 11px;
            color: #7acfff;
            display: flex;
            gap: 6px;
        }

        .tag-evolucao {
            position: absolute;
            top: 4px;
            right: 4px;
            background: rgba(0, 0, 0, .7);
            color: #ffd700;
            font-size: 10px;
            padding: 2px 5px;
            border-radius: 4px;
        }

        .modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .75);
            z-index: 200;
            align-items: center;
            justify-content: center;
        }

        .modal-backdrop.aberto {
            display: flex;
        }

        .modal-card {
            background: #2b2b2b;
            border-radius: 14px;
            border: 2px solid #555;
            max-width: 460px;
            height: 670px;
            overflow: hidden;
            padding: 10px
        }

        .modal-card img {
            width: 100%;
            max-height: 450px;
            object-fit: cover;
        }

        .modal-corpo {
            padding: 18px;
        }

        .modal-stats {
            display: flex;
            gap: 16px;
            background: #1e1e1e;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 12px;
        }

        .stat-box {
            text-align: center;
        }

        .stat-box span {
            display: block;
            font-size: 18px;
            font-weight: bold;
            color: #00c3ff;
        }
    </style>
</head>

<body>
    <header>
        <h1>Cartas do Jogo</h1>
    </header>
    <nav><a href="../index.php">Menu</a> <a href="deck.php">Deck</a> <a href="cartas.php">Cartas</a></nav>
    <div class="cartas-page">
        <aside class="painel-filtros">
            <h3>🔍 Filtros</h3>
            <label>Nome</label><input type="text" id="fNome" placeholder="Buscar por nome…">
            <label>Elemento</label><select id="fElemento">
                <option value="">Qualquer</option><?php foreach ($elementos as $e): ?>
                    <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['nome']) ?></option><?php endforeach; ?>
            </select>
            <label>Símbolo</label><select id="fSimbolo">
                <option value="">Qualquer</option><?php foreach ($simbolos as $s): ?>
                    <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nome']) ?></option><?php endforeach; ?>
            </select>
            <label>Vida</label>
            <div class="linha-range"><input type="number" id="fVidaMin" placeholder="mín"><input type="number"
                    id="fVidaMax" placeholder="máx"></div>
            <label>Ataque</label>
            <div class="linha-range"><input type="number" id="fAtkMin" placeholder="mín"><input type="number"
                    id="fAtkMax" placeholder="máx"></div>
            <label>Magia</label>
            <div class="linha-range"><input type="number" id="fMagMin" placeholder="mín"><input type="number"
                    id="fMagMax" placeholder="máx"></div>
            <label>Pontos ao derrotar ≥</label><input type="number" id="fPontos" placeholder="ex: 2">
            <button class="btn-buscar" onclick="executarFiltro()">Buscar</button>
            <button class="btn-limpar" onclick="limparFiltros()">Limpar filtros</button>
        </aside>
        <div class="area-resultado">
            <div class="barra-topo"><input type="text" id="pesquisaRapida" placeholder="Pesquisa rápida..."
                    oninput="pesquisaRapida()"><span id="totalLabel"></span></div>
            <div class="grid-cartas" id="gridCartas">
                <?php foreach ($cartas as $carta): ?>
                    <div class="carta-item" data-nome="<?= strtolower($carta['nome']) ?>" data-id="<?= $carta['id'] ?>"
                        onclick="abrirModal(<?= $carta['id'] ?>)">
                        <?php if ($carta['evolucao']): ?>
                            <div class="tag-evolucao">Evolução</div><?php endif; ?>
                        <img src="../public/img/<?= htmlspecialchars($carta['imagem']) ?>"
                            alt="<?= htmlspecialchars($carta['nome']) ?>" onerror="this.style.display='none'">
                        <div class="carta-info">
                            <p class="nome"><?= htmlspecialchars($carta['nome']) ?></p>
                            <div class="stats"><span>❤️ <?= $carta['hp'] ?></span><span>⚔️
                                    <?= $carta['atk'] ?></span><span>✨ <?= $carta['mag'] ?></span></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="modal-backdrop" id="modalBackdrop" onclick="fecharModalFora(event)">
        <div class="modal-card"><button class="modal-fechar" onclick="fecharModal()">✕</button><img id="modalImg"
                src="">
            <div class="modal-corpo">
                <h2 id="modalNome"></h2>
                <div class="modal-stats" id="modalStats"></div>
                <div class="modal-habilidade" id="modalHabilidade"></div>
                <p id="modalEvolui"></p>
            </div>
        </div>
    </div>
    <script>
        const TODAS_CARTAS = <?= json_encode(array_values($cartas), JSON_UNESCAPED_UNICODE) ?>;
        const NOMES_MONSTROS = <?= json_encode($nomesMonstros, JSON_UNESCAPED_UNICODE) ?>;
        const IMG_BASE = '../public/img/';
        const cartasPorId = {}; TODAS_CARTAS.forEach(c => cartasPorId[c.id] = c);
        function atualizarTotal() { let visiveis = document.querySelectorAll('.carta-item:not([style*="display: none"])').length; document.getElementById('totalLabel').textContent = `${visiveis} carta${visiveis !== 1 ? 's' : ''}`; }
        document.addEventListener('DOMContentLoaded', atualizarTotal);
        function pesquisaRapida() { let q = document.getElementById('pesquisaRapida').value.toLowerCase(); document.querySelectorAll('.carta-item').forEach(el => { el.style.display = (!q || el.dataset.nome.includes(q)) ? '' : 'none'; }); atualizarTotal(); }
        function executarFiltro() {
            let filtros = {
                nome: document.getElementById('fNome').value,
                elemento: document.getElementById('fElemento').value,
                simbolo: document.getElementById('fSimbolo').value,
                vidaMin: document.getElementById('fVidaMin').value,
                vidaMax: document.getElementById('fVidaMax').value,
                atkMin: document.getElementById('fAtkMin').value,
                atkMax: document.getElementById('fAtkMax').value,
                magMin: document.getElementById('fMagMin').value,
                magMax: document.getElementById('fMagMax').value,
                pontosMin: document.getElementById('fPontos').value,
            }; fetch('../api/cartas.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(filtros) }).then(r => r.json()).then(resultado => renderizarCartas(resultado)).catch(err => alert('Erro ao buscar cartas.'));
        }
        function limparFiltros() { ['fNome', 'fElemento', 'fSimbolo', 'fVidaMin', 'fVidaMax', 'fAtkMin', 'fAtkMax', 'fMagMin', 'fMagMax', 'fPontos'].forEach(id => document.getElementById(id).value = ''); document.getElementById('fHabilidade').checked = false; document.getElementById('pesquisaRapida').value = ''; renderizarCartas(TODAS_CARTAS); }
        function renderizarCartas(lista) { let grid = document.getElementById('gridCartas'); grid.innerHTML = ''; if (lista.length === 0) { grid.innerHTML = '<p style="color:#888; padding:30px;">Nenhuma carta encontrada.</p>'; document.getElementById('totalLabel').textContent = '0 cartas'; return; } lista.forEach(carta => { let div = document.createElement('div'); div.className = 'carta-item'; div.dataset.nome = carta.nome.toLowerCase(); div.dataset.id = carta.id; div.onclick = () => abrirModal(carta.id); div.innerHTML = `<div class="tag-evolucao">Evolução</div><img src="${IMG_BASE}${carta.imagem}" alt="${carta.nome}"><div class="carta-info"><p class="nome">${carta.nome}</p><div class="stats"><span>❤️ ${carta.hp}</span><span>⚔️ ${carta.atk}</span><span>✨ ${carta.mag}</span></div></div>`; grid.appendChild(div); cartasPorId[carta.id] = carta; }); document.getElementById('totalLabel').textContent = `${lista.length} carta${lista.length !== 1 ? 's' : ''}`; }
        function abrirModal(id) { let c = cartasPorId[id]; if (!c) return; document.getElementById('modalImg').src = IMG_BASE + c.imagem; document.getElementById('modalNome').textContent = c.nome; document.getElementById('modalStats').innerHTML = `<div class="stat-box"><span>${c.hp}</span><small>Vida</small></div><div class="stat-box"><span>${c.atk}</span><small>Ataque</small></div><div class="stat-box"><span>${c.mag}</span><small>Magia</small></div><div class="stat-box"><span>${c.pontos}</span><small>Pontos</small></div>`; let habDiv = document.getElementById('modalHabilidade'); if (c.habilidade && c.habilidade.trim()) habDiv.innerHTML = `<b>Habilidade:</b> ${c.habilidade}`; else habDiv.innerHTML = ''; let evDiv = document.getElementById('modalEvolui'); if (c.evolucao && NOMES_MONSTROS[c.evolucao]) evDiv.innerHTML = `Evolui de: ${NOMES_MONSTROS[c.evolucao]}`; else evDiv.innerHTML = ''; document.getElementById('modalBackdrop').classList.add('aberto'); }
        function fecharModal() { document.getElementById('modalBackdrop').classList.remove('aberto'); }
        function fecharModalFora(e) { if (e.target === document.getElementById('modalBackdrop')) fecharModal(); }
    </script>
</body>

</html>