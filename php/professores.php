<?php
require_once 'autorizacao.php';
exigir_professor();

$token = token_csrf();
$mensagem = $_SESSION['importacao_mensagem'] ?? '';
unset($_SESSION['importacao_mensagem']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Área do professor - LongTASK</title>
    <link rel="stylesheet" href="../css/style2.css">
</head>
<body>
    <div class="container">
        <nav class="topbar" aria-label="Menu principal">
            <a href="../pages/dashboard.html" class="brand"><span class="long">Long</span><span class="task">TASK</span></a>
            <a href="logout.php" class="logout-btn">Sair</a>
        </nav>
        <header class="hero"><h1>Área do professor</h1><p>Importe as notas das turmas sob sua responsabilidade.</p></header>
        <section class="ranking-panel import-panel">
            <?php if ($mensagem !== ''): ?><p class="import-feedback"><?php echo escapar_html($mensagem); ?></p><?php endif; ?>
            <h2>Enviar planilha CSV</h2>
            <p>Use CSV UTF-8, separado por <strong>;</strong> ou <strong>,</strong>, com o cabeçalho: <code>ra,materia,atividade,pontos,pontos_maximos,turma,data_entrega</code>.</p>
            <p>Campos obrigatórios: RA, matéria, atividade, pontos e turma. A data deve ser AAAA-MM-DD. Reenvios atualizam a nota da mesma atividade.</p>
            <form action="importar_notas.php" method="POST" enctype="multipart/form-data" class="import-form">
                <input type="hidden" name="csrf_token" value="<?php echo escapar_html($token); ?>">
                <label class="subject-filter"><span>Arquivo CSV (máximo 2 MB)</span><input type="file" name="planilha" accept=".csv,text/csv" required></label>
                <button class="logout-btn" type="submit">Importar notas</button>
            </form>
        </section>
    </div>
</body>
</html>
