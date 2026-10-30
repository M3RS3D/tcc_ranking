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
$emailProf = "prof_$sufixo@x.com"; $codigo = 'PROF2026';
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
checa('professor novo tem 2 salas e a materia escolhida', ($sp['usuario']['tipo'] ?? '') === 'professor' && ($sp['usuario']['turmas'] ?? []) === ['1º ano A', '1º ano B'] && ($sp['usuario']['materias'] ?? []) === ['Matemática'], json_encode($sp['usuario'] ?? null, JSON_UNESCAPED_UNICODE));
[$pc, $r] = login($base, $emailProf, $senha, 'professor');
checa('professor novo consegue entrar depois', str_contains($r['loc'], 'dashboard.html'), $r['loc']);

echo "== Login\n";
[$c, $r] = login($base, $email, 'errada', 'aluno'); checa('senha errada falha', str_contains($r['loc'], 'erro=login'));
[$c, $r] = login($base, $email, $senha, 'professor'); checa('aluno nao entra pela aba professor', str_contains($r['loc'], 'erro=login'));
[$c, $r] = login($base, strtoupper($ra), $senha, 'aluno'); checa('login por RA (maiusculo) funciona', str_contains($r['loc'], 'dashboard.html'), $r['loc']);
$s = $c->json($base, '/php/session_status.php');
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
$av = ['personagem' => '🐱', 'cabelo' => 'curto', 'acessorio' => 'coroa', 'roupa' => 'uniforme', 'fundo' => '#fff2bd', 'cor_personagem' => '#333333', 'cor_acessorios' => '#4285f4', 'cor_roupa' => '#f1c40f', 'cor_cabelo' => '#6b4423'];
checa('avatar sem CSRF e recusado', $post($c, '/php/avatar.php', $av)['code'] === 403);
checa('avatar salva', $codigoHttp($c, '/php/avatar.php', $av) === 200);
checa('avatar com cor invalida e recusado', $codigoHttp($c, '/php/avatar.php', ['cor_cabelo' => 'red'] + $av) === 422);
checa('professor nao grava avatar', $codigoHttp($pc, '/php/avatar.php', $av) === 403);

echo "== Permissoes\n";
checa('aluno nao usa API de professor', $c->req("$base/php/professor_atividades.php")['code'] === 403);
checa('professor nao usa API de aluno', $pc->req("$base/php/atividades_aluno.php")['code'] === 403);
checa('API de atividades exige login', (new Cli)->req("$base/php/atividades_aluno.php")['code'] === 401);
foreach (['importar_notas.php', 'importar_planilha.php', 'professores.php'] as $f) checa("$f nao existe mais", $pc->req("$base/php/$f")['code'] === 404);

echo "== Professor cria atividade\n";
$q = fn($enun, $correta, $peso = 1) => ['enunciado' => $enun, 'alternativa_a' => 'A1', 'alternativa_b' => 'B1', 'alternativa_c' => 'C1', 'alternativa_d' => 'D1', 'correta' => $correta, 'peso' => $peso];
$aulas = $pc->json($base, '/php/professor_aulas.php')['aulas'] ?? [];
checa('lista as aulas (materia + sala) do professor', count($aulas) === 2 && $aulas[0]['materia'] === 'Matemática');
$ativ = ['materia_id' => 1, 'turma_id' => 1, 'titulo' => 'Atividade Auto', 'descricao' => 'teste', 'pontos_maximos' => 20, 'data_entrega' => date('Y-m-d', strtotime('+5 days')),
    'questoes' => [$q('Q1', 'A'), $q('Q2', 'B'), $q('Q3', 'C'), $q('Q4', 'D', 2)]];
checa('sala em que nao leciona e recusada', $codigoHttp($pc, '/php/professor_atividades.php', ['turma_id' => 5] + $ativ) === 403);
checa('materia em que nao leciona e recusada', $codigoHttp($pc, '/php/professor_atividades.php', ['materia_id' => 2] + $ativ) === 403);
checa('atividade sem questoes e recusada', $codigoHttp($pc, '/php/professor_atividades.php', ['questoes' => []] + $ativ) === 422);
checa('prazo no passado e recusado', $codigoHttp($pc, '/php/professor_atividades.php', ['data_entrega' => '2020-01-01'] + $ativ) === 422);
checa('gabarito invalido e recusado', $codigoHttp($pc, '/php/professor_atividades.php', ['questoes' => [$q('Q1', 'E')]] + $ativ) === 422);
$cr = $postJson($pc, '/php/professor_atividades.php', $ativ);
checa('atividade publicada', ($cr['criada'] ?? false) === true, json_encode($cr)); $atividadeId = $cr['id'] ?? 0;

echo "== Aluno responde e a conta e feita\n";
$lista = $c->json($base, '/php/atividades_aluno.php')['atividades'] ?? [];
$minha = array_values(array_filter($lista, fn($x) => $x['id'] === $atividadeId))[0] ?? null;
checa('atividade aparece para a sala do aluno como pendente', $minha && $minha['status'] === 'pendente' && $minha['total_questoes'] === 4);
$det = $c->req("$base/php/atividade.php?id=$atividadeId")['body'];
checa('detalhe nao entrega o gabarito antes da entrega', !str_contains($det, '"correta"') && !str_contains($det, '"marcada"'));
[$outro] = login($base, 'eduarda.silva@escola.local', 'Aluno#12345678', 'aluno');
checa('aluno de outra sala nao enxerga a atividade', $outro->req("$base/php/atividade.php?id=$atividadeId")['code'] === 404);
$ids = array_column(json_decode($det, true)['questoes'], 'id');
// Acerta Q1, Q2 e Q4 (peso 2) e erra Q3: peso certo 4 de 5 = 80% de 20 pontos = 16.
$res = $postJson($c, '/php/responder_atividade.php', ['atividade_id' => $atividadeId, 'respostas' => [$ids[0] => 'A', $ids[1] => 'B', $ids[2] => 'A', $ids[3] => 'D']]);
checa('3 acertos de 4 (pesos 1,1,1,2): 80% e 16 de 20 pontos', ($res['acertos'] ?? 0) === 3 && ($res['percentual'] ?? 0) == 80 && ($res['pontos'] ?? 0) === 16, json_encode($res));
checa('nao da para entregar duas vezes', $codigoHttp($c, '/php/responder_atividade.php', ['atividade_id' => $atividadeId, 'respostas' => [$ids[0] => 'A']]) === 409);
$det2 = json_decode($c->req("$base/php/atividade.php?id=$atividadeId")['body'], true);
checa('depois de entregar mostra o gabarito e o resultado', ($det2['entrega']['pontos'] ?? 0) === 16 && ($det2['questoes'][2]['correta'] ?? '') === 'C' && ($det2['questoes'][2]['marcada'] ?? '') === 'A');
$vencida = array_values(array_filter($c->json($base, '/php/atividades_aluno.php')['atividades'], fn($x) => $x['status'] === 'atrasada'))[0] ?? null;
checa('atividade com prazo vencido nao aceita entrega', $vencida && $codigoHttp($c, '/php/responder_atividade.php', ['atividade_id' => $vencida['id'], 'respostas' => []]) === 409);

echo "== Medias coerentes\n";
$todas = $c->json($base, '/php/atividades_aluno.php')['atividades'];
$conta = array_filter($todas, fn($x) => in_array($x['status'], ['entregue', 'atrasada'], true));
$pts = array_sum(array_map(fn($x) => $x['pontos'] ?? 0, $conta)); $max = array_sum(array_column($conta, 'pontos_maximos'));
$d = $c->json($base, '/php/desempenho.php');
checa('"meu desempenho" = soma dos pontos / soma dos maximos (entregues + vencidas)', $max > 0 && $d['meu']['pontos'] === $pts && $d['meu']['maximo'] === $max && $d['meu']['percentual'] === (int) round($pts / $max * 100), json_encode($d['meu']));
checa('desempenho traz a media por materia', !empty($d['detalhes']['itens']) && isset($d['sala'], $d['escola']));
$rel = $pc->json($base, "/php/professor_relatorio.php?id=$atividadeId");
checa('relatorio do professor: 1 entrega, media 80%, nota 8', ($rel['resumo']['entregas'] ?? 0) === 1 && ($rel['resumo']['media_percentual'] ?? 0) == 80 && ($rel['resumo']['media_nota'] ?? 0) == 8, json_encode($rel['resumo'] ?? null));
$acertos = array_column($rel['questoes'] ?? [], 'percentual_acerto');
checa('relatorio mostra % de acerto por questao (100, 100, 0, 100)', $acertos == [100, 100, 0, 100], json_encode($acertos));
$md = $pc->json($base, '/php/professor_alunos.php?turma_id=1&materia_id=1');
$meuAluno = array_values(array_filter($md['alunos'] ?? [], fn($x) => $x['aluno'] === 'Teste Auto'))[0] ?? null;
checa('media por aluno do professor so conta a materia dele', $meuAluno && $meuAluno['entregues'] === 1 && $meuAluno['pontos'] === 16, json_encode($meuAluno));
checa('professor nao ve media de materia/sala que nao leciona', $pc->req("$base/php/professor_alunos.php?turma_id=5&materia_id=1")['code'] === 403);
$outroProf = login($base, 'laura.martins@escola.local', 'Professor#12345', 'professor')[0];
checa('outro professor nao ve relatorio dessa atividade', $outroProf->req("$base/php/professor_relatorio.php?id=$atividadeId")['code'] === 404);
checa('outro professor nao exclui a atividade', $codigoHttp($outroProf, '/php/professor_excluir_atividade.php', ['id' => $atividadeId]) === 404);
$rkp = $outroProf->json($base, '/php/ranking.php'); $np = array_column($rkp['ranking'] ?? [], 'aluno');
checa('ranking do professor sem duplicados', count($np) > 0 && count($np) === count(array_unique($np)));
checa('dono exclui a atividade', ($postJson($pc, '/php/professor_excluir_atividade.php', ['id' => $atividadeId])['excluida'] ?? false) === true);
checa('depois de excluida some do aluno', empty(array_filter($c->json($base, '/php/atividades_aluno.php')['atividades'], fn($x) => $x['id'] === $atividadeId)));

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
