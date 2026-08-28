USE tcc_ranking;

-- Usuários de simulação
INSERT INTO usuarios (nome, ra, email, senha, tipo) VALUES
('Ana Souza', '00001234567891sp', 'ana.souza@escola.local', '$2y$10$f1ULGY8aBZH.o.5XpFEaRe4d3sIrMkqhg3k112DszfS45GggS3Pk2', 'aluno'),
('Bruno Lima', '00009876543212sp', 'bruno.lima@escola.local', '$2y$10$f1ULGY8aBZH.o.5XpFEaRe4d3sIrMkqhg3k112DszfS45GggS3Pk2', 'aluno'),
('Carla Ramos', '00002345678903sp', 'carla.ramos@escola.local', '$2y$10$f1ULGY8aBZH.o.5XpFEaRe4d3sIrMkqhg3k112DszfS45GggS3Pk2', 'aluno'),
('Daniel Costa', '00003456789014sp', 'daniel.costa@escola.local', '$2y$10$f1ULGY8aBZH.o.5XpFEaRe4d3sIrMkqhg3k112DszfS45GggS3Pk2', 'aluno'),
('Eduarda Silva', '00004567890125sp', 'eduarda.silva@escola.local', '$2y$10$f1ULGY8aBZH.o.5XpFEaRe4d3sIrMkqhg3k112DszfS45GggS3Pk2', 'aluno'),
('Felipe Nunes', '00005678901236sp', 'felipe.nunes@escola.local', '$2y$10$f1ULGY8aBZH.o.5XpFEaRe4d3sIrMkqhg3k112DszfS45GggS3Pk2', 'aluno'),
('Gabriela Melo', '00006789012347sp', 'gabriela.melo@escola.local', '$2y$10$f1ULGY8aBZH.o.5XpFEaRe4d3sIrMkqhg3k112DszfS45GggS3Pk2', 'aluno'),
('Helena Alves', '00007890123458sp', 'helena.alves@escola.local', '$2y$10$f1ULGY8aBZH.o.5XpFEaRe4d3sIrMkqhg3k112DszfS45GggS3Pk2', 'aluno'),
('Isabela Ferreira', '00008901234569sp', 'isabela.ferreira@escola.local', '$2y$10$f1ULGY8aBZH.o.5XpFEaRe4d3sIrMkqhg3k112DszfS45GggS3Pk2', 'aluno'),
('Joaquim Pereira', '00009012345670sp', 'joaquim.pereira@escola.local', '$2y$10$f1ULGY8aBZH.o.5XpFEaRe4d3sIrMkqhg3k112DszfS45GggS3Pk2', 'aluno');

-- Turmas e matérias
INSERT INTO turmas (nome, descricao) VALUES
('3º ano A', 'Turma do 3º ano A para ciências, matemática e português'),
('3º ano B', 'Turma do 3º ano B para ciências, matemática e português');

INSERT INTO usuarios_turmas (usuario_id, turma_id) VALUES
(1, 1),
(2, 1),
(3, 1),
(4, 1),
(5, 2),
(6, 2),
(7, 2),
(8, 2),
(9, 2),
(10, 2);

-- Atividades simuladas
INSERT INTO atividades (turma_id, materia, titulo, descricao, pontos_maximos, data_entrega) VALUES
(1, 'Matemática', 'Prova de Frações', 'Responda 20 questões sobre frações e números decimais.', 100, '2026-06-10'),
(1, 'Português', 'Redação sobre Sustentabilidade', 'Escreva um texto argumentativo sobre práticas sustentáveis.', 80, '2026-06-12'),
(1, 'Ciências', 'Relatório de Experimentação', 'Descreva o experimento sobre o ciclo da água.', 70, '2026-06-14'),
(2, 'Matemática', 'Geometria Plana', 'Resolva problemas envolvendo perímetro e área.', 90, '2026-06-11'),
(2, 'Português', 'Interpretação de Texto', 'Leia e responda questões sobre um conto.', 75, '2026-06-13'),
(2, 'Ciências', 'Avaliação de Energia', 'Explique fontes de energia e conservação.', 85, '2026-06-15');

-- Pontuações fictícias
INSERT INTO pontuacoes (usuario_id, atividade_id, pontos) VALUES
(1, 1, 85),
(1, 2, 70),
(1, 3, 55),
(2, 1, 90),
(2, 2, 76),
(2, 3, 60),
(3, 1, 75),
(3, 2, 65),
(3, 3, 50),
(4, 1, 95),
(4, 2, 78),
(4, 3, 62),
(5, 4, 88),
(5, 5, 70),
(5, 6, 80),
(6, 4, 92),
(6, 5, 72),
(6, 6, 83),
(7, 4, 78),
(7, 5, 68),
(7, 6, 77),
(8, 4, 84),
(8, 5, 73),
(8, 6, 79),
(9, 4, 90),
(9, 5, 76),
(9, 6, 82),
(10, 4, 80),
(10, 5, 69),
(10, 6, 75);

-- Professores de exemplo
INSERT INTO usuarios (nome, ra, email, senha, tipo) VALUES
('Prof. Laura Martins', NULL, 'laura.martins@escola.local', '$2y$10$f1ULGY8aBZH.o.5XpFEaRe4d3sIrMkqhg3k112DszfS45GggS3Pk2', 'professor');
