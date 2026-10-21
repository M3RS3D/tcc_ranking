<?php
// Encerra a sessao do usuario e volta para a tela de escolha de acesso (aluno/professor).
require_once 'autorizacao.php';
iniciar_sessao_segura();

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

header('Location: ../pages/acesso.html');
exit;
