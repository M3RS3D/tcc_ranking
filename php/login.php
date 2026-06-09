<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.html');
    exit;
}

$email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
$senha = $_POST['senha'] ?? '';

if (!$email || trim($senha) === '') {
    header('Location: ../index.html?erro=campos');
    exit;
}

require_once 'conexao.php';

$sql = 'SELECT id, email, senha FROM usuarios WHERE email = ? LIMIT 1';
$stmt = $conexao->prepare($sql);

if (!$stmt) {
    die('Erro ao preparar o login.');
}

$stmt->bind_param('s', $email);
$stmt->execute();
$resultado = $stmt->get_result();
$usuario = $resultado->fetch_assoc();

if ($usuario && password_verify($senha, $usuario['senha'])) {
    session_regenerate_id(true);

    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['usuario_email'] = $usuario['email'];

    header('Location: ../index2.php');
    exit;
}

header('Location: ../index.html?erro=login');
exit;
?>
