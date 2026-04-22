<?php
// ============================================================
//  EMPRESA / PROPOSTAS DE ESTÁGIO
//  A empresa cria "anúncios" de vagas aqui.
//  Os professores vêem estes anúncios e enviam-nos aos alunos.
// ============================================================
 
require_once '../verificar_auth.php';
verificar_permissao('empresa');
 
$user       = obter_usuario_atual();
$nome       = $user['nome'];
$email      = $user['email'];
$id_empresa = $user['id'];
$pagina_ativa = 'propostas';
 
// Saudação consistente com os outros dashboards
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
 
// ── CRIAR NOVA PROPOSTA ──────────────────────────────────────
// Quando o formulário de criação é submetido
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'criar') {
 
    $titulo       = trim($_POST['titulo']       ?? '');
    $descricao    = trim($_POST['descricao']    ?? '');
    $area         = trim($_POST['area']         ?? '');
    $horas        = intval($_POST['horas']      ?? 600);
    $data_inicio  = trim($_POST['data_inicio']  ?? '');
    $data_fim     = trim($_POST['data_fim']     ?? '');
    $vagas        = intval($_POST['vagas']      ?? 1);
    $requisitos   = trim($_POST['requisitos']   ?? '');
 
    if (empty($titulo) || empty($descricao) || empty($data_inicio) || empty($data_fim)) {
        $mensagem      = 'Preenche todos os campos obrigatórios.';
        $tipo_mensagem = 'warning';
    } else {
        $stmt = $conn->prepare("
            INSERT INTO propostas_estagio
                (id_empresa, titulo, descricao, area, horas_previstas, data_inicio_prevista, data_fim_prevista, vagas_total, vagas_disponiveis, requisitos, estado)
            VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'aberta')
        ");
        $stmt->bind_param('isssisisss', $id_empresa, $titulo, $descricao, $area, $horas, $data_inicio, $data_fim, $vagas, $vagas, $requisitos);
 
        if ($stmt->execute()) {
            $mensagem      = 'Proposta criada com sucesso! Os professores já a podem ver.';
            $tipo_mensagem = 'success';
        } else {
            $mensagem      = 'Erro ao criar a proposta. Tenta novamente.';
            $tipo_mensagem = 'danger';
        }
        $stmt->close();
    }
}
 
// ── FECHAR / REABRIR / ELIMINAR PROPOSTA ────────────────────
if (isset($_GET['acao']) && isset($_GET['id'])) {
    $id_proposta = intval($_GET['id']);
    $acao        = $_GET['acao'];
 
    // Confirma que esta proposta pertence à empresa atual (segurança)
    $check = $conn->prepare("SELECT id_proposta FROM propostas_estagio WHERE id_proposta = ? AND id_empresa = ?");
    $check->bind_param('ii', $id_proposta, $id_empresa);
    $check->execute();
    $pertence = $check->get_result()->num_rows > 0;
    $check->close();
 
    if ($pertence) {
        if ($acao === 'fechar') {
            $s = $conn->prepare("UPDATE propostas_estagio SET estado = 'fechada' WHERE id_proposta = ?");
            $s->bind_param('i', $id_proposta);
            $s->execute();
            $s->close();
            $mensagem = 'Proposta fechada. Os professores já não a vêem no feed.';
            $tipo_mensagem = 'warning';
 
        } elseif ($acao === 'reabrir') {
            $s = $conn->prepare("UPDATE propostas_estagio SET estado = 'aberta' WHERE id_proposta = ?");
            $s->bind_param('i', $id_proposta);
            $s->execute();
            $s->close();
            $mensagem = 'Proposta reaberta com sucesso!';
            $tipo_mensagem = 'success';
 
        } elseif ($acao === 'eliminar') {
            // Só elimina se não tiver atribuições ativas
            $atrib = $conn->prepare("SELECT COUNT(*) as t FROM estagios WHERE id_proposta = ? AND estado NOT IN ('recusado','cancelado')");
            $atrib->bind_param('i', $id_proposta);
            $atrib->execute();
            $tem_atribuicoes = $atrib->get_result()->fetch_assoc()['t'] > 0;
            $atrib->close();
 
            if ($tem_atribuicoes) {
                $mensagem = 'Não é possível eliminar: esta proposta já tem estágios atribuídos ou em curso.';
                $tipo_mensagem = 'danger';
            } else {
                $s = $conn->prepare("DELETE FROM propostas_estagio WHERE id_proposta = ?");
                $s->bind_param('i', $id_proposta);
                $s->execute();
                $s->close();
                $mensagem = 'Proposta eliminada.';
                $tipo_mensagem = 'success';
            }
        }
    }
}
 
// ── BUSCAR AS PROPOSTAS DESTA EMPRESA ───────────────────────
// Para cada proposta, conta quantos estágios foram criados a partir dela
$propostas = [];
 
$stmt = $conn->prepare("
    SELECT
        p.*,
        COUNT(e.id_estagio)                          AS total_atribuidos,
        SUM(e.estado = 'atribuido')                  AS aguardam_resposta,
        SUM(e.estado IN ('em_curso','planeado'))      AS ativos,
        SUM(e.estado = 'recusado')                   AS recusados
    FROM propostas_estagio p
    LEFT JOIN estagios e ON p.id_proposta = e.id_proposta
    WHERE p.id_empresa = ?
    GROUP BY p.id_proposta
    ORDER BY p.criado_em DESC
");
$stmt->bind_param('i', $id_empresa);
$stmt->execute();
$resultado = $stmt->get_result();
while ($row = $resultado->fetch_assoc()) {
    $propostas[] = $row;
}
$stmt->close();
$conn->close();
 
// Totais para os cards de resumo no topo
$total_abertas  = count(array_filter($propostas, fn($p) => $p['estado'] === 'aberta'));
$total_fechadas = count(array_filter($propostas, fn($p) => $p['estado'] === 'fechada'));
$total_vagas    = array_sum(array_column(array_filter($propostas, fn($p) => $p['estado'] === 'aberta'), 'vagas_disponiveis'));
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Propostas de Estágio - <?php echo htmlspecialchars($nome); ?></title>
<link rel="stylesheet" href="../css/estilo.css">
<style>
    /* Cor da empresa: laranja/âmbar */
    .sidebar            { background-color: #2d1a06; }
    .sidebar-header     { background-color: #3d2408; }
    .menu-item:hover    { background-color: rgba(180,83,9,0.1); border-left-color: #b45309; }
    .menu-item.active   { background-color: rgba(180,83,9,0.15); border-left-color: #b45309; }
 
    /* Banner de topo */
    .welcome-banner {
        background: linear-gradient(135deg, #2d1a06 0%, #b45309 100%);
        color: white; border-radius: 12px; padding: 30px;
        margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center;
    }
    .welcome-banner h2  { font-size: 24px; margin-bottom: 8px; }
    .welcome-banner p   { opacity: .85; font-size: 14px; }
    .welcome-icon       { font-size: 72px; opacity: .25; }
 
    /* Formulário de criar proposta (escondido por defeito) */
    .form-criar         { background: white; border-radius: 12px; padding: 25px 30px; box-shadow: 0 2px 8px rgba(0,0,0,.06); margin-bottom: 25px; display: none; }
    .form-criar.aberto  { display: block; }
    .form-grid          { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px; }
    .campo label        { display: block; font-size: 13px; font-weight: 600; color: #2c3e50; margin-bottom: 5px; }
    .campo input, .campo select, .campo textarea {
        width: 100%; padding: 9px 12px; border: 1.5px solid #e0e0e0;
        border-radius: 8px; font-size: 14px; font-family: inherit; transition: border-color .2s;
    }
    .campo input:focus, .campo select:focus, .campo textarea:focus {
        outline: none; border-color: #b45309; box-shadow: 0 0 0 3px rgba(180,83,9,.1);
    }
 
    /* Cards das propostas */
    .proposta-card {
        background: white; border-radius: 12px; padding: 22px 25px;
        box-shadow: 0 2px 8px rgba(0,0,0,.06); margin-bottom: 16px;
        border-left: 4px solid #b45309;
    }
    .proposta-card.fechada  { border-left-color: #95a5a6; opacity: .7; }
    .proposta-card-topo     { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; }
    .proposta-titulo        { font-size: 17px; font-weight: 700; color: #2c3e50; }
    .proposta-area          { font-size: 13px; color: #7f8c8d; margin-top: 3px; }
    .proposta-desc          { font-size: 14px; color: #555; line-height: 1.6; margin: 10px 0; }
    .proposta-meta          { display: flex; gap: 20px; font-size: 13px; color: #7f8c8d; flex-wrap: wrap; margin-top: 10px; }
    .proposta-meta span     { display: flex; align-items: center; gap: 5px; }
    .proposta-acoes         { display: flex; gap: 8px; flex-shrink: 0; flex-wrap: wrap; }
    .proposta-stats         { display: flex; gap: 12px; margin-top: 12px; padding-top: 12px; border-top: 1px solid #f0f0f0; flex-wrap: wrap; }
    .stat-mini              { font-size: 12px; color: #7f8c8d; background: #f8f9fa; padding: 4px 10px; border-radius: 20px; }
    .stat-mini strong       { color: #2c3e50; }
</style>
</head>
<body>
<?php include 'sidebar.php'; ?>
 
<main class="main-content">
 
    <!-- BANNER DE TOPO -->
    <div class="welcome-banner">
        <div>
            <h2>Propostas de Estágio</h2>
            <p>Cria anúncios de vagas. Os professores vêem-nos e enviam-nos aos alunos.</p>
            <div style="display:flex; gap:20px; margin-top:15px; font-size:13px;">
                <span><?php echo $data_hoje; ?></span>
                <span><?php echo $total_abertas; ?> proposta<?php echo $total_abertas != 1 ? 's' : ''; ?> aberta<?php echo $total_abertas != 1 ? 's' : ''; ?></span>
                <span> <?php echo $total_vagas; ?> vaga<?php echo $total_vagas != 1 ? 's' : ''; ?> disponível<?php echo $total_vagas != 1 ? 'is' : ''; ?></span>
            </div>
        </div>
        <?php echo icone('empresa', 80); ?>
    </div>
 
    <!-- MENSAGEM DE FEEDBACK -->
    <?php if ($mensagem): ?>
    <div class="badge badge-<?php echo $tipo_mensagem; ?>" style="display:block; padding:12px 18px; font-size:14px; border-radius:8px; margin-bottom:20px;">
        <?php echo htmlspecialchars($mensagem); ?>
    </div>
    <?php endif; ?>
 
    <!-- BOTÃO PARA ABRIR O FORMULÁRIO -->
    <div style="display:flex; justify-content:flex-end; margin-bottom:20px;">
        <button onclick="document.getElementById('formCriar').classList.toggle('aberto')" class="btn btn-primary">
            Nova Proposta de Estágio
        </button>
    </div>
 
    <!-- FORMULÁRIO DE CRIAÇÃO -->
    <div class="form-criar" id="formCriar">
        <h3 style="font-size:17px; font-weight:700; color:#2c3e50; margin-bottom:20px;">+ Criar Nova Proposta</h3>
 
        <form method="POST" action="propostas.php">
            <input type="hidden" name="acao" value="criar">
 
            <!-- Título e Área -->
            <div class="form-grid">
                <div class="campo" style="grid-column: 1 / -1;">
                    <label>Título da Proposta *</label>
                    <input type="text" name="titulo" placeholder="Ex: Estágio em Desenvolvimento Web" required>
                </div>
            </div>
 
            <div class="form-grid">
                <div class="campo">
                    <label>Área / Setor</label>
                    <input type="text" name="area" placeholder="Ex: Informática, Redes, Marketing...">
                </div>
                <div class="campo">
                    <label>Horas FCT Previstas *</label>
                    <input type="number" name="horas" value="600" min="100" max="1500" required>
                </div>
            </div>
 
            <!-- Datas e Vagas -->
            <div class="form-grid" style="grid-template-columns: 1fr 1fr 1fr;">
                <div class="campo">
                    <label>Data de Início Prevista *</label>
                    <input type="date" name="data_inicio" required>
                </div>
                <div class="campo">
                    <label>Data de Fim Prevista *</label>
                    <input type="date" name="data_fim" required>
                </div>
                <div class="campo">
                    <label>Número de Vagas</label>
                    <input type="number" name="vagas" value="1" min="1" max="20">
                </div>
            </div>
 
            <!-- Descrição e Requisitos -->
            <div class="campo" style="margin-bottom:15px;">
                <label>Descrição da Proposta *</label>
                <textarea name="descricao" rows="4" placeholder="Descreve as atividades que o estagiário irá realizar..." required></textarea>
            </div>
            <div class="campo" style="margin-bottom:20px;">
                <label>Requisitos (opcional)</label>
                <textarea name="requisitos" rows="2" placeholder="Ex: Conhecimentos de PHP, HTML, CSS..."></textarea>
            </div>
 
            <div style="display:flex; gap:10px;">
                <button type="submit" class="btn btn-primary">Publicar Proposta</button>
                <button type="button" onclick="document.getElementById('formCriar').classList.remove('aberto')" class="btn btn-secondary">Cancelar</button>
            </div>
        </form>
    </div>
 
    <!-- LISTA DE PROPOSTAS -->
    <?php if (empty($propostas)): ?>
    <div class="content-section" style="text-align:center; padding:50px;">
        <div style="font-size:60px; margin-bottom:15px;"></div>
        <h3 style="color:#2c3e50; margin-bottom:8px;">Ainda não tens propostas</h3>
        <p style="color:#7f8c8d;">Clica em "Nova Proposta" para publicar a primeira vaga de estágio.</p>
    </div>
 
    <?php else: ?>
 
    <?php foreach ($propostas as $p): ?>
    <div class="proposta-card <?php echo $p['estado'] === 'fechada' ? 'fechada' : ''; ?>">
 
        <!-- Cabeçalho do card -->
        <div class="proposta-card-topo">
            <div>
                <div class="proposta-titulo"><?php echo htmlspecialchars($p['titulo']); ?></div>
                <div class="proposta-area">
                    <?php if ($p['area']): ?><?php echo htmlspecialchars($p['area']); ?> · <?php endif; ?>
                    Publicada em <?php echo date('d/m/Y', strtotime($p['criado_em'])); ?>
                    <!-- Badge de estado -->
                    &nbsp;
                    <?php if ($p['estado'] === 'aberta'): ?>
                        <span class="badge badge-success">Aberta</span>
                    <?php elseif ($p['estado'] === 'fechada'): ?>
                        <span class="badge badge-secondary">Fechada</span>
                    <?php else: ?>
                        <span class="badge badge-warning"> Expirada</span>
                    <?php endif; ?>
                </div>
            </div>
 
            <!-- Botões de ação -->
            <div class="proposta-acoes">
                <?php if ($p['estado'] === 'aberta'): ?>
                    <a href="propostas.php?acao=fechar&id=<?php echo $p['id_proposta']; ?>"
                       class="btn btn-secondary btn-sm"
                       onclick="return confirm('Fechar esta proposta? Os professores deixarão de a ver.')">
                        Fechar
                    </a>
                <?php else: ?>
                    <a href="propostas.php?acao=reabrir&id=<?php echo $p['id_proposta']; ?>"
                       class="btn btn-success btn-sm">
                        Reabrir
                    </a>
                <?php endif; ?>
                <a href="propostas.php?acao=eliminar&id=<?php echo $p['id_proposta']; ?>"
                   class="btn btn-danger btn-sm"
                   onclick="return confirm('Eliminar esta proposta permanentemente?')">
                    Eliminar Eliminar
                </a>
            </div>
        </div>
 
        <!-- Descrição -->
        <div class="proposta-desc">
            <?php echo nl2br(htmlspecialchars(mb_substr($p['descricao'], 0, 200))); ?>
            <?php echo mb_strlen($p['descricao']) > 200 ? '...' : ''; ?>
        </div>
 
        <!-- Metadados (horas, datas, vagas) -->
        <div class="proposta-meta">
            <span> <?php echo $p['horas_previstas']; ?>h previstas</span>
            <?php if ($p['data_inicio_prevista']): ?>
                <span><?php echo date('d/m/Y', strtotime($p['data_inicio_prevista'])); ?> → <?php echo date('d/m/Y', strtotime($p['data_fim_prevista'])); ?></span>
            <?php endif; ?>
            <span> <?php echo $p['vagas_disponiveis']; ?> / <?php echo $p['vagas_total']; ?> vaga<?php echo $p['vagas_total'] != 1 ? 's' : ''; ?> disponív<?php echo $p['vagas_total'] != 1 ? 'eis' : 'el'; ?></span>
            <?php if ($p['requisitos']): ?>
                <span>Requisitos definidos</span>
            <?php endif; ?>
        </div>
 
        <!-- Estatísticas de atribuições -->
        <div class="proposta-stats">
            <span class="stat-mini"> <strong><?php echo intval($p['aguardam_resposta']); ?></strong> aguarda<?php echo intval($p['aguardam_resposta']) != 1 ? 'm' : ''; ?> resposta do aluno</span>
            <span class="stat-mini"> <strong><?php echo intval($p['ativos']); ?></strong> estágio<?php echo intval($p['ativos']) != 1 ? 's' : ''; ?> ativo<?php echo intval($p['ativos']) != 1 ? 's' : ''; ?></span>
            <span class="stat-mini"> <strong><?php echo intval($p['recusados']); ?></strong> recusado<?php echo intval($p['recusados']) != 1 ? 's' : ''; ?></span>
        </div>
 
    </div>
    <?php endforeach; ?>
 
    <?php endif; ?>
 
</main>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
 