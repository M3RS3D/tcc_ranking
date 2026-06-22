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
```

Essa estrutura permite relacionar usuarios com turmas, associar atividades a grupos e calcular pontuacoes para formar rankings.

---

## Seguranca

O projeto ja utiliza alguns cuidados importantes:

- consultas preparadas para reduzir risco de SQL Injection;
- senhas armazenadas com hash;
- verificacao de senha com `password_verify()`;
- sessoes protegidas com regeneracao de ID;
- credenciais locais separadas do codigo versionado.

---

## Roadmap

- [x] Estrutura inicial do projeto
- [x] Conexao com banco de dados
- [x] Script SQL inicial
- [x] Login com sessao
- [x] Cadastro no back-end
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
