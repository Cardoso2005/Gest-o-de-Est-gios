<?php
// ============================================================
//  PROFESSOR / PROPOSTAS DAS EMPRESAS
//  O professor vê aqui um feed com todas as propostas abertas
//  de todas as empresas. Pode enviar uma proposta a um aluno seu.
// ============================================================

require_once '../verificar_auth.php';
verificar_permissao('professor');

$user           = obter_usuario_atual();
$nome           = $user['nome'];
$email          = $user['email'];
$id_utilizador  = $user['id'];
$pagina_ativa   = 'propostas';

// Saudação consistente
$hora_atual    = (int) date('H');
$saudacao      = $hora_atual < 12 ? 'Bom dia' : ($hora_atual < 19 ? 'Boa tarde' : 'Boa noite');
$data_hoje     = date('d \d\e F \d\e Y');
$primeiro_nome = explode(' ', $nome)[0];

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset('utf8mb4');

$mensagem      = '';
$tipo_mensagem = '';

// Obter id_professor
$stmt = $conn->prepare("SELECT id_professor FROM professores WHERE id_utilizador = ?");
$stmt->bind_param('i', $id_utilizador);
$stmt->execute();
$prof = $stmt->get_result()->fetch_assoc();
$stmt->close();
$id_professor = $prof['id_professor'] ?? null;

// Contadores para a sidebar (necessários para o include da sidebar)
$pendentes_horas      = 0;
$pendentes_relatorios = 0;

if ($id_professor) {
    $stmt = $conn->prepare("SELECT COUNT(*) as t FROM registos_horas rh INNER JOIN estagios e ON rh.id_estagio = e.id_estagio WHERE e.id_professor_orientador = ? AND rh.validado = 0");
    $stmt->bind_param('i', $id_professor);
    $stmt->execute();
    $pendentes_horas = $stmt->get_result()->fetch_assoc()['t'];
    $stmt->close();

    $stmt = $conn->prepare("SELECT COUNT(*) as t FROM relatorios_semanais r INNER JOIN estagios e ON r.id_estagio = e.id_estagio WHERE e.id_professor_orientador = ? AND r.estado = 'submetido'");
    $stmt->bind_param('i', $id_professor);
    $stmt->execute();
    $pendentes_relatorios = $stmt->get_result()->fetch_assoc()['t'];
    $stmt->close();
}

// ── ATRIBUIR PROPOSTA A UM ALUNO ────────────────────────────
// Quando o professor escolhe uma proposta e seleciona um aluno
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'atribuir') {

    $id_proposta = intval($_POST['id_proposta'] ?? 0);
    $id_aluno    = intval($_POST['id_aluno']    ?? 0);

    if (!$id_proposta || !$id_aluno || !$id_professor) {
        $mensagem      = 'Dados inválidos. Seleciona um aluno.';
        $tipo_mensagem = 'warning';
    } else {

        // Busca os dados da proposta para criar o estágio
        $stmt = $conn->prepare("SELECT * FROM propostas_estagio WHERE id_proposta = ? AND estado = 'aberta' AND vagas_disponiveis > 0");
        $stmt->bind_param('i', $id_proposta);
        $stmt->execute();
        $proposta = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$proposta) {
            $mensagem      = 'Esta proposta já não está disponível (pode ter sido fechada ou não ter vagas).';
            $tipo_mensagem = 'danger';

        } else {
            // Verifica se o aluno já tem uma atribuição pendente ou estágio ativo desta proposta
            $stmt = $conn->prepare("SELECT id_estagio FROM estagios WHERE id_aluno = ? AND id_proposta = ? AND estado NOT IN ('recusado','cancelado')");
            $stmt->bind_param('ii', $id_aluno, $id_proposta);
            $stmt->execute();
            $ja_atribuido = $stmt->get_result()->num_rows > 0;
            $stmt->close();

            if ($ja_atribuido) {
                $mensagem      = 'Este aluno já recebeu esta proposta anteriormente.';
                $tipo_mensagem = 'warning';
            } else {
                // Cria o estágio com estado 'atribuido' (aguarda resposta do aluno)
                $stmt = $conn->prepare("
                    INSERT INTO estagios
                        (id_aluno, id_empresa, id_professor_orientador, id_proposta,
                         data_inicio, data_fim, horas_totais_previstas, descricao_funcoes, estado)
                    VALUES
                        (?, ?, ?, ?, ?, ?, ?, ?, 'atribuido')
                ");
                $stmt->bind_param(
                    'iiiiissis',
                    $id_aluno,
                    $proposta['id_empresa'],
                    $id_professor,
                    $id_proposta,
                    $proposta['data_inicio_prevista'],
                    $proposta['data_fim_prevista'],
                    $proposta['horas_previstas'],
                    $proposta['descricao']
                );

                if ($stmt->execute()) {
                    // Diminui uma vaga disponível na proposta
                    $upd = $conn->prepare("UPDATE propostas_estagio SET vagas_disponiveis = vagas_disponiveis - 1 WHERE id_proposta = ?");
                    $upd->bind_param('i', $id_proposta);
                    $upd->execute();
                    $upd->close();

                    // Cria notificação para o aluno
                    $id_aluno_utilizador = null;
                    $al = $conn->prepare("SELECT id_utilizador FROM alunos WHERE id_aluno = ?");
                    $al->bind_param('i', $id_aluno);
                    $al->execute();
                    $al_row = $al->get_result()->fetch_assoc();
                    $al->close();

                    if ($al_row) {
                        $titulo_notif   = ' Nova proposta de estágio';
                        $msg_notif      = "O professor {$nome} enviou-te uma proposta de estágio: \"{$proposta['titulo']}\". Acede a Propostas para aceitar ou recusar.";
                        $id_util_aluno  = $al_row['id_utilizador'];
                        $notif = $conn->prepare("INSERT INTO notificacoes (id_utilizador, titulo, mensagem) VALUES (?, ?, ?)");
                        $notif->bind_param('iss', $id_util_aluno, $titulo_notif, $msg_notif);
                        $notif->execute();
                        $notif->close();
                    }

                    $mensagem      = 'Proposta enviada ao aluno! Ele receberá uma notificação para aceitar ou recusar.';
                    $tipo_mensagem = 'success';
                } else {
                    $mensagem      = 'Erro ao enviar a proposta. Tenta novamente.';
                    $tipo_mensagem = 'danger';
                }
                $stmt->close();
            }
        }
    }
}

// ── BUSCAR PROPOSTAS ABERTAS (o feed) ───────────────────────
$filtro_area = trim($_GET['area'] ?? '');

$query_feed = "
    SELECT
        p.*,
        emp.nome_empresa,
        emp.localidade,
        emp.nome_responsavel,
        emp.area_atividade AS area_empresa
    FROM propostas_estagio p
    INNER JOIN empresas emp ON p.id_empresa = emp.id_empresa
    WHERE p.estado = 'aberta' AND p.vagas_disponiveis > 0
";

if ($filtro_area) {
    $area_safe = $conn->real_escape_string($filtro_area);
    $query_feed .= " AND p.area LIKE '%{$area_safe}%'";
}

$query_feed .= " ORDER BY p.criado_em DESC";

$propostas = [];
$resultado = $conn->query($query_feed);
if ($resultado) {
    while ($row = $resultado->fetch_assoc()) $propostas[] = $row;
}

// ── BUSCAR OS ALUNOS DESTE PROFESSOR (para o formulário de atribuição) ──
// São os alunos que este professor orienta (ou que ainda não têm estágio ativo)
$meus_alunos = [];
if ($id_professor) {
    // Busca todos os alunos da escola — o professor pode enviar para qualquer aluno sem estágio ativo
    $resultado_alunos = $conn->query("
        SELECT a.id_aluno, u.nome_completo, a.numero_aluno
        FROM alunos a
        INNER JOIN utilizadores u ON a.id_utilizador = u.id_utilizador
        WHERE u.ativo = 1
        ORDER BY u.nome_completo ASC
    ");
    if ($resultado_alunos) {
        while ($row = $resultado_alunos->fetch_assoc()) $meus_alunos[] = $row;
    }
}

// Áreas únicas para o filtro
$areas = [];
$res_areas = $conn->query("SELECT DISTINCT area FROM propostas_estagio WHERE estado = 'aberta' AND area IS NOT NULL AND area != '' ORDER BY area");
if ($res_areas) {
    while ($row = $res_areas->fetch_assoc()) $areas[] = $row['area'];
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Propostas de Estágio - Professor</title>
<link rel="stylesheet" href="../css/estilo.css">
<style>
    /* Cores do professor: verde */
    .sidebar            { background-color: #1a2e1a; }
    .sidebar-header     { background-color: #243824; }
    .menu-item:hover    { background-color: rgba(39,174,96,0.1); border-left-color: #27ae60; }
    .menu-item.active   { background-color: rgba(39,174,96,0.15); border-left-color: #27ae60; }

    /* Banner */
    .welcome-banner {
        background: linear-gradient(135deg, #1a2e1a 0%, #27ae60 100%);
        color: white; border-radius: 12px; padding: 30px;
        margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center;
    }
    .welcome-banner h2 { font-size: 24px; margin-bottom: 8px; }
    .welcome-banner p  { opacity: .85; font-size: 14px; }
    .welcome-icon      { font-size: 72px; opacity: .25; }

    /* Filtros */
    .filtros            { display: flex; gap: 8px; margin-bottom: 25px; flex-wrap: wrap; align-items: center; }
    .filtro-btn         { padding: 7px 16px; border-radius: 20px; text-decoration: none; font-size: 13px; font-weight: 600; border: 2px solid #e0e0e0; color: #666; transition: all .2s; }
    .filtro-btn.ativo   { background: #27ae60; color: white; border-color: #27ae60; }
    .filtro-btn:hover   { border-color: #27ae60; color: #27ae60; }

    /* Card de proposta (estilo "post" / feed) */
    .proposta-card {
        background: white; border-radius: 14px; padding: 24px 28px;
        box-shadow: 0 2px 10px rgba(0,0,0,.07); margin-bottom: 20px;
        border: 1px solid #f0f0f0; transition: box-shadow .2s, transform .2s;
    }
    .proposta-card:hover { box-shadow: 0 6px 20px rgba(0,0,0,.1); transform: translateY(-2px); }

    .card-empresa       { display: flex; align-items: center; gap: 12px; margin-bottom: 15px; }
    .card-empresa-icon  { width: 42px; height: 42px; background: linear-gradient(135deg, #b45309, #d97706); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
    .card-empresa-nome  { font-weight: 700; color: #2c3e50; font-size: 15px; }
    .card-empresa-local { font-size: 12px; color: #7f8c8d; }

    .card-titulo        { font-size: 19px; font-weight: 700; color: #1a1a2e; margin-bottom: 6px; }
    .card-area          { display: inline-block; background: #e8f8f0; color: #27ae60; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; margin-bottom: 12px; }
    .card-desc          { font-size: 14px; color: #555; line-height: 1.7; margin-bottom: 15px; }
    .card-requisitos    { background: #f8f9fa; border-radius: 8px; padding: 10px 14px; font-size: 13px; color: #7f8c8d; margin-bottom: 15px; }
    .card-requisitos strong { color: #2c3e50; }

    .card-meta          { display: flex; gap: 16px; font-size: 13px; color: #7f8c8d; flex-wrap: wrap; padding-bottom: 15px; border-bottom: 1px solid #f0f0f0; margin-bottom: 15px; }
    .card-meta span     { display: flex; align-items: center; gap: 5px; }

    /* Formulário de atribuição (aparece ao clicar no botão) */
    .atribuir-form      { display: none; background: #f0faf5; border: 2px solid #27ae60; border-radius: 10px; padding: 15px 18px; margin-top: 10px; }
    .atribuir-form.aberto { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
    .atribuir-form select { flex: 1; min-width: 200px; padding: 8px 12px; border: 1.5px solid #27ae60; border-radius: 8px; font-size: 14px; font-family: inherit; }
    .atribuir-form select:focus { outline: none; box-shadow: 0 0 0 3px rgba(39,174,96,.15); }
</style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">

    <!-- BANNER -->
    <div class="welcome-banner">
        <div>
            <h2>Propostas das Empresas</h2>
            <p>Vê as vagas disponíveis e envia-as aos teus alunos. O aluno recebe uma notificação e decide se aceita.</p>
            <div style="display:flex; gap:20px; margin-top:15px; font-size:13px;">
                <span><?php echo $data_hoje; ?></span>
                <span><?php echo count($propostas); ?> proposta<?php echo count($propostas) != 1 ? 's' : ''; ?> disponível<?php echo count($propostas) != 1 ? 'is' : ''; ?></span>
            </div>
        </div>
        <?php echo icone('professor', 80); ?>
    </div>

    <!-- MENSAGEM DE FEEDBACK -->
    <?php if ($mensagem): ?>
    <div class="badge badge-<?php echo $tipo_mensagem; ?>" style="display:block; padding:12px 18px; font-size:14px; border-radius:8px; margin-bottom:20px;">
        <?php echo htmlspecialchars($mensagem); ?>
    </div>
    <?php endif; ?>

    <!-- FILTROS POR ÁREA -->
    <?php if (!empty($areas)): ?>
    <div class="filtros">
        <span style="font-size:13px; font-weight:600; color:#7f8c8d;">Filtrar por área:</span>
        <a href="propostas.php" class="filtro-btn <?php echo !$filtro_area ? 'ativo' : ''; ?>">Todas</a>
        <?php foreach ($areas as $area): ?>
            <a href="propostas.php?area=<?php echo urlencode($area); ?>" class="filtro-btn <?php echo $filtro_area === $area ? 'ativo' : ''; ?>">
                <?php echo htmlspecialchars($area); ?>
            </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- FEED DE PROPOSTAS -->
    <?php if (empty($propostas)): ?>
    <div class="content-section" style="text-align:center; padding:60px;">
        <div style="font-size:60px; margin-bottom:15px;"></div>
        <h3 style="color:#2c3e50; margin-bottom:8px;">Sem propostas disponíveis</h3>
        <p style="color:#7f8c8d;">De momento nenhuma empresa tem propostas abertas com vagas disponíveis.</p>
    </div>

    <?php else: ?>

    <?php foreach ($propostas as $p): ?>
    <div class="proposta-card">

        <!-- Nome da empresa (topo do card, como um post) -->
        <div class="card-empresa">
            <div class="card-empresa-icon"></div>
            <div>
                <div class="card-empresa-nome"><?php echo htmlspecialchars($p['nome_empresa']); ?></div>
                <div class="card-empresa-local">
                    <?php echo $p['localidade'] ? ' ' . htmlspecialchars($p['localidade']) . ' · ' : ''; ?>
                    Publicado em <?php echo date('d/m/Y', strtotime($p['criado_em'])); ?>
                </div>
            </div>
        </div>

        <!-- Título e área -->
        <div class="card-titulo"><?php echo htmlspecialchars($p['titulo']); ?></div>
        <?php if ($p['area']): ?>
            <span class="card-area"><?php echo htmlspecialchars($p['area']); ?></span>
        <?php endif; ?>

        <!-- Descrição -->
        <div class="card-desc"><?php echo nl2br(htmlspecialchars($p['descricao'])); ?></div>

        <!-- Requisitos -->
        <?php if ($p['requisitos']): ?>
        <div class="card-requisitos">
            <strong>Requisitos:</strong> <?php echo htmlspecialchars($p['requisitos']); ?>
        </div>
        <?php endif; ?>

        <!-- Metadados -->
        <div class="card-meta">
            <span> <?php echo $p['horas_previstas']; ?>h FCT</span>
            <?php if ($p['data_inicio_prevista']): ?>
                <span><?php echo date('d/m/Y', strtotime($p['data_inicio_prevista'])); ?> → <?php echo date('d/m/Y', strtotime($p['data_fim_prevista'])); ?></span>
            <?php endif; ?>
            <span> <?php echo $p['vagas_disponiveis']; ?> / <?php echo $p['vagas_total']; ?> vaga<?php echo $p['vagas_total'] != 1 ? 's' : ''; ?> disponív<?php echo $p['vagas_total'] != 1 ? 'eis' : 'el'; ?></span>
        </div>

        <!-- Botão de atribuir + formulário inline -->
        <div>
            <button
                onclick="document.getElementById('form-<?php echo $p['id_proposta']; ?>').classList.toggle('aberto')"
                class="btn btn-primary">
                 Enviar a um Aluno
            </button>

            <!-- Formulário de atribuição (aparece ao clicar no botão acima) -->
            <div class="atribuir-form" id="form-<?php echo $p['id_proposta']; ?>">
                <form method="POST" action="propostas.php" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; width:100%;">
                    <input type="hidden" name="acao"        value="atribuir">
                    <input type="hidden" name="id_proposta" value="<?php echo $p['id_proposta']; ?>">

                    <select name="id_aluno" required>
                        <option value="">— Seleciona o aluno —</option>
                        <?php foreach ($meus_alunos as $aluno): ?>
                            <option value="<?php echo $aluno['id_aluno']; ?>">
                                <?php echo htmlspecialchars($aluno['nome_completo']); ?> (<?php echo htmlspecialchars($aluno['numero_aluno']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit" class="btn btn-success" style="white-space:nowrap;">
                         Confirmar Envio
                    </button>
                    <button type="button" onclick="document.getElementById('form-<?php echo $p['id_proposta']; ?>').classList.remove('aberto')" class="btn btn-secondary">
                        Cancelar
                    </button>
                </form>
            </div>
        </div>

    </div>
    <?php endforeach; ?>

    <?php endif; ?>

</main>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
