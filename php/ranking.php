<?php
require_once 'autorizacao.php';
iniciar_sessao_segura();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['erro' => 'nao_autenticado']);
    exit;
}

require_once 'conexao.php';

$materia = trim($_GET['materia'] ?? '');

$usuarioId = (int) $_SESSION['usuario_id'];
$sqlMaterias = '
    SELECT DISTINCT a.materia FROM atividades a
    WHERE a.materia IS NOT NULL AND a.materia <> ""
      AND (EXISTS (SELECT 1 FROM usuarios_turmas ut WHERE ut.usuario_id = ? AND ut.turma_id = a.turma_id)
        OR EXISTS (SELECT 1 FROM professores_turmas pt WHERE pt.professor_id = ? AND pt.turma_id = a.turma_id))
    ORDER BY a.materia
';
$stmtMaterias = $conexao->prepare($sqlMaterias);
$stmtMaterias->bind_param('ii', $usuarioId, $usuarioId);
$stmtMaterias->execute();
$materiasResultado = $stmtMaterias->get_result();
$materias = [];

if ($materiasResultado) {
    while ($linha = $materiasResultado->fetch_assoc()) {
        $materias[] = $linha['materia'];
    }
}

$params = [$usuarioId, $usuarioId, $usuarioId];
$tipos = 'iii';
$where = "WHERE u.tipo = 'aluno' AND (u.id = ? OR EXISTS (
    SELECT 1 FROM usuarios_turmas ut_aluno
    INNER JOIN usuarios_turmas ut_solicitante ON ut_solicitante.turma_id = ut_aluno.turma_id
    WHERE ut_aluno.usuario_id = u.id AND ut_solicitante.usuario_id = ?
) OR EXISTS (
    SELECT 1 FROM professores_turmas pt
    INNER JOIN usuarios_turmas ut_aluno ON ut_aluno.turma_id = pt.turma_id
    WHERE pt.professor_id = ? AND ut_aluno.usuario_id = u.id
))";
$materiaSelecionada = $materia === '' ? "'Geral'" : 'a.materia';

if ($materia !== '') {
    $where .= ' AND a.materia = ?';
    $params[] = $materia;
    $tipos .= 's';
}

$sqlRanking = "
    SELECT
        u.id,
        COALESCE(NULLIF(u.nome, ''), u.ra, u.email) AS aluno,
        $materiaSelecionada AS materia,
        COALESCE(SUM(p.pontos), 0) AS pontos
    FROM usuarios u
    LEFT JOIN pontuacoes p ON p.usuario_id = u.id
    LEFT JOIN atividades a ON a.id = p.atividade_id
    $where
    GROUP BY u.id, aluno, materia
    ORDER BY pontos DESC, aluno ASC
    LIMIT 50
";

$stmt = $conexao->prepare($sqlRanking);

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['erro' => 'ranking_indisponivel']);
    exit;
}

if ($tipos !== '') {
    $stmt->bind_param($tipos, ...$params);
}

$stmt->execute();
$resultado = $stmt->get_result();
$ranking = [];
$posicao = 1;
$posicaoUsuario = null;

while ($linha = $resultado->fetch_assoc()) {
    $posicaoAtual = $posicao++;
    $ranking[] = [
        'posicao' => $posicaoAtual,
        'aluno' => $linha['aluno'],
        'materia' => $linha['materia'],
        'pontos' => (int) $linha['pontos'],
    ];
    if ((int) $linha['id'] === $usuarioId) {
        $posicaoUsuario = $posicaoAtual;
    }
}

$sqlResumo = '
    SELECT
        COUNT(DISTINCT p.atividade_id) AS atividades,
        COALESCE(SUM(p.pontos), 0) AS pontos
    FROM pontuacoes p
    WHERE p.usuario_id = ?
';
$stmtResumo = $conexao->prepare($sqlResumo);
$stmtResumo->bind_param('i', $usuarioId);
$stmtResumo->execute();
$resumo = $stmtResumo->get_result()->fetch_assoc();

echo json_encode([
    'materias' => $materias,
    'ranking' => $ranking,
    'posicao_usuario' => $posicaoUsuario,
    'resumo' => [
        'atividades' => (int) ($resumo['atividades'] ?? 0),
        'pontos' => (int) ($resumo['pontos'] ?? 0),
    ],
]);
