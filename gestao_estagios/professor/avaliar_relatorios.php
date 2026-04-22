<?php
require_once '../verificar_auth.php';
verificar_permissao('professor');

$user = obter_usuario_atual();
$nome = $user['nome'];
$email = $user['email'];
$id_utilizador = $user['id'];
$pagina_ativa = 'avaliar_relatorios';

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

// Processar avaliação
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id_professor) {
    $id_relatorio = intval($_POST['id_relatorio'] ?? 0);
    $avaliacao = intval($_POST['avaliacao'] ?? 0);
    $feedback = trim($_POST['feedback'] ?? '');
    $estado = $_POST['estado_relatorio'] ?? 'aprovado'; // aprovado ou necessita_revisao

    if ($id_relatorio && $avaliacao >= 1 && $avaliacao <= 5) {
        $stmt = $conn->prepare("UPDATE relatorios_semanais SET avaliacao_professor = ?, feedback_professor = ?, estado = ?, avaliado_por = ?, data_avaliacao = NOW() WHERE id_relatorio = ?");
        $stmt->bind_param("issii", $avaliacao, $feedback, $estado, $id_professor, $id_relatorio);
        if ($stmt->execute()) {
            $mensagem = 'Relatório avaliado com sucesso!';
            $tipo_mensagem = 'success';

            // Criar notificação para o aluno
            // (obtemos o id_utilizador do aluno)
            $stmt2 = $conn->prepare("SELECT a.id_utilizador FROM relatorios_semanais r INNER JOIN estagios e ON r.id_estagio = e.id_estagio INNER JOIN alunos a ON e.id_aluno = a.id_aluno WHERE r.id_relatorio = ?");
            $stmt2->bind_param("i", $id_relatorio);
            $stmt2->execute();
            $aluno_user = $stmt2->get_result()->fetch_assoc();
            $stmt2->close();

            if ($aluno_user) {
                $titulo_notif = $estado === 'aprovado' ? 'Relatório aprovado ' : 'Relatório necessita revisão';
                $msg_notif = "O professor avaliou o seu relatório com $avaliacao/5 estrelas." . ($feedback ? " Feedback: $feedback" : '');
                $stmt3 = $conn->prepare("INSERT INTO notificacoes (id_utilizador, tipo_notificacao, titulo, mensagem) VALUES (?, 'relatorio_avaliado', ?, ?)");
                $stmt3->bind_param("iss", $aluno_user['id_utilizador'], $titulo_notif, $msg_notif);
                $stmt3->execute();
                $stmt3->close();
            }
        }
        $stmt->close();
    }
}

// Obter relatórios pendentes
$relatorios = [];
$pendentes_relatorios = 0;

if ($id_professor) {
    $sql = "SELECT r.*, u.nome_completo as nome_aluno, emp.nome_empresa, a.numero_aluno
            FROM relatorios_semanais r
            INNER JOIN estagios e ON r.id_estagio = e.id_estagio
            INNER JOIN alunos a ON e.id_aluno = a.id_aluno
            INNER JOIN utilizadores u ON a.id_utilizador = u.id_utilizador
            INNER JOIN empresas emp ON e.id_empresa = emp.id_empresa
            WHERE e.id_professor_orientador = ? AND r.estado = 'submetido'
            ORDER BY r.data_submissao ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_professor);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($r = $result->fetch_assoc()) $relatorios[] = $r;
    $stmt->close();
    $pendentes_relatorios = count($relatorios);
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avaliar Relatórios - Professor</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        .sidebar { background-color: #1a2e1a; }
        .sidebar-header { background-color: #243824; }
        .menu-item:hover { background-color: rgba(39,174,96,0.1); border-left-color: #27ae60; }
        .menu-item.active { background-color: rgba(39,174,96,0.15); border-left-color: #27ae60; }
        .relatorio-prof-card { border: 1px solid #ecf0f1; border-radius: 12px; margin-bottom: 25px; overflow: hidden; }
        .relatorio-prof-header { background: #f8f9fa; padding: 20px 25px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #ecf0f1; }
        .relatorio-prof-body { padding: 25px; }
        .relatorio-section { margin-bottom: 18px; }
        .relatorio-section-label { font-size: 11px; font-weight: 700; text-transform: uppercase; color: #95a5a6; margin-bottom: 6px; }
        .relatorio-section-text { font-size: 14px; color: #2c3e50; line-height: 1.7; background: #f8f9fa; padding: 12px; border-radius: 8px; }
        .avaliacao-form { background: linear-gradient(135deg, #f8f9fa, #ecf0f1); border-radius: 10px; padding: 20px; margin-top: 20px; border: 2px solid #ecf0f1; }
        .star-rating { display: flex; gap: 5px; margin: 10px 0; }
        .star-btn { font-size: 32px; cursor: pointer; color: #ddd; transition: color 0.1s; background: none; border: none; padding: 0; line-height: 1; }
        .star-btn:hover, .star-btn.selected { color: #f39c12; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">
    <div class="page-header">
        <h1> Avaliar Relatórios</h1>
        <p>Avalie os relatórios semanais submetidos pelos seus alunos</p>
        <div class="breadcrumb">
            <a href="dashboard.php">Início</a> › <span>Avaliar Relatórios</span>
        </div>
    </div>

    <?php if ($mensagem): ?>
        <div class="alert alert-<?php echo $tipo_mensagem; ?>">
            <span></span>
            <div><?php echo htmlspecialchars($mensagem); ?></div>
        </div>
    <?php endif; ?>

    <div class="stat-card orange" style="display:inline-flex; align-items:center; gap:15px; padding:20px 30px; margin-bottom:25px;">
        <span style="font-size:36px; font-weight:700; color:#2c3e50;"><?php echo $pendentes_relatorios; ?></span>
        <span style="color:#7f8c8d; font-size:14px;">relatório(s) aguardam avaliação</span>
    </div>

    <?php if (empty($relatorios)): ?>
        <div class="content-section">
            <div class="empty-state">
                <?php echo icone('lista', 48); ?>
                <h3>Sem relatórios para avaliar</h3>
                <p>Todos os relatórios submetidos já foram avaliados.</p>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($relatorios as $r): ?>
        <div class="relatorio-prof-card">
            <div class="relatorio-prof-header">
                <div>
                    <div style="font-weight:700; color:#2c3e50; font-size:16px;"><?php echo htmlspecialchars($r['nome_aluno']); ?> — Semana <?php echo $r['numero_semana']; ?></div>
                    <div style="font-size:13px; color:#7f8c8d; margin-top:3px;">
                        <?php echo htmlspecialchars($r['nome_empresa']); ?> &nbsp;·&nbsp;
                        <?php echo date('d/m/Y', strtotime($r['data_inicio_semana'])); ?> – <?php echo date('d/m/Y', strtotime($r['data_fim_semana'])); ?>
                        <?php if ($r['horas_totais_semana']): ?>
                            &nbsp;·&nbsp;  <?php echo horas_para_texto($r['horas_totais_semana']); ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div style="font-size:13px; color:#95a5a6;">
                    Submetido em <?php echo $r['data_submissao'] ? date('d/m/Y H:i', strtotime($r['data_submissao'])) : '-'; ?>
                </div>
            </div>
            <div class="relatorio-prof-body">

                <!-- Período da ficha (campo 1 do cabeçalho da ficha em papel) -->
                <div class="relatorio-section">
                    <div class="relatorio-section-label">Período</div>
                    <div class="relatorio-section-text">
                        <?php echo date('d/m/Y', strtotime($r['data_inicio_semana'])); ?>
                        a <?php echo date('d/m/Y', strtotime($r['data_fim_semana'])); ?>
                    </div>
                </div>

                <!-- Coluna 1 da ficha: Objetivos do Perfil de Desempenho -->
                <?php if (!empty($r['objetivos_perfil'])): ?>
                <div class="relatorio-section">
                    <div class="relatorio-section-label">Objetivos do Perfil de Desempenho</div>
                    <div class="relatorio-section-text"><?php echo nl2br(htmlspecialchars($r['objetivos_perfil'])); ?></div>
                </div>
                <?php endif; ?>

                <!-- Coluna 2 da ficha: Atividades Realizadas -->
                <div class="relatorio-section">
                    <div class="relatorio-section-label">Atividades Realizadas</div>
                    <div class="relatorio-section-text"><?php echo nl2br(htmlspecialchars($r['resumo_atividades'])); ?></div>
                </div>

                <!-- FORMULÁRIO DE AVALIAÇÃO DA FICHA -->
                <div class="avaliacao-form">
                    <h3 style="font-size:16px; color:#2c3e50; margin-bottom:15px;">Avaliar Ficha de Atividades</h3>

                    <?php if (!empty($r['autoavaliacao_nota'])): ?>
                    <!-- Autoavaliação submetida pelo aluno (coluna 3 da ficha em papel) -->
                    <div style="background:#eff6ff; border-radius:8px; padding:12px 16px; margin-bottom:15px; border-left:4px solid #3b82f6; font-size:14px; color:#1e40af;">
                        <strong>Autoavaliação do aluno:</strong>
                        <?php echo (int)$r['autoavaliacao_nota']; ?>/20
                    </div>
                    <?php endif; ?>

                    <form method="POST" id="form-aval-<?php echo $r['id_relatorio']; ?>">
                        <input type="hidden" name="id_relatorio" value="<?php echo $r['id_relatorio']; ?>">
                        <input type="hidden" name="avaliacao" id="nota-<?php echo $r['id_relatorio']; ?>" value="">

                        <div style="margin-bottom:15px;">
                            <label style="font-size:14px; font-weight:600; color:#2c3e50; display:block; margin-bottom:8px;">
                                Classificação (1–5)
                                <span style="color:#e74c3c;">*</span>
                                <span style="font-weight:400; color:#7f8c8d; font-size:13px; margin-left:6px;">— registo interno do professor</span>
                            </label>
                            <div class="star-rating" id="stars-<?php echo $r['id_relatorio']; ?>">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                <button type="button" class="star-btn" data-val="<?php echo $i; ?>"
                                        onclick="setStars(<?php echo $r['id_relatorio']; ?>, <?php echo $i; ?>)">★</button>
                                <?php endfor; ?>
                            </div>
                            <div style="font-size:12px; color:#7f8c8d;" id="nota-label-<?php echo $r['id_relatorio']; ?>">
                                Clique nas estrelas para avaliar
                            </div>
                        </div>

                        <div style="margin-bottom:15px;">
                            <label style="font-size:14px; font-weight:600; color:#2c3e50; display:block; margin-bottom:8px;">
                                Feedback para o aluno <span style="font-weight:400; color:#7f8c8d;">(opcional)</span>
                            </label>
                            <textarea name="feedback"
                                      placeholder="Escreva o seu feedback sobre as atividades realizadas..."
                                      style="width:100%; padding:12px; border:2px solid #ecf0f1; border-radius:8px; font-family:inherit; font-size:14px; min-height:100px; resize:vertical;"
                                      onfocus="this.style.borderColor='#27ae60'"
                                      onblur="this.style.borderColor='#ecf0f1'"></textarea>
                        </div>

                        <div style="display:flex; gap:12px;">
                            <button type="submit" name="estado_relatorio" value="aprovado"
                                    class="btn" style="background:#27ae60; color:white;"
                                    onclick="return verificarNota(<?php echo $r['id_relatorio']; ?>)">
                                Aprovar Ficha
                            </button>
                            <button type="submit" name="estado_relatorio" value="necessita_revisao"
                                    class="btn btn-secondary"
                                    onclick="return verificarNota(<?php echo $r['id_relatorio']; ?>)">
                                Necessita Revisão
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</main>

<script>
const notaLabels = ['', '1 - Insuficiente', '2 - Suficiente', '3 - Bom', '4 - Muito Bom', '5 - Excelente'];

function setStars(id, val) {
    document.getElementById('nota-' + id).value = val;
    document.getElementById('nota-label-' + id).textContent = notaLabels[val];
    const stars = document.querySelectorAll('#stars-' + id + ' .star-btn');
    stars.forEach((s, i) => {
        s.style.color = i < val ? '#f39c12' : '#ddd';
    });
}

function verificarNota(id) {
    const nota = document.getElementById('nota-' + id).value;
    if (!nota) {
        alert('Por favor, selecione uma classificação (estrelas) antes de avaliar.');
        return false;
    }
    return true;
}
</script>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
