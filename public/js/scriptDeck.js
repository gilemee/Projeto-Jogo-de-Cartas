let deck = []

const LIMITE_DECK = 30
const LIMITE_REPETICAO = 3

// Detecta se estamos em views/ ou na raiz para montar paths corretos
const EM_VIEWS = window.location.pathname.includes('/views/')
const BASE      = EM_VIEWS ? '../' : ''
const API_BASE  = BASE + 'api/'
const IMG_BASE  = BASE + 'public/img/'

document.addEventListener("DOMContentLoaded", () => {

    let deckSalvo   = localStorage.getItem("deckSalvo")
    let nomeDeckSalvo = localStorage.getItem("nomeDeck")

    if (deckSalvo) {
        try { deck = JSON.parse(deckSalvo) } catch { deck = [] }
    }

    if (nomeDeckSalvo && document.getElementById("nomeDeck")) {
        document.getElementById("nomeDeck").value = nomeDeckSalvo
    }

    renderizarDeck()

})


// ============================================================
// ADICIONAR / REMOVER
// ============================================================

function adicionarCarta(id, nome, imagem) {

    if (deck.length >= LIMITE_DECK) {
        alert("Deck cheio (30 cartas)")
        return
    }

    let repetidas = deck.filter(c => c.id == id).length

    if (repetidas >= LIMITE_REPETICAO) {
        alert("Máximo de 3 cartas iguais")
        return
    }

    deck.push({ id, nome, imagem })
    renderizarDeck()
    salvarLocal()

}


function removerCarta(index) {

    deck.splice(index, 1)
    renderizarDeck()
    salvarLocal()

}


// ============================================================
// RENDERIZAR DECK
// ============================================================

function renderizarDeck() {

    let area = document.getElementById("deck")
    if (!area) return

    area.innerHTML = ""

    deck.forEach((carta, index) => {

        let div = document.createElement("div")
        div.className = "carta"
        div.innerHTML = `
<img src="${IMG_BASE}${carta.imagem}" alt="${carta.nome}">
<p>${carta.nome}</p>
`
        div.onclick = () => removerCarta(index)
        area.appendChild(div)

    })

    let contador = document.getElementById("contador")
    if (contador) contador.innerText = deck.length

}


// ============================================================
// PERSISTÊNCIA LOCAL
// ============================================================

function salvarLocal() {

    localStorage.setItem("deckSalvo", JSON.stringify(deck))

    let campoNome = document.getElementById("nomeDeck")
    if (campoNome) localStorage.setItem("nomeDeck", campoNome.value)

}


// ============================================================
// PESQUISA SIMPLES (filtra cartas já renderizadas na página)
// ============================================================

function pesquisarCarta() {

    let pesquisa = document.getElementById("pesquisa").value.toLowerCase()
    let cartas   = document.querySelectorAll(".carta-loja")

    cartas.forEach(carta => {
        let nome = carta.dataset.nome || ""
        carta.style.display = nome.includes(pesquisa) ? "flex" : "none"
    })

}


// ============================================================
// BUSCA AVANÇADA
// ============================================================

function abrirBusca()  { document.getElementById("janelaBusca").style.display = "block"  }
function fecharBusca() { document.getElementById("janelaBusca").style.display = "none"   }


function executarBusca() {

    let filtros = {
        nome:     document.getElementById("buscaNome").value,
        elemento: document.getElementById("buscaElemento").value,
        simbolo:  document.getElementById("buscaSimbolo").value,
        vidaMin:  document.getElementById("vidaMin").value,
        vidaMax:  document.getElementById("vidaMax").value,
        atkMin:   document.getElementById("atkMin").value,
        atkMax:   document.getElementById("atkMax").value,
        magMin:   document.getElementById("magMin").value,
        magMax:   document.getElementById("magMax").value,
        pontosMin: document.getElementById("pontosMin").value
    }

    fetch(API_BASE + "cartas.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(filtros)
    })
    .then(r => {
        if (!r.ok) throw new Error("HTTP " + r.status)
        return r.json()
    })
    .then(cartas => mostrarCartasBusca(cartas))
    .catch(err => {
        console.error("Erro na busca:", err)
        alert("Erro ao buscar cartas. Verifique o console.")
    })

}

function limparBusca() {
        document.getElementById("buscaNome").value = null;
        document.getElementById("buscaElemento").value = "";
        document.getElementById("buscaSimbolo").value = "";
        document.getElementById("vidaMin").value = null;
        document.getElementById("vidaMax").value = null;
        document.getElementById("atkMin").value = null;
        document.getElementById("atkMax").value = null;
        document.getElementById("magMin").value = null;
        document.getElementById("magMax").value = null;
        document.getElementById("pontosMin").value = null;
}

// ============================================================
// MOSTRAR RESULTADOS DA BUSCA
// ============================================================

function mostrarCartasBusca(cartas) {

    let area = document.getElementById("lista-cartas")
    area.innerHTML = ""

    if (cartas.length === 0) {
        area.innerHTML = "<p style='color:#aaa; padding:20px;'>Nenhuma carta encontrada.</p>"
        return
    }

    cartas.forEach(carta => {

        let div = document.createElement("div")
        div.className = "carta carta-loja"
        div.dataset.nome = carta.nome.toLowerCase()

        // Badges de elemento
        let elem2 = carta.elemento2 ? ` / ${carta.elemento2}` : ""

        div.innerHTML = `
<img src="${IMG_BASE}${carta.imagem}" alt="${carta.nome}">
<p>${carta.nome}</p>
<small style="color:#aaa;">${carta.elemento1}${elem2}</small>
<small style="color:#8af;">❤️${carta.hp} ⚔️${carta.atk} ✨${carta.mag}</small>
`
        div.onclick = () => adicionarCarta(carta.id, carta.nome, carta.imagem)
        area.appendChild(div)

    })

    fecharBusca()

}


// ============================================================
// LIMPAR DECK
// ============================================================

function limparDeck() {

    if (confirm("Deseja limpar o deck?")) {
        deck = []
        renderizarDeck()
        salvarLocal()
    }

}


// ============================================================
// SALVAR DECK NO SERVIDOR
// ============================================================

function salvarDeck() {

    if (deck.length < LIMITE_DECK) {
        alert(`Seu deck precisa ter ${LIMITE_DECK} cartas (tem ${deck.length})`)
        return
    }

    let nome = document.getElementById("nomeDeck").value.trim()
    if (!nome) { alert("Dê um nome ao deck antes de salvar"); return }

    fetch(API_BASE + "salvar_deck.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ nome, cartas: deck })
    })
    .then(r => {
        if (!r.ok) throw new Error("HTTP " + r.status)
        return r.json()
    })
    .then(d => alert(d.mensagem || "Deck salvo!"))
    .catch(() => alert("Erro ao salvar deck"))

}


// ============================================================
// EXPORTAR / IMPORTAR
// ============================================================

function exportarDeck() {

    if (deck.length === 0) { alert("Deck vazio"); return }

    let nome = document.getElementById("nomeDeck").value.trim() || "Meu Deck"
    document.getElementById("nomeDeck").value = nome

    let arquivo = new Blob(
        [JSON.stringify({ nome, cartas: deck }, null, 2)],
        { type: "application/json" }
    )

    let link = document.createElement("a")
    link.href = URL.createObjectURL(arquivo)
    link.download = nome.replace(/\s+/g, "_") + ".deck"
    link.click()

}


function abrirDeck() {
    let input = document.getElementById("arquivoDeck")
    input.accept = ".deck"
    input.click()
}


document.addEventListener("DOMContentLoaded", () => {

    let inputArquivo = document.getElementById("arquivoDeck")
    if (!inputArquivo) return

    inputArquivo.addEventListener("change", function (e) {

        let arquivo = e.target.files[0]
        if (!arquivo) return

        if (!arquivo.name.endsWith(".deck")) {
            alert("Selecione um arquivo .deck")
            return
        }

        let leitor = new FileReader()
        leitor.onload = function (evento) {
            try {
                let dados = JSON.parse(evento.target.result)
                deck = dados.cartas || []
                document.getElementById("nomeDeck").value = dados.nome || "Meu Deck"
                renderizarDeck()
                salvarLocal()
            } catch {
                alert("Arquivo de deck inválido")
            }
        }
        leitor.readAsText(arquivo)

    })

})
