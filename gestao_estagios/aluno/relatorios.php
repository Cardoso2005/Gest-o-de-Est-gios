<?php
/**
 * RELATORIOS.PHP — Ficha de Atividades Realizadas (IMP_FCT_07.06)
 * 
 * Permite ao aluno submeter a ficha semanal de atividades FCT,
 * espelho digital da ficha em papel IMP_FCT_07.06.
 * 
 * Campos da ficha:
 *   - Período (de / a)
 *   - Objetivos do Perfil de Desempenho
 *   - Atividades Realizadas
 *   - Autoavaliação (/20)
 */

require_once '../verificar_auth.php';
verificar_permissao('aluno');

$user          = obter_usuario_atual();
$nome          = $user['nome'];
$email         = $user['email'];
$id_utilizador = $user['id'];
$pagina_ativa  = 'relatorios';

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");
// Adicionamos as colunas específicas da ficha IMP_FCT_07.06 se ainda não existirem.
// Em produção, estas migrações devem ser feitas via script SQL separado.
$conn->query("ALTER TABLE relatorios_semanais ADD COLUMN IF NOT EXISTS objetivos_perfil TEXT");
$conn->query("ALTER TABLE relatorios_semanais ADD COLUMN IF NOT EXISTS autoavaliacao_nota TINYINT UNSIGNED DEFAULT NULL COMMENT 'Autoavaliação do aluno em /20'");

// ── Obter ID do aluno ─────────────────────────────────────────────────────────
$stmt = $conn->prepare("SELECT id_aluno FROM alunos WHERE id_utilizador = ?");
$stmt->bind_param("i", $id_utilizador);
$stmt->execute();
$aluno = $stmt->get_result()->fetch_assoc();
$stmt->close();
$id_aluno = $aluno['id_aluno'] ?? null;

$estagio  = null;
$relatorios = [];

if ($id_aluno) {
    // Estágio activo do aluno (em curso)
    $stmt = $conn->prepare(
        "SELECT e.id_estagio, e.data_inicio, e.data_fim, emp.nome_empresa
         FROM estagios e
         INNER JOIN empresas emp ON e.id_empresa = emp.id_empresa
         WHERE e.id_aluno = ? AND e.estado = 'em_curso'
         LIMIT 1"
    );
    $stmt->bind_param("i", $id_aluno);
    $stmt->execute();
    $estagio = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($estagio) {
        // Buscar todas as fichas submetidas, da mais recente para a mais antiga
        $stmt = $conn->prepare(
            "SELECT r.*, u.nome_completo AS nome_professor
             FROM relatorios_semanais r
             LEFT JOIN professores    p ON r.avaliado_por    = p.id_professor
             LEFT JOIN utilizadores   u ON p.id_utilizador   = u.id_utilizador
             WHERE r.id_estagio = ?
             ORDER BY r.numero_semana DESC"
        );
        $stmt->bind_param("i", $estagio['id_estagio']);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($r = $result->fetch_assoc()) $relatorios[] = $r;
        $stmt->close();
    }
}

// ── Processar submissão do formulário ─────────────────────────────────────────
$mensagem      = '';
$tipo_mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $estagio) {
    $acao               = $_POST['acao']               ?? '';
    $numero_semana      = intval($_POST['numero_semana']      ?? 1);
    $data_inicio_semana = trim($_POST['data_inicio_semana']   ?? '');
    $data_fim_semana    = trim($_POST['data_fim_semana']      ?? '');
    $objetivos_perfil   = trim($_POST['objetivos_perfil']     ?? '');
    $atividades         = trim($_POST['resumo_atividades']    ?? '');

    // Autoavaliação: valor entre 0 e 20; NULL se não preenchido
    $autoavaliacao_raw  = $_POST['autoavaliacao_nota'] ?? '';
    $autoavaliacao_nota = ($autoavaliacao_raw !== '') ? max(0, min(20, intval($autoavaliacao_raw))) : null;

    // Estado: 'submetido' se o aluno clicar "Submeter"; 'rascunho' se guardar
    $estado         = ($acao === 'submeter') ? 'submetido' : 'rascunho';
    $data_submissao = ($acao === 'submeter') ? date('Y-m-d H:i:s') : null;

    // Os campos obrigatórios espelham a ficha: período e atividades realizadas
    if ($atividades && $data_inicio_semana && $data_fim_semana) {

        // Verificar se já existe ficha para esta semana
        $stmt = $conn->prepare(
            "SELECT id_relatorio FROM relatorios_semanais WHERE id_estagio = ? AND numero_semana = ?"
        );
        $stmt->bind_param("ii", $estagio['id_estagio'], $numero_semana);
        $stmt->execute();
        $existe = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if ($existe) {
            $mensagem      = 'Já existe uma ficha para esta semana.';
            $tipo_mensagem = 'warning';
        } else {
            // Inserir nova ficha de atividades
            // Inserir a ficha na base de dados
            // Tipos: i=int, s=string (autoavaliacao_nota pode ser NULL — PHP trata como string 'NULL' se usarmos 's')
            $stmt = $conn->prepare(
                "INSERT INTO relatorios_semanais
                    (id_estagio, numero_semana, data_inicio_semana, data_fim_semana,
                     objetivos_perfil, resumo_atividades, autoavaliacao_nota,
                     estado, data_submissao)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param(
                "iissssiss",
                $estagio['id_estagio'],
                $numero_semana,
                $data_inicio_semana,
                $data_fim_semana,
                $objetivos_perfil,
                $atividades,
                $autoavaliacao_nota,
                $estado,
                $data_submissao
            );

            if ($stmt->execute()) {
                $mensagem      = $acao === 'submeter'
                    ? 'Ficha submetida ao professor orientador.'
                    : 'Rascunho guardado com sucesso.';
                $tipo_mensagem = 'success';
            } else {
                $mensagem      = 'Erro ao guardar: ' . $stmt->error;
                $tipo_mensagem = 'error';
            }
            $stmt->close();

            // Recarregar lista após inserção
            $stmt = $conn->prepare(
                "SELECT r.*, u.nome_completo AS nome_professor
                 FROM relatorios_semanais r
                 LEFT JOIN professores  p ON r.avaliado_por  = p.id_professor
                 LEFT JOIN utilizadores u ON p.id_utilizador = u.id_utilizador
                 WHERE r.id_estagio = ?
                 ORDER BY r.numero_semana DESC"
            );
            $stmt->bind_param("i", $estagio['id_estagio']);
            $stmt->execute();
            $relatorios = [];
            while ($r = $stmt->get_result()->fetch_assoc()) $relatorios[] = $r;
            $stmt->close();
        }
    } else {
        $mensagem      = 'Preencha o período e as atividades realizadas.';
        $tipo_mensagem = 'error';
    }
}

$conn->close();

// Mapeamento de estados para exibição
$estado_info = [
    'rascunho'          => ['texto' => 'Rascunho',          'badge' => 'badge-secondary'],
    'submetido'         => ['texto' => 'Submetido',          'badge' => 'badge-info'],
    'aprovado'          => ['texto' => 'Aprovado',           'badge' => 'badge-success'],
    'necessita_revisao' => ['texto' => 'Necessita Revisão',  'badge' => 'badge-danger'],
];

// Próxima semana sugerida (última + 1)
$proxima_semana = count($relatorios) + 1;

// Período do estágio para pré-preencher datas
$data_inicio_estagio = $estagio ? $estagio['data_inicio'] : null;
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ficha de Atividades - Gestão FCT</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        /* ── Cards de ficha semanal ── */
        .ficha-card {
            border: 1px solid #ecf0f1;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 20px;
            transition: box-shadow .2s;
        }
        .ficha-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,.08); }
        .ficha-card.aprovado          { border-left: 4px solid #27ae60; }
        .ficha-card.submetido         { border-left: 4px solid #3498db; }
        .ficha-card.rascunho          { border-left: 4px solid #95a5a6; }
        .ficha-card.necessita_revisao { border-left: 4px solid #e74c3c; }

        .ficha-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
        .semana-badge { background: #2c3e50; color: white; padding: 5px 14px; border-radius: 20px; font-size: 13px; font-weight: 700; }
        .ficha-meta   { font-size: 12px; color: #95a5a6; margin-bottom: 14px; }

        /* Secções de conteúdo dentro do card */
        .ficha-secao       { margin-bottom: 14px; }
        .ficha-secao-label { font-size: 11px; font-weight: 700; text-transform: uppercase; color: #95a5a6; margin-bottom: 5px; letter-spacing: .5px; }
        .ficha-secao-texto { font-size: 14px; color: #2c3e50; line-height: 1.6; }

        /* Badge de autoavaliação /20 */
        .nota-badge {
            display: inline-flex; align-items: center; gap: 6px;
            background: #fef3c7; color: #92400e;
            padding: 4px 12px; border-radius: 12px;
            font-size: 13px; font-weight: 700;
        }

        /* Feedback do professor */
        .feedback-box          { background: #dcfce7; border-radius: 8px; padding: 15px; margin-top: 15px; border-left: 4px solid #27ae60; }
        .feedback-box.revisao  { background: #fee2e2; border-color: #dc2626; }

        /* Modal de nova ficha */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,.5); z-index: 9999; align-items: flex-start; justify-content: center; overflow-y: auto; padding: 20px; }
        .modal-overlay.active { display: flex; }
        .modal { background: white; border-radius: 16px; padding: 35px; width: 100%; max-width: 700px; margin: auto; }
        .modal h2 { font-size: 20px; color: #2c3e50; margin-bottom: 20px; }

        /* Nota /20 com stepper visual */
        .nota-input-wrap { display: flex; align-items: center; gap: 10px; }
        .nota-input-wrap input[type=number] { width: 80px; text-align: center; font-size: 18px; font-weight: 700; }
        .nota-max { font-size: 14px; color: #95a5a6; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">
    <div class="page-header">
        <h1>Ficha de Atividades Realizadas</h1>
        <p>Registo semanal das atividades FCT — IMP_FCT_07.06</p>
        <div class="breadcrumb">
            <a href="dashboard.php">Início</a> › <span>Fichas de Atividades</span>
        </div>
    </div>

    <!-- Mensagem de feedback após submissão -->
    <?php if ($mensagem): ?>
        <div class="alert alert-<?php echo $tipo_mensagem; ?>" style="margin-bottom:20px;">
            <?php echo htmlspecialchars($mensagem); ?>
        </div>
    <?php endif; ?>

    <?php if (!$estagio): ?>
        <!-- Sem estágio activo -->
        <div class="content-section">
            <div class="empty-state">
                <?php echo icone('relatorios', 48); ?>
                <h3>Sem estágio ativo</h3>
                <p>É necessário ter um estágio em curso para submeter fichas de atividades.</p>
            </div>
        </div>
    <?php else: ?>

        <!-- Resumo de fichas submetidas -->
        <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));">
            <div class="stat-card">
                <div class="stat-header">
                    <span class="stat-title">Total de Fichas</span>
                    <div class="stat-icon"><?php echo icone('relatorios', 22); ?></div>
                </div>
                <div class="stat-value"><?php echo count($relatorios); ?></div>
                <div class="stat-label">fichas criadas</div>
            </div>
            <div class="stat-card green">
                <div class="stat-header">
                    <span class="stat-title">Aprovadas</span>
                    <div class="stat-icon"><?php echo icone('validar', 22); ?></div>
                </div>
                <div class="stat-value"><?php echo count(array_filter($relatorios, fn($r) => $r['estado'] === 'aprovado')); ?></div>
                <div class="stat-label">pelo professor orientador</div>
            </div>
            <div class="stat-card orange">
                <div class="stat-header">
                    <span class="stat-title">Submetidas</span>
                    <div class="stat-icon"><?php echo icone('horas', 22); ?></div>
                </div>
                <div class="stat-value"><?php echo count(array_filter($relatorios, fn($r) => $r['estado'] === 'submetido')); ?></div>
                <div class="stat-label">aguardam avaliação</div>
            </div>
        </div>

        <!-- Botão para abrir o modal da nova ficha -->
        <div style="display:flex; justify-content:flex-end; margin-bottom:20px;">
            <button onclick="abrirModal()" class="btn btn-primary">
                + Nova Ficha Semanal
            </button>
        </div>

        <!-- Lista de fichas submetidas -->
        <div class="content-section">
            <h2 class="section-title">Fichas Submetidas</h2>

            <?php if (empty($relatorios)): ?>
                <div class="empty-state">
                    <?php echo icone('relatorios', 48); ?>
                    <h3>Nenhuma ficha ainda</h3>
                    <p>Submeta a ficha da sua primeira semana de estágio.</p>
                    <button onclick="abrirModal()" class="btn btn-primary" style="margin-top:15px;">
                        Criar Primeira Ficha
                    </button>
                </div>
            <?php else: ?>
                <?php foreach ($relatorios as $r):
                    $info = $estado_info[$r['estado']] ?? $estado_info['rascunho'];
                ?>
                <div class="ficha-card <?php echo htmlspecialchars($r['estado']); ?>">
                    <div class="ficha-header">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <span class="semana-badge">Semana <?php echo (int)$r['numero_semana']; ?></span>
                            <span class="badge <?php echo $info['badge']; ?>"><?php echo $info['texto']; ?></span>
                        </div>
                        <!-- Autoavaliação do aluno em /20 -->
                        <?php if ($r['autoavaliacao_nota'] !== null): ?>
                            <span class="nota-badge">
                                <?php echo icone('avaliacoes', 14); ?>
                                Autoavaliação: <?php echo (int)$r['autoavaliacao_nota']; ?>/20
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Período da ficha -->
                    <div class="ficha-meta">
                        Período: <?php echo date('d/m/Y', strtotime($r['data_inicio_semana'])); ?>
                        a <?php echo date('d/m/Y', strtotime($r['data_fim_semana'])); ?>
                        <?php if ($r['data_submissao']): ?>
                            &nbsp;·&nbsp; Submetida em <?php echo date('d/m/Y', strtotime($r['data_submissao'])); ?>
                        <?php endif; ?>
                    </div>

                    <!-- Objetivos do Perfil de Desempenho -->
                    <?php if (!empty($r['objetivos_perfil'])): ?>
                    <div class="ficha-secao">
                        <div class="ficha-secao-label">Objetivos do Perfil de Desempenho</div>
                        <div class="ficha-secao-texto"><?php echo nl2br(htmlspecialchars($r['objetivos_perfil'])); ?></div>
                    </div>
                    <?php endif; ?>

                    <!-- Atividades Realizadas -->
                    <div class="ficha-secao">
                        <div class="ficha-secao-label">Atividades Realizadas</div>
                        <div class="ficha-secao-texto"><?php echo nl2br(htmlspecialchars($r['resumo_atividades'])); ?></div>
                    </div>

                    <!-- Avaliação do professor (nota e feedback), se existir -->
                    <?php if ($r['avaliacao_professor']): ?>
                    <div class="ficha-secao">
                        <div class="ficha-secao-label">Avaliação do Professor</div>
                        <div class="ficha-secao-texto" style="font-size:20px; color:#f39c12;">
                            <?php echo str_repeat('★', (int)$r['avaliacao_professor']) . str_repeat('☆', 5 - (int)$r['avaliacao_professor']); ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($r['feedback_professor']): ?>
                    <div class="feedback-box <?php echo $r['estado'] === 'necessita_revisao' ? 'revisao' : ''; ?>">
                        <strong style="font-size:13px;">
                            Feedback do Professor<?php echo $r['nome_professor'] ? ' (' . htmlspecialchars($r['nome_professor']) . ')' : ''; ?>:
                        </strong>
                        <p style="margin-top:8px; font-size:14px; line-height:1.6;">
                            <?php echo nl2br(htmlspecialchars($r['feedback_professor'])); ?>
                        </p>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    <?php endif; ?>
</main>

<!-- MODAL — Nova Ficha de Atividades (IMP_FCT_07.06) -->
<div id="modalNovaFicha" class="modal-overlay">
    <div class="modal">
        <h2>Nova Ficha de Atividades — Semana <?php echo $proxima_semana; ?></h2>

        <form method="POST" id="formFicha">
            <input type="hidden" name="acao" id="acao_ficha" value="rascunho">
            <input type="hidden" name="numero_semana" value="<?php echo $proxima_semana; ?>">

            <!-- Período (De / A) — espelha o campo "PERÍODO" da ficha em papel -->
            <div class="form-row">
                <div class="form-group">
                    <label>Início do Período <span class="required">*</span></label>
                    <input type="date" name="data_inicio_semana" required>
                </div>
                <div class="form-group">
                    <label>Fim do Período <span class="required">*</span></label>
                    <input type="date" name="data_fim_semana" required>
                </div>
            </div>

            <!-- Objetivos do Perfil de Desempenho (coluna 1 da ficha) -->
            <div class="form-group">
                <label>Objetivos do Perfil de Desempenho</label>
                <textarea name="objetivos_perfil"
                          placeholder="Indique os objetivos definidos para este período de estágio..."
                          style="min-height:100px;"></textarea>
                <small style="color:#95a5a6;">Corresponde à coluna 1 da ficha IMP_FCT_07.06</small>
            </div>

            <!-- Atividades Realizadas (coluna 2 da ficha) — obrigatório -->
            <div class="form-group">
                <label>Atividades Realizadas <span class="required">*</span></label>
                <textarea name="resumo_atividades"
                          placeholder="Descreva as atividades realizadas durante este período..."
                          required style="min-height:130px;"></textarea>
                <small style="color:#95a5a6;">Corresponde à coluna 2 da ficha IMP_FCT_07.06</small>
            </div>

            <!-- Autoavaliação /20 (coluna 3 da ficha) -->
            <div class="form-group">
                <label>Autoavaliação</label>
                <div class="nota-input-wrap">
                    <input type="number" name="autoavaliacao_nota"
                           min="0" max="20" placeholder="—"
                           style="width:80px; text-align:center; font-size:18px; font-weight:700;">
                    <span class="nota-max">/ 20</span>
                </div>
                <small style="color:#95a5a6;">Corresponde à coluna 3 da ficha (opcional)</small>
            </div>

            <div class="form-actions" style="margin-top:25px;">
                <button type="button" onclick="submeterFicha('submeter')" class="btn btn-primary">
                    Submeter ao Professor
                </button>
                <button type="button" onclick="submeterFicha('criar')" class="btn btn-secondary">
                    Guardar Rascunho
                </button>
                <button type="button" onclick="fecharModal()" class="btn btn-secondary">
                    Cancelar
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModal()  { document.getElementById('modalNovaFicha').classList.add('active'); }
function fecharModal() { document.getElementById('modalNovaFicha').classList.remove('active'); }

function submeterFicha(acao) {
    document.getElementById('acao_ficha').value = acao;
    document.getElementById('formFicha').submit();
}

// Fechar modal ao clicar fora dele
document.getElementById('modalNovaFicha').addEventListener('click', function(e) {
    if (e.target === this) fecharModal();
});
</script>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
