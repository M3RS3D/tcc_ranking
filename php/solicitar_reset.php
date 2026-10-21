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

$sqlUsuario = 'SELECT id, email FROM usuarios WHERE email = ? OR ra = ? LIMIT 1';
$stmtUsuario = $conexao->prepare($sqlUsuario);
$stmtUsuario->bind_param('ss', $identificadorNormalizado, $identificadorNormalizado);
$stmtUsuario->execute();
$usuario = $stmtUsuario->get_result()->fetch_assoc();

if ($usuario) {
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

    // Monta o link de redefinicao (o token real so existe aqui e no e-mail).
    $esquema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $base = $esquema . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
    $link = $base . '/pages/nova-senha.html?token=' . $token;
    $config = require __DIR__ . '/config.php';
    $assunto = 'LongTASK - redefinicao de senha';
    $mensagem = "Use o link abaixo para criar uma nova senha (valido por 30 minutos):\r\n\r\n" . $link . "\r\n\r\nSe voce nao pediu isso, ignore esta mensagem.";
    if (!empty($config['email_dev'])) {
        // Modo desenvolvimento: sem servidor de e-mail, grava o link em um log local.
        @file_put_contents(__DIR__ . '/emails_dev.log', '[' . date('c') . '] para ' . $usuario['email'] . "\n" . $link . "\n\n", FILE_APPEND | LOCK_EX);
    } else {
        @mail($usuario['email'], $assunto, $mensagem, 'From: ' . ($config['email_remetente'] ?? 'nao-responder@localhost') . "\r\nContent-Type: text/plain; charset=UTF-8");
    }
}

// A resposta é igual para contas existentes e inexistentes, evitando enumeração.
header('Location: ../pages/recuperar-senha.html?sucesso=reset');
exit;
