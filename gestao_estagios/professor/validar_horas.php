<?php
require_once '../verificar_auth.php';
verificar_permissao('professor');

$user = obter_usuario_atual();
$nome = $user['nome'];
$email = $user['email'];
$id_utilizador = $user['id'];
$pagina_ativa = 'validar_horas';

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

$mensagem = '';
$tipo_mensagem = '';

// Processar validação
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id_professor) {
    $acao = $_POST['acao'] ?? '';
    $id_registo = intval($_POST['id_registo'] ?? 0);

    if ($acao === 'validar' && $id_registo) {
        $stmt = $conn->prepare("UPDATE registos_horas SET validado = 1, data_validacao = NOW(), validado_por = ? WHERE id_registo = ?");
        $stmt->bind_param("ii", $id_professor, $id_registo);
        if ($stmt->execute()) {
            $mensagem = 'Registo validado com sucesso!';
            $tipo_mensagem = 'success';
        }
        $stmt->close();
    }
    elseif ($acao === 'validar_todos') {
        $stmt = $conn->prepare("UPDATE registos_horas rh INNER JOIN estagios e ON rh.id_estagio = e.id_estagio SET rh.validado = 1, rh.data_validacao = NOW(), rh.validado_por = ? WHERE e.id_professor_orientador = ? AND rh.validado = 0");
        $stmt->bind_param("ii", $id_professor, $id_professor);
        if ($stmt->execute()) {
            $rows = $stmt->affected_rows;
            $mensagem = "$rows registos validados com sucesso!";
            $tipo_mensagem = 'success';
        }
        $stmt->close();
    }
}

// Obter registos pendentes
$registos_pendentes = [];
$pendentes_horas = 0;

if ($id_professor) {
    $sql = "SELECT rh.*, u.nome_completo as nome_aluno, emp.nome_empresa, a.numero_aluno
            FROM registos_horas rh
            INNER JOIN estagios e ON rh.id_estagio = e.id_estagio
            INNER JOIN alunos a ON e.id_aluno = a.id_aluno
            INNER JOIN utilizadores u ON a.id_utilizador = u.id_utilizador
            INNER JOIN empresas emp ON e.id_empresa = emp.id_empresa
            WHERE e.id_professor_orientador = ? AND rh.validado = 0
            ORDER BY rh.data_registo DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_professor);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($r = $result->fetch_assoc()) {
        $registos_pendentes[] = $r;
    }
    $stmt->close();
    $pendentes_horas = count($registos_pendentes);
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validar Horas - Professor</title>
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
        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
            <div>
                <h1> Validar Horas</h1>
                <p>Valide os registos de horas dos seus alunos</p>
                <div class="breadcrumb">
                    <a href="dashboard.php">Início</a> › <span>Validar Horas</span>
                </div>
            </div>
            <?php if ($pendentes_horas > 0): ?>
            <form method="POST">
                <input type="hidden" name="acao" value="validar_todos">
                <button type="submit" class="btn" style="background:#27ae60; color:white;" onclick="return confirm('Validar todos os <?php echo $pendentes_horas; ?> registos pendentes?')">
                     Validar Todos (<?php echo $pendentes_horas; ?>)
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($mensagem): ?>
        <div class="alert alert-<?php echo $tipo_mensagem; ?>">
            <span><?php echo $tipo_mensagem === 'success' ? '' : ''; ?></span>
            <div><?php echo htmlspecialchars($mensagem); ?></div>
        </div>
    <?php endif; ?>

    <!-- CONTADOR -->
    <div class="stats-grid" style="grid-template-columns: repeat(3,1fr); margin-bottom:25px;">
        <div class="stat-card orange">
            <div class="stat-header"><span class="stat-title">Pendentes</span><div class="stat-icon"><?php echo icone('pendente', 22); ?></div></div>
            <div class="stat-value"><?php echo $pendentes_horas; ?></div>
            <div class="stat-label">registos por validar</div>
        </div>
        <div class="stat-card">
            <div class="stat-header"><span class="stat-title">Horas Pendentes</span><div class="stat-icon"><?php echo icone('pendente', 22); ?></div></div>
            <div class="stat-value"><?php echo horas_para_texto(array_sum(array_column($registos_pendentes,'horas_trabalhadas'))); ?></div>
            <div class="stat-label">total a validar</div>
        </div>
        <div class="stat-card">
            <div class="stat-header"><span class="stat-title">Alunos</span><div class="stat-icon"><?php echo icone('aluno', 22); ?></div></div>
            <div class="stat-value"><?php echo count(array_unique(array_column($registos_pendentes,'nome_aluno'))); ?></div>
            <div class="stat-label">alunos com pendentes</div>
        </div>
    </div>

    <div class="content-section" style="padding:0; overflow:hidden;">
        <div style="padding:20px 25px; border-bottom:2px solid #ecf0f1;">
            <h2 style="font-size:18px; color:#2c3e50;">Registos Pendentes de Validação</h2>
        </div>

        <?php if (empty($registos_pendentes)): ?>
            <div class="empty-state" style="padding:50px;">
                <?php echo icone('lista', 48); ?>
                <h3>Tudo validado!</h3>
                <p>Não há registos de horas pendentes de validação.</p>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Aluno</th>
                        <th>Empresa</th>
                        <th>Data</th>
                        <th>Entrada</th>
                        <th>Saída</th>
                        <th>Pausa</th>
                        <th>Horas</th>
                        <th>Observações</th>
                        <th>Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($registos_pendentes as $r): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($r['nome_aluno']); ?></strong>
                            <div style="font-size:11px; color:#95a5a6;"><?php echo htmlspecialchars($r['numero_aluno']); ?></div>
                        </td>
                        <td style="font-size:13px; color:#7f8c8d;"><?php echo htmlspecialchars($r['nome_empresa']); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($r['data_registo'])); ?></td>
                        <td><?php echo date('H:i', strtotime($r['hora_entrada'])); ?></td>
                        <td><?php echo date('H:i', strtotime($r['hora_saida'])); ?></td>
                        <td><?php echo $r['minutos_pausa'] ?? 30; ?>min</td>
                        <td><strong style="color:#27ae60;"><?php echo horas_para_texto($r['horas_trabalhadas']); ?></strong></td>
                        <td style="font-size:12px; color:#7f8c8d; max-width:150px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            <?php echo htmlspecialchars($r['observacoes'] ?? '-'); ?>
                        </td>
                        <td>
                            <form method="POST">
                                <input type="hidden" name="acao" value="validar">
                                <input type="hidden" name="id_registo" value="<?php echo $r['id_registo']; ?>">
                                <button type="submit" class="btn btn-sm" style="background:#27ae60; color:white;"> Validar</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</main>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
