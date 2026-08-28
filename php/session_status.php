<?php
require_once 'autorizacao.php';
iniciar_sessao_segura();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['autenticado' => false]);
    exit;
}

$nome = trim($_SESSION['usuario_nome'] ?? '');
$email = trim($_SESSION['usuario_email'] ?? '');
$ra = trim($_SESSION['usuario_ra'] ?? '');
$tipo = trim($_SESSION['usuario_tipo'] ?? 'aluno');

echo json_encode([
    'autenticado' => true,
    'usuario' => [
        'id' => $_SESSION['usuario_id'],
        'nome' => $nome,
        'email' => $email,
        'ra' => $ra,
        'tipo' => $tipo,
        'display' => $nome !== '' ? $nome : ($ra !== '' ? 'RA ' . $ra : $email),
    ],
]);
