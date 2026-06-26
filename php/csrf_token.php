<?php
session_start();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

echo json_encode([
    'csrf_token' => $_SESSION['csrf_token'],
    'autenticado' => isset($_SESSION['usuario_id']),
    'tipo' => $_SESSION['usuario_tipo'] ?? 'aluno',
]);
