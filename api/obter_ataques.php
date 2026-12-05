<?php
session_start();
require_once __DIR__ . '/../config/bootstrap.php';
header('Content-Type: application/json');

$idPartida = $_POST['id_partida'] ?? '';
$jogador = (int)($_POST['jogador'] ?? -1);
$idMonstro = (int)($_POST['id_monstro'] ?? 0);
$tipo = $_POST['tipo'] ?? 'ativo';
$indice = (int)($_POST['indice'] ?? 0);

if (!$idPartida || $jogador < 0 || !$idMonstro) {
    echo json_encode(['ok'=>false, 'erro'=>'Parâmetros inválidos']); exit;
}

$partida = carregarPartida($idPartida);
$monstro = $tipo === 'ativo' ? $partida['campo'][$jogador]['ativo'] : $partida['campo'][$jogador]['banco'][$indice];
if (!$monstro || $monstro['id'] != $idMonstro) { echo json_encode(['ok'=>false, 'erro'=>'Monstro não encontrado']); exit; }

global $pdo;
$ataques = $pdo->query("SELECT id, nome, descricao, alvo, dano_base as dano, custo_magia as mag_min, custo_ataque as atk_min FROM Ataque ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

$stmtM = $pdo->prepare("SELECT id_simbolo FROM Monstro_Simbolo WHERE id_monstro = ?");
$stmtM->execute([$idMonstro]);
$simbolosMonstro = $stmtM->fetchAll(PDO::FETCH_COLUMN);

$disponiveis = [];
foreach ($ataques as $a) {
    if ($monstro['atk'] < $a['atk_min'] || $monstro['magia'] < $a['mag_min']) continue;
    if (in_array($a['id'], array_column($monstro['ataques_equipados'] ?? [], 'id'))) continue;

    $stmtS = $pdo->prepare("SELECT id_simbolo FROM Ataque_Simbolo WHERE id_ataque = ?");
    $stmtS->execute([$a['id']]);
    $simbolosAtaque = $stmtS->fetchAll(PDO::FETCH_COLUMN);
    
    $temSimbolo = true;
    if (!empty($simbolosAtaque)) {
        $temSimbolo = false;
        foreach ($simbolosAtaque as $s) {
            if (in_array($s, $simbolosMonstro)) { $temSimbolo = true; break; }
        }
    }
    if ($temSimbolo) $disponiveis[] = $a;
}
echo json_encode(['ok'=>true, 'ataques'=>$disponiveis]);