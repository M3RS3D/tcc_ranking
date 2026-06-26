<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pages/recuperar-senha.html');
    exit;
}

session_start();

require_once 'conexao.php';
require_once 'validacao.php';

$csrfToken = trim($_POST['csrf_token'] ?? '');
if (empty($csrfToken) || empty($_SESSION['csrf_token']) || $csrfToken !== $_SESSION['csrf_token']) {
    erro_redirect('../pages/recuperar-senha.html', 'csrf_invalido');
}

$identificador = trim($_POST['identificador'] ?? '');

if ($identificador === '') {
    erro_redirect('../pages/recuperar-senha.html', 'campos');
}

$identificadorNormalizado = ra_valido($identificador) ? normalizar_ra($identificador) : $identificador;

if (!email_valido($identificador) && !ra_valido($identificador)) {
    erro_redirect('../pages/recuperar-senha.html', 'identificador_invalido');
}

$sqlUsuario = 'SELECT id FROM usuarios WHERE email = ? OR ra = ? LIMIT 1';
$stmtUsuario = $conexao->prepare($sqlUsuario);
$stmtUsuario->bind_param('ss', $identificadorNormalizado, $identificadorNormalizado);
$stmtUsuario->execute();
$usuario = $stmtUsuario->get_result()->fetch_assoc();

if (!$usuario) {
    erro_redirect('../pages/recuperar-senha.html', 'usuario_nao_encontrado');
}

$token = bin2hex(random_bytes(32));
$tokenHash = hash('sha256', $token);
$usuarioId = (int) $usuario['id'];

$conexao->query('DELETE FROM recuperacoes_senha WHERE expira_em < NOW()');

$sqlInserir = '
    INSERT INTO recuperacoes_senha (usuario_id, token_hash, expira_em)
    VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))
';
$stmtInserir = $conexao->prepare($sqlInserir);
$stmtInserir->bind_param('is', $usuarioId, $tokenHash);
$stmtInserir->execute();

header('Location: ../pages/recuperar-senha.html?sucesso=reset&token=' . urlencode($token));
exit;
