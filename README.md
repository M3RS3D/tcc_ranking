# LongTASK

Aplicação web escolar para estudantes acompanharem pontuações e professores importarem resultados por turma.

## Recursos

- Acesso selecionado como aluno ou professor antes do login.
- Login por RA ou e-mail, cadastro estudantil e recuperação de senha.
- Painel do aluno com resumo, desempenho, ranking e editor de avatar.
- Avatar individual com personagem, cabelo, acessório, roupa e cores; aparece ao lado do nome no ranking.
- Área do professor com importação de notas, visualização das pontuações das turmas e histórico de arquivos enviados.
- Importação transacional de CSV UTF-8 exportado do Excel, com validação de RA, turma, pontos e cabeçalho.
- Sessões protegidas, consultas preparadas e validação CSRF nos formulários de alteração.
- Layout adaptado para telas pequenas.

## Tecnologias

PHP com MySQLi, MySQL, HTML, CSS e JavaScript sem framework. O servidor precisa ter PHP com `mysqli`; para importação, configure limites de upload compatíveis com 2 MB.

## Instalação local

1. Configure Apache/PHP e MySQL (por exemplo, usando XAMPP).
2. Edite `php/config.example.php` com as credenciais locais e salve uma cópia como `php/config.php`. Esse arquivo não deve ser enviado ao Git.
3. Execute `mysql/banco_de_dados.sql` no MySQL Workbench ou cliente MySQL.
4. Publique a pasta do projeto no diretório servido pelo Apache e abra `index.html`.
5. Cadastre um aluno. Para criar o primeiro professor, atualize o tipo da conta e associe as turmas autorizadas usando as consultas abaixo.

**Atenção:** `banco_de_dados.sql` recria o banco `tcc_ranking` e apaga os dados atuais. Faça uma cópia de segurança antes de executá-lo. A estrutura inicia vazia; `mysql/seed_data.sql` contém apenas dados fictícios opcionais para desenvolvimento.

### Autorizar um professor

Depois de cadastrar a conta e criar a turma:

```sql
UPDATE usuarios SET tipo = 'professor' WHERE email = 'professor@escola.edu.br';

INSERT INTO professores_turmas (professor_id, turma_id)
SELECT u.id, t.id
FROM usuarios u JOIN turmas t ON t.nome = '1A'
WHERE u.email = 'professor@escola.edu.br';
```

Vincule os alunos à turma em `usuarios_turmas`. Um professor só pode importar resultados para turmas registradas em `professores_turmas`.

## Importar notas

No Excel, salve/exporte a planilha como **CSV UTF-8**. O envio aceita até 2 MB e 1000 linhas de dados. Use vírgula ou ponto e vírgula como separador e este cabeçalho, nesta ordem:

```text
ra,materia,atividade,pontos,pontos_maximos,turma,data_entrega
0000123456789XSP,Matemática,Prova 1,8,10,1A,2026-08-28
```

`ra`, `materia`, `atividade`, `pontos` e `turma` são obrigatórios. `pontos_maximos` pode ficar vazio (nesse caso, recebe o valor de `pontos`) e `data_entrega` pode ficar vazio. A data, quando fornecida, usa `AAAA-MM-DD`. Cada turma deve existir e estar associada ao professor; cada aluno deve ter RA e vínculo com essa turma. Qualquer linha inválida cancela o arquivo inteiro. Reenvios da mesma atividade atualizam a pontuação. O sistema guarda metadados do arquivo e quantidade de notas importadas, não uma cópia do arquivo original.

## Banco de dados

O esquema contém `usuarios`, `turmas`, `usuarios_turmas`, `professores_turmas`, `atividades`, `pontuacoes`, `recuperacoes_senha` e `arquivos_planilhas`. A configuração do avatar fica no campo JSON `usuarios.avatar`. `seed_data.sql` é opcional e contém credenciais fictícias; não o use em produção.

## Estrutura

```text
css/                 Estilos das páginas
imagens/             Logotipo
javascript/          Validação de formulários e chamadas à API
mysql/               Esquema e dados fictícios opcionais
pages/               Seleção de perfil, login, cadastro e painéis
php/                 Autenticação, autorização e endpoints
```

## Limites atuais

- A planilha deve ser exportada como CSV UTF-8; arquivos `.xlsx` diretamente não são processados.
- Turmas e vínculos de professor são configurados no banco por um administrador.
- O fluxo de envio registra o nome/tamanho do arquivo e o número de linhas importadas; não mantém o binário enviado.
