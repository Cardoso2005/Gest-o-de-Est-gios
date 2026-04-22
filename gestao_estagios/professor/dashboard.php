<?php
require_once '../verificar_auth.php';
verificar_permissao('professor');

$user = obter_usuario_atual();
$nome = $user['nome'];
$email = $user['email'];
$id_utilizador = $user['id'];
$pagina_ativa = 'dashboard';

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");

// Obter id_professor
$stmt = $conn->prepare("SELECT id_professor FROM professores WHERE id_utilizador = ?");
$stmt->bind_param("i", $id_utilizador);
$stmt->execute();
$prof = $stmt->get_result()->fetch_assoc();
$stmt->close();
$id_professor = $prof['id_professor'] ?? null;

// Estatísticas gerais
$total_alunos = 0;
$total_estagios = 0;
$pendentes_horas = 0;
$pendentes_relatorios = 0;
$alunos_ativos = [];
$atividade_recente = [];

if ($id_professor) {
    // Total alunos orientados
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT e.id_aluno) as total FROM estagios e WHERE e.id_professor_orientador = ?");
    $stmt->bind_param("i", $id_professor);
    $stmt->execute();
    $total_alunos = $stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();

    // Estágios em curso
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM estagios WHERE id_professor_orientador = ? AND estado = 'em_curso'");
    $stmt->bind_param("i", $id_professor);
    $stmt->execute();
    $total_estagios = $stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();

    // Horas pendentes de validação
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM registos_horas rh INNER JOIN estagios e ON rh.id_estagio = e.id_estagio WHERE e.id_professor_orientador = ? AND rh.validado = 0");
    $stmt->bind_param("i", $id_professor);
    $stmt->execute();
    $pendentes_horas = $stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();

    // Relatórios pendentes de avaliação
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM relatorios_semanais r INNER JOIN estagios e ON r.id_estagio = e.id_estagio WHERE e.id_professor_orientador = ? AND r.estado = 'submetido'");
    $stmt->bind_param("i", $id_professor);
    $stmt->execute();
    $pendentes_relatorios = $stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();

    // Lista de alunos em curso com progresso
    $sql = "SELECT u.nome_completo, u.email, a.numero_aluno,
                   e.id_estagio, e.horas_totais_previstas, e.data_inicio, e.data_fim, e.estado,
                   emp.nome_empresa,
                   COALESCE(SUM(rh.horas_trabalhadas), 0) as horas_realizadas,
                   COUNT(DISTINCT CASE WHEN rh.validado = 0 THEN rh.id_registo END) as horas_pendentes,
                   COUNT(DISTINCT CASE WHEN rs.estado = 'submetido' THEN rs.id_relatorio END) as relatorios_pendentes
            FROM estagios e
            INNER JOIN alunos a ON e.id_aluno = a.id_aluno
            INNER JOIN utilizadores u ON a.id_utilizador = u.id_utilizador
            INNER JOIN empresas emp ON e.id_empresa = emp.id_empresa
            LEFT JOIN registos_horas rh ON e.id_estagio = rh.id_estagio
            LEFT JOIN relatorios_semanais rs ON e.id_estagio = rs.id_estagio
            WHERE e.id_professor_orientador = ? AND e.estado = 'em_curso'
            GROUP BY e.id_estagio
            ORDER BY u.nome_completo ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_professor);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($r = $result->fetch_assoc()) $alunos_ativos[] = $r;
    $stmt->close();

    // Atividade recente (últimas 10 horas/relatórios)
    $sql_atividade = "SELECT 'hora' as tipo, u.nome_completo, rh.data_registo as data, rh.horas_trabalhadas as valor, emp.nome_empresa, rh.validado
                      FROM registos_horas rh
                      INNER JOIN estagios e ON rh.id_estagio = e.id_estagio
                      INNER JOIN alunos a ON e.id_aluno = a.id_aluno
                      INNER JOIN utilizadores u ON a.id_utilizador = u.id_utilizador
                      INNER JOIN empresas emp ON e.id_empresa = emp.id_empresa
                      WHERE e.id_professor_orientador = ?
                      ORDER BY rh.data_criacao DESC LIMIT 8";
    $stmt = $conn->prepare($sql_atividade);
    $stmt->bind_param("i", $id_professor);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($r = $result->fetch_assoc()) $atividade_recente[] = $r;
    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Professor - Gestão FCT</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        .sidebar { background-color: #1a2e1a; }
        .sidebar-header { background-color: #243824; }
        .menu-item:hover { background-color: rgba(39,174,96,0.1); border-left-color: #27ae60; }
        .menu-item.active { background-color: rgba(39,174,96,0.15); border-left-color: #27ae60; }

        .aluno-row { display: grid; grid-template-columns: 1fr 180px 120px 100px 100px; gap: 15px; align-items: center; padding: 15px 20px; border-bottom: 1px solid #f0f0f0; transition: background 0.2s; }
        .aluno-row:hover { background: #f8f9fa; }
        .aluno-row-header { background: #f8f9fa; font-size: 12px; font-weight: 600; color: #7f8c8d; text-transform: uppercase; padding: 12px 20px; border-bottom: 2px solid #ecf0f1; display: grid; grid-template-columns: 1fr 180px 120px 100px 100px; gap: 15px; }
        .aluno-nome { font-weight: 600; color: #2c3e50; font-size: 14px; }
        .aluno-empresa { font-size: 12px; color: #7f8c8d; margin-top: 2px; }
        
        .mini-progress-bar { width: 100%; height: 5px; background: #ecf0f1; border-radius: 3px; overflow: hidden; margin-top: 4px; }
        .mini-progress-fill { height: 100%; background: #27ae60; border-radius: 3px; }
        .mini-progress-text { font-size: 12px; color: #7f8c8d; }
        .pendentes-badge { display: inline-flex; align-items: center; gap: 4px; background: #fff3cd; color: #856404; padding: 3px 8px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .pendentes-badge.zero { background: #d4edda; color: #155724; }
        .acoes-btn { display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; text-decoration: none; border: none; cursor: pointer; transition: all 0.2s; }
        .acoes-btn-primary { background: #27ae60; color: white; }
        .acoes-btn-primary:hover { background: #229954; }
        .stat-card.prof-blue { border-left-color: #27ae60; }
        .welcome-banner {
            background: linear-gradient(135deg, #1a2e1a 0%, #27ae60 100%);
            color: white; border-radius: 12px; padding: 30px;
            margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center;
        }
        .welcome-banner h2 { font-size: 24px; margin-bottom: 8px; }
        .welcome-banner p { opacity: 0.85; font-size: 14px; }
        .welcome-icon { opacity: 0.15; flex-shrink: 0; }
        .atividade-item { display: flex; align-items: center; gap: 12px; padding: 12px 0; border-bottom: 1px solid #f0f0f0; }
        .atividade-item:last-child { border-bottom: none; }
        .atividade-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
        .atividade-dot.pendente { background: #f39c12; }
        .atividade-dot.validado { background: #27ae60; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">
    <!-- WELCOME BANNER -->
    <div class="welcome-banner">
        <div>
            <h2>Olá, <?php echo htmlspecialchars(explode(' ', $nome)[0]); ?>!</h2>
            <p>Acompanhe o progresso dos seus alunos em estágio FCT</p>
            <div style="display:flex; gap:20px; margin-top:15px; font-size:13px;">
                <span><?php echo date('d \d\e F \d\e Y'); ?></span>
                <?php if ($pendentes_horas + $pendentes_relatorios > 0): ?>
                    <span><?php echo $pendentes_horas + $pendentes_relatorios; ?> ações pendentes</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="welcome-icon"><?php echo icone('professor', 80); ?></div>
    </div>

    <!-- STATS -->
    <div class="stats-grid">
        <div class="stat-card prof-blue">
            <div class="stat-header"><span class="stat-title">Alunos Orientados</span><div class="stat-icon"><?php echo icone('aluno', 22); ?></div></div>
            <div class="stat-value"><?php echo $total_alunos; ?></div>
            <div class="stat-label"><?php echo $total_estagios; ?> estágios em curso</div>
        </div>

        <div class="stat-card orange">
            <div class="stat-header"><span class="stat-title">Horas por Validar</span><div class="stat-icon"><?php echo icone('pendente', 22); ?></div></div>
            <div class="stat-value"><?php echo $pendentes_horas; ?></div>
            <div class="stat-label">registos aguardam validação</div>
            <?php if ($pendentes_horas > 0): ?>
            <div style="margin-top:12px;"><a href="validar_horas.php" class="btn btn-sm" style="background:#f39c12; color:white; font-size:12px;">Validar agora →</a></div>
            <?php endif; ?>
        </div>

        <div class="stat-card red">
            <div class="stat-header"><span class="stat-title">Relatórios para Avaliar</span><div class="stat-icon"><?php echo icone('relatorios', 22); ?></div></div>
            <div class="stat-value"><?php echo $pendentes_relatorios; ?></div>
            <div class="stat-label">relatórios submetidos</div>
            <?php if ($pendentes_relatorios > 0): ?>
            <div style="margin-top:12px;"><a href="avaliar_relatorios.php" class="btn btn-sm" style="background:#e74c3c; color:white; font-size:12px;">Avaliar agora →</a></div>
            <?php endif; ?>
        </div>

        <div class="stat-card green">
            <div class="stat-header"><span class="stat-title">Concluídos</span><div class="stat-icon"><?php echo icone('tarefas', 22); ?></div></div>
            <?php
            // Contar estágios concluídos
            $concluidos = 0;
            if ($id_professor) {
                require_once '../config.php';
                $conn2 = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
                $stmt2 = $conn2->prepare("SELECT COUNT(*) as t FROM estagios WHERE id_professor_orientador = ? AND estado = 'concluido'");
                $stmt2->bind_param("i", $id_professor);
                $stmt2->execute();
                $concluidos = $stmt2->get_result()->fetch_assoc()['t'];
                $stmt2->close();
                $conn2->close();
            }
            ?>
            <div class="stat-value"><?php echo $concluidos; ?></div>
            <div class="stat-label">estágios concluídos</div>
        </div>
    </div>

    <!-- ALUNOS EM CURSO -->
    <div class="content-section" style="padding:0; overflow:hidden;">
        <div style="padding:20px 25px; border-bottom:2px solid #ecf0f1; display:flex; justify-content:space-between; align-items:center;">
            <h2 style="font-size:18px; color:#2c3e50;"> Alunos em Estágio</h2>
            <a href="alunos.php" class="btn btn-sm btn-secondary">Ver todos →</a>
        </div>

        <?php if (empty($alunos_ativos)): ?>
            <div class="empty-state" style="padding:40px;">
                <?php echo icone('lista', 48); ?>
                <h3>Sem alunos em estágio</h3>
                <p>Não tem nenhum aluno com estágio em curso atribuído.</p>
            </div>
        <?php else: ?>
            <div class="aluno-row-header">
                <div>Aluno</div>
                <div>Progresso FCT</div>
                <div>Empresa</div>
                <div>Pendentes</div>
                <div>Ações</div>
            </div>
            <?php foreach ($alunos_ativos as $a):
                $perc = min(100, round(($a['horas_realizadas'] / $a['horas_totais_previstas']) * 100, 0));
            ?>
            <div class="aluno-row">
                <div>
                    <div class="aluno-nome"><?php echo htmlspecialchars($a['nome_completo']); ?></div>
                    <div class="aluno-empresa"><?php echo htmlspecialchars($a['email']); ?></div>
                </div>
                <div class="mini-progress">
                    <div class="mini-progress-text"><?php echo horas_para_texto($a['horas_realizadas']); ?> / <?php echo $a['horas_totais_previstas']; ?>h (<?php echo $perc; ?>%)</div>
                    <div class="mini-progress-bar"><div class="mini-progress-fill" style="width:<?php echo $perc; ?>%"></div></div>
                </div>
                <div style="font-size:13px; color:#7f8c8d;"><?php echo htmlspecialchars($a['nome_empresa']); ?></div>
                <div>
                    <?php $total_pend = $a['horas_pendentes'] + $a['relatorios_pendentes']; ?>
                    <span class="pendentes-badge <?php echo $total_pend == 0 ? 'zero' : ''; ?>">
                        <?php echo $total_pend == 0 ? 'Em dia' : "$total_pend"; ?>
                    </span>
                </div>
                <div>
                    <a href="aluno_detalhe.php?id=<?php echo $a['id_estagio']; ?>" class="acoes-btn acoes-btn-primary">Ver →</a>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- ATIVIDADE RECENTE -->
    <div class="content-section">
        <h2 class="section-title">Atividade Recente dos Alunos</h2>
        <?php if (empty($atividade_recente)): ?>
            <div class="empty-state" style="padding:30px;">
                <span style="font-size:40px;"></span>
                <h3>Sem atividade recente</h3>
            </div>
        <?php else: ?>
            <?php foreach ($atividade_recente as $a): ?>
            <div class="atividade-item">
                <div class="atividade-dot <?php echo $a['validado'] ? 'validado' : 'pendente'; ?>"></div>
                <div style="flex:1;">
                    <span style="font-weight:600; color:#2c3e50;"><?php echo htmlspecialchars($a['nome_completo']); ?></span>
                    <span style="color:#7f8c8d; font-size:13px;"> registou <?php echo horas_para_texto($a['valor']); ?> em <?php echo htmlspecialchars($a['nome_empresa']); ?></span>
                </div>
                <div style="font-size:12px; color:#95a5a6;"><?php echo date('d/m/Y', strtotime($a['data'])); ?></div>
                <div>
                    <?php if ($a['validado']): ?>
                        <span class="badge badge-success">Validado</span>
                    <?php else: ?>
                        <span class="badge badge-warning"> Pendente</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- AÇÕES RÁPIDAS -->
    <div class="content-section">
        <h2 class="section-title"> Ações Rápidas</h2>
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px,1fr)); gap:15px;">
            <a href="validar_horas.php" style="display:flex; align-items:center; gap:12px; padding:20px; background:#fff3cd; border-radius:10px; text-decoration:none; border:2px solid #ffc107; transition:all 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform=''">
                <span style="font-size:28px;"></span>
                <div>
                    <div style="font-weight:600; color:#2c3e50; font-size:14px;">Validar Horas</div>
                    <div style="font-size:12px; color:#856404;"><?php echo $pendentes_horas; ?> pendentes</div>
                </div>
            </a>
            <a href="avaliar_relatorios.php" style="display:flex; align-items:center; gap:12px; padding:20px; background:#f8d7da; border-radius:10px; text-decoration:none; border:2px solid #dc3545; transition:all 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform=''">
                <span style="font-size:28px;"></span>
                <div>
                    <div style="font-weight:600; color:#2c3e50; font-size:14px;">Avaliar Relatórios</div>
                    <div style="font-size:12px; color:#721c24;"><?php echo $pendentes_relatorios; ?> por avaliar</div>
                </div>
            </a>
            <a href="alunos.php" style="display:flex; align-items:center; gap:12px; padding:20px; background:#d4edda; border-radius:10px; text-decoration:none; border:2px solid #28a745; transition:all 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform=''">
                <span style="font-size:28px;"></span>
                <div>
                    <div style="font-weight:600; color:#2c3e50; font-size:14px;">Ver Alunos</div>
                    <div style="font-size:12px; color:#155724;"><?php echo $total_alunos; ?> alunos</div>
                </div>
            </a>
            <a href="estagios.php" style="display:flex; align-items:center; gap:12px; padding:20px; background:#cce5ff; border-radius:10px; text-decoration:none; border:2px solid #3498db; transition:all 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform=''">
                <span style="font-size:28px;"></span>
                <div>
                    <div style="font-weight:600; color:#2c3e50; font-size:14px;">Gerir Estágios</div>
                    <div style="font-size:12px; color:#004085;"><?php echo $total_estagios; ?> em curso</div>
                </div>
            </a>
        </div>
    </div>
</main>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
