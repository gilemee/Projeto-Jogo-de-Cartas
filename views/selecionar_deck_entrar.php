<?php
session_start();
require_once __DIR__ . "/../config/bootstrap.php";

$idPartida = $_GET['id'] ?? '';
if(!$idPartida) { header("Location: jogar.php"); exit; }

$sql = "SELECT id, nome_deck, (SELECT SUM(quantidade) FROM Deck_Composicao WHERE id_deck = d.id) as total_cartas FROM Deck_Usuario d";
$decks = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Selecionar Deck - Jogador 2</title>
    <link rel="stylesheet" href="../public/css/estilo.css">
    <style>
        .deck-container { max-width: 800px; margin: 30px auto; padding: 20px; }
        .deck-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; margin: 30px 0; }
        .deck-card { background: #2b2b2b; border-radius: 10px; padding: 20px; cursor: pointer; transition: 0.3s; border: 2px solid #444; }
        .deck-card:hover { transform: translateY(-5px); border-color: #00c3ff; }
        .deck-card.selecionado { border-color: #00ff88; box-shadow: 0 0 20px #00ff88; }
        .deck-card.valid { border-left: 5px solid #00ff88; }
        .deck-card.invalid { border-left: 5px solid #ff4444; }
        .btn-entrar { background: #00c3ff; color: white; border: none; padding: 15px 50px; font-size: 20px; border-radius: 10px; cursor: pointer; display: block; margin: 20px auto; }
        .btn-entrar:disabled { background: #444; cursor: not-allowed; }
    </style>
</head>
<body>
    <header><h1>SELECIONE SEU DECK (JOGADOR 2)</h1></header>
    <nav><a href="jogar.php">Voltar</a></nav>
    <div class="deck-container">
        <p>Partida: <strong><?= htmlspecialchars($idPartida) ?></strong></p>
        <?php if(empty($decks)): ?>
            <div><h2>Nenhum deck encontrado</h2><a href="deck.php" class="botao">Criar Deck</a></div>
        <?php else: ?>
            <div class="deck-grid">
                <?php foreach($decks as $deck): $total = (int)$deck['total_cartas']; $isValid = ($total == 30); ?>
                    <div class="deck-card <?= $isValid ? 'valid' : 'invalid' ?>" onclick="selecionarDeck(<?= $deck['id'] ?>, this)" data-id="<?= $deck['id'] ?>" data-valid="<?= $isValid ? '1' : '0' ?>">
                        <h3><?= htmlspecialchars($deck['nome_deck']) ?></h3>
                        <p>Cartas: <?= $total ?>/30</p>
                        <?= $isValid ? '<p style="color:#00ff88;">✓ Deck válido</p>' : '<p style="color:#ff4444;">✗ Faltam '. (30 - $total) .' cartas</p>' ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <form id="formDeck" action="../confirmar_entrada.php" method="POST">
                <input type="hidden" name="id_partida" value="<?= htmlspecialchars($idPartida) ?>">
                <input type="hidden" name="id_deck" id="idDeckSelecionado">
                <button type="submit" class="btn-entrar" id="btnEntrar" disabled>▶ ENTRAR NA PARTIDA</button>
            </form>
        <?php endif; ?>
    </div>
    <script>
        function selecionarDeck(id, elemento) {
            if(elemento.dataset.valid !== '1') { alert("Este deck não tem 30 cartas!"); return; }
            document.querySelectorAll('.deck-card').forEach(c => c.classList.remove('selecionado'));
            elemento.classList.add('selecionado');
            document.getElementById('idDeckSelecionado').value = id;
            document.getElementById('btnEntrar').disabled = false;
        }
    </script>
</body>
</html>