<?php
// Detalhe de uma atividade para o aluno. Antes de entregar NAO envia o gabarito;
// depois de entregar mostra o que o aluno marcou e a alternativa correta.
require_once 'api.php';
$alunoId = api_exigir_aluno();
require_once 'conexao.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $conexao->prepare('SELECT a.id, a.titulo, a.descricao, a.pontos_maximos, a.data_entrega, m.nome AS materia, t.nome AS turma
    FROM atividades a JOIN materias m ON m.id = a.materia_id JOIN turmas t ON t.id = a.turma_id
    JOIN usuarios_turmas ut ON ut.turma_id = a.turma_id AND ut.usuario_id = ?
    WHERE a.id = ?');
$stmt->bind_param('ii', $alunoId, $id);
$stmt->execute();
$a = $stmt->get_result()->fetch_assoc();
if (!$a) {
    api_erro('Atividade não encontrada para a sua turma.', 404);
}

$stmtE = $conexao->prepare('SELECT id, acertos, total_questoes, percentual, pontos, enviado_em FROM entregas WHERE atividade_id = ? AND aluno_id = ?');
$stmtE->bind_param('ii', $id, $alunoId);
$stmtE->execute();
$entrega = $stmtE->get_result()->fetch_assoc();

$stmtQ = $conexao->prepare('SELECT q.id, q.ordem, q.enunciado, q.alternativa_a, q.alternativa_b, q.alternativa_c, q.alternativa_d, q.correta, q.peso, r.alternativa AS marcada
    FROM questoes q LEFT JOIN respostas r ON r.questao_id = q.id AND r.entrega_id = ?
    WHERE q.atividade_id = ? ORDER BY q.ordem, q.id');
$entregaId = $entrega ? (int) $entrega['id'] : 0;
$stmtQ->bind_param('ii', $entregaId, $id);
$stmtQ->execute();
$resQ = $stmtQ->get_result();
$questoes = [];
while ($q = $resQ->fetch_assoc()) {
    $item = ['id' => (int) $q['id'], 'enunciado' => $q['enunciado'], 'peso' => (int) $q['peso'],
        'alternativas' => ['A' => $q['alternativa_a'], 'B' => $q['alternativa_b'], 'C' => $q['alternativa_c'], 'D' => $q['alternativa_d']]];
    if ($entrega) {
        $item['marcada'] = $q['marcada'];
        $item['correta'] = $q['correta'];
    }
    $questoes[] = $item;
}

api_responder([
    'atividade' => ['id' => (int) $a['id'], 'titulo' => $a['titulo'], 'descricao' => $a['descricao'], 'materia' => $a['materia'], 'turma' => $a['turma'],
        'pontos_maximos' => (int) $a['pontos_maximos'], 'data_entrega' => $a['data_entrega'], 'prazo_encerrado' => api_hoje_vencido($a['data_entrega'])],
    'entrega' => $entrega ? ['acertos' => (int) $entrega['acertos'], 'total' => (int) $entrega['total_questoes'], 'percentual' => (float) $entrega['percentual'], 'pontos' => (int) $entrega['pontos'], 'enviado_em' => $entrega['enviado_em']] : null,
    'questoes' => $questoes,
]);
