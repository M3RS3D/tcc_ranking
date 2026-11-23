<?php
// Cadastro de conta. Dois tipos:
//   aluno      -> nome, RA, e-mail, senha e a SALA em que estuda
//   professor  -> nome, e-mail, senha, codigo de professor, MATERIA e as SALAS em que da aula
// Tudo e gravado no banco; depois disso a pessoa ja consegue entrar com o login.
require_once 'autorizacao.php';
iniciar_sessao_segura();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pages/registro.html');
    exit;
}

require_once 'conexao.php';
require_once 'validacao.php';

$csrfToken = trim($_POST['csrf_token'] ?? '');
if (!validar_csrf($csrfToken)) {
    erro_redirect('../pages/registro.html', 'csrf_invalido');
}

$tipo = ($_POST['tipo'] ?? 'aluno') === 'professor' ? 'professor' : 'aluno';
$nome = trim($_POST['nome'] ?? '');
$email = trim($_POST['email'] ?? '');
$senha = $_POST['senha'] ?? '';
$confirmarSenha = $_POST['confirmar_senha'] ?? '';

if ($email === '' || $senha === '' || $confirmarSenha === '') {
    erro_redirect('../pages/registro.html', 'campos_cadastro');
}
if (!email_valido($email)) {
    erro_redirect('../pages/registro.html', 'email_invalido');
}
if ($senha !== $confirmarSenha) {
    erro_redirect('../pages/registro.html', 'senhas_diferentes');
}

$ra = null;
$cpf = null;
$turmaIds = [];
$materiaId = 0;

if ($tipo === 'aluno') {
    $ra = normalizar_ra($_POST['ra'] ?? '');
    $turmaId = (int) ($_POST['turma_id'] ?? 0);
    if ($ra === '' || $turmaId <= 0) {
        erro_redirect('../pages/registro.html', 'campos_cadastro');
    }
    if (!ra_valido($ra)) {
        erro_redirect('../pages/registro.html', 'ra_invalido');
    }
    if (!senha_aluno_valida($senha, $ra)) {
        erro_redirect('../pages/registro.html', 'senha_fraca');
    }
    $turmaIds = [$turmaId];
} else {
    if (!senha_forte($senha)) {
        erro_redirect('../pages/registro.html', 'senha_fraca');
    }
    // Professor: exige o codigo definido pela escola em php/config.php.
    $config = require __DIR__ . '/config.php';
    $codigoEsperado = (string) ($config['codigo_professor'] ?? '');
    if ($codigoEsperado === '') {
        erro_redirect('../pages/registro.html', 'professor_indisponivel');
    }
    if (!hash_equals($codigoEsperado, trim((string) ($_POST['codigo_professor'] ?? '')))) {
        erro_redirect('../pages/registro.html', 'codigo_invalido');
    }
    $materiaId = (int) ($_POST['materia_id'] ?? 0);
    $cpf = preg_replace('/\\D+/', '', (string) ($_POST['cpf'] ?? ''));
    $turmaIds = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['turmas_ids'] ?? [])), static function ($v) { return $v > 0; })));
    if ($nome === '' || $materiaId <= 0 || !$turmaIds || !preg_match('/^\\d{11}$/', $cpf)) {
        erro_redirect('../pages/registro.html', 'campos_professor');
    }
}

// Valida que as turmas (e a materia) existem de verdade.
$marcadores = implode(',', array_fill(0, count($turmaIds), '?'));
$stmtTurmas = $conexao->prepare("SELECT COUNT(*) AS n FROM turmas WHERE id IN ($marcadores)");
$stmtTurmas->bind_param(str_repeat('i', count($turmaIds)), ...$turmaIds);
$stmtTurmas->execute();
if ((int) $stmtTurmas->get_result()->fetch_assoc()['n'] !== count($turmaIds)) {
    erro_redirect('../pages/registro.html', 'campos_cadastro');
}
if ($tipo === 'professor') {
    $stmtMateria = $conexao->prepare('SELECT id FROM materias WHERE id = ?');
    $stmtMateria->bind_param('i', $materiaId);
    $stmtMateria->execute();
    if ($stmtMateria->get_result()->num_rows === 0) {
        erro_redirect('../pages/registro.html', 'campos_professor');
    }
}

// E-mail (e RA, para alunos) nao podem repetir.
$stmtVerificar = $conexao->prepare('SELECT id FROM usuarios WHERE email = ? OR (ra IS NOT NULL AND ra = ?) OR (cpf IS NOT NULL AND cpf = ?) LIMIT 1');
$raBusca = $ra ?? '';
$cpfBusca = $cpf ?? '';
$stmtVerificar->bind_param('sss', $email, $raBusca, $cpfBusca);
$stmtVerificar->execute();
if ($stmtVerificar->get_result()->num_rows > 0) {
    erro_redirect('../pages/registro.html', 'email_existe');
}

$senhaHash = password_hash($senha, PASSWORD_DEFAULT);
$nomeParaSalvar = $nome === '' ? null : $nome;
$avatarInicial = [
    'sexo' => 'feminino',
    'cabelo' => 'curto',
    'acessorio' => 'nenhum',
    'roupa' => 'camiseta',
    'cor_pele' => '#ffd979',
    'cor_olhos' => '#3974a8',
    'cor_roupa' => '#111111',
    'cor_roupa_secundaria' => '#f6f6f6',
    'cor_cabelo' => '#171717',
];
$avatarJson = json_encode($avatarInicial, JSON_UNESCAPED_UNICODE);

try {
    $conexao->begin_transaction();
    $stmtCadastrar = $conexao->prepare('INSERT INTO usuarios (nome, email, ra, cpf, senha, tipo, avatar) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmtCadastrar->bind_param('sssssss', $nomeParaSalvar, $email, $ra, $cpf, $senhaHash, $tipo, $avatarJson);
    if (!$stmtCadastrar->execute()) {
        throw new RuntimeException('Falha ao criar usuario.');
    }
    $usuarioId = (int) $conexao->insert_id;

    if ($tipo === 'aluno') {
        $stmtVinculo = $conexao->prepare('INSERT INTO usuarios_turmas (usuario_id, turma_id) VALUES (?, ?)');
        $stmtVinculo->bind_param('ii', $usuarioId, $turmaIds[0]);
        if (!$stmtVinculo->execute()) {
            throw new RuntimeException('Falha ao vincular turma.');
        }
    } else {
        $stmtAula = $conexao->prepare('INSERT INTO aulas (professor_id, materia_id, turma_id) VALUES (?, ?, ?)');
        foreach ($turmaIds as $turmaId) {
            $stmtAula->bind_param('iii', $usuarioId, $materiaId, $turmaId);
            if (!$stmtAula->execute()) {
                throw new RuntimeException('Falha ao registrar aulas.');
            }
        }
    }
    $conexao->commit();

    session_regenerate_id(true);
    $_SESSION['usuario_id'] = $usuarioId;
    $_SESSION['usuario_nome'] = $nomeParaSalvar;
    $_SESSION['usuario_email'] = $email;
    $_SESSION['usuario_ra'] = $ra;
    $_SESSION['usuario_tipo'] = $tipo;

    header('Location: ../pages/dashboard.html');
    exit;
} catch (Throwable $e) {
    $conexao->rollback();
}

erro_redirect('../pages/registro.html', 'cadastro');
