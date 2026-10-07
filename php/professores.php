<?php
require_once 'autorizacao.php';
exigir_professor();

$token = token_csrf();
$mensagem = $_SESSION['importacao_mensagem'] ?? '';
unset($_SESSION['importacao_mensagem']);
require_once 'conexao.php';
$professorId = (int) $_SESSION['usuario_id'];
$stmtAlunos = $conexao->prepare("SELECT u.nome, u.ra, u.avatar, COALESCE(SUM(p.pontos),0) AS pontos FROM professores_turmas pt JOIN usuarios_turmas ut ON ut.turma_id=pt.turma_id JOIN usuarios u ON u.id=ut.usuario_id AND u.tipo='aluno' LEFT JOIN atividades a ON a.turma_id=pt.turma_id LEFT JOIN pontuacoes p ON p.usuario_id=u.id AND p.atividade_id=a.id WHERE pt.professor_id=? GROUP BY u.id ORDER BY pontos DESC, u.nome");
$stmtAlunos->bind_param('i', $professorId);
$stmtAlunos->execute();
$alunos = $stmtAlunos->get_result();
$stmtArquivos = $conexao->prepare('SELECT nome_arquivo, linhas_importadas, enviado_em FROM arquivos_planilhas WHERE professor_id=? ORDER BY enviado_em DESC LIMIT 10');
$stmtArquivos->bind_param('i', $professorId);
$stmtArquivos->execute();
$arquivos = $stmtArquivos->get_result();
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
            <h2>Enviar planilha CSV exportada do Excel</h2>
            <p>Use CSV UTF-8, separado por <strong>;</strong> ou <strong>,</strong>, com o cabeçalho: <code>ra,materia,atividade,pontos,pontos_maximos,turma,data_entrega</code>.</p>
            <p>Campos obrigatórios: RA, matéria, atividade, pontos e turma. A data deve ser AAAA-MM-DD. Reenvios atualizam a nota da mesma atividade.</p>
            <form action="importar_notas.php" method="POST" enctype="multipart/form-data" class="import-form">
                <input type="hidden" name="csrf_token" value="<?php echo escapar_html($token); ?>">
                <label class="subject-filter"><span>Arquivo CSV (máximo 2 MB)</span><input type="file" name="planilha" accept=".csv,text/csv" required></label>
                <button class="logout-btn" type="submit">Importar notas</button>
            </form>
        </section>
        <section class="ranking-panel"><h2>Pontuação dos alunos</h2><div class="table-wrap"><table><thead><tr><th>Aluno</th><th>Pontos</th></tr></thead><tbody>
        <?php while ($aluno = $alunos->fetch_assoc()): $avatar = json_decode($aluno['avatar'] ?? '', true) ?: []; $acc = ['óculos'=>'🕶️','boné'=>'🧢','coroa'=>'👑']; $roupa = ['camiseta'=>'👕','uniforme'=>'🎽','moletom'=>'🧥','fantasia'=>'🦸']; $avatarStyle = ''; foreach (['fundo'=>'background-color','cor_personagem'=>'color','cor_cabelo'=>'--hair','cor_acessorios'=>'--accessory','cor_roupa'=>'--clothes'] as $key=>$cssKey) { $color = $avatar[$key] ?? ''; if (preg_match('/^#[0-9a-f]{6}$/i', $color)) $avatarStyle .= $cssKey . ':' . $color . ';'; } ?>
        <tr><td><span class="avatar-mini" style="<?php echo escapar_html($avatarStyle); ?>" data-acessorio="<?php echo escapar_html($acc[$avatar['acessorio'] ?? ''] ?? ''); ?>" data-roupa="<?php echo escapar_html($roupa[$avatar['roupa'] ?? ''] ?? ''); ?>"><?php echo escapar_html($avatar['personagem'] ?? '🙂'); ?></span><?php echo escapar_html($aluno['nome'] ?: $aluno['ra']); ?></td><td><?php echo (int) $aluno['pontos']; ?></td></tr>
        <?php endwhile; ?></tbody></table></div></section>
        <section class="ranking-panel"><h2>Planilhas enviadas</h2><div class="table-wrap"><table><thead><tr><th>Arquivo</th><th>Notas</th><th>Data</th></tr></thead><tbody>
        <?php while ($arquivo = $arquivos->fetch_assoc()): ?><tr><td><?php echo escapar_html($arquivo['nome_arquivo']); ?></td><td><?php echo (int) $arquivo['linhas_importadas']; ?></td><td><?php echo escapar_html($arquivo['enviado_em']); ?></td></tr><?php endwhile; ?>
        </tbody></table></div></section>
    </div>
</body>
</html>
