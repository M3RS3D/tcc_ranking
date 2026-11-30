<?php
// Atualiza os dados de demonstracao sem apagar o banco atual.
// Execute com: php dev/atualizar_demo.php
if (PHP_SAPI !== 'cli') {
    exit("Execute pelo terminal.\n");
}

$raiz = dirname(__DIR__);
$config = require $raiz . '/php/config.php';
if (($config['banco'] ?? '') !== 'tcc_ranking') {
    exit("Este atualizador so pode ser usado com o banco tcc_ranking.\n");
}

mysqli_report(MYSQLI_REPORT_OFF);
$db = @new mysqli(
    $config['host'],
    $config['usuario'],
    $config['senha'],
    $config['banco'],
    (int) ($config['porta'] ?? 3306)
);
if ($db->connect_error) {
    exit("Nao foi possivel conectar ao MySQL: {$db->connect_error}\n");
}
$db->set_charset('utf8mb4');

$sql = file_get_contents($raiz . '/mysql/completar_demo.sql');
if ($sql === false) {
    exit("Nao foi possivel ler mysql/completar_demo.sql.\n");
}
$comandos = preg_split('/;[ \t]*\r?\n/', $sql . "\n");
foreach ($comandos as $comando) {
    $comando = trim($comando, " \t\r\n;");
    if ($comando !== '' && !$db->query($comando)) {
        exit("Falha ao atualizar os dados de demonstracao: {$db->error}\n");
    }
}

require $raiz . '/dev/simular.php';
$resultado = simular_dados($db);
echo "Dados de demonstracao atualizados sem apagar o banco.\n";
echo "Novas atividades: {$resultado['atividades']}\n";
echo "Novas questoes: {$resultado['questoes']}\n";
echo "Novas entregas: {$resultado['entregas']}\n";
$totais = $db->query("SELECT
    (SELECT COUNT(*) FROM usuarios WHERE tipo = 'aluno') AS alunos,
    (SELECT COUNT(*) FROM turmas) AS turmas,
    (SELECT COUNT(*) FROM materias) AS materias,
    (SELECT COUNT(*) FROM aulas) AS aulas,
    (SELECT COUNT(*) FROM pontuacoes) AS pontuacoes")->fetch_assoc();
echo "Alunos: {$totais['alunos']} | Turmas: {$totais['turmas']} | ";
echo "Materias: {$totais['materias']} | Aulas: {$totais['aulas']} | ";
echo "Pontuacoes: {$totais['pontuacoes']}\n";
$semPontuacao = $db->query("SELECT COUNT(*) AS total FROM usuarios u
    WHERE u.tipo = 'aluno' AND NOT EXISTS (
        SELECT 1 FROM pontuacoes p WHERE p.usuario_id = u.id
    )")->fetch_assoc()['total'];
$turmasSemMateria = $db->query("SELECT COUNT(*) AS total FROM (
    SELECT t.id FROM turmas t
    LEFT JOIN aulas au ON au.turma_id = t.id
    GROUP BY t.id HAVING COUNT(DISTINCT au.materia_id) < 6
 ) cobertura")->fetch_assoc()['total'];
echo "Alunos sem pontuacao: {$semPontuacao} | ";
echo "Turmas com menos de 6 materias: {$turmasSemMateria}\n";
