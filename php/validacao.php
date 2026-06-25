<?php
function email_valido($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function normalizar_ra($ra)
{
    return strtolower(trim($ra));
}

function ra_valido($ra)
{
    return preg_match('/^0000[0-9]{9}[a-z0-9]sp$/i', normalizar_ra($ra)) === 1;
}

function senha_forte($senha)
{
    return strlen($senha) >= 12
        && preg_match('/[A-Z]/', $senha)
        && preg_match('/[0-9]/', $senha)
        && preg_match('/[^A-Za-z0-9]/', $senha);
}

function erro_redirect($destino, $erro)
{
    header('Location: ' . $destino . '?erro=' . urlencode($erro));
    exit;
}
