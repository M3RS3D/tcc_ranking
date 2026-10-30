<?php
// Media de cada aluno da sala na materia do professor.
// media % = soma dos pontos / soma dos pontos maximos (so atividades entregues ou vencidas).
require_once 'api.php';
$professorId = api_exigir_professor();
require_once 'conexao.php';

$turmaId = (int) ($_GET['turma_id'] ?? 0);
$materiaId = (int) ($_GET['materia_id'] ?? 0);
$stmtA = $conexao->prepare('SELECT id FROM aulas WHERE professor_id = ? AND turma_id = ? AND materia_id = ?');
$stmtA->bind_param('iii', $professorId, $turmaId, $materiaId);
$stmtA->execute();
if ($stmtA->get_result()->num_rows === 0) api_erro('Você não leciona essa matéria nessa sala.', 403);

$stmt = $conexao->prepare('SELECT u.id, COALESCE(NULLIF(u.nome, \'\'), u.ra, u.email) AS aluno,
        COUNT(CASE WHEN p.id IS NOT NULL THEN 1 END) AS entregues,
        COUNT(CASE WHEN p.id IS NULL AND a.data_entrega < CURDATE() THEN 1 END) AS atrasadas,
        COALESCE(SUM(CASE WHEN p.id IS NOT NULL OR a.data_entrega < CURDATE() THEN p.pontos END), 0) AS pontos,
        COALESCE(SUM(CASE WHEN p.id IS NOT NULL OR a.data_entrega < CURDATE() THEN a.pontos_maximos END), 0) AS maximo
    FROM usuarios_turmas ut JOIN usuarios u ON u.id = ut.usuario_id AND u.tipo = \'aluno\'
    LEFT JOIN atividades a ON a.turma_id = ut.turma_id AND a.materia_id = ?
    LEFT JOIN pontuacoes p ON p.atividade_id = a.id AND p.usuario_id = u.id
    WHERE ut.turma_id = ? GROUP BY u.id, aluno ORDER BY aluno');
$stmt->bind_param('ii', $materiaId, $turmaId);
$stmt->execute();
$res = $stmt->get_result();
$alunos = [];
$somaPts = 0;
$somaMax = 0;
while ($l = $res->fetch_assoc()) {
    $pts = (int) $l['pontos'];
    $max = (int) $l['maximo'];
    $somaPts += $pts;
    $somaMax += $max;
    $alunos[] = ['aluno' => $l['aluno'], 'entregues' => (int) $l['entregues'], 'atrasadas' => (int) $l['atrasadas'], 'pontos' => $pts, 'maximo' => $max, 'media' => media_percentual($pts, $max), 'nota' => nota_de_zero_a_dez(media_percentual($pts, $max))];
}
api_responder(['alunos' => $alunos, 'media_turma' => media_percentual($somaPts, $somaMax)]);
