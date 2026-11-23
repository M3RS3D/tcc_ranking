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
    // O dígito verificador aceita 0-9 ou X; o sufixo é sempre SP.
    return preg_match('/^0000[0-9]{9}[0-9x]sp$/i', normalizar_ra($ra)) === 1;
}

function senha_forte($senha)
{
    return strlen($senha) >= 12
        && preg_match('/[A-Z]/', $senha)
        && preg_match('/[0-9]/', $senha)
        && preg_match('/[^A-Za-z0-9]/', $senha);
}

function senha_aluno_valida($senha, $ra)
{
    return senha_forte($senha) || (ra_valido($ra) && strcasecmp($senha, $ra) === 0);
}

function erro_redirect($destino, $erro)
{
    header('Location: ' . $destino . '?erro=' . urlencode($erro));
    exit;
}
