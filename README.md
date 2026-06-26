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

O projeto esta sendo construido como parte de um TCC, com foco em:
- **Autenticacao segura** com proteção CSRF
- **Diferenciacão de papéis** (aluno vs. professor)
- **Importacao em lote** via CSV para professores
- **Estrutura de banco de dados** relacional
- **Ranking dinamico** de desempenho estudantil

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
| Login | ✅ Completo | Autenticacao com CSRF, sessao segura e bcrypt |
| Cadastro | ✅ Completo | Registro de alunos com validacao de dados |
| Recuperacao de Senha | ✅ Completo | Reset seguro com token e CSRF |
| Usuarios (Aluno/Professor) | ✅ Completo | Diferenciacao de papéis e permissoes |
| Dashboard | ✅ Completo | Painel dinamico por tipo de usuario |
| Importacao CSV | ✅ Completo | Upload de planilhas para professores |
| Turmas | ✅ Estruturado | Organizacao de grupos/salas |
| Atividades | ✅ Estruturado | Controle de tarefas escolares |
| Pontuacoes | ✅ Estruturado | Registro de pontos por atividade |
| Ranking | ✅ Estruturado | Classificacao dinamica por desempenho |

---

## Estrutura

```text
tcc_ranking/
|-- css/
|   |-- style.css          (estilos principais)
|   `-- style2.css         (estilos adicionais)
|-- javascript/
|   `-- script.js          (validacoes, CSRF, funcionalidades)
|-- php/
|   |-- conexao.php        (conexao com banco de dados)
|   |-- login.php          (autenticacao)
|   |-- cadastro.php       (registro de usuarios)
|   |-- session_status.php (verificacao de sessao)
|   |-- solicitar_reset.php          (reset de senha)
|   |-- redefinir_senha.php          (nova senha)
|   |-- gerar_csrf_token.php         (tokens autenticados)
|   |-- gerar_csrf_token_publico.php (tokens publicos)
|   |-- importar_planilha.php        (upload CSV)
|   `-- validacao.php      (funcoes de validacao)
|-- pages/
|   |-- login.html                  (formulario de login)
|   |-- registro.html               (formulario de cadastro)
|   |-- dashboard.html              (painel principal)
|   |-- recuperar-senha.html        (reset de senha)
|   |-- nova-senha.html             (nova senha)
|   `-- upload-planilha.html        (import CSV)
|-- imagens/
|   `-- logo.png
|-- banco_de_dados.sql     (schema inicial)
|-- EXPLICACAO_CSRF.txt    (documentacao de seguranca)
|-- index.html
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

O projeto implementa multiplas camadas de protecao:

### Autenticacao & Sessoes
- Senhas armazenadas com **bcrypt** (PASSWORD_DEFAULT)
- Verificacao com `password_verify()` contra timing attacks
- Sessoes regeneradas apos login para impedir fixacao
- Cookies de sessao com configuracoes seguras

### Protecao Contra Ataques
- **CSRF (Cross-Site Request Forgery)**: Tokens unicos por sessao em todos os formularios
- **SQL Injection**: Consultas preparadas com bind_param() em todos os queries
- **XSS**: Sanitizacao de inputs e validacao rigorosa

### Validacao de Dados
- Email: RFC 5322 compliant
- RA (Registro Academico): Formato esperado 0000123456789Xsp
- Senha: Minimo 12 caracteres, maiuscula, numero, simbolo especial
- Arquivo CSV: Validacao de headers e tipo MIME

### Controle de Acesso
- Verificacao de `usuario_tipo` para diferenciar aluno/professor
- Bloqueio de acesso direto a paginas restringidas
- Validacao de tokens em operacoes sensveis (reset, upload)

### Credenciais
- Config.php com dados sensveis fora do versionamento
- .gitignore protege arquivos locais

Para detalhes tecnicos, veja **EXPLICACAO_CSRF.txt**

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
