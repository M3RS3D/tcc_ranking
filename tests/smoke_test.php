<?php
// Teste automatico ponta a ponta (HTTP real). Uso:
//   1) php dev/setup_db.php              (banco de teste com seed)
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
        if ($post !== null) { curl_setopt($c, CURLOPT_POST, true); curl_setopt($c, CURLOPT_POSTFIELDS, $post); }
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

echo "== Cadastro\n";
$a = new Cli;
$r = $a->req("$base/php/cadastro.php", ['nome' => 'Teste Auto', 'email' => $email, 'ra' => $ra, 'senha' => $senha, 'confirmar_senha' => $senha, 'turma_id' => 1]);
checa('cadastro sem CSRF e recusado', str_contains($r['loc'], 'csrf_invalido'), $r['loc']);
$t = $a->token($base);
$r = $a->req("$base/php/cadastro.php", ['csrf_token' => $t, 'nome' => 'Teste Auto', 'email' => $email, 'ra' => $ra, 'senha' => 'fraca', 'confirmar_senha' => 'fraca', 'turma_id' => 1]);
checa('senha fraca e recusada', str_contains($r['loc'], 'senha_fraca'), $r['loc']);
$r = $a->req("$base/php/cadastro.php", ['csrf_token' => $t, 'nome' => 'Teste Auto', 'email' => $email, 'ra' => $ra, 'senha' => $senha, 'confirmar_senha' => $senha, 'turma_id' => 1]);
checa('cadastro valido leva ao dashboard', str_contains($r['loc'], 'dashboard.html'), $r['loc'] . ' ' . substr($r['body'], 0, 100));
$r = $a->req("$base/php/cadastro.php", ['csrf_token' => $t, 'email' => $email, 'ra' => $ra, 'senha' => $senha, 'confirmar_senha' => $senha, 'turma_id' => 1]);
checa('cadastro duplicado e recusado', str_contains($r['loc'], 'email_existe'), $r['loc']);

echo "== Login\n";
[$c, $r] = login($base, $email, 'errada', 'aluno'); checa('senha errada falha', str_contains($r['loc'], 'erro=login'));
[$c, $r] = login($base, $email, $senha, 'professor'); checa('aluno nao entra pela aba professor', str_contains($r['loc'], 'erro=login'));
[$c, $r] = login($base, strtoupper($ra), $senha, 'aluno'); checa('login por RA (maiusculo) funciona', str_contains($r['loc'], 'dashboard.html'), $r['loc']);
$s = $c->json($base, '/php/session_status.php'); checa('session_status autenticado', ($s['autenticado'] ?? false) === true && $s['usuario']['tipo'] === 'aluno');
checa('session_status informa a turma do aluno (3º ano A)', ($s['usuario']['turmas'] ?? []) === ['3º ano A'], json_encode($s['usuario']['turmas'] ?? null, JSON_UNESCAPED_UNICODE));

echo "== Ranking e desempenho\n";
$rk = $c->json($base, '/php/ranking.php');
$nomes = array_column($rk['ranking'] ?? [], 'aluno');
checa('ranking Geral sem alunos duplicados', count($nomes) > 0 && count($nomes) === count(array_unique($nomes)), count($nomes) . ' linhas, ' . count(array_unique($nomes)) . ' alunos');
$p = array_column($rk['ranking'] ?? [], 'pontos'); $ord = $p; rsort($ord);
checa('ranking ordenado por pontos', $p === $ord);
checa('seu usuario aparece no ranking', ($rk['posicao_usuario'] ?? null) !== null);
$rm = $c->json($base, '/php/ranking.php?materia=' . urlencode('Matemática'));
checa('filtro por materia funciona', !empty($rm['ranking']) && $rm['ranking'][0]['materia'] === 'Matemática');
checa('ranking exige login', (new Cli)->req("$base/php/ranking.php")['code'] === 401);
$d = $c->json($base, '/php/desempenho.php'); checa('desempenho retorna meu/sala/escola', isset($d['meu'], $d['sala'], $d['escola']));

echo "== Avatar\n";
$av = ['personagem' => '🐱', 'cabelo' => 'curto', 'acessorio' => 'coroa', 'roupa' => 'uniforme', 'fundo' => '#fff2bd', 'cor_personagem' => '#333333', 'cor_acessorios' => '#4285f4', 'cor_roupa' => '#f1c40f', 'cor_cabelo' => '#6b4423'];
$post = fn($cli, $dados) => $cli->req("$base/php/avatar.php", json_encode($dados), [CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
checa('avatar sem CSRF e recusado', $post($c, $av)['code'] === 403);
$r = $post($c, $av + ['csrf_token' => $c->token($base)]); checa('avatar salva', $r['code'] === 200 && str_contains($r['body'], 'true'));
$s = $c->json($base, '/php/session_status.php'); checa('avatar volta no session_status', ($s['usuario']['avatar']['personagem'] ?? '') === '🐱');
checa('avatar com cor invalida e recusado', $post($c, ['cor_cabelo' => 'red'] + $av + ['csrf_token' => $c->token($base)])['code'] === 422);

echo "== Professor\n";
[$pc, $r] = login($base, 'laura.martins@escola.local', 'Professor#12345', 'professor');
checa('login professor (seed)', str_contains($r['loc'], 'dashboard.html'), $r['loc']);
$sp = $pc->json($base, '/php/session_status.php'); checa('session_status do professor lista suas turmas', count($sp['usuario']['turmas'] ?? []) === 2);
$rkp = $pc->json($base, '/php/ranking.php'); $np = array_column($rkp['ranking'] ?? [], 'aluno');
checa('professor ve o ranking das suas turmas sem duplicados', count($np) > 0 && count($np) === count(array_unique($np)));
$r = $post($pc, $av + ['csrf_token' => $pc->token($base)]); checa('professor nao grava avatar', $r['code'] === 403, (string) $r['code']);
foreach (['importar_notas.php', 'importar_planilha.php', 'professores.php'] as $f) checa("$f nao existe mais", $pc->req("$base/php/$f")['code'] === 404);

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
