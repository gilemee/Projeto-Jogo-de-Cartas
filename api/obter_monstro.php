<?php
session_start();                                        // ← FALTA
require_once __DIR__ . "/../config/bootstrap.php";      // ← FALTA



$idPartida = $_POST['id_partida'] ?? '';
$jogador = (int)($_POST['jogador'] ?? -1);
$tipo = $_POST['tipo'] ?? '';
$indice = (int)($_POST['indice'] ?? -1);

if(!$idPartida || !in_array($jogador, [0,1]) || !in_array($tipo, ['ativo','banco']) || $indice < 0) {
    echo json_encode(['ok'=>false, 'erro'=>'Parâmetros inválidos']);
    exit;
}

$partida = Partida::carregar($idPartida);
if(!$partida) {
    echo json_encode(['ok'=>false, 'erro'=>'Partida não encontrada']);
    exit;
}

$monstro = null;
if($tipo === 'ativo') {
    $monstro = $partida['campo'][$jogador]['ativo'] ?? null;
} else {
    $monstro = $partida['campo'][$jogador]['banco'][$indice] ?? null;
}
if(!$monstro) {
    echo json_encode(['ok'=>false, 'erro'=>'Monstro não encontrado']);
    exit;
}

$ataquesEquipados = [];
if(isset($monstro['ataque_equipado'])) {
    $ataquesEquipados[] = $monstro['ataque_equipado'];
}

echo json_encode([
    'ok' => true,
    'monstro' => [
        'id' => $monstro['id'],
        'nome' => $monstro['nome'],
        'imagem' => $monstro['imagem'],
        'hp' => $monstro['hp'],
        'hp_max' => $monstro['hp_max'],
        'atk' => $monstro['atk'],
        'magia' => $monstro['magia']
    ],
    'ataques_equipados' => $ataquesEquipados
]);
?>