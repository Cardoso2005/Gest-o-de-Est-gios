<?php
/**
 * TAREFAS.PHP — Painel da Empresa
 *
 * A empresa pode:
 *   - Criar tarefas para os estagiários
 *   - Ver o progresso diário registado pelo aluno (subtarefas)
 *   - Validar ou pedir revisão de cada entrada diária
 */

require_once '../verificar_auth.php';
verificar_permissao('empresa');

$user       = obter_usuario_atual();
$nome       = $user['nome'];
$email      = $user['email'];
$id_empresa = $user['id'];
$pagina_ativa = 'tarefas';

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");


// Migração: adicionar colunas em falta se a tabela existia com esquema anterior
@$conn->query("ALTER TABLE tarefas ADD COLUMN IF NOT EXISTS titulo VARCHAR(255) NOT NULL DEFAULT 'Sem título'");
@$conn->query("ALTER TABLE tarefas ADD COLUMN IF NOT EXISTS descricao TEXT");
@$conn->query("ALTER TABLE tarefas ADD COLUMN IF NOT EXISTS data_inicio DATE DEFAULT NULL");
@$conn->query("ALTER TABLE tarefas ADD COLUMN IF NOT EXISTS data_fim_prevista DATE DEFAULT NULL");
@$conn->query("ALTER TABLE tarefas ADD COLUMN IF NOT EXISTS criado_por_tipo ENUM('empresa','professor','aluno') DEFAULT 'empresa'");
@$conn->query("ALTER TABLE tarefas ADD COLUMN IF NOT EXISTS criado_em DATETIME DEFAULT CURRENT_TIMESTAMP");
// Se existia coluna 'nome_tarefa' da versão antiga, copiar para 'titulo'
if ($conn->query("SHOW COLUMNS FROM tarefas LIKE 'nome_tarefa'")->num_rows > 0) {
    @$conn->query("UPDATE tarefas SET titulo = nome_tarefa WHERE titulo = 'Sem título' OR titulo = ''");
}


// ── Estagiários em curso nesta empresa ───────────────────────────────────────
$estagios = [];
$res = $conn->query("
    SELECT e.id_estagio, u.nome_completo AS nome_aluno
    FROM estagios e
    INNER JOIN alunos al ON e.id_aluno = al.id_aluno
    INNER JOIN utilizadores u ON al.id_utilizador = u.id_utilizador
    WHERE e.id_empresa = $id_empresa AND e.estado = 'em_curso'
    ORDER BY u.nome_completo ASC
");
while ($r = $res->fetch_assoc()) $estagios[] = $r;

// Estágio seleccionado (por URL ou o primeiro disponível)
$id_estagio_sel = intval($_GET['estagio'] ?? ($estagios[0]['id_estagio'] ?? 0));
$nome_aluno_sel = '';
foreach ($estagios as $e) {
    if ($e['id_estagio'] == $id_estagio_sel) $nome_aluno_sel = $e['nome_aluno'];
}

// ── Processar acções POST ─────────────────────────────────────────────────────
$mensagem      = '';
$tipo_mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    if ($acao === 'criar_tarefa' && $id_estagio_sel) {
        $titulo      = trim($_POST['titulo']            ?? '');
        $descricao   = trim($_POST['descricao']         ?? '');
        $data_inicio = trim($_POST['data_inicio']       ?? '') ?: null;
        $data_fim    = trim($_POST['data_fim_prevista'] ?? '') ?: null;

        if ($titulo) {
            $stmt = $conn->prepare(
                "INSERT INTO tarefas
                    (id_estagio, titulo, descricao, data_inicio, data_fim_prevista, criado_por_tipo)
                 VALUES (?, ?, ?, ?, ?, 'empresa')"
            );
            $stmt->bind_param("issss",
                $id_estagio_sel, $titulo, $descricao, $data_inicio, $data_fim
            );
            if ($stmt->execute()) {
                $mensagem      = 'Tarefa atribuída ao estagiário!';
                $tipo_mensagem = 'success';
            } else {
                $mensagem      = 'Erro ao criar tarefa.';
                $tipo_mensagem = 'error';
            }
            $stmt->close();
        }
    }

    // ── Validar / pedir revisão de subtarefa ───────────────────────────────
    if ($acao === 'validar' || $acao === 'revisao') {
        $id_sub     = intval($_POST['id_subtarefa'] ?? 0);
        $comentario = trim($_POST['comentario']     ?? '');
        $novo_estado = ($acao === 'validar') ? 'validado' : 'revisao';

        if ($id_sub) {
            $stmt = $conn->prepare(
                "UPDATE subtarefas SET estado=?, comentario_validacao=?, data_validacao=NOW()
                 WHERE id_subtarefa=?"
            );
            $stmt->bind_param("ssi", $novo_estado, $comentario, $id_sub);
            $stmt->execute();
            $stmt->close();
            $mensagem      = $acao === 'validar' ? 'Progresso validado!' : 'Pedido de revisão enviado ao aluno.';
            $tipo_mensagem = 'success';
        }
    }
}

// ── Buscar tarefas + subtarefas numa só passagem ──────────────────────────────
$tarefas    = [];
$subtarefas = []; // indexado por id_tarefa

if ($id_estagio_sel) {
    // Tarefas com contagens agregadas
    $res = $conn->query("
        SELECT
            t.id_tarefa, t.titulo, t.descricao, t.estado,
            t.data_inicio, t.data_fim_prevista, t.criado_por_tipo, t.criado_em,
            COUNT(s.id_subtarefa)                               AS total_sub,
            SUM(CASE WHEN s.estado='submetido' THEN 1 ELSE 0 END) AS sub_pendentes,
            SUM(CASE WHEN s.estado='validado'  THEN 1 ELSE 0 END) AS sub_validadas,
            COALESCE(SUM(s.horas_dedicadas), 0)                 AS horas_total
        FROM tarefas t
        LEFT JOIN subtarefas s ON s.id_tarefa = t.id_tarefa
        WHERE t.id_estagio = $id_estagio_sel
        GROUP BY t.id_tarefa
        ORDER BY (t.estado = 'concluida') ASC, t.criado_em DESC
    ");
    while ($r = $res->fetch_assoc()) $tarefas[] = $r;

    // Todas as subtarefas deste estágio de uma vez
    $res = $conn->query("
        SELECT s.*
        FROM subtarefas s
        INNER JOIN tarefas t ON s.id_tarefa = t.id_tarefa
        WHERE t.id_estagio = $id_estagio_sel
        ORDER BY s.data_registo DESC
    ");
    while ($s = $res->fetch_assoc()) {
        $subtarefas[$s['id_tarefa']][] = $s;
    }
}

// Fechar ligação depois de ter todos os dados
$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tarefas - Empresa FCT</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        .sidebar { background-color: #2d1a06; }
        .sidebar-header { background-color: #3d2408; }
        .menu-item:hover  { background-color: rgba(180,83,9,0.1); border-left-color: #b45309; }
        .menu-item.active { background-color: rgba(180,83,9,0.15); border-left-color: #b45309; }

        .tarefa-bloco {
            background: white; border: 1px solid #ecf0f1;
            border-left: 4px solid #b45309; border-radius: 10px;
            margin-bottom: 20px; overflow: hidden;
        }
        .tarefa-bloco.concluida { border-left-color: #27ae60; opacity: .85; }
        .tarefa-bloco.pendente  { border-left-color: #95a5a6; }

        .tarefa-head {
            padding: 16px 20px; display: flex; justify-content: space-between;
            align-items: flex-start; border-bottom: 1px solid #f5f5f5;
        }
        .tarefa-titulo { font-size: 15px; font-weight: 700; color: #2c3e50; margin-bottom: 3px; }
        .tarefa-meta   { font-size: 12px; color: #95a5a6; }

        .prog-wrap  { padding: 10px 20px; background: #f9fafb; border-bottom: 1px solid #f0f0f0; }
        .prog-texto { display: flex; justify-content: space-between; font-size: 12px; color: #6c757d; margin-bottom: 5px; }
        .prog-bar   { height: 5px; background: #e9ecef; border-radius: 3px; overflow: hidden; }
        .prog-fill  { height: 100%; background: #b45309; border-radius: 3px; }

        .sub-row {
            padding: 12px 20px; border-bottom: 1px solid #f8f8f8;
            display: flex; align-items: flex-start; gap: 12px;
        }
        .sub-row:last-child { border-bottom: none; }
        .sub-dot   { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; margin-top: 4px; }
        .sub-dot.submetido { background: #3498db; }
        .sub-dot.validado  { background: #27ae60; }
        .sub-dot.revisao   { background: #e74c3c; }
        .sub-data  { font-size: 12px; color: #95a5a6; width: 72px; flex-shrink: 0; margin-top: 1px; }
        .sub-desc  { flex: 1; font-size: 13px; color: #2c3e50; line-height: 1.5; min-width: 0; }
        .sub-acoes { flex-shrink: 0; display: flex; gap: 6px; align-items: center; }

        .modal-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,.5); z-index: 9999;
            align-items: center; justify-content: center; padding: 20px;
        }
        .modal-overlay.active { display: flex; }
        .modal { background: white; border-radius: 12px; padding: 28px; width: 100%; max-width: 500px; }
        .modal h2 { font-size: 18px; color: #2c3e50; margin-bottom: 16px; font-weight: 700; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">
    <div class="page-header">
        <h1>Tarefas dos Estagiários</h1>
        <p>Atribua tarefas e valide o progresso diário registado pelo aluno</p>
    </div>

    <?php if ($mensagem): ?>
        <div class="alert alert-<?php echo $tipo_mensagem; ?>" style="margin-bottom:16px; padding:12px 16px; border-radius:8px;">
            <?php echo htmlspecialchars($mensagem); ?>
        </div>
    <?php endif; ?>

    <?php if (empty($estagios)): ?>
        <div class="content-section">
            <div class="empty-state">
                <?php echo icone('aluno', 48); ?>
                <h3>Sem estagiários activos</h3>
                <p>Não há estagiários FCT em curso nesta empresa.</p>
            </div>
        </div>
    <?php else: ?>

        <!-- Selector de estagiário + botão nova tarefa -->
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; gap:12px; flex-wrap:wrap;">
            <div style="display:flex; align-items:center; gap:10px;">
                <label style="font-weight:600; color:#2c3e50; white-space:nowrap;">Estagiário:</label>
                <select onchange="location.href='tarefas.php?estagio='+this.value"
                        style="padding:8px 12px; border:2px solid #ecf0f1; border-radius:8px; font-size:14px;">
                    <?php foreach ($estagios as $e): ?>
                        <option value="<?php echo $e['id_estagio']; ?>"
                            <?php echo $e['id_estagio'] == $id_estagio_sel ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($e['nome_aluno']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($id_estagio_sel): ?>
            <button onclick="document.getElementById('modalNovaTarefa').classList.add('active')"
                    class="btn btn-primary">
                + Atribuir Nova Tarefa
            </button>
            <?php endif; ?>
        </div>

        <?php if (!$id_estagio_sel): ?>
            <div class="content-section">
                <div class="empty-state">
                    <?php echo icone('tarefas', 48); ?>
                    <h3>Selecione um estagiário</h3>
                </div>
            </div>
        <?php elseif (empty($tarefas)): ?>
            <div class="content-section">
                <div class="empty-state">
                    <?php echo icone('tarefas', 48); ?>
                    <h3>Sem tarefas atribuídas</h3>
                    <p>Atribua a primeira tarefa a <?php echo htmlspecialchars($nome_aluno_sel); ?>.</p>
                </div>
            </div>
        <?php else: ?>

            <?php foreach ($tarefas as $t):
                $total_sub    = (int)$t['total_sub'];
                $sub_pend     = (int)$t['sub_pendentes'];
                $sub_val      = (int)$t['sub_validadas'];
                $perc         = $total_sub > 0 ? round(($sub_val / $total_sub) * 100) : 0;
                $subs_tarefa  = $subtarefas[$t['id_tarefa']] ?? [];
            ?>
            <div class="tarefa-bloco <?php echo htmlspecialchars($t['estado']); ?>">

                <div class="tarefa-head">
                    <div>
                        <div class="tarefa-titulo"><?php echo htmlspecialchars($t['titulo']); ?></div>
                        <?php if ($t['descricao']): ?>
                            <div class="tarefa-meta" style="margin-top:3px; color:#6c757d;">
                                <?php echo htmlspecialchars(mb_strimwidth($t['descricao'], 0, 120, '…')); ?>
                            </div>
                        <?php endif; ?>
                        <div class="tarefa-meta" style="margin-top:5px;">
                            <?php echo $total_sub; ?> entradas ·
                            <span style="color:#e74c3c;"><?php echo $sub_pend; ?> por validar</span> ·
                            <span style="color:#27ae60;"><?php echo $sub_val; ?> validadas</span>
                            <?php if ($t['horas_total'] > 0): ?>
                                · <?php echo horas_para_texto((float)$t['horas_total']); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <span class="badge <?php echo $t['estado'] === 'concluida' ? 'badge-success' : ($t['estado'] === 'em_progresso' ? 'badge-info' : 'badge-secondary'); ?>">
                        <?php echo $t['estado'] === 'concluida' ? 'Concluída' : ($t['estado'] === 'em_progresso' ? 'Em Progresso' : 'Pendente'); ?>
                    </span>
                </div>

                <!-- Barra de progresso -->
                <?php if ($total_sub > 0): ?>
                <div class="prog-wrap">
                    <div class="prog-texto">
                        <span><?php echo $sub_val; ?>/<?php echo $total_sub; ?> entradas validadas</span>
                        <span><?php echo $perc; ?>%</span>
                    </div>
                    <div class="prog-bar"><div class="prog-fill" style="width:<?php echo $perc; ?>%;"></div></div>
                </div>
                <?php endif; ?>

                <!-- Entradas diárias do aluno -->
                <?php if (empty($subs_tarefa)): ?>
                    <div style="padding:18px 20px; font-size:13px; color:#95a5a6; font-style:italic;">
                        O aluno ainda não registou progresso nesta tarefa.
                    </div>
                <?php else: ?>
                    <?php foreach ($subs_tarefa as $s): ?>
                    <div class="sub-row">
                        <div class="sub-dot <?php echo htmlspecialchars($s['estado']); ?>"></div>
                        <div class="sub-data"><?php echo date('d/m/Y', strtotime($s['data_registo'])); ?></div>
                        <div class="sub-desc">
                            <?php echo nl2br(htmlspecialchars($s['descricao'])); ?>
                            <?php if ($s['notas_adicionais']): ?>
                                <div style="font-size:12px; color:#6c757d; margin-top:3px; font-style:italic;">
                                    Notas: <?php echo htmlspecialchars($s['notas_adicionais']); ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($s['comentario_validacao']): ?>
                                <div style="font-size:12px; color:#27ae60; margin-top:3px;">
                                    Feedback enviado: <?php echo htmlspecialchars($s['comentario_validacao']); ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($s['horas_dedicadas']): ?>
                                <span style="font-size:12px; color:#6c757d;">
                                    · <?php echo horas_para_texto((float)$s['horas_dedicadas']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="sub-acoes">
                            <?php if ($s['estado'] === 'submetido'): ?>
                                <button onclick="abrirValidacao(<?php echo (int)$s['id_subtarefa']; ?>, 'validar')"
                                        class="btn btn-sm" style="background:#27ae60; color:white;">Validar</button>
                                <button onclick="abrirValidacao(<?php echo (int)$s['id_subtarefa']; ?>, 'revisao')"
                                        class="btn btn-sm btn-secondary">Revisão</button>
                            <?php elseif ($s['estado'] === 'validado'): ?>
                                <span class="badge badge-success">Validado</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Revisão</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php endif; ?>
</main>

<!-- Modal nova tarefa -->
<div id="modalNovaTarefa" class="modal-overlay">
    <div class="modal">
        <h2>Atribuir Nova Tarefa</h2>
        <p style="font-size:13px; color:#6c757d; margin-top:-8px; margin-bottom:16px;">
            Para: <strong><?php echo htmlspecialchars($nome_aluno_sel); ?></strong>
        </p>
        <form method="POST">
            <input type="hidden" name="acao" value="criar_tarefa">
            <div class="form-group">
                <label>Título <span class="required">*</span></label>
                <input type="text" name="titulo" placeholder="Ex: Desenvolver jogo RPG" required>
            </div>
            <div class="form-group">
                <label>Descrição / Objetivos</label>
                <textarea name="descricao"
                          placeholder="Descreva a tarefa e os objetivos que o aluno deve atingir…"
                          style="min-height:80px;"></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Data de Início</label>
                    <input type="date" name="data_inicio" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label>Prazo Previsto</label>
                    <input type="date" name="data_fim_prevista">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Criar Tarefa</button>
                <button type="button"
                        onclick="document.getElementById('modalNovaTarefa').classList.remove('active')"
                        class="btn btn-secondary">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal validação de subtarefa -->
<div id="modalValidacao" class="modal-overlay">
    <div class="modal">
        <h2 id="tituloValidacao">Validar Progresso</h2>
        <form method="POST">
            <input type="hidden" name="acao"         id="acaoValidacao">
            <input type="hidden" name="id_subtarefa" id="idSubtarefaVal">
            <div class="form-group">
                <label>Comentário / Feedback <span style="color:#95a5a6;">(opcional)</span></label>
                <textarea name="comentario"
                          placeholder="Escreva um comentário para o aluno…"
                          style="min-height:80px;"></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Confirmar</button>
                <button type="button"
                        onclick="document.getElementById('modalValidacao').classList.remove('active')"
                        class="btn btn-secondary">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirValidacao(id, acao) {
    document.getElementById('idSubtarefaVal').value  = id;
    document.getElementById('acaoValidacao').value   = acao;
    document.getElementById('tituloValidacao').textContent =
        acao === 'validar' ? 'Validar Progresso do Aluno' : 'Pedir Revisão ao Aluno';
    document.getElementById('modalValidacao').classList.add('active');
}
document.querySelectorAll('.modal-overlay').forEach(function(el) {
    el.addEventListener('click', function(e) {
        if (e.target === el) el.classList.remove('active');
    });
});
</script>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
