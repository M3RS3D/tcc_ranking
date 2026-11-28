<?php
// Teste automatico ponta a ponta (HTTP real). Uso:
//   1) php dev/setup_db.php              (banco de teste com seed e simulacao)
//   2) php -S 127.0.0.1:8080             (na pasta do projeto)  -- ou use o Apache do XAMPP
//   3) php tests/smoke_test.php [http://127.0.0.1:8080]
// Aviso: cria usuarios "teste_*" no banco configurado. Use so em banco de teste.
if (PHP_SAPI !== 'cli') exit("Execute pelo terminal.\n");
$base = rtrim($argv[1] ?? 'http://127.0.0.1:8080', '/');
$falhas = 0; $total = 0;
function checa($nome, $cond, $detalhe = '') { global $falhas, $total; $total++; if (!$cond) $falhas++; echo ($cond ? "  [OK]    " : "  [FALHA] ") . $nome . (!$cond && $detalhe !== '' ? "  -> $detalhe" : '') . "\n"; }
class Cli {
    public $jar; function __construct() { $this->jar = tempnam(sys_get_temp_dir(), 'jar'); }
    function req($url, $post = null, $opts = []) {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_COOKIEJAR => $this->jar] + $opts);
        if ($post !== null) { curl_setopt($c, CURLOPT_POST, true); curl_setopt($c, CURLOPT_POSTFIELDS, is_array($post) ? http_build_query($post) : $post); }
        $r = curl_exec($c); $h = curl_getinfo($c, CURLINFO_HEADER_SIZE); $code = curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c);
        $head = substr($r, 0, $h); preg_match('/^Location:\s*(.*)$/mi', $head, $m);
        return ['code' => $code, 'body' => substr($r, $h), 'loc' => trim($m[1] ?? '')];
    }
    function token($b) { return json_decode($this->req("$b/php/gerar_csrf_token_publico.php")['body'], true)['token']; }
    function json($b, $p) { return json_decode($this->req("$b$p")['body'], true); }
}
function login($b, $id, $senha, $tipo) { $c = new Cli; $r = $c->req("$b/php/login.php", ['csrf_token' => $c->token($b), 'identificador' => $id, 'senha' => $senha, 'tipo' => $tipo]); return [$c, $r]; }

$sufixo = substr(str_pad((string) mt_rand(), 9, '7'), 0, 9);
$ra = '0000' . $sufixo . '1sp'; $email = "teste_$sufixo@x.com"; $senha = 'SenhaForte#2026';
$emailProf = "prof_$sufixo@x.com";
$config = require __DIR__ . '/../php/config.php';
$codigo = (string) ($config['codigo_professor'] ?? '');
if ($codigo === '') {
    fwrite(STDERR, "Defina codigo_professor em php/config.php para testar o cadastro de professores.\n");
    exit(2);
}
$post = fn($cli, $caminho, $dados) => $cli->req("$base$caminho", json_encode($dados), [CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
$postJson = fn($cli, $caminho, $dados) => json_decode($post($cli, $caminho, $dados + ['csrf_token' => $cli->token($GLOBALS['base'])])['body'], true);
$codigoHttp = fn($cli, $caminho, $dados) => $post($cli, $caminho, $dados + ['csrf_token' => $cli->token($GLOBALS['base'])])['code'];

echo "== Cadastro de aluno\n";
$a = new Cli;
$r = $a->req("$base/php/cadastro.php", ['nome' => 'Teste Auto', 'email' => $email, 'ra' => $ra, 'senha' => $senha, 'confirmar_senha' => $senha, 'turma_id' => 1]);
checa('cadastro sem CSRF e recusado', str_contains($r['loc'], 'csrf_invalido'), $r['loc']);
$t = $a->token($base);
$r = $a->req("$base/php/cadastro.php", ['csrf_token' => $t, 'nome' => 'Teste Auto', 'email' => $email, 'ra' => $ra, 'senha' => 'fraca', 'confirmar_senha' => 'fraca', 'turma_id' => 1]);
checa('senha fraca e recusada', str_contains($r['loc'], 'senha_fraca'), $r['loc']);
$r = $a->req("$base/php/cadastro.php", ['csrf_token' => $t, 'tipo' => 'aluno', 'nome' => 'Teste Auto', 'email' => $email, 'ra' => $ra, 'senha' => $senha, 'confirmar_senha' => $senha, 'turma_id' => 1]);
checa('cadastro de aluno leva ao dashboard', str_contains($r['loc'], 'dashboard.html'), $r['loc'] . ' ' . substr($r['body'], 0, 100));
$r = $a->req("$base/php/cadastro.php", ['csrf_token' => $t, 'email' => $email, 'ra' => $ra, 'senha' => $senha, 'confirmar_senha' => $senha, 'turma_id' => 1]);
checa('cadastro duplicado e recusado', str_contains($r['loc'], 'email_existe'), $r['loc']);
$r = $a->req("$base/php/cadastro.php", ['csrf_token' => $t, 'email' => 'x' . $email, 'ra' => '0000' . substr($sufixo, 1) . '2sp', 'senha' => $senha, 'confirmar_senha' => $senha, 'turma_id' => 999]);
checa('turma inexistente e recusada', !str_contains($r['loc'], 'dashboard'), $r['loc']);

echo "== Cadastro de professor (materia + salas)\n";
$p0 = new Cli; $tp = $p0->token($base);
$prof = ['csrf_token' => $tp, 'tipo' => 'professor', 'nome' => 'Prof Teste', 'email' => $emailProf, 'senha' => $senha, 'confirmar_senha' => $senha, 'materia_id' => 1, 'turmas_ids' => [1, 2]];
$r = $p0->req("$base/php/cadastro.php", ['codigo_professor' => 'errado'] + $prof);
checa('codigo de professor errado e recusado', str_contains($r['loc'], 'codigo_invalido'), $r['loc']);
$r = $p0->req("$base/php/cadastro.php", ['codigo_professor' => $codigo, 'turmas_ids' => []] + $prof);
checa('professor sem sala e recusado', str_contains($r['loc'], 'campos_professor'), $r['loc']);
$r = $p0->req("$base/php/cadastro.php", ['codigo_professor' => $codigo] + $prof);
checa('cadastro de professor leva ao dashboard', str_contains($r['loc'], 'dashboard.html'), $r['loc']);
$sp = $p0->json($base, '/php/session_status.php');
checa('avatar inicial do professor ja fica no banco', ($sp['usuario']['avatar']['sexo'] ?? '') === 'feminino' && ($sp['usuario']['avatar']['cor_olhos'] ?? '') === '#3974a8');
checa('professor novo tem 2 salas e a materia escolhida', ($sp['usuario']['tipo'] ?? '') === 'professor' && ($sp['usuario']['turmas'] ?? []) === ['1º ano A', '1º ano B'] && ($sp['usuario']['materias'] ?? []) === ['Matemática'], json_encode($sp['usuario'] ?? null, JSON_UNESCAPED_UNICODE));
[$pc, $r] = login($base, $emailProf, $senha, 'professor');
checa('professor novo consegue entrar depois', str_contains($r['loc'], 'dashboard.html'), $r['loc']);
$professorHistorico = login($base, 'laura.martins@escola.local', 'Professor#12345', 'professor')[0];

echo "== Login\n";
[$c, $r] = login($base, $email, 'errada', 'aluno'); checa('senha errada falha', str_contains($r['loc'], 'erro=login'));
[$c, $r] = login($base, $email, $senha, 'professor'); checa('aluno nao entra pela aba professor', str_contains($r['loc'], 'erro=login'));
[$c, $r] = login($base, strtoupper($ra), $senha, 'aluno'); checa('login por RA (maiusculo) funciona', str_contains($r['loc'], 'dashboard.html'), $r['loc']);
$s = $c->json($base, '/php/session_status.php');
checa('avatar inicial do aluno ja fica no banco', ($s['usuario']['avatar']['sexo'] ?? '') === 'feminino' && ($s['usuario']['avatar']['cor_olhos'] ?? '') === '#3974a8');
checa('session_status informa a turma do aluno', ($s['usuario']['turmas'] ?? []) === ['1º ano A'], json_encode($s['usuario']['turmas'] ?? null, JSON_UNESCAPED_UNICODE));

echo "== Ranking\n";
$rk = $c->json($base, '/php/ranking.php');
$nomes = array_column($rk['ranking'] ?? [], 'aluno');
checa('ranking Geral sem alunos duplicados', count($nomes) > 0 && count($nomes) === count(array_unique($nomes)), count($nomes) . ' linhas');
$p = array_column($rk['ranking'] ?? [], 'pontos'); $ord = $p; rsort($ord);
checa('ranking ordenado por pontos', $p === $ord);
checa('so aparecem colegas da propria turma (4 da simulacao + voce)', count($nomes) === 5, (string) count($nomes));
$rm = $c->json($base, '/php/ranking.php?materia=' . urlencode('Matemática'));
checa('filtro por materia funciona', !empty($rm['ranking']) && $rm['ranking'][0]['materia'] === 'Matemática');
checa('ranking exige login', (new Cli)->req("$base/php/ranking.php")['code'] === 401);

echo "== Avatar\n";
$av = ['sexo' => 'masculino', 'cabelo' => 'curto', 'acessorio' => 'coroa', 'roupa' => 'uniforme', 'cor_pele' => '#d99b72', 'cor_olhos' => '#3974a8', 'cor_roupa' => '#f1c40f', 'cor_roupa_secundaria' => '#315c9b', 'cor_cabelo' => '#6b4423'];
checa('avatar sem CSRF e recusado', $post($c, '/php/avatar.php', $av)['code'] === 403);
checa('avatar salva', $codigoHttp($c, '/php/avatar.php', $av) === 200);
checa('avatar com cor invalida e recusado', $codigoHttp($c, '/php/avatar.php', ['cor_cabelo' => 'red'] + $av) === 422);
checa('professor salva o proprio avatar', $codigoHttp($pc, '/php/avatar.php', $av) === 200);

echo "== Permissoes e ranking\n";
checa('professor acessa suas aulas', $pc->req("$base/php/professor_aulas.php")['code'] === 200);
checa('API de media exige perfil de professor', $c->req("$base/php/professor_alunos.php?turma_id=1&materia_id=2")['code'] === 403);
checa('aluno pode listar suas atividades', $c->req("$base/php/atividades_aluno.php")['code'] === 200);
checa('professor nao pode listar atividades de aluno', $pc->req("$base/php/atividades_aluno.php")['code'] === 403);
foreach (['importar_notas.php', 'importar_planilha.php', 'professores.php', 'professor_atividades.php', 'professor_relatorio.php', 'professor_excluir_atividade.php'] as $f) checa("$f nao existe mais", $pc->req("$base/php/$f")['code'] === 404);
$md = $professorHistorico->json($base, '/php/professor_alunos.php?turma_id=1&materia_id=2');
checa('professor consulta medias da materia e sala', isset($md['alunos'], $md['media_turma']));
checa('professor nao ve media de materia/sala que nao leciona', $professorHistorico->req("$base/php/professor_alunos.php?turma_id=5&materia_id=1")['code'] === 403);
$rkp = $professorHistorico->json($base, '/php/ranking.php'); $np = array_column($rkp['ranking'] ?? [], 'aluno');
checa('ranking do professor sem duplicados', count($np) > 0 && count($np) === count(array_unique($np)));
$d = $c->json($base, '/php/desempenho.php');
checa('desempenho mantem dados por materia, sala e escola', isset($d['meu'], $d['sala'], $d['escola']));
echo "== Recuperacao de senha\n";
$logArq = __DIR__ . '/../php/emails_dev.log'; @unlink($logArq);
$x = new Cli; $r = $x->req("$base/php/solicitar_reset.php", ['csrf_token' => $x->token($base), 'identificador' => $email]);
checa('pedido de reset responde sucesso', str_contains($r['loc'], 'sucesso=reset'), $r['loc']);
$r2 = $x->req("$base/php/solicitar_reset.php", ['csrf_token' => $x->token($base), 'identificador' => 'naoexiste@x.com']);
checa('resposta igual para conta inexistente', $r['loc'] === $r2['loc']);
$log = @file_get_contents($logArq);
if ($log === false) { echo "  [PULADO] php/emails_dev.log nao encontrado (config 'email_dev' esta false ou o servidor roda em outra pasta)\n"; }
else {
    preg_match('/token=([a-f0-9]+)/', $log, $m); $tok = $m[1] ?? ''; $nova = 'NovaSenha#2026ab';
    checa('link de reset gravado no log de dev', $tok !== '');
    $r = $x->req("$base/php/redefinir_senha.php", ['csrf_token' => $x->token($base), 'token' => $tok, 'senha' => $nova, 'confirmar_senha' => $nova]);
    checa('token valido redefine a senha', str_contains($r['loc'], 'senha_redefinida'), $r['loc']);
    $r = $x->req("$base/php/redefinir_senha.php", ['csrf_token' => $x->token($base), 'token' => $tok, 'senha' => $nova, 'confirmar_senha' => $nova]);
    checa('token nao pode ser reutilizado', str_contains($r['loc'], 'token_invalido'), $r['loc']);
    [$c2, $r] = login($base, $email, $nova, 'aluno'); checa('login com a nova senha', str_contains($r['loc'], 'dashboard.html'), $r['loc']);
}

echo "\n$total verificacoes, $falhas falha(s).\n";
exit($falhas ? 1 : 0);
