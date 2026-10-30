<?php
// GET  -> atividades do professor com a MEDIA da turma em cada uma.
// POST -> cria uma atividade (com questoes e gabarito) para uma sala/materia em que ele leciona.
require_once 'api.php';
$professorId = api_exigir_professor();
require_once 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $c = api_corpo_post();
    $turmaId = (int) ($c['turma_id'] ?? 0);
    $materiaId = (int) ($c['materia_id'] ?? 0);
    $titulo = trim((string) ($c['titulo'] ?? ''));
    $descricao = trim((string) ($c['descricao'] ?? ''));
    $pontosMax = (int) ($c['pontos_maximos'] ?? 0);
    $data = trim((string) ($c['data_entrega'] ?? ''));
    $questoes = is_array($c['questoes'] ?? null) ? array_values($c['questoes']) : [];

    $erros = [];
    if ($titulo === '' || mb_strlen($titulo) > 150) $erros[] = 'Informe um título (até 150 caracteres).';
    if ($pontosMax < 1 || $pontosMax > 1000) $erros[] = 'Os pontos da atividade devem ficar entre 1 e 1000.';
    if ($data !== '') {
        $d = DateTime::createFromFormat('Y-m-d', $data);
        if (!$d || $d->format('Y-m-d') !== $data) $erros[] = 'Data de entrega inválida.';
        elseif ($data < date('Y-m-d')) $erros[] = 'A data de entrega não pode estar no passado.';
    }
    $erros = array_merge($erros, validar_questoes($questoes));
    if ($erros) api_responder(['erro' => implode(' ', array_slice($erros, 0, 4)), 'erros' => $erros], 422);

    // O professor so cria atividade para materia+sala em que realmente da aula.
    $stmtA = $conexao->prepare('SELECT id FROM aulas WHERE professor_id = ? AND materia_id = ? AND turma_id = ?');
    $stmtA->bind_param('iii', $professorId, $materiaId, $turmaId);
    $stmtA->execute();
    if ($stmtA->get_result()->num_rows === 0) api_erro('Você não leciona essa matéria nessa sala.', 403);

    $dataSql = $data === '' ? null : $data;
    try {
        $conexao->begin_transaction();
        $ins = $conexao->prepare('INSERT INTO atividades (professor_id, turma_id, materia_id, titulo, descricao, pontos_maximos, data_entrega) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $ins->bind_param('iiissis', $professorId, $turmaId, $materiaId, $titulo, $descricao, $pontosMax, $dataSql);
        if (!$ins->execute()) throw new RuntimeException('atividade');
        $atividadeId = (int) $conexao->insert_id;
        $insQ = $conexao->prepare('INSERT INTO questoes (atividade_id, ordem, enunciado, alternativa_a, alternativa_b, alternativa_c, alternativa_d, correta, peso) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($questoes as $i => $q) {
            $ordem = $i + 1;
            $enun = trim($q['enunciado']); $a = trim($q['alternativa_a']); $b = trim($q['alternativa_b']); $cc = trim($q['alternativa_c']); $dd = trim($q['alternativa_d']);
            $correta = strtoupper($q['correta']); $peso = (int) ($q['peso'] ?? 1);
            $insQ->bind_param('iissssssi', $atividadeId, $ordem, $enun, $a, $b, $cc, $dd, $correta, $peso);
            if (!$insQ->execute()) throw new RuntimeException('questao');
        }
        $conexao->commit();
    } catch (Throwable $e) {
        $conexao->rollback();
        api_erro('Não foi possível salvar a atividade.', 500);
    }
    api_responder(['criada' => true, 'id' => $atividadeId], 201);
}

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
