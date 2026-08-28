<?php
require_once 'autorizacao.php';
iniciar_sessao_segura();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pages/login.html');
    exit;
}

require_once 'conexao.php';
require_once 'validacao.php';

$csrfToken = trim($_POST['csrf_token'] ?? '');
if (empty($csrfToken) || empty($_SESSION['csrf_token']) || $csrfToken !== $_SESSION['csrf_token']) {
    erro_redirect('../pages/login.html', 'csrf_invalido');
}

$identificador = trim($_POST['identificador'] ?? '');
$senha = $_POST['senha'] ?? '';

if ($identificador === '' || trim($senha) === '' || trim($_POST['csrf_token'] ?? '') === '') {
    erro_redirect('../pages/login.html', 'campos');
}

$identificadorNormalizado = ra_valido($identificador) ? normalizar_ra($identificador) : $identificador;

if (!email_valido($identificador) && !ra_valido($identificador)) {
    erro_redirect('../pages/login.html', 'identificador_invalido');
}

$sql = 'SELECT id, nome, email, ra, senha, tipo FROM usuarios WHERE email = ? OR ra = ? LIMIT 1';
$stmt = $conexao->prepare($sql);

if (!$stmt) {
    die('Erro ao preparar o login.');
}

$stmt->bind_param('ss', $identificadorNormalizado, $identificadorNormalizado);
$stmt->execute();
$resultado = $stmt->get_result();
$usuario = $resultado->fetch_assoc();

if ($usuario && password_verify($senha, $usuario['senha'])) {
    session_regenerate_id(true);

    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['usuario_nome'] = $usuario['nome'];
    $_SESSION['usuario_email'] = $usuario['email'];
    $_SESSION['usuario_ra'] = $usuario['ra'];
    $_SESSION['usuario_tipo'] = $usuario['tipo'];

    header('Location: ../pages/dashboard.html');
    exit;
}

erro_redirect('../pages/login.html', 'login');
