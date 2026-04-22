<?php
/**
 * DASHBOARD.PHP — Painel de Administração
 * 
 * Visão geral do sistema:
 *  - Estatísticas globais (alunos, professores, empresas, estágios)
 *  - Alertas de empresas pendentes de aprovação
 *  - Últimos utilizadores registados
 *  - Atalhos rápidos para as principais áreas de gestão
 */

require_once '../verificar_auth.php';
verificar_permissao('admin');

$user  = obter_usuario_atual();
$nome  = $user['nome'];
$email = $user['email'];
$pagina_ativa = 'dashboard';

// Saudação dinâmica conforme a hora do dia
$hora_atual    = (int) date('H');
$saudacao      = $hora_atual < 12 ? 'Bom dia' : ($hora_atual < 19 ? 'Boa tarde' : 'Boa noite');
$data_hoje     = date('d \d\e F \d\e Y');
$primeiro_nome = explode(' ', $nome)[0];

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");

/**
 * Executa uma query COUNT segura e devolve 0 se a tabela não existir.
 * Evita erros fatais em ambientes de desenvolvimento onde o schema pode
 * ainda estar incompleto.
 */
function query_count($conn, $sql) {
    $res = $conn->query($sql);
    if (!$res) return 0;
    $row = $res->fetch_assoc();
    return intval($row['t'] ?? 0);
}

// ── Estatísticas globais ──────────────────────────────────────────────────────
$total_alunos       = query_count($conn, "SELECT COUNT(*) as t FROM utilizadores WHERE tipo_utilizador='aluno' AND ativo=1");
$total_professores  = query_count($conn, "SELECT COUNT(*) as t FROM utilizadores WHERE tipo_utilizador='professor' AND ativo=1");
$total_empresas     = query_count($conn, "SELECT COUNT(*) as t FROM empresas WHERE estado='ativa'");
$estagios_em_curso  = query_count($conn, "SELECT COUNT(*) as t FROM estagios WHERE estado='em_curso'");
$pendentes_empresas = query_count($conn, "SELECT COUNT(*) as t FROM empresas WHERE estado='pendente'");
$horas_pendentes    = query_count($conn, "SELECT COUNT(*) as t FROM registos_horas WHERE validado=0");

// ── Empresas a aguardar aprovação (ordenadas por data de registo, mais antigas primeiro) ──
$empresas_pendentes = [];
$res = $conn->query(
    "SELECT id_empresa, nome_empresa, email_contacto, nome_responsavel, area_atividade, localidade, data_registo
     FROM empresas WHERE estado='pendente'
     ORDER BY data_registo ASC"
);
if ($res) while ($r = $res->fetch_assoc()) $empresas_pendentes[] = $r;

// ── Últimos 6 utilizadores registados na plataforma ──
$ultimos_users = [];
$res = $conn->query(
    "SELECT nome_completo, email, tipo_utilizador, data_registo
     FROM utilizadores ORDER BY data_registo DESC LIMIT 6"
);
if ($res) while ($r = $res->fetch_assoc()) $ultimos_users[] = $r;

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Gestão FCT</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        /* ── Cores sidebar admin (violeta) ── */
        .sidebar { background-color: #1a0d2e; }
        .sidebar-header { background-color: #2a1548; }
        .menu-item:hover  { background-color: rgba(142,68,173,0.1); border-left-color: #8e44ad; }
        .menu-item.active { background-color: rgba(142,68,173,0.15); border-left-color: #8e44ad; }
        .stat-card.purple { border-left-color: #8e44ad; }

        /* Banner de boas-vindas */
        .welcome-banner {
            background: linear-gradient(135deg, #1a0d2e 0%, #8e44ad 100%);
            color: white; border-radius: 12px; padding: 30px;
            margin-bottom: 30px; display: flex;
            justify-content: space-between; align-items: center;
        }
        .welcome-banner h2 { font-size: 24px; margin-bottom: 8px; }
        .welcome-banner p  { opacity: .85; font-size: 14px; }
        .welcome-icon-bg   { opacity: .15; flex-shrink: 0; }

        /* Card de empresa pendente de aprovação */
        .aprovacao-card {
            background: white; border-radius: 12px; border-left: 4px solid #e74c3c;
            padding: 20px 25px; margin-bottom: 12px;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 2px 8px rgba(0,0,0,.06); gap: 20px;
        }
        .aprovacao-info h4 { font-size: 15px; font-weight: 600; color: #2c3e50; margin-bottom: 4px; }
        .aprovacao-info p  { font-size: 13px; color: #7f8c8d; }
        .aprovacao-acoes   { display: flex; gap: 8px; flex-shrink: 0; }

        /* Alerta de pendentes no topo */
        .alerta-pendentes {
            background: #fef3cd; border: 1px solid #ffc107; border-radius: 10px;
            padding: 14px 20px; display: flex; align-items: center;
            gap: 12px; margin-bottom: 25px; font-size: 14px; color: #856404;
        }

        /* Atalhos rápidos */
        .atalho-card {
            display: flex; align-items: center; gap: 12px;
            padding: 20px; border-radius: 10px; text-decoration: none;
            border: 2px solid transparent; transition: transform .2s;
        }
        .atalho-card:hover { transform: translateY(-2px); }
        .atalho-titulo  { font-weight: 600; color: #2c3e50; font-size: 14px; }
        .atalho-sub     { font-size: 12px; margin-top: 2px; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">

    <!-- Banner de boas-vindas -->
    <div class="welcome-banner">
        <div>
            <h2><?php echo $saudacao; ?>, <?php echo htmlspecialchars($primeiro_nome); ?>!</h2>
            <p>Visão geral do sistema de gestão de estágios FCT.</p>
            <div style="display:flex; gap:20px; margin-top:15px; font-size:13px; opacity:.9;">
                <span><?php echo $data_hoje; ?></span>
                <?php if ($pendentes_empresas > 0): ?>
                    <span>
                        <?php echo $pendentes_empresas; ?>
                        empresa<?php echo $pendentes_empresas > 1 ? 's' : ''; ?>
                        aguarda<?php echo $pendentes_empresas > 1 ? 'm' : ''; ?> aprovação
                    </span>
                <?php endif; ?>
            </div>
        </div>
        <div class="welcome-icon-bg"><?php echo icone('admin', 90); ?></div>
    </div>

    <!-- Alerta de empresas pendentes (só aparece se existirem) -->
    <?php if ($pendentes_empresas > 0): ?>
    <div class="alerta-pendentes">
        <?php echo icone('empresa', 22); ?>
        <div>
            <strong>
                <?php echo $pendentes_empresas; ?>
                empresa<?php echo $pendentes_empresas > 1 ? 's' : ''; ?>
                pendente<?php echo $pendentes_empresas > 1 ? 's' : ''; ?>
            </strong>
            aguarda<?php echo $pendentes_empresas > 1 ? 'm' : ''; ?> aprovação.
            <a href="empresas.php" style="color:#856404; font-weight:700; margin-left:8px;">
                Aprovar agora
            </a>
        </div>
    </div>
    <?php endif; ?>

    <!-- Cartões de estatísticas globais -->
    <div class="stats-grid">
        <div class="stat-card blue">
            <div class="stat-header">
                <span class="stat-title">Alunos</span>
                <div class="stat-icon"><?php echo icone('aluno', 22); ?></div>
            </div>
            <div class="stat-value"><?php echo $total_alunos; ?></div>
            <div class="stat-label">alunos activos</div>
        </div>

        <div class="stat-card green">
            <div class="stat-header">
                <span class="stat-title">Professores</span>
                <div class="stat-icon"><?php echo icone('professor', 22); ?></div>
            </div>
            <div class="stat-value"><?php echo $total_professores; ?></div>
            <div class="stat-label">professores orientadores</div>
        </div>

        <div class="stat-card orange">
            <div class="stat-header">
                <span class="stat-title">Empresas</span>
                <div class="stat-icon"><?php echo icone('empresa', 22); ?></div>
            </div>
            <div class="stat-value"><?php echo $total_empresas; ?></div>
            <div class="stat-label">
                <?php echo $pendentes_empresas; ?>
                pendente<?php echo $pendentes_empresas != 1 ? 's' : ''; ?>
            </div>
        </div>

        <div class="stat-card purple">
            <div class="stat-header">
                <span class="stat-title">Estágios em Curso</span>
                <div class="stat-icon"><?php echo icone('estagio', 22); ?></div>
            </div>
            <div class="stat-value"><?php echo $estagios_em_curso; ?></div>
            <div class="stat-label"><?php echo $horas_pendentes; ?> horas por validar</div>
        </div>
    </div>

    <!-- Empresas pendentes de aprovação (lista detalhada) -->
    <?php if (!empty($empresas_pendentes)): ?>
    <div class="content-section">
        <h2 class="section-title">Empresas a Aguardar Aprovação</h2>
        <?php foreach ($empresas_pendentes as $emp): ?>
        <div class="aprovacao-card">
            <div class="aprovacao-info">
                <h4><?php echo htmlspecialchars($emp['nome_empresa']); ?></h4>
                <p>
                    <?php echo htmlspecialchars($emp['email_contacto']); ?>
                    <?php if ($emp['nome_responsavel']): ?> &nbsp;·&nbsp; <?php echo htmlspecialchars($emp['nome_responsavel']); ?><?php endif; ?>
                    <?php if ($emp['area_atividade']): ?>  &nbsp;·&nbsp; <?php echo htmlspecialchars($emp['area_atividade']); ?><?php endif; ?>
                    <?php if ($emp['localidade']): ?>      &nbsp;·&nbsp; <?php echo htmlspecialchars($emp['localidade']); ?><?php endif; ?>
                    &nbsp;·&nbsp; Registo: <?php echo date('d/m/Y', strtotime($emp['data_registo'])); ?>
                </p>
            </div>
            <div class="aprovacao-acoes">
                <a href="empresas.php?acao=aprovar&id=<?php echo $emp['id_empresa']; ?>"
                   class="btn btn-success btn-sm"
                   onclick="return confirm('Aprovar empresa «<?php echo htmlspecialchars(addslashes($emp['nome_empresa'])); ?>»?')">
                    Aprovar
                </a>
                <a href="empresas.php?acao=rejeitar&id=<?php echo $emp['id_empresa']; ?>"
                   class="btn btn-danger btn-sm"
                   onclick="return confirm('Rejeitar empresa «<?php echo htmlspecialchars(addslashes($emp['nome_empresa'])); ?>»?')">
                    Rejeitar
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Últimos utilizadores registados -->
    <div class="content-section">
        <h2 class="section-title">Últimos Utilizadores Registados</h2>
        <?php if (empty($ultimos_users)): ?>
            <p style="color:#7f8c8d; padding:10px 0;">Nenhum utilizador registado ainda.</p>
        <?php else: ?>
        <table style="width:100%; border-collapse:collapse; font-size:14px;">
            <thead>
                <tr style="background:#f8f9fa; text-transform:uppercase; font-size:11px; color:#7f8c8d;">
                    <th style="padding:10px 15px; text-align:left; border-bottom:2px solid #ecf0f1;">Nome</th>
                    <th style="padding:10px 15px; text-align:left; border-bottom:2px solid #ecf0f1;">E-mail</th>
                    <th style="padding:10px 15px; text-align:left; border-bottom:2px solid #ecf0f1;">Tipo</th>
                    <th style="padding:10px 15px; text-align:left; border-bottom:2px solid #ecf0f1;">Registo</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ultimos_users as $u):
                    // Classe de badge conforme o tipo de utilizador
                    $tipos = ['aluno'=>'badge-primary','professor'=>'badge-success','admin'=>'badge-danger'];
                    $cls   = $tipos[$u['tipo_utilizador']] ?? 'badge-secondary';
                ?>
                <tr style="border-bottom:1px solid #f0f0f0;">
                    <td style="padding:12px 15px; font-weight:600; color:#2c3e50;">
                        <?php echo htmlspecialchars($u['nome_completo']); ?>
                    </td>
                    <td style="padding:12px 15px; color:#7f8c8d;">
                        <?php echo htmlspecialchars($u['email']); ?>
                    </td>
                    <td style="padding:12px 15px;">
                        <span class="badge <?php echo $cls; ?>"><?php echo ucfirst($u['tipo_utilizador']); ?></span>
                    </td>
                    <td style="padding:12px 15px; color:#95a5a6; font-size:13px;">
                        <?php echo date('d/m/Y H:i', strtotime($u['data_registo'])); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div style="margin-top:15px; text-align:right;">
            <a href="utilizadores.php" class="btn btn-secondary btn-sm">Ver todos</a>
        </div>
        <?php endif; ?>
    </div>

    <!-- Atalhos rápidos para as principais áreas -->
    <div class="content-section">
        <h2 class="section-title">Atalhos Rápidos</h2>
        <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:15px;">

            <a href="empresas.php" class="atalho-card" style="background:#f8d7da; border-color:#dc3545;">
                <?php echo icone('empresa', 28); ?>
                <div>
                    <div class="atalho-titulo">Gerir Empresas</div>
                    <div class="atalho-sub" style="color:#721c24;">
                        <?php echo $pendentes_empresas; ?>
                        pendente<?php echo $pendentes_empresas != 1 ? 's' : ''; ?>
                    </div>
                </div>
            </a>

            <a href="utilizadores.php" class="atalho-card" style="background:#cce5ff; border-color:#3498db;">
                <?php echo icone('utilizadores', 28); ?>
                <div>
                    <div class="atalho-titulo">Gerir Utilizadores</div>
                    <div class="atalho-sub" style="color:#004085;">
                        <?php echo $total_alunos + $total_professores; ?> registados
                    </div>
                </div>
            </a>

            <a href="estagios.php" class="atalho-card" style="background:#d4edda; border-color:#28a745;">
                <?php echo icone('estagio', 28); ?>
                <div>
                    <div class="atalho-titulo">Gerir Estágios</div>
                    <div class="atalho-sub" style="color:#155724;">
                        <?php echo $estagios_em_curso; ?> em curso
                    </div>
                </div>
            </a>

        </div>
    </div>

</main>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
