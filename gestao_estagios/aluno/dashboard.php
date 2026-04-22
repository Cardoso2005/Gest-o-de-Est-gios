<?php
require_once '../verificar_auth.php';
verificar_permissao('aluno');

$user = obter_usuario_atual();
$nome = $user['nome'];
$email = $user['email'];
$id_utilizador = $user['id'];
$pagina_ativa = 'dashboard';

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");

$stmt = $conn->prepare("SELECT id_aluno FROM alunos WHERE id_utilizador = ?");
$stmt->bind_param("i", $id_utilizador);
$stmt->execute();
$aluno = $stmt->get_result()->fetch_assoc();
$stmt->close();
$id_aluno = $aluno['id_aluno'] ?? null;

$estagio = null;
$horas_realizadas = 0;
$horas_validadas = 0;
$total_relatorios = 0;
$relatorios_aprovados = 0;
$total_tarefas = 0;
$pendentes = 0;
$atividade_recente = [];

if ($id_aluno) {
    $stmt = $conn->prepare("SELECT e.id_estagio, e.horas_totais_previstas, e.data_inicio, e.data_fim, emp.nome_empresa FROM estagios e INNER JOIN empresas emp ON e.id_empresa = emp.id_empresa WHERE e.id_aluno = ? AND e.estado='em_curso' LIMIT 1");
    $stmt->bind_param("i", $id_aluno);
    $stmt->execute();
    $estagio = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($estagio) {
        $id_estagio = $estagio['id_estagio'];

        $stmt = $conn->prepare("SELECT COALESCE(SUM(horas_trabalhadas),0) as total, COALESCE(SUM(CASE WHEN validado=1 THEN horas_trabalhadas ELSE 0 END),0) as validadas FROM registos_horas WHERE id_estagio=?");
        $stmt->bind_param("i", $id_estagio);
        $stmt->execute();
        $h = $stmt->get_result()->fetch_assoc();
        $horas_realizadas = floatval($h['total']);
        $horas_validadas = floatval($h['validadas']);
        $stmt->close();

        $stmt = $conn->prepare("SELECT COUNT(*) as total, SUM(estado='aprovado') as aprovados, SUM(estado='submetido') as submetidos FROM relatorios_semanais WHERE id_estagio=?");
        $stmt->bind_param("i", $id_estagio);
        $stmt->execute();
        $r = $stmt->get_result()->fetch_assoc();
        $total_relatorios = intval($r['total']);
        $relatorios_aprovados = intval($r['aprovados']);
        $pendentes = intval($r['submetidos']);
        $stmt->close();

        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tarefas WHERE id_estagio=?");
        $stmt->bind_param("i", $id_estagio);
        $stmt->execute();
        $total_tarefas = $stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();

        // Atividade recente - últimos 5 registos de horas
        $stmt = $conn->prepare("SELECT 'hora' as tipo, data_registo as data, horas_trabalhadas as valor, validado FROM registos_horas WHERE id_estagio=? ORDER BY data_registo DESC LIMIT 5");
        $stmt->bind_param("i", $id_estagio);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) $atividade_recente[] = $row;
        $stmt->close();
    }

    // Notificações não lidas
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM notificacoes WHERE id_utilizador=? AND lida=0");
    $stmt->bind_param("i", $id_utilizador);
    $stmt->execute();
    $notif_count = $stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();
}

$conn->close();

$percentagem = $estagio ? min(100, round(($horas_realizadas / $estagio['horas_totais_previstas']) * 100, 1)) : 0;
$hoje = date('d \d\e F \d\e Y');
$saudacao = (date('H') < 12) ? 'Bom dia' : ((date('H') < 18) ? 'Boa tarde' : 'Boa noite');
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Aluno | Gestão FCT</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        .welcome-card {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            border-radius: 12px;
            padding: 28px 30px;
            color: white;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .welcome-card h1 { font-size: 24px; margin-bottom: 6px; }
        .welcome-card p { opacity: 0.85; font-size: 14px; }
        .welcome-meta { font-size: 13px; opacity: 0.7; margin-top: 10px; }
        .welcome-icon { opacity: 0.15; flex-shrink: 0; }
        .quick-actions { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px,1fr)); gap: 15px; }
        .action-btn { display: flex; align-items: center; gap: 14px; padding: 18px 20px; background: #f8f9fa; border: 2px solid #ecf0f1; border-radius: 10px; text-decoration: none; color: #2c3e50; transition: all 0.25s; }
        .action-btn:hover { background: #3498db; border-color: #3498db; color: white; transform: translateY(-2px); box-shadow: 0 6px 16px rgba(52,152,219,0.25); }
        .action-btn-icon { font-size: 26px; }
        .action-btn-title { font-size: 14px; font-weight: 600; margin-bottom: 2px; }
        .action-btn-sub { font-size: 12px; opacity: 0.7; }
        .atividade-item { display: flex; align-items: center; gap: 12px; padding: 12px 0; border-bottom: 1px solid #f0f0f0; }
        .atividade-item:last-child { border-bottom: none; }
        .atividade-dot { width: 9px; height: 9px; border-radius: 50%; flex-shrink: 0; }
        .prazo-card { background: linear-gradient(135deg, #f39c12, #e67e22); color: white; border-radius: 10px; padding: 18px 20px; display: flex; align-items: center; gap: 15px; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">

    <!-- WELCOME CARD -->
    <div class="welcome-card">
        <div>
            <h1><?php echo $saudacao; ?>, <?php echo htmlspecialchars(explode(' ', $nome)[0]); ?>!</h1>
            <p>Bem-vindo ao teu espaço de gestão de estágio FCT</p>
            <div class="welcome-meta">
                <?php echo $hoje; ?>
                <?php if ($estagio): ?>
                    &nbsp;·&nbsp;  <?php echo htmlspecialchars($estagio['nome_empresa']); ?>
                <?php endif; ?>
                <?php if (isset($notif_count) && $notif_count > 0): ?>
                    &nbsp;·&nbsp; <a href="notificacoes.php" style="color:white; font-weight:600;"> <?php echo $notif_count; ?> notificação(ões)</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="welcome-icon"><?php echo icone('aluno', 80); ?></div>
    </div>

    <?php if (!$estagio): ?>
    <div class="alert alert-info">
        <span style="font-size:22px;"></span>
        <div>
            <strong>Sem estágio ativo</strong><br>
            <small>Ainda não tens um estágio registado. Contacta o teu coordenador de curso para que seja criado.</small>
        </div>
    </div>
    <?php else: ?>

    <!-- PRAZO -->
    <?php
    $dias_restantes = (new DateTime($estagio['data_fim']))->diff(new DateTime())->days;
    $passou = new DateTime() > new DateTime($estagio['data_fim']);
    if (!$passou && $dias_restantes <= 14): ?>
    <div class="prazo-card" style="margin-bottom:25px;">
        <span style="font-size:28px;"></span>
        <div>
            <strong>Estágio termina em <?php echo $dias_restantes; ?> dias!</strong>
            <div style="font-size:13px; opacity:0.9; margin-top:3px;">Data de fim: <?php echo date('d/m/Y', strtotime($estagio['data_fim'])); ?></div>
        </div>
    </div>
    <?php endif; ?>

    <!-- STATS -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header"><span class="stat-title">Horas Realizadas</span><div class="stat-icon"><?php echo icone('horas', 22); ?></div></div>
            <div class="stat-value"><?php echo horas_para_texto($horas_realizadas); ?></div>
            <div class="stat-label">de <?php echo $estagio['horas_totais_previstas']; ?>h totais</div>
            <div class="stat-progress">
                <div class="progress-bar"><div class="progress-fill <?php echo $percentagem >= 100 ? 'green' : ''; ?>" style="width:<?php echo $percentagem; ?>%"></div></div>
                <div class="progress-text"><?php echo $percentagem; ?>% concluído · <?php echo horas_para_texto($horas_validadas); ?> validadas</div>
            </div>
        </div>

        <div class="stat-card green">
            <div class="stat-header"><span class="stat-title">Relatórios</span><div class="stat-icon"><?php echo icone('relatorios', 22); ?></div></div>
            <div class="stat-value"><?php echo $total_relatorios; ?></div>
            <div class="stat-label"><?php echo $relatorios_aprovados; ?> aprovados pelo professor</div>
            <div class="stat-progress">
                <div class="progress-bar"><div class="progress-fill green" style="width:<?php echo $total_relatorios > 0 ? round(($relatorios_aprovados/$total_relatorios)*100) : 0; ?>%"></div></div>
                <div class="progress-text"><?php echo $pendentes; ?> aguardam avaliação</div>
            </div>
        </div>

        <div class="stat-card orange">
            <div class="stat-header"><span class="stat-title">Tarefas</span><div class="stat-icon"><?php echo icone('tarefas', 22); ?></div></div>
            <div class="stat-value"><?php echo $total_tarefas; ?></div>
            <div class="stat-label">tarefas documentadas</div>
        </div>

        <div class="stat-card <?php echo $percentagem >= 100 ? 'green' : ''; ?>">
            <div class="stat-header"><span class="stat-title">Horas em Falta</span><div class="stat-icon"><?php echo icone('grafico', 22); ?></div></div>
            <div class="stat-value"><?php echo horas_para_texto(max(0, $estagio['horas_totais_previstas'] - $horas_realizadas)); ?></div>
            <div class="stat-label">para concluir o estágio</div>
        </div>
    </div>

    <?php endif; ?>

    <!-- AÇÕES RÁPIDAS -->
    <div class="content-section">
        <h2 class="section-title"> Ações Rápidas</h2>
        <div class="quick-actions">
            <a href="registar_horas.php" class="action-btn">
                <div class="action-btn-icon"></div>
                <div><div class="action-btn-title">Registar Horas</div><div class="action-btn-sub">Registo de hoje</div></div>
            </a>
            <a href="tarefas.php" class="action-btn">
                <div class="action-btn-icon"></div>
                <div><div class="action-btn-title">Nova Tarefa</div><div class="action-btn-sub">Documentar atividade</div></div>
            </a>
            <a href="relatorios.php" class="action-btn">
                <div class="action-btn-icon"></div>
                <div><div class="action-btn-title">Relatório Semanal</div><div class="action-btn-sub">Submeter relatório</div></div>
            </a>
            <a href="ver_horas.php" class="action-btn">
                <div class="action-btn-icon"></div>
                <div><div class="action-btn-title">Ver Progresso</div><div class="action-btn-sub">Histórico de horas</div></div>
            </a>
            <a href="estagio.php" class="action-btn">
                <div class="action-btn-icon"></div>
                <div><div class="action-btn-title">Meu Estágio</div><div class="action-btn-sub">Informações completas</div></div>
            </a>
            <a href="avaliacoes.php" class="action-btn">
                <div class="action-btn-icon"></div>
                <div><div class="action-btn-title">Avaliações</div><div class="action-btn-sub">Notas do professor</div></div>
            </a>
        </div>
    </div>

    <!-- ATIVIDADE RECENTE -->
    <div class="content-section">
        <h2 class="section-title">Atividade Recente</h2>
        <?php if (empty($atividade_recente)): ?>
            <div class="empty-state" style="padding:20px;">
                <span style="font-size:40px;"></span>
                <h3>Sem atividade ainda</h3>
                <p>Começa por registar as tuas horas de hoje!</p>
                <a href="registar_horas.php" class="btn btn-primary" style="margin-top:10px;"> Registar Agora</a>
            </div>
        <?php else: ?>
            <?php foreach ($atividade_recente as $a): ?>
            <div class="atividade-item">
                <div class="atividade-dot" style="background:<?php echo $a['validado'] ? '#27ae60' : '#f39c12'; ?>;"></div>
                <div style="flex:1;">
                    <span style="font-size:14px; color:#2c3e50;">
                        Registo de <strong><?php echo horas_para_texto($a['valor']); ?></strong>
                        em <?php echo date('d/m/Y', strtotime($a['data'])); ?>
                        (<?php echo ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'][date('w', strtotime($a['data']))]; ?>)
                    </span>
                </div>
                <?php if ($a['validado']): ?>
                    <span class="badge badge-success">Validado</span>
                <?php else: ?>
                    <span class="badge badge-warning"> Pendente</span>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <div style="text-align:right; margin-top:15px;">
                <a href="ver_horas.php" style="font-size:13px; color:#3498db; text-decoration:none;">Ver todos os registos →</a>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
