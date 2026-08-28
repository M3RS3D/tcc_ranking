<div align="center">

# LongTASK

### Sistema de gerenciamento e ranking de atividades escolares

![Status](https://img.shields.io/badge/status-em%20desenvolvimento-f2b705)
![PHP](https://img.shields.io/badge/PHP-back--end-777bb4)
![MySQL](https://img.shields.io/badge/MySQL-database-4479a1)
![TCC](https://img.shields.io/badge/projeto-TCC-2ea44f)

</div>

---

## Sobre

O **LongTASK** e um sistema web desenvolvido para auxiliar no acompanhamento de atividades escolares, organizando usuarios, turmas, atividades, pontuacoes e ranking de desempenho.

O projeto esta sendo construido como parte de um TCC, com foco em autenticacao, estrutura de banco de dados e futuras funcionalidades de gerenciamento academico.

---

## Visao Geral

```text
Login seguro -> Area protegida -> Atividades -> Pontuacoes -> Ranking
```

O sistema possui uma base inicial de back-end em PHP, com conexao ao MySQL, sessoes de usuario e estrutura preparada para evoluir para um ambiente completo de acompanhamento escolar.

---

## Stack

| Camada | Tecnologias |
|---|---|
| Front-end | HTML5, CSS3, JavaScript |
| Back-end | PHP |
| Banco de dados | MySQL |
| Ambiente local | Apache / XAMPP |
| Modelagem | MySQL Workbench |

---

## Modulos Do Projeto

| Modulo | Status | Descricao |
|---|---:|---|
| Login | Em andamento | Autenticacao de usuarios com sessao |
| Cadastro | Em andamento | Cadastro com senha protegida por hash |
| Usuarios | Estruturado | Base para alunos, professores e administradores |
| Turmas | Planejado | Organizacao de grupos/salas |
| Atividades | Planejado | Controle de tarefas escolares |
| Pontuacoes | Planejado | Registro de pontos por atividade |
| Ranking | Planejado | Classificacao por desempenho |

---

## Estrutura

```text
tcc_ranking/
|-- css/
|-- javascript/
|-- php/
|-- banco_de_dados.sql
|-- index.html
|-- index2.php
`-- README.md
```

---

## Banco De Dados

O modelo inicial foi pensado para sustentar as principais entidades do sistema:

```text
usuarios
turmas
usuarios_turmas
atividades
pontuacoes
professores_turmas
```

Essa estrutura permite relacionar usuarios com turmas, associar atividades a grupos e calcular pontuacoes para formar rankings.

### Importação de notas por professores

Após executar novamente `banco_de_dados.sql`, cadastre o professor e vincule-o às turmas que ele pode administrar. Essa configuração deve ser feita por um administrador do banco:

```sql
UPDATE usuarios SET tipo = 'professor' WHERE email = 'professor@escola.edu.br';

INSERT INTO professores_turmas (professor_id, turma_id)
SELECT u.id, t.id
FROM usuarios u, turmas t
WHERE u.email = 'professor@escola.edu.br' AND t.nome = '1A';
```

Os alunos também precisam estar vinculados à mesma turma em `usuarios_turmas`. Depois de entrar novamente, o professor verá a área de importação no painel. O arquivo deve ser CSV UTF-8, separado por vírgula ou ponto e vírgula, com este cabeçalho exato:

```text
ra,materia,atividade,pontos,pontos_maximos,turma,data_entrega
0000123456789XSP,Matemática,Prova 1,8,10,1A,2026-08-28
```

O envio é limitado a 2 MB/1000 linhas e é atômico: se uma linha tiver aluno, turma ou dados inválidos, nenhuma nota do arquivo é gravada.

---

## Seguranca

O projeto ja utiliza alguns cuidados importantes:

- consultas preparadas para reduzir risco de SQL Injection;
- senhas armazenadas com hash;
- verificacao de senha com `password_verify()`;
- sessoes protegidas com regeneracao de ID;
- cookies de sessão com `HttpOnly` e `SameSite=Lax`;
- importação com verificação de permissão da turma, token CSRF e transação;
- credenciais locais separadas do codigo versionado.

> A recuperação de senha gera um token seguro, mas o projeto ainda não possui serviço de e-mail configurado. Antes de publicar, integre um provedor SMTP/API no ponto indicado em `php/solicitar_reset.php`; o token não é exibido na tela ou URL por segurança.

---

## Roadmap

- [x] Estrutura inicial do projeto
- [x] Conexao com banco de dados
- [x] Script SQL inicial
- [x] Login com sessao
- [ ] Cadastro no back-end
- [ ] Tela visual de cadastro
- [ ] Logout
- [ ] Area de atividades
- [ ] Sistema de pontuacao
- [ ] Tela de ranking
- [ ] Painel administrativo

---

<div align="center">

**LongTASK**  
Projeto academico em desenvolvimento.

</div>
