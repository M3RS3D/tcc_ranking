-- DADOS DE TESTE (nao use em producao).
-- Senhas:  alunos -> Aluno#12345678   |   professores -> Professor#12345
-- Exemplos: ana.souza@escola.local (aluno 1o ano A),
-- laura.martins@escola.local (professora de Portugues).
-- As atividades, questoes e entregas sao geradas por
-- dev/simular.php (rodado pelo dev/setup_db.php).
USE tcc_ranking;

INSERT INTO usuarios (nome, ra, email, senha, tipo) VALUES
(
    'Ana Souza',
    '00001234567811sp',
    'ana.souza@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Bruno Lima',
    '00001234567822sp',
    'bruno.lima@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Carla Ramos',
    '00001234567833sp',
    'carla.ramos@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Daniel Costa',
    '00001234567844sp',
    'daniel.costa@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Eduarda Silva',
    '00001234567855sp',
    'eduarda.silva@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Felipe Nunes',
    '00001234567866sp',
    'felipe.nunes@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Gabriela Melo',
    '00001234567877sp',
    'gabriela.melo@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Helena Alves',
    '00001234567888sp',
    'helena.alves@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Isabela Ferreira',
    '00001234567899sp',
    'isabela.ferreira@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Joaquim Pereira',
    '00001234567900sp',
    'joaquim.pereira@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Karen Dias',
    '00001234567911sp',
    'karen.dias@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Lucas Barros',
    '00001234567922sp',
    'lucas.barros@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Marina Teixeira',
    '00001234567933sp',
    'marina.teixeira@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Nicolas Rocha',
    '00001234567944sp',
    'nicolas.rocha@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Olivia Cardoso',
    '00001234567955sp',
    'olivia.cardoso@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Pedro Araujo',
    '00001234567966sp',
    'pedro.araujo@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Quiteria Lopes',
    '00001234567977sp',
    'quiteria.lopes@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Rafael Moreira',
    '00001234567988sp',
    'rafael.moreira@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Sofia Batista',
    '00001234567999sp',
    'sofia.batista@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Tiago Freitas',
    '00001234568000sp',
    'tiago.freitas@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Ursula Campos',
    '00001234568011sp',
    'ursula.campos@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Victor Neves',
    '00001234568022sp',
    'victor.neves@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Wesley Prado',
    '00001234568033sp',
    'wesley.prado@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Yasmin Duarte',
    '00001234568044sp',
    'yasmin.duarte@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
);

INSERT INTO usuarios (nome, ra, email, cpf, senha, tipo) VALUES
(
    'Prof. Carlos Mendes',
    NULL,
    'carlos.mendes@escola.local',
    '12345678901',
    '$2y$10$QC3l8SdcWZ4bArJDH8LPqeHkrwTaanhzkGwN5aKybtLlbAkoYuxem',
    'professor'
),
(
    'Prof. Laura Martins',
    NULL,
    'laura.martins@escola.local',
    '23456789012',
    '$2y$10$QC3l8SdcWZ4bArJDH8LPqeHkrwTaanhzkGwN5aKybtLlbAkoYuxem',
    'professor'
),
(
    'Prof. Paulo Ribeiro',
    NULL,
    'paulo.ribeiro@escola.local',
    '34567890123',
    '$2y$10$QC3l8SdcWZ4bArJDH8LPqeHkrwTaanhzkGwN5aKybtLlbAkoYuxem',
    'professor'
),
(
    'Prof. Marta Oliveira',
    NULL,
    'marta.oliveira@escola.local',
    '45678901234',
    '$2y$10$QC3l8SdcWZ4bArJDH8LPqeHkrwTaanhzkGwN5aKybtLlbAkoYuxem',
    'professor'
);

-- Mais alunos para demonstrar as turmas adicionais.
INSERT INTO usuarios (nome, ra, email, senha, tipo) VALUES
(
    'Alice Ribeiro',
    '00001234568111sp',
    'alice.ribeiro@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Bernardo Souza',
    '00001234568122sp',
    'bernardo.souza@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Camila Freitas',
    '00001234568133sp',
    'camila.freitas@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Davi Martins',
    '00001234568144sp',
    'davi.martins@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Elisa Costa',
    '00001234568155sp',
    'elisa.costa@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Fabio Alves',
    '00001234568166sp',
    'fabio.alves@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Giovana Prado',
    '00001234568177sp',
    'giovana.prado@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
),
(
    'Heitor Neves',
    '00001234568188sp',
    'heitor.neves@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq',
    'aluno'
);

-- Mais dois alunos em cada turma do 4o e 5o ano para ampliar os rankings.
INSERT INTO usuarios (nome, ra, email, senha, tipo) VALUES
(
    'Ian Costa', '00001234568211sp', 'ian.costa@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq', 'aluno'
),
(
    'Julia Martins', '00001234568222sp', 'julia.martins@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq', 'aluno'
),
(
    'Kawan Oliveira', '00001234568233sp', 'kawan.oliveira@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq', 'aluno'
),
(
    'Luana Freire', '00001234568244sp', 'luana.freire@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq', 'aluno'
),
(
    'Miguel Santos', '00001234568255sp', 'miguel.santos@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq', 'aluno'
),
(
    'Nina Pereira', '00001234568266sp', 'nina.pereira@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq', 'aluno'
),
(
    'Otavio Ramos', '00001234568277sp', 'otavio.ramos@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq', 'aluno'
),
(
    'Paula Almeida', '00001234568288sp', 'paula.almeida@escola.local',
    '$2y$10$rtDxDHsLCAwGGe00qcG4z.zhBLXXNb7PDl4tLwVVKhpUteTSgs5Vq', 'aluno'
);

INSERT INTO usuarios_turmas (usuario_id, turma_id)
SELECT
    u.id AS usuario_id,
    t.id AS turma_id
FROM usuarios AS u
INNER JOIN turmas AS t
    ON (
        u.email COLLATE utf8mb4_unicode_ci,
        t.nome COLLATE utf8mb4_unicode_ci
    ) IN (
        ('ian.costa@escola.local', '4º ano A'),
        ('julia.martins@escola.local', '4º ano A'),
        ('kawan.oliveira@escola.local', '4º ano B'),
        ('luana.freire@escola.local', '4º ano B'),
        ('miguel.santos@escola.local', '5º ano A'),
        ('nina.pereira@escola.local', '5º ano A'),
        ('otavio.ramos@escola.local', '5º ano B'),
        ('paula.almeida@escola.local', '5º ano B')
    );

INSERT INTO usuarios_turmas (usuario_id, turma_id)
SELECT
    u.id AS usuario_id,
    t.id AS turma_id
FROM usuarios AS u
INNER JOIN turmas AS t
    ON (
        u.email COLLATE utf8mb4_unicode_ci,
        t.nome COLLATE utf8mb4_unicode_ci
    ) IN (
        ('alice.ribeiro@escola.local', '4º ano A'),
        ('bernardo.souza@escola.local', '4º ano A'),
        ('camila.freitas@escola.local', '4º ano B'),
        ('davi.martins@escola.local', '4º ano B'),
        ('elisa.costa@escola.local', '5º ano A'),
        ('fabio.alves@escola.local', '5º ano A'),
        ('giovana.prado@escola.local', '5º ano B'),
        ('heitor.neves@escola.local', '5º ano B')
    );

INSERT INTO aulas (professor_id, materia_id, turma_id)
SELECT
    professor.id AS professor_id,
    materia.id AS materia_id,
    t.id AS turma_id
FROM materias AS materia
INNER JOIN usuarios AS professor
    ON professor.email COLLATE utf8mb4_unicode_ci = (CASE materia.id
        WHEN 1 THEN 'carlos.mendes@escola.local'
        WHEN 2 THEN 'laura.martins@escola.local'
        WHEN 3 THEN 'paulo.ribeiro@escola.local'
        WHEN 4 THEN 'marta.oliveira@escola.local'
        WHEN 5 THEN 'carlos.mendes@escola.local'
        WHEN 6 THEN 'laura.martins@escola.local'
    END) COLLATE utf8mb4_unicode_ci
CROSS JOIN turmas AS t
LEFT JOIN aulas AS existente
    ON
        professor.id = existente.professor_id
        AND materia.id = existente.materia_id
        AND t.id = existente.turma_id
WHERE
    materia.id BETWEEN 1 AND 6
    AND existente.id IS NULL;

INSERT INTO usuarios_turmas (usuario_id, turma_id)
SELECT
    u.id AS usuario_id,
    t.id AS turma_id
FROM usuarios AS u
INNER JOIN turmas AS t
    ON (
        u.email COLLATE utf8mb4_unicode_ci,
        t.nome COLLATE utf8mb4_unicode_ci
    ) IN (
        ('ana.souza@escola.local', '1º ano A'),
        ('bruno.lima@escola.local', '1º ano A'),
        ('carla.ramos@escola.local', '1º ano A'),
        ('daniel.costa@escola.local', '1º ano A'),
        ('eduarda.silva@escola.local', '1º ano B'),
        ('felipe.nunes@escola.local', '1º ano B'),
        ('gabriela.melo@escola.local', '1º ano B'),
        ('helena.alves@escola.local', '1º ano B'),
        ('isabela.ferreira@escola.local', '2º ano A'),
        ('joaquim.pereira@escola.local', '2º ano A'),
        ('karen.dias@escola.local', '2º ano A'),
        ('lucas.barros@escola.local', '2º ano A'),
        ('marina.teixeira@escola.local', '2º ano B'),
        ('nicolas.rocha@escola.local', '2º ano B'),
        ('olivia.cardoso@escola.local', '2º ano B'),
        ('pedro.araujo@escola.local', '2º ano B'),
        ('quiteria.lopes@escola.local', '3º ano A'),
        ('rafael.moreira@escola.local', '3º ano A'),
        ('sofia.batista@escola.local', '3º ano A'),
        ('tiago.freitas@escola.local', '3º ano A'),
        ('ursula.campos@escola.local', '3º ano B'),
        ('victor.neves@escola.local', '3º ano B'),
        ('wesley.prado@escola.local', '3º ano B'),
        ('yasmin.duarte@escola.local', '3º ano B')
    );

-- Gera pontuacoes aleatorias para alunos nas atividades ja existentes.
-- Em uma instalacao nova, setup_db.php cria atividades depois, via simular.php.
INSERT IGNORE INTO pontuacoes (usuario_id, atividade_id, pontos)
SELECT
    u.id AS usuario_id,
    a.id AS atividade_id,
    FLOOR(RAND() * (a.pontos_maximos + 1)) AS pontos
FROM usuarios AS u
INNER JOIN usuarios_turmas AS ut ON u.id = ut.usuario_id
INNER JOIN atividades AS a ON ut.turma_id = a.turma_id
WHERE
    u.tipo = 'aluno'
    AND a.pontos_maximos >= 0;

-- Atualiza o resumo usado pelo ranking geral a partir das pontuacoes geradas.
INSERT INTO notas (
    usuario_id,
    nome,
    ra,
    nota_pp,
    nota_tarefas,
    nota_simulado,
    nota_redacao
)
SELECT
    u.id AS usuario_id,
    u.nome AS nome,
    u.ra AS ra,
    COALESCE(
        ROUND(AVG(p.pontos / NULLIF(a.pontos_maximos, 0) * 10), 2),
        0
    ) AS nota_pp,
    COALESCE(
        ROUND(AVG(p.pontos / NULLIF(a.pontos_maximos, 0) * 10), 2),
        0
    ) AS nota_tarefas,
    COALESCE(
        ROUND(AVG(p.pontos / NULLIF(a.pontos_maximos, 0) * 10), 2),
        0
    ) AS nota_simulado,
    COALESCE(
        ROUND(AVG(p.pontos / NULLIF(a.pontos_maximos, 0) * 10), 2),
        0
    ) AS nota_redacao
FROM usuarios AS u
LEFT JOIN pontuacoes AS p ON u.id = p.usuario_id
LEFT JOIN atividades AS a ON p.atividade_id = a.id
WHERE
    u.tipo = 'aluno'
GROUP BY u.id, u.nome, u.ra
ON DUPLICATE KEY UPDATE
    nota_pp = VALUES (nota_pp),
    nota_tarefas = VALUES (nota_tarefas),
    nota_simulado = VALUES (nota_simulado),
    nota_redacao = VALUES (nota_redacao);
