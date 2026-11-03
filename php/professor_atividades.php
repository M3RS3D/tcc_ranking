<?php
// Lista as atividades existentes do professor e a media da turma em cada uma.
require_once 'api.php';
$professorId = api_exigir_professor();
header('Allow: GET');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_erro('Método não permitido.', 405);
}
require_once 'conexao.php';

$stmt = $conexao->prepare('SELECT a.id, a.titulo, a.pontos_maximos, a.data_entrega, m.nome AS materia, t.nome AS turma, a.turma_id,
        (SELECT COUNT(*) FROM questoes q WHERE q.atividade_id = a.id) AS total_questoes,
        (SELECT COUNT(*) FROM usuarios_turmas ut JOIN usuarios u ON u.id = ut.usuario_id AND u.tipo = \'aluno\' WHERE ut.turma_id = a.turma_id) AS alunos,
        (SELECT COUNT(*) FROM entregas e WHERE e.atividade_id = a.id) AS entregas,
        (SELECT AVG(e.percentual) FROM entregas e WHERE e.atividade_id = a.id) AS media
    FROM atividades a JOIN materias m ON m.id = a.materia_id JOIN turmas t ON t.id = a.turma_id
    WHERE a.professor_id = ? ORDER BY a.criado_em DESC, a.id DESC');
$stmt->bind_param('i', $professorId);
$stmt->execute();
$res = $stmt->get_result();
$lista = [];
while ($a = $res->fetch_assoc()) {
    $lista[] = ['id' => (int) $a['id'], 'titulo' => $a['titulo'], 'materia' => $a['materia'], 'turma' => $a['turma'], 'pontos_maximos' => (int) $a['pontos_maximos'],
        'data_entrega' => $a['data_entrega'], 'total_questoes' => (int) $a['total_questoes'], 'alunos' => (int) $a['alunos'], 'entregas' => (int) $a['entregas'],
        'media' => $a['media'] === null ? null : round((float) $a['media'], 1), 'prazo_encerrado' => api_hoje_vencido($a['data_entrega'])];
}
api_responder(['atividades' => $lista]);
