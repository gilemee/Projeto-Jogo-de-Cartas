<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Tutorial - O Jogo de Cartas</title>
    <!-- O ../public/ é essencial porque estamos na pasta views -->
    <link rel="stylesheet" href="../public/css/estilo.css">
    <link rel="stylesheet" href="../public/css/tutorial.css">
</head>
<body>

    <header>
        <h1>📖 Tutorial - O Jogo de Cartas</h1>
    </header>
    
    <nav>
        <a href="../index.php">Menu Principal</a>
        <a href="jogar.php">Jogar</a>
    </nav>

    <div class="tutorial-wrapper">
        
        <!-- BARRA LATERAL (BOTÕES) -->
        <div class="tutorial-sidebar">
            <h2>Tópicos do Jogo</h2>
            
            <!-- A classe 'active' no primeiro item faz ele já começar selecionado -->
            <div class="menu-item active" onclick="abrirAba(event, 'aba1')">Conceitos Básicos</div>
            <div class="menu-item" onclick="abrirAba(event, 'aba2')">Estrutura de um Monstro</div>
            <div class="menu-item" onclick="abrirAba(event, 'aba3')">Significado das Características</div>
            <div class="menu-item" onclick="abrirAba(event, 'aba4')">Estrutura de Ataques</div>
            <div class="menu-item" onclick="abrirAba(event, 'aba5')">Campo de Batalha</div>
            <div class="menu-item" onclick="abrirAba(event, 'aba6')">Como Montar um Deck</div>
            <div class="menu-item" onclick="abrirAba(event, 'aba7')">Como Iniciar uma Partida</div>
            <div class="menu-item" onclick="abrirAba(event, 'aba8')">Explicações sobre Mecânicas</div>
            <div class="menu-item" onclick="abrirAba(event, 'aba9')">Limitadores</div>
            <div class="menu-item" onclick="abrirAba(event, 'aba10')">Outras Dúvidas</div>
        </div>

        <!-- ÁREA CENTRAL (IMAGENS) -->
        <div class="tutorial-content">
            
            <!-- A classe 'active' na primeira aba faz a imagem A aparecer por padrão -->
            <div id="aba1" class="conteudo-aba active">
                <img src="../public/img/1tutorialA.png" alt="Conceitos Básicos" class="imagem-tutorial" onerror="this.style.display='none'">
            </div>

            <div id="aba2" class="conteudo-aba">
                <img src="../public/img/1tutorialB.png" alt="Estrutura de Monstro" class="imagem-tutorial" onerror="this.style.display='none'">
            </div>

            <div id="aba3" class="conteudo-aba">
                <img src="../public/img/1tutorialC.png" alt="Características" class="imagem-tutorial" onerror="this.style.display='none'">
            </div>

            <div id="aba4" class="conteudo-aba">
                <img src="../public/img/1tutorialD.png" alt="Ataques" class="imagem-tutorial" onerror="this.style.display='none'">
            </div>

            <div id="aba5" class="conteudo-aba">
                <img src="../public/img/1tutorialE.png" alt="Campo de Batalha" class="imagem-tutorial" onerror="this.style.display='none'">
            </div>

            <div id="aba6" class="conteudo-aba">
                <img src="../public/img/1tutorialF.png" alt="Montar Deck" class="imagem-tutorial" onerror="this.style.display='none'">
            </div>

            <div id="aba7" class="conteudo-aba">
                <img src="../public/img/1tutorialG.png" alt="Iniciar Partida" class="imagem-tutorial" onerror="this.style.display='none'">
            </div>

            <div id="aba8" class="conteudo-aba">
                <img src="../public/img/1tutorialH.png" alt="Mecânicas" class="imagem-tutorial" onerror="this.style.display='none'">
            </div>

            <div id="aba9" class="conteudo-aba">
                <img src="../public/img/1tutorialI.png" alt="Limitadores" class="imagem-tutorial" onerror="this.style.display='none'">
            </div>

            <div id="aba10" class="conteudo-aba">
                <img src="../public/img/1tutorialJ.png" alt="Dúvidas" class="imagem-tutorial" onerror="this.style.display='none'">
            </div>

        </div>
    </div>

    <script>
        function abrirAba(event, idAba) {
            // Remove a classe 'active' de TODOS os botões
            const menuItems = document.querySelectorAll('.menu-item');
            menuItems.forEach(item => item.classList.remove('active'));

            // Adiciona 'active' apenas no botão que foi clicado
            event.currentTarget.classList.add('active');

            // Esconde TODAS as abas de conteúdo
            const conteudos = document.querySelectorAll('.conteudo-aba');
            conteudos.forEach(conteudo => conteudo.classList.remove('active'));

            // Mostra APENAS a aba correspondente ao botão clicado
            document.getElementById(idAba).classList.add('active');
        }
    </script>
</body>
</html>