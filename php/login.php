<?php
require_once 'autorizacao.php';
iniciar_sessao_segura();
$tipoSolicitado = $_POST['tipo'] ?? 'aluno';
$tipoSolicitado = in_array($tipoSolicitado, ['aluno', 'professor'], true) ? $tipoSolicitado : 'aluno';
function erro_login($erro, $tipo) {
    header('Location: ../pages/login.html?erro=' . urlencode($erro) . '&tipo=' . urlencode($tipo));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pages/login.html');
    exit;
}

require_once 'conexao.php';
require_once 'validacao.php';

$csrfToken = trim($_POST['csrf_token'] ?? '');
if (!validar_csrf($csrfToken)) {
    erro_login('csrf_invalido', $tipoSolicitado);
}

$identificador = trim($_POST['identificador'] ?? '');
$senha = $_POST['senha'] ?? '';
if ($identificador === '' || trim($senha) === '' || trim($_POST['csrf_token'] ?? '') === '') {
    erro_login('campos', $tipoSolicitado);
}

$identificadorNormalizado = ra_valido($identificador) ? normalizar_ra($identificador) : $identificador;
$cpfNormalizado = preg_replace('/\\D+/', '', $identificador);

if ($tipoSolicitado === 'professor' && preg_match('/^\\d{11}$/', $cpfNormalizado)) {
    $stmt = $conexao->prepare('SELECT id, nome, email, ra, senha, tipo FROM usuarios WHERE cpf = ? AND tipo = \'professor\' LIMIT 1');
    $stmt->bind_param('s', $cpfNormalizado);
} elseif (!email_valido($identificador) && !ra_valido($identificador)) {
    erro_login('identificador_invalido', $tipoSolicitado);
} else {
    $sql = 'SELECT id, nome, email, ra, senha, tipo FROM usuarios WHERE email = ? OR ra = ? LIMIT 1';
    $stmt = $conexao->prepare($sql);
    $stmt->bind_param('ss', $identificadorNormalizado, $identificadorNormalizado);
}

if (!$stmt) {
    die('Erro ao preparar o login.');
}

$stmt->execute();
$resultado = $stmt->get_result();
$usuario = $resultado->fetch_assoc();

$tipoPermitido = $usuario && ($usuario['tipo'] === $tipoSolicitado || ($tipoSolicitado === 'professor' && $usuario['tipo'] === 'admin'));
$senhaValida = $tipoPermitido && password_verify($senha, $usuario['senha']);
$senhaEhRa = $tipoPermitido
    && $usuario['tipo'] === 'aluno'
    && ra_valido($usuario['ra'] ?? '')
    && strcasecmp($senha, $usuario['ra']) === 0;

if (!$senhaValida && $senhaEhRa) {
    // Atualiza contas antigas para hash do RA quando o aluno usa o RA no login.
    $novoHash = password_hash($usuario['ra'], PASSWORD_DEFAULT);
    $stmtAtualizarSenha = $conexao->prepare('UPDATE usuarios SET senha = ? WHERE id = ? AND tipo = \'aluno\'');
    if ($stmtAtualizarSenha) {
        $stmtAtualizarSenha->bind_param('si', $novoHash, $usuario['id']);
        $stmtAtualizarSenha->execute();
    }
    $senhaValida = true;
}

if ($senhaValida) {
    session_regenerate_id(true);

    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['usuario_nome'] = $usuario['nome'];
    $_SESSION['usuario_email'] = $usuario['email'];
    $_SESSION['usuario_ra'] = $usuario['ra'];
    $_SESSION['usuario_tipo'] = $usuario['tipo'];

    header('Location: ../pages/dashboard.html');
    exit;
}

erro_login('login', $tipoSolicitado);
