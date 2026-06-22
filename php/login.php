<?php
// Inicia a sessao para que o PHP possa salvar dados do usuario logado.
session_start();

// Este arquivo deve receber apenas requisicoes POST vindas do formulario.
// Se alguem tentar abrir login.php direto pelo navegador, volta para a tela inicial.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.html');
    exit;
}

// Valida o email recebido pelo formulario.
// Se o formato nao for um email valido, $email recebe false.
$email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);

// Pega a senha enviada. O operador ?? evita erro caso o campo nao exista.
$senha = $_POST['senha'] ?? '';

// Bloqueia tentativa de login com email invalido ou senha vazia.
if (!$email || trim($senha) === '') {
    header('Location: ../index.html?erro=campos');
    exit;
}

// Importa a conexao com o banco criada em conexao.php.
require_once 'conexao.php';

// Busca o usuario pelo email.
// O ? e preenchido depois com bind_param, evitando SQL Injection.
$sql = 'SELECT id, email, senha FROM usuarios WHERE email = ? LIMIT 1';
$stmt = $conexao->prepare($sql);

// Se a preparacao da consulta falhar, interrompe o login.
if (!$stmt) {
    die('Erro ao preparar o login.');
}

// Liga o valor de $email ao ? da consulta.
// O "s" significa que o parametro e uma string.
$stmt->bind_param('s', $email);

// Executa a consulta e pega o primeiro usuario encontrado.
$stmt->execute();
$resultado = $stmt->get_result();
$usuario = $resultado->fetch_assoc();

// Verifica duas coisas:
// 1. Se existe usuario com esse email.
// 2. Se a senha digitada bate com o hash salvo no banco.
if ($usuario && password_verify($senha, $usuario['senha'])) {
    // Troca o ID da sessao apos o login para reduzir risco de session fixation.
    session_regenerate_id(true);

    // Guarda apenas dados necessarios na sessao.
    // Nunca salve a senha do usuario na sessao.
    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['usuario_email'] = $usuario['email'];

    // Login correto: envia o usuario para a area protegida.
    header('Location: ../index2.php');
    exit;
}

// Se email nao existir ou senha estiver errada, volta para o login com erro.
header('Location: ../index.html?erro=login');
exit;
?>
