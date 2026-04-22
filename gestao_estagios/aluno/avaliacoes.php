<?php
/**
 * AVALIACOES.PHP — Ficha de Avaliação FCT (vista do aluno)
 * 
 * Apresenta ao aluno a grelha de avaliação oficial da FCT,
 * com os parâmetros e indicadores reais da ficha em papel.
 * 
 * A grelha é preenchida pelo professor orientador.
 * O aluno pode apenas consultar as notas atribuídas.
 */

require_once '../verificar_auth.php';
verificar_permissao('aluno');

$user          = obter_usuario_atual();
$nome          = $user['nome'];
$email         = $user['email'];
$id_utilizador = $user['id'];
$pagina_ativa  = 'avaliacoes';

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");
// Armazena as notas de cada indicador da Ficha de Avaliação FCT


// ── Obter dados do aluno e do estágio ─────────────────────────────────────────
$stmt = $conn->prepare("SELECT id_aluno FROM alunos WHERE id_utilizador = ?");
$stmt->bind_param("i", $id_utilizador);
$stmt->execute();
$aluno    = $stmt->get_result()->fetch_assoc();
$stmt->close();
$id_aluno = $aluno['id_aluno'] ?? null;

$estagio   = null;
$avaliacao = null;

if ($id_aluno) {
    // Estágio mais recente (em curso ou concluído)
    $stmt = $conn->prepare(
        "SELECT e.id_estagio, e.data_inicio, e.data_fim, e.horas_totais_previstas,
                e.estado AS estado_estagio,
                emp.nome_empresa,
                u.nome_completo  AS nome_professor,
                a.numero_aluno,
                cur.nome_curso,
                t.nome_turma
         FROM estagios      e
         INNER JOIN empresas    emp ON e.id_empresa             = emp.id_empresa
         INNER JOIN professores p   ON e.id_professor_orientador = p.id_professor
         INNER JOIN utilizadores u  ON p.id_utilizador           = u.id_utilizador
         INNER JOIN alunos      al  ON e.id_aluno                = al.id_aluno
         INNER JOIN turmas      t   ON al.id_turma               = t.id_turma
         INNER JOIN cursos      cur ON t.id_curso                = cur.id_curso
         LEFT JOIN utilizadores a   ON al.id_utilizador          = a.id_utilizador
         WHERE e.id_aluno = ?
         ORDER BY e.data_inicio DESC
         LIMIT 1"
    );
    $stmt->bind_param("i", $id_aluno);
    $stmt->execute();
    $estagio = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($estagio) {
        // Buscar a avaliação formal, se já existir
        $stmt = $conn->prepare("SELECT * FROM avaliacoes_fct WHERE id_estagio = ? LIMIT 1");
        $stmt->bind_param("i", $estagio['id_estagio']);
        $stmt->execute();
        $avaliacao = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

$conn->close();

/**
 * Formata uma nota decimal para exibição.
 * Se for NULL, mostra "—" (ainda não avaliado).
 */
function fmt_nota($val): string {
    if ($val === null) return '<span style="color:#bdc3c7;">—</span>';
    return '<strong>' . number_format((float)$val, 1) . '</strong>';
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avaliação FCT - Gestão FCT</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        /* Tabela de avaliação — espelha a grelha da ficha em papel */
        .grelha-avaliacao {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
            margin-top: 20px;
        }
        .grelha-avaliacao th,
        .grelha-avaliacao td {
            border: 1px solid #dee2e6;
            padding: 10px 14px;
            vertical-align: middle;
        }
        .grelha-avaliacao thead th {
            background: #2c3e50;
            color: white;
            font-weight: 600;
            text-align: center;
            font-size: 13px;
        }
        /* Células de domínio (coluna da esquerda) */
        .col-dominio {
            background: #f1f3f4;
            font-weight: 700;
            text-align: center;
            font-size: 13px;
            color: #2c3e50;
            vertical-align: middle;
        }
        /* Células de parâmetro */
        .col-parametro {
            background: #f8f9fa;
            font-size: 13px;
            font-weight: 600;
            color: #495057;
            vertical-align: middle;
        }
        /* Linha de soma */
        .linha-soma td {
            background: #e9ecef;
            font-weight: 700;
            font-size: 13px;
            text-align: right;
            color: #2c3e50;
        }
        /* Linha de nota final */
        .linha-final td {
            background: #2c3e50;
            color: white;
            font-weight: 700;
            font-size: 15px;
            text-align: right;
        }
        .col-perc  { text-align: center; color: #6c757d; font-size: 13px; width: 50px; }
        .col-nota  { text-align: center; width: 80px; font-size: 15px; }

        /* Aviso de avaliação pendente */
        .aviso-pendente {
            background: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 10px;
            padding: 20px 24px;
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            color: #856404;
            font-size: 14px;
        }

        /* Cabeçalho da ficha (identificação) */
        .ficha-ident { background: white; border-radius: 10px; padding: 20px 25px; margin-bottom: 20px; border: 1px solid #ecf0f1; }
        .ficha-ident dl { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 30px; }
        .ficha-ident dt { font-size: 12px; font-weight: 700; text-transform: uppercase; color: #95a5a6; }
        .ficha-ident dd { font-size: 14px; color: #2c3e50; font-weight: 500; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">
    <div class="page-header">
        <h1>Ficha de Avaliação FCT</h1>
        <p>Grelha oficial de avaliação da Formação em Contexto de Trabalho</p>
        <div class="breadcrumb">
            <a href="dashboard.php">Início</a> › <span>Avaliação</span>
        </div>
    </div>

    <?php if (!$estagio): ?>
        <div class="content-section">
            <div class="empty-state">
                <?php echo icone('avaliacoes', 48); ?>
                <h3>Sem estágio registado</h3>
                <p>Quando tiver um estágio associado, poderá consultar aqui a sua avaliação.</p>
            </div>
        </div>
    <?php else: ?>

        <!-- Identificação do aluno e estágio (cabeçalho da ficha) -->
        <div class="ficha-ident">
            <dl>
                <div>
                    <dt>Aluno</dt>
                    <dd><?php echo htmlspecialchars($nome); ?></dd>
                </div>
                <div>
                    <dt>Curso Profissional</dt>
                    <dd><?php echo htmlspecialchars($estagio['nome_curso'] ?? '—'); ?></dd>
                </div>
                <div>
                    <dt>Entidade de Acolhimento</dt>
                    <dd><?php echo htmlspecialchars($estagio['nome_empresa']); ?></dd>
                </div>
                <div>
                    <dt>Professor Orientador</dt>
                    <dd><?php echo htmlspecialchars($estagio['nome_professor']); ?></dd>
                </div>
                <div>
                    <dt>Período</dt>
                    <dd>
                        <?php echo date('d/m/Y', strtotime($estagio['data_inicio'])); ?>
                        a
                        <?php echo date('d/m/Y', strtotime($estagio['data_fim'])); ?>
                    </dd>
                </div>
                <div>
                    <dt>Estado</dt>
                    <dd>
                        <?php
                        $estados_est = ['em_curso'=>'Em Curso','concluido'=>'Concluído','planeado'=>'Planeado'];
                        echo $estados_est[$estagio['estado_estagio']] ?? ucfirst($estagio['estado_estagio']);
                        ?>
                    </dd>
                </div>
            </dl>
        </div>

        <!-- Aviso se a avaliação ainda não foi preenchida pelo professor -->
        <?php if (!$avaliacao): ?>
        <div class="aviso-pendente">
            <?php echo icone('pendente', 22); ?>
            <div>
                <strong>Avaliação ainda não disponível.</strong><br>
                A ficha de avaliação será preenchida pelo professor orientador.
                Será notificado quando estiver disponível.
            </div>
        </div>
        <?php endif; ?>

        <!-- Grelha de Avaliação (espelha a ficha de papel) -->
        <div class="content-section" style="padding: 0; overflow: hidden;">
            <div style="padding: 20px 25px; border-bottom: 2px solid #ecf0f1;">
                <h2 style="font-size: 18px; color: #2c3e50;">Grelha de Avaliação</h2>
                <p style="font-size: 13px; color: #7f8c8d; margin-top: 4px;">
                    Preenchida pelo professor orientador. As notas são em valor absoluto (não em percentagem).
                </p>
            </div>

            <div style="padding: 0 25px 25px;">
            <table class="grelha-avaliacao">
                <thead>
                    <tr>
                        <th style="width:20%;">Domínio</th>
                        <th style="width:25%;">Parâmetros de Avaliação</th>
                        <th>Indicadores</th>
                        <th class="col-perc">%</th>
                        <th class="col-nota">Nota</th>
                    </tr>
                </thead>
                <tbody>

                    <!-- ══ COMPETÊNCIAS SOCIAIS (30%) ══ -->
                    <tr>
                        <td class="col-dominio" rowspan="9">
                            COMPETÊNCIAS<br>SOCIAIS, ATITUDINAIS<br>E COMPORTAMENTAIS<br><br>(30%)
                        </td>
                        <!-- Comunicação (6%) -->
                        <td class="col-parametro" rowspan="2">COMUNICAÇÃO<br><small>(6%)</small></td>
                        <td>Utilização de linguagem adequada</td>
                        <td class="col-perc">3</td>
                        <td class="col-nota"><?php echo fmt_nota($avaliacao['linguagem_adequada'] ?? null); ?></td>
                    </tr>
                    <tr>
                        <td>Escuta ativa e atenta</td>
                        <td class="col-perc">3</td>
                        <td class="col-nota"><?php echo fmt_nota($avaliacao['escuta_ativa'] ?? null); ?></td>
                    </tr>

                    <!-- Trabalho em Equipa (14%) -->
                    <tr>
                        <td class="col-parametro" rowspan="3">
                            TRABALHO EM EQUIPA,<br>COOPERAÇÃO E<br>ESPÍRITO DE INICIATIVA<br><small>(14%)</small>
                        </td>
                        <td>Cooperação, respeito e tolerância</td>
                        <td class="col-perc">3</td>
                        <td class="col-nota"><?php echo fmt_nota($avaliacao['cooperacao'] ?? null); ?></td>
                    </tr>
                    <tr>
                        <td>Empenho</td>
                        <td class="col-perc">6</td>
                        <td class="col-nota"><?php echo fmt_nota($avaliacao['empenho'] ?? null); ?></td>
                    </tr>
                    <tr>
                        <td>Espírito de iniciativa e autonomia</td>
                        <td class="col-perc">5</td>
                        <td class="col-nota"><?php echo fmt_nota($avaliacao['iniciativa'] ?? null); ?></td>
                    </tr>

                    <!-- Sentido de Responsabilidade (10%) -->
                    <tr>
                        <td class="col-parametro" rowspan="3">
                            SENTIDO DE<br>RESPONSABILIDADE<br><small>(10%)</small>
                        </td>
                        <td>Assiduidade e pontualidade</td>
                        <td class="col-perc">4</td>
                        <td class="col-nota"><?php echo fmt_nota($avaliacao['assiduidade'] ?? null); ?></td>
                    </tr>
                    <tr>
                        <td>Cumprimento de regras / diretrizes / tarefas</td>
                        <td class="col-perc">4</td>
                        <td class="col-nota"><?php echo fmt_nota($avaliacao['cumprimento_regras'] ?? null); ?></td>
                    </tr>
                    <tr>
                        <td>Cumprimento de regras de ética e sigilo profissional</td>
                        <td class="col-perc">2</td>
                        <td class="col-nota"><?php echo fmt_nota($avaliacao['etica_sigilo'] ?? null); ?></td>
                    </tr>

                    <!-- Soma A -->
                    <tr class="linha-soma">
                        <td colspan="3">SOMA (A) — Competências Sociais, Atitudinais e Comportamentais</td>
                        <td class="col-perc">30%</td>
                        <td class="col-nota"><?php echo fmt_nota($avaliacao['soma_a'] ?? null); ?></td>
                    </tr>

                    <!-- ══ COMPETÊNCIAS SABER E SABER FAZER (70%) ══ -->
                    <tr>
                        <td class="col-dominio" rowspan="8">
                            COMPETÊNCIAS<br>ASSOCIADAS AO<br>SABER E SABER<br>FAZER<br><br>(70%)
                        </td>
                        <!-- Conhecimentos e Aprendizagens (30%) -->
                        <td class="col-parametro" rowspan="3">
                            AQUISIÇÃO, APLICAÇÃO E<br>UTILIZAÇÃO DE<br>CONHECIMENTOS E<br>APRENDIZAGENS<br><small>(30%)</small>
                        </td>
                        <td>Aquisição de terminologia técnica</td>
                        <td class="col-perc">6</td>
                        <td class="col-nota"><?php echo fmt_nota($avaliacao['terminologia_tecnica'] ?? null); ?></td>
                    </tr>
                    <tr>
                        <td>Aplicação de conhecimentos</td>
                        <td class="col-perc">12</td>
                        <td class="col-nota"><?php echo fmt_nota($avaliacao['aplicacao_conhecimentos'] ?? null); ?></td>
                    </tr>
                    <tr>
                        <td>Análise e interpretação de situações</td>
                        <td class="col-perc">12</td>
                        <td class="col-nota"><?php echo fmt_nota($avaliacao['analise_situacoes'] ?? null); ?></td>
                    </tr>

                    <!-- Organização e Métodos de Trabalho (15%) -->
                    <tr>
                        <td class="col-parametro" rowspan="2">
                            ORGANIZAÇÃO E<br>MÉTODOS DE TRABALHO<br><small>(15%)</small>
                        </td>
                        <td>Correta utilização dos equipamentos</td>
                        <td class="col-perc">10</td>
                        <td class="col-nota"><?php echo fmt_nota($avaliacao['utilizacao_equipamentos'] ?? null); ?></td>
                    </tr>
                    <tr>
                        <td>Cumprimento de normas de higiene e segurança</td>
                        <td class="col-perc">5</td>
                        <td class="col-nota"><?php echo fmt_nota($avaliacao['higiene_seguranca'] ?? null); ?></td>
                    </tr>

                    <!-- Planificação e Avaliação de Projetos (25%) -->
                    <tr>
                        <td class="col-parametro" rowspan="2">
                            PLANIFICAÇÃO,<br>ORGANIZAÇÃO,<br>CONCRETIZAÇÃO E<br>AVALIAÇÃO DE<br>PROJETOS/TRABALHOS<br><small>(25%)</small>
                        </td>
                        <td>Compreensão e planificação das tarefas</td>
                        <td class="col-perc">10</td>
                        <td class="col-nota"><?php echo fmt_nota($avaliacao['planificacao_tarefas'] ?? null); ?></td>
                    </tr>
                    <tr>
                        <td>Cumprimento de tarefas e procedimentos</td>
                        <td class="col-perc">15</td>
                        <td class="col-nota"><?php echo fmt_nota($avaliacao['cumprimento_tarefas'] ?? null); ?></td>
                    </tr>

                    <!-- Soma B -->
                    <tr class="linha-soma">
                        <td colspan="3">SOMA (B) — Competências Associadas ao Saber e Saber Fazer</td>
                        <td class="col-perc">70%</td>
                        <td class="col-nota"><?php echo fmt_nota($avaliacao['soma_b'] ?? null); ?></td>
                    </tr>

                    <!-- Nota Final -->
                    <tr class="linha-final">
                        <td colspan="4">(C) = (A) + (B) &nbsp;&nbsp; NOTA FINAL</td>
                        <td class="col-nota" style="font-size:18px;">
                            <?php echo fmt_nota($avaliacao['nota_final'] ?? null); ?>
                        </td>
                    </tr>

                </tbody>
            </table>
            </div>

            <!-- Observações do professor, se existirem -->
            <?php if (!empty($avaliacao['observacoes'])): ?>
            <div style="padding: 0 25px 25px;">
                <strong style="font-size:13px; color:#7f8c8d;">Observações do Professor:</strong>
                <p style="margin-top:8px; font-size:14px; color:#2c3e50; line-height:1.6;">
                    <?php echo nl2br(htmlspecialchars($avaliacao['observacoes'])); ?>
                </p>
            </div>
            <?php endif; ?>
        </div>

    <?php endif; ?>
</main>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
