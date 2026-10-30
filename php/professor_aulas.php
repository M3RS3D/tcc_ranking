<?php
// Aulas do professor: cada item e uma combinacao MATERIA + SALA em que ele leciona.
require_once 'api.php';
$professorId = api_exigir_professor();
require_once 'conexao.php';

$stmt = $conexao->prepare('SELECT au.materia_id, m.nome AS materia, au.turma_id, t.nome AS turma,
        (SELECT COUNT(*) FROM usuarios_turmas ut JOIN usuarios u ON u.id = ut.usuario_id AND u.tipo = \'aluno\' WHERE ut.turma_id = au.turma_id) AS alunos
    FROM aulas au JOIN materias m ON m.id = au.materia_id JOIN turmas t ON t.id = au.turma_id
    WHERE au.professor_id = ? ORDER BY t.nome, m.nome');
$stmt->bind_param('i', $professorId);
$stmt->execute();
$res = $stmt->get_result();
$aulas = [];
while ($l = $res->fetch_assoc()) {
    $aulas[] = ['materia_id' => (int) $l['materia_id'], 'materia' => $l['materia'], 'turma_id' => (int) $l['turma_id'], 'turma' => $l['turma'], 'alunos' => (int) $l['alunos']];
}
api_responder(['aulas' => $aulas]);
