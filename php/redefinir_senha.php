<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pages/recuperar-senha.html');
    exit;
}

session_start();

require_once 'conexao.php';
require_once 'validacao.php';

$token = trim($_POST['token'] ?? '');
$senha = $_POST['senha'] ?? '';
$confirmarSenha = $_POST['confirmar_senha'] ?? '';
$csrfToken = trim($_POST['csrf_token'] ?? '');

if (empty($csrfToken) || empty($_SESSION['csrf_token']) || $csrfToken !== $_SESSION['csrf_token']) {
    header('Location: ../pages/nova-senha.html?erro=csrf_invalido&token=' . urlencode($token));
    exit;
}

if ($token === '' || $senha === '' || $confirmarSenha === '') {
    erro_redirect('../pages/nova-senha.html', 'campos');
}

if (!senha_forte($senha)) {
    header('Location: ../pages/nova-senha.html?erro=senha_fraca&token=' . urlencode($token));
    exit;
}

if ($senha !== $confirmarSenha) {
    header('Location: ../pages/nova-senha.html?erro=senhas_diferentes&token=' . urlencode($token));
    exit;
}

$tokenHash = hash('sha256', $token);

$sqlToken = '
    SELECT id, usuario_id
    FROM recuperacoes_senha
    WHERE token_hash = ? AND usado_em IS NULL AND expira_em >= NOW()
    LIMIT 1
';
$stmtToken = $conexao->prepare($sqlToken);
$stmtToken->bind_param('s', $tokenHash);
$stmtToken->execute();
$reset = $stmtToken->get_result()->fetch_assoc();

if (!$reset) {
    erro_redirect('../pages/recuperar-senha.html', 'token_invalido');
}

$senhaHash = password_hash($senha, PASSWORD_DEFAULT);
$usuarioId = (int) $reset['usuario_id'];
$resetId = (int) $reset['id'];

$sqlSenha = 'UPDATE usuarios SET senha = ? WHERE id = ?';
$stmtSenha = $conexao->prepare($sqlSenha);
$stmtSenha->bind_param('si', $senhaHash, $usuarioId);
$stmtSenha->execute();

$sqlUsado = 'UPDATE recuperacoes_senha SET usado_em = NOW() WHERE id = ?';
$stmtUsado = $conexao->prepare($sqlUsado);
$stmtUsado->bind_param('i', $resetId);
$stmtUsado->execute();

header('Location: ../pages/login.html?sucesso=senha_redefinida');
exit;
