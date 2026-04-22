<?php
require_once '../verificar_auth.php';
verificar_permissao('aluno');

$user = obter_usuario_atual();
$nome = $user['nome'];
$email = $user['email'];
$id_utilizador = $user['id'];
$pagina_ativa = 'estagio';

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");

// Obter id_aluno
$stmt = $conn->prepare("SELECT id_aluno FROM alunos WHERE id_utilizador = ?");
$stmt->bind_param("i", $id_utilizador);
$stmt->execute();
$aluno = $stmt->get_result()->fetch_assoc();
$stmt->close();
$id_aluno = $aluno['id_aluno'] ?? null;

$estagio = null;
$empresa = null;
$professor = null;
$horas_realizadas = 0;

if ($id_aluno) {
    $sql = "SELECT e.*, emp.nome_empresa, emp.morada, emp.localidade, emp.telefone,
                   emp.email_contacto, emp.nome_responsavel, emp.area_atividade,
                   u.nome_completo AS nome_professor, u.email AS email_professor,
                   pr.telemovel AS tel_professor
            FROM estagios e
            INNER JOIN empresas emp ON e.id_empresa = emp.id_empresa
            INNER JOIN professores pr ON e.id_professor_orientador = pr.id_professor
            INNER JOIN utilizadores u ON pr.id_utilizador = u.id_utilizador
            WHERE e.id_aluno = ?
            ORDER BY e.data_inicio DESC
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_aluno);
    $stmt->execute();
    $estagio = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($estagio) {
        $stmt = $conn->prepare("SELECT COALESCE(SUM(horas_trabalhadas),0) as total FROM registos_horas WHERE id_estagio = ?");
        $stmt->bind_param("i", $estagio['id_estagio']);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $horas_realizadas = floatval($row['total']);
        $stmt->close();
    }
}

$conn->close();

$percentagem = $estagio ? min(100, round(($horas_realizadas / $estagio['horas_totais_previstas']) * 100, 1)) : 0;

$estado_label = [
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
    <title>Meu Estágio - Gestão FCT</title>
    <link rel="stylesheet" href="../css/estilo.css">
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">
    <div class="page-header">
        <h1> Meu Estágio</h1>
        <p>Informações detalhadas sobre o seu estágio FCT</p>
        <div class="breadcrumb">
            <a href="dashboard.php">Início</a> › <span>Meu Estágio</span>
        </div>
    </div>

    <?php if (!$estagio): ?>
        <div class="content-section">
            <div class="empty-state">
                <?php echo icone('lista', 48); ?>
                <h3>Sem estágio registado</h3>
                <p>Ainda não tem nenhum estágio associado à sua conta.<br>Contacte o seu coordenador de curso.</p>
            </div>
        </div>
    <?php else: ?>

        <!-- PROGRESSO -->
        <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px,1fr));">
            <div class="stat-card">
                <div class="stat-header">
                    <span class="stat-title">Horas Realizadas</span>
                    <div class="stat-icon"><?php echo icone('horas', 22); ?></div>
                </div>
                <div class="stat-value"><?php echo horas_para_texto($horas_realizadas); ?></div>
                <div class="stat-label">de <?php echo $estagio['horas_totais_previstas']; ?>h totais</div>
                <div class="stat-progress">
                    <div class="progress-bar">
                        <div class="progress-fill <?php echo $percentagem >= 100 ? 'green' : ''; ?>" style="width:<?php echo $percentagem; ?>%"></div>
                    </div>
                    <div class="progress-text"><?php echo $percentagem; ?>% concluído</div>
                </div>
            </div>

            <div class="stat-card green">
                <div class="stat-header">
                    <span class="stat-title">Horas em Falta</span>
                    <div class="stat-icon"><?php echo icone('grafico', 22); ?></div>
                </div>
                <div class="stat-value"><?php echo horas_para_texto(max(0, $estagio['horas_totais_previstas'] - $horas_realizadas)); ?></div>
                <div class="stat-label">para concluir o estágio</div>
            </div>

            <div class="stat-card orange">
                <div class="stat-header">
                    <span class="stat-title">Duração</span>
                    <div class="stat-icon"><?php echo icone('grafico', 22); ?></div>
                </div>
                <?php
                $inicio = new DateTime($estagio['data_inicio']);
                $fim = new DateTime($estagio['data_fim']);
                $dias_totais = $inicio->diff($fim)->days;
                $hoje = new DateTime();
                $dias_decorridos = $hoje > $inicio ? min($dias_totais, $inicio->diff($hoje)->days) : 0;
                ?>
                <div class="stat-value"><?php echo $dias_totais; ?></div>
                <div class="stat-label">dias totais (<?php echo $dias_decorridos; ?> decorridos)</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <span class="stat-title">Estado</span>
                    <div class="stat-icon"><?php echo icone('grafico', 22); ?></div>
                </div>
                <div style="margin-top:10px;">
                    <span class="badge <?php echo $estado_label[$estagio['estado']]['badge']; ?>" style="font-size:14px; padding:8px 15px;">
                        <?php echo $estado_label[$estagio['estado']]['texto']; ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- INFORMAÇÕES DA EMPRESA -->
        <div class="content-section">
            <h2 class="section-title"> Informações da Empresa</h2>
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div>
                    <table>
                        <tr>
                            <td style="font-weight:600; width:40%; color:#7f8c8d;">Empresa</td>
                            <td><?php echo htmlspecialchars($estagio['nome_empresa']); ?></td>
                        </tr>
                        <tr>
                            <td style="font-weight:600; color:#7f8c8d;">Área</td>
                            <td><?php echo htmlspecialchars($estagio['area_atividade'] ?? '-'); ?></td>
                        </tr>
                        <tr>
                            <td style="font-weight:600; color:#7f8c8d;">Localidade</td>
                            <td><?php echo htmlspecialchars($estagio['localidade'] ?? '-'); ?></td>
                        </tr>
                        <tr>
                            <td style="font-weight:600; color:#7f8c8d;">Morada</td>
                            <td><?php echo htmlspecialchars($estagio['morada'] ?? '-'); ?></td>
                        </tr>
                    </table>
                </div>
                <div>
                    <table>
                        <tr>
                            <td style="font-weight:600; width:40%; color:#7f8c8d;">Responsável</td>
                            <td><?php echo htmlspecialchars($estagio['nome_responsavel'] ?? '-'); ?></td>
                        </tr>
                        <tr>
                            <td style="font-weight:600; color:#7f8c8d;">Telefone</td>
                            <td><?php echo htmlspecialchars($estagio['telefone'] ?? '-'); ?></td>
                        </tr>
                        <tr>
                            <td style="font-weight:600; color:#7f8c8d;">Email</td>
                            <td><?php echo htmlspecialchars($estagio['email_contacto'] ?? '-'); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- INFORMAÇÕES DO ESTÁGIO -->
        <div class="content-section">
            <h2 class="section-title">Detalhes do Estágio</h2>
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div>
                    <table>
                        <tr>
                            <td style="font-weight:600; width:45%; color:#7f8c8d;">Data de Início</td>
                            <td><?php echo date('d/m/Y', strtotime($estagio['data_inicio'])); ?></td>
                        </tr>
                        <tr>
                            <td style="font-weight:600; color:#7f8c8d;">Data de Fim</td>
                            <td><?php echo date('d/m/Y', strtotime($estagio['data_fim'])); ?></td>
                        </tr>
                        <tr>
                            <td style="font-weight:600; color:#7f8c8d;">Horas Previstas</td>
                            <td><?php echo $estagio['horas_totais_previstas']; ?>h</td>
                        </tr>
                        <tr>
                            <td style="font-weight:600; color:#7f8c8d;">Pausa Diária</td>
                            <td><?php echo $estagio['minutos_pausa'] ?? 30; ?> minutos</td>
                        </tr>
                    </table>
                </div>
                <div>
                    <table>
                        <tr>
                            <td style="font-weight:600; width:45%; color:#7f8c8d;">Professor Orientador</td>
                            <td><?php echo htmlspecialchars($estagio['nome_professor']); ?></td>
                        </tr>
                        <tr>
                            <td style="font-weight:600; color:#7f8c8d;">Email Professor</td>
                            <td><?php echo htmlspecialchars($estagio['email_professor']); ?></td>
                        </tr>
                        <tr>
                            <td style="font-weight:600; color:#7f8c8d;">Telemovel Professor</td>
                            <td><?php echo htmlspecialchars($estagio['tel_professor'] ?? '-'); ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <?php if ($estagio['descricao_funcoes']): ?>
            <div style="margin-top:20px; padding:15px; background:#f8f9fa; border-radius:8px; border-left:4px solid #3498db;">
                <strong style="font-size:13px; color:#7f8c8d; text-transform:uppercase;">Funções a Desempenhar</strong>
                <p style="margin-top:8px; font-size:14px; color:#2c3e50; line-height:1.6;"><?php echo nl2br(htmlspecialchars($estagio['descricao_funcoes'])); ?></p>
            </div>
            <?php endif; ?>

            <?php if ($estagio['observacoes']): ?>
            <div style="margin-top:15px; padding:15px; background:#fff3cd; border-radius:8px; border-left:4px solid #ffc107;">
                <strong style="font-size:13px; color:#856404; text-transform:uppercase;">Observações</strong>
                <p style="margin-top:8px; font-size:14px; line-height:1.6;"><?php echo nl2br(htmlspecialchars($estagio['observacoes'])); ?></p>
            </div>
            <?php endif; ?>
        </div>

        <!-- AÇÕES RÁPIDAS -->
        <div class="content-section">
            <h2 class="section-title"> Ações Rápidas</h2>
            <div style="display:flex; gap:15px; flex-wrap:wrap;">
                <a href="registar_horas.php" class="btn btn-primary"> Registar Horas Hoje</a>
                <a href="ver_horas.php" class="btn btn-secondary"> Ver Todas as Horas</a>
                <a href="tarefas.php" class="btn btn-secondary"> Gerir Tarefas</a>
                <a href="relatorios.php" class="btn btn-secondary"> Relatórios Semanais</a>
            </div>
        </div>

    <?php endif; ?>
</main>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
