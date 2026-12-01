<?php
// Lista atividades já cadastradas e permite registrar nota por aluno.
require_once __DIR__ . '/api.php';
$professorId = api_exigir_professor();
if ($_SERVER['REQUEST_METHOD'] === 'POST') $corpo = api_corpo_post();
require_once __DIR__ . '/conexao.php';

function conferir_aula(mysqli $conexao, int $professorId, int $turmaId, int $materiaId): void
{
    $stmt = $conexao->prepare('SELECT id FROM aulas WHERE professor_id = ? AND turma_id = ? AND materia_id = ?');
    $stmt->bind_param('iii', $professorId, $turmaId, $materiaId);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) api_erro('Você não leciona essa matéria nessa sala.', 403);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $turmaId = (int) ($_GET['turma_id'] ?? 0);
    $materiaId = (int) ($_GET['materia_id'] ?? 0);
    conferir_aula($conexao, $professorId, $turmaId, $materiaId);
    $stmt = $conexao->prepare('SELECT id, titulo, pontos_maximos FROM atividades WHERE turma_id = ? AND materia_id = ? ORDER BY id');
    $stmt->bind_param('ii', $turmaId, $materiaId);
    $stmt->execute();
    $atividades = [];
    $res = $stmt->get_result();
    while ($a = $res->fetch_assoc()) $atividades[] = ['id' => (int) $a['id'], 'titulo' => $a['titulo'], 'pontos_maximos' => (int) $a['pontos_maximos']];

    $atividadeId = (int) ($_GET['atividade_id'] ?? 0);
    $alunos = [];
    $visaoTodas = ($_GET['todas'] ?? '') === '1';
    if ($visaoTodas) {
        $stmtAlunos = $conexao->prepare('SELECT u.id, COALESCE(NULLIF(u.nome, \'\'), u.ra, u.email) AS aluno
            FROM usuarios_turmas ut JOIN usuarios u ON u.id = ut.usuario_id AND u.tipo = \'aluno\'
            WHERE ut.turma_id = ? ORDER BY aluno');
        $stmtAlunos->bind_param('i', $turmaId);
        $stmtAlunos->execute();
        $resAlunos = $stmtAlunos->get_result();
        $porAluno = [];
        while ($a = $resAlunos->fetch_assoc()) $porAluno[(int) $a['id']] = ['id' => (int) $a['id'], 'aluno' => $a['aluno'], 'notas' => []];
        $stmtNotas = $conexao->prepare('SELECT p.usuario_id, p.atividade_id, p.pontos, a.pontos_maximos
            FROM pontuacoes p JOIN atividades a ON a.id = p.atividade_id
            WHERE a.turma_id = ? AND a.materia_id = ?');
        $stmtNotas->bind_param('ii', $turmaId, $materiaId);
        $stmtNotas->execute();
        $resNotas = $stmtNotas->get_result();
        while ($n = $resNotas->fetch_assoc()) {
            $alunoId = (int) $n['usuario_id'];
            if (isset($porAluno[$alunoId])) {
                $maximo = (int) $n['pontos_maximos'];
                $porAluno[$alunoId]['notas'][(int) $n['atividade_id']] = $maximo > 0 ? round((int) $n['pontos'] * 10 / $maximo, 1) : 0;
            }
        }
        $alunos = array_values($porAluno);
    } elseif ($atividadeId) {
        $check = $conexao->prepare('SELECT id, pontos_maximos FROM atividades WHERE id = ? AND turma_id = ? AND materia_id = ?');
        $check->bind_param('iii', $atividadeId, $turmaId, $materiaId);
        $check->execute();
        $atividade = $check->get_result()->fetch_assoc();
        if (!$atividade) api_erro('Atividade não encontrada nessa matéria e sala.', 404);
        $stmtAlunos = $conexao->prepare('SELECT u.id, COALESCE(NULLIF(u.nome, \'\'), u.ra, u.email) AS aluno, p.pontos
            FROM usuarios_turmas ut JOIN usuarios u ON u.id = ut.usuario_id AND u.tipo = \'aluno\'
            LEFT JOIN pontuacoes p ON p.usuario_id = u.id AND p.atividade_id = ?
            WHERE ut.turma_id = ? ORDER BY aluno');
        $stmtAlunos->bind_param('ii', $atividadeId, $turmaId);
        $stmtAlunos->execute();
        $resAlunos = $stmtAlunos->get_result();
        $maximo = (int) $atividade['pontos_maximos'];
        while ($a = $resAlunos->fetch_assoc()) {
            $pontos = $a['pontos'] === null ? null : (int) $a['pontos'];
            $alunos[] = ['id' => (int) $a['id'], 'aluno' => $a['aluno'], 'pontos' => $pontos, 'nota' => $pontos === null ? null : ($maximo > 0 ? round($pontos * 10 / $maximo, 1) : 0)];
        }
    }
    api_responder(['atividades' => $atividades, 'alunos' => $alunos]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') api_erro('Método não permitido.', 405);
if (isset($corpo['atividades'])) {
    if (!is_array($corpo['atividades']) || !$corpo['atividades']) api_erro('Informe atividades e notas válidas.', 422);
    $checkAtividade = $conexao->prepare('SELECT turma_id, materia_id, pontos_maximos FROM atividades WHERE id = ?');
    $contexto = null;
    foreach ($corpo['atividades'] as $item) {
        $id = (int) ($item['atividade_id'] ?? 0);
        if ($id < 1 || !is_array($item['notas'] ?? null)) api_erro('Informe atividades e notas válidas.', 422);
        $checkAtividade->bind_param('i', $id); $checkAtividade->execute();
        $atividade = $checkAtividade->get_result()->fetch_assoc();
        if (!$atividade) api_erro('Atividade não encontrada.', 404);
        $turma = (int) $atividade['turma_id']; $materia = (int) $atividade['materia_id'];
        if ($contexto && ($contexto['turma'] !== $turma || $contexto['materia'] !== $materia)) api_erro('As atividades devem pertencer à mesma matéria e sala.', 422);
        $contexto = ['turma' => $turma, 'materia' => $materia];
        conferir_aula($conexao, $professorId, $turma, $materia);
    }
    $alunoCheck = $conexao->prepare('SELECT u.id FROM usuarios u JOIN usuarios_turmas ut ON ut.usuario_id = u.id WHERE u.id = ? AND u.tipo = \'aluno\' AND ut.turma_id = ?');
    $upsert = $conexao->prepare('INSERT INTO pontuacoes (usuario_id, atividade_id, pontos) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE pontos = VALUES(pontos)');
    $atualizarResumo = $conexao->prepare("INSERT INTO notas (usuario_id, nome, ra, nota_pp, nota_tarefas, nota_simulado, nota_redacao)
        SELECT u.id, u.nome, u.ra, COALESCE(ROUND(AVG(p.pontos / NULLIF(a.pontos_maximos, 0) * 10), 2), 0),
        COALESCE(ROUND(AVG(p.pontos / NULLIF(a.pontos_maximos, 0) * 10), 2), 0),
        COALESCE(ROUND(AVG(p.pontos / NULLIF(a.pontos_maximos, 0) * 10), 2), 0),
        COALESCE(ROUND(AVG(p.pontos / NULLIF(a.pontos_maximos, 0) * 10), 2), 0)
        FROM usuarios u LEFT JOIN pontuacoes p ON p.usuario_id = u.id LEFT JOIN atividades a ON a.id = p.atividade_id
        WHERE u.id = ? GROUP BY u.id ON DUPLICATE KEY UPDATE nome=VALUES(nome), ra=VALUES(ra),
        nota_pp=VALUES(nota_pp), nota_tarefas=VALUES(nota_tarefas), nota_simulado=VALUES(nota_simulado), nota_redacao=VALUES(nota_redacao)");
    $conexao->begin_transaction();
    try {
        $salvas = 0;
        foreach ($corpo['atividades'] as $item) {
            $atividadeId = (int) $item['atividade_id'];
            $checkAtividade->bind_param('i', $atividadeId); $checkAtividade->execute();
            $atividade = $checkAtividade->get_result()->fetch_assoc();
            $turmaId = (int) $atividade['turma_id']; $maximo = (int) $atividade['pontos_maximos'];
            foreach ($item['notas'] as $alunoKey => $nota) {
                $alunoId = filter_var($alunoKey, FILTER_VALIDATE_INT);
                if (!$alunoId || !is_numeric($nota) || floor((float) $nota) !== (float) $nota || (float) $nota < 0 || (float) $nota > 10) throw new InvalidArgumentException('Informe uma nota inteira entre 0 e 10.');
                $alunoCheck->bind_param('ii', $alunoId, $turmaId); $alunoCheck->execute();
                if (!$alunoCheck->get_result()->fetch_assoc()) throw new InvalidArgumentException('Aluno inválido para essa sala.');
                $pontos = $maximo > 0 ? (int) round(((float) $nota / 10) * $maximo) : 0;
                $upsert->bind_param('iii', $alunoId, $atividadeId, $pontos);
                if (!$upsert->execute()) throw new RuntimeException('Não foi possível salvar as notas.');
                $atualizarResumo->bind_param('i', $alunoId);
                if (!$atualizarResumo->execute()) throw new RuntimeException('Não foi possível atualizar o ranking.');
                $salvas++;
            }
        }
        $conexao->commit();
    } catch (Throwable $e) {
        $conexao->rollback();
        api_erro($e instanceof InvalidArgumentException ? $e->getMessage() : 'Não foi possível salvar as notas.', $e instanceof InvalidArgumentException ? 422 : 500);
    }
    api_responder(['salvas' => $salvas]);
}
$atividadeId = (int) ($corpo['atividade_id'] ?? 0);
$notas = $corpo['notas'] ?? null;
if ($atividadeId < 1 || !is_array($notas)) api_erro('Informe a atividade e as notas.', 422);
$check = $conexao->prepare('SELECT a.turma_id, a.materia_id, a.pontos_maximos FROM atividades a WHERE a.id = ?');
$check->bind_param('i', $atividadeId); $check->execute();
$atividade = $check->get_result()->fetch_assoc();
if (!$atividade) api_erro('Atividade não encontrada.', 404);
$turmaId = (int) $atividade['turma_id']; $materiaId = (int) $atividade['materia_id']; $maximo = (int) $atividade['pontos_maximos'];
conferir_aula($conexao, $professorId, $turmaId, $materiaId);
$alunoCheck = $conexao->prepare('SELECT u.id FROM usuarios u JOIN usuarios_turmas ut ON ut.usuario_id = u.id WHERE u.id = ? AND u.tipo = \'aluno\' AND ut.turma_id = ?');
$upsert = $conexao->prepare('INSERT INTO pontuacoes (usuario_id, atividade_id, pontos) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE pontos = VALUES(pontos)');
$atualizarResumo = $conexao->prepare("INSERT INTO notas (usuario_id, nome, ra, nota_pp, nota_tarefas, nota_simulado, nota_redacao)
    SELECT u.id, u.nome, u.ra, COALESCE(ROUND(AVG(p.pontos / NULLIF(a.pontos_maximos, 0) * 10), 2), 0),
    COALESCE(ROUND(AVG(p.pontos / NULLIF(a.pontos_maximos, 0) * 10), 2), 0),
    COALESCE(ROUND(AVG(p.pontos / NULLIF(a.pontos_maximos, 0) * 10), 2), 0),
    COALESCE(ROUND(AVG(p.pontos / NULLIF(a.pontos_maximos, 0) * 10), 2), 0)
    FROM usuarios u LEFT JOIN pontuacoes p ON p.usuario_id = u.id LEFT JOIN atividades a ON a.id = p.atividade_id
    WHERE u.id = ? GROUP BY u.id ON DUPLICATE KEY UPDATE nome=VALUES(nome), ra=VALUES(ra),
    nota_pp=VALUES(nota_pp), nota_tarefas=VALUES(nota_tarefas), nota_simulado=VALUES(nota_simulado), nota_redacao=VALUES(nota_redacao)");
$conexao->begin_transaction();
try {
    $salvas = 0;
    foreach ($notas as $alunoKey => $nota) {
        $alunoId = filter_var($alunoKey, FILTER_VALIDATE_INT);
        if (!$alunoId || !is_numeric($nota) || floor((float) $nota) !== (float) $nota || (float) $nota < 0 || (float) $nota > 10) throw new InvalidArgumentException('Informe uma nota inteira entre 0 e 10.');
        $alunoCheck->bind_param('ii', $alunoId, $turmaId); $alunoCheck->execute();
        if (!$alunoCheck->get_result()->fetch_assoc()) throw new InvalidArgumentException('Aluno inválido para essa sala.');
        $pontos = $maximo > 0 ? (int) round(((float) $nota / 10) * $maximo) : 0;
        $upsert->bind_param('iii', $alunoId, $atividadeId, $pontos);
        if (!$upsert->execute()) throw new RuntimeException('Não foi possível salvar as notas.');
        $atualizarResumo->bind_param('i', $alunoId);
        if (!$atualizarResumo->execute()) throw new RuntimeException('Não foi possível atualizar o ranking.');
        $salvas++;
    }
    $conexao->commit();
} catch (Throwable $e) {
    $conexao->rollback();
    api_erro($e instanceof InvalidArgumentException ? $e->getMessage() : 'Não foi possível salvar as notas.', $e instanceof InvalidArgumentException ? 422 : 500);
}
api_responder(['salvas' => $salvas]);
