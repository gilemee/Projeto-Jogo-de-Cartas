let cartaSelecionada = null

function selecionarCarta(i) {

    let cartas = document.querySelectorAll(".carta")

    cartas.forEach(c => c.classList.remove("selecionada"))

    cartas[i].classList.add("selecionada")

    cartaSelecionada = i

}

function invocarNoSlot(slot) {

    if (cartaSelecionada == null) {

        alert("Selecione uma carta")
        return

    }

    fetch("acao.php", {

        method: "POST",

        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },

        body: "acao=invocar&indice=" + cartaSelecionada + "&slot=" + slot

    })

        .then(r => r.json())

        .then(d => {

            if (d.ok) {

                location.reload()

            } else {

                alert(d.erro)

            }

        })

}

function comprarCarta() {

    fetch("acao.php", {

        method: "POST",

        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },

        body: "acao=comprar"

    })

        .then(r => r.json())

        .then(d => {

            if (d.ok) {

                location.reload()

            } else {

                alert(d.erro)

            }

        })

}

function passarTurno() {

    fetch("acao.php", {

        method: "POST",

        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },

        body: "acao=turno"

    })

        .then(() => location.reload())

}

// ============================================
// FUNÇÃO PARA ESCOLHER INICIAL (UMA ÚNICA VEZ)
// ============================================
function escolherInicial(indice) {
    console.log("Escolhendo carta índice:", indice);

    // Desabilitar cliques IMEDIATAMENTE para evitar múltiplos cliques
    document.querySelectorAll('.carta-inicial').forEach(c => {
        c.style.pointerEvents = 'none';
        c.style.opacity = '0.5';
        c.onclick = null; // Remover o evento de clique
    });

    // Mostrar mensagem de "processando"
    const overlayContent = document.querySelector('.overlay-content');
    if (overlayContent) {
        overlayContent.innerHTML = `
            <h2 style="color:gold;">⚔️ PROCESSANDO...</h2>
            <p style="margin:20px 0;">Aguardando confirmação...</p>
            <div style="width:50px; height:50px; border:5px solid #00c3ff; border-top-color:transparent; border-radius:50%; margin:20px auto; animation:spin 1s linear infinite;"></div>
        `;
    }

    fetch('acao.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'acao=escolher_inicial&indice=' + indice
    })
        .then(r => r.json())
        .then(d => {
            if (d.ok) {
                console.log("Escolha feita com sucesso! Aguardando oponente...");
                // Mudar a mensagem para aguardando oponente
                const overlay = document.querySelector('.overlay');
                if (overlay) {
                    overlay.innerHTML = `
                    <div class="overlay-content">
                        <h2 style="color:gold;">⏳ AGUARDANDO OPONENTE</h2>
                        <p style="margin:20px 0;">Você já escolheu seu monstro inicial.</p>
                        <p>Aguardando oponente escolher o dele...</p>
                        <div style="width:50px; height:50px; border:5px solid #00c3ff; border-top-color:transparent; border-radius:50%; margin:20px auto; animation:spin 1s linear infinite;"></div>
                    </div>
                `;
                }
                // Aguardar 2 segundos e recarregar para verificar
                setTimeout(() => location.reload(), 2000);
            } else {
                alert("Erro: " + d.erro);
                // Reabilitar cliques em caso de erro
                location.reload(); // Recarregar para resetar
            }
        })
        .catch(err => {
            console.error("Erro na requisição:", err);
            alert("Erro de conexão js");
            location.reload(); // Recarregar para resetar
        });
}