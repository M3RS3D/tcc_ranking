<?php
// Recebe as respostas do aluno, CORRIGE no servidor (o gabarito nunca vai ao
// navegador antes da entrega) e grava entrega, respostas e a pontuacao.
require_once 'api.php';
$alunoId = api_exigir_aluno();
$corpo = api_corpo_post();
require_once 'conexao.php';

$atividadeId = (int) ($corpo['atividade_id'] ?? 0);
$respostas = is_array($corpo['respostas'] ?? null) ? $corpo['respostas'] : [];

$stmt = $conexao->prepare('SELECT a.id, a.pontos_maximos, a.data_entrega FROM atividades a
    JOIN usuarios_turmas ut ON ut.turma_id = a.turma_id AND ut.usuario_id = ? WHERE a.id = ?');
$stmt->bind_param('ii', $alunoId, $atividadeId);
$stmt->execute();
$a = $stmt->get_result()->fetch_assoc();
if (!$a) {
    api_erro('Atividade não encontrada para a sua turma.', 404);
}
if (api_hoje_vencido($a['data_entrega'])) {
    api_erro('O prazo desta atividade já terminou.', 409);
}

$stmtQ = $conexao->prepare('SELECT id, correta, peso FROM questoes WHERE atividade_id = ? ORDER BY ordem, id');
$stmtQ->bind_param('i', $atividadeId);
$stmtQ->execute();
$resQ = $stmtQ->get_result();
$questoes = [];
while ($q = $resQ->fetch_assoc()) {
    $questoes[] = ['id' => (int) $q['id'], 'correta' => $q['correta'], 'peso' => (int) $q['peso']];
}
if (!$questoes) {
    api_erro('Esta atividade ainda não tem questões.', 409);
}

$resultado = corrigir_respostas($questoes, $respostas, (int) $a['pontos_maximos']);

try {
    $conexao->begin_transaction();
    $ins = $conexao->prepare('INSERT INTO entregas (atividade_id, aluno_id, acertos, total_questoes, percentual, pontos) VALUES (?, ?, ?, ?, ?, ?)');
    $ins->bind_param('iiiidi', $atividadeId, $alunoId, $resultado['acertos'], $resultado['total'], $resultado['percentual'], $resultado['pontos']);
    if (!$ins->execute()) {
        $conexao->rollback();
        api_erro('Você já entregou esta atividade.', 409);
    }
    $entregaId = (int) $conexao->insert_id;
    $insR = $conexao->prepare('INSERT INTO respostas (entrega_id, questao_id, alternativa, correta) VALUES (?, ?, ?, ?)');
    foreach ($resultado['por_questao'] as $questaoId => $r) {
        $questaoId = (int) $questaoId;
        $marcada = $r['marcada'];
        $certa = $r['correta'] ? 1 : 0;
        $insR->bind_param('iisi', $entregaId, $questaoId, $marcada, $certa);
        $insR->execute();
    }
    $insP = $conexao->prepare('INSERT INTO pontuacoes (usuario_id, atividade_id, pontos) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE pontos = VALUES(pontos)');
    $insP->bind_param('iii', $alunoId, $atividadeId, $resultado['pontos']);
    $insP->execute();
    $conexao->commit();
} catch (Throwable $e) {
    $conexao->rollback();
    api_erro('Não foi possível registrar a entrega.', 500);
}

api_responder(['acertos' => $resultado['acertos'], 'total' => $resultado['total'], 'percentual' => $resultado['percentual'], 'pontos' => $resultado['pontos'], 'pontos_maximos' => (int) $a['pontos_maximos']]);
