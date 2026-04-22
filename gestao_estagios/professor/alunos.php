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

$alunos = [];
$pendentes_horas = 0;
$pendentes_relatorios = 0;

if ($id_professor) {
    $sql = "SELECT u.nome_completo, u.email, a.numero_aluno, a.telemovel,
                   e.id_estagio, e.estado as estado_estagio, e.data_inicio, e.data_fim, e.horas_totais_previstas,
                   emp.nome_empresa,
                   t.nome_turma, t.ano_letivo, c.nome_curso,
                   COALESCE(SUM(rh.horas_trabalhadas), 0) as horas_realizadas,
                   COUNT(DISTINCT CASE WHEN rh.validado=0 THEN rh.id_registo END) as h_pend,
                   COUNT(DISTINCT CASE WHEN rs.estado='submetido' THEN rs.id_relatorio END) as r_pend,
                   COUNT(DISTINCT rs.id_relatorio) as total_relatorios,
                   ROUND(AVG(rs.avaliacao_professor),1) as media_avaliacao
            FROM estagios e
            INNER JOIN alunos a ON e.id_aluno = a.id_aluno
            INNER JOIN utilizadores u ON a.id_utilizador = u.id_utilizador
            INNER JOIN empresas emp ON e.id_empresa = emp.id_empresa
            INNER JOIN turmas t ON a.id_turma = t.id_turma
            INNER JOIN cursos c ON t.id_curso = c.id_curso
            LEFT JOIN registos_horas rh ON e.id_estagio = rh.id_estagio
            LEFT JOIN relatorios_semanais rs ON e.id_estagio = rs.id_estagio
            WHERE e.id_professor_orientador = ?
            GROUP BY e.id_estagio
            ORDER BY e.estado = 'em_curso' DESC, u.nome_completo ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_professor);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($r = $result->fetch_assoc()) {
        $alunos[] = $r;
        $pendentes_horas += $r['h_pend'];
        $pendentes_relatorios += $r['r_pend'];
    }
    $stmt->close();
}

$conn->close();

$estado_info = [
    'planeado' => ['texto' => 'Planeado', 'badge' => 'badge-info'],
    'em_curso'  => ['texto' => 'Em Curso', 'badge' => 'badge-success'],
    'concluido' => ['texto' => 'Concluído', 'badge' => 'badge-primary'],
    'cancelado' => ['texto' => 'Cancelado', 'badge' => 'badge-danger'],
];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alunos - Professor</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        .sidebar { background-color: #1a2e1a; }
        .sidebar-header { background-color: #243824; }
        .menu-item:hover { background-color: rgba(39,174,96,0.1); border-left-color: #27ae60; }
        .menu-item.active { background-color: rgba(39,174,96,0.15); border-left-color: #27ae60; }
        .aluno-card { border: 1px solid #ecf0f1; border-radius: 12px; padding: 22px; margin-bottom: 18px; transition: all 0.2s; }
        .aluno-card:hover { box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
        .aluno-card.em_curso { border-left: 4px solid #27ae60; }
        .aluno-card.concluido { border-left: 4px solid #3498db; }
        .aluno-card.planeado { border-left: 4px solid #f39c12; }
        .aluno-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px; }
        .aluno-info h3 { font-size: 16px; color: #2c3e50; font-weight: 700; }
        .aluno-info p { font-size: 13px; color: #7f8c8d; margin-top: 3px; }
        .aluno-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-top: 15px; border-top: 1px solid #f0f0f0; padding-top: 15px; }
        .aluno-stat-item { text-align: center; }
        .aluno-stat-val { font-size: 20px; font-weight: 700; color: #2c3e50; }
        .aluno-stat-lbl { font-size: 11px; color: #95a5a6; text-transform: uppercase; margin-top: 2px; }
        .stars-mini { color: #f39c12; font-size: 14px; }
        .search-bar {
            display: flex; align-items: center; gap: 10px;
            background: white; border: 2px solid #ecf0f1;
            border-radius: 8px; padding: 10px 15px; margin-bottom: 20px;
            transition: border-color .2s;
        }
        .search-bar:focus-within { border-color: #27ae60; }
        .search-bar .icone { color: #95a5a6; flex-shrink: 0; }
        .search-bar input {
            border: none; outline: none; flex: 1;
            font-size: 14px; background: transparent; color: #2c3e50;
        }
        .search-bar input::placeholder { color: #b2bec3; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">
    <div class="page-header">
        <h1> Alunos</h1>
        <p>Acompanhe todos os alunos de estágio que orienta</p>
        <div class="breadcrumb">
            <a href="dashboard.php">Início</a> › <span>Alunos</span>
        </div>
    </div>

    <!-- ESTATÍSTICAS -->
    <div class="stats-grid" style="grid-template-columns: repeat(4,1fr); margin-bottom:25px;">
        <div class="stat-card" style="border-left-color:#27ae60;">
            <div class="stat-header"><span class="stat-title">Total Alunos</span><div class="stat-icon"><?php echo icone('aluno', 22); ?></div></div>
            <div class="stat-value"><?php echo count($alunos); ?></div>
        </div>
        <div class="stat-card" style="border-left-color:#27ae60;">
            <div class="stat-header"><span class="stat-title">Em Curso</span><div class="stat-icon"><?php echo icone('aluno', 22); ?></div></div>
            <div class="stat-value"><?php echo count(array_filter($alunos, fn($a) => $a['estado_estagio'] === 'em_curso')); ?></div>
        </div>
        <div class="stat-card orange">
            <div class="stat-header"><span class="stat-title">H. Pendentes</span><div class="stat-icon"><?php echo icone('pendente', 22); ?></div></div>
            <div class="stat-value"><?php echo $pendentes_horas; ?></div>
        </div>
        <div class="stat-card red">
            <div class="stat-header"><span class="stat-title">Rel. Pendentes</span><div class="stat-icon"><?php echo icone('pendente', 22); ?></div></div>
            <div class="stat-value"><?php echo $pendentes_relatorios; ?></div>
        </div>
    </div>

    <!-- PESQUISA -->
    <div class="search-bar">
        <span class="icone"><?php echo icone('pesquisar', 18); ?></span>
        <input type="text" id="pesquisa" placeholder="Pesquisar por nome, empresa ou turma..." oninput="filtrarAlunos()">
    </div>

    <!-- LISTA DE ALUNOS -->
    <div id="listaAlunos">
    <?php if (empty($alunos)): ?>
        <div class="content-section">
            <div class="empty-state">
                <?php echo icone('lista', 48); ?>
                <h3>Sem alunos atribuídos</h3>
                <p>Não tem nenhum aluno de estágio atribuído como professor orientador.</p>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($alunos as $a):
            $perc = min(100, round(($a['horas_realizadas'] / $a['horas_totais_previstas']) * 100, 0));
        ?>
        <div class="aluno-card <?php echo $a['estado_estagio']; ?>" data-nome="<?php echo strtolower($a['nome_completo']); ?>" data-empresa="<?php echo strtolower($a['nome_empresa']); ?>" data-turma="<?php echo strtolower($a['nome_turma']); ?>">
            <div class="aluno-top">
                <div class="aluno-info">
                    <h3><?php echo htmlspecialchars($a['nome_completo']); ?></h3>
                    <p>
                         <?php echo htmlspecialchars($a['email']); ?>
                        &nbsp;·&nbsp;  <?php echo htmlspecialchars($a['nome_empresa']); ?>
                        &nbsp;·&nbsp;  <?php echo htmlspecialchars($a['nome_turma']); ?> (<?php echo htmlspecialchars($a['ano_letivo']); ?>)
                    </p>
                    <p style="margin-top:5px; font-size:12px; color:#95a5a6;"><?php echo htmlspecialchars($a['nome_curso']); ?></p>
                </div>
                <div style="display:flex; align-items:center; gap:10px;">
                    <span class="badge <?php echo $estado_info[$a['estado_estagio']]['badge']; ?>"><?php echo $estado_info[$a['estado_estagio']]['texto']; ?></span>
                    <a href="aluno_detalhe.php?id=<?php echo $a['id_estagio']; ?>" class="btn btn-sm" style="background:#27ae60; color:white;">Ver Detalhes →</a>
                </div>
            </div>

            <!-- BARRA PROGRESSO -->
            <div>
                <div style="display:flex; justify-content:space-between; font-size:13px; color:#7f8c8d; margin-bottom:5px;">
                    <span>Progresso FCT: <?php echo horas_para_texto($a['horas_realizadas']); ?> / <?php echo $a['horas_totais_previstas']; ?>h</span>
                    <span><?php echo $perc; ?>%</span>
                </div>
                <div class="progress-bar" style="height:8px;">
                    <div class="progress-fill <?php echo $perc >= 100 ? 'green' : ''; ?>" style="width:<?php echo $perc; ?>%; background:#27ae60;"></div>
                </div>
            </div>

            <!-- MINI STATS -->
            <div class="aluno-stats">
                <div class="aluno-stat-item">
                    <div class="aluno-stat-val"><?php echo horas_para_texto($a['horas_realizadas']); ?></div>
                    <div class="aluno-stat-lbl">Horas Feitas</div>
                </div>
                <div class="aluno-stat-item">
                    <div class="aluno-stat-val" style="color:<?php echo $a['h_pend'] > 0 ? '#f39c12' : '#27ae60'; ?>;"><?php echo $a['h_pend']; ?></div>
                    <div class="aluno-stat-lbl">H. Pendentes</div>
                </div>
                <div class="aluno-stat-item">
                    <div class="aluno-stat-val"><?php echo $a['total_relatorios']; ?></div>
                    <div class="aluno-stat-lbl">Relatórios</div>
                </div>
                <div class="aluno-stat-item">
                    <div class="aluno-stat-val">
                        <?php if ($a['media_avaliacao']): ?>
                            <span class="stars-mini">★</span> <?php echo $a['media_avaliacao']; ?>
                        <?php else: ?>
                            <span style="color:#95a5a6;">—</span>
                        <?php endif; ?>
                    </div>
                    <div class="aluno-stat-lbl">Média Avaliação</div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
    </div>
</main>

<script>
function filtrarAlunos() {
    const termo = document.getElementById('pesquisa').value.toLowerCase();
    document.querySelectorAll('.aluno-card').forEach(card => {
        const match = card.dataset.nome.includes(termo) || card.dataset.empresa.includes(termo) || card.dataset.turma.includes(termo);
        card.style.display = match ? '' : 'none';
    });
}
</script>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
