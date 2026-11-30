<?php
// SIMULACAO COMPLETA para testes: cria atividades (com questoes e gabarito) para cada
// aula de cada professor e faz os alunos "responderem" com acertos aleatorios (mas
// reproduziveis), usando as mesmas contas do sistema (php/calculos.php).
//   php dev/simular.php        -> roda sobre o banco que ja tem o seed
// (O dev/setup_db.php ja chama isto automaticamente.)
require_once __DIR__ . '/../php/calculos.php';

/** Banco de questoes: materia => [atividade => [titulo, [[enunciado, [A,B,C,D], correta], ...]]] */
function banco_de_questoes(): array
{
    return [
        'Matemática' => [
            ['Frações e decimais', [
                ['Quanto é 1/2 + 1/4?', ['3/4', '2/6', '1/8', '2/4'], 'A'],
                ['Qual fração é equivalente a 0,25?', ['1/2', '1/4', '2/5', '1/5'], 'B'],
                ['Quanto é 3/5 de 100?', ['40', '50', '60', '35'], 'C'],
                ['Qual é maior?', ['2/3', '3/5', '1/2', '4/9'], 'A'],
            ]],
            ['Equações do 1º grau', [
                ['Se x + 7 = 15, quanto vale x?', ['6', '7', '8', '22'], 'C'],
                ['Se 3x = 21, quanto vale x?', ['7', '18', '24', '63'], 'A'],
                ['Se 2x - 4 = 10, quanto vale x?', ['3', '7', '6', '14'], 'B'],
                ['Se x/5 = 4, quanto vale x?', ['9', '1', '20', '0,8'], 'C'],
            ]],
            ['Geometria plana', [
                ['Área de um quadrado de lado 5 cm:', ['10 cm²', '20 cm²', '25 cm²', '5 cm²'], 'C'],
                ['Perímetro de um retângulo 3 cm x 4 cm:', ['7 cm', '12 cm', '14 cm', '24 cm'], 'C'],
                ['Quantos graus soma os ângulos de um triângulo?', ['90°', '180°', '270°', '360°'], 'B'],
                ['Área de um triângulo de base 6 e altura 4:', ['24', '10', '12', '20'], 'C'],
            ]],
        ],
        'Português' => [
            ['Classes de palavras', [
                ['Na frase "O gato dorme", qual é o verbo?', ['O', 'gato', 'dorme', 'nenhuma'], 'C'],
                ['Qual é um substantivo?', ['correr', 'bonito', 'escola', 'rapidamente'], 'C'],
                ['Qual é um adjetivo?', ['mesa', 'alegre', 'cantar', 'ontem'], 'B'],
                ['"Rapidamente" é um:', ['advérbio', 'adjetivo', 'verbo', 'pronome'], 'A'],
            ]],
            ['Ortografia e acentuação', [
                ['Qual palavra está escrita corretamente?', ['exceção', 'excessão', 'ecessão', 'exeção'], 'A'],
                ['Qual palavra é proparoxítona?', ['café', 'lâmpada', 'amor', 'sofá'], 'B'],
                ['Qual usa "ss" corretamente?', ['asso', 'pássaro', 'pasaro', 'passaro'], 'B'],
                ['O plural de "cidadão" é:', ['cidadões', 'cidadãos', 'cidadães', 'cidadões'], 'B'],
            ]],
            ['Interpretação de texto', [
                ['Em "João saiu cedo porque estava atrasado", a causa é:', ['saiu cedo', 'estava atrasado', 'João', 'porque'], 'B'],
                ['Um texto narrativo conta:', ['uma receita', 'uma sequência de fatos', 'uma regra', 'uma propaganda'], 'B'],
                ['O sinônimo de "feliz" é:', ['triste', 'contente', 'bravo', 'cansado'], 'B'],
                ['O antônimo de "grande" é:', ['enorme', 'largo', 'pequeno', 'alto'], 'C'],
            ]],
        ],
        'Ciências' => [
            ['Ciclo da água', [
                ['A água do mar vira vapor por:', ['condensação', 'evaporação', 'solidificação', 'fusão'], 'B'],
                ['As nuvens se formam pela:', ['evaporação', 'fusão', 'condensação', 'precipitação'], 'C'],
                ['A chuva é chamada de:', ['condensação', 'precipitação', 'infiltração', 'sublimação'], 'B'],
                ['Quantos estados físicos da água vemos no dia a dia?', ['1', '2', '3', '4'], 'C'],
            ]],
            ['Corpo humano', [
                ['O órgão que bombeia o sangue é:', ['pulmão', 'fígado', 'coração', 'rim'], 'C'],
                ['A troca de gases acontece nos:', ['rins', 'pulmões', 'ossos', 'músculos'], 'B'],
                ['Quantos ossos tem, em média, o adulto?', ['106', '206', '306', '56'], 'B'],
                ['A digestão começa na:', ['boca', 'estômago', 'intestino', 'garganta'], 'A'],
            ]],
            ['Energia', [
                ['Qual é fonte de energia renovável?', ['petróleo', 'carvão', 'solar', 'gás natural'], 'C'],
                ['A energia do Sol chega à Terra como:', ['som', 'luz e calor', 'vento', 'água'], 'B'],
                ['Uma lâmpada transforma energia elétrica em:', ['luz e calor', 'som', 'movimento', 'nenhuma'], 'A'],
                ['A usina hidrelétrica usa a força:', ['do vento', 'da água', 'do Sol', 'do fogo'], 'B'],
            ]],
        ],
        'História' => [
            ['Brasil Colônia', [
                ['Em que ano os portugueses chegaram ao Brasil?', ['1492', '1500', '1822', '1889'], 'B'],
                ['Quem comandou a frota de 1500?', ['Pedro Álvares Cabral', 'Cristóvão Colombo', 'Dom Pedro I', 'Vasco da Gama'], 'A'],
                ['O primeiro produto explorado foi o:', ['café', 'ouro', 'pau-brasil', 'borracha'], 'C'],
                ['A capital da colônia, em 1549, foi:', ['São Paulo', 'Salvador', 'Rio de Janeiro', 'Recife'], 'B'],
            ]],
            ['Independência e Império', [
                ['Em que ano foi a Independência do Brasil?', ['1500', '1822', '1888', '1889'], 'B'],
                ['Quem proclamou a Independência?', ['Dom Pedro I', 'Dom Pedro II', 'Tiradentes', 'Getúlio Vargas'], 'A'],
                ['A Lei Áurea, de 1888, aboliu:', ['o Império', 'a escravidão', 'os impostos', 'a monarquia'], 'B'],
                ['A República foi proclamada em:', ['1822', '1888', '1889', '1930'], 'C'],
            ]],
            ['Brasil República', [
                ['O primeiro presidente do Brasil foi:', ['Deodoro da Fonseca', 'Getúlio Vargas', 'Juscelino', 'Floriano Peixoto'], 'A'],
                ['Brasília foi inaugurada em:', ['1930', '1945', '1960', '1985'], 'C'],
                ['Qual presidente construiu Brasília?', ['Juscelino Kubitschek', 'Vargas', 'Dutra', 'Jânio Quadros'], 'A'],
                ['A atual Constituição é de:', ['1824', '1891', '1946', '1988'], 'D'],
            ]],
        ],
        'Geografia' => [
            ['Mapas e orientação', [
                ['Qual instrumento ajuda a encontrar o norte?', ['Bússola', 'Termômetro', 'Régua', 'Relógio'], 'A'],
                ['O Sol nasce aproximadamente em qual direção?', ['Norte', 'Sul', 'Leste', 'Oeste'], 'C'],
                ['Em um mapa, a legenda explica:', ['A escala do tempo', 'Os símbolos usados', 'A previsão do tempo', 'A altitude do papel'], 'B'],
                ['Qual é a representação reduzida de um lugar?', ['Mapa', 'Receita', 'Calendário', 'Gráfico de notas'], 'A'],
            ]],
            ['Paisagens e ambientes', [
                ['Qual elemento é natural?', ['Ponte', 'Prédio', 'Rio', 'Estrada'], 'C'],
                ['Uma área com muitas árvores e grande biodiversidade é uma:', ['Floresta', 'Rodovia', 'Fábrica', 'Praça de concreto'], 'A'],
                ['A linha imaginária que divide a Terra em hemisférios norte e sul é:', ['Meridiano de Greenwich', 'Trópico de Câncer', 'Linha do Equador', 'Círculo Polar Ártico'], 'C'],
                ['O conjunto de condições atmosféricas de um lugar ao longo dos anos é o:', ['Tempo', 'Clima', 'Relevo', 'Solo'], 'B'],
            ]],
            ['Brasil e regiões', [
                ['Em qual região fica o estado de São Paulo?', ['Norte', 'Nordeste', 'Centro-Oeste', 'Sudeste'], 'D'],
                ['Qual oceano banha o litoral brasileiro?', ['Pacífico', 'Atlântico', 'Índico', 'Ártico'], 'B'],
                ['Qual é a maior região brasileira em extensão territorial?', ['Norte', 'Sul', 'Sudeste', 'Nordeste'], 'A'],
                ['A floresta Amazônica está principalmente em qual região?', ['Sul', 'Sudeste', 'Norte', 'Centro-Oeste'], 'C'],
            ]],
        ],
        'Inglês' => [
            ['Cumprimentos e apresentações', [
                ['Como se diz "Olá" em inglês?', ['Goodbye', 'Please', 'Hello', 'Thanks'], 'C'],
                ['O que significa "Good morning"?', ['Boa noite', 'Bom dia', 'Até logo', 'Por favor'], 'B'],
                ['Como perguntar o nome de alguém?', ['How are you?', 'What is your name?', 'Where is it?', 'How old?'], 'B'],
                ['Qual resposta combina com "How are you?"?', ['I am fine', 'My name is Ana', 'Good night', 'See you'], 'A'],
            ]],
            ['Cores e objetos', [
                ['Qual é a tradução de "blue"?', ['Verde', 'Azul', 'Amarelo', 'Roxo'], 'B'],
                ['Como se diz "livro" em inglês?', ['Book', 'Pen', 'Desk', 'Bag'], 'A'],
                ['Qual cor é "red"?', ['Vermelha', 'Branca', 'Preta', 'Laranja'], 'A'],
                ['O que significa "school"?', ['Casa', 'Escola', 'Rua', 'Amigo'], 'B'],
            ]],
            ['Vocabulário do dia a dia', [
                ['Como se diz "água" em inglês?', ['Apple', 'Water', 'Bread', 'Milk'], 'B'],
                ['Qual é o plural de "cat"?', ['Cates', 'Cats', 'Caties', 'Cat'], 'B'],
                ['O que significa "family"?', ['Família', 'Professor', 'Cidade', 'Caderno'], 'A'],
                ['Complete: "I ___ a student."', ['is', 'are', 'am', 'be'], 'C'],
            ]],
        ],
    ];
}

/** Gera atividades e entregas. Retorna um resumo (contagens). */
function simular_dados(mysqli $m): array
{
    mt_srand(2026); // mesma simulacao toda vez
    $banco = banco_de_questoes();
    $hoje = new DateTimeImmutable('today');
    // Prazos: 1a e 2a atividades ja venceram; a 3a ainda esta aberta.
    $prazos = [$hoje->modify('-20 days'), $hoje->modify('-7 days'), $hoje->modify('+10 days')];
    $pontosMax = [10, 20, 10];
    $resumo = ['atividades' => 0, 'questoes' => 0, 'entregas' => 0];

    $aulas = $m->query('SELECT au.professor_id, au.turma_id, au.materia_id, ma.nome AS materia FROM aulas au JOIN materias ma ON ma.id = au.materia_id ORDER BY au.id');
    $habilidade = []; // aluno+materia => chance de acerto (cada aluno tem seu nivel)
    while ($aula = $aulas->fetch_assoc()) {
        if (!isset($banco[$aula['materia']])) {
            continue;
        }
        $alunos = [];
        $r = $m->query('SELECT u.id FROM usuarios_turmas ut JOIN usuarios u ON u.id = ut.usuario_id AND u.tipo = \'aluno\' WHERE ut.turma_id = ' . (int) $aula['turma_id'] . ' ORDER BY u.id');
        while ($l = $r->fetch_assoc()) {
            $alunos[] = (int) $l['id'];
        }
        foreach ($banco[$aula['materia']] as $idx => [$titulo, $questoes]) {
            $prazo = $prazos[$idx]->format('Y-m-d');
            $desc = 'Atividade de ' . $aula['materia'] . ' (simulação).';
            $verificar = $m->prepare('SELECT id FROM atividades WHERE professor_id = ? AND turma_id = ? AND materia_id = ? AND titulo = ? AND descricao = ? LIMIT 1');
            $verificar->bind_param('iiiss', $aula['professor_id'], $aula['turma_id'], $aula['materia_id'], $titulo, $desc);
            $verificar->execute();
            if ($verificar->get_result()->num_rows > 0) {
                continue;
            }
            $st = $m->prepare('INSERT INTO atividades (professor_id, turma_id, materia_id, titulo, descricao, pontos_maximos, data_entrega) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $st->bind_param('iiissis', $aula['professor_id'], $aula['turma_id'], $aula['materia_id'], $titulo, $desc, $pontosMax[$idx], $prazo);
            $st->execute();
            $atividadeId = (int) $m->insert_id;
            $resumo['atividades']++;

            $lista = [];
            $stq = $m->prepare('INSERT INTO questoes (atividade_id, ordem, enunciado, alternativa_a, alternativa_b, alternativa_c, alternativa_d, correta, peso) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            foreach ($questoes as $i => [$enun, $alts, $correta]) {
                $ordem = $i + 1;
                $peso = ($i === 3) ? 2 : 1; // a ultima questao vale o dobro
                $stq->bind_param('iissssssi', $atividadeId, $ordem, $enun, $alts[0], $alts[1], $alts[2], $alts[3], $correta, $peso);
                $stq->execute();
                $lista[] = ['id' => (int) $m->insert_id, 'correta' => $correta, 'peso' => $peso];
                $resumo['questoes']++;
            }

            foreach ($alunos as $alunoId) {
                $chave = $alunoId . '-' . $aula['materia'];
                $habilidade[$chave] = $habilidade[$chave] ?? (45 + mt_rand(0, 50)) / 100;
                // Atividade aberta: so ~40% ja entregou. Vencidas: ~92% entregaram.
                // Garante ao menos uma pontuacao por aluno e materia nos dados de teste.
                $entrega = $idx === 0 || (($idx === 2) ? (mt_rand(1, 100) <= 40) : (mt_rand(1, 100) <= 92));
                if (!$entrega) {
                    continue;
                }
                $respostas = [];
                foreach ($lista as $q) {
                    if (mt_rand(1, 1000) <= $habilidade[$chave] * 1000) {
                        $respostas[$q['id']] = $q['correta'];
                    } elseif (mt_rand(1, 10) > 1) { // errou: marca outra alternativa (as vezes deixa em branco)
                        $outras = array_values(array_diff(['A', 'B', 'C', 'D'], [$q['correta']]));
                        $respostas[$q['id']] = $outras[mt_rand(0, 2)];
                    }
                }
                $res = corrigir_respostas($lista, $respostas, $pontosMax[$idx]);
                $ie = $m->prepare('INSERT INTO entregas (atividade_id, aluno_id, acertos, total_questoes, percentual, pontos) VALUES (?, ?, ?, ?, ?, ?)');
                $ie->bind_param('iiiidi', $atividadeId, $alunoId, $res['acertos'], $res['total'], $res['percentual'], $res['pontos']);
                $ie->execute();
                $entregaId = (int) $m->insert_id;
                $ir = $m->prepare('INSERT INTO respostas (entrega_id, questao_id, alternativa, correta) VALUES (?, ?, ?, ?)');
                foreach ($res['por_questao'] as $qid => $pq) {
                    $qid = (int) $qid; $alt = $pq['marcada']; $ok = $pq['correta'] ? 1 : 0;
                    $ir->bind_param('iisi', $entregaId, $qid, $alt, $ok);
                    $ir->execute();
                }
                $ip = $m->prepare('INSERT INTO pontuacoes (usuario_id, atividade_id, pontos) VALUES (?, ?, ?)');
                $ip->bind_param('iii', $alunoId, $atividadeId, $res['pontos']);
                $ip->execute();
                $resumo['entregas']++;
            }
        }
    }
    // Completa pontos de demonstração para os alunos cadastrados depois da
    // primeira simulação sem substituir pontuações já calculadas.
    $m->query("INSERT IGNORE INTO pontuacoes (usuario_id, atividade_id, pontos)
        SELECT u.id, a.id,
            GREATEST(1, FLOOR(a.pontos_maximos * (55 + MOD(u.id * 31 + a.id * 17, 46)) / 100))
        FROM atividades a
        JOIN usuarios_turmas ut ON ut.turma_id = a.turma_id
        JOIN usuarios u ON u.id = ut.usuario_id AND u.tipo = 'aluno'
        WHERE a.descricao LIKE 'Atividade de % (simulação).'");
    // O ranking usa o resumo simples da tabela notas (escala 0 a 10).
    $m->query("INSERT INTO notas (usuario_id, nome, ra, nota_pp, nota_tarefas, nota_simulado, nota_redacao)
        SELECT u.id, u.nome, u.ra, COALESCE(ROUND(AVG(p.pontos / NULLIF(a.pontos_maximos, 0) * 10), 2), 0),
        COALESCE(ROUND(AVG(p.pontos / NULLIF(a.pontos_maximos, 0) * 10), 2), 0),
        COALESCE(ROUND(AVG(p.pontos / NULLIF(a.pontos_maximos, 0) * 10), 2), 0),
        COALESCE(ROUND(AVG(p.pontos / NULLIF(a.pontos_maximos, 0) * 10), 2), 0)
        FROM usuarios u LEFT JOIN pontuacoes p ON p.usuario_id = u.id
        LEFT JOIN atividades a ON a.id = p.atividade_id WHERE u.tipo = 'aluno' GROUP BY u.id
        ON DUPLICATE KEY UPDATE nota_pp=VALUES(nota_pp), nota_tarefas=VALUES(nota_tarefas),
        nota_simulado=VALUES(nota_simulado), nota_redacao=VALUES(nota_redacao)");
    return $resumo;
}

// Execucao direta: php dev/simular.php
if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === realpath(__FILE__)) {
    mysqli_report(MYSQLI_REPORT_OFF);
    $cfg = require __DIR__ . '/../php/config.php';
    $m = new mysqli($cfg['host'], $cfg['usuario'], $cfg['senha'], $cfg['banco'], (int) ($cfg['porta'] ?? 3306));
    if ($m->connect_error) { exit("Sem conexão: {$m->connect_error}\n"); }
    $m->set_charset('utf8mb4');
    $r = simular_dados($m);
    echo "Simulação: {$r['atividades']} atividades, {$r['questoes']} questões, {$r['entregas']} entregas.\n";
}
