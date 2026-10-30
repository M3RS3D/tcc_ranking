<?php
header('Content-Type: application/json; charset=utf-8');

require_once 'conexao.php';

$result = $conexao->query('SELECT id, nome FROM materias ORDER BY nome');
if (!$result) {
    http_response_code(500);
    echo json_encode([]);
    exit;
}

$materias = [];
while ($row = $result->fetch_assoc()) {
    $materias[] = ['id' => (int) $row['id'], 'nome' => $row['nome']];
}
echo json_encode($materias);
