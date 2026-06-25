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

$nomeUsuario = trim($_SESSION['usuario_nome'] ?? '');
$emailUsuario = trim($_SESSION['usuario_email'] ?? '');
$raUsuario = trim($_SESSION['usuario_ra'] ?? '');
$identificacao = $nomeUsuario !== '' ? $nomeUsuario : ($raUsuario !== '' ? 'RA ' . $raUsuario : $emailUsuario);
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
        <nav class="topbar" aria-label="Menu principal">
            <a href="index2.php" class="brand page-link">
                <span class="long">Long</span><span class="task">TASK</span>
            </a>

            <a href="php/logout.php" class="logout-btn page-link">Sair</a>
        </nav>

        <header class="hero">
            <p class="welcome">Bem-vindo<?php echo $identificacao !== '' ? ', ' . htmlspecialchars($identificacao) : ''; ?></p>
            <h1>
                Painel de acompanhamento
            </h1>

            <p>
                Sistema de gerenciamento e ranking de atividades escolares.
            </p>
        </header>

        <section class="summary-grid" aria-label="Resumo do desempenho">
            <article class="summary-card">
                <span class="metric">0</span>
                <strong>Atividades concluidas</strong>
                <p>Complete tarefas para atualizar seu progresso.</p>
            </article>

            <article class="summary-card">
                <span class="metric">0 pts</span>
                <strong>Pontuacao atual</strong>
                <p>Os pontos aparecem quando as atividades forem avaliadas.</p>
            </article>

            <article class="summary-card">
                <span class="metric">-</span>
                <strong>Posicao no ranking</strong>
                <p>Entre em uma turma para competir no ranking.</p>
            </article>
        </section>

        <div class="cards action-grid">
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

        <button class="btn" type="button">
            Acessar Sistema
        </button>
    </div>
    <script src="javascript/script.js"></script>
</body>
</html>
