-- ============================================================
-- BASE DE DADOS — Gestão de Estágios FCT
-- Escola Secundária de Peniche
-- ============================================================
--
-- Como usar:
--   1. Abre o phpMyAdmin
--   2. Cria uma base de dados chamada "gestao_estagios"
--   3. Selecciona essa base de dados
--   4. Clica em "Importar" e escolhe este ficheiro
--
-- ATENÇÃO: Executa as tabelas pela ordem em que estão aqui.
-- As tabelas com FOREIGN KEY têm de existir depois das que referencia.
-- Ordem: cursos → turmas → utilizadores → alunos/professores
--        → empresas → estagios → (tabelas dependentes)
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- CURSOS
-- Cursos profissionais da escola (ex: Técnico de Informática)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cursos (
    id_curso    INT          AUTO_INCREMENT PRIMARY KEY,
    nome_curso  VARCHAR(150) NOT NULL,
    descricao   TEXT,
    ativo       TINYINT(1)   NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- TURMAS
-- Cada turma pertence a um curso e tem um ano lectivo
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS turmas (
    id_turma    INT          AUTO_INCREMENT PRIMARY KEY,
    id_curso    INT          NOT NULL,
    nome_turma  VARCHAR(50)  NOT NULL,
    ano_letivo  VARCHAR(10)  NOT NULL  COMMENT 'Ex: 2024/2025',
    ativo       TINYINT(1)   NOT NULL DEFAULT 1,
    FOREIGN KEY (id_curso) REFERENCES cursos(id_curso) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- UTILIZADORES
-- Tabela central de autenticação (alunos, professores, admins)
-- As empresas têm a sua própria tabela separada
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS utilizadores (
    id_utilizador  INT          AUTO_INCREMENT PRIMARY KEY,
    email          VARCHAR(150) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    nome_completo  VARCHAR(150) NOT NULL,
    tipo_utilizador ENUM('aluno','professor','admin') NOT NULL,
    ativo          TINYINT(1)   NOT NULL DEFAULT 1,
    data_registo   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ultimo_acesso  DATETIME     DEFAULT NULL,
    INDEX (email),
    INDEX (tipo_utilizador)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- ALUNOS
-- Informação extra do aluno (ligado a um utilizador e a uma turma)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS alunos (
    id_aluno        INT         AUTO_INCREMENT PRIMARY KEY,
    id_utilizador   INT         NOT NULL UNIQUE,
    id_turma        INT         NOT NULL,
    numero_aluno    VARCHAR(20) NOT NULL,
    data_nascimento DATE        DEFAULT NULL,
    telemovel       VARCHAR(20) DEFAULT NULL,
    FOREIGN KEY (id_utilizador) REFERENCES utilizadores(id_utilizador) ON DELETE CASCADE,
    FOREIGN KEY (id_turma)      REFERENCES turmas(id_turma)            ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- PROFESSORES
-- Informação extra do professor orientador
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS professores (
    id_professor  INT         AUTO_INCREMENT PRIMARY KEY,
    id_utilizador INT         NOT NULL UNIQUE,
    departamento  VARCHAR(100) DEFAULT NULL,
    telemovel     VARCHAR(20)  DEFAULT NULL,
    FOREIGN KEY (id_utilizador) REFERENCES utilizadores(id_utilizador) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- EMPRESAS
-- Entidades de acolhimento (têm login próprio, separado dos utilizadores)
-- Estado: pendente → ativa / rejeitada
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS empresas (
    id_empresa       INT          AUTO_INCREMENT PRIMARY KEY,
    nome_empresa     VARCHAR(150) NOT NULL,
    nif              VARCHAR(20)  DEFAULT NULL,
    area_atividade   VARCHAR(100) DEFAULT NULL,
    morada           VARCHAR(200) DEFAULT NULL,
    codigo_postal    VARCHAR(20)  DEFAULT NULL,
    localidade       VARCHAR(100) DEFAULT NULL,
    telefone         VARCHAR(20)  DEFAULT NULL,
    email_contacto   VARCHAR(150) NOT NULL UNIQUE,
    nome_responsavel VARCHAR(150) DEFAULT NULL,
    password_hash    VARCHAR(255) DEFAULT NULL,
    estado           ENUM('pendente','ativa','rejeitada') NOT NULL DEFAULT 'pendente',
    ativo            TINYINT(1)   NOT NULL DEFAULT 0,
    data_registo     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ultimo_acesso    DATETIME     DEFAULT NULL,
    INDEX (email_contacto),
    INDEX (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- ESTÁGIOS
-- Registo de cada estágio FCT (liga aluno + empresa + professor)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS estagios (
    id_estagio              INT  AUTO_INCREMENT PRIMARY KEY,
    id_aluno                INT  NOT NULL,
    id_empresa              INT  NOT NULL,
    id_professor_orientador INT  NOT NULL,
    data_inicio             DATE NOT NULL,
    data_fim                DATE NOT NULL,
    horas_totais_previstas  INT  NOT NULL DEFAULT 210  COMMENT 'Total de horas FCT previstas',
    minutos_pausa           INT  NOT NULL DEFAULT 30   COMMENT 'Minutos de pausa por dia',
    descricao_funcoes       TEXT DEFAULT NULL,
    estado                  ENUM('planeado','em_curso','concluido','cancelado') NOT NULL DEFAULT 'planeado',
    FOREIGN KEY (id_aluno)                REFERENCES alunos(id_aluno)           ON DELETE RESTRICT,
    FOREIGN KEY (id_empresa)              REFERENCES empresas(id_empresa)        ON DELETE RESTRICT,
    FOREIGN KEY (id_professor_orientador) REFERENCES professores(id_professor)   ON DELETE RESTRICT,
    INDEX (id_aluno),
    INDEX (id_empresa),
    INDEX (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- REGISTOS DE HORAS
-- O aluno regista as horas trabalhadas diariamente
-- O professor valida cada registo
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS registos_horas (
    id_registo        INT          AUTO_INCREMENT PRIMARY KEY,
    id_estagio        INT          NOT NULL,
    data_registo      DATE         NOT NULL,
    hora_entrada      TIME         DEFAULT NULL,
    hora_saida        TIME         DEFAULT NULL,
    horas_trabalhadas DECIMAL(4,1) NOT NULL,
    observacoes       TEXT         DEFAULT NULL,
    validado          TINYINT(1)   NOT NULL DEFAULT 0,
    validado_por      INT          DEFAULT NULL  COMMENT 'id_utilizador do professor',
    data_validacao    DATETIME     DEFAULT NULL,
    data_criacao      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_estagio) REFERENCES estagios(id_estagio) ON DELETE CASCADE,
    INDEX (id_estagio),
    INDEX (data_registo),
    INDEX (validado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- RELATORIOS SEMANAIS (Ficha de Atividades — IMP_FCT_07.06)
-- Ficha semanal preenchida pelo aluno e avaliada pelo professor
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS relatorios_semanais (
    id_relatorio              INT          AUTO_INCREMENT PRIMARY KEY,
    id_estagio                INT          NOT NULL,
    numero_semana             INT          NOT NULL,
    data_inicio_semana        DATE         NOT NULL,
    data_fim_semana           DATE         NOT NULL,
    -- Campos da ficha IMP_FCT_07.06
    objetivos_perfil          TEXT         DEFAULT NULL  COMMENT 'Coluna 1: Objetivos do Perfil de Desempenho',
    resumo_atividades         TEXT         NOT NULL      COMMENT 'Coluna 2: Atividades Realizadas',
    autoavaliacao_nota        TINYINT UNSIGNED DEFAULT NULL COMMENT 'Coluna 3: Autoavaliação /20',
    -- Campos legacy (mantidos por compatibilidade)
    aprendizagens             TEXT         DEFAULT NULL,
    dificuldades              TEXT         DEFAULT NULL,
    objetivos_proxima_semana  TEXT         DEFAULT NULL,
    horas_totais_semana       DECIMAL(4,1) DEFAULT NULL,
    -- Estado e avaliação do professor
    estado                    ENUM('rascunho','submetido','aprovado','necessita_revisao') NOT NULL DEFAULT 'rascunho',
    avaliacao_professor       TINYINT UNSIGNED DEFAULT NULL COMMENT 'Nota 1-5 do professor',
    feedback_professor        TEXT         DEFAULT NULL,
    avaliado_por              INT          DEFAULT NULL  COMMENT 'id_professor',
    data_avaliacao            DATETIME     DEFAULT NULL,
    data_submissao            DATETIME     DEFAULT NULL,
    FOREIGN KEY (id_estagio) REFERENCES estagios(id_estagio) ON DELETE CASCADE,
    INDEX (id_estagio),
    INDEX (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- AVALIAÇÕES FCT (Ficha de Avaliação Formal)
-- Grelha preenchida pelo professor com todos os indicadores oficiais
-- Um registo por estágio (INSERT ou UPDATE)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS avaliacoes_fct (
    id_avaliacao            INT          AUTO_INCREMENT PRIMARY KEY,
    id_estagio              INT          NOT NULL UNIQUE  COMMENT 'Cada estágio tem uma única ficha',
    -- Domínio A: Competências Sociais, Atitudinais e Comportamentais (30%)
    -- Comunicação (6%)
    linguagem_adequada      DECIMAL(4,1) DEFAULT NULL COMMENT 'Utilização de linguagem adequada — máx. 3',
    escuta_ativa            DECIMAL(4,1) DEFAULT NULL COMMENT 'Escuta ativa e atenta — máx. 3',
    -- Trabalho em equipa, cooperação e espírito de iniciativa (14%)
    cooperacao              DECIMAL(4,1) DEFAULT NULL COMMENT 'Cooperação, respeito e tolerância — máx. 3',
    empenho                 DECIMAL(4,1) DEFAULT NULL COMMENT 'Empenho — máx. 6',
    iniciativa              DECIMAL(4,1) DEFAULT NULL COMMENT 'Espírito de iniciativa e autonomia — máx. 5',
    -- Sentido de responsabilidade (10%)
    assiduidade             DECIMAL(4,1) DEFAULT NULL COMMENT 'Assiduidade e pontualidade — máx. 4',
    cumprimento_regras      DECIMAL(4,1) DEFAULT NULL COMMENT 'Cumprimento de regras/diretrizes/tarefas — máx. 4',
    etica_sigilo            DECIMAL(4,1) DEFAULT NULL COMMENT 'Ética e sigilo profissional — máx. 2',
    -- Domínio B: Competências Associadas ao Saber e Saber Fazer (70%)
    -- Conhecimentos e aprendizagens (30%)
    terminologia_tecnica    DECIMAL(4,1) DEFAULT NULL COMMENT 'Aquisição de terminologia técnica — máx. 6',
    aplicacao_conhecimentos DECIMAL(4,1) DEFAULT NULL COMMENT 'Aplicação de conhecimentos — máx. 12',
    analise_situacoes       DECIMAL(4,1) DEFAULT NULL COMMENT 'Análise e interpretação de situações — máx. 12',
    -- Organização e métodos de trabalho (15%)
    utilizacao_equipamentos DECIMAL(4,1) DEFAULT NULL COMMENT 'Correta utilização dos equipamentos — máx. 10',
    higiene_seguranca       DECIMAL(4,1) DEFAULT NULL COMMENT 'Normas de higiene e segurança — máx. 5',
    -- Planificação, organização, concretização e avaliação (25%)
    planificacao_tarefas    DECIMAL(4,1) DEFAULT NULL COMMENT 'Compreensão e planificação das tarefas — máx. 10',
    cumprimento_tarefas     DECIMAL(4,1) DEFAULT NULL COMMENT 'Cumprimento de tarefas e procedimentos — máx. 15',
    -- Totais calculados automaticamente
    soma_a                  DECIMAL(5,2) DEFAULT NULL COMMENT 'SOMA A (máx. 30)',
    soma_b                  DECIMAL(5,2) DEFAULT NULL COMMENT 'SOMA B (máx. 70)',
    nota_final              DECIMAL(5,2) DEFAULT NULL COMMENT '(C) = A + B (máx. 100)',
    -- Metadados
    avaliado_por            INT          DEFAULT NULL  COMMENT 'id_professor que preencheu',
    data_avaliacao          DATETIME     DEFAULT NULL,
    observacoes             TEXT         DEFAULT NULL,
    FOREIGN KEY (id_estagio) REFERENCES estagios(id_estagio) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- PROPOSTAS DE ESTÁGIO
-- Criadas pela empresa ou professor, aceites/recusadas pelo aluno
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS propostas_estagio (
    id_proposta        INT          AUTO_INCREMENT PRIMARY KEY,
    id_empresa         INT          NOT NULL,
    area_proposta      VARCHAR(150) DEFAULT NULL,
    descricao          TEXT         DEFAULT NULL,
    vagas_total        INT          NOT NULL DEFAULT 1,
    vagas_disponiveis  INT          NOT NULL DEFAULT 1,
    data_inicio        DATE         DEFAULT NULL,
    data_fim           DATE         DEFAULT NULL,
    horas_previstas    INT          DEFAULT 210,
    requisitos         TEXT         DEFAULT NULL,
    estado             ENUM('aberta','fechada') NOT NULL DEFAULT 'aberta',
    criado_em          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_empresa) REFERENCES empresas(id_empresa) ON DELETE CASCADE,
    INDEX (id_empresa),
    INDEX (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- TAREFAS
-- Tarefas principais atribuídas ao aluno (pela empresa ou professor)
-- Cada tarefa tem múltiplas entradas de progresso diário (subtarefas)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tarefas (
    id_tarefa         INT          AUTO_INCREMENT PRIMARY KEY,
    id_estagio        INT          NOT NULL,
    titulo            VARCHAR(255) NOT NULL,
    descricao         TEXT         DEFAULT NULL,
    data_inicio       DATE         DEFAULT NULL,
    data_fim_prevista DATE         DEFAULT NULL,
    estado            ENUM('pendente','em_progresso','concluida','cancelada') NOT NULL DEFAULT 'pendente',
    criado_por_tipo   ENUM('empresa','professor','aluno') NOT NULL DEFAULT 'empresa',
    criado_em         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_estagio) REFERENCES estagios(id_estagio) ON DELETE CASCADE,
    INDEX (id_estagio),
    INDEX (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- SUBTAREFAS (Progresso Diário)
-- O aluno regista diariamente o que fez em cada tarefa
-- A empresa/professor validam cada entrada
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS subtarefas (
    id_subtarefa         INT          AUTO_INCREMENT PRIMARY KEY,
    id_tarefa            INT          NOT NULL,
    data_registo         DATE         NOT NULL,
    descricao            TEXT         NOT NULL   COMMENT 'O que o aluno fez neste dia',
    horas_dedicadas      DECIMAL(4,1) DEFAULT NULL,
    notas_adicionais     TEXT         DEFAULT NULL,
    estado               ENUM('submetido','validado','revisao') NOT NULL DEFAULT 'submetido',
    validado_por         INT          DEFAULT NULL COMMENT 'id_utilizador que validou',
    data_validacao       DATETIME     DEFAULT NULL,
    comentario_validacao TEXT         DEFAULT NULL COMMENT 'Feedback da empresa/professor',
    criado_em            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_tarefa) REFERENCES tarefas(id_tarefa) ON DELETE CASCADE,
    INDEX (id_tarefa),
    INDEX (data_registo),
    INDEX (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- MENSAGENS DE CHAT
-- Sistema de mensagens entre aluno↔empresa e aluno↔professor
-- tipo_chat identifica qual das duas conversas é
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS chat_mensagens (
    id_mensagem    INT          AUTO_INCREMENT PRIMARY KEY,
    id_estagio     INT          NOT NULL,
    tipo_chat      ENUM('empresa_aluno','professor_aluno') NOT NULL,
    remetente_id   INT          NOT NULL,
    remetente_tipo ENUM('aluno','professor','empresa','admin') NOT NULL,
    mensagem       TEXT         NOT NULL,
    lida           TINYINT(1)   NOT NULL DEFAULT 0,
    enviado_em     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_estagio) REFERENCES estagios(id_estagio) ON DELETE CASCADE,
    INDEX (id_estagio, tipo_chat),
    INDEX (enviado_em),
    INDEX (lida)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- TOKENS "LEMBRAR-ME"
-- Tokens de autenticação persistente (cookie de 30 dias)
-- Nunca guardar o token em claro — apenas o hash bcrypt
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tokens_lembrar (
    id            INT          AUTO_INCREMENT PRIMARY KEY,
    id_utilizador INT          NOT NULL,
    tipo_conta    VARCHAR(20)  NOT NULL  COMMENT 'aluno | professor | admin | empresa',
    token_hash    VARCHAR(255) NOT NULL  COMMENT 'Hash bcrypt do token raw — nunca guardar em claro',
    expira_em     DATETIME     NOT NULL,
    criado_em     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (id_utilizador),
    INDEX (expira_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- NOTIFICAÇÕES
-- Notificações internas para os utilizadores
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notificacoes (
    id_notificacao   INT          AUTO_INCREMENT PRIMARY KEY,
    id_utilizador    INT          NOT NULL,
    tipo_notificacao VARCHAR(50)  NOT NULL  COMMENT 'ex: relatorio_avaliado, horas_validadas',
    titulo           VARCHAR(150) NOT NULL,
    mensagem         TEXT         DEFAULT NULL,
    lida             TINYINT(1)   NOT NULL DEFAULT 0,
    criado_em        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_utilizador) REFERENCES utilizadores(id_utilizador) ON DELETE CASCADE,
    INDEX (id_utilizador),
    INDEX (lida)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- DADOS INICIAIS (para começar a usar a plataforma)
-- ============================================================

-- Curso de exemplo
INSERT IGNORE INTO cursos (id_curso, nome_curso) VALUES
    (1, 'Técnico de Informática e Sistemas');

-- Turma de exemplo
INSERT IGNORE INTO turmas (id_turma, id_curso, nome_turma, ano_letivo) VALUES
    (1, 1, 'TIS 12A', '2024/2025');

-- Administrador padrão (password: admin123 — muda após o primeiro login!)
INSERT IGNORE INTO utilizadores (email, password_hash, nome_completo, tipo_utilizador, ativo)
VALUES ('admin@escola.pt',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        'Administrador', 'admin', 1);
-- NOTA: password hash acima é o hash bcrypt de "password".
-- Muda imediatamente depois de instalar!
