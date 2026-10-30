<?php
// Lista as atividades das turmas do aluno, com o status de cada uma.
require_once 'api.php';
$alunoId = api_exigir_aluno();
require_once 'conexao.php';

$sql = 'SELECT a.id, a.titulo, a.descricao, a.pontos_maximos, a.data_entrega, m.nome AS materia, u.nome AS professor,
               (SELECT COUNT(*) FROM questoes q WHERE q.atividade_id = a.id) AS total_questoes,
               e.acertos, e.percentual, e.pontos, e.enviado_em
        FROM usuarios_turmas ut
        JOIN atividades a ON a.turma_id = ut.turma_id
        JOIN materias m ON m.id = a.materia_id
        LEFT JOIN usuarios u ON u.id = a.professor_id
        LEFT JOIN entregas e ON e.atividade_id = a.id AND e.aluno_id = ut.usuario_id
        WHERE ut.usuario_id = ?
        ORDER BY (e.id IS NULL) DESC, a.data_entrega IS NULL, a.data_entrega, a.id DESC';
$stmt = $conexao->prepare($sql);
$stmt->bind_param('i', $alunoId);
$stmt->execute();
$res = $stmt->get_result();
$lista = [];
while ($a = $res->fetch_assoc()) {
    $entregue = $a['enviado_em'] !== null;
    $status = $entregue ? 'entregue' : (api_hoje_vencido($a['data_entrega']) ? 'atrasada' : 'pendente');
    $lista[] = [
        'id' => (int) $a['id'], 'titulo' => $a['titulo'], 'descricao' => $a['descricao'], 'materia' => $a['materia'],
        'professor' => $a['professor'], 'pontos_maximos' => (int) $a['pontos_maximos'], 'data_entrega' => $a['data_entrega'],
        'total_questoes' => (int) $a['total_questoes'], 'status' => $status,
        'acertos' => $entregue ? (int) $a['acertos'] : null, 'percentual' => $entregue ? (float) $a['percentual'] : null,
        'pontos' => $entregue ? (int) $a['pontos'] : null,
    ];
}
api_responder(['atividades' => $lista]);
