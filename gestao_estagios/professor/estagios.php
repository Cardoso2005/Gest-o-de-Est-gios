<?php
require_once '../verificar_auth.php';
verificar_permissao('professor');

$user = obter_usuario_atual();
$nome = $user['nome'];
$email = $user['email'];
$id_utilizador = $user['id'];
$pagina_ativa = 'estagios';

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

$pendentes_horas = 0;
$pendentes_relatorios = 0;
$estagios = [];

if ($id_professor) {
    $sql = "SELECT e.*,
                   u.nome_completo as nome_aluno, a.numero_aluno,
                   emp.nome_empresa, emp.nome_responsavel, emp.localidade,
                   t.nome_turma, t.ano_letivo,
                   COALESCE(SUM(rh.horas_trabalhadas),0) as horas_realizadas,
                   COUNT(DISTINCT rh.id_registo) as total_dias
            FROM estagios e
            INNER JOIN alunos a ON e.id_aluno = a.id_aluno
            INNER JOIN utilizadores u ON a.id_utilizador = u.id_utilizador
            INNER JOIN empresas emp ON e.id_empresa = emp.id_empresa
            INNER JOIN turmas t ON a.id_turma = t.id_turma
            LEFT JOIN registos_horas rh ON e.id_estagio = rh.id_estagio
            WHERE e.id_professor_orientador = ?
            GROUP BY e.id_estagio
            ORDER BY e.estado = 'em_curso' DESC, e.data_inicio DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_professor);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($r = $result->fetch_assoc()) $estagios[] = $r;
    $stmt->close();

    // Pendentes (para sidebar badges)
    $stmt = $conn->prepare("SELECT COUNT(*) as t FROM registos_horas rh INNER JOIN estagios e ON rh.id_estagio = e.id_estagio WHERE e.id_professor_orientador = ? AND rh.validado=0");
    $stmt->bind_param("i", $id_professor);
    $stmt->execute();
    $pendentes_horas = $stmt->get_result()->fetch_assoc()['t'];
    $stmt->close();

    $stmt = $conn->prepare("SELECT COUNT(*) as t FROM relatorios_semanais r INNER JOIN estagios e ON r.id_estagio = e.id_estagio WHERE e.id_professor_orientador = ? AND r.estado='submetido'");
    $stmt->bind_param("i", $id_professor);
    $stmt->execute();
    $pendentes_relatorios = $stmt->get_result()->fetch_assoc()['t'];
    $stmt->close();
}

$conn->close();

$estado_info = [
    'planeado'  => ['texto' => 'Planeado', 'badge' => 'badge-info', 'cor' => '#17a2b8'],
    'em_curso'  => ['texto' => 'Em Curso', 'badge' => 'badge-success', 'cor' => '#27ae60'],
    'concluido' => ['texto' => 'Concluído', 'badge' => 'badge-primary', 'cor' => '#3498db'],
    'cancelado' => ['texto' => 'Cancelado', 'badge' => 'badge-danger', 'cor' => '#e74c3c'],
];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estágios - Professor</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        .sidebar { background-color: #1a2e1a; }
        .sidebar-header { background-color: #243824; }
        .menu-item:hover { background-color: rgba(39,174,96,0.1); border-left-color: #27ae60; }
        .menu-item.active { background-color: rgba(39,174,96,0.15); border-left-color: #27ae60; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">
    <div class="page-header">
        <h1> Estágios</h1>
        <p>Listagem de todos os estágios que orienta</p>
        <div class="breadcrumb">
            <a href="dashboard.php">Início</a> › <span>Estágios</span>
        </div>
    </div>

    <!-- STATS POR ESTADO -->
    <div class="stats-grid" style="grid-template-columns: repeat(4,1fr); margin-bottom:25px;">
        <?php foreach (['em_curso','planeado','concluido','cancelado'] as $est):
            $count = count(array_filter($estagios, fn($e) => $e['estado'] === $est));
        ?>
        <div class="stat-card" style="border-left-color:<?php echo $estado_info[$est]['cor']; ?>;">
            <div class="stat-header">
                <span class="stat-title"><?php echo $estado_info[$est]['texto']; ?></span>
            </div>
            <div class="stat-value"><?php echo $count; ?></div>
            <div class="stat-label">estágio(s)</div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- TABELA -->
    <div class="content-section" style="padding:0; overflow:hidden;">
        <div style="padding:20px 25px; border-bottom:2px solid #ecf0f1;">
            <h2 style="font-size:18px; color:#2c3e50;">Todos os Estágios</h2>
        </div>

        <?php if (empty($estagios)): ?>
            <div class="empty-state" style="padding:50px;">
                <?php echo icone('lista', 48); ?>
                <h3>Sem estágios</h3>
                <p>Não tem nenhum estágio atribuído.</p>
            </div>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Aluno</th>
                            <th>Empresa</th>
                            <th>Turma</th>
                            <th>Período</th>
                            <th>Horas</th>
                            <th>Progresso</th>
                            <th>Estado</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($estagios as $e):
                            $perc = min(100, round(($e['horas_realizadas'] / $e['horas_totais_previstas']) * 100, 0));
                        ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($e['nome_aluno']); ?></strong>
                                <div style="font-size:11px; color:#95a5a6;"><?php echo htmlspecialchars($e['numero_aluno']); ?></div>
                            </td>
                            <td>
                                <div><?php echo htmlspecialchars($e['nome_empresa']); ?></div>
                                <div style="font-size:11px; color:#95a5a6;"><?php echo htmlspecialchars($e['localidade'] ?? ''); ?></div>
                            </td>
                            <td style="font-size:13px;"><?php echo htmlspecialchars($e['nome_turma']); ?> <span style="color:#95a5a6;">(<?php echo htmlspecialchars($e['ano_letivo']); ?>)</span></td>
                            <td style="font-size:12px; color:#7f8c8d; white-space:nowrap;">
                                <?php echo date('d/m/Y', strtotime($e['data_inicio'])); ?><br>
                                <?php echo date('d/m/Y', strtotime($e['data_fim'])); ?>
                            </td>
                            <td style="font-size:13px;"><?php echo horas_para_texto($e['horas_realizadas']); ?> / <?php echo $e['horas_totais_previstas']; ?>h</td>
                            <td style="min-width:100px;">
                                <div class="progress-bar" style="height:6px;"><div class="progress-fill" style="width:<?php echo $perc; ?>%; background:#27ae60;"></div></div>
                                <div style="font-size:11px; color:#95a5a6; margin-top:3px;"><?php echo $perc; ?>%</div>
                            </td>
                            <td><span class="badge <?php echo $estado_info[$e['estado']]['badge']; ?>"><?php echo $estado_info[$e['estado']]['texto']; ?></span></td>
                            <td>
                                <a href="aluno_detalhe.php?id=<?php echo $e['id_estagio']; ?>" class="btn btn-sm" style="background:#27ae60; color:white;">Ver →</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
