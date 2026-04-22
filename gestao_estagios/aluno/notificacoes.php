<?php
require_once '../verificar_auth.php';
verificar_permissao('aluno');

$user = obter_usuario_atual();
$nome = $user['nome'];
$email = $user['email'];
$id_utilizador = $user['id'];
$pagina_ativa = 'notificacoes';

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");

// Marcar como lida
if (isset($_GET['marcar_lida'])) {
    $id_notif = intval($_GET['marcar_lida']);
    $stmt = $conn->prepare("UPDATE notificacoes SET lida = 1, data_leitura = NOW() WHERE id_notificacao = ? AND id_utilizador = ?");
    $stmt->bind_param("ii", $id_notif, $id_utilizador);
    $stmt->execute();
    $stmt->close();
}

// Marcar todas como lidas
if (isset($_GET['marcar_todas'])) {
    $stmt = $conn->prepare("UPDATE notificacoes SET lida = 1, data_leitura = NOW() WHERE id_utilizador = ?");
    $stmt->bind_param("i", $id_utilizador);
    $stmt->execute();
    $stmt->close();
}

// Obter notificações
$stmt = $conn->prepare("SELECT * FROM notificacoes WHERE id_utilizador = ? ORDER BY data_criacao DESC LIMIT 50");
$stmt->bind_param("i", $id_utilizador);
$stmt->execute();
$result = $stmt->get_result();
$notificacoes = [];
while ($r = $result->fetch_assoc()) $notificacoes[] = $r;
$stmt->close();

$nao_lidas = count(array_filter($notificacoes, fn($n) => !$n['lida']));

$conn->close();

$tipo_icons = [
    'relatorio_avaliado' => '',
    'horas_validadas' => '',
    'mensagem_professor' => '',
    'alerta_horas' => '',
    'prazo' => '',
    'sistema' => '',
];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notificações - Gestão FCT</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        .notif-item {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            padding: 18px 20px;
            border-bottom: 1px solid #f0f0f0;
            transition: background 0.2s;
        }
        .notif-item:last-child { border-bottom: none; }
        .notif-item.nao-lida { background: #f0f7ff; }
        .notif-item:hover { background: #f8f9fa; }
        .notif-icon {
            width: 44px; height: 44px;
            border-radius: 50%;
            background: #ecf0f1;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }
        .notif-item.nao-lida .notif-icon { background: #cce5ff; }
        .notif-content { flex: 1; }
        .notif-titulo { font-size: 14px; font-weight: 600; color: #2c3e50; margin-bottom: 4px; }
        .notif-mensagem { font-size: 13px; color: #7f8c8d; line-height: 1.5; margin-bottom: 6px; }
        .notif-data { font-size: 11px; color: #95a5a6; }
        .notif-dot { width: 8px; height: 8px; border-radius: 50%; background: #3498db; flex-shrink: 0; margin-top: 6px; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">
    <div class="page-header">
        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
            <div>
                <h1> Notificações</h1>
                <p>Acompanhe todas as atualizações sobre o seu estágio</p>
                <div class="breadcrumb">
                    <a href="dashboard.php">Início</a> › <span>Notificações</span>
                </div>
            </div>
            <?php if ($nao_lidas > 0): ?>
            <a href="?marcar_todas=1" class="btn btn-secondary btn-sm"> Marcar todas como lidas</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- ESTATÍSTICAS -->
    <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px,1fr)); margin-bottom:25px;">
        <div class="stat-card">
            <div class="stat-header"><span class="stat-title">Total</span><div class="stat-icon"><?php echo icone('aluno', 22); ?></div></div>
            <div class="stat-value"><?php echo count($notificacoes); ?></div>
            <div class="stat-label">notificações</div>
        </div>
        <div class="stat-card <?php echo $nao_lidas > 0 ? 'orange' : 'green'; ?>">
            <div class="stat-header"><span class="stat-title">Não Lidas</span></div>
            <div class="stat-value"><?php echo $nao_lidas; ?></div>
            <div class="stat-label">por ler</div>
        </div>
    </div>

    <!-- LISTA DE NOTIFICAÇÕES -->
    <div class="content-section" style="padding: 0;">
        <div style="padding: 20px 25px; border-bottom: 2px solid #ecf0f1;">
            <h2 style="font-size:18px; color:#2c3e50;">Todas as Notificações</h2>
        </div>

        <?php if (empty($notificacoes)): ?>
            <div class="empty-state" style="padding: 50px;">
                <?php echo icone('lista', 48); ?>
                <h3>Sem notificações</h3>
                <p>Quando o professor avaliar os seus relatórios ou validar horas, será notificado aqui.</p>
            </div>
        <?php else: ?>
            <?php foreach ($notificacoes as $n): ?>
            <div class="notif-item <?php echo !$n['lida'] ? 'nao-lida' : ''; ?>">
                <div class="notif-icon">
                    <?php echo $tipo_icons[$n['tipo_notificacao']] ?? ''; ?>
                </div>
                <div class="notif-content">
                    <div class="notif-titulo"><?php echo htmlspecialchars($n['titulo']); ?></div>
                    <div class="notif-mensagem"><?php echo htmlspecialchars($n['mensagem']); ?></div>
                    <div class="notif-data">
                        <?php
                        $diff = time() - strtotime($n['data_criacao']);
                        if ($diff < 60) echo 'Agora mesmo';
                        elseif ($diff < 3600) echo floor($diff/60) . ' minutos atrás';
                        elseif ($diff < 86400) echo floor($diff/3600) . ' horas atrás';
                        else echo date('d/m/Y H:i', strtotime($n['data_criacao']));
                        ?>
                        <?php if ($n['lida']): ?>
                            &nbsp;·&nbsp; <span style="color:#27ae60;">Lida</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if (!$n['lida']): ?>
                <div style="display:flex; flex-direction:column; align-items:center; gap:8px;">
                    <div class="notif-dot"></div>
                    <a href="?marcar_lida=<?php echo $n['id_notificacao']; ?>" style="font-size:11px; color:#3498db; text-decoration:none; white-space:nowrap;">Marcar lida</a>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
