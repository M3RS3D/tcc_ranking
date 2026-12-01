-- Atualiza um banco existente com dados de demonstração sem apagá-lo.
-- Depois deste arquivo, execute: php dev/simular.php
USE tcc_ranking;

INSERT IGNORE INTO materias (nome) VALUES
('Matemática'),
('Português'),
('Ciências'),
('História'),
('Geografia'),
('Inglês');

INSERT IGNORE INTO turmas (nome, descricao) VALUES
('1º ano A', 'Turma do 1º ano A'),
('1º ano B', 'Turma do 1º ano B'),
('2º ano A', 'Turma do 2º ano A'),
('2º ano B', 'Turma do 2º ano B'),
('3º ano A', 'Turma do 3º ano A'),
('3º ano B', 'Turma do 3º ano B'),
('4º ano A', 'Turma do 4º ano A'),
('4º ano B', 'Turma do 4º ano B'),
('5º ano A', 'Turma do 5º ano A'),
('5º ano B', 'Turma do 5º ano B');

INSERT IGNORE INTO usuarios (nome, ra, email, senha, tipo) VALUES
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

INSERT IGNORE INTO usuarios_turmas (usuario_id, turma_id)
SELECT
    u.id AS usuario_id,
    t.id AS turma_id
FROM (
    SELECT
        'ian.costa@escola.local' AS email,
        '4º ano A' AS turma
    UNION ALL
    SELECT
        'julia.martins@escola.local' AS email,
        '4º ano A' AS turma
    UNION ALL
    SELECT
        'kawan.oliveira@escola.local' AS email,
        '4º ano B' AS turma
    UNION ALL
    SELECT
        'luana.freire@escola.local' AS email,
        '4º ano B' AS turma
    UNION ALL
    SELECT
        'miguel.santos@escola.local' AS email,
        '5º ano A' AS turma
    UNION ALL
    SELECT
        'nina.pereira@escola.local' AS email,
        '5º ano A' AS turma
    UNION ALL
    SELECT
        'otavio.ramos@escola.local' AS email,
        '5º ano B' AS turma
    UNION ALL
    SELECT
        'paula.almeida@escola.local' AS email,
        '5º ano B' AS turma
) AS vinculos
INNER JOIN usuarios AS u
    ON
        u.email COLLATE utf8mb4_unicode_ci
            = vinculos.email COLLATE utf8mb4_unicode_ci
INNER JOIN turmas AS t
    ON
        t.nome COLLATE utf8mb4_unicode_ci
            = vinculos.turma COLLATE utf8mb4_unicode_ci;

INSERT IGNORE INTO aulas (professor_id, materia_id, turma_id)
SELECT
    professor.id AS professor_id,
    materia.id AS materia_id,
    turma.id AS turma_id
FROM (
    SELECT
        'Matemática' AS materia,
        'carlos.mendes@escola.local' AS email
    UNION ALL
    SELECT
        'Português' AS materia,
        'laura.martins@escola.local' AS email
    UNION ALL
    SELECT
        'Ciências' AS materia,
        'paulo.ribeiro@escola.local' AS email
    UNION ALL
    SELECT
        'História' AS materia,
        'marta.oliveira@escola.local' AS email
    UNION ALL
    SELECT
        'Geografia' AS materia,
        'carlos.mendes@escola.local' AS email
    UNION ALL
    SELECT
        'Inglês' AS materia,
        'laura.martins@escola.local' AS email
) AS atribuicoes
INNER JOIN materias AS materia
    ON
        materia.nome COLLATE utf8mb4_unicode_ci
            = atribuicoes.materia COLLATE utf8mb4_unicode_ci
INNER JOIN usuarios AS professor
    ON
        professor.email COLLATE utf8mb4_unicode_ci
            = atribuicoes.email COLLATE utf8mb4_unicode_ci
CROSS JOIN turmas AS turma;
