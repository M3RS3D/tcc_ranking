-- Banco de dados do projeto LongTASK.
-- Execute este arquivo no MySQL Workbench para criar a estrutura inicial.

CREATE DATABASE IF NOT EXISTS tcc_ranking
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE tcc_ranking;

-- Tabela de usuarios do sistema.
-- Ela e usada pelo cadastro.php e pelo login.php.
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NULL,
    ra VARCHAR(30) NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    tipo ENUM('aluno', 'professor', 'admin') NOT NULL DEFAULT 'aluno',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de turmas.
-- Serve para organizar alunos e atividades por sala/grupo.
CREATE TABLE IF NOT EXISTS turmas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    descricao TEXT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Relaciona usuarios com turmas.
-- Um usuario pode participar de mais de uma turma.
CREATE TABLE IF NOT EXISTS usuarios_turmas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    turma_id INT NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY usuario_turma_unico (usuario_id, turma_id),

    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE CASCADE,

    FOREIGN KEY (turma_id) REFERENCES turmas(id)
        ON DELETE CASCADE
);

-- Define quais turmas cada professor pode administrar. Somente um administrador
-- deve preencher esta tabela; ela impede que um professor envie notas de outra turma.
CREATE TABLE IF NOT EXISTS professores_turmas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    professor_id INT NOT NULL,
    turma_id INT NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY professor_turma_unico (professor_id, turma_id),
    FOREIGN KEY (professor_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (turma_id) REFERENCES turmas(id) ON DELETE CASCADE
);

-- Tabela de atividades escolares.
-- Cada atividade pode pertencer a uma turma e pode valer uma quantidade de pontos.
CREATE TABLE IF NOT EXISTS atividades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    turma_id INT NULL,
    materia VARCHAR(100) NULL,
    titulo VARCHAR(150) NOT NULL,
    descricao TEXT NULL,
    pontos_maximos INT NOT NULL DEFAULT 0,
    data_entrega DATE NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (turma_id) REFERENCES turmas(id)
        ON DELETE SET NULL
);

-- Caso o banco ja exista sem a coluna materia, esta linha atualiza a tabela.
ALTER TABLE atividades
    ADD COLUMN IF NOT EXISTS materia VARCHAR(100) NULL AFTER turma_id;

-- Tabela de pontuacoes.
-- Guarda quantos pontos cada usuario recebeu em cada atividade.
CREATE TABLE IF NOT EXISTS pontuacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    atividade_id INT NOT NULL,
    pontos INT NOT NULL DEFAULT 0,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY usuario_atividade_unico (usuario_id, atividade_id),

    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE CASCADE,

    FOREIGN KEY (atividade_id) REFERENCES atividades(id)
        ON DELETE CASCADE
);

-- Tokens temporarios para recuperacao de senha.
-- O token real nao e salvo; apenas o hash dele fica no banco.
CREATE TABLE IF NOT EXISTS recuperacoes_senha (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    token_hash VARCHAR(64) NOT NULL,
    expira_em DATETIME NOT NULL,
    usado_em DATETIME NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX token_hash_idx (token_hash),

    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE CASCADE
);

-- Exemplo de consulta para montar um ranking geral.
-- Use apenas para testar depois que existirem usuarios e pontuacoes cadastrados.
--
-- SELECT
--     u.id,
--     u.nome,
--     u.email,
--     SUM(p.pontos) AS total_pontos
-- FROM usuarios u
-- LEFT JOIN pontuacoes p ON p.usuario_id = u.id
-- GROUP BY u.id, u.nome, u.email
-- ORDER BY total_pontos DESC;
