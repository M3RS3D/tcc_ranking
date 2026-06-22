<?php
// Este arquivo faz o cadastro de novos usuarios.
// Ele deve ser chamado por um formulario HTML usando method="POST".

// Cadastro nao precisa obrigatoriamente iniciar uma sessao,
// mas iniciar aqui permite logar o usuario automaticamente apos cadastrar.
session_start();

// Bloqueia acesso direto pelo navegador.
// O cadastro deve acontecer somente quando o formulario enviar dados via POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.html');
    exit;
}

// Valida o email recebido.
// Se o email for invalido, $email recebe false.
$email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);

// RA do aluno. Por enquanto ele e opcional para nao quebrar formularios antigos.
// Quando existir uma tela de cadastro completa, voce pode tornar esse campo obrigatorio.
$ra = trim($_POST['ra'] ?? '');

// Recebe a senha e a confirmacao de senha.
// A confirmacao e opcional aqui: se o formulario nao tiver esse campo,
// o cadastro ainda funciona usando apenas email e senha.
$senha = $_POST['senha'] ?? '';
$confirmarSenha = $_POST['confirmar_senha'] ?? $senha;

// Remove espacos desnecessarios no comeco/fim da senha para validar campo vazio.
$senha = trim($senha);
$confirmarSenha = trim($confirmarSenha);

// Verifica se os campos principais foram preenchidos corretamente.
if (!$email || $senha === '') {
    header('Location: ../index.html?erro=campos_cadastro');
    exit;
}

// Evita cadastrar senhas muito pequenas.
// Isso melhora um pouco a seguranca dos usuarios.
if (strlen($senha) < 6) {
    header('Location: ../index.html?erro=senha_curta');
    exit;
}

// Se existir campo de confirmacao, as duas senhas precisam ser iguais.
if ($senha !== $confirmarSenha) {
    header('Location: ../index.html?erro=senhas_diferentes');
    exit;
}

// Importa a conexao com o banco de dados.
require_once 'conexao.php';

// Primeiro verificamos se ja existe um usuario cadastrado com esse email ou RA.
// O LIMIT 1 evita procurar mais registros depois que encontrar o primeiro.
$sqlVerificar = 'SELECT id FROM usuarios WHERE email = ? OR (ra IS NOT NULL AND ra = ?) LIMIT 1';
$stmtVerificar = $conexao->prepare($sqlVerificar);

// Se a consulta nao puder ser preparada, interrompe o cadastro.
if (!$stmtVerificar) {
    die('Erro ao preparar a verificacao de email.');
}

// O "ss" informa que os dois parametros enviados sao strings.
$stmtVerificar->bind_param('ss', $email, $ra);
$stmtVerificar->execute();
$resultado = $stmtVerificar->get_result();

// Se encontrou algum usuario, esse email ja esta em uso.
if ($resultado->num_rows > 0) {
    header('Location: ../index.html?erro=email_existe');
    exit;
}

// Gera um hash seguro da senha.
// Nunca salve a senha original no banco.
$senhaHash = password_hash($senha, PASSWORD_DEFAULT);

// Insere o novo usuario na tabela usuarios.
// A tabela precisa ter pelo menos as colunas: id, email, ra e senha.
$sqlCadastrar = 'INSERT INTO usuarios (email, ra, senha) VALUES (?, ?, ?)';
$stmtCadastrar = $conexao->prepare($sqlCadastrar);

if (!$stmtCadastrar) {
    die('Erro ao preparar o cadastro.');
}

// Liga email, RA e hash da senha aos tres ? do INSERT.
$raParaSalvar = $ra === '' ? null : $ra;
$stmtCadastrar->bind_param('sss', $email, $raParaSalvar, $senhaHash);

// Se o cadastro der certo, podemos iniciar a sessao do usuario automaticamente.
if ($stmtCadastrar->execute()) {
    session_regenerate_id(true);

    $_SESSION['usuario_id'] = $conexao->insert_id;
    $_SESSION['usuario_email'] = $email;

    header('Location: ../index2.php');
    exit;
}

// Se algo inesperado acontecer no INSERT, volta para a tela inicial com erro.
header('Location: ../index.html?erro=cadastro');
exit;
?>
