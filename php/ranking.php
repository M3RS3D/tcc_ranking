<?php
session_start();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['erro' => 'nao_autenticado']);
    exit;
}

require_once 'conexao.php';

$materia = trim($_GET['materia'] ?? '');
$usuarioId = (int) $_SESSION['usuario_id'];

$sqlMaterias = 'SELECT DISTINCT materia FROM atividades WHERE materia IS NOT NULL AND materia <> "" ORDER BY materia';
$materiasResultado = $conexao->query($sqlMaterias);
$materias = [];

if ($materiasResultado) {
    while ($linha = $materiasResultado->fetch_assoc()) {
        $materias[] = $linha['materia'];
    }
}

$params = [];
$tipos = '';
$joinAtividades = 'LEFT JOIN atividades a ON a.id = p.atividade_id';

if ($materia !== '') {
    $joinAtividades = 'LEFT JOIN atividades a ON a.id = p.atividade_id AND a.materia = ?';
    $params[] = $materia;
    $tipos .= 's';
}

$sqlRanking = "
    SELECT
        u.id,
        COALESCE(NULLIF(u.nome, ''), u.ra, u.email) AS aluno,
        COALESCE(SUM(p.pontos), 0) AS pontos
    FROM usuarios u
    LEFT JOIN pontuacoes p ON p.usuario_id = u.id
    $joinAtividades
    GROUP BY u.id, aluno
    ORDER BY pontos DESC, aluno ASC
";

$stmt = $conexao->prepare($sqlRanking);

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['erro' => 'ranking_indisponivel']);
    exit;
}

if ($tipos !== '') {
    $stmt->bind_param($tipos, ...$params);
}

$stmt->execute();
$resultado = $stmt->get_result();
$rankingCompleto = [];
$posicao = 1;

while ($linha = $resultado->fetch_assoc()) {
    $rankingCompleto[] = [
        'id' => (int) $linha['id'],
        'posicao' => $posicao++,
        'aluno' => $linha['aluno'],
        'materia' => $materia !== '' ? $materia : 'Geral',
        'pontos' => (int) $linha['pontos'],
    ];
}

$ranking = array_slice($rankingCompleto, 0, 50);
$posicaoUsuario = null;

foreach ($rankingCompleto as $item) {
    if ((int) $item['id'] === $usuarioId) {
        $posicaoUsuario = (int) $item['posicao'];
        break;
    }
}

$sqlResumo = '
    SELECT
        COUNT(DISTINCT p.atividade_id) AS atividades,
        COALESCE(SUM(p.pontos), 0) AS pontos
    FROM pontuacoes p
    WHERE p.usuario_id = ?
';
$stmtResumo = $conexao->prepare($sqlResumo);
$stmtResumo->bind_param('i', $usuarioId);
$stmtResumo->execute();
$resumo = $stmtResumo->get_result()->fetch_assoc();

echo json_encode([
    'materias' => $materias,
    'ranking' => $ranking,
    'posicao_usuario' => $posicaoUsuario,
    'resumo' => [
        'atividades' => (int) ($resumo['atividades'] ?? 0),
        'pontos' => (int) ($resumo['pontos'] ?? 0),
    ],
]);
