<?php
require_once 'autorizacao.php';
iniciar_sessao_segura();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pages/registro.html');
    exit;
}

require_once 'conexao.php';
require_once 'validacao.php';

$csrfToken = trim($_POST['csrf_token'] ?? '');
if (empty($csrfToken) || empty($_SESSION['csrf_token']) || $csrfToken !== $_SESSION['csrf_token']) {
    erro_redirect('../pages/registro.html', 'csrf_invalido');
}

$nome = trim($_POST['nome'] ?? '');
$email = trim($_POST['email'] ?? '');
$ra = normalizar_ra($_POST['ra'] ?? '');
$senha = $_POST['senha'] ?? '';
$confirmarSenha = $_POST['confirmar_senha'] ?? '';
$turmaId = (int) ($_POST['turma_id'] ?? 0);

if ($email === '' || $ra === '' || $senha === '' || $confirmarSenha === '' || $turmaId <= 0 || trim($_POST['csrf_token'] ?? '') === '') {
    erro_redirect('../pages/registro.html', 'campos_cadastro');
}

if (!email_valido($email)) {
    erro_redirect('../pages/registro.html', 'email_invalido');
}

if (!ra_valido($ra)) {
    erro_redirect('../pages/registro.html', 'ra_invalido');
}

if (!senha_forte($senha)) {
    erro_redirect('../pages/registro.html', 'senha_fraca');
}

if ($senha !== $confirmarSenha) {
    erro_redirect('../pages/registro.html', 'senhas_diferentes');
}

$sqlTurmaExiste = 'SELECT id FROM turmas WHERE id = ? LIMIT 1';
$stmtTurmaExiste = $conexao->prepare($sqlTurmaExiste);

if (!$stmtTurmaExiste) {
    die('Erro ao preparar a verificacao da turma.');
}

$stmtTurmaExiste->bind_param('i', $turmaId);
$stmtTurmaExiste->execute();
$resTurma = $stmtTurmaExiste->get_result();

if ($resTurma->num_rows === 0) {
    erro_redirect('../pages/registro.html', 'campos_cadastro');
}

$sqlVerificar = 'SELECT id FROM usuarios WHERE email = ? OR ra = ? LIMIT 1';
$stmtVerificar = $conexao->prepare($sqlVerificar);

if (!$stmtVerificar) {
    die('Erro ao preparar a verificacao de cadastro.');
}

$stmtVerificar->bind_param('ss', $email, $ra);
$stmtVerificar->execute();
$resultado = $stmtVerificar->get_result();

if ($resultado->num_rows > 0) {
    erro_redirect('../pages/registro.html', 'email_existe');
}

$senhaHash = password_hash($senha, PASSWORD_DEFAULT);
$nomeParaSalvar = $nome === '' ? null : $nome;

$sqlCadastrar = 'INSERT INTO usuarios (nome, email, ra, senha) VALUES (?, ?, ?, ?)';
$stmtCadastrar = $conexao->prepare($sqlCadastrar);

if (!$stmtCadastrar) {
    die('Erro ao preparar o cadastro.');
}

$stmtCadastrar->bind_param('ssss', $nomeParaSalvar, $email, $ra, $senhaHash);

if ($stmtCadastrar->execute()) {
    $usuarioId = $conexao->insert_id;

    $sqlUsuariosTurmas = 'INSERT INTO usuarios_turmas (usuario_id, turma_id) VALUES (?, ?)';
    $stmtUsuariosTurmas = $conexao->prepare($sqlUsuariosTurmas);

    if (!$stmtUsuariosTurmas) {
        die('Erro ao preparar a criacao da turma do usuario.');
    }

    $stmtUsuariosTurmas->bind_param('ii', $usuarioId, $turmaId);
    $stmtUsuariosTurmas->execute();

    session_regenerate_id(true);

    $_SESSION['usuario_id'] = $usuarioId;
    $_SESSION['usuario_nome'] = $nomeParaSalvar;
    $_SESSION['usuario_email'] = $email;
    $_SESSION['usuario_ra'] = $ra;
    $_SESSION['usuario_tipo'] = 'aluno';

    header('Location: ../pages/dashboard.html');
    exit;
}

erro_redirect('../pages/registro.html', 'cadastro');
