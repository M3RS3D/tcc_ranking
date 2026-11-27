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
    $quantidadeCaracteres = preg_match_all('/./us', $senha);

    return $quantidadeCaracteres >= 12
        && preg_match('/\p{Lu}/u', $senha)
        && preg_match('/\p{Ll}/u', $senha)
        && preg_match('/\p{N}/u', $senha)
        && preg_match('/[\p{P}\p{S}]/u', $senha);
}

function erro_redirect($destino, $erro)
{
    header('Location: ' . $destino . '?erro=' . urlencode($erro));
    exit;
}
