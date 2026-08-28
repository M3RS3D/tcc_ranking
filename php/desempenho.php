<?php
session_start();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['erro' => 'nao_autenticado']);
    exit;
}

require_once 'conexao.php';

$usuarioId = (int) $_SESSION['usuario_id'];

// Identifica a primeira turma do usuario, se existir.
$sqlTurma = '
    SELECT t.id AS turma_id, t.nome AS turma_nome
    FROM turmas t
    JOIN usuarios_turmas ut ON ut.turma_id = t.id
    WHERE ut.usuario_id = ?
    LIMIT 1
';
$stmtTurma = $conexao->prepare($sqlTurma);
$stmtTurma->bind_param('i', $usuarioId);
$stmtTurma->execute();
$turma = $stmtTurma->get_result()->fetch_assoc();

$turmaId = $turma['turma_id'] ?? null;
$turmaNome = $turma['turma_nome'] ?? 'Minha sala';

// Desempenho individual: pontuacoes do usuario contra total maximo das atividades de suas turmas.
$sqlMeuDesempenho = '
    SELECT
        COALESCE(SUM(p.pontos), 0) AS pontos,
        COALESCE(SUM(a.pontos_maximos), 0) AS maximo
    FROM usuarios_turmas ut
    JOIN atividades a ON a.turma_id = ut.turma_id
    LEFT JOIN pontuacoes p ON p.atividade_id = a.id AND p.usuario_id = ut.usuario_id
    WHERE ut.usuario_id = ?
';
$stmtMeu = $conexao->prepare($sqlMeuDesempenho);
$stmtMeu->bind_param('i', $usuarioId);
$stmtMeu->execute();
$meu = $stmtMeu->get_result()->fetch_assoc();

// Desempenho da sala: todos os alunos da turma selecionada, se houver.
$desempenhoSala = ['pontos' => 0, 'maximo' => 0, 'percentual' => 0, 'turma' => $turmaNome];

if ($turmaId !== null) {
    $sqlSala = '
        SELECT
            COALESCE(SUM(p.pontos), 0) AS pontos,
            COALESCE(SUM(a.pontos_maximos), 0) AS maximo
        FROM usuarios_turmas ut
        JOIN atividades a ON a.turma_id = ut.turma_id
        LEFT JOIN pontuacoes p ON p.usuario_id = ut.usuario_id AND p.atividade_id = a.id
        WHERE ut.turma_id = ?
    ';
    $stmtSala = $conexao->prepare($sqlSala);
    $stmtSala->bind_param('i', $turmaId);
    $stmtSala->execute();
    $desempenhoSala = $stmtSala->get_result()->fetch_assoc();
    $desempenhoSala['turma'] = $turmaNome;
}

// Desempenho da escola: todos os alunos ativos e todas as atividades.
$sqlEscola = '
    SELECT
        COALESCE(SUM(p.pontos), 0) AS pontos,
        COALESCE(SUM(a.pontos_maximos), 0) AS maximo
    FROM usuarios u
    JOIN usuarios_turmas ut ON ut.usuario_id = u.id
    JOIN atividades a ON a.turma_id = ut.turma_id
    LEFT JOIN pontuacoes p ON p.usuario_id = u.id AND p.atividade_id = a.id
    WHERE u.tipo = "aluno"
';
$stmtEscola = $conexao->prepare($sqlEscola);
$stmtEscola->execute();
$escola = $stmtEscola->get_result()->fetch_assoc();

function calcularPercentual($pontos, $maximo) {
    if ($maximo <= 0) {
        return 0;
    }
    return min(100, max(0, round(($pontos / $maximo) * 100)));
}

$meuPercentual = calcularPercentual((int) $meu['pontos'], (int) $meu['maximo']);
$turmaPercentual = calcularPercentual((int) $desempenhoSala['pontos'], (int) $desempenhoSala['maximo']);
$escolaPercentual = calcularPercentual((int) $escola['pontos'], (int) $escola['maximo']);

echo json_encode([
    'meu' => [
        'titulo' => 'Meu desempenho',
        'pontos' => (int) $meu['pontos'],
        'maximo' => (int) $meu['maximo'],
        'percentual' => $meuPercentual,
    ],
    'sala' => [
        'titulo' => 'Desempenho da sala',
        'turma' => $desempenhoSala['turma'],
        'pontos' => (int) $desempenhoSala['pontos'],
        'maximo' => (int) $desempenhoSala['maximo'],
        'percentual' => $turmaPercentual,
    ],
    'escola' => [
        'titulo' => 'Desempenho da escola',
        'pontos' => (int) $escola['pontos'],
        'maximo' => (int) $escola['maximo'],
        'percentual' => $escolaPercentual,
    ],
]);
