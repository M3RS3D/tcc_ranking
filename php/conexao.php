<?php
// Este arquivo centraliza a conexao com o banco de dados.
// Sempre que outro arquivo PHP precisar acessar o MySQL, ele pode usar:
// require_once 'conexao.php';

// As credenciais ficam em config.php, que nao deve ir para o GitHub.
// Para criar esse arquivo, copie php/config.example.php e renomeie para config.php.
$config = require __DIR__ . '/config.php';

// Dados de acesso ao banco local.
$host = $config['host'];
$usuario = $config['usuario'];
$senha = $config['senha'];
$banco = $config['banco'];
$porta = (int) ($config['porta'] ?? 3306);

mysqli_report(MYSQLI_REPORT_OFF);

// Cria a conexao usando a extensao mysqli.
$conexao = @new mysqli($host, $usuario, $senha, $banco, $porta);

// Se a conexao falhar, o sistema para aqui.
// Isso evita que o restante do codigo tente consultar um banco indisponivel.
if ($conexao->connect_error) {
    http_response_code(500);
    error_log('Falha na conexao com MySQL: ' . $conexao->connect_error);
    die('Erro ao conectar com o banco de dados.');
}

// Define o charset para aceitar acentos, cedilha e caracteres especiais.
$conexao->set_charset('utf8mb4');
?>
