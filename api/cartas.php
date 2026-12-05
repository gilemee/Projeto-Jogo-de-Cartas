<?php
require_once __DIR__ . "/../config/bootstrap.php";

header('Content-Type: application/json');

$f = json_decode(file_get_contents("php://input"), true) ?? [];

$where = ["1=1"];
$params = [];

if (!empty($f["nome"])) {
    $where[] = "m.nome LIKE ?";
    $params[] = "%" . $f["nome"] . "%";
}

if (!empty($f["elemento"])) {
    // Precisa de parênteses para não quebrar outros ANDs
    $where[] = "(m.id_elemento1 = ? OR m.id_elemento2 = ?)";
    $params[] = $f["elemento"];
    $params[] = $f["elemento"];
}

if (!empty($f["simbolo"])) {
    $where[] = "ms.id_simbolo = ?";
    $params[] = $f["simbolo"];
}

if (isset($f["vidaMin"]) && $f["vidaMin"] !== "") {
    $where[] = "m.vida_base >= ?";
    $params[] = (int)$f["vidaMin"];
}

if (isset($f["vidaMax"]) && $f["vidaMax"] !== "") {
    $where[] = "m.vida_base <= ?";
    $params[] = (int)$f["vidaMax"];
}

if (isset($f["atkMin"]) && $f["atkMin"] !== "") {
    $where[] = "m.ataque_base >= ?";
    $params[] = (int)$f["atkMin"];
}

if (isset($f["atkMax"]) && $f["atkMax"] !== "") {
    $where[] = "m.ataque_base <= ?";
    $params[] = (int)$f["atkMax"];
}

if (isset($f["magMin"]) && $f["magMin"] !== "") {
    $where[] = "m.magia_base >= ?";
    $params[] = (int)$f["magMin"];
}

if (isset($f["magMax"]) && $f["magMax"] !== "") {
    $where[] = "m.magia_base <= ?";
    $params[] = (int)$f["magMax"];
}

if (isset($f["pontosMin"]) && $f["pontosMin"] !== "") {
    $where[] = "m.pontos_por_derrota >= ?";
    $params[] = (int)$f["pontosMin"];
}

$sql = "
SELECT DISTINCT
    m.id,
    m.nome,
    m.imagem,
    m.vida_base   AS hp,
    m.ataque_base AS atk,
    m.magia_base  AS mag,
    m.pontos_por_derrota AS pontos,
    e1.nome AS elemento1,
    e2.nome AS elemento2,
    m.id_origem_evolucao AS evolucao
FROM Monstro m
LEFT JOIN Monstro_Simbolo ms ON ms.id_monstro = m.id
LEFT JOIN Elemento e1 ON e1.id = m.id_elemento1
LEFT JOIN Elemento e2 ON e2.id = m.id_elemento2
WHERE " . implode(" AND ", $where) . "
ORDER BY m.id
";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['erro' => $e->getMessage()]);
}
