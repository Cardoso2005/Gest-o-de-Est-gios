<?php
/**
 * DASHBOARD.PHP — Painel da Empresa
 * 
 * Visão geral dos estágios FCT activos na empresa:
 *  - Estatísticas (estagiários, horas, pendentes, concluídos)
 *  - Lista dos estagiários em curso com progresso
 *  - Últimos registos de horas (actividade recente)
 */

require_once '../verificar_auth.php';
verificar_permissao('empresa');

$user       = obter_usuario_atual();
$nome       = $user['nome'];
$email      = $user['email'];
$id_empresa = $user['id'];
$pagina_ativa = 'dashboard';

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");

// ── Estatísticas de resumo ────────────────────────────────────────────────────

// Total de alunos distintos que fizeram ou fazem estágio na empresa
$stmt = $conn->prepare("SELECT COUNT(DISTINCT id_aluno) as t FROM estagios WHERE id_empresa = ?");
$stmt->bind_param("i", $id_empresa); $stmt->execute();
$total_estagiarios = $stmt->get_result()->fetch_assoc()['t'];
$stmt->close();

// Estágios actualmente em curso
$stmt = $conn->prepare("SELECT COUNT(*) as t FROM estagios WHERE id_empresa = ? AND estado = 'em_curso'");
$stmt->bind_param("i", $id_empresa); $stmt->execute();
$estagios_em_curso = $stmt->get_result()->fetch_assoc()['t'];
$stmt->close();

// Soma total de horas registadas por todos os estagiários desta empresa
$stmt = $conn->prepare(
    "SELECT COALESCE(SUM(rh.horas_trabalhadas), 0) as t
     FROM registos_horas rh
     INNER JOIN estagios e ON rh.id_estagio = e.id_estagio
     WHERE e.id_empresa = ?"
);
$stmt->bind_param("i", $id_empresa); $stmt->execute();
$horas_total = $stmt->get_result()->fetch_assoc()['t'];
$stmt->close();

// Número de registos de horas que ainda não foram validados pelo professor
$stmt = $conn->prepare(
    "SELECT COUNT(*) as t
     FROM registos_horas rh
     INNER JOIN estagios e ON rh.id_estagio = e.id_estagio
     WHERE e.id_empresa = ? AND rh.validado = 0"
);
$stmt->bind_param("i", $id_empresa); $stmt->execute();
$horas_pendentes = $stmt->get_result()->fetch_assoc()['t'];
$stmt->close();

// Estágios já concluídos
$stmt = $conn->prepare("SELECT COUNT(*) as t FROM estagios WHERE id_empresa = ? AND estado = 'concluido'");
$stmt->bind_param("i", $id_empresa); $stmt->execute();
$concluidos = $stmt->get_result()->fetch_assoc()['t'];
$stmt->close();

// ── Lista dos estagiários actualmente em curso ────────────────────────────────
// Inclui progresso de horas e número de registos pendentes de validação
$sql = "
    SELECT
        u.nome_completo, u.email, a.numero_aluno,
        e.id_estagio, e.horas_totais_previstas, e.data_inicio, e.data_fim, e.estado,
        p_user.nome_completo                                                   AS nome_professor,
        COALESCE(SUM(rh.horas_trabalhadas), 0)                                 AS horas_realizadas,
        COUNT(DISTINCT CASE WHEN rh.validado = 0 THEN rh.id_registo END)       AS horas_pend
    FROM estagios e
    INNER JOIN alunos         a      ON e.id_aluno               = a.id_aluno
    INNER JOIN utilizadores   u      ON a.id_utilizador          = u.id_utilizador
    INNER JOIN professores    p      ON e.id_professor_orientador = p.id_professor
    INNER JOIN utilizadores   p_user ON p.id_utilizador          = p_user.id_utilizador
    LEFT  JOIN registos_horas rh     ON e.id_estagio             = rh.id_estagio
    WHERE e.id_empresa = ? AND e.estado = 'em_curso'
    GROUP BY e.id_estagio
    ORDER BY u.nome_completo ASC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_empresa); $stmt->execute();
$result = $stmt->get_result();
$estagiarios = [];
while ($r = $result->fetch_assoc()) $estagiarios[] = $r;
$stmt->close();

// ── Últimos 8 registos de horas (actividade recente) ─────────────────────────
$sql_at = "
    SELECT u.nome_completo, rh.data_registo, rh.horas_trabalhadas, rh.validado
    FROM registos_horas rh
    INNER JOIN estagios     e ON rh.id_estagio   = e.id_estagio
    INNER JOIN alunos       a ON e.id_aluno       = a.id_aluno
    INNER JOIN utilizadores u ON a.id_utilizador  = u.id_utilizador
    WHERE e.id_empresa = ?
    ORDER BY rh.data_criacao DESC
    LIMIT 8
";
$stmt = $conn->prepare($sql_at);
$stmt->bind_param("i", $id_empresa); $stmt->execute();
$result = $stmt->get_result();
$atividade_recente = [];
while ($r = $result->fetch_assoc()) $atividade_recente[] = $r;
$stmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Empresa - Gestão FCT</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        /* ── Cores sidebar empresa (âmbar) ── */
        .sidebar { background-color: #2d1a06; }
        .sidebar-header { background-color: #3d2408; }
        .menu-item:hover  { background-color: rgba(180,83,9,0.1); border-left-color: #b45309; }
        .menu-item.active { background-color: rgba(180,83,9,0.15); border-left-color: #b45309; }

        /* Banner de boas-vindas */
        .welcome-banner {
            background: linear-gradient(135deg, #2d1a06 0%, #b45309 100%);
            color: white; border-radius: 12px; padding: 30px;
            margin-bottom: 30px; display: flex;
            justify-content: space-between; align-items: center;
        }
        .welcome-banner h2 { font-size: 24px; margin-bottom: 8px; }
        .welcome-banner p  { opacity: .85; font-size: 14px; }

        /* Ícone decorativo no banner (fundo, grande, semi-transparente) */
        .welcome-icon-bg {
            opacity: .15; flex-shrink: 0;
            display: flex; align-items: center;
        }

        /* Grelha de estagiários em curso */
        .estagiario-row {
            display: grid;
            grid-template-columns: 1fr 200px 130px 100px;
            gap: 15px; align-items: center;
            padding: 15px 20px; border-bottom: 1px solid #f0f0f0; transition: background .2s;
        }
        .estagiario-row:hover { background: #f8f9fa; }
        .estagiario-row-header {
            background: #f8f9fa; font-size: 12px; font-weight: 600; color: #7f8c8d;
            text-transform: uppercase; padding: 12px 20px; border-bottom: 2px solid #ecf0f1;
            display: grid; grid-template-columns: 1fr 200px 130px 100px; gap: 15px;
        }
        .estagiario-nome { font-weight: 600; color: #2c3e50; font-size: 14px; }
        .estagiario-sub  { font-size: 12px; color: #7f8c8d; margin-top: 2px; }

        /* Mini barra de progresso dentro da grelha */
        .mini-progress-bar  { width: 100%; height: 5px; background: #ecf0f1; border-radius: 3px; overflow: hidden; margin-top: 4px; }
        .mini-progress-fill { height: 100%; background: #b45309; border-radius: 3px; }
        .mini-progress-text { font-size: 12px; color: #7f8c8d; }

        /* Badge de horas pendentes / em dia */
        .pend-badge      { display: inline-flex; align-items: center; gap: 4px; background: #fef3c7; color: #92400e; padding: 3px 8px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .pend-badge.zero { background: #dcfce7; color: #15803d; }

        /* Lista de actividade recente */
        .atividade-item            { display: flex; align-items: center; gap: 12px; padding: 12px 0; border-bottom: 1px solid #f0f0f0; }
        .atividade-item:last-child { border-bottom: none; }
        .atividade-dot             { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
        .atividade-dot.pendente    { background: #f39c12; }
        .atividade-dot.validado    { background: #27ae60; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">

    <!-- Banner de boas-vindas -->
    <div class="welcome-banner">
        <div>
            <h2>Bem-vindo, <?php echo htmlspecialchars(explode(' ', $nome)[0]); ?>!</h2>
            <p>Acompanhe aqui os seus estagiários FCT em tempo real.</p>
            <div style="display:flex; gap:20px; margin-top:15px; font-size:13px; opacity:.9;">
                <span><?php echo date('d \d\e F \d\e Y'); ?></span>
                <?php if ($estagios_em_curso > 0): ?>
                    <span>
                        <?php echo $estagios_em_curso; ?>
                        estágio<?php echo $estagios_em_curso > 1 ? 's' : ''; ?> em curso
                    </span>
                <?php endif; ?>
            </div>
        </div>
        <!-- Ícone decorativo: grande e semi-transparente -->
        <div class="welcome-icon-bg"><?php echo icone('empresa', 90); ?></div>
    </div>

    <!-- Cartões de estatísticas -->
    <div class="stats-grid">

        <div class="stat-card" style="border-left-color:#b45309;">
            <div class="stat-header">
                <span class="stat-title">Estagiários</span>
                <div class="stat-icon"><?php echo icone('aluno', 22); ?></div>
            </div>
            <div class="stat-value"><?php echo $total_estagiarios; ?></div>
            <div class="stat-label"><?php echo $estagios_em_curso; ?> em curso actualmente</div>
        </div>

        <div class="stat-card blue">
            <div class="stat-header">
                <span class="stat-title">Horas Registadas</span>
                <div class="stat-icon"><?php echo icone('horas', 22); ?></div>
            </div>
            <div class="stat-value"><?php echo horas_para_texto($horas_total); ?></div>
            <div class="stat-label">total acumulado</div>
        </div>

        <div class="stat-card orange">
            <div class="stat-header">
                <span class="stat-title">Horas por Validar</span>
                <div class="stat-icon"><?php echo icone('pendente', 22); ?></div>
            </div>
            <div class="stat-value"><?php echo $horas_pendentes; ?></div>
            <div class="stat-label">registos aguardam validação do professor</div>
        </div>

        <div class="stat-card green">
            <div class="stat-header">
                <span class="stat-title">Concluídos</span>
                <div class="stat-icon"><?php echo icone('tarefas', 22); ?></div>
            </div>
            <div class="stat-value"><?php echo $concluidos; ?></div>
            <div class="stat-label">estágios concluídos</div>
        </div>
    </div>

    <!-- Tabela de estagiários em curso -->
    <div class="content-section" style="padding:0; overflow:hidden;">
        <div style="padding:20px 25px; border-bottom:2px solid #ecf0f1; display:flex; justify-content:space-between; align-items:center;">
            <h2 style="font-size:18px; color:#2c3e50;">Estagiários em Curso</h2>
            <a href="estagiarios.php" class="btn btn-sm btn-secondary">Ver todos</a>
        </div>

        <?php if (empty($estagiarios)): ?>
            <div class="empty-state" style="padding:40px;">
                <?php echo icone('aluno', 48); ?>
                <h3>Sem estagiários em curso</h3>
                <p>Neste momento não há nenhum estágio FCT activo nesta empresa.</p>
            </div>
        <?php else: ?>
            <!-- Cabeçalho das colunas -->
            <div class="estagiario-row-header">
                <div>Estagiário</div>
                <div>Progresso FCT</div>
                <div>Professor Orientador</div>
                <div>Horas Pendentes</div>
            </div>

            <?php foreach ($estagiarios as $est):
                // Percentagem de progresso (máx. 100%)
                $perc = $est['horas_totais_previstas'] > 0
                    ? min(100, round(($est['horas_realizadas'] / $est['horas_totais_previstas']) * 100))
                    : 0;
            ?>
            <div class="estagiario-row">
                <div>
                    <div class="estagiario-nome"><?php echo htmlspecialchars($est['nome_completo']); ?></div>
                    <div class="estagiario-sub">
                        N.º <?php echo htmlspecialchars($est['numero_aluno']); ?>
                        &middot;
                        <?php echo date('d/m/Y', strtotime($est['data_inicio'])); ?> →
                        <?php echo date('d/m/Y', strtotime($est['data_fim'])); ?>
                    </div>
                </div>

                <!-- Mini barra de progresso das horas -->
                <div>
                    <div class="mini-progress-text">
                        <?php echo horas_para_texto($est['horas_realizadas']); ?>
                        / <?php echo $est['horas_totais_previstas']; ?>h
                        &nbsp;(<?php echo $perc; ?>%)
                    </div>
                    <div class="mini-progress-bar">
                        <div class="mini-progress-fill" style="width:<?php echo $perc; ?>%;"></div>
                    </div>
                </div>

                <div style="font-size:13px; color:#7f8c8d;">
                    <?php echo htmlspecialchars($est['nome_professor']); ?>
                </div>

                <!-- Badge: horas em dia ou número de pendentes -->
                <div>
                    <span class="pend-badge <?php echo $est['horas_pend'] == 0 ? 'zero' : ''; ?>">
                        <?php if ($est['horas_pend'] == 0): ?>
                            <?php echo icone('validar', 12); ?> Em dia
                        <?php else: ?>
                            <?php echo $est['horas_pend']; ?> pendente<?php echo $est['horas_pend'] > 1 ? 's' : ''; ?>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Últimos registos de horas (actividade recente) -->
    <div class="content-section">
        <h2 class="section-title">Últimos Registos de Horas</h2>

        <?php if (empty($atividade_recente)): ?>
            <div class="empty-state" style="padding:30px;">
                <?php echo icone('horas', 40); ?>
                <h3>Sem actividade recente</h3>
                <p>Ainda não existem registos de horas para esta empresa.</p>
            </div>
        <?php else: ?>
            <?php foreach ($atividade_recente as $at): ?>
            <div class="atividade-item">
                <!-- Ponto colorido: verde = validado, laranja = pendente -->
                <div class="atividade-dot <?php echo $at['validado'] ? 'validado' : 'pendente'; ?>"></div>
                <div style="flex:1;">
                    <span style="font-weight:600; color:#2c3e50;">
                        <?php echo htmlspecialchars($at['nome_completo']); ?>
                    </span>
                    <span style="color:#7f8c8d; font-size:13px;">
                        registou <?php echo horas_para_texto($at['horas_trabalhadas']); ?>
                    </span>
                </div>
                <div style="font-size:12px; color:#95a5a6;">
                    <?php echo date('d/m/Y', strtotime($at['data_registo'])); ?>
                </div>
                <div>
                    <?php if ($at['validado']): ?>
                        <span class="badge badge-success">Validado</span>
                    <?php else: ?>
                        <span class="badge badge-warning">Pendente</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</main>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
