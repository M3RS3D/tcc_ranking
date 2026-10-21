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
require_once 'conexao.php';
$stmtAvatar = $conexao->prepare('SELECT avatar FROM usuarios WHERE id = ?');
$usuarioId = (int) $_SESSION['usuario_id'];
$stmtAvatar->bind_param('i', $usuarioId);
$stmtAvatar->execute();
$avatarJson = $stmtAvatar->get_result()->fetch_assoc()['avatar'] ?? null;

// Turmas do usuario: a do aluno (escolhida no cadastro) ou as administradas pelo professor.
$sqlTurmas = in_array($tipo, ['professor', 'admin'], true)
    ? 'SELECT t.nome FROM professores_turmas pt JOIN turmas t ON t.id = pt.turma_id WHERE pt.professor_id = ? ORDER BY t.nome'
    : 'SELECT t.nome FROM usuarios_turmas ut JOIN turmas t ON t.id = ut.turma_id WHERE ut.usuario_id = ? ORDER BY t.nome';
$stmtTurmas = $conexao->prepare($sqlTurmas);
$stmtTurmas->bind_param('i', $usuarioId);
$stmtTurmas->execute();
$turmas = [];
$resTurmas = $stmtTurmas->get_result();
while ($t = $resTurmas->fetch_assoc()) { $turmas[] = $t['nome']; }

echo json_encode([
    'autenticado' => true,
    'usuario' => [
        'id' => $_SESSION['usuario_id'],
        'nome' => $nome,
        'email' => $email,
        'ra' => $ra,
        'tipo' => $tipo,
        'display' => $nome !== '' ? $nome : ($ra !== '' ? 'RA ' . $ra : $email),
        'turmas' => $turmas,
        'avatar' => $avatarJson ? json_decode($avatarJson, true) : [],
    ],
]);
