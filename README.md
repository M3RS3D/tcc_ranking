# LongTASK

[![Code Integrity](https://github.com/M3RS3D/tcc_ranking/actions/workflows/integrity.yml/badge.svg)](https://github.com/M3RS3D/tcc_ranking/actions/workflows/integrity.yml)

Aplicação web escolar para estudantes acompanharem pontuações e professores acompanharem o ranking das turmas.

## Recursos

- Acesso como aluno ou professor, login por RA ou e-mail e recuperação de senha.
- **Cadastro** de aluno (escolhe a sala) e de professor (código do professor + matéria + salas em que dá aula). Tudo fica no banco.
- **Professor:** lança e corrige notas de atividades feitas em sala para os alunos das matérias e turmas que leciona, e consulta as médias.
- **Aluno:** consulta as atividades em sala, as notas lançadas pelo professor, seu desempenho e sua posição no ranking.
- Pontuações já registradas continuam disponíveis para consulta no ranking e no desempenho.
- Ranking por pontos e desempenho (aluno, sala e escola) usando essas mesmas notas.
- Avatar do aluno, sessões protegidas, consultas preparadas, validação CSRF; layout para telas pequenas.

## Tecnologias

PHP com MySQLi, MySQL, HTML, CSS e JavaScript sem framework. O servidor precisa ter PHP com `mysqli`.

## Instalação local (XAMPP)

1. Instale o XAMPP e, no painel, dê **Start** em **Apache** e **MySQL**.
2. Copie a pasta do projeto para `C:\xampp\htdocs\tcc_ranking`.
3. Copie `php/config.example.php` para `php/config.php` (no XAMPP padrão, usuário `root` e senha vazia já servem). Se você definiu uma senha no MySQL, atualize `senha` em `php/config.php` para usar a mesma credencial.
4. Para uma instalação nova, crie o banco de teste com dados fictícios pelo terminal, na pasta do projeto:
   ```powershell
   C:\xampp\php\php.exe dev\setup_db.php
   ```
   Use `--vazio` para criar só a estrutura. **Esse comando apaga e recria o banco `tcc_ranking`.** Se o banco já existe e você quer manter os dados, pule este passo.
5. Abra `http://localhost/tcc_ranking/`.

Sem XAMPP, com PHP instalado: `php -S 127.0.0.1:8080` na pasta do projeto e abra `http://127.0.0.1:8080/`.

### Contas do banco de teste

As contas, senhas e identificadores abaixo são fictícios e servem somente para
testes locais. Não os reutilize em ambientes reais.

| Perfil | Login | Senha |
|---|---|---|
| Professora (turmas 3º ano A e B) | `laura.martins@escola.local` ou CPF `23456789012` | `Professor#12345` |
| Aluno | `ana.souza@escola.local` (ou `bruno.lima@...`, `carla.ramos@...` etc.) | `Aluno#12345678` |

### Testes automáticos

Com o banco de teste criado e o servidor rodando, execute na pasta do projeto:
```powershell
C:\xampp\php\php.exe tests\smoke_test.php http://localhost/tcc_ranking
```
Se estiver usando `php -S 127.0.0.1:8080`, passe `http://127.0.0.1:8080` como endereço.
Roda verificações HTTP (cadastro, login, ranking, avatar, permissões, turmas, recuperação de senha). Cria usuários `teste_*`, então use só em banco de teste. Para limpar, rode `dev/setup_db.php` de novo; isso apaga e recria todo o banco.

### Recuperação de senha

Com `'email_dev' => true` em `php/config.php` nenhum e-mail é enviado: o link de redefinição é gravado em `php/emails_dev.log`. Em produção use `'email_dev' => false` e configure o envio de e-mail do servidor (função `mail()` do PHP).

### Cadastrar professores

Professores novos se cadastram pela tela de cadastro (aba "Sou professor") com o **código de professor** definido em `'codigo_professor'` no `php/config.php`. O arquivo de exemplo deixa esse campo vazio e o cadastro desabilitado; defina um código privado para habilitá-lo. O teste ponta a ponta também usa esse valor para testar o cadastro de professores. Se o seu `config.php` é antigo, acrescente essa linha.

### Simulação de atividades e pontuações

Em uma instalação nova, `dev/setup_db.php` importa `seed_data.sql` e executa `dev/simular.php` automaticamente. Isso cria atividades, entregas e pontuações fictícias para os alunos.

Em um banco já existente, `dev/setup_db.php` preserva os logins e os demais dados e apenas completa a simulação. Para apagar e recriar tudo deliberadamente, use `php dev/setup_db.php --recriar`.

Para executar ou completar a simulação em um banco existente, abra o PowerShell na pasta do projeto e rode:

```powershell
C:\xampp\php\php.exe dev\simular.php
```

O simulador não apaga o banco. Ele cria atividades demonstrativas que ainda não existem e completa pontuações ausentes para os alunos matriculados nas turmas, incluindo logins novos. Os resultados são reproduzíveis; executar novamente não recria atividades que já foram simuladas.

`seed_data.sql` também gera pontuações aleatórias para alunos quando já existem atividades nas turmas. No fluxo de instalação nova, as atividades ainda não existem durante a importação do seed; nesse caso, as pontuações são geradas pelo `simular.php` logo depois.

Para completar um banco existente com matérias e alunos de demonstração, execute na pasta do projeto:

```powershell
C:\xampp\php\php.exe dev\atualizar_demo.php
```

Esse atualizador é incremental e não recria o banco.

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

**Atenção:** importar `banco_de_dados.sql` diretamente recria o banco `tcc_ranking` e apaga os dados atuais. Faça backup antes. `seed_data.sql` contém só dados e senhas fictícias; não use em produção. Vincule os alunos à turma em `usuarios_turmas` para que recebam pontuações da simulação.

## Banco de dados

O banco guarda contas em `usuarios` (com os campos de aluno e professor separados por tipo), turmas, aulas, atividades e tabelas auxiliares. A tabela `notas` mantém o resumo por aluno (provas, tarefas, simulados e redação) e alimenta o ranking geral. As senhas são armazenadas com hash seguro; CPF é identificador de login, não senha. Existem turmas do 1º ao 5º ano, A e B.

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

- Professores não criam atividades pelo sistema. Eles lançam notas para atividades já cadastradas; essas pontuações alimentam o ranking e as médias.
