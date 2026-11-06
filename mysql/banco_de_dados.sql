-- Banco de dados do projeto LongTASK.
-- REINICIALIZACAO TOTAL: apaga o banco existente e cria uma estrutura vazia.
-- Faca backup antes de executar.
--
-- Visao geral do modelo:
--   usuarios            alunos, professores e admins (senha com hash bcrypt)
--   turmas              salas (ex.: "1o ano A")
--   usuarios_turmas     em que sala cada ALUNO estuda
--   materias            disciplinas (Matematica, Portugues...)
--   aulas               PROFESSOR + MATERIA + TURMA: quem da qual materia em qual sala
--   atividades          atividade criada por um professor para uma turma/materia
--   questoes            questoes de multipla escolha de cada atividade (com gabarito)
--   entregas            uma entrega por aluno e atividade (acertos, percentual, pontos)
--   respostas           alternativa marcada em cada questao
--   pontuacoes          nota final do aluno por atividade (alimenta ranking e desempenho)
--   recuperacoes_senha  tokens temporarios de redefinicao de senha

DROP DATABASE IF EXISTS tcc_ranking;
CREATE DATABASE tcc_ranking
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE tcc_ranking;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NULL,
    ra VARCHAR(30) NULL UNIQUE,
    cpf CHAR(11) NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    tipo ENUM('aluno', 'professor', 'admin') NOT NULL DEFAULT 'aluno',
    avatar JSON NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS turmas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL UNIQUE,
    descricao TEXT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sala em que o aluno estuda (um aluno pode estar em mais de uma turma).
CREATE TABLE IF NOT EXISTS usuarios_turmas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    turma_id INT NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY usuario_turma_unico (usuario_id, turma_id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (turma_id) REFERENCES turmas(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS materias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL UNIQUE
);

-- Aulas: o professor leciona UMA materia em UMA turma por linha. Um professor
-- pode ter varias linhas (varias salas), e cada sala pode ter professores
-- diferentes para materias diferentes.
CREATE TABLE IF NOT EXISTS aulas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    professor_id INT NOT NULL,
    materia_id INT NOT NULL,
    turma_id INT NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY aula_unica (professor_id, materia_id, turma_id),
    FOREIGN KEY (professor_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (materia_id) REFERENCES materias(id) ON DELETE CASCADE,
    FOREIGN KEY (turma_id) REFERENCES turmas(id) ON DELETE CASCADE
);

-- Atividade criada por um professor para uma turma e materia. O professor so
-- pode criar atividades para combinacoes que existem em "aulas".
-- pontos_maximos = valor da atividade; a nota do aluno e proporcional aos acertos.
CREATE TABLE IF NOT EXISTS atividades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    professor_id INT NULL,
    turma_id INT NOT NULL,
    materia_id INT NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    descricao TEXT NULL,
    pontos_maximos INT NOT NULL DEFAULT 10,
    data_entrega DATE NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (professor_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    FOREIGN KEY (turma_id) REFERENCES turmas(id) ON DELETE CASCADE,
    FOREIGN KEY (materia_id) REFERENCES materias(id) ON DELETE CASCADE,
    INDEX atividades_turma_materia_idx (turma_id, materia_id)
);

-- Questoes de multipla escolha (A a D). "peso" permite questoes que valem mais.
CREATE TABLE IF NOT EXISTS questoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    atividade_id INT NOT NULL,
    ordem INT NOT NULL DEFAULT 1,
    enunciado TEXT NOT NULL,
    alternativa_a VARCHAR(500) NOT NULL,
    alternativa_b VARCHAR(500) NOT NULL,
    alternativa_c VARCHAR(500) NOT NULL,
    alternativa_d VARCHAR(500) NOT NULL,
    correta CHAR(1) NOT NULL,
    peso INT NOT NULL DEFAULT 1,
    FOREIGN KEY (atividade_id) REFERENCES atividades(id) ON DELETE CASCADE,
    INDEX questoes_atividade_idx (atividade_id, ordem)
);

-- Uma entrega por aluno e atividade (sem refazer). Guarda o resultado do calculo.
CREATE TABLE IF NOT EXISTS entregas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    atividade_id INT NOT NULL,
    aluno_id INT NOT NULL,
    acertos INT NOT NULL DEFAULT 0,
    total_questoes INT NOT NULL DEFAULT 0,
    percentual DECIMAL(5,2) NOT NULL DEFAULT 0,
    pontos INT NOT NULL DEFAULT 0,
    enviado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY entrega_unica (atividade_id, aluno_id),
    FOREIGN KEY (atividade_id) REFERENCES atividades(id) ON DELETE CASCADE,
    FOREIGN KEY (aluno_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS respostas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    entrega_id INT NOT NULL,
    questao_id INT NOT NULL,
    alternativa CHAR(1) NULL,
    correta TINYINT(1) NOT NULL DEFAULT 0,
    UNIQUE KEY resposta_unica (entrega_id, questao_id),
    FOREIGN KEY (entrega_id) REFERENCES entregas(id) ON DELETE CASCADE,
    FOREIGN KEY (questao_id) REFERENCES questoes(id) ON DELETE CASCADE
);

-- Nota final do aluno em cada atividade. E gravada junto com a entrega e e a
-- fonte do ranking e do desempenho.
CREATE TABLE IF NOT EXISTS pontuacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    atividade_id INT NOT NULL,
    pontos INT NOT NULL DEFAULT 0,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY usuario_atividade_unico (usuario_id, atividade_id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (atividade_id) REFERENCES atividades(id) ON DELETE CASCADE
);

-- Resumo simples por aluno; esta e a fonte do ranking geral.
CREATE TABLE IF NOT EXISTS notas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL UNIQUE,
    nome VARCHAR(100) NOT NULL,
    ra VARCHAR(30) NOT NULL UNIQUE,
    nota_pp DECIMAL(5,2) NOT NULL DEFAULT 0,
    nota_tarefas DECIMAL(5,2) NOT NULL DEFAULT 0,
    nota_simulado DECIMAL(5,2) NOT NULL DEFAULT 0,
    nota_redacao DECIMAL(5,2) NOT NULL DEFAULT 0,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

CREATE INDEX usuarios_turmas_turma_usuario_idx ON usuarios_turmas (turma_id, usuario_id);

-- Tokens temporarios para recuperacao de senha (30 minutos, uso unico, so o
-- hash do token e armazenado).
CREATE TABLE IF NOT EXISTS recuperacoes_senha (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    token_hash VARCHAR(64) NOT NULL,
    expira_em DATETIME NOT NULL,
    usado_em DATETIME NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX token_hash_idx (token_hash),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- Materias e turmas iniciais (disponiveis no cadastro). Em producao, ajuste a
-- lista de turmas para a realidade da escola.
INSERT INTO materias (nome) VALUES
('Matemática'), ('Português'), ('Ciências'), ('História'), ('Geografia'), ('Inglês');

INSERT INTO turmas (nome, descricao) VALUES
('1º ano A', 'Turma do 1º ano A'),
('1º ano B', 'Turma do 1º ano B'),
('2º ano A', 'Turma do 2º ano A'),
('2º ano B', 'Turma do 2º ano B'),
('3º ano A', 'Turma do 3º ano A'),
('3º ano B', 'Turma do 3º ano B'),
('4º ano A', 'Turma do 4º ano A'), ('4º ano B', 'Turma do 4º ano B'),
('5º ano A', 'Turma do 5º ano A'), ('5º ano B', 'Turma do 5º ano B');
