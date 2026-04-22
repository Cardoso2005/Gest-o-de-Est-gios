<?php
require_once '../verificar_auth.php';
verificar_permissao('aluno');

$user = obter_usuario_atual();
$nome = $user['nome'];
$email = $user['email'];
$id_utilizador = $user['id'];
$pagina_ativa = 'ver_horas';

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");

// Obter id_aluno e estágio
$stmt = $conn->prepare("SELECT id_aluno FROM alunos WHERE id_utilizador = ?");
$stmt->bind_param("i", $id_utilizador);
$stmt->execute();
$aluno = $stmt->get_result()->fetch_assoc();
$stmt->close();
$id_aluno = $aluno['id_aluno'] ?? null;

$estagio = null;
$registos = [];
$total_horas = 0;
$total_validadas = 0;
$total_pendentes = 0;

if ($id_aluno) {
    $stmt = $conn->prepare("SELECT e.id_estagio, e.horas_totais_previstas, emp.nome_empresa, e.data_inicio, e.data_fim FROM estagios e INNER JOIN empresas emp ON e.id_empresa = emp.id_empresa WHERE e.id_aluno = ? AND e.estado = 'em_curso' LIMIT 1");
    $stmt->bind_param("i", $id_aluno);
    $stmt->execute();
    $estagio = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($estagio) {
        $stmt = $conn->prepare("SELECT * FROM registos_horas WHERE id_estagio = ? ORDER BY data_registo DESC");
        $stmt->bind_param("i", $estagio['id_estagio']);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $registos[] = $row;
            $total_horas += $row['horas_trabalhadas'];
            if ($row['validado']) $total_validadas += $row['horas_trabalhadas'];
            else $total_pendentes += $row['horas_trabalhadas'];
        }
        $stmt->close();
    }
}

$conn->close();
$percentagem = $estagio ? min(100, round(($total_horas / $estagio['horas_totais_previstas']) * 100, 1)) : 0;
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ver Horas - Gestão FCT</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        .horas-resumo {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            border-radius: 12px;
            padding: 30px;
            color: white;
            margin-bottom: 30px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px,1fr));
            gap: 20px;
            text-align: center;
        }
        .horas-resumo .item-valor { font-size: 36px; font-weight: 700; margin-bottom: 5px; }
        .horas-resumo .item-label { font-size: 13px; opacity: 0.8; }
        .horas-resumo .divider { width: 1px; background: rgba(255,255,255,0.2); }
        .filtros { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; align-items: center; }
        .filtro-btn { padding: 6px 15px; border: 2px solid #ecf0f1; border-radius: 20px; font-size: 13px; cursor: pointer; background: white; color: #7f8c8d; font-weight: 500; transition: all 0.2s; }
        .filtro-btn.active { background: #3498db; border-color: #3498db; color: white; }
        .filtro-btn:hover { border-color: #3498db; color: #3498db; }
        .filtro-btn.active:hover { color: white; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">
    <div class="page-header">
        <h1> Registo de Horas</h1>
        <p>Acompanhe todas as horas realizadas durante o estágio</p>
        <div class="breadcrumb">
            <a href="dashboard.php">Início</a> › <span>Ver Horas</span>
        </div>
    </div>

    <?php if (!$estagio): ?>
        <div class="content-section">
            <div class="empty-state">
                <?php echo icone('lista', 48); ?>
                <h3>Sem estágio ativo</h3>
                <p>Não tem nenhum estágio em curso para visualizar horas.</p>
            </div>
        </div>
    <?php else: ?>

        <!-- RESUMO -->
        <div class="horas-resumo">
            <div>
                <div class="item-valor"><?php echo horas_para_texto($total_horas); ?></div>
                <div class="item-label">Total Realizadas</div>
            </div>
            <div>
                <div class="item-valor"><?php echo horas_para_texto($estagio['horas_totais_previstas'] - $total_horas); ?></div>
                <div class="item-label">Horas em Falta</div>
            </div>
            <div>
                <div class="item-valor"><?php echo horas_para_texto($total_validadas); ?></div>
                <div class="item-label">Validadas</div>
            </div>
            <div>
                <div class="item-valor"><?php echo horas_para_texto($total_pendentes); ?></div>
                <div class="item-label">Pendentes</div>
            </div>
            <div>
                <div class="item-valor"><?php echo $percentagem; ?>%</div>
                <div class="item-label">Progresso FCT</div>
            </div>
        </div>

        <!-- BARRA PROGRESSO -->
        <div class="content-section" style="padding: 20px 30px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                <strong style="color:#2c3e50;">Progresso: <?php echo horas_para_texto($total_horas); ?> / <?php echo $estagio['horas_totais_previstas']; ?>h</strong>
                <span style="font-size:14px; color:#7f8c8d;"><?php echo $estagio['nome_empresa']; ?></span>
            </div>
            <div class="progress-bar" style="height: 12px;">
                <div class="progress-fill <?php echo $percentagem >= 100 ? 'green' : ''; ?>" style="width:<?php echo $percentagem; ?>%"></div>
            </div>
        </div>

        <!-- TABELA DE REGISTOS -->
        <div class="content-section">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                <h2 class="section-title" style="margin-bottom:0; border-bottom:none;">Histórico de Registos</h2>
                <a href="registar_horas.php" class="btn btn-primary btn-sm">+ Registar Hoje</a>
            </div>

            <!-- FILTROS -->
            <div class="filtros">
                <span style="font-size:13px; color:#7f8c8d; font-weight:600;">Filtrar:</span>
                <button class="filtro-btn active" onclick="filtrar('todos', this)">Todos (<?php echo count($registos); ?>)</button>
                <button class="filtro-btn" onclick="filtrar('validado', this)">Validados</button>
                <button class="filtro-btn" onclick="filtrar('pendente', this)">Pendentes</button>
            </div>

            <?php if (empty($registos)): ?>
                <div class="empty-state">
                    <?php echo icone('lista', 48); ?>
                    <h3>Sem registos ainda</h3>
                    <p>Comece por registar as horas de hoje!</p>
                    <a href="registar_horas.php" class="btn btn-primary"> Registar Horas</a>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table id="tabelaHoras">
                        <thead>
                            <tr>
                                <th>Data</th>
                                <th>Dia</th>
                                <th>Entrada</th>
                                <th>Saída</th>
                                <th>Pausa</th>
                                <th>Horas</th>
                                <th>Estado</th>
                                <th>Observações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($registos as $r): ?>
                            <tr data-estado="<?php echo $r['validado'] ? 'validado' : 'pendente'; ?>">
                                <td><strong><?php echo date('d/m/Y', strtotime($r['data_registo'])); ?></strong></td>
                                <td style="color:#7f8c8d;"><?php
                                    $dias = ['Domingo','Segunda','Terça','Quarta','Quinta','Sexta','Sábado'];
                                    echo $dias[date('w', strtotime($r['data_registo']))];
                                ?></td>
                                <td><?php echo date('H:i', strtotime($r['hora_entrada'])); ?></td>
                                <td><?php echo date('H:i', strtotime($r['hora_saida'])); ?></td>
                                <td><?php echo $r['minutos_pausa'] ?? 30; ?>min</td>
                                <td><strong style="color:#2c3e50;"><?php echo horas_para_texto($r['horas_trabalhadas']); ?></strong></td>
                                <td>
                                    <?php if ($r['validado']): ?>
                                        <span class="badge badge-success">Validado</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning"> Pendente</span>
                                    <?php endif; ?>
                                </td>
                                <td style="color:#7f8c8d; font-size:13px; max-width:200px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                    <?php echo htmlspecialchars($r['observacoes'] ?? '-'); ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    <?php endif; ?>
</main>

<script>
function filtrar(tipo, btn) {
    document.querySelectorAll('.filtro-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    document.querySelectorAll('#tabelaHoras tbody tr').forEach(row => {
        if (tipo === 'todos') {
            row.style.display = '';
        } else {
            row.style.display = row.dataset.estado === tipo ? '' : 'none';
        }
    });
}
</script>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
