<?php
require_once '../verificar_auth.php';
verificar_permissao('professor');

$user = obter_usuario_atual();
$nome = $user['nome'];
$email = $user['email'];
$id_utilizador = $user['id'];
$pagina_ativa = 'alunos';

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");

$stmt = $conn->prepare("SELECT id_professor FROM professores WHERE id_utilizador = ?");
$stmt->bind_param("i", $id_utilizador);
$stmt->execute();
$prof = $stmt->get_result()->fetch_assoc();
$stmt->close();
$id_professor = $prof['id_professor'] ?? null;

$id_estagio = intval($_GET['id'] ?? 0);
if (!$id_estagio || !$id_professor) { header('Location: alunos.php'); exit; }

$stmt = $conn->prepare("SELECT e.*, u.nome_completo as nome_aluno, u.email as email_aluno, a.numero_aluno, a.telemovel, emp.nome_empresa, emp.morada, emp.localidade, emp.telefone, emp.nome_responsavel, t.nome_turma, t.ano_letivo, c.nome_curso FROM estagios e INNER JOIN alunos a ON e.id_aluno = a.id_aluno INNER JOIN utilizadores u ON a.id_utilizador = u.id_utilizador INNER JOIN empresas emp ON e.id_empresa = emp.id_empresa INNER JOIN turmas t ON a.id_turma = t.id_turma INNER JOIN cursos c ON t.id_curso = c.id_curso WHERE e.id_estagio = ? AND e.id_professor_orientador = ?");
$stmt->bind_param("ii", $id_estagio, $id_professor);
$stmt->execute();
$estagio = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$estagio) { header('Location: alunos.php'); exit; }

$stmt = $conn->prepare("SELECT * FROM registos_horas WHERE id_estagio = ? ORDER BY data_registo DESC LIMIT 20");
$stmt->bind_param("i", $id_estagio);
$stmt->execute();
$result = $stmt->get_result();
$registos = [];
while ($r = $result->fetch_assoc()) $registos[] = $r;
$stmt->close();
$total_horas = array_sum(array_column($registos, 'horas_trabalhadas'));

$stmt = $conn->prepare("SELECT * FROM relatorios_semanais WHERE id_estagio = ? ORDER BY numero_semana DESC");
$stmt->bind_param("i", $id_estagio);
$stmt->execute();
$result = $stmt->get_result();
$relatorios = [];
while ($r = $result->fetch_assoc()) $relatorios[] = $r;
$stmt->close();

$stmt = $conn->prepare("SELECT * FROM tarefas WHERE id_estagio = ? ORDER BY criado_em DESC LIMIT 5");
$stmt->bind_param("i", $id_estagio);
$stmt->execute();
$result = $stmt->get_result();
$tarefas = [];
while ($r = $result->fetch_assoc()) $tarefas[] = $r;
$stmt->close();

$pendentes_horas = count(array_filter($registos, fn($r) => !$r['validado']));
$pendentes_relatorios = count(array_filter($relatorios, fn($r) => $r['estado'] === 'submetido'));
$conn->close();

$perc = $estagio['horas_totais_previstas'] > 0 ? min(100, round(($total_horas / $estagio['horas_totais_previstas']) * 100, 1)) : 0;
$estado_info = ['planeado'=>['texto'=>'Planeado','badge'=>'badge-info'],'em_curso'=>['texto'=>'Em Curso','badge'=>'badge-success'],'concluido'=>['texto'=>'Concluído','badge'=>'badge-primary'],'cancelado'=>['texto'=>'Cancelado','badge'=>'badge-danger']];
$rel_info = ['rascunho'=>'badge-secondary','submetido'=>'badge-info','aprovado'=>'badge-success','necessita_revisao'=>'badge-danger'];
$rel_texto = ['rascunho'=>'Rascunho','submetido'=>'Submetido','aprovado'=>'Aprovado','necessita_revisao'=>'Necessita Revisão'];
$avaliados = array_filter($relatorios, fn($r) => $r['avaliacao_professor']);
$media = count($avaliados) > 0 ? round(array_sum(array_column($avaliados,'avaliacao_professor')) / count($avaliados), 1) : null;
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($estagio['nome_aluno']); ?> - Detalhe</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        .sidebar { background-color: #1a2e1a; }
        .sidebar-header { background-color: #243824; }
        .menu-item:hover { background-color: rgba(39,174,96,0.1); border-left-color: #27ae60; }
        .menu-item.active { background-color: rgba(39,174,96,0.15); border-left-color: #27ae60; }
        .tabs { display:flex; gap:0; border-bottom:2px solid #ecf0f1; margin-bottom:25px; }
        .tab-btn { padding:12px 22px; border:none; background:none; cursor:pointer; font-size:14px; font-weight:500; color:#7f8c8d; border-bottom:2px solid transparent; margin-bottom:-2px; transition:all 0.2s; }
        .tab-btn.active { color:#27ae60; border-bottom-color:#27ae60; font-weight:600; }
        .tab-content { display:none; }
        .tab-content.active { display:block; }
        .info-row { display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid #f0f0f0; font-size:14px; }
        .info-row:last-child { border-bottom:none; }
        .info-label { color:#7f8c8d; font-weight:600; }
        .info-val { color:#2c3e50; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">
    <div class="page-header">
        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
            <div>
                <h1> <?php echo htmlspecialchars($estagio['nome_aluno']); ?></h1>
                <p> <?php echo htmlspecialchars($estagio['nome_empresa']); ?> &nbsp;·&nbsp; <?php echo htmlspecialchars($estagio['nome_turma']); ?> (<?php echo htmlspecialchars($estagio['ano_letivo']); ?>)</p>
                <div class="breadcrumb">
                    <a href="dashboard.php">Início</a> › <a href="alunos.php">Alunos</a> › <span><?php echo htmlspecialchars($estagio['nome_aluno']); ?></span>
                </div>
            </div>
            <span class="badge <?php echo $estado_info[$estagio['estado']]['badge']; ?>" style="font-size:14px; padding:8px 16px;"><?php echo $estado_info[$estagio['estado']]['texto']; ?></span>
        </div>
    </div>

    <!-- MINI STATS -->
    <div class="stats-grid" style="grid-template-columns:repeat(4,1fr); margin-bottom:25px;">
        <div class="stat-card" style="border-left-color:#27ae60;">
            <div class="stat-header"><span class="stat-title">Horas FCT</span><div class="stat-icon"><?php echo icone('grafico', 22); ?></div></div>
            <div class="stat-value"><?php echo horas_para_texto($total_horas); ?></div>
            <div class="stat-label">de <?php echo $estagio['horas_totais_previstas']; ?>h (<?php echo $perc; ?>%)</div>
            <div class="stat-progress"><div class="progress-bar"><div class="progress-fill" style="width:<?php echo $perc; ?>%; background:#27ae60;"></div></div></div>
        </div>
        <div class="stat-card orange">
            <div class="stat-header"><span class="stat-title">H. Pendentes</span><div class="stat-icon"><?php echo icone('pendente', 22); ?></div></div>
            <div class="stat-value"><?php echo $pendentes_horas; ?></div>
            <div class="stat-label">por validar</div>
        </div>
        <div class="stat-card">
            <div class="stat-header"><span class="stat-title">Relatórios</span><div class="stat-icon"><?php echo icone('relatorios', 22); ?></div></div>
            <div class="stat-value"><?php echo count($relatorios); ?></div>
            <div class="stat-label"><?php echo $pendentes_relatorios; ?> por avaliar</div>
        </div>
        <div class="stat-card" style="border-left-color:#f39c12;">
            <div class="stat-header"><span class="stat-title">Média </span><div class="stat-icon"><?php echo icone('grafico', 22); ?></div></div>
            <div class="stat-value"><?php echo $media ?? '—'; ?></div>
            <div class="stat-label">média relatórios</div>
        </div>
    </div>

    <!-- TABS -->
    <div class="tabs">
        <button class="tab-btn active" onclick="showTab('horas',this)">Horas (<?php echo count($registos); ?>)</button>
        <button class="tab-btn" onclick="showTab('relatorios',this)">Fichas (<?php echo count($relatorios); ?>)</button>
        <button class="tab-btn" onclick="showTab('tarefas',this)">Tarefas</button>
        <button class="tab-btn" onclick="showTab('info',this)">Informações</button>
        <a href="ficha_avaliacao.php?id_estagio=<?php echo $id_estagio; ?>"
           class="btn btn-sm" style="background:#27ae60; color:white; margin-left:auto;">
            Preencher Ficha de Avaliação
        </a>
    </div>

    <!-- TAB: HORAS -->
    <div id="tab-horas" class="tab-content active">
        <div class="content-section" style="padding:0; overflow:hidden;">
            <div style="padding:18px 25px; border-bottom:1px solid #ecf0f1; display:flex; justify-content:space-between; align-items:center;">
                <h3 style="font-size:16px; color:#2c3e50;">Últimos 20 registos</h3>
                <?php if ($pendentes_horas > 0): ?>
                <a href="validar_horas.php" class="btn btn-sm" style="background:#27ae60; color:white;"> Validar Pendentes (<?php echo $pendentes_horas; ?>)</a>
                <?php endif; ?>
            </div>
            <?php if (empty($registos)): ?>
                <div class="empty-state" style="padding:35px;"><span style="font-size:48px;"></span><h3>Sem registos de horas</h3></div>
            <?php else: ?>
            <table>
                <thead><tr><th>Data</th><th>Entrada</th><th>Saída</th><th>Pausa</th><th>Horas</th><th>Estado</th><th>Notas</th></tr></thead>
                <tbody>
                <?php foreach ($registos as $r): ?>
                <tr>
                    <td><strong><?php echo date('d/m/Y', strtotime($r['data_registo'])); ?></strong></td>
                    <td><?php echo date('H:i', strtotime($r['hora_entrada'])); ?></td>
                    <td><?php echo date('H:i', strtotime($r['hora_saida'])); ?></td>
                    <td><?php echo $r['minutos_pausa'] ?? 30; ?>min</td>
                    <td><strong style="color:#27ae60;"><?php echo horas_para_texto($r['horas_trabalhadas']); ?></strong></td>
                    <td><?php echo $r['validado'] ? '<span class="badge badge-success"> Válido</span>' : '<span class="badge badge-warning"> Pendente</span>'; ?></td>
                    <td style="font-size:12px; color:#7f8c8d; max-width:180px;"><?php echo htmlspecialchars($r['observacoes'] ?? '—'); ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- TAB: RELATÓRIOS -->
    <div id="tab-relatorios" class="tab-content" style="display:none;">
        <?php if (empty($relatorios)): ?>
            <div class="content-section"><div class="empty-state"><?php echo icone('lista', 48); ?><h3>Sem relatórios</h3></div></div>
        <?php else: ?>
            <?php foreach ($relatorios as $r): ?>
            <div class="content-section" style="margin-bottom:15px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; flex-wrap:wrap; gap:10px;">
                    <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                        <strong style="font-size:16px; color:#2c3e50;">Semana <?php echo $r['numero_semana']; ?></strong>
                        <span class="badge <?php echo $rel_info[$r['estado']]; ?>"><?php echo $rel_texto[$r['estado']]; ?></span>
                        <?php if ($r['avaliacao_professor']): ?>
                        <span style="color:#f39c12; font-size:18px;"><?php echo str_repeat('★',$r['avaliacao_professor']) . str_repeat('☆',5-$r['avaliacao_professor']); ?></span>
                        <?php endif; ?>
                    </div>
                    <div style="font-size:12px; color:#95a5a6;">
                        <?php echo date('d/m/Y', strtotime($r['data_inicio_semana'])); ?> – <?php echo date('d/m/Y', strtotime($r['data_fim_semana'])); ?>
                        <?php if ($r['horas_totais_semana']): ?> &nbsp;·&nbsp;  <?php echo horas_para_texto($r['horas_totais_semana']); ?><?php endif; ?>
                    </div>
                </div>
                <div style="margin-bottom:12px;">
                    <div style="font-size:11px; color:#95a5a6; font-weight:600; text-transform:uppercase; margin-bottom:6px;">Resumo de Atividades</div>
                    <p style="font-size:14px; color:#2c3e50; line-height:1.7; background:#f8f9fa; padding:12px; border-radius:8px;"><?php echo nl2br(htmlspecialchars($r['resumo_atividades'])); ?></p>
                </div>
                <?php if ($r['dificuldades']): ?>
                <div style="margin-bottom:12px;">
                    <div style="font-size:11px; color:#95a5a6; font-weight:600; text-transform:uppercase; margin-bottom:6px;">Dificuldades</div>
                    <p style="font-size:14px; color:#2c3e50; line-height:1.6; background:#fff3cd; padding:12px; border-radius:8px;"><?php echo nl2br(htmlspecialchars($r['dificuldades'])); ?></p>
                </div>
                <?php endif; ?>
                <?php if ($r['feedback_professor']): ?>
                <div style="background:#d4edda; padding:12px; border-radius:8px; font-size:13px; border-left:3px solid #27ae60;">
                    <strong>Feedback:</strong> <?php echo htmlspecialchars($r['feedback_professor']); ?>
                </div>
                <?php endif; ?>
                <?php if ($r['estado'] === 'submetido'): ?>
                <div style="margin-top:12px;"><a href="avaliar_relatorios.php" class="btn btn-sm" style="background:#27ae60; color:white;"> Avaliar</a></div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- TAB: TAREFAS -->
    <div id="tab-tarefas" class="tab-content" style="display:none;">
        <?php if (empty($tarefas)): ?>
            <div class="content-section"><div class="empty-state"><?php echo icone('lista', 48); ?><h3>Sem tarefas registadas</h3></div></div>
        <?php else: ?>
            <?php foreach ($tarefas as $t): ?>
            <div class="content-section" style="margin-bottom:15px; padding:20px;">
                <div style="display:flex; justify-content:space-between; margin-bottom:10px; align-items:flex-start;">
                    <div>
                        <strong style="color:#2c3e50; font-size:15px;"><?php echo htmlspecialchars($t['titulo'] ?? $t['nome_tarefa'] ?? 'Tarefa'); ?></strong>
                        <span class="badge <?php echo $t['estado']==='concluida'?'badge-success':($t['estado']==='em_progresso'?'badge-info':'badge-secondary'); ?>" style="margin-left:8px; font-size:11px;">
                            <?php echo $t['estado']==='concluida'?'Concluída':($t['estado']==='em_progresso'?'Em Progresso':'Pendente'); ?>
                        </span>
                    </div>
                    <span style="color:#95a5a6; font-size:12px;"><?php echo date('d/m/Y', strtotime($t['criado_em'] ?? $t['data_tarefa'] ?? 'now')); ?></span>
                </div>
                <?php if (!empty($t['descricao'])): ?>
                <p style="font-size:14px; color:#2c3e50; line-height:1.6; margin-bottom:0;"><?php echo nl2br(htmlspecialchars($t['descricao'])); ?></p>
                <?php elseif (!empty($t['descricao_tarefa'])): ?>
                <p style="font-size:14px; color:#2c3e50; line-height:1.6; margin-bottom:0;"><?php echo nl2br(htmlspecialchars($t['descricao_tarefa'])); ?></p>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- TAB: INFORMAÇÕES -->
    <div id="tab-info" class="tab-content" style="display:none;">
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:25px;">
            <div class="content-section">
                <h3 class="section-title"> Aluno</h3>
                <div class="info-row"><span class="info-label">Nome</span><span class="info-val"><?php echo htmlspecialchars($estagio['nome_aluno']); ?></span></div>
                <div class="info-row"><span class="info-label">Email</span><span class="info-val"><?php echo htmlspecialchars($estagio['email_aluno']); ?></span></div>
                <div class="info-row"><span class="info-label">Nº Aluno</span><span class="info-val"><?php echo htmlspecialchars($estagio['numero_aluno']); ?></span></div>
                <div class="info-row"><span class="info-label">Telemovel</span><span class="info-val"><?php echo htmlspecialchars($estagio['telemovel'] ?? '—'); ?></span></div>
                <div class="info-row"><span class="info-label">Turma</span><span class="info-val"><?php echo htmlspecialchars($estagio['nome_turma']); ?> (<?php echo htmlspecialchars($estagio['ano_letivo']); ?>)</span></div>
                <div class="info-row"><span class="info-label">Curso</span><span class="info-val"><?php echo htmlspecialchars($estagio['nome_curso']); ?></span></div>
            </div>
            <div class="content-section">
                <h3 class="section-title"> Empresa</h3>
                <div class="info-row"><span class="info-label">Empresa</span><span class="info-val"><?php echo htmlspecialchars($estagio['nome_empresa']); ?></span></div>
                <div class="info-row"><span class="info-label">Responsável</span><span class="info-val"><?php echo htmlspecialchars($estagio['nome_responsavel'] ?? '—'); ?></span></div>
                <div class="info-row"><span class="info-label">Localidade</span><span class="info-val"><?php echo htmlspecialchars($estagio['localidade'] ?? '—'); ?></span></div>
                <div class="info-row"><span class="info-label">Telefone</span><span class="info-val"><?php echo htmlspecialchars($estagio['telefone'] ?? '—'); ?></span></div>
                <div class="info-row"><span class="info-label">Morada</span><span class="info-val"><?php echo htmlspecialchars($estagio['morada'] ?? '—'); ?></span></div>
            </div>
            <div class="content-section">
                <h3 class="section-title">Estágio</h3>
                <div class="info-row"><span class="info-label">Início</span><span class="info-val"><?php echo date('d/m/Y', strtotime($estagio['data_inicio'])); ?></span></div>
                <div class="info-row"><span class="info-label">Fim</span><span class="info-val"><?php echo date('d/m/Y', strtotime($estagio['data_fim'])); ?></span></div>
                <div class="info-row"><span class="info-label">Horas Previstas</span><span class="info-val"><?php echo $estagio['horas_totais_previstas']; ?>h</span></div>
                <div class="info-row"><span class="info-label">Horas Realizadas</span><span class="info-val"><?php echo horas_para_texto($total_horas); ?> (<?php echo $perc; ?>%)</span></div>
                <div class="info-row"><span class="info-label">Pausa Diária</span><span class="info-val"><?php echo $estagio['minutos_pausa'] ?? 30; ?> min</span></div>
                <div class="info-row"><span class="info-label">Estado</span><span class="info-val"><span class="badge <?php echo $estado_info[$estagio['estado']]['badge']; ?>"><?php echo $estado_info[$estagio['estado']]['texto']; ?></span></span></div>
            </div>
            <?php if ($estagio['descricao_funcoes']): ?>
            <div class="content-section">
                <h3 class="section-title"> Funções a Desempenhar</h3>
                <p style="font-size:14px; color:#2c3e50; line-height:1.7;"><?php echo nl2br(htmlspecialchars($estagio['descricao_funcoes'])); ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
function showTab(tab, btn) {
    document.querySelectorAll('.tab-content').forEach(t => { t.classList.remove('active'); t.style.display='none'; });
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-'+tab).style.display = 'block';
    document.getElementById('tab-'+tab).classList.add('active');
    btn.classList.add('active');
}
</script>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
