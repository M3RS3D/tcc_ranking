<?php
// Exclui uma atividade criada pelo proprio professor (apaga questoes, entregas e notas dela).
require_once 'api.php';
$professorId = api_exigir_professor();
$corpo = api_corpo_post();
require_once 'conexao.php';

$id = (int) ($corpo['id'] ?? 0);
$stmt = $conexao->prepare('DELETE FROM atividades WHERE id = ? AND professor_id = ?');
$stmt->bind_param('ii', $id, $professorId);
$stmt->execute();
if ($stmt->affected_rows < 1) api_erro('Atividade não encontrada.', 404);
api_responder(['excluida' => true]);
