<?php session_start(); ?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Jogar - O Jogo de Cartas</title>
    <link rel="stylesheet" href="../public/css/estilo.css">
    <style>
        .jogar-container { display: flex; gap: 30px; max-width: 900px; margin: 50px auto; padding: 20px; }
        .jogar-card { flex: 1; background: #2b2b2b; border-radius: 15px; padding: 30px; text-align: center; border: 1px solid #444; }
        .jogar-card h2 { color: gold; margin-bottom: 20px; }
        .jogar-card input { width: 100%; padding: 12px; margin: 15px 0; border-radius: 8px; border: none; background: #1e1e1e; color: white; font-size: 16px; }
        .btn-criar, .btn-entrar { background: #00c3ff; color: white; border: none; padding: 15px 30px; border-radius: 8px; font-size: 18px; font-weight: bold; cursor: pointer; text-decoration: none; display: inline-block; transition: 0.3s; }
        .btn-criar:hover, .btn-entrar:hover { background: #0099cc; transform: scale(1.05); }
    </style>
</head>
<body>
    <header><h1>⚔️ O Jogo de Cartas ⚔️</h1></header>
    <nav><a href="../index.php">Menu</a> <a href="deck.php">Deck</a> <a href="cartas.php">Cartas</a></nav>
    <div class="jogar-container">
        <div class="jogar-card">
            <h2>CRIAR PARTIDA</h2>
            <p style="margin:20px 0; color:#aaa;">Crie uma nova partida e compartilhe o ID</p>
            <a href="selecionar_deck.php" class="btn-criar">▶ CRIAR PARTIDA</a>
        </div>
        <div class="jogar-card">
            <h2>ENTRAR EM PARTIDA</h2>
            <form action="../entrar_partida.php" method="GET">
                <input type="text" name="id" placeholder="Digite o ID da partida" required>
                <button type="submit" class="btn-entrar">⏎ ENTRAR</button>
            </form>
        </div>
    </div>
</body>
</html>