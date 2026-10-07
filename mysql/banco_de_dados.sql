-- Banco de dados do projeto LongTASK.
-- REINICIALIZAÇÃO TOTAL: execute este arquivo para apagar o banco existente
-- e criar uma estrutura vazia. Exporte/backup os dados antes de executar.
-- Atualizado em junho de 2026 com suporte a papéis de usuário e recuperação de senha.
-- 
-- Recursos de segurança implementados:
-- - Senhas com hash bcrypt (PASSWORD_DEFAULT do PHP)
-- - Proteção CSRF com tokens de sessão (gerados em gerar_csrf_token.php)
-- - Diferenciação de papéis: aluno, professor, admin
-- - Recuperação segura de senha com tokens com expiração

DROP DATABASE IF EXISTS tcc_ranking;
CREATE DATABASE tcc_ranking
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE tcc_ranking;

-- Tabela de usuarios do sistema.
-- Ela e usada pelo cadastro.php e pelo login.php.
-- 
-- Colunas importantes:
--   - ra: Registro Academico (formato: 0000123456789Xsp)
--   - tipo: Diferencia o tipo de usuario:
--     * 'aluno': Estudante normal (acesso dashboard leitura)
--     * 'professor': Pode importar planilhas CSV com notas
--     * 'admin': Administrador (futuro)
--   - senha: Hash bcrypt (min 12 chars, maiuscula, numero, simbolo)
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NULL,
    ra VARCHAR(30) NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    tipo ENUM('aluno', 'professor', 'admin') NOT NULL DEFAULT 'aluno',
    avatar JSON NULL,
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

-- Indices das consultas exibidas no painel e na importacao de notas.
CREATE INDEX atividades_turma_materia_titulo_idx ON atividades (turma_id, materia, titulo);
CREATE INDEX usuarios_turmas_turma_usuario_idx ON usuarios_turmas (turma_id, usuario_id);
CREATE INDEX professores_turmas_turma_professor_idx ON professores_turmas (turma_id, professor_id);

-- Tokens temporarios para recuperacao de senha.
-- Implementa reset seguro de senha com expiração.
-- 
-- Fluxo de funcionamento:
--   1. Usuario clica em "Recuperar senha" (recuperar-senha.html)
--   2. solicitar_reset.php gera um token aleatorio (32 bytes)
--   3. Salva o HASH do token aqui (não o token real)
--   4. Envia link para email com token real (só existe localmente)
--   5. Usuario acessa nova-senha.html?token=ABC123
--   6. redefinir_senha.php valida token e muda senha
--   7. Marca como usado_em = NOW() para invalidar
--   
-- Segurança:
--   - Tokens expiram em 30 minutos
--   - Apenas hash é armazenado (não o token real)
--   - Tokens só podem ser usados uma vez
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

-- Histórico de arquivos enviados pelos professores. Não armazena o conteúdo
-- original; registra metadados e resumo da importação para auditoria.
CREATE TABLE IF NOT EXISTS arquivos_planilhas (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    professor_id INT NOT NULL,
    nome_arquivo VARCHAR(255) NOT NULL,
    tamanho_bytes INT UNSIGNED NOT NULL,
    linhas_importadas INT UNSIGNED NOT NULL DEFAULT 0,
    enviado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (professor_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX arquivos_professor_data_idx (professor_id, enviado_em)
);

-- =============================================================================
-- QUERIES UTEIS PARA TESTES
-- =============================================================================
--
-- Exemplo 1: Ranking geral de alunos por pontuação total
-- Use apenas para testar depois que existirem usuarios e pontuacoes cadastrados.
--
-- SELECT
--     u.id,
--     u.nome,
--     u.email,
--     u.tipo,
--     COUNT(p.id) AS total_atividades,
--     SUM(p.pontos) AS total_pontos
-- FROM usuarios u
-- LEFT JOIN pontuacoes p ON p.usuario_id = u.id
-- WHERE u.tipo = 'aluno'
-- GROUP BY u.id, u.nome, u.email, u.tipo
-- ORDER BY total_pontos DESC;
--
-- Exemplo 2: Atividades por turma
--
-- SELECT
--     t.id,
--     t.nome,
--     COUNT(a.id) AS total_atividades
-- FROM turmas t
-- LEFT JOIN atividades a ON a.turma_id = t.id
-- GROUP BY t.id, t.nome;
--
-- Exemplo 3: Professores cadastrados
--
-- SELECT id, nome, email, ra, criado_em
-- FROM usuarios
-- WHERE tipo = 'professor'
-- ORDER BY criado_em DESC;
--
-- Exemplo 4: Tokens de reset pendentes (não usados e não expirados)
--
-- SELECT
--     rs.id,
--     u.nome,
--     u.email,
--     rs.expira_em,
--     TIMEDIFF(rs.expira_em, NOW()) AS tempo_restante
-- FROM recuperacoes_senha rs
-- JOIN usuarios u ON u.id = rs.usuario_id
-- WHERE rs.usado_em IS NULL AND rs.expira_em >= NOW();
