<?php
require_once '../verificar_auth.php';
verificar_permissao('aluno');

$user          = obter_usuario_atual();
$nome          = $user['nome'];
$email         = $user['email'];
$id_utilizador = $user['id'];
$pagina_ativa  = 'tarefas';

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");

// Migração: adicionar colunas que podem faltar se a tabela foi criada por uma versão anterior do código
// ALTER TABLE com IF NOT EXISTS é suportado no MySQL 8.0+ e MariaDB 10.0+
// Se falhar, ignorar silenciosamente (a tabela pode já ter as colunas)
@$conn->query("ALTER TABLE tarefas ADD COLUMN IF NOT EXISTS titulo VARCHAR(255) NOT NULL DEFAULT 'Sem título'");
@$conn->query("ALTER TABLE tarefas ADD COLUMN IF NOT EXISTS descricao TEXT");
@$conn->query("ALTER TABLE tarefas ADD COLUMN IF NOT EXISTS data_inicio DATE DEFAULT NULL");
@$conn->query("ALTER TABLE tarefas ADD COLUMN IF NOT EXISTS data_fim_prevista DATE DEFAULT NULL");
@$conn->query("ALTER TABLE tarefas ADD COLUMN IF NOT EXISTS criado_por_tipo ENUM('empresa','professor','aluno') DEFAULT 'aluno'");
@$conn->query("ALTER TABLE tarefas ADD COLUMN IF NOT EXISTS criado_em DATETIME DEFAULT CURRENT_TIMESTAMP");
// Corrigir coluna 'nome_tarefa' se existir da versão antiga — copiar para 'titulo'
if ($conn->query("SHOW COLUMNS FROM tarefas LIKE 'nome_tarefa'")->num_rows > 0) {
    @$conn->query("UPDATE tarefas SET titulo = nome_tarefa WHERE titulo = 'Sem título' OR titulo = ''");
}

// Obter aluno e estágio activo
$id_aluno = null;
$stmt = $conn->prepare("SELECT id_aluno FROM alunos WHERE id_utilizador = ?");
if ($stmt) {
    $stmt->bind_param("i", $id_utilizador);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $id_aluno = $row['id_aluno'] ?? null;
}

$estagio = null;
if ($id_aluno) {
    $stmt = $conn->prepare(
        "SELECT e.id_estagio, emp.nome_empresa
         FROM estagios e
         INNER JOIN empresas emp ON e.id_empresa = emp.id_empresa
         WHERE e.id_aluno = ? AND e.estado = 'em_curso' LIMIT 1"
    );
    if ($stmt) {
        $stmt->bind_param("i", $id_aluno);
        $stmt->execute();
        $estagio = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

// Processar POST
$mensagem = $tipo_mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $estagio) {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'criar_tarefa') {
        $titulo      = trim($_POST['titulo']            ?? '');
        $descricao   = trim($_POST['descricao']         ?? '');
        $data_inicio = trim($_POST['data_inicio']       ?? '') ?: null;
        $data_fim    = trim($_POST['data_fim_prevista'] ?? '') ?: null;

        if ($titulo) {
            $stmt = $conn->prepare(
                "INSERT INTO tarefas (id_estagio, titulo, descricao, data_inicio, data_fim_prevista, criado_por_tipo)
                 VALUES (?, ?, ?, ?, ?, 'aluno')"
            );
            if ($stmt) {
                $stmt->bind_param("issss", $estagio['id_estagio'], $titulo, $descricao, $data_inicio, $data_fim);
                $stmt->execute() ? ($mensagem='Tarefa criada!') && ($tipo_mensagem='success')
                                 : ($mensagem='Erro: '.$conn->error) && ($tipo_mensagem='error');
                $stmt->close();
            }
        } else {
            $mensagem = 'O título é obrigatório.'; $tipo_mensagem = 'error';
        }
    }

    elseif ($acao === 'submeter_subtarefa') {
        $id_tarefa = intval($_POST['id_tarefa']     ?? 0);
        $data      = trim($_POST['data_registo']    ?? date('Y-m-d'));
        $descricao = trim($_POST['descricao_dia']   ?? '');
        $notas     = trim($_POST['notas_adicionais']?? '') ?: null;

        // Horas: guardar como string para evitar problemas com bind_param 'd' e null
        $horas_raw = trim($_POST['horas_dedicadas'] ?? '');
        $horas     = ($horas_raw !== '' && floatval($horas_raw) > 0) ? floatval($horas_raw) : null;

        if ($id_tarefa && $descricao && $data) {
            // Confirmar que a tarefa é deste estágio
            $stmt = $conn->prepare("SELECT id_tarefa FROM tarefas WHERE id_tarefa = ? AND id_estagio = ?");
            $ok = false;
            if ($stmt) {
                $stmt->bind_param("ii", $id_tarefa, $estagio['id_estagio']);
                $stmt->execute();
                $ok = $stmt->get_result()->num_rows > 0;
                $stmt->close();
            }

            if ($ok) {
                // Usar 's' para horas (MySQL aceita decimal como string)
                $horas_str = ($horas !== null) ? (string)$horas : null;
                $stmt = $conn->prepare(
                    "INSERT INTO subtarefas (id_tarefa, data_registo, descricao, horas_dedicadas, notas_adicionais)
                     VALUES (?, ?, ?, ?, ?)"
                );
                if ($stmt) {
                    $stmt->bind_param("issss", $id_tarefa, $data, $descricao, $horas_str, $notas);
                    if ($stmt->execute()) {
                        $mensagem = 'Progresso registado!'; $tipo_mensagem = 'success';
                        $conn->query("UPDATE tarefas SET estado='em_progresso' WHERE id_tarefa=$id_tarefa AND estado='pendente'");
                    } else {
                        $mensagem = 'Erro: '.$stmt->error; $tipo_mensagem = 'error';
                    }
                    $stmt->close();
                }
            }
        } else {
            $mensagem = 'Preenche a data e o que fizeste hoje.'; $tipo_mensagem = 'error';
        }
    }

    elseif ($acao === 'concluir_tarefa') {
        $id_tarefa = intval($_POST['id_tarefa'] ?? 0);
        if ($id_tarefa) {
            $stmt = $conn->prepare("UPDATE tarefas SET estado='concluida' WHERE id_tarefa=? AND id_estagio=?");
            if ($stmt) { $stmt->bind_param("ii",$id_tarefa,$estagio['id_estagio']); $stmt->execute(); $stmt->close(); }
            $mensagem = 'Tarefa concluída.'; $tipo_mensagem = 'success';
        }
    }
}

// Carregar tarefas e subtarefas (tudo de uma vez, sem abrir novas ligações)
$tarefas = $subtarefas = [];
if ($estagio) {
    $res = $conn->query(
        "SELECT t.id_tarefa, t.titulo, t.descricao, t.estado,
                t.data_inicio, t.data_fim_prevista, t.criado_por_tipo, t.criado_em,
                COUNT(s.id_subtarefa)                                  AS total_sub,
                SUM(CASE WHEN s.estado='validado' THEN 1 ELSE 0 END)  AS sub_validadas,
                COALESCE(SUM(s.horas_dedicadas), 0)                    AS horas_total,
                MAX(s.data_registo)                                    AS ultimo_progresso
         FROM tarefas t
         LEFT JOIN subtarefas s ON s.id_tarefa = t.id_tarefa
         WHERE t.id_estagio = {$estagio['id_estagio']}
         GROUP BY t.id_tarefa
         ORDER BY (t.estado='concluida') ASC, t.criado_em DESC"
    );
    if ($res) while ($r = $res->fetch_assoc()) $tarefas[] = $r;

    $res = $conn->query(
        "SELECT s.* FROM subtarefas s
         INNER JOIN tarefas t ON s.id_tarefa = t.id_tarefa
         WHERE t.id_estagio = {$estagio['id_estagio']}
         ORDER BY s.data_registo DESC"
    );
    if ($res) while ($s = $res->fetch_assoc()) $subtarefas[$s['id_tarefa']][] = $s;
}

$conn->close();

$estado_info = [
    'pendente'     => ['badge-secondary','Pendente'],
    'em_progresso' => ['badge-info','Em Progresso'],
    'concluida'    => ['badge-success','Concluída'],
    'cancelada'    => ['badge-danger','Cancelada'],
];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tarefas - Gestão FCT</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        .tarefa-card { background:white; border:1px solid #ecf0f1; border-left:4px solid #3498db; border-radius:10px; margin-bottom:18px; overflow:hidden; transition:box-shadow .2s; }
        .tarefa-card:hover { box-shadow:0 4px 14px rgba(0,0,0,.08); }
        .tarefa-card.concluida { border-left-color:#27ae60; opacity:.88; }
        .tarefa-card.pendente  { border-left-color:#95a5a6; }
        .tarefa-header { padding:18px 22px; display:flex; justify-content:space-between; align-items:flex-start; border-bottom:1px solid #f5f5f5; }
        .tarefa-titulo { font-size:16px; font-weight:700; color:#2c3e50; margin-bottom:4px; }
        .tarefa-meta   { font-size:12px; color:#95a5a6; }
        .prog-wrap  { padding:12px 22px; background:#f9fafb; border-bottom:1px solid #f0f0f0; }
        .prog-texto { display:flex; justify-content:space-between; font-size:12px; color:#6c757d; margin-bottom:6px; }
        .prog-bar   { height:6px; background:#e9ecef; border-radius:3px; overflow:hidden; }
        .prog-fill  { height:100%; background:#27ae60; border-radius:3px; }
        .subs-lista  { padding:0 22px 4px; }
        .sub-item { display:flex; align-items:flex-start; gap:12px; padding:11px 0; border-bottom:1px solid #f5f5f5; }
        .sub-item:last-child { border-bottom:none; }
        .sub-dot  { width:10px; height:10px; border-radius:50%; flex-shrink:0; margin-top:4px; }
        .sub-dot.submetido { background:#3498db; }
        .sub-dot.validado  { background:#27ae60; }
        .sub-dot.revisao   { background:#e74c3c; }
        .sub-data { font-size:12px; color:#95a5a6; white-space:nowrap; flex-shrink:0; width:72px; }
        .sub-desc { font-size:13px; color:#2c3e50; line-height:1.5; flex:1; min-width:0; }
        .sub-horas{ font-size:12px; color:#6c757d; white-space:nowrap; flex-shrink:0; }
        .tarefa-acoes { padding:12px 22px; display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
        .legenda { display:flex; gap:16px; flex-wrap:wrap; font-size:12px; color:#6c757d; margin-bottom:16px; padding:10px 16px; background:#f9fafb; border-radius:8px; }
        .legenda-item { display:flex; align-items:center; gap:6px; }
        .legenda-dot  { width:10px; height:10px; border-radius:50%; }
        .modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); z-index:9999; align-items:flex-start; justify-content:center; overflow-y:auto; padding:30px 16px; }
        .modal-overlay.active { display:flex; }
        .modal { background:white; border-radius:14px; padding:30px; width:100%; max-width:580px; margin:auto; }
        .modal h2 { font-size:18px; color:#2c3e50; margin-bottom:20px; font-weight:700; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>
<main class="main-content">
    <div class="page-header">
        <h1>Tarefas do Estágio</h1>
        <p>Acompanha as tarefas e regista o progresso diário</p>
        <div class="breadcrumb"><a href="dashboard.php">Início</a> › <span>Tarefas</span></div>
    </div>

    <?php if ($mensagem): ?>
    <div class="alert alert-<?php echo $tipo_mensagem; ?>" style="margin-bottom:16px;padding:12px 16px;border-radius:8px;">
        <?php echo htmlspecialchars($mensagem); ?>
    </div>
    <?php endif; ?>

    <?php if (!$estagio): ?>
    <div class="content-section"><div class="empty-state">
        <?php echo icone('tarefas',48); ?>
        <h3>Sem estágio activo</h3>
        <p>Precisas de ter um estágio em curso para ver as tarefas.</p>
    </div></div>

    <?php else: ?>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:10px;">
        <span style="font-size:14px;color:#7f8c8d;">
            <strong style="color:#2c3e50;"><?php echo count($tarefas); ?></strong> tarefa<?php echo count($tarefas)!=1?'s':''; ?> em
            <strong><?php echo htmlspecialchars($estagio['nome_empresa']); ?></strong>
        </span>
        <button onclick="abrirModal('modalNovaTarefa')" class="btn btn-primary">+ Nova Tarefa</button>
    </div>

    <div class="legenda">
        <div class="legenda-item"><div class="legenda-dot" style="background:#3498db;"></div> Submetido (aguarda validação)</div>
        <div class="legenda-item"><div class="legenda-dot" style="background:#27ae60;"></div> Validado</div>
        <div class="legenda-item"><div class="legenda-dot" style="background:#e74c3c;"></div> Pede revisão</div>
    </div>

    <?php if (empty($tarefas)): ?>
    <div class="content-section"><div class="empty-state">
        <?php echo icone('tarefas',48); ?>
        <h3>Sem tarefas ainda</h3>
        <p>Cria uma tarefa ou aguarda que a empresa te atribua uma.</p>
        <button onclick="abrirModal('modalNovaTarefa')" class="btn btn-primary" style="margin-top:15px;">Criar Primeira Tarefa</button>
    </div></div>

    <?php else: ?>
    <?php foreach ($tarefas as $t):
        $info      = $estado_info[$t['estado']] ?? $estado_info['pendente'];
        $total     = (int)$t['total_sub'];
        $validadas = (int)$t['sub_validadas'];
        $perc      = $total > 0 ? round(($validadas/$total)*100) : 0;
        $subs      = $subtarefas[$t['id_tarefa']] ?? [];
    ?>
    <div class="tarefa-card <?php echo htmlspecialchars($t['estado']); ?>">
        <div class="tarefa-header">
            <div style="flex:1;min-width:0;">
                <div class="tarefa-titulo"><?php echo htmlspecialchars($t['titulo']); ?></div>
                <?php if ($t['descricao']): ?>
                <div class="tarefa-meta" style="margin-top:4px;color:#6c757d;line-height:1.5;">
                    <?php echo htmlspecialchars(mb_strimwidth($t['descricao'],0,140,'…')); ?>
                </div>
                <?php endif; ?>
                <div class="tarefa-meta" style="margin-top:6px;">
                    Criada por: <?php echo $t['criado_por_tipo']==='empresa'?'Empresa':($t['criado_por_tipo']==='professor'?'Professor':'Ti'); ?>
                    <?php if ($t['data_inicio']): ?> · <?php echo date('d/m/Y',strtotime($t['data_inicio'])); ?><?php if($t['data_fim_prevista']): ?> → <?php echo date('d/m/Y',strtotime($t['data_fim_prevista'])); ?><?php endif; ?><?php endif; ?>
                    <?php if ($t['horas_total']>0): ?> · <?php echo horas_para_texto((float)$t['horas_total']); ?> registadas<?php endif; ?>
                    <?php if ($t['ultimo_progresso']): ?> · último progresso <?php echo date('d/m/Y',strtotime($t['ultimo_progresso'])); ?><?php endif; ?>
                </div>
            </div>
            <span class="badge <?php echo $info[0]; ?>" style="flex-shrink:0;margin-left:12px;"><?php echo $info[1]; ?></span>
        </div>

        <?php if ($total > 0): ?>
        <div class="prog-wrap">
            <div class="prog-texto"><span><?php echo $validadas; ?>/<?php echo $total; ?> entradas validadas</span><span><?php echo $perc; ?>%</span></div>
            <div class="prog-bar"><div class="prog-fill" style="width:<?php echo $perc; ?>%;"></div></div>
        </div>
        <?php endif; ?>

        <?php if (!empty($subs)): ?>
        <div class="subs-lista">
            <?php if (count($subs) > 8): ?>
            <div style="padding:6px 0;font-size:12px;color:#95a5a6;text-align:center;">
                Mostrando as 8 entradas mais recentes de <?php echo count($subs); ?>
            </div>
            <?php endif; ?>
            <?php foreach (array_slice($subs,0,8) as $s): ?>
            <div class="sub-item">
                <div class="sub-dot <?php echo htmlspecialchars($s['estado']); ?>"></div>
                <div class="sub-data"><?php echo date('d/m/Y',strtotime($s['data_registo'])); ?></div>
                <div class="sub-desc">
                    <?php echo nl2br(htmlspecialchars($s['descricao'])); ?>
                    <?php if ($s['notas_adicionais']): ?><div style="font-size:12px;color:#6c757d;margin-top:3px;font-style:italic;">Notas: <?php echo htmlspecialchars($s['notas_adicionais']); ?></div><?php endif; ?>
                    <?php if ($s['comentario_validacao']): ?><div style="font-size:12px;color:#27ae60;margin-top:3px;">Feedback: <?php echo htmlspecialchars($s['comentario_validacao']); ?></div><?php endif; ?>
                </div>
                <?php if ($s['horas_dedicadas']): ?><div class="sub-horas"><?php echo horas_para_texto((float)$s['horas_dedicadas']); ?></div><?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php elseif ($t['estado']!=='concluida'): ?>
        <div style="padding:16px 22px;font-size:13px;color:#95a5a6;font-style:italic;">Ainda não registaste progresso. Clica em "+ Progresso de Hoje".</div>
        <?php endif; ?>

        <div class="tarefa-acoes">
            <?php if ($t['estado']!=='concluida' && $t['estado']!=='cancelada'): ?>
            <button onclick="abrirProgresso(<?php echo (int)$t['id_tarefa']; ?>,'<?php echo htmlspecialchars(addslashes($t['titulo'])); ?>')" class="btn btn-primary btn-sm">+ Progresso de Hoje</button>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Marcar como concluída?')">
                <input type="hidden" name="acao" value="concluir_tarefa">
                <input type="hidden" name="id_tarefa" value="<?php echo (int)$t['id_tarefa']; ?>">
                <button type="submit" class="btn btn-secondary btn-sm">Concluir Tarefa</button>
            </form>
            <?php else: ?>
            <span style="font-size:13px;color:#27ae60;display:flex;align-items:center;gap:6px;"><?php echo icone('validar',14); ?> Concluída</span>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
    <?php endif; ?>
</main>

<div id="modalNovaTarefa" class="modal-overlay">
    <div class="modal">
        <h2>Nova Tarefa</h2>
        <p style="font-size:13px;color:#6c757d;margin-top:-12px;margin-bottom:20px;">Define a tarefa. Depois registas o progresso dia a dia.</p>
        <form method="POST">
            <input type="hidden" name="acao" value="criar_tarefa">
            <div class="form-group"><label>Título <span class="required">*</span></label><input type="text" name="titulo" placeholder="Ex: Desenvolver jogo RPG" required></div>
            <div class="form-group"><label>Descrição / Objetivos</label><textarea name="descricao" placeholder="Descreve a tarefa e os objetivos…" style="min-height:90px;"></textarea></div>
            <div class="form-row">
                <div class="form-group"><label>Início</label><input type="date" name="data_inicio" value="<?php echo date('Y-m-d'); ?>"></div>
                <div class="form-group"><label>Prazo</label><input type="date" name="data_fim_prevista"></div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Criar Tarefa</button>
                <button type="button" onclick="fecharModal('modalNovaTarefa')" class="btn btn-secondary">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<div id="modalProgresso" class="modal-overlay">
    <div class="modal">
        <h2>Progresso de Hoje</h2>
        <p id="subTituloProgresso" style="font-size:13px;color:#6c757d;margin-top:-12px;margin-bottom:20px;"></p>
        <form method="POST">
            <input type="hidden" name="acao" value="submeter_subtarefa">
            <input type="hidden" name="id_tarefa" id="inputIdTarefa">
            <div class="form-group"><label>Data <span class="required">*</span></label><input type="date" name="data_registo" value="<?php echo date('Y-m-d'); ?>" required></div>
            <div class="form-group">
                <label>O que fiz hoje <span class="required">*</span></label>
                <textarea name="descricao_dia" placeholder="Descreve em detalhe o que trabalhaste hoje…" required style="min-height:130px;"></textarea>
                <small style="color:#95a5a6;">Este registo vai ser visto pela empresa e pelo professor.</small>
            </div>
            <div class="form-group"><label>Horas dedicadas hoje</label><input type="number" name="horas_dedicadas" min="0" max="12" step="0.5" placeholder="Ex: 3.5" style="max-width:120px;"></div>
            <div class="form-group"><label>Notas / Dificuldades <span style="color:#95a5a6;">(opcional)</span></label><textarea name="notas_adicionais" placeholder="Dificuldades encontradas, questões a resolver…" style="min-height:70px;"></textarea></div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Submeter Progresso</button>
                <button type="button" onclick="fecharModal('modalProgresso')" class="btn btn-secondary">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModal(id) { document.getElementById(id).classList.add('active'); }
function fecharModal(id) { document.getElementById(id).classList.remove('active'); }
function abrirProgresso(idTarefa, titulo) {
    document.getElementById('inputIdTarefa').value = idTarefa;
    document.getElementById('subTituloProgresso').textContent = titulo;
    abrirModal('modalProgresso');
}
['modalNovaTarefa','modalProgresso'].forEach(function(id){
    document.getElementById(id).addEventListener('click',function(e){ if(e.target===this)fecharModal(id); });
});
</script>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
