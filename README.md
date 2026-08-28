<div align="center">

# 📚 LongTASK

## Seu assistente para acompanhar notas e desempenho na escola!

![Status](https://img.shields.io/badge/status-em%20desenvolvimento-f2b705)
![Tipo](https://img.shields.io/badge/tipo-Sistema%20Web-blue)
![Segurança](https://img.shields.io/badge/segurança-CSRF%20Protegido-brightgreen)

</div>

---

## 🎯 O que é o LongTASK?

Imagine um lugar onde:
- 📖 **Alunos** conseguem ver suas notas em um único lugar
- 👨‍🏫 **Professores** podem atualizar muitas notas de uma vez (tipo Excel)
- 🏆 **Todos** veem um ranking de desempenho
- 🔒 **Tudo é seguro** - suas informações estão protegidas

Pronto! É exatamente isso que o LongTASK faz!

---

## ✨ O que você pode fazer?

### Para Alunos
✅ Fazer login com seu RA ou email  
✅ Ver todas as suas notas em um lugar  
✅ Acompanhar seu desempenho geral  
✅ Comparar com a turma (ranking)  
✅ Recuperar senha se esquecer  

### Para Professores
✅ Fazer login com suas credenciais  
✅ Importar muitas notas de uma vez (arquivo Excel/CSV)  
✅ Criar e organizar atividades  
✅ Atualizar pontuações rapidinho  
✅ Tudo com segurança garantida  

---

## 🔐 Segurança em Primeiro Lugar

O LongTASK foi feito pensando na sua privacidade:

🔒 **Senhas super protegidas** - não guardamos a senha, guardamos um código único gerado a partir dela  
🛡️ **Proteção contra ataques** - cada ação importante gera um código secreto (CSRF)  
⚠️ **Recuperação de senha segura** - você recebe um link que expira em 30 minutos  
👤 **Você só vê seus dados** - alunos não veem de outros alunos  
🔑 **Papéis diferentes** - alunos e professores têm acesso diferente  

---

## 🗂️ Estrutura do Projeto

```
tcc_ranking/
├── 📄 Páginas visíveis (o que você vê)
│   ├── login.html           → Tela de entrada
│   ├── registro.html        → Fazer uma nova conta
│   ├── dashboard.html       → Painel principal (depois de entrar)
│   ├── recuperar-senha.html → "Esqueci minha senha"
│   └── upload-planilha.html → Professores importam notas
│
├── 🎨 Estilos (cores, fontes, layout)
│   ├── style.css
│   └── style2.css
│
├── ⚙️ Sistema nos bastidores (você não vê)
│   ├── php/
│   │   ├── login.php           → Verifica email e senha
│   │   ├── cadastro.php        → Cria uma nova conta
│   │   ├── dashboard.php       → Busca suas notas
│   │   ├── importar_planilha.php → Processa arquivo de notas
│   │   └── mais 5 arquivos...
│   │
│   ├── javascript/
│   │   └── script.js → Validações e segurança
│   │
│   └── imagens/
│       └── logo.png
│
└── 💾 Dados (Banco de Dados)
    └── banco_de_dados.sql → Estrutura de todas as informações
```

---

## 💾 Banco de Dados Explicado

Pense no banco de dados como fichas em um fichário:

```text
usuarios
turmas
usuarios_turmas
atividades
pontuacoes
professores_turmas
```

📋 **Fichas de Alunos** - Nome, email, RA, senha  
📋 **Fichas de Professores** - Nome, email, credenciais  
📋 **Fichas de Turmas** - Qual turma, quantos alunos  
📋 **Fichas de Atividades** - Nome da atividade, pontos possíveis  
📋 **Fichas de Notas** - Qual aluno, qual atividade, quantos pontos pegou  

Todas essas fichas estão organizadas e ligadas umas às outras. Por isso conseguimos saber: "Qual é a nota total do João na turma 3º A?"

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

## 📊 Etapas do Projeto

O projeto ja utiliza alguns cuidados importantes:

- consultas preparadas para reduzir risco de SQL Injection;
- senhas armazenadas com hash;
- verificacao de senha com `password_verify()`;
- sessoes protegidas com regeneracao de ID;
- cookies de sessão com `HttpOnly` e `SameSite=Lax`;
- importação com verificação de permissão da turma, token CSRF e transação;
- credenciais locais separadas do codigo versionado.

| Etapa | Status | O que é? |
|------|--------|---------|
| 🔐 Login e Senha | ✅ Pronto | Você entra com segurança |
| 👤 Cadastro | ✅ Pronto | Você cria sua conta |
| 🔄 Recuperar Senha | ✅ Pronto | Link seguro para mudar senha |
| 👨‍🎓 Aluno vs Professor | ✅ Pronto | Cada um vê coisas diferentes |
| 📊 Dashboard | ✅ Pronto | Painel com suas informações |
| 📁 Importar Notas | ✅ Pronto | Professor sobe Excel com notas |
| 📚 Turmas | 🏗️ Estrutura pronta | Organizar por salas |
| 📝 Atividades | 🏗️ Estrutura pronta | Criar tarefas e provas |
| 🎯 Pontuações | 🏗️ Estrutura pronta | Guardar todas as notas |
| 🏆 Ranking | 🏗️ Estrutura pronta | Ver quem está na frente |

> A recuperação de senha gera um token seguro, mas o projeto ainda não possui serviço de e-mail configurado. Antes de publicar, integre um provedor SMTP/API no ponto indicado em `php/solicitar_reset.php`; o token não é exibido na tela ou URL por segurança.

---

## 🛠️ Tecnologias "Por Trás das Cortinas"

Você não precisa saber disso, mas se tiver curiosidade:

- **HTML5** - Linguagem que estrutura o site
- **CSS3** - Linguagem que deixa bonito (cores, posição, fontes)
- **JavaScript** - Linguagem que faz o site responder quando você clica
- **PHP** - Linguagem que roda "nos bastidores" (no servidor)
- **MySQL** - Banco de dados onde guardamos tudo

Resumindo: é um site normal, feito com tecnologias padrão, mas muito bem seguro! 🔒

---

## 📞 Dúvidas?

**Este é um projeto de escola (TCC)**, então é normal ter dúvidas!

---

<div align="center">

### 🎓 LongTASK - Feito para facilitar a vida dos alunos

*Um projeto acadêmico com muito ❤️*

</div>
