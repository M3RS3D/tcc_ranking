<?php
session_start();

if (!isset($_SESSION['usuario_id']) || ($_SESSION['usuario_tipo'] ?? 'aluno') !== 'professor') {
    header('Location: ../pages/login.html?erro=restrito');
    exit;
}

require_once 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['planilha']) || trim($_POST['csrf_token'] ?? '') === '') {
    header('Location: ../pages/upload-planilha.html');
    exit;
}
$csrfToken = trim($_POST['csrf_token'] ?? '');
if (empty($csrfToken) || empty($_SESSION['csrf_token']) || $csrfToken !== $_SESSION['csrf_token']) {
    header('Location: ../pages/upload-planilha.html?erro=csrf_invalido');
    exit;
}
$arquivo = $_FILES['planilha'];
if ($arquivo['error'] !== UPLOAD_ERR_OK) {
    header('Location: ../pages/upload-planilha.html?erro=upload');
    exit;
}

$extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
if ($extensao !== 'csv') {
    header('Location: ../pages/upload-planilha.html?erro=formatonao');
    exit;
}

$handle = fopen($arquivo['tmp_name'], 'r');
if (!$handle) {
    header('Location: ../pages/upload-planilha.html?erro=arquivo');
    exit;
}

$linha = fgetcsv($handle, 1000, ',');
if (!$linha) {
    fclose($handle);
    header('Location: ../pages/upload-planilha.html?erro=arquivo');
    exit;
}

$camposEsperados = ['ra', 'materia', 'titulo', 'pontos'];
$header = array_map('trim', array_map('mb_strtolower', $linha));
foreach ($camposEsperados as $campo) {
    if (!in_array($campo, $header, true)) {
        fclose($handle);
        header('Location: ../pages/upload-planilha.html?erro=cabecalho');
        exit;
    }
}

$indices = array_flip($header);
$linhasProcessadas = 0;
$erros = 0;

while (($dados = fgetcsv($handle, 1000, ',')) !== false) {
    $ra = trim($dados[$indices['ra']] ?? '');
    $materia = trim($dados[$indices['materia']] ?? '');
    $titulo = trim($dados[$indices['titulo']] ?? '');
    $pontos = trim($dados[$indices['pontos']] ?? '');

    if ($ra === '' || $materia === '' || $titulo === '' || $pontos === '') {
        $erros++;
        continue;
    }

    $stmtUsuario = $conexao->prepare('SELECT id FROM usuarios WHERE ra = ? LIMIT 1');
    $stmtUsuario->bind_param('s', $ra);
    $stmtUsuario->execute();
    $resultadoUsuario = $stmtUsuario->get_result();
    $usuario = $resultadoUsuario->fetch_assoc();
    if (!$usuario) {
        $erros++;
        continue;
    }

    $usuarioId = (int) $usuario['id'];
    $stmtAtividade = $conexao->prepare('SELECT id FROM atividades WHERE materia = ? AND titulo = ? LIMIT 1');
    $stmtAtividade->bind_param('ss', $materia, $titulo);
    $stmtAtividade->execute();
    $resultadoAtividade = $stmtAtividade->get_result();
    $atividade = $resultadoAtividade->fetch_assoc();

    if (!$atividade) {
        $stmtInsertAtividade = $conexao->prepare('INSERT INTO atividades (materia, titulo, pontos_maximos) VALUES (?, ?, ?);');
        $pontosMaximos = is_numeric($pontos) ? (int) $pontos : 0;
        $stmtInsertAtividade->bind_param('ssi', $materia, $titulo, $pontosMaximos);
        $stmtInsertAtividade->execute();
        $atividadeId = $conexao->insert_id;
    } else {
        $atividadeId = (int) $atividade['id'];
    }

    $pontosInt = is_numeric($pontos) ? (int) $pontos : 0;
    $stmtUpsert = $conexao->prepare(
        'INSERT INTO pontuacoes (usuario_id, atividade_id, pontos) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE pontos = VALUES(pontos)'
    );
    $stmtUpsert->bind_param('iii', $usuarioId, $atividadeId, $pontosInt);
    $stmtUpsert->execute();
    $linhasProcessadas++;
}

fclose($handle);

header('Location: ../pages/dashboard.html?sucesso=upload');
exit;
