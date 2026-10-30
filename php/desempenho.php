<?php
// Desempenho em MEDIA (percentual). A conta e sempre:
//   media % = soma dos pontos obtidos / soma dos pontos maximos * 100
// e so entram atividades ja ENTREGUES ou com prazo VENCIDO (vencida e nao
// entregue vale 0). Atividade ainda no prazo e nao entregue nao pesa na media.
require_once 'autorizacao.php';
require_once 'calculos.php';
iniciar_sessao_segura();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['erro' => 'nao_autenticado']);
    exit;
}

require_once 'conexao.php';

$usuarioId = (int) $_SESSION['usuario_id'];
$professor = in_array($_SESSION['usuario_tipo'] ?? '', ['professor', 'admin'], true);

// Condicao "a atividade conta na media" (p = pontuacao do aluno, a = atividade).
const CONTA = '(p.id IS NOT NULL OR (a.data_entrega IS NOT NULL AND a.data_entrega < CURDATE()))';

function somar(mysqli $c, string $sql, string $tipos = '', array $params = []): array
{
    $stmt = $c->prepare($sql);
    if ($tipos !== '') {
        $stmt->bind_param($tipos, ...$params);
    }
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    return ['pontos' => (int) ($r['pontos'] ?? 0), 'maximo' => (int) ($r['maximo'] ?? 0)];
}

function bloco(string $titulo, array $v, array $extra = []): array
{
    return $extra + ['titulo' => $titulo, 'pontos' => $v['pontos'], 'maximo' => $v['maximo'], 'percentual' => (int) round(media_percentual($v['pontos'], $v['maximo']))];
}

function listar(mysqli $c, string $sql, string $tipos, array $params): array
{
    $stmt = $c->prepare($sql);
    $stmt->bind_param($tipos, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    $out = [];
    while ($l = $res->fetch_assoc()) {
        $out[] = ['rotulo' => $l['rotulo'], 'pontos' => (int) $l['pontos'], 'maximo' => (int) $l['maximo'], 'percentual' => (int) round(media_percentual((int) $l['pontos'], (int) $l['maximo']))];
    }
    return $out;
}

$base = 'FROM usuarios_turmas ut JOIN atividades a ON a.turma_id = ut.turma_id LEFT JOIN pontuacoes p ON p.atividade_id = a.id AND p.usuario_id = ut.usuario_id';
$selecao = 'SELECT COALESCE(SUM(p.pontos), 0) AS pontos, COALESCE(SUM(a.pontos_maximos), 0) AS maximo ';

if ($professor) {
    // Visao do professor: media dos alunos nas atividades da(s) sua(s) materia(s)/sala(s).
    $aulaJoin = 'JOIN aulas au ON au.turma_id = a.turma_id AND au.materia_id = a.materia_id AND au.professor_id = ?';
    $minha = somar($conexao, $selecao . $base . ' ' . $aulaJoin . ' WHERE ' . CONTA, 'i', [$usuarioId]);

    $stmtT = $conexao->prepare('SELECT t.id, t.nome FROM aulas au JOIN turmas t ON t.id = au.turma_id WHERE au.professor_id = ? ORDER BY t.nome LIMIT 1');
    $stmtT->bind_param('i', $usuarioId);
    $stmtT->execute();
    $turma = $stmtT->get_result()->fetch_assoc();
    $turmaNome = $turma['nome'] ?? 'Minha sala';
    $sala = $turma ? somar($conexao, $selecao . $base . ' WHERE ut.turma_id = ? AND ' . CONTA, 'i', [(int) $turma['id']]) : ['pontos' => 0, 'maximo' => 0];

    $detalhes = listar($conexao, "SELECT CONCAT(t.nome, ' - ', m.nome) AS rotulo, COALESCE(SUM(p.pontos), 0) AS pontos, COALESCE(SUM(a.pontos_maximos), 0) AS maximo
        FROM aulas au JOIN turmas t ON t.id = au.turma_id JOIN materias m ON m.id = au.materia_id
        JOIN usuarios_turmas ut ON ut.turma_id = au.turma_id
        LEFT JOIN atividades a ON a.turma_id = au.turma_id AND a.materia_id = au.materia_id
        LEFT JOIN pontuacoes p ON p.atividade_id = a.id AND p.usuario_id = ut.usuario_id
        WHERE au.professor_id = ? AND (a.id IS NULL OR " . CONTA . ')
        GROUP BY au.id, t.nome, m.nome ORDER BY t.nome', 'i', [$usuarioId]);

    $tituloMeu = 'Média dos meus alunos';
    $tituloDetalhes = 'Média por sala e matéria';
} else {
    $minha = somar($conexao, $selecao . $base . ' WHERE ut.usuario_id = ? AND ' . CONTA, 'i', [$usuarioId]);

    $stmtT = $conexao->prepare('SELECT t.id, t.nome FROM turmas t JOIN usuarios_turmas ut ON ut.turma_id = t.id WHERE ut.usuario_id = ? LIMIT 1');
    $stmtT->bind_param('i', $usuarioId);
    $stmtT->execute();
    $turma = $stmtT->get_result()->fetch_assoc();
    $turmaNome = $turma['nome'] ?? 'Minha sala';
    $sala = $turma ? somar($conexao, $selecao . $base . ' WHERE ut.turma_id = ? AND ' . CONTA, 'i', [(int) $turma['id']]) : ['pontos' => 0, 'maximo' => 0];

    $detalhes = listar($conexao, 'SELECT m.nome AS rotulo, COALESCE(SUM(p.pontos), 0) AS pontos, COALESCE(SUM(a.pontos_maximos), 0) AS maximo ' . $base . ' JOIN materias m ON m.id = a.materia_id WHERE ut.usuario_id = ? AND ' . CONTA . ' GROUP BY m.id, m.nome ORDER BY m.nome', 'i', [$usuarioId]);
    $tituloMeu = 'Meu desempenho';
    $tituloDetalhes = 'Minha média por matéria';
}

$escola = somar($conexao, $selecao . 'FROM usuarios u JOIN usuarios_turmas ut ON ut.usuario_id = u.id JOIN atividades a ON a.turma_id = ut.turma_id LEFT JOIN pontuacoes p ON p.atividade_id = a.id AND p.usuario_id = u.id WHERE u.tipo = \'aluno\' AND ' . CONTA);

echo json_encode([
    'meu' => bloco($tituloMeu, $minha),
    'sala' => bloco('Desempenho da sala', $sala, ['turma' => $turmaNome]),
    'escola' => bloco('Desempenho da escola', $escola),
    'detalhes' => ['titulo' => $tituloDetalhes, 'itens' => $detalhes],
]);
