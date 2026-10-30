<?php
// Relatorio de uma atividade: media da turma, nota de cada aluno e % de acerto por questao.
require_once 'api.php';
$professorId = api_exigir_professor();
require_once 'conexao.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $conexao->prepare('SELECT a.id, a.titulo, a.pontos_maximos, a.data_entrega, a.turma_id, m.nome AS materia, t.nome AS turma
    FROM atividades a JOIN materias m ON m.id = a.materia_id JOIN turmas t ON t.id = a.turma_id
    JOIN aulas au ON au.professor_id = ? AND au.turma_id = a.turma_id AND au.materia_id = a.materia_id
    WHERE a.id = ?');
$stmt->bind_param('ii', $professorId, $id);
$stmt->execute();
$a = $stmt->get_result()->fetch_assoc();
if (!$a) api_erro('Atividade não encontrada.', 404);

$stmtAl = $conexao->prepare('SELECT u.id, COALESCE(NULLIF(u.nome, \'\'), u.ra, u.email) AS aluno, e.acertos, e.total_questoes, e.percentual, e.pontos, e.enviado_em
    FROM usuarios_turmas ut JOIN usuarios u ON u.id = ut.usuario_id AND u.tipo = \'aluno\'
    LEFT JOIN entregas e ON e.aluno_id = u.id AND e.atividade_id = ?
    WHERE ut.turma_id = ? ORDER BY (e.id IS NULL), e.percentual DESC, aluno');
$stmtAl->bind_param('ii', $id, $a['turma_id']);
$stmtAl->execute();
$res = $stmtAl->get_result();
$alunos = [];
$percentuais = [];
while ($l = $res->fetch_assoc()) {
    $entregou = $l['enviado_em'] !== null;
    if ($entregou) $percentuais[] = (float) $l['percentual'];
    $alunos[] = ['aluno' => $l['aluno'], 'entregou' => $entregou, 'acertos' => $entregou ? (int) $l['acertos'] : null, 'total' => $entregou ? (int) $l['total_questoes'] : null,
        'percentual' => $entregou ? (float) $l['percentual'] : null, 'pontos' => $entregou ? (int) $l['pontos'] : null];
}

$stmtQ = $conexao->prepare('SELECT q.id, q.ordem, q.enunciado, q.correta,
        COUNT(r.id) AS respondidas, COALESCE(SUM(r.correta), 0) AS acertos
    FROM questoes q LEFT JOIN respostas r ON r.questao_id = q.id
    WHERE q.atividade_id = ? GROUP BY q.id, q.ordem, q.enunciado, q.correta ORDER BY q.ordem, q.id');
$stmtQ->bind_param('i', $id);
$stmtQ->execute();
$resQ = $stmtQ->get_result();
$questoes = [];
while ($q = $resQ->fetch_assoc()) {
    $questoes[] = ['ordem' => (int) $q['ordem'], 'enunciado' => $q['enunciado'], 'correta' => $q['correta'], 'respondidas' => (int) $q['respondidas'], 'acertos' => (int) $q['acertos'],
        'percentual_acerto' => media_percentual((int) $q['acertos'], (int) $q['respondidas'])];
}

api_responder([
    'atividade' => ['id' => (int) $a['id'], 'titulo' => $a['titulo'], 'materia' => $a['materia'], 'turma' => $a['turma'], 'pontos_maximos' => (int) $a['pontos_maximos'], 'data_entrega' => $a['data_entrega']],
    'resumo' => ['alunos' => count($alunos), 'entregas' => count($percentuais), 'media_percentual' => media_simples($percentuais), 'media_nota' => nota_de_zero_a_dez(media_simples($percentuais))],
    'alunos' => $alunos,
    'questoes' => $questoes,
]);
