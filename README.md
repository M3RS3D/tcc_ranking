# LongTASK

Aplicação web escolar para estudantes acompanharem pontuações e professores acompanharem o ranking das turmas.

## Recursos

- Acesso selecionado como aluno ou professor antes do login.
- Login por RA ou e-mail, cadastro estudantil e recuperação de senha.
- Painel do aluno com resumo, desempenho, ranking e editor de avatar.
- Avatar individual com personagem, cabelo, acessório, roupa e cores; aparece ao lado do nome no ranking.
- Professor vê o ranking e o desempenho das turmas sob sua responsabilidade; o aluno vê a própria turma no painel.
- Sessões protegidas, consultas preparadas e validação CSRF nos formulários de alteração.
- Layout adaptado para telas pequenas.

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

### Criar professor em banco real (sem seed)

Para criar o primeiro professor, atualize o tipo da conta e associe as turmas autorizadas:

```sql
UPDATE usuarios SET tipo = 'professor' WHERE email = 'professor@escola.edu.br';

INSERT INTO professores_turmas (professor_id, turma_id)
SELECT u.id, t.id
FROM usuarios u JOIN turmas t ON t.nome = '1A'
WHERE u.email = 'professor@escola.edu.br';
```

**Atenção:** `banco_de_dados.sql` recria o banco `tcc_ranking` e apaga os dados atuais. Faça backup antes. `seed_data.sql` contém só dados e senhas fictícias; não use em produção. Vincule os alunos à turma em `usuarios_turmas`.

## Banco de dados

O esquema contém `usuarios`, `turmas`, `usuarios_turmas`, `professores_turmas`, `atividades`, `pontuacoes` e `recuperacoes_senha`. A configuração do avatar fica no campo JSON `usuarios.avatar`. `seed_data.sql` é opcional e contém credenciais fictícias; não o use em produção.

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

- Não há tela para lançar notas nem administrar turmas/professores; hoje isso é feito direto no banco (veja o SQL acima).
