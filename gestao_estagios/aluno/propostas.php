<?php
// ============================================================
//  ALUNO / PROPOSTAS RECEBIDAS
//  O aluno vê aqui as propostas que o professor lhe enviou.
//  Pode aceitar (começa o estágio) ou recusar.
// ============================================================

require_once '../verificar_auth.php';
verificar_permissao('aluno');

$user          = obter_usuario_atual();
$nome          = $user['nome'];
$email         = $user['email'];
$id_utilizador = $user['id'];
$pagina_ativa  = 'propostas';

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

// Obter id_aluno
$stmt = $conn->prepare("SELECT id_aluno FROM alunos WHERE id_utilizador = ?");
$stmt->bind_param('i', $id_utilizador);
$stmt->execute();
$aluno = $stmt->get_result()->fetch_assoc();
$stmt->close();
$id_aluno = $aluno['id_aluno'] ?? null;

// ── ACEITAR OU RECUSAR UMA PROPOSTA ─────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'], $_POST['id_estagio'])) {

    $id_estagio = intval($_POST['id_estagio']);
    $acao       = $_POST['acao'];

    // Confirma que este estágio pertence ao aluno e está no estado 'atribuido'
    $stmt = $conn->prepare("SELECT id_estagio, id_proposta FROM estagios WHERE id_estagio = ? AND id_aluno = ? AND estado = 'atribuido'");
    $stmt->bind_param('ii', $id_estagio, $id_aluno);
    $stmt->execute();
    $estagio_row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$estagio_row) {
        $mensagem      = 'Ação inválida ou este estágio já foi respondido.';
        $tipo_mensagem = 'danger';

    } elseif ($acao === 'aceitar') {
        // Aluno aceita → estágio passa a 'em_curso'
        $upd = $conn->prepare("UPDATE estagios SET estado = 'em_curso' WHERE id_estagio = ?");
        $upd->bind_param('i', $id_estagio);
        $upd->execute();
        $upd->close();

        // Marca as notificações desta proposta como lidas
        $notif = $conn->prepare("UPDATE notificacoes SET lida = 1 WHERE id_utilizador = ? AND mensagem LIKE '%aceitar ou recusar%'");
        $notif->bind_param('i', $id_utilizador);
        $notif->execute();
        $notif->close();

        $mensagem      = 'Parabéns! Aceitaste o estágio. Já podes começar a registar as tuas horas.';
        $tipo_mensagem = 'success';

    } elseif ($acao === 'recusar') {
        // Aluno recusa → estágio fica como 'recusado' e a vaga volta à proposta
        $upd = $conn->prepare("UPDATE estagios SET estado = 'recusado' WHERE id_estagio = ?");
        $upd->bind_param('i', $id_estagio);
        $upd->execute();
        $upd->close();

        // Devolve a vaga à proposta original
        if ($estagio_row['id_proposta']) {
            $dev = $conn->prepare("UPDATE propostas_estagio SET vagas_disponiveis = vagas_disponiveis + 1 WHERE id_proposta = ?");
            $dev->bind_param('i', $estagio_row['id_proposta']);
            $dev->execute();
            $dev->close();
        }

        $mensagem      = 'Recusaste esta proposta. O professor será notificado.';
        $tipo_mensagem = 'warning';
    }
}

// ── BUSCAR PROPOSTAS RECEBIDAS PELO ALUNO ───────────────────
// São os registos na tabela estagios onde o estado é 'atribuido' (aguarda resposta)
// Também mostramos o histórico (aceites, recusadas)
$propostas_recebidas = [];

if ($id_aluno) {
    $stmt = $conn->prepare("
        SELECT
            e.id_estagio,
            e.estado,
            e.data_inicio,
            e.data_fim,
            e.horas_totais_previstas,
            e.descricao_funcoes,
            emp.nome_empresa,
            emp.localidade,
            emp.area_atividade,
            emp.nome_responsavel,
            emp.email_contacto        AS email_empresa,
            u_prof.nome_completo      AS nome_professor,
            u_prof.email              AS email_professor,
            p.titulo                  AS titulo_proposta,
            p.area                    AS area_proposta,
            p.requisitos
        FROM estagios e
        INNER JOIN empresas emp     ON e.id_empresa              = emp.id_empresa
        INNER JOIN professores prof  ON e.id_professor_orientador = prof.id_professor
        INNER JOIN utilizadores u_prof ON prof.id_utilizador      = u_prof.id_utilizador
        LEFT JOIN propostas_estagio p ON e.id_proposta            = p.id_proposta
        WHERE e.id_aluno = ? AND e.estado IN ('atribuido', 'recusado', 'em_curso', 'planeado', 'concluido')
        ORDER BY
            FIELD(e.estado, 'atribuido', 'em_curso', 'planeado', 'concluido', 'recusado'),
            e.data_inicio DESC
    ");
    $stmt->bind_param('i', $id_aluno);
    $stmt->execute();
    $resultado = $stmt->get_result();
    while ($row = $resultado->fetch_assoc()) $propostas_recebidas[] = $row;
    $stmt->close();
}

$conn->close();

// Conta quantas estão a aguardar resposta (badge no menu)
$aguardam_resposta = count(array_filter($propostas_recebidas, fn($p) => $p['estado'] === 'atribuido'));
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Propostas Recebidas - Gestão FCT</title>
<link rel="stylesheet" href="../css/estilo.css">
<style>
    /* Cores do aluno: azul */
    .welcome-banner {
        background: linear-gradient(135deg, #1a2742 0%, #3498db 100%);
        color: white; border-radius: 12px; padding: 30px;
        margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center;
    }
    .welcome-banner h2 { font-size: 24px; margin-bottom: 8px; }
    .welcome-banner p  { opacity: .85; font-size: 14px; }
    .welcome-icon      { font-size: 72px; opacity: .25; }

    /* Card de proposta recebida */
    .proposta-card {
        background: white; border-radius: 14px; padding: 24px 28px;
        box-shadow: 0 2px 10px rgba(0,0,0,.07); margin-bottom: 20px;
        border-left: 5px solid #3498db; transition: box-shadow .2s;
    }
    .proposta-card.recusada { border-left-color: #e74c3c; opacity: .65; }
    .proposta-card.aceite   { border-left-color: #27ae60; }
    .proposta-card:hover    { box-shadow: 0 6px 20px rgba(0,0,0,.1); }

    .card-topo          { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px; }
    .card-empresa-nome  { font-weight: 700; color: #2c3e50; font-size: 17px; }
    .card-empresa-local { font-size: 13px; color: #7f8c8d; margin-top: 3px; }
    .card-titulo        { font-size: 15px; color: #555; margin-top: 5px; }
    .card-area          { display: inline-block; background: #e8f4ff; color: #3498db; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; margin: 8px 0 12px; }
    .card-desc          { font-size: 14px; color: #555; line-height: 1.7; margin-bottom: 15px; }
    .card-requisitos    { background: #f8f9fa; border-radius: 8px; padding: 10px 14px; font-size: 13px; color: #7f8c8d; margin-bottom: 15px; }
    .card-meta          { display: flex; gap: 16px; font-size: 13px; color: #7f8c8d; flex-wrap: wrap; padding: 12px 0; border-top: 1px solid #f0f0f0; border-bottom: 1px solid #f0f0f0; margin-bottom: 15px; }
    .card-meta span     { display: flex; align-items: center; gap: 5px; }
    .card-prof          { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #7f8c8d; margin-bottom: 15px; }

    /* Botões de aceitar/recusar */
    .acoes              { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
    .btn-aceitar        { background: #27ae60; color: white; padding: 10px 22px; border-radius: 8px; border: none; font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: background .2s; }
    .btn-aceitar:hover  { background: #219a52; }
    .btn-recusar        { background: white; color: #e74c3c; padding: 10px 22px; border-radius: 8px; border: 2px solid #e74c3c; font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: all .2s; }
    .btn-recusar:hover  { background: #e74c3c; color: white; }

    /* Badge de estado */
    .estado-badge       { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; }
    .estado-atribuido   { background: #fff3cd; color: #856404; }
    .estado-aceite      { background: #d4edda; color: #155724; }
    .estado-recusada    { background: #f8d7da; color: #721c24; }
</style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">

    <!-- BANNER -->
    <div class="welcome-banner">
        <div>
            <h2> Propostas Recebidas</h2>
            <p>O teu professor enviou-te propostas de estágio. Analisa cada uma e decide se aceitas.</p>
            <div style="display:flex; gap:20px; margin-top:15px; font-size:13px;">
                <span><?php echo $data_hoje; ?></span>
                <?php if ($aguardam_resposta > 0): ?>
                    <span><?php echo $aguardam_resposta; ?> proposta<?php echo $aguardam_resposta != 1 ? 's' : ''; ?> aguarda<?php echo $aguardam_resposta != 1 ? 'm' : ''; ?> a tua resposta</span>
                <?php endif; ?>
            </div>
        </div>
        <?php echo icone('aluno', 80); ?>
    </div>

    <!-- MENSAGEM DE FEEDBACK -->
    <?php if ($mensagem): ?>
    <div class="badge badge-<?php echo $tipo_mensagem; ?>" style="display:block; padding:14px 20px; font-size:14px; border-radius:10px; margin-bottom:25px;">
        <?php echo htmlspecialchars($mensagem); ?>
    </div>
    <?php endif; ?>

    <!-- LISTA DE PROPOSTAS -->
    <?php if (empty($propostas_recebidas)): ?>
    <div class="content-section" style="text-align:center; padding:60px;">
        <div style="font-size:60px; margin-bottom:15px;"></div>
        <h3 style="color:#2c3e50; margin-bottom:8px;">Ainda não tens propostas</h3>
        <p style="color:#7f8c8d;">O teu professor ainda não te enviou nenhuma proposta de estágio.<br>Quando isso acontecer, aparecerá aqui.</p>
    </div>

    <?php else: ?>

    <?php foreach ($propostas_recebidas as $p):
        // Define a classe visual do card consoante o estado
        $card_class = '';
        if ($p['estado'] === 'recusado')  $card_class = 'recusada';
        if (in_array($p['estado'], ['em_curso', 'planeado', 'concluido'])) $card_class = 'aceite';
    ?>

    <div class="proposta-card <?php echo $card_class; ?>">

        <!-- Topo: empresa + badge de estado -->
        <div class="card-topo">
            <div>
                <div class="card-empresa-nome"> <?php echo htmlspecialchars($p['nome_empresa']); ?></div>
                <div class="card-empresa-local">
                    <?php echo $p['localidade'] ? ' ' . htmlspecialchars($p['localidade']) : ''; ?>
                    <?php echo $p['area_activity'] ?? ''; ?>
                </div>
                <?php if ($p['titulo_proposta']): ?>
                    <div class="card-titulo"><?php echo htmlspecialchars($p['titulo_proposta']); ?></div>
                <?php endif; ?>
            </div>
            <div>
                <?php if ($p['estado'] === 'atribuido'): ?>
                    <span class="estado-badge estado-atribuido"> Aguarda a tua resposta</span>
                <?php elseif (in_array($p['estado'], ['em_curso', 'planeado'])): ?>
                    <span class="estado-badge estado-aceite"> Aceite — em curso</span>
                <?php elseif ($p['estado'] === 'concluido'): ?>
                    <span class="estado-badge estado-aceite"> Concluído</span>
                <?php else: ?>
                    <span class="estado-badge estado-recusada"> Recusado</span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Área -->
        <?php if ($p['area_proposta']): ?>
            <span class="card-area"><?php echo htmlspecialchars($p['area_proposta']); ?></span>
        <?php endif; ?>

        <!-- Descrição das funções -->
        <div class="card-desc">
            <?php echo nl2br(htmlspecialchars($p['descricao_funcoes'] ?? '')); ?>
        </div>

        <!-- Requisitos -->
        <?php if ($p['requisitos']): ?>
        <div class="card-requisitos">
            <strong>Requisitos:</strong> <?php echo htmlspecialchars($p['requisitos']); ?>
        </div>
        <?php endif; ?>

        <!-- Detalhes do estágio -->
        <div class="card-meta">
            <span> <?php echo $p['horas_totais_previstas']; ?>h FCT previstas</span>
            <?php if ($p['data_inicio']): ?>
                <span><?php echo date('d/m/Y', strtotime($p['data_inicio'])); ?> → <?php echo date('d/m/Y', strtotime($p['data_fim'])); ?></span>
            <?php endif; ?>
            <?php if ($p['nome_responsavel']): ?>
                <span> Responsável: <?php echo htmlspecialchars($p['nome_responsavel']); ?></span>
            <?php endif; ?>
            <?php if ($p['email_empresa']): ?>
                <span><?php echo htmlspecialchars($p['email_empresa']); ?></span>
            <?php endif; ?>
        </div>

        <!-- Professor que enviou -->
        <div class="card-prof">
            Enviado pelo professor <strong><?php echo htmlspecialchars($p['nome_professor']); ?></strong>
            (<?php echo htmlspecialchars($p['email_professor']); ?>)
        </div>

        <!-- Botões de aceitar / recusar (só aparecem se ainda não respondeu) -->
        <?php if ($p['estado'] === 'atribuido'): ?>
        <div class="acoes">
            <form method="POST" action="propostas.php" style="display:inline;">
                <input type="hidden" name="acao"        value="aceitar">
                <input type="hidden" name="id_estagio"  value="<?php echo $p['id_estagio']; ?>">
                <button type="submit" class="btn-aceitar"
                        onclick="return confirm('Tens a certeza que queres aceitar este estágio?')">
                     Aceitar Proposta
                </button>
            </form>

            <form method="POST" action="propostas.php" style="display:inline;">
                <input type="hidden" name="acao"        value="recusar">
                <input type="hidden" name="id_estagio"  value="<?php echo $p['id_estagio']; ?>">
                <button type="submit" class="btn-recusar"
                        onclick="return confirm('Tens a certeza que queres recusar? O professor poderá enviar a proposta a outro aluno.')">
                     Recusar
                </button>
            </form>
        </div>

        <?php elseif (in_array($p['estado'], ['em_curso', 'planeado'])): ?>
            <!-- Estágio aceite: botão de ação para ir ao dashboard -->
            <a href="dashboard.php" class="btn btn-success"> Ver o meu estágio →</a>

        <?php elseif ($p['estado'] === 'concluido'): ?>
            <a href="estagio.php" class="btn btn-primary"> Ver detalhes →</a>
        <?php endif; ?>

    </div>
    <?php endforeach; ?>

    <?php endif; ?>

</main>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
