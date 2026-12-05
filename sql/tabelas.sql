
DROP DATABASE IF EXISTS jogo_cartas;

CREATE DATABASE IF NOT EXISTS jogo_cartas;
USE jogo_cartas;

-- =========================================================
-- 1. JOGADORES
-- =========================================================

CREATE TABLE Jogador ( 
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(100) NOT NULL,
    xp INT DEFAULT 0
);

-- =========================================================
-- 2. CATÁLOGO
-- =========================================================

CREATE TABLE Elemento (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(50) NOT NULL
);

CREATE TABLE Simbolo (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(50) NOT NULL
);

CREATE TABLE Monstro (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(100) NOT NULL,
    habilidade TEXT,
    imagem VARCHAR(255),
    vida_base INT NOT NULL,
    ataque_base INT NOT NULL,
    magia_base INT NOT NULL,
    pontos_por_derrota INT DEFAULT 1,
    id_elemento1 INT NOT NULL,
    id_elemento2 INT NULL,
    id_origem_evolucao INT NULL,
    FOREIGN KEY (id_elemento1) REFERENCES Elemento(id),
    FOREIGN KEY (id_elemento2) REFERENCES Elemento(id),
    FOREIGN KEY (id_origem_evolucao) REFERENCES Monstro(id)
);

CREATE TABLE Ataque (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(100) NOT NULL,
    descricao TEXT,
    dano_base INT DEFAULT 0,
    custo_magia INT DEFAULT 0,
    relacionamento_simbolo ENUM('E','OU') DEFAULT 'E'
);

CREATE TABLE EfeitoAtaque (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(100) NOT NULL
);

CREATE TABLE Item (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(100) NOT NULL,
    descricao TEXT,
    imagem VARCHAR(255)
);

CREATE TABLE EfeitoItem (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(100) NOT NULL
);

-- =========================================================
-- RELACIONAMENTOS
-- =========================================================

CREATE TABLE Monstro_Simbolo (
    id_monstro INT,
    id_simbolo INT,
    PRIMARY KEY (id_monstro, id_simbolo),
    FOREIGN KEY (id_monstro) REFERENCES Monstro(id),
    FOREIGN KEY (id_simbolo) REFERENCES Simbolo(id)
);

CREATE TABLE Monstro_Elemento (
    id_monstro INT,
    id_elemento INT,
    PRIMARY KEY (id_monstro, id_elemento),
    FOREIGN KEY (id_monstro) REFERENCES Monstro(id),
    FOREIGN KEY (id_elemento) REFERENCES Elemento(id)
);

CREATE TABLE Ataque_Simbolo (
    id_ataque INT,
    id_simbolo INT,
    PRIMARY KEY (id_ataque, id_simbolo),
    FOREIGN KEY (id_ataque) REFERENCES Ataque(id),
    FOREIGN KEY (id_simbolo) REFERENCES Simbolo(id)
);

CREATE TABLE Ataque_EfeitoAtaque (    
    id_ataque INT,
    id_efeitoAtaque INT,
    valor INT,
    alvo ENUM('TodosOponente', 'ParteOponente', 'TodosBanco', 'ParteBanco'),
    PRIMARY KEY (id_ataque, id_efeitoAtaque),
    FOREIGN KEY (id_ataque) REFERENCES Ataque(id),
    FOREIGN KEY (id_efeitoAtaque) REFERENCES EfeitoAtaque(id)
);

CREATE TABLE Item_EfeitoItem (    
    id_item INT,
    id_efeitoItem INT,
    valor INT,
    e_percentual TINYINT,
    alvo ENUM('TodosOponente', 'ParteOponente', 'TodosBanco', 'ParteBanco'),
    PRIMARY KEY (id_item, id_efeitoItem),
    FOREIGN KEY (id_item) REFERENCES Item(id),
    FOREIGN KEY (id_efeitoItem) REFERENCES EfeitoItem(id)
);

-- =========================================================
-- 3. DECKS DO JOGADOR
-- =========================================================

CREATE TABLE Deck_Usuario (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_jogador INT,
    nome_deck VARCHAR(50) DEFAULT 'Meu Baralho',
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_jogador) REFERENCES Jogador(id)
);

CREATE TABLE Deck_Composicao (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_deck INT,
    id_monstro INT NULL,
    id_item INT NULL,
    quantidade INT DEFAULT 1,
    FOREIGN KEY (id_deck) REFERENCES Deck_Usuario(id),
    FOREIGN KEY (id_monstro) REFERENCES Monstro(id),
    FOREIGN KEY (id_item) REFERENCES Item(id)
);

-- =========================================================
-- ÍNDICES
-- =========================================================

CREATE INDEX idx_deck_user ON Deck_Composicao(id_deck);