<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>O Jogo de Cartas</title>
    <link rel="stylesheet" href="public/css/estilo.css">
</head>

<body>

    <header>
        <h1>⚔️ O Jogo de Cartas ⚔️</h1>
    </header>

    <div class="container">
        <div class="botoes">
            <a class="botaoMenu botao" id="botaoJogar" href="views/jogar.php">Jogar Agora</a>
            <a class="botaoMenu botao" id="botaoDeck" href="views/deck.php">Deck</a>
            <a class="botaoMenu botao" id="botaoCartas" href="views/cartas.php">Cartas</a>
            <a class="botaoMenu botao" id="botaoRegras" href="views/tutorial.php">Regras</a>
            
            <!-- Botão chamando a função do Toast -->
            <button class="botaoMenu botao" id="botaoFeedback" onclick="mostrarToastFeedback()">Feedback</button>
        </div>
    </div>

    <!-- SCRIPT DO TOAST (NOTIFICAÇÃO) -->
    <script>
        function mostrarToastFeedback() {
            // 1. Verifica se já existe um toast na tela para não criar vários
            if (document.getElementById('toastFeedback')) return;

            // 2. Cria a caixa do Toast
            const toast = document.createElement('div');
            toast.id = 'toastFeedback';
            
            // 3. Aplica os estilos DIRETAMENTE no elemento (para não ter erro de CSS)
            toast.style.position = 'fixed';
            toast.style.top = '20px';
            toast.style.right = '20px';
            toast.style.backgroundColor = '#1a1f2f';
            toast.style.borderLeft = '5px solid #00c3ff';
            toast.style.padding = '20px';
            toast.style.borderRadius = '8px';
            toast.style.boxShadow = '0 10px 30px rgba(0,0,0,0.6)';
            toast.style.zIndex = '999999';
            toast.style.color = 'white';
            toast.style.fontFamily = 'Arial, sans-serif';
            toast.style.maxWidth = '350px';
            toast.style.animation = 'deslizarEntrada 0.3s ease-out forwards';

            // 4. Coloca o conteúdo HTML dentro
            toast.innerHTML = `
                <h3 style="margin: 0 0 10px 0; color: gold; font-size: 18px;">📝 Feedback</h3>
                <p style="margin: 0 0 15px 0; font-size: 14px; line-height: 1.4;">Deseja abrir o nosso formulário no Google Forms para enviar sugestões?</p>
                <div style="display: flex; gap: 10px;">
                    <button onclick="irParaFormulario()" style="flex: 1; background: #00c3ff; color: black; border: none; padding: 10px; border-radius: 5px; font-weight: bold; cursor: pointer;">Sim, abrir</button>
                    <button onclick="fecharToast()" style="flex: 1; background: #444; color: white; border: none; padding: 10px; border-radius: 5px; cursor: pointer;">Cancelar</button>
                </div>
            `;

            // 5. Adiciona a animação do CSS no topo do documento
            const style = document.createElement('style');
            style.innerHTML = `
                @keyframes deslizarEntrada {
                    from { transform: translateX(120%); }
                    to { transform: translateX(0); }
                }
                @keyframes deslizarSaida {
                    from { transform: translateX(0); opacity: 1; }
                    to { transform: translateX(120%); opacity: 0; }
                }
            `;
            document.head.appendChild(style);

            // 6. Coloca o Toast na página
            document.body.appendChild(toast);

            // 7. (Opcional) Fecha o toast automaticamente após 10 segundos
            setTimeout(() => {
                fecharToast();
            }, 10000);
        }

        function fecharToast() {
            const toast = document.getElementById('toastFeedback');
            if (toast) {
                toast.style.animation = 'deslizarSaida 0.3s ease-in forwards';
                // Espera a animação terminar para remover do HTML
                setTimeout(() => { toast.remove(); }, 300);
            }
        }

        function irParaFormulario() {
            // COLOQUE O SEU LINK DO GOOGLE FORMS AQUI!
            const linkForms = "https://forms.gle/vXZ5wz2E24Nvuh6M7";
            
            // Abre em nova aba
            window.open(linkForms, '_blank');
            
            // Fecha a notificação
            fecharToast();
        }
    </script>
</body>

</html>
            

