<?php
require_once 'autorizacao.php';
exigir_professor();
require_once 'conexao.php';
require_once 'validacao.php';

function voltar_importacao($mensagem)
{
    $_SESSION['importacao_mensagem'] = $mensagem;
    header('Location: professores.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validar_csrf($_POST['csrf_token'] ?? null)) {
    voltar_importacao('Solicitação inválida. Atualize a página e tente novamente.');
}

$arquivo = $_FILES['planilha'] ?? null;
if (!$arquivo || $arquivo['error'] !== UPLOAD_ERR_OK || $arquivo['size'] < 1 || $arquivo['size'] > 2 * 1024 * 1024) {
    voltar_importacao('Envie um arquivo CSV válido de até 2 MB.');
}

$extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
if ($extensao !== 'csv') {
    voltar_importacao('Apenas arquivos .csv são aceitos.');
}

$arquivoAberto = fopen($arquivo['tmp_name'], 'rb');
if (!$arquivoAberto) {
    voltar_importacao('Não foi possível ler o arquivo enviado.');
}

$primeiraLinha = fgets($arquivoAberto);
if ($primeiraLinha === false) {
    fclose($arquivoAberto);
    voltar_importacao('A planilha está vazia.');
}
$separador = substr_count($primeiraLinha, ';') > substr_count($primeiraLinha, ',') ? ';' : ',';
rewind($arquivoAberto);
$cabecalho = fgetcsv($arquivoAberto, 0, $separador);
$esperado = ['ra', 'materia', 'atividade', 'pontos', 'pontos_maximos', 'turma', 'data_entrega'];
$cabecalho = array_map(static function ($v) { return strtolower(trim((string) $v)); }, $cabecalho ?: []);
$cabecalho[0] = isset($cabecalho[0]) ? preg_replace('/^\xEF\xBB\xBF/', '', $cabecalho[0]) : '';
if ($cabecalho !== $esperado) {
    fclose($arquivoAberto);
    voltar_importacao('Cabeçalho inválido. Use exatamente: ' . implode(',', $esperado));
}

$professorId = (int) $_SESSION['usuario_id'];
$erros = [];
$linhas = [];
$numeroLinha = 1;
while (($dados = fgetcsv($arquivoAberto, 0, $separador)) !== false) {
    $numeroLinha++;
    if ($dados === [null] || $dados === []) continue;
    if (count($dados) !== 7) { $erros[] = "linha $numeroLinha: quantidade de colunas inválida"; continue; }
    $dados = array_map(static function ($v) { return trim((string) $v); }, $dados);
    [$ra, $materia, $atividade, $pontos, $maximos, $turma, $data] = $dados;
    $ra = strtolower($ra);
    $dataValida = $data === '' || (preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $data) && ($dataObj = DateTime::createFromFormat('Y-m-d', $data)) && $dataObj->format('Y-m-d') === $data);
    if (!ra_valido($ra) || $materia === '' || $atividade === '' || $turma === '' || filter_var($pontos, FILTER_VALIDATE_INT) === false || (int) $pontos < 0 || ($maximos !== '' && (filter_var($maximos, FILTER_VALIDATE_INT) === false || (int) $maximos < (int) $pontos)) || !$dataValida) {
        $erros[] = "linha $numeroLinha: dados inválidos"; continue;
    }
    $linhas[] = [$ra, $materia, $atividade, (int) $pontos, $maximos === '' ? (int) $pontos : (int) $maximos, $turma, $data === '' ? null : $data];
    if (count($linhas) > 1000) { $erros[] = 'o limite é de 1000 linhas'; break; }
}
fclose($arquivoAberto);
if ($erros || !$linhas) voltar_importacao('Importação cancelada: ' . implode('; ', array_slice($erros ?: ['nenhuma nota encontrada'], 0, 5)));

try {
    $conexao->begin_transaction();
    $turmaStmt = $conexao->prepare('SELECT t.id FROM turmas t INNER JOIN professores_turmas pt ON pt.turma_id = t.id WHERE t.nome = ? AND pt.professor_id = ? LIMIT 1');
    $alunoStmt = $conexao->prepare("SELECT u.id FROM usuarios u INNER JOIN usuarios_turmas ut ON ut.usuario_id = u.id WHERE u.ra = ? AND u.tipo = 'aluno' AND ut.turma_id = ? LIMIT 1");
    $atividadeBusca = $conexao->prepare('SELECT id FROM atividades WHERE turma_id = ? AND materia = ? AND titulo = ? LIMIT 1');
    $atividadeInsere = $conexao->prepare('INSERT INTO atividades (turma_id, materia, titulo, pontos_maximos, data_entrega) VALUES (?, ?, ?, ?, ?)');
    $atividadeAtualiza = $conexao->prepare('UPDATE atividades SET pontos_maximos = ?, data_entrega = ? WHERE id = ?');
    $pontuacao = $conexao->prepare('INSERT INTO pontuacoes (usuario_id, atividade_id, pontos) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE pontos = VALUES(pontos)');
    foreach ($linhas as [$ra, $materia, $atividade, $pontos, $maximos, $turma, $data]) {
        $turmaStmt->bind_param('si', $turma, $professorId); $turmaStmt->execute(); $turmaInfo = $turmaStmt->get_result()->fetch_assoc();
        if (!$turmaInfo) throw new RuntimeException("turma sem permissão: $turma");
        $turmaId = (int) $turmaInfo['id'];
        $alunoStmt->bind_param('si', $ra, $turmaId); $alunoStmt->execute(); $aluno = $alunoStmt->get_result()->fetch_assoc();
        if (!$aluno) throw new RuntimeException("aluno não encontrado: $ra");
        $alunoId = (int) $aluno['id'];
        $atividadeBusca->bind_param('iss', $turmaId, $materia, $atividade); $atividadeBusca->execute(); $existente = $atividadeBusca->get_result()->fetch_assoc();
        if ($existente) { $atividadeId = (int) $existente['id']; $atividadeAtualiza->bind_param('isi', $maximos, $data, $atividadeId); $atividadeAtualiza->execute(); } else { $atividadeInsere->bind_param('issis', $turmaId, $materia, $atividade, $maximos, $data); $atividadeInsere->execute(); $atividadeId = $conexao->insert_id; }
        $pontuacao->bind_param('iii', $alunoId, $atividadeId, $pontos); $pontuacao->execute();
    }
    $registroArquivo = $conexao->prepare('INSERT INTO arquivos_planilhas (professor_id, nome_arquivo, tamanho_bytes, linhas_importadas) VALUES (?, ?, ?, ?)');
    $nomeArquivo = basename($arquivo['name']); $tamanhoArquivo = (int) $arquivo['size']; $totalLinhas = count($linhas);
    $registroArquivo->bind_param('isii', $professorId, $nomeArquivo, $tamanhoArquivo, $totalLinhas); $registroArquivo->execute();
    $conexao->commit();
    voltar_importacao(count($linhas) . ' nota(s) importada(s) com sucesso.');
} catch (Throwable $e) {
    $conexao->rollback();
    voltar_importacao('Importação cancelada: ' . $e->getMessage());
}
