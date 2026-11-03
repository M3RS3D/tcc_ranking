<?php
// Lista atividades em sala e as notas já registradas pelo professor.
require_once __DIR__ . '/api.php';
$alunoId = api_exigir_aluno();
require_once __DIR__ . '/conexao.php';

$stmt = $conexao->prepare("SELECT a.id, a.titulo, a.descricao, a.pontos_maximos,
        m.nome AS materia, t.nome AS turma, p.pontos,
        CASE WHEN p.id IS NOT NULL THEN 'avaliada' ELSE 'pendente' END AS status
    FROM usuarios_turmas ut
    JOIN atividades a ON a.turma_id = ut.turma_id
    JOIN materias m ON m.id = a.materia_id
    JOIN turmas t ON t.id = a.turma_id
    LEFT JOIN pontuacoes p ON p.atividade_id = a.id AND p.usuario_id = ut.usuario_id
    WHERE ut.usuario_id = ? ORDER BY a.id");
$stmt->bind_param('i', $alunoId);
$stmt->execute();
$lista = [];
$res = $stmt->get_result();
while ($a = $res->fetch_assoc()) {
    $lista[] = [
        'id' => (int) $a['id'], 'titulo' => $a['titulo'], 'descricao' => $a['descricao'],
        'materia' => $a['materia'], 'turma' => $a['turma'], 'pontos_maximos' => (int) $a['pontos_maximos'],
        'status' => $a['status'], 'pontos' => $a['pontos'] === null ? null : (int) $a['pontos'],
        'nota' => $a['pontos'] === null ? null : ($a['pontos_maximos'] > 0 ? round($a['pontos'] * 10 / $a['pontos_maximos'], 1) : 0),
    ];
}
api_responder(['atividades' => $lista]);
