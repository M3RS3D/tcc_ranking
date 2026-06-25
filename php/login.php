<?php
// Inicia a sessao para que o PHP possa salvar dados do usuario logado.
session_start();

// Este arquivo deve receber apenas requisicoes POST vindas do formulario.
// Se alguem tentar abrir login.php direto pelo navegador, volta para a tela inicial.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.html');
    exit;
}

// A tela mostra RA como forma principal de login.
// O back-end ainda aceita e-mail no mesmo campo como alternativa interna.
$identificador = trim($_POST['identificador'] ?? '');

// Pega a senha enviada. O operador ?? evita erro caso o campo nao exista.
$senha = $_POST['senha'] ?? '';

// Bloqueia tentativa de login com RA vazio ou senha vazia.
if ($identificador === '' || trim($senha) === '') {
    header('Location: ../index.html?erro=campos');
    exit;
}

// Importa a conexao com o banco criada em conexao.php.
require_once 'conexao.php';

// Busca o usuario pelo RA ou, como alternativa, pelo e-mail.
// Os ? sao preenchidos depois com bind_param, evitando SQL Injection.
$sql = 'SELECT id, nome, email, ra, senha FROM usuarios WHERE email = ? OR ra = ? LIMIT 1';
$stmt = $conexao->prepare($sql);

// Se a preparacao da consulta falhar, interrompe o login.
if (!$stmt) {
    die('Erro ao preparar o login.');
}

// Liga o mesmo identificador aos dois ? da consulta.
// O "ss" significa que os dois parametros sao strings.
$stmt->bind_param('ss', $identificador, $identificador);

// Executa a consulta e pega o primeiro usuario encontrado.
$stmt->execute();
$resultado = $stmt->get_result();
$usuario = $resultado->fetch_assoc();

// Verifica duas coisas:
// 1. Se existe usuario com esse RA ou e-mail.
// 2. Se a senha digitada bate com o hash salvo no banco.
if ($usuario && password_verify($senha, $usuario['senha'])) {
    // Troca o ID da sessao apos o login para reduzir risco de session fixation.
    session_regenerate_id(true);

    // Guarda apenas dados necessarios na sessao.
    // Nunca salve a senha do usuario na sessao.
    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['usuario_nome'] = $usuario['nome'];
    $_SESSION['usuario_email'] = $usuario['email'];
    $_SESSION['usuario_ra'] = $usuario['ra'];

    // Login correto: envia o usuario para a area protegida.
    header('Location: ../index2.php');
    exit;
}

// Se RA/e-mail nao existir ou senha estiver errada, volta para o login com erro.
header('Location: ../index.html?erro=login');
exit;
?>
