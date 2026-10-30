<?php
// Funcoes de calculo de notas e medias. Sao funcoes puras (sem banco de dados),
// por isso podem ser testadas sozinhas: php tests/calculos_test.php
//
// Regras usadas em todo o sistema:
//   percentual  = (peso das questoes certas / peso total das questoes) * 100
//   pontos      = percentual * pontos_maximos da atividade, arredondado
//   media (%)   = soma dos pontos obtidos / soma dos pontos maximos * 100
//                 (media ponderada: atividades que valem mais pesam mais)

const ALTERNATIVAS_VALIDAS = ['A', 'B', 'C', 'D'];

/**
 * Corrige uma entrega.
 * $questoes:  lista de ['id' => int, 'correta' => 'A'..'D', 'peso' => int]
 * $respostas: mapa questao_id => 'A'..'D' (questao sem resposta conta como errada)
 */
function corrigir_respostas(array $questoes, array $respostas, int $pontosMaximos): array
{
    $acertos = 0;
    $pesoAcertos = 0;
    $pesoTotal = 0;
    $porQuestao = [];

    foreach ($questoes as $q) {
        $peso = max(1, (int) ($q['peso'] ?? 1));
        $marcada = strtoupper(trim((string) ($respostas[$q['id']] ?? '')));
        if (!in_array($marcada, ALTERNATIVAS_VALIDAS, true)) {
            $marcada = null;
        }
        $certa = $marcada !== null && $marcada === strtoupper((string) $q['correta']);
        $pesoTotal += $peso;
        if ($certa) {
            $acertos++;
            $pesoAcertos += $peso;
        }
        $porQuestao[$q['id']] = ['marcada' => $marcada, 'correta' => $certa];
    }

    $percentual = percentual_acertos($pesoAcertos, $pesoTotal);
    return [
        'acertos' => $acertos,
        'total' => count($questoes),
        'percentual' => $percentual,
        'pontos' => pontos_da_nota($percentual, $pontosMaximos),
        'por_questao' => $porQuestao,
    ];
}

function percentual_acertos($pesoAcertos, $pesoTotal): float
{
    if ($pesoTotal <= 0) {
        return 0.0;
    }
    return round(($pesoAcertos / $pesoTotal) * 100, 2);
}

function pontos_da_nota(float $percentual, int $pontosMaximos): int
{
    return (int) round(($percentual / 100) * max(0, $pontosMaximos));
}

/** Media aritmetica simples de uma lista de numeros (0 se vazia). */
function media_simples(array $valores): float
{
    $valores = array_values(array_filter($valores, 'is_numeric'));
    return $valores ? round(array_sum($valores) / count($valores), 2) : 0.0;
}

/** Media ponderada em %: soma dos pontos obtidos / soma dos pontos maximos. */
function media_percentual($pontosObtidos, $pontosMaximos): float
{
    if ($pontosMaximos <= 0) {
        return 0.0;
    }
    return round(min(100, max(0, ($pontosObtidos / $pontosMaximos) * 100)), 2);
}

/** Converte percentual (0-100) em nota de 0 a 10. */
function nota_de_zero_a_dez(float $percentual): float
{
    return round($percentual / 10, 1);
}

/** Valida a lista de questoes enviada por um professor. Retorna lista de erros. */
function validar_questoes(array $questoes): array
{
    $erros = [];
    if (count($questoes) < 1 || count($questoes) > 30) {
        $erros[] = 'A atividade precisa ter de 1 a 30 questões.';
    }
    foreach (array_values($questoes) as $i => $q) {
        $n = $i + 1;
        if (trim((string) ($q['enunciado'] ?? '')) === '') {
            $erros[] = "Questão $n: escreva o enunciado.";
        }
        foreach (['a', 'b', 'c', 'd'] as $letra) {
            if (trim((string) ($q["alternativa_$letra"] ?? '')) === '') {
                $erros[] = "Questão $n: preencha a alternativa " . strtoupper($letra) . '.';
            }
        }
        if (!in_array(strtoupper((string) ($q['correta'] ?? '')), ALTERNATIVAS_VALIDAS, true)) {
            $erros[] = "Questão $n: escolha a alternativa correta.";
        }
        $peso = (int) ($q['peso'] ?? 1);
        if ($peso < 1 || $peso > 10) {
            $erros[] = "Questão $n: o peso deve ser de 1 a 10.";
        }
    }
    return $erros;
}
