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

$usuarioId = (int) $_SESSION['usuario_id'];
$materia = trim($_GET['materia'] ?? '');

// Materias exibidas no filtro: as das turmas do aluno ou as que o professor leciona.
$sqlMaterias = 'SELECT DISTINCT m.nome FROM atividades a JOIN materias m ON m.id = a.materia_id WHERE (EXISTS (SELECT 1 FROM usuarios_turmas ut WHERE ut.usuario_id = ? AND ut.turma_id = a.turma_id) OR EXISTS (SELECT 1 FROM aulas au WHERE au.professor_id = ? AND au.turma_id = a.turma_id AND au.materia_id = a.materia_id)) ORDER BY m.nome';
$stmtMaterias = $conexao->prepare($sqlMaterias);
$stmtMaterias->bind_param('ii', $usuarioId, $usuarioId);
$stmtMaterias->execute();
$materias = [];
$resultadoMaterias = $stmtMaterias->get_result();
while ($linha = $resultadoMaterias->fetch_assoc()) $materias[] = $linha['nome'];

// Quem aparece: o proprio aluno, os colegas de turma e, para professores, os alunos das turmas em que da aula.
$params = [$usuarioId, $usuarioId, $usuarioId];
$tipos = 'iii';
$where = "WHERE u.tipo = 'aluno' AND (u.id = ? OR EXISTS (SELECT 1 FROM usuarios_turmas ut_aluno INNER JOIN usuarios_turmas ut_solicitante ON ut_solicitante.turma_id = ut_aluno.turma_id WHERE ut_aluno.usuario_id = u.id AND ut_solicitante.usuario_id = ?) OR EXISTS (SELECT 1 FROM aulas au INNER JOIN usuarios_turmas ut_aluno ON ut_aluno.turma_id = au.turma_id WHERE au.professor_id = ? AND ut_aluno.usuario_id = u.id))";
if ($materia !== '') { $where .= ' AND m.nome = ?'; $params[] = $materia; $tipos .= 's'; }

$materiaSelecionada = $materia === '' ? "'Geral'" : 'm.nome';
// Sem filtro nao se agrupa por materia (cada aluno aparece uma vez, com a soma de tudo).
$agrupamento = $materia === '' ? 'u.id, aluno' : 'u.id, aluno, m.nome';
$pontuacaoRanking = $materia === '' ? 'COALESCE(MAX(n.nota_pp + n.nota_tarefas + n.nota_simulado + n.nota_redacao), 0)' : 'COALESCE(SUM(p.pontos), 0)';
$sqlRanking = "SELECT u.id, u.avatar, COALESCE(NULLIF(u.nome, ''), u.ra, u.email) AS aluno, $materiaSelecionada AS materia, $pontuacaoRanking AS pontos FROM usuarios u LEFT JOIN notas n ON n.usuario_id = u.id LEFT JOIN pontuacoes p ON p.usuario_id = u.id LEFT JOIN atividades a ON a.id = p.atividade_id LEFT JOIN materias m ON m.id = a.materia_id $where GROUP BY $agrupamento ORDER BY pontos DESC, aluno ASC";
$stmt = $conexao->prepare($sqlRanking);
if (!$stmt) { http_response_code(500); echo json_encode(['erro' => 'ranking_indisponivel']); exit; }
$bindParams = [$tipos];
foreach ($params as $indice => &$parametro) $bindParams[] = &$parametro;
call_user_func_array([$stmt, 'bind_param'], $bindParams);
unset($parametro);
$stmt->execute();
$resultado = $stmt->get_result();
$rankingCompleto = [];
$posicao = 1;
$posicaoUsuario = null;
while ($linha = $resultado->fetch_assoc()) {
    $item = ['posicao' => $posicao++, 'aluno' => $linha['aluno'], 'materia' => $linha['materia'], 'pontos' => (int) $linha['pontos'], 'avatar' => json_decode($linha['avatar'] ?? '', true) ?: []];
    if ((int) $linha['id'] === $usuarioId) $posicaoUsuario = $item['posicao'];
    $rankingCompleto[] = $item;
}

// Resumo de pontos do proprio usuario.
$stmtResumo = $conexao->prepare('SELECT COUNT(DISTINCT atividade_id) AS atividades, COALESCE(SUM(pontos), 0) AS pontos FROM pontuacoes WHERE usuario_id = ?');
$stmtResumo->bind_param('i', $usuarioId);
$stmtResumo->execute();
$resumo = $stmtResumo->get_result()->fetch_assoc();
echo json_encode(['materias' => $materias, 'ranking' => array_slice($rankingCompleto, 0, 50), 'posicao_usuario' => $posicaoUsuario, 'resumo' => ['atividades' => (int) ($resumo['atividades'] ?? 0), 'pontos' => (int) ($resumo['pontos'] ?? 0)]]);
