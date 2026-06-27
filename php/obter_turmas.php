<?php
header('Content-Type: application/json; charset=utf-8');

require_once 'conexao.php';

$sql = 'SELECT id, nome, descricao FROM turmas ORDER BY nome';
$result = $conexao->query($sql);

if (!$result) {
    http_response_code(500);
    echo json_encode([]);
    exit;
}

$turmas = [];
while ($row = $result->fetch_assoc()) {
    $turmas[] = [
        'id' => (int) $row['id'],
        'nome' => $row['nome'],
        'descricao' => $row['descricao'] ?? ''
    ];
}

echo json_encode($turmas);
