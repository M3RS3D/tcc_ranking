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

INSERT INTO usuarios_turmas (usuario_id, turma_id)
SELECT
    u.id AS usuario_id,
    t.id AS turma_id
FROM usuarios AS u
INNER JOIN turmas AS t
    ON (u.email, t.nome) IN (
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
    u.id AS professor_id,
    m.id AS materia_id,
    t.id AS turma_id
FROM usuarios AS u
INNER JOIN materias AS m
    ON m.nome = 'Matemática'
INNER JOIN turmas AS t
    ON t.nome IN ('4º ano A', '4º ano B', '5º ano A', '5º ano B')
WHERE u.email = 'carlos.mendes@escola.local';

INSERT INTO usuarios_turmas (usuario_id, turma_id)
SELECT
    u.id AS usuario_id,
    t.id AS turma_id
FROM usuarios AS u
INNER JOIN turmas AS t
    ON (u.email, t.nome) IN (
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

-- Aulas: professor + materia + sala
INSERT INTO aulas (professor_id, materia_id, turma_id)
SELECT
    u.id AS professor_id,
    m.id AS materia_id,
    t.id AS turma_id
FROM usuarios AS u
INNER JOIN materias AS m
    ON m.nome IN (
        'Matemática',
        'Português',
        'Ciências',
        'História'
    )
INNER JOIN turmas AS t
    ON (u.email, m.nome, t.nome) IN (
        ('carlos.mendes@escola.local', 'Matemática', '1º ano A'),
        ('carlos.mendes@escola.local', 'Matemática', '1º ano B'),
        ('carlos.mendes@escola.local', 'Matemática', '2º ano A'),
        ('carlos.mendes@escola.local', 'Matemática', '3º ano A'),
        ('laura.martins@escola.local', 'Português', '1º ano A'),
        ('laura.martins@escola.local', 'Português', '2º ano A'),
        ('laura.martins@escola.local', 'Português', '2º ano B'),
        ('laura.martins@escola.local', 'Português', '3º ano A'),
        ('laura.martins@escola.local', 'Português', '3º ano B'),
        ('paulo.ribeiro@escola.local', 'Ciências', '1º ano B'),
        ('paulo.ribeiro@escola.local', 'Ciências', '2º ano B'),
        ('paulo.ribeiro@escola.local', 'Ciências', '3º ano A'),
        ('paulo.ribeiro@escola.local', 'Ciências', '3º ano B'),
        ('marta.oliveira@escola.local', 'História', '1º ano A'),
        ('marta.oliveira@escola.local', 'História', '2º ano A'),
        ('marta.oliveira@escola.local', 'História', '3º ano A'),
        ('marta.oliveira@escola.local', 'História', '3º ano B')
    );
