# LongTASK

Aplicação web escolar para estudantes acompanharem pontuações e professores acompanharem o ranking das turmas.

## Recursos

- Acesso como aluno ou professor, login por RA ou e-mail e recuperação de senha.
- **Cadastro** de aluno (escolhe a sala) e de professor (código do professor + matéria + salas em que dá aula). Tudo fica no banco.
- **Professor:** acompanha as atividades existentes, vê relatórios (média, nota por aluno, % de acerto por questão) e a média dos alunos por matéria e sala. A criação de novas atividades está desativada.
- **Aluno:** vê as atividades da sua sala, responde (uma entrega por atividade, antes do prazo) e vê acertos, nota e gabarito.
- **Cálculos** (em `php/calculos.php`): percentual = peso dos acertos ÷ peso total; pontos = percentual × pontos da atividade; média = soma dos pontos ÷ soma dos pontos máximos das atividades entregues ou com prazo vencido (atividade vencida sem entrega conta 0).
- Ranking por pontos e desempenho (aluno, sala e escola) usando essas mesmas notas.
- Avatar do aluno, sessões protegidas, consultas preparadas, validação CSRF; layout para telas pequenas.

## Tecnologias

PHP com MySQLi, MySQL, HTML, CSS e JavaScript sem framework. O servidor precisa ter PHP com `mysqli`.

## Instalação local (XAMPP)

1. Instale o XAMPP e, no painel, dê **Start** em **Apache** e **MySQL**.
2. Copie a pasta do projeto para `C:\xampp\htdocs\tcc_ranking`.
3. Copie `php/config.example.php` para `php/config.php` (no XAMPP padrão, usuário `root` e senha vazia já servem).
4. Crie o banco de teste, com dados fictícios, pelo terminal na pasta do projeto:
   ```
   C:\xampp\php\php.exe dev/setup_db.php
   ```
   (use `--vazio` para criar só a estrutura). **Isso apaga e recria o banco `tcc_ranking`.**
5. Abra `http://localhost/tcc_ranking/`.

Sem XAMPP, com PHP instalado: `php -S 127.0.0.1:8080` na pasta do projeto e abra `http://127.0.0.1:8080/`.

### Contas do banco de teste

| Perfil | Login | Senha |
|---|---|---|
| Professor (turmas 3º ano A e B) | `laura.martins@escola.local` | `Professor#12345` |
| Aluno | `ana.souza@escola.local` (ou `bruno.lima@...`, `carla.ramos@...` etc.) | `Aluno#12345678` |

### Testes automáticos

Com o banco de teste criado e o servidor rodando:
```
php tests/smoke_test.php http://127.0.0.1:8080
```
Roda verificações HTTP (cadastro, login, ranking, avatar, permissões, turmas, recuperação de senha). Cria usuários `teste_*`, então use só em banco de teste; para limpar, rode `dev/setup_db.php` de novo.

### Recuperação de senha

Com `'email_dev' => true` em `php/config.php` nenhum e-mail é enviado: o link de redefinição é gravado em `php/emails_dev.log`. Em produção use `'email_dev' => false` e configure o envio de e-mail do servidor (função `mail()` do PHP).

### Cadastrar professores

Professores novos se cadastram pela tela de cadastro (aba "Sou professor") com o **código de professor** definido em `'codigo_professor'` no `php/config.php` (troque o padrão `PROF2026` e entregue só aos professores). Se o seu `config.php` é antigo, acrescente essa linha.

### Simulação completa

`php dev/setup_db.php` já cria 28 usuários, 6 salas, 6 matérias, 17 aulas e roda `dev/simular.php`: 51 atividades com 204 questões e 162 entregas de alunos, corrigidas pelas mesmas funções do site. Os prazos são calculados a partir do dia em que você roda; rode de novo para "renovar" as datas.

### Criar professor direto no banco (sem usar o cadastro)

Para criar o primeiro professor, atualize o tipo da conta e associe as turmas autorizadas:

```sql
UPDATE usuarios SET tipo = 'professor' WHERE email = 'professor@escola.edu.br';

INSERT INTO aulas (professor_id, materia_id, turma_id)
SELECT u.id, m.id, t.id
FROM usuarios u
JOIN materias m ON m.nome = 'Matemática'
JOIN turmas t ON t.nome = '1º ano A'
WHERE u.email = 'professor@escola.edu.br';
```

**Atenção:** `banco_de_dados.sql` recria o banco `tcc_ranking` e apaga os dados atuais. Faça backup antes. `seed_data.sql` contém só dados e senhas fictícias; não use em produção. Vincule os alunos à turma em `usuarios_turmas`.

## Banco de dados

O esquema contém `usuarios`, `turmas`, `usuarios_turmas`, `materias`, `aulas` (professor + matéria + sala), `atividades`, `questoes`, `entregas`, `respostas`, `pontuacoes` e `recuperacoes_senha`. A configuração do avatar fica no campo JSON `usuarios.avatar`.

## Estrutura

```text
css/                 Estilos das páginas
imagens/             Logotipo
javascript/          Validação de formulários e chamadas à API
mysql/               Esquema e dados fictícios opcionais
pages/               Seleção de perfil, login, cadastro e painéis
dev/                 setup_db.php: cria o banco de teste
tests/               smoke_test.php: testes automáticos
php/                 Autenticação, autorização e endpoints
```

## Limites atuais

- Não há tela para criar atividades, lançar notas nem administrar turmas/professores; hoje isso é feito direto no banco (veja o SQL acima). Atividades já existentes continuam disponíveis para os alunos e para consulta dos professores.
