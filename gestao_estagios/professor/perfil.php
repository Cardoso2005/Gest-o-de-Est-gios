<?php
require_once '../verificar_auth.php';
verificar_permissao('professor');

$user = obter_usuario_atual();
$nome = $user['nome'];
$email = $user['email'];
$id_utilizador = $user['id'];
$pagina_ativa = 'perfil';

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");

$stmt = $conn->prepare("SELECT id_professor, departamento, telemovel FROM professores WHERE id_utilizador = ?");
$stmt->bind_param("i", $id_utilizador);
$stmt->execute();
$prof = $stmt->get_result()->fetch_assoc();
$stmt->close();
$id_professor = $prof['id_professor'] ?? null;
$pendentes_horas = 0;
$pendentes_relatorios = 0;

$mensagem = '';
$tipo_mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    if ($acao === 'atualizar') {
        $novo_nome = trim($_POST['nome_completo'] ?? '');
        $novo_tel = trim($_POST['telemovel'] ?? '');
        $novo_dep = trim($_POST['departamento'] ?? '');
        if ($novo_nome) {
            $conn->query("UPDATE utilizadores SET nome_completo = '" . $conn->real_escape_string($novo_nome) . "' WHERE id_utilizador = $id_utilizador");
            $conn->query("UPDATE professores SET telemovel = '" . $conn->real_escape_string($novo_tel) . "', departamento = '" . $conn->real_escape_string($novo_dep) . "' WHERE id_utilizador = $id_utilizador");
            $_SESSION['user_nome'] = $novo_nome;
            $nome = $novo_nome;
            $prof['telemovel'] = $novo_tel;
            $prof['departamento'] = $novo_dep;
            $mensagem = 'Perfil atualizado!';
            $tipo_mensagem = 'success';
        }
    } elseif ($acao === 'password') {
        $atual = $_POST['password_atual'] ?? '';
        $nova = $_POST['password_nova'] ?? '';
        $conf = $_POST['password_confirmar'] ?? '';
        if ($nova !== $conf) { $mensagem = 'As palavras-passe não coincidem.'; $tipo_mensagem = 'error'; }
        elseif (strlen($nova) < 6) { $mensagem = 'Mínimo 6 caracteres.'; $tipo_mensagem = 'error'; }
        else {
            $stmt = $conn->prepare("SELECT password_hash FROM utilizadores WHERE id_utilizador = ?");
            $stmt->bind_param("i", $id_utilizador);
            $stmt->execute();
            $hash = $stmt->get_result()->fetch_assoc()['password_hash'];
            $stmt->close();
            if (password_verify($atual, $hash)) {
                $novo_hash = password_hash($nova, PASSWORD_DEFAULT);
                $conn->query("UPDATE utilizadores SET password_hash = '$novo_hash' WHERE id_utilizador = $id_utilizador");
                $mensagem = 'Palavra-passe alterada!';
                $tipo_mensagem = 'success';
            } else { $mensagem = 'Palavra-passe atual incorreta.'; $tipo_mensagem = 'error'; }
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil Professor</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        .sidebar { background-color: #1a2e1a; }
        .sidebar-header { background-color: #243824; }
        .menu-item:hover { background-color: rgba(39,174,96,0.1); border-left-color: #27ae60; }
        .menu-item.active { background-color: rgba(39,174,96,0.15); border-left-color: #27ae60; }
        .prof-avatar { width:100px; height:100px; border-radius:50%; background:linear-gradient(135deg,#27ae60,#1a5e1a); display:flex; align-items:center; justify-content:center; font-size:42px; color:white; margin:0 auto 20px; }
        .tabs { display:flex; gap:5px; border-bottom:2px solid #ecf0f1; margin-bottom:25px; }
        .tab-btn { padding:10px 20px; border:none; background:none; cursor:pointer; font-size:14px; font-weight:500; color:#7f8c8d; border-bottom:2px solid transparent; margin-bottom:-2px; transition:all 0.2s; }
        .tab-btn.active { color:#27ae60; border-bottom-color:#27ae60; }
        .tab-content { display:none; }
        .tab-content.active { display:block; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>
<main class="main-content">
    <div class="page-header">
        <h1> Perfil</h1>
        <p>Gerir as suas informações de professor orientador</p>
        <div class="breadcrumb"><a href="dashboard.php">Início</a> › <span>Perfil</span></div>
    </div>

    <?php if ($mensagem): ?>
    <div class="alert alert-<?php echo $tipo_mensagem; ?>">
        <span><?php echo $tipo_mensagem === 'success' ? '' : ''; ?></span>
        <div><?php echo htmlspecialchars($mensagem); ?></div>
    </div>
    <?php endif; ?>

    <div style="display:grid; grid-template-columns:280px 1fr; gap:25px;">
        <div class="content-section" style="text-align:center;">
            <div class="prof-avatar"><?php echo mb_substr($nome,0,1); ?></div>
            <h2 style="font-size:18px; color:#2c3e50; margin-bottom:5px;"><?php echo htmlspecialchars($nome); ?></h2>
            <p style="color:#7f8c8d; font-size:13px; margin-bottom:10px;"><?php echo htmlspecialchars($email); ?></p>
            <span class="badge" style="background:#27ae60; color:white; font-size:13px; padding:6px 14px;">Prof.ofessor Orientador</span>
            <?php if ($prof['departamento']): ?>
            <p style="margin-top:15px; font-size:13px; color:#7f8c8d;"><?php echo htmlspecialchars($prof['departamento']); ?></p>
            <?php endif; ?>
            <?php if ($prof['telemovel']): ?>
            <p style="margin-top:5px; font-size:13px; color:#7f8c8d;"><?php echo htmlspecialchars($prof['telemovel']); ?></p>
            <?php endif; ?>
        </div>

        <div>
            <div class="tabs">
                <button class="tab-btn active" onclick="showTab('editar',this)">Editar Perfil</button>
                <button class="tab-btn" onclick="showTab('password',this)">Palavra-passe</button>
            </div>

            <div id="tab-editar" class="tab-content active content-section">
                <h2 class="section-title">Informações Pessoais</h2>
                <form method="POST">
                    <input type="hidden" name="acao" value="atualizar">
                    <div class="form-group">
                        <label>Nome Completo <span class="required">*</span></label>
                        <input type="text" name="nome_completo" value="<?php echo htmlspecialchars($nome); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email (não editável)</label>
                        <input type="email" value="<?php echo htmlspecialchars($email); ?>" disabled style="opacity:0.6;">
                    </div>
                    <div class="form-group">
                        <label>Telemovel</label>
                        <input type="tel" name="telemovel" value="<?php echo htmlspecialchars($prof['telemovel'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Departamento</label>
                        <input type="text" name="departamento" value="<?php echo htmlspecialchars($prof['departamento'] ?? ''); ?>" placeholder="Ex: Informática">
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn" style="background:#27ae60; color:white;">Guardar</button>
                    </div>
                </form>
            </div>

            <div id="tab-password" class="tab-content content-section" style="display:none;">
                <h2 class="section-title">Alterar Palavra-passe</h2>
                <form method="POST">
                    <input type="hidden" name="acao" value="password">
                    <div class="form-group"><label>Atual <span class="required">*</span></label><input type="password" name="password_atual" required></div>
                    <div class="form-group"><label>Nova <span class="required">*</span></label><input type="password" name="password_nova" required minlength="6"></div>
                    <div class="form-group"><label>Confirmar Nova <span class="required">*</span></label><input type="password" name="password_confirmar" required minlength="6"></div>
                    <div class="form-actions"><button type="submit" class="btn" style="background:#27ae60; color:white;"> Alterar</button></div>
                </form>
            </div>
        </div>
    </div>
</main>
<script>
function showTab(tab, btn) {
    document.querySelectorAll('.tab-content').forEach(t => { t.classList.remove('active'); t.style.display='none'; });
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-'+tab).style.display='block';
    document.getElementById('tab-'+tab).classList.add('active');
    btn.classList.add('active');
}
</script>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
