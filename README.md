# Jogo de Cartas — Estrutura do Projeto

## Estrutura de Pastas

```
jogo-cartas/
│
├── config/                     # Configuração centralizada
│   ├── config.php              # ★ Todas as constantes (DB, paths, URLs)
│   ├── conexao.php             # Conexão PDO (usa config.php)
│   └── bootstrap.php           # ★ Ponto de entrada: inclui tudo acima + classes
│
├── src/                        # Classes PHP (lógica de negócio)
│   ├── Partida.php             # Classe Partida (criar, salvar, carregar, verificar)
│   └── Regras.php              # Classe RegrasJogo (validações, ataques, turnos)
│
├── views/                      # Páginas HTML/PHP para o navegador
│   ├── jogar.php               # Tela inicial: criar/entrar em partida
│   ├── batalha.php             # ★ Tela principal da batalha
│   ├── deck.php                # Gerenciar deck
│   ├── cartas.php              # Visualizar cartas disponíveis
│   ├── selecionar_deck.php     # Selecionar deck antes de criar partida
│   ├── selecionar_deck_entrar.php  # Selecionar deck antes de entrar
│   ├── tutorial.php            # Regras e tutorial
│   └── feedback.php            # Enviar feedback
│
├── api/                        # Endpoints JSON (chamados via fetch/AJAX)
│   ├── cartas.php              # Listar cartas do BD
│   ├── status_partida.php      # Status atual da partida (polling)
│   ├── verificar_partida.php   # Verifica se partida existe/mudou
│   ├── carregar_partida.php    # Carrega estado da partida
│   ├── obter_banco.php         # Estado do banco de monstros
│   ├── obter_cemiterio.php     # Cemitério do jogador
│   ├── obter_monstro.php       # Dados de um monstro específico
│   ├── salvar_deck.php         # Salvar deck no BD
│   ├── salvar_deck_temporario.php  # Salvar deck na sessão
│   └── verificar_banco_vazio.php   # Verifica se banco está vazio
│
├── public/                     # Arquivos estáticos servidos diretamente
│   ├── css/
│   │   ├── estilo.css          # Estilos globais
│   │   ├── batalha.css         # Estilos da batalha
│   │   └── batalha-novo.css    # (versão alternativa)
│   ├── js/
│   │   ├── batalha.js          # Lógica JS da batalha
│   │   ├── deck.js             # Lógica JS do deck
│   │   ├── cartas.js           # Lógica JS das cartas
│   │   ├── jogar.js            # Lógica JS da tela de jogar
│   │   └── scriptDeck.js       # Script auxiliar do deck
│   └── img/
│       └── monstro_*.jpeg      # Imagens dos monstros
│
├── data/
│   └── partidas/               # Arquivos JSON das partidas em andamento
│       └── *.json
│
├── sql/                        # Scripts e modelos do banco de dados
│   ├── jogo-cartas.sql         # Schema principal
│   ├── jogo-monstros.sql       # Dados dos monstros
│   ├── jogo-naopermanente.sql  # Cartas não-permanentes
│   └── modelo cartas.png       # Diagrama do modelo
│
├── vendor/
│   └── datatables/             # Biblioteca DataTables (CSS + JS)
│
├── index.php                   # ★ Página inicial / menu principal
└── acao.php                    # ★ Controlador de ações da batalha (POST → JSON)
```

## Problemas Resolvidos na Reestruturação

### 1. Arquivos duplicados removidos
- `batalha.php`, `jogar.php`, `deck.php`, etc. existiam tanto na raiz quanto em `view/` com paths diferentes
- Solução: pasta `views/` é a única fonte de verdade para páginas

### 2. `Partida.php` com case inconsistente
- Código fazia `require_once "Partida.php"` mas o arquivo era `partida.php` (minúsculo)
- Em Linux isso causava erro fatal (case-sensitive). Renomeado para `src/Partida.php`

### 3. `view/batalha.php` com requires quebrados
- Usava `require_once "conexao.php"` sem `../` — funcionava apenas por sorte em alguns SOs
- Corrigido para usar o bootstrap centralizado

### 4. Arquivos `api/acao_*.php` eram dead code
- Eram fragments de uma versão anterior que usavam função `salvarPartida()` inexistente
- A versão atual usa `acao.php` unificado com `Partida::salvar()`
- Removidos da nova estrutura

### 5. CSS/JS da pasta `css/` misturados com DataTables
- DataTables ficava dentro de `css/` junto com JS — ilógico
- Movido para `vendor/datatables/`
- `jogo_cartas.sql` estava dentro de `css/` por engano — movido para `sql/`

### 6. Arquivo `"acao copy.php"` e `"verificar coiso.txt"`
- Arquivos temporários/de rascunho na raiz do projeto
- Removidos

### 7. Config hardcoded espalhado
- Cada arquivo tinha sua própria string de conexão ou path relativo frágil
- Centralizado em `config/config.php` com constantes

## Como Incluir nas Páginas

Todo arquivo PHP deve começar com:

```php
<?php
session_start(); // se precisar de sessão
require_once __DIR__ . '/config/bootstrap.php';   // na raiz
require_once __DIR__ . '/../config/bootstrap.php'; // em views/ ou api/
```

Isso já garante: `$pdo`, `Partida`, `RegrasJogo` disponíveis.

## Próximos Passos Sugeridos

- [ ] Adicionar autenticação de usuário (login/cadastro)
- [ ] Usar WebSocket ou SSE em vez de polling para atualizações em tempo real
- [ ] Mover `data/partidas/` para fora da webroot (segurança)
- [ ] Adicionar `.htaccess` para proteger `config/`, `src/`, `data/`
- [ ] Criar `public/index.php` como front controller para URLs limpas
