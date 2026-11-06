<?php
// Cria o banco de TESTE a partir de mysql/banco_de_dados.sql (+ seed_data.sql).
// Nao precisa do cliente "mysql": usa o PHP. Uso (na pasta do projeto):
//   php dev/setup_db.php          -> estrutura + dados de teste
//   php dev/setup_db.php --vazio  -> so a estrutura
// ATENCAO: apaga e recria o banco configurado em php/config.php.
if (PHP_SAPI !== 'cli') { exit("Execute pelo terminal.\n"); }
mysqli_report(MYSQLI_REPORT_OFF);
$raiz = dirname(__DIR__);
$cfgArq = $raiz . '/php/config.php';
if (!file_exists($cfgArq)) { exit("Crie php/config.php a partir de php/config.example.php primeiro.\n"); }
$cfg = require $cfgArq;
$m = @new mysqli($cfg['host'], $cfg['usuario'], $cfg['senha'], '', (int) ($cfg['porta'] ?? 3306));
if ($m->connect_error) { exit("Nao consegui conectar ao MySQL: {$m->connect_error}\nO MySQL/MariaDB esta ligado? (XAMPP: botao Start em MySQL)\n"); }
$arquivos = ['mysql/banco_de_dados.sql'];
if (!in_array('--vazio', $argv, true)) { $arquivos[] = 'mysql/seed_data.sql'; }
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
if (!in_array('--vazio', $argv, true) && !$erros) {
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
