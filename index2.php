<?php
// A pagina index2.php e uma area protegida.
// Por isso, ela precisa iniciar a sessao antes de verificar o login.
session_start();

// Se nao existir usuario_id na sessao, significa que o usuario nao fez login.
// Nesse caso, ele e redirecionado para a tela inicial.
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.html?erro=restrito');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>LongTASK</title>

    <link rel="stylesheet" href="css/style2.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>
                <span class="long">Long</span><span class="task">TASK</span>
            </h1>

            <p>
                Sistema de gerenciamento e ranking de atividades escolares.
            </p>
        </header>

        <div class="cards">
            <div class="card">
                <h2>Ranking</h2>
                <p>Visualize a pontuacao dos alunos.</p>
            </div>

            <div class="card">
                <h2>Atividades</h2>
                <p>Consulte tarefas pendentes e concluidas.</p>
            </div>

            <div class="card">
                <h2>Desempenho</h2>
                <p>Acompanhe seu progresso escolar.</p>
            </div>
        </div>

        <button class="btn">
            Acessar Sistema
        </button>
    </div>
</body>
</html>
