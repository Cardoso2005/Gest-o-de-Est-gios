<?php
/**
 * FICHA_AVALIACAO.PHP — Painel do Professor
 *
 * Permite ao professor orientador preencher a Ficha de Avaliação FCT
 * com a grelha oficial de parâmetros e indicadores.
 *
 * A nota final (C) = Soma(A) + Soma(B) é calculada automaticamente
 * em JavaScript antes da submissão e confirmada em PHP.
 *
 * Parâmetros da grelha (espelha a ficha em papel):
 *   Competências Sociais (30%) — Soma A
 *     Comunicação (6%): linguagem adequada (3), escuta ativa (3)
 *     Trabalho em equipa (14%): cooperação (3), empenho (6), iniciativa (5)
 *     Responsabilidade (10%): assiduidade (4), regras (4), ética (2)
 *   Competências Saber/Fazer (70%) — Soma B
 *     Conhecimentos (30%): terminologia (6), aplicação (12), análise (12)
 *     Organização (15%): equipamentos (10), higiene/seg. (5)
 *     Planificação (25%): planificação (10), cumprimento (15)
 */

require_once '../verificar_auth.php';
verificar_permissao('professor');

$user          = obter_usuario_atual();
$nome          = $user['nome'];
$email         = $user['email'];
$id_utilizador = $user['id'];
$pagina_ativa  = 'estagios'; // activo no menu "Estágios"

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");

// Obter ID do professor
$stmt = $conn->prepare("SELECT id_professor FROM professores WHERE id_utilizador = ?");
$stmt->bind_param("i", $id_utilizador);
$stmt->execute();
$prof = $stmt->get_result()->fetch_assoc();
$stmt->close();
$id_professor = $prof['id_professor'] ?? null;

// Pendentes para a sidebar
$pendentes_horas      = 0;
$pendentes_relatorios = 0;
if ($id_professor) {
    $pendentes_horas      = $conn->query("SELECT COUNT(*) as t FROM registos_horas rh INNER JOIN estagios e ON rh.id_estagio = e.id_estagio WHERE e.id_professor_orientador = $id_professor AND rh.validado = 0")->fetch_assoc()['t'];
    $pendentes_relatorios = $conn->query("SELECT COUNT(*) as t FROM relatorios_semanais rs INNER JOIN estagios e ON rs.id_estagio = e.id_estagio WHERE e.id_professor_orientador = $id_professor AND rs.estado = 'submetido'")->fetch_assoc()['t'];
}

// ID do estágio passado por GET
$id_estagio = isset($_GET['id_estagio']) ? intval($_GET['id_estagio']) : 0;


// ── Processar submissão da ficha de avaliação ────────────────────────────────
$msg      = '';
$msg_tipo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id_professor) {
    $eid = intval($_POST['id_estagio'] ?? 0);

    // Verificar que este estágio pertence a este professor
    $stmt = $conn->prepare("SELECT id_estagio FROM estagios WHERE id_estagio = ? AND id_professor_orientador = ?");
    $stmt->bind_param("ii", $eid, $id_professor);
    $stmt->execute();
    $ok = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if ($ok) {
        // Ler todos os campos da grelha (NULL se não preenchido)
        $campos = [
            'linguagem_adequada', 'escuta_ativa',
            'cooperacao', 'empenho', 'iniciativa',
            'assiduidade', 'cumprimento_regras', 'etica_sigilo',
            'terminologia_tecnica', 'aplicacao_conhecimentos', 'analise_situacoes',
            'utilizacao_equipamentos', 'higiene_seguranca',
            'planificacao_tarefas', 'cumprimento_tarefas',
        ];

        $valores = [];
        foreach ($campos as $c) {
            $v = $_POST[$c] ?? '';
            $valores[$c] = ($v !== '') ? floatval($v) : null;
        }

        // Calcular soma A (Competências Sociais, /30)
        $soma_a = array_sum(array_filter([
            $valores['linguagem_adequada'], $valores['escuta_ativa'],
            $valores['cooperacao'], $valores['empenho'], $valores['iniciativa'],
            $valores['assiduidade'], $valores['cumprimento_regras'], $valores['etica_sigilo'],
        ], fn($v) => $v !== null));

        // Calcular soma B (Saber e Saber Fazer, /70)
        $soma_b = array_sum(array_filter([
            $valores['terminologia_tecnica'], $valores['aplicacao_conhecimentos'],
            $valores['analise_situacoes'], $valores['utilizacao_equipamentos'],
            $valores['higiene_seguranca'], $valores['planificacao_tarefas'],
            $valores['cumprimento_tarefas'],
        ], fn($v) => $v !== null));

        $nota_final  = $soma_a + $soma_b;
        $observacoes = trim($_POST['observacoes'] ?? '');

        // Inserir ou actualizar (UPSERT) — um estágio só tem uma ficha de avaliação
        $stmt = $conn->prepare("SELECT id_avaliacao FROM avaliacoes_fct WHERE id_estagio = ?");
        $stmt->bind_param("i", $eid);
        $stmt->execute();
        $existe_aval = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($existe_aval) {
            // Actualizar ficha existente
            $sql = "UPDATE avaliacoes_fct SET
                linguagem_adequada=?, escuta_ativa=?,
                cooperacao=?, empenho=?, iniciativa=?,
                assiduidade=?, cumprimento_regras=?, etica_sigilo=?,
                terminologia_tecnica=?, aplicacao_conhecimentos=?, analise_situacoes=?,
                utilizacao_equipamentos=?, higiene_seguranca=?,
                planificacao_tarefas=?, cumprimento_tarefas=?,
                soma_a=?, soma_b=?, nota_final=?,
                avaliado_por=?, data_avaliacao=NOW(), observacoes=?
                WHERE id_estagio=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                "ddddddddddddddddddisi",
                $valores['linguagem_adequada'], $valores['escuta_ativa'],
                $valores['cooperacao'], $valores['empenho'], $valores['iniciativa'],
                $valores['assiduidade'], $valores['cumprimento_regras'], $valores['etica_sigilo'],
                $valores['terminologia_tecnica'], $valores['aplicacao_conhecimentos'], $valores['analise_situacoes'],
                $valores['utilizacao_equipamentos'], $valores['higiene_seguranca'],
                $valores['planificacao_tarefas'], $valores['cumprimento_tarefas'],
                $soma_a, $soma_b, $nota_final,
                $id_professor, $observacoes, $eid
            );
        } else {
            // Inserir nova avaliação
            $sql = "INSERT INTO avaliacoes_fct
                (id_estagio,
                 linguagem_adequada, escuta_ativa,
                 cooperacao, empenho, iniciativa,
                 assiduidade, cumprimento_regras, etica_sigilo,
                 terminologia_tecnica, aplicacao_conhecimentos, analise_situacoes,
                 utilizacao_equipamentos, higiene_seguranca,
                 planificacao_tarefas, cumprimento_tarefas,
                 soma_a, soma_b, nota_final,
                 avaliado_por, data_avaliacao, observacoes)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                "iddddddddddddddddddis",
                $eid,
                $valores['linguagem_adequada'], $valores['escuta_ativa'],
                $valores['cooperacao'], $valores['empenho'], $valores['iniciativa'],
                $valores['assiduidade'], $valores['cumprimento_regras'], $valores['etica_sigilo'],
                $valores['terminologia_tecnica'], $valores['aplicacao_conhecimentos'], $valores['analise_situacoes'],
                $valores['utilizacao_equipamentos'], $valores['higiene_seguranca'],
                $valores['planificacao_tarefas'], $valores['cumprimento_tarefas'],
                $soma_a, $soma_b, $nota_final,
                $id_professor, $observacoes
            );
        }

        if ($stmt->execute()) {
            $msg      = 'Ficha de avaliação guardada com sucesso. Nota final: ' . number_format($nota_final, 2) . ' / 100';
            $msg_tipo = 'success';
            $id_estagio = $eid; // manter o contexto
        } else {
            $msg      = 'Erro ao guardar: ' . $stmt->error;
            $msg_tipo = 'error';
        }
        $stmt->close();
    } else {
        $msg      = 'Não tem permissão para avaliar este estágio.';
        $msg_tipo = 'error';
    }
}

// ── Carregar dados do estágio e avaliação existente ──────────────────────────
$estagio   = null;
$avaliacao = null;

if ($id_estagio && $id_professor) {
    $stmt = $conn->prepare(
        "SELECT e.id_estagio, e.data_inicio, e.data_fim, e.estado,
                u.nome_completo AS nome_aluno,
                al.numero_aluno,
                emp.nome_empresa,
                cur.nome_curso,
                t.nome_turma
         FROM estagios      e
         INNER JOIN alunos      al  ON e.id_aluno                = al.id_aluno
         INNER JOIN utilizadores u  ON al.id_utilizador           = u.id_utilizador
         INNER JOIN empresas    emp ON e.id_empresa               = emp.id_empresa
         INNER JOIN turmas      t   ON al.id_turma                = t.id_turma
         INNER JOIN cursos      cur ON t.id_curso                 = cur.id_curso
         WHERE e.id_estagio = ? AND e.id_professor_orientador = ?"
    );
    $stmt->bind_param("ii", $id_estagio, $id_professor);
    $stmt->execute();
    $estagio = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($estagio) {
        $stmt = $conn->prepare("SELECT * FROM avaliacoes_fct WHERE id_estagio = ? LIMIT 1");
        $stmt->bind_param("i", $id_estagio);
        $stmt->execute();
        $avaliacao = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

// ── Lista de estágios deste professor (para o selector inicial) ──────────────
$estagios_lista = [];
if ($id_professor) {
    $result = $conn->query(
        "SELECT e.id_estagio, u.nome_completo AS nome_aluno, emp.nome_empresa, e.estado
         FROM estagios      e
         INNER JOIN alunos      al  ON e.id_aluno  = al.id_aluno
         INNER JOIN utilizadores u  ON al.id_utilizador = u.id_utilizador
         INNER JOIN empresas    emp ON e.id_empresa = emp.id_empresa
         WHERE e.id_professor_orientador = $id_professor
           AND e.estado IN ('em_curso', 'concluido')
         ORDER BY u.nome_completo ASC"
    );
    while ($r = $result->fetch_assoc()) $estagios_lista[] = $r;
}

$conn->close();

// Pré-popular campo com valor existente ou vazio para o formulário
function val($avaliacao, string $campo): string {
    if (!$avaliacao) return '';
    return $avaliacao[$campo] !== null ? number_format((float)$avaliacao[$campo], 1) : '';
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ficha de Avaliação FCT - Professor</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        .sidebar { background-color: #1a2e1a; }
        .sidebar-header { background-color: #243824; }
        .menu-item:hover  { background-color: rgba(39,174,96,0.1); border-left-color: #27ae60; }
        .menu-item.active { background-color: rgba(39,174,96,0.15); border-left-color: #27ae60; }

        /* Grelha de avaliação */
        .grelha { width: 100%; border-collapse: collapse; font-size: 14px; }
        .grelha th, .grelha td { border: 1px solid #dee2e6; padding: 10px 12px; vertical-align: middle; }
        .grelha thead th { background: #2c3e50; color: white; font-weight: 600; text-align: center; }
        .col-dominio   { background: #f1f3f4; font-weight: 700; text-align: center; font-size: 13px; color: #2c3e50; }
        .col-parametro { background: #f8f9fa; font-size: 13px; font-weight: 600; color: #495057; }
        .col-perc      { text-align: center; color: #6c757d; font-size: 13px; width: 50px; }
        .col-input     { text-align: center; width: 90px; }
        .col-input input[type=number] {
            width: 70px; text-align: center; padding: 6px 4px;
            border: 2px solid #dee2e6; border-radius: 6px; font-size: 15px; font-weight: 600;
        }
        .col-input input[type=number]:focus { border-color: #27ae60; outline: none; }

        /* Linhas de soma / total */
        .linha-soma td { background: #e9ecef; font-weight: 700; font-size: 13px; }
        .linha-final td { background: #2c3e50; color: white; font-weight: 700; font-size: 16px; text-align: right; }
        .linha-final .col-input { font-size: 20px; }

        /* Selector de aluno */
        .selector-aluno {
            background: white; border-radius: 10px; padding: 20px 25px;
            margin-bottom: 25px; border: 1px solid #ecf0f1;
            display: flex; align-items: center; gap: 15px;
        }
        .selector-aluno select { flex: 1; padding: 10px 14px; border: 2px solid #ecf0f1; border-radius: 8px; font-size: 14px; }
        .selector-aluno select:focus { border-color: #27ae60; outline: none; }

        /* Cabeçalho identificação */
        .ficha-ident { background: white; border-radius: 10px; padding: 20px 25px; margin-bottom: 20px; border: 1px solid #ecf0f1; }
        .ficha-ident dl { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 30px; }
        .ficha-ident dt { font-size: 12px; font-weight: 700; text-transform: uppercase; color: #95a5a6; }
        .ficha-ident dd { font-size: 14px; color: #2c3e50; font-weight: 500; }

        /* Totais em tempo real */
        #display-soma-a, #display-soma-b, #display-nota-final {
            font-size: 18px; font-weight: 700; color: #2c3e50;
        }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">
    <div class="page-header">
        <h1>Ficha de Avaliação FCT</h1>
        <p>Preencha a grelha oficial de avaliação do aluno em contexto de trabalho</p>
        <div class="breadcrumb">
            <a href="dashboard.php">Início</a> ›
            <a href="estagios.php">Estágios</a> ›
            <span>Ficha de Avaliação</span>
        </div>
    </div>

    <!-- Mensagem de feedback -->
    <?php if ($msg): ?>
        <div class="alert alert-<?php echo $msg_tipo; ?>" style="margin-bottom:20px; padding:14px 18px; border-radius:8px;">
            <?php echo htmlspecialchars($msg); ?>
        </div>
    <?php endif; ?>

    <!-- Selector do aluno / estágio -->
    <div class="selector-aluno">
        <label style="font-weight:600; color:#2c3e50; white-space:nowrap;">Selecionar aluno:</label>
        <select onchange="if(this.value) window.location='ficha_avaliacao.php?id_estagio='+this.value">
            <option value="">— Escolha um aluno —</option>
            <?php foreach ($estagios_lista as $e): ?>
                <option value="<?php echo $e['id_estagio']; ?>"
                    <?php echo $id_estagio == $e['id_estagio'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($e['nome_aluno']); ?>
                    — <?php echo htmlspecialchars($e['nome_empresa']); ?>
                    (<?php echo $e['estado'] === 'em_curso' ? 'Em Curso' : 'Concluído'; ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <?php if ($estagio): ?>

        <!-- Identificação (cabeçalho da ficha em papel) -->
        <div class="ficha-ident">
            <dl>
                <div><dt>Aluno</dt><dd><?php echo htmlspecialchars($estagio['nome_aluno']); ?></dd></div>
                <div><dt>Curso Profissional</dt><dd><?php echo htmlspecialchars($estagio['nome_curso']); ?></dd></div>
                <div><dt>Entidade de Acolhimento</dt><dd><?php echo htmlspecialchars($estagio['nome_empresa']); ?></dd></div>
                <div><dt>Professor Orientador</dt><dd><?php echo htmlspecialchars($nome); ?></dd></div>
                <div>
                    <dt>Período FCT</dt>
                    <dd><?php echo date('d/m/Y', strtotime($estagio['data_inicio'])); ?> a <?php echo date('d/m/Y', strtotime($estagio['data_fim'])); ?></dd>
                </div>
                <?php if ($avaliacao && $avaliacao['data_avaliacao']): ?>
                <div><dt>Última Atualização</dt><dd><?php echo date('d/m/Y H:i', strtotime($avaliacao['data_avaliacao'])); ?></dd></div>
                <?php endif; ?>
            </dl>
        </div>

        <!-- Formulário da grelha de avaliação -->
        <form method="POST" id="formAvaliacao">
            <input type="hidden" name="id_estagio" value="<?php echo $estagio['id_estagio']; ?>">

            <div class="content-section" style="padding: 0; overflow: hidden;">
                <div style="padding: 20px 25px; border-bottom: 2px solid #ecf0f1;">
                    <h2 style="font-size: 18px; color: #2c3e50;">Grelha de Avaliação</h2>
                    <p style="font-size: 13px; color: #7f8c8d; margin-top:4px;">
                        Introduza a nota de cada indicador. Os totais são calculados automaticamente.
                    </p>
                </div>
                <div style="padding: 0 25px 25px;">

                <table class="grelha">
                    <thead>
                        <tr>
                            <th style="width:18%;">Domínio</th>
                            <th style="width:22%;">Parâmetros de Avaliação</th>
                            <th>Indicadores</th>
                            <th class="col-perc">%</th>
                            <th style="width:90px; text-align:center;">Nota</th>
                        </tr>
                    </thead>
                    <tbody>

                        <!-- ══ SOMA A — COMPETÊNCIAS SOCIAIS (30%) ══ -->
                        <tr>
                            <td class="col-dominio" rowspan="9">
                                COMPETÊNCIAS<br>SOCIAIS,<br>ATITUDINAIS E<br>COMPORTAMENTAIS<br><br>(30%)
                            </td>
                            <td class="col-parametro" rowspan="2">COMUNICAÇÃO<br><small>(6%)</small></td>
                            <td>Utilização de linguagem adequada</td>
                            <td class="col-perc">3</td>
                            <td class="col-input">
                                <input type="number" name="linguagem_adequada" min="0" max="3" step="0.1"
                                       value="<?php echo val($avaliacao,'linguagem_adequada'); ?>"
                                       oninput="calcularTotais()" placeholder="—">
                            </td>
                        </tr>
                        <tr>
                            <td>Escuta ativa e atenta</td>
                            <td class="col-perc">3</td>
                            <td class="col-input">
                                <input type="number" name="escuta_ativa" min="0" max="3" step="0.1"
                                       value="<?php echo val($avaliacao,'escuta_ativa'); ?>"
                                       oninput="calcularTotais()" placeholder="—">
                            </td>
                        </tr>

                        <tr>
                            <td class="col-parametro" rowspan="3">
                                TRABALHO EM EQUIPA,<br>COOPERAÇÃO E<br>ESPÍRITO DE<br>INICIATIVA<br><small>(14%)</small>
                            </td>
                            <td>Cooperação, respeito e tolerância</td>
                            <td class="col-perc">3</td>
                            <td class="col-input">
                                <input type="number" name="cooperacao" min="0" max="3" step="0.1"
                                       value="<?php echo val($avaliacao,'cooperacao'); ?>"
                                       oninput="calcularTotais()" placeholder="—">
                            </td>
                        </tr>
                        <tr>
                            <td>Empenho</td>
                            <td class="col-perc">6</td>
                            <td class="col-input">
                                <input type="number" name="empenho" min="0" max="6" step="0.1"
                                       value="<?php echo val($avaliacao,'empenho'); ?>"
                                       oninput="calcularTotais()" placeholder="—">
                            </td>
                        </tr>
                        <tr>
                            <td>Espírito de iniciativa e autonomia</td>
                            <td class="col-perc">5</td>
                            <td class="col-input">
                                <input type="number" name="iniciativa" min="0" max="5" step="0.1"
                                       value="<?php echo val($avaliacao,'iniciativa'); ?>"
                                       oninput="calcularTotais()" placeholder="—">
                            </td>
                        </tr>

                        <tr>
                            <td class="col-parametro" rowspan="3">
                                SENTIDO DE<br>RESPONSABILIDADE<br><small>(10%)</small>
                            </td>
                            <td>Assiduidade e pontualidade</td>
                            <td class="col-perc">4</td>
                            <td class="col-input">
                                <input type="number" name="assiduidade" min="0" max="4" step="0.1"
                                       value="<?php echo val($avaliacao,'assiduidade'); ?>"
                                       oninput="calcularTotais()" placeholder="—">
                            </td>
                        </tr>
                        <tr>
                            <td>Cumprimento de regras / diretrizes / tarefas</td>
                            <td class="col-perc">4</td>
                            <td class="col-input">
                                <input type="number" name="cumprimento_regras" min="0" max="4" step="0.1"
                                       value="<?php echo val($avaliacao,'cumprimento_regras'); ?>"
                                       oninput="calcularTotais()" placeholder="—">
                            </td>
                        </tr>
                        <tr>
                            <td>Cumprimento de regras de ética e sigilo profissional</td>
                            <td class="col-perc">2</td>
                            <td class="col-input">
                                <input type="number" name="etica_sigilo" min="0" max="2" step="0.1"
                                       value="<?php echo val($avaliacao,'etica_sigilo'); ?>"
                                       oninput="calcularTotais()" placeholder="—">
                            </td>
                        </tr>

                        <!-- Linha de soma A -->
                        <tr class="linha-soma">
                            <td colspan="3" style="text-align:right;">SOMA (A) — Competências Sociais, Atitudinais e Comportamentais</td>
                            <td class="col-perc">30%</td>
                            <td class="col-input"><span id="display-soma-a">—</span></td>
                        </tr>

                        <!-- ══ SOMA B — COMPETÊNCIAS SABER E SABER FAZER (70%) ══ -->
                        <tr>
                            <td class="col-dominio" rowspan="8">
                                COMPETÊNCIAS<br>ASSOCIADAS AO<br>SABER E SABER<br>FAZER<br><br>(70%)
                            </td>
                            <td class="col-parametro" rowspan="3">
                                AQUISIÇÃO, APLICAÇÃO<br>E UTILIZAÇÃO DE<br>CONHECIMENTOS E<br>APRENDIZAGENS<br><small>(30%)</small>
                            </td>
                            <td>Aquisição de terminologia técnica</td>
                            <td class="col-perc">6</td>
                            <td class="col-input">
                                <input type="number" name="terminologia_tecnica" min="0" max="6" step="0.1"
                                       value="<?php echo val($avaliacao,'terminologia_tecnica'); ?>"
                                       oninput="calcularTotais()" placeholder="—">
                            </td>
                        </tr>
                        <tr>
                            <td>Aplicação de conhecimentos</td>
                            <td class="col-perc">12</td>
                            <td class="col-input">
                                <input type="number" name="aplicacao_conhecimentos" min="0" max="12" step="0.1"
                                       value="<?php echo val($avaliacao,'aplicacao_conhecimentos'); ?>"
                                       oninput="calcularTotais()" placeholder="—">
                            </td>
                        </tr>
                        <tr>
                            <td>Análise e interpretação de situações</td>
                            <td class="col-perc">12</td>
                            <td class="col-input">
                                <input type="number" name="analise_situacoes" min="0" max="12" step="0.1"
                                       value="<?php echo val($avaliacao,'analise_situacoes'); ?>"
                                       oninput="calcularTotais()" placeholder="—">
                            </td>
                        </tr>

                        <tr>
                            <td class="col-parametro" rowspan="2">
                                ORGANIZAÇÃO E<br>MÉTODOS DE<br>TRABALHO<br><small>(15%)</small>
                            </td>
                            <td>Correta utilização dos equipamentos</td>
                            <td class="col-perc">10</td>
                            <td class="col-input">
                                <input type="number" name="utilizacao_equipamentos" min="0" max="10" step="0.1"
                                       value="<?php echo val($avaliacao,'utilizacao_equipamentos'); ?>"
                                       oninput="calcularTotais()" placeholder="—">
                            </td>
                        </tr>
                        <tr>
                            <td>Cumprimento de normas de higiene e segurança</td>
                            <td class="col-perc">5</td>
                            <td class="col-input">
                                <input type="number" name="higiene_seguranca" min="0" max="5" step="0.1"
                                       value="<?php echo val($avaliacao,'higiene_seguranca'); ?>"
                                       oninput="calcularTotais()" placeholder="—">
                            </td>
                        </tr>

                        <tr>
                            <td class="col-parametro" rowspan="2">
                                PLANIFICAÇÃO,<br>ORGANIZAÇÃO,<br>CONCRETIZAÇÃO E<br>AVALIAÇÃO DE<br>PROJETOS/TRABALHOS<br><small>(25%)</small>
                            </td>
                            <td>Compreensão e planificação das tarefas</td>
                            <td class="col-perc">10</td>
                            <td class="col-input">
                                <input type="number" name="planificacao_tarefas" min="0" max="10" step="0.1"
                                       value="<?php echo val($avaliacao,'planificacao_tarefas'); ?>"
                                       oninput="calcularTotais()" placeholder="—">
                            </td>
                        </tr>
                        <tr>
                            <td>Cumprimento de tarefas e procedimentos</td>
                            <td class="col-perc">15</td>
                            <td class="col-input">
                                <input type="number" name="cumprimento_tarefas" min="0" max="15" step="0.1"
                                       value="<?php echo val($avaliacao,'cumprimento_tarefas'); ?>"
                                       oninput="calcularTotais()" placeholder="—">
                            </td>
                        </tr>

                        <!-- Linha de soma B -->
                        <tr class="linha-soma">
                            <td colspan="3" style="text-align:right;">SOMA (B) — Competências Associadas ao Saber e Saber Fazer</td>
                            <td class="col-perc">70%</td>
                            <td class="col-input"><span id="display-soma-b">—</span></td>
                        </tr>

                        <!-- NOTA FINAL -->
                        <tr class="linha-final">
                            <td colspan="4">(C) = (A) + (B) &nbsp;&nbsp; NOTA FINAL</td>
                            <td class="col-input"><span id="display-nota-final">—</span></td>
                        </tr>

                    </tbody>
                </table>

                <!-- Observações livres -->
                <div class="form-group" style="margin-top: 20px;">
                    <label style="font-weight:600; color:#2c3e50;">Observações <span style="font-weight:400; color:#95a5a6;">(opcional)</span></label>
                    <textarea name="observacoes"
                              placeholder="Notas adicionais sobre o desempenho do aluno..."
                              style="min-height:100px;"><?php echo htmlspecialchars($avaliacao['observacoes'] ?? ''); ?></textarea>
                </div>

                </div><!-- /padding -->
            </div><!-- /content-section -->

            <!-- Botões de acção -->
            <div style="display:flex; gap:12px; margin-top:20px; justify-content:flex-end;">
                <a href="estagios.php" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn" style="background:#27ae60; color:white;">
                    Guardar Avaliação
                </button>
            </div>
        </form>

    <?php elseif ($id_estagio): ?>
        <div class="content-section">
            <div class="empty-state">
                <?php echo icone('erro', 48); ?>
                <h3>Estágio não encontrado</h3>
                <p>Este estágio não existe ou não está associado a si.</p>
            </div>
        </div>
    <?php else: ?>
        <div class="content-section" style="padding:40px; text-align:center; color:#95a5a6;">
            <?php echo icone('avaliacoes', 48); ?>
            <h3 style="margin-top:15px; color:#2c3e50;">Selecione um aluno para avaliar</h3>
            <p style="margin-top:8px;">Use o selector acima para escolher o aluno cujo estágio pretende avaliar.</p>
        </div>
    <?php endif; ?>

</main>

<script>
/**
 * Calcula e actualiza em tempo real os totais da grelha
 * (Soma A, Soma B e Nota Final) à medida que o professor
 * preenche os campos de nota.
 *
 * Os valores máximos de cada indicador correspondem às percentagens
 * da ficha em papel (ex: empenho max=6, aplicacao_conhecimentos max=12).
 */

// Campos da SOMA A (Competências Sociais)
const camposSomaA = [
    'linguagem_adequada', 'escuta_ativa',
    'cooperacao', 'empenho', 'iniciativa',
    'assiduidade', 'cumprimento_regras', 'etica_sigilo'
];

// Campos da SOMA B (Saber e Saber Fazer)
const camposSomaB = [
    'terminologia_tecnica', 'aplicacao_conhecimentos', 'analise_situacoes',
    'utilizacao_equipamentos', 'higiene_seguranca',
    'planificacao_tarefas', 'cumprimento_tarefas'
];

function lerValor(nome) {
    const el = document.querySelector(`[name="${nome}"]`);
    if (!el || el.value === '') return 0;
    return parseFloat(el.value) || 0;
}

function calcularTotais() {
    const somaA = camposSomaA.reduce((acc, c) => acc + lerValor(c), 0);
    const somaB = camposSomaB.reduce((acc, c) => acc + lerValor(c), 0);
    const notaFinal = somaA + somaB;

    document.getElementById('display-soma-a').textContent    = somaA.toFixed(2);
    document.getElementById('display-soma-b').textContent    = somaB.toFixed(2);
    document.getElementById('display-nota-final').textContent = notaFinal.toFixed(2);
}

// Calcular totais com os valores já guardados ao carregar a página
calcularTotais();
</script>

<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
