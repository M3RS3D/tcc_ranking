<?php
// Testes unitarios das contas (sem banco, sem servidor): php tests/calculos_test.php
require __DIR__ . '/../php/calculos.php';
$falhas = 0; $total = 0;
function igual($nome, $obtido, $esperado) { global $falhas, $total; $total++; $ok = $obtido == $esperado; if (!$ok) $falhas++; echo ($ok ? "  [OK]    " : "  [FALHA] ") . $nome . ($ok ? '' : "  esperado=" . json_encode($esperado) . " obtido=" . json_encode($obtido)) . "\n"; }

$q = [['id' => 1, 'correta' => 'A', 'peso' => 1], ['id' => 2, 'correta' => 'B', 'peso' => 1], ['id' => 3, 'correta' => 'C', 'peso' => 1], ['id' => 4, 'correta' => 'D', 'peso' => 1]];
echo "== Correcao\n";
$r = corrigir_respostas($q, [1 => 'A', 2 => 'B', 3 => 'C', 4 => 'D'], 10);
igual('4 de 4 = 100% e 10 pontos', [$r['acertos'], $r['percentual'], $r['pontos']], [4, 100.0, 10]);
$r = corrigir_respostas($q, [1 => 'A', 2 => 'B', 3 => 'A', 4 => 'A'], 10);
igual('2 de 4 = 50% e 5 pontos', [$r['acertos'], $r['percentual'], $r['pontos']], [2, 50.0, 5]);
$r = corrigir_respostas($q, [1 => 'a', 2 => ' b '], 20);
igual('minusculas/espacos aceitos; sem resposta = errada', [$r['acertos'], $r['pontos']], [2, 10]);
$r = corrigir_respostas($q, [1 => 'Z', 2 => '', 3 => null], 10);
igual('alternativa invalida ou vazia = errada', $r['acertos'], 0);
$r = corrigir_respostas($q, [1 => 'A', 2 => 'B', 3 => 'C'], 100);
igual('3 de 4 em atividade de 100 pontos = 75', [$r['percentual'], $r['pontos']], [75.0, 75]);
$r = corrigir_respostas([['id' => 1, 'correta' => 'A', 'peso' => 3], ['id' => 2, 'correta' => 'B', 'peso' => 1]], [1 => 'A', 2 => 'C'], 10);
igual('questao de peso 3 certa e peso 1 errada = 75%', [$r['acertos'], $r['percentual'], $r['pontos']], [1, 75.0, 8]);
$r = corrigir_respostas([], [], 10);
igual('atividade sem questoes = 0', [$r['percentual'], $r['pontos']], [0.0, 0]);
$r = corrigir_respostas([['id' => 1, 'correta' => 'A'], ['id' => 2, 'correta' => 'A'], ['id' => 3, 'correta' => 'A']], [1 => 'A'], 10);
igual('1 de 3 arredonda: 33.33% e 3 pontos', [$r['percentual'], $r['pontos']], [33.33, 3]);

echo "== Medias\n";
igual('media simples de 8, 6 e 10 = 8', media_simples([8, 6, 10]), 8.0);
igual('media simples vazia = 0', media_simples([]), 0.0);
igual('media ponderada: 15 de 20 + 9 de 10 = 24 de 30 = 80%', media_percentual(24, 30), 80.0);
igual('media sem atividades = 0', media_percentual(0, 0), 0.0);
igual('percentual nunca passa de 100', media_percentual(50, 10), 100.0);
igual('75% vira nota 7,5', nota_de_zero_a_dez(75.0), 7.5);

echo "== Validacao de questoes\n";
$ok = ['enunciado' => '2+2?', 'alternativa_a' => '3', 'alternativa_b' => '4', 'alternativa_c' => '5', 'alternativa_d' => '6', 'correta' => 'B', 'peso' => 1];
igual('questao valida', validar_questoes([$ok]), []);
igual('sem questoes e erro', count(validar_questoes([])) > 0, true);
igual('enunciado vazio e erro', count(validar_questoes([['enunciado' => ''] + $ok])) > 0, true);
igual('gabarito invalido e erro', count(validar_questoes([['correta' => 'E'] + $ok])) > 0, true);
igual('peso 0 e erro', count(validar_questoes([['peso' => 0] + $ok])) > 0, true);

echo "\n$total verificacoes, $falhas falha(s).\n";
exit($falhas ? 1 : 0);
