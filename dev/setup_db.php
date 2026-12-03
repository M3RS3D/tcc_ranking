<?php
// Prepara dados de teste sem apagar um banco existente.
// Nao precisa do cliente "mysql": usa o PHP. Uso (na pasta do projeto):
//   php dev/setup_db.php                 -> completa o banco com dados de teste
//   php dev/setup_db.php --vazio         -> cria somente a estrutura se necessario
//   php dev/setup_db.php --recriar       -> apaga e recria tudo (incluindo logins)
if (PHP_SAPI !== 'cli') { exit("Execute pelo terminal.\n"); }
mysqli_report(MYSQLI_REPORT_OFF);
$raiz = dirname(__DIR__);
$cfgArq = $raiz . '/php/config.php';
if (!file_exists($cfgArq)) { exit("Crie php/config.php a partir de php/config.example.php primeiro.\n"); }
$cfg = require $cfgArq;
$m = @new mysqli($cfg['host'], $cfg['usuario'], $cfg['senha'], '', (int) ($cfg['porta'] ?? 3306));
if ($m->connect_error) { exit("Nao consegui conectar ao MySQL: {$m->connect_error}\nO MySQL/MariaDB esta ligado? (XAMPP: botao Start em MySQL)\n"); }
$recriar = in_array('--recriar', $argv, true);
$vazio = in_array('--vazio', $argv, true);
$dbNome = $m->real_escape_string($cfg['banco']);
$existe = $m->query("SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = '$dbNome'")->num_rows > 0;
$arquivos = [];
if ($recriar || !$existe) {
    $arquivos[] = 'mysql/banco_de_dados.sql';
    if (!$vazio) { $arquivos[] = 'mysql/seed_data.sql'; }
} else {
    echo "Banco existente detectado: preservando usuarios e dados.\n";
}
$erros = 0;
foreach ($arquivos as $arq) {
    echo "Importando $arq ...\n";
    $sql = preg_replace('/^--.*$/m', '', file_get_contents("$raiz/$arq"));
    foreach (preg_split('/;[ \t]*\r?\n/', $sql . "\n") as $cmd) {
        $cmd = trim($cmd, " \t\r\n;");
        if ($cmd === '') continue;
        if (!$m->query($cmd)) { $erros++; echo "  ERRO: {$m->error}\n    em: " . substr(preg_replace('/\s+/', ' ', $cmd), 0, 80) . "\n"; }
    }
}
$m->select_db($cfg['banco']);
$m->set_charset('utf8mb4');
if (!$vazio && !$erros) {
    require __DIR__ . '/simular.php';
    $r = simular_dados($m);
    echo "Simulacao: {$r['atividades']} atividades, {$r['questoes']} questoes, {$r['entregas']} entregas de alunos.\n";
}
foreach (['usuarios', 'turmas', 'materias', 'aulas', 'atividades', 'questoes', 'entregas', 'pontuacoes', 'notas'] as $t) {
    $r = $m->query("SELECT COUNT(*) c FROM $t");
    echo str_pad($t, 22) . ($r ? $r->fetch_assoc()['c'] : 'AUSENTE!') . "\n";
}
echo $erros ? "\nConcluido COM $erros erro(s).\n" : "\nBanco pronto.\n";
exit($erros ? 1 : 0);
