let deck = []

function mostrarCartas() {

    let lista = document.getElementById("listaCartas")
    lista.innerHTML = ""

    let busca = document.getElementById("pesquisa").value.toLowerCase()

    cartas.forEach(c => {

        if (c.nome.toLowerCase().includes(busca)) {

            let div = document.createElement("div")
            div.className = "carta"
            div.innerText = c.nome

            div.onclick = function () {
                addCarta(c.nome)
            }

            lista.appendChild(div)

        }

    })

}

function addCarta(nome) {

    let qtd = deck.filter(c => c == nome).length

    if (qtd >= 3) {

        alert("Máximo 3 cartas iguais")
        return

    }

    deck.push(nome)
    mostrarDeck()

}

function mostrarDeck() {

    let area = document.getElementById("deckCartas")
    area.innerHTML = ""

    deck.forEach((c, i) => {

        let div = document.createElement("div")
        div.className = "carta"
        div.innerText = c

        div.onclick = function () {

            deck.splice(i, 1)
            mostrarDeck()

        }

        area.appendChild(div)

    })

}

function salvarDeck() {

    if (deck.length < 10) {

        alert("Deck precisa de 10 cartas")
        return

    }

    alert("Deck salvo!")

}

function exportarDeck() {

    let codigo = deck.join(",")

    let blob = new Blob([codigo])

    let a = document.createElement("a")

    a.href = URL.createObjectURL(blob)

    a.download = "deck.deck"

    a.click()

}

function importarDeck(e) {

    let file = e.target.files[0]

    let reader = new FileReader()

    reader.onload = function () {

        deck = reader.result.split(",")

        mostrarDeck()

    }

    reader.readAsText(file)

}

document.getElementById("pesquisa").oninput = mostrarCartas

mostrarCartas()