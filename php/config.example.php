<?php
// Copie este arquivo, renomeie a copia para config.php
// e preencha com os dados reais do seu MySQL local.
//
// O arquivo config.php esta no .gitignore para nao expor senhas no GitHub.

return [
    'host' => '127.0.0.1',
    'porta' => 3306,            // opcional (padrao 3306)
    'usuario' => 'root',
    'senha' => '',              // XAMPP usa senha vazia por padrao
    'banco' => 'tcc_ranking',

    // Recuperacao de senha. true = nao envia e-mail: grava o link em
    // php/emails_dev.log (so para desenvolvimento). Em producao use false
    // e configure o envio de e-mail do servidor (funcao mail() do PHP).
    'email_dev' => true,
    // Codigo que novos PROFESSORES precisam digitar no cadastro (evita que qualquer
    // pessoa vire professor). TROQUE antes de usar de verdade e informe so aos professores.
    // Vazio = cadastro de professor desativado.
    'codigo_professor' => 'PROF2026',

    'email_remetente' => 'nao-responder@escola.local',
];
