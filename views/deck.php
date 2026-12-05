<?php
require_once __DIR__ . "/../config/bootstrap.php";

$sql = "SELECT m.id, m.nome, m.imagem, m.vida_base AS hp, m.ataque_base AS atk, m.magia_base AS mag, m.pontos_por_derrota AS pontos, m.id_origem_evolucao AS evolucao, e1.nome AS elemento1, e2.nome AS elemento2
			FROM Monstro m
			LEFT JOIN Elemento e1 ON e1.id = m.id_elemento1
			LEFT JOIN Elemento e2 ON e2.id = m.id_elemento2";
$stmt = $pdo->query($sql);
$cartas = $stmt->fetchAll(PDO::FETCH_ASSOC);

$elementos = $pdo->query("SELECT id,nome FROM Elemento")->fetchAll(PDO::FETCH_ASSOC);
$simbolos = $pdo->query("SELECT id,nome FROM Simbolo")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Editor de Deck</title>
    <link rel="stylesheet" href="../public/css/estilo.css">
    <script src="../public/js/scriptDeck.js" defer></script>
    <style>
        .botoes-deck {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
            flex-wrap: wrap;
        }
    </style>
</head>

<body>
    <a class="voltar" href="../index.php">← Voltar</a>
    <header>
        <h1>Editor de Deck</h1>
    </header>
    <nav><a href="../index.php">Menu</a> <a href="deck.php">Deck</a> <a href="cartas.php">Cartas</a></nav>
    <div class="container">
        <div class="deck-editor">
            <div class="coluna">
                <h2>Seu Deck (<span id="contador">0</span>/30)</h2>
                <input type="text" id="nomeDeck" placeholder="Nome do Deck" class="pesquisa" style="margin-bottom:10px">
                <div class="botoes-deck">
                    <button onclick="salvarDeck()">Salvar Deck</button>
                    <button onclick="abrirDeck()">Abrir Deck</button>
                    <button onclick="exportarDeck()">Exportar Deck</button>
                    <button onclick="limparDeck()">Limpar Deck</button>
                </div>
                <input type="file" id="arquivoDeck" style="display:none">
                <div id="deck" class="area-cartas"></div>
            </div>
            <div class="coluna">
                <h2>Todas as Cartas</h2>
                <input class="pesquisa" type="text" id="pesquisa" placeholder="Pesquisar carta"
                    onkeyup="pesquisarCarta()">
                <button class="botao" onclick="abrirBusca()">Pesquisa Avançada</button>
                <div id="janelaBusca" class="janela-busca" style="display:none">
                    <h3>Pesquisa Avançada</h3>
                    <label>Nome</label><input type="text" id="buscaNome">
                    <label>Elemento</label><select id="buscaElemento">
                        <option value="">Qualquer</option><?php foreach ($elementos as $e): ?>
                            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['nome']) ?></option><?php endforeach; ?>
                    </select>
                    <label>Símbolo</label><select id="buscaSimbolo">
                        <option value="">Qualquer</option><?php foreach ($simbolos as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nome']) ?></option><?php endforeach; ?>
                    </select>
                    <label>Vida</label><input type="number" id="vidaMin" placeholder="mín"><input type="number"
                        id="vidaMax" placeholder="máx">
                    <label>Ataque</label><input type="number" id="atkMin" placeholder="mín"><input type="number"
                        id="atkMax" placeholder="máx">
                    <label>Magia</label><input type="number" id="magMin" placeholder="mín"><input type="number"
                        id="magMax" placeholder="máx">
                    <label>Pontos ao derrotar</label><input type="number" id="pontosMin">
                    <div style="margin-top:10px">
                        <button class="botao" onclick="executarBusca()">Buscar</button>
                        <button class="botao" onclick="fecharBusca()">Fechar</button>
                        <button class="botao" onclick="limparBusca()">Limpar</button>
                    </div>
                </div>
                <div id="lista-cartas" class="area-cartas">
                    <?php foreach ($cartas as $carta): ?>
                        <div class="carta carta-loja" data-id="<?= $carta['id'] ?>"
                            data-nome="<?= strtolower($carta['nome']) ?>"
                            data-imagem="<?= htmlspecialchars($carta['imagem']) ?>"
                            onclick='adicionarCarta(<?= $carta["id"] ?>, <?= json_encode($carta["nome"]) ?>, <?= json_encode($carta["imagem"]) ?>)'>
                            <img src="../public/img/<?= htmlspecialchars($carta['imagem']) ?>"
                                alt="<?= htmlspecialchars($carta['nome']) ?>">
                            <p><?= htmlspecialchars($carta['nome']) ?></p>
                            <small
                                style="color:#aaa;"><?= htmlspecialchars($carta['elemento1']) ?><?= $carta['elemento2'] ? ' / ' . htmlspecialchars($carta['elemento2']) : '' ?></small>
                            <small style="color:#8af;">❤️<?= $carta['hp'] ?> ⚔️<?= $carta['atk'] ?>
                                ✨<?= $carta['mag'] ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</body>

</html>