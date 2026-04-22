============================================================
  PLATAFORMA DE GESTÃO DE ESTÁGIOS FCT
  Projeto PAP - Formação em Contexto de Trabalho
============================================================

ESTRUTURA DO PROJETO:
---------------------
gestao_estagios/
├── login.php                    → Página de login
├── processar_login.php          → Backend autenticação
├── logout.php                   → Terminar sessão
├── verificar_auth.php           → Middleware de autenticação
├── config.php                   → Configuração da base de dados
├── acesso_negado.php            → Página de erro de permissão
├── estrutura_base_dados.sql     → Script SQL para criar a BD
├── adicionar_campo_pausa.sql    → Migração: campo pausa
│
├── css/
│   └── estilo.css               → CSS global partilhado
│
├── aluno/
│   ├── dashboard.php            → Painel principal do aluno
│   ├── estagio.php              → Detalhes do estágio
│   ├── registar_horas.php       → Formulário de registo diário
│   ├── processar_horas.php      → Backend registo de horas
│   ├── ver_horas.php            → Histórico de horas
│   ├── tarefas.php              → Gestão de tarefas
│   ├── relatorios.php           → Relatórios semanais
│   ├── avaliacoes.php           → Ver avaliações do professor
│   ├── perfil.php               → Editar perfil e password
│   ├── notificacoes.php         → Centro de notificações
│   ├── ajuda.php                → FAQ e guia de utilização
│   └── sidebar.php              → Sidebar (include reutilizável)
│
└── professor/
    ├── dashboard.php            → Painel principal do professor
    ├── alunos.php               → Lista todos os alunos
    ├── aluno_detalhe.php        → Detalhe de um aluno/estágio
    ├── estagios.php             → Lista de todos os estágios
    ├── validar_horas.php        → Validar horas dos alunos
    ├── avaliar_relatorios.php   → Avaliar relatórios semanais
    ├── perfil.php               → Perfil do professor
    └── sidebar.php              → Sidebar professor

INSTALAÇÃO (XAMPP):
-------------------
1. Copiar pasta gestao_estagios/ para htdocs/
2. Abrir phpMyAdmin → criar base de dados "gestao_estagios"
3. Importar estrutura_base_dados.sql
4. Importar adicionar_campo_pausa.sql (migração)
5. Aceder a http://localhost/gestao_estagios/login.php

CREDENCIAIS DE TESTE:
---------------------
  Aluno:     aluno@escola.pt     / password123
  Professor: professor@escola.pt / password123

  NOTA: Criar utilizadores com password_hash($password, PASSWORD_DEFAULT)

FLUXO DO SISTEMA:
-----------------
ALUNO:
  → Login → Dashboard → Registar Horas (diário)
  → Registar Tarefas → Submeter Relatório Semanal
  → Consultar Avaliações do professor

PROFESSOR:
  → Login → Dashboard → Ver alunos e progresso
  → Validar Horas → Avaliar Relatórios (com nota 1-5 e feedback)
  → Notificação automática enviada ao aluno após avaliação

TECNOLOGIAS:
------------
  - PHP 8.x + MySQL (via XAMPP)
  - CSS puro (sem frameworks externas)
  - JavaScript vanilla

