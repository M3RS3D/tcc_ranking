<?php
session_start();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['autenticado' => false]);
    exit;
}

$nome = trim($_SESSION['usuario_nome'] ?? '');
$email = trim($_SESSION['usuario_email'] ?? '');
$ra = trim($_SESSION['usuario_ra'] ?? '');

echo json_encode([
    'autenticado' => true,
    'usuario' => [
        'id' => $_SESSION['usuario_id'],
        'nome' => $nome,
        'email' => $email,
        'ra' => $ra,
        'display' => $nome !== '' ? $nome : ($ra !== '' ? 'RA ' . $ra : $email),
    ],
]);
