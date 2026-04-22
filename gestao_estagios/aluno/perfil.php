<?php
require_once '../verificar_auth.php';
verificar_permissao('aluno');

$user = obter_usuario_atual();
$nome = $user['nome'];
$email = $user['email'];
$id_utilizador = $user['id'];
$pagina_ativa = 'perfil';

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");

// Obter dados completos do aluno
$stmt = $conn->prepare("SELECT a.*, t.nome_turma, t.ano_letivo, t.ano_escolaridade, c.nome_curso FROM alunos a LEFT JOIN turmas t ON a.id_turma = t.id_turma LEFT JOIN cursos c ON t.id_curso = c.id_curso WHERE a.id_utilizador = ?");
$stmt->bind_param("i", $id_utilizador);
$stmt->execute();
$aluno = $stmt->get_result()->fetch_assoc();
$stmt->close();

$mensagem = '';
$tipo_mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'atualizar_perfil') {
        $novo_nome = trim($_POST['nome_completo'] ?? '');
        $novo_telemovel = trim($_POST['telemovel'] ?? '');

        if ($novo_nome) {
            $stmt = $conn->prepare("UPDATE utilizadores SET nome_completo = ? WHERE id_utilizador = ?");
            $stmt->bind_param("si", $novo_nome, $id_utilizador);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("UPDATE alunos SET telemovel = ? WHERE id_utilizador = ?");
            $stmt->bind_param("si", $novo_telemovel, $id_utilizador);
            $stmt->execute();
            $stmt->close();

            $_SESSION['user_nome'] = $novo_nome;
            $nome = $novo_nome;
            $mensagem = 'Perfil atualizado com sucesso!';
            $tipo_mensagem = 'success';

            // Recarregar dados
            $stmt = $conn->prepare("SELECT a.*, t.nome_turma, t.ano_letivo, t.ano_escolaridade, c.nome_curso FROM alunos a LEFT JOIN turmas t ON a.id_turma = t.id_turma LEFT JOIN cursos c ON t.id_curso = c.id_curso WHERE a.id_utilizador = ?");
            $stmt->bind_param("i", $id_utilizador);
            $stmt->execute();
            $aluno = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }
    }
    elseif ($acao === 'alterar_password') {
        $password_atual = $_POST['password_atual'] ?? '';
        $password_nova = $_POST['password_nova'] ?? '';
        $password_confirmar = $_POST['password_confirmar'] ?? '';

        if ($password_nova !== $password_confirmar) {
            $mensagem = 'As palavras-passe novas não coincidem.';
            $tipo_mensagem = 'error';
        } elseif (strlen($password_nova) < 6) {
            $mensagem = 'A nova palavra-passe deve ter pelo menos 6 caracteres.';
            $tipo_mensagem = 'error';
        } else {
            $stmt = $conn->prepare("SELECT password_hash FROM utilizadores WHERE id_utilizador = ?");
            $stmt->bind_param("i", $id_utilizador);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (password_verify($password_atual, $result['password_hash'])) {
                $novo_hash = password_hash($password_nova, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE utilizadores SET password_hash = ? WHERE id_utilizador = ?");
                $stmt->bind_param("si", $novo_hash, $id_utilizador);
                $stmt->execute();
                $stmt->close();
                $mensagem = 'Palavra-passe alterada com sucesso!';
                $tipo_mensagem = 'success';
            } else {
                $mensagem = 'Palavra-passe atual incorreta.';
                $tipo_mensagem = 'error';
            }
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
    <title>Perfil - Gestão FCT</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        .perfil-avatar {
            width: 100px; height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, #3498db, #2c3e50);
            display: flex; align-items: center; justify-content: center;
            font-size: 42px;
            color: white;
            margin: 0 auto 20px;
            box-shadow: 0 4px 15px rgba(52,152,219,0.3);
        }
        .perfil-header-info { text-align: center; margin-bottom: 30px; }
        .perfil-header-info h2 { font-size: 22px; color: #2c3e50; margin-bottom: 5px; }
        .perfil-header-info p { color: #7f8c8d; font-size: 14px; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px; }
        .info-item { background: #f8f9fa; border-radius: 8px; padding: 15px; }
        .info-item .label { font-size: 11px; color: #95a5a6; font-weight: 600; text-transform: uppercase; margin-bottom: 5px; }
        .info-item .valor { font-size: 15px; color: #2c3e50; font-weight: 500; }
        .tabs { display: flex; gap: 5px; margin-bottom: 25px; border-bottom: 2px solid #ecf0f1; }
        .tab-btn { padding: 10px 20px; border: none; background: none; cursor: pointer; font-size: 14px; font-weight: 500; color: #7f8c8d; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all 0.2s; }
        .tab-btn.active { color: #3498db; border-bottom-color: #3498db; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">
    <div class="page-header">
        <h1> Perfil</h1>
        <p>Gerir as suas informações pessoais e conta</p>
        <div class="breadcrumb">
            <a href="dashboard.php">Início</a> › <span>Perfil</span>
        </div>
    </div>

    <?php if ($mensagem): ?>
        <div class="alert alert-<?php echo $tipo_mensagem; ?>">
            <span><?php echo $tipo_mensagem === 'success' ? '' : ''; ?></span>
            <div><?php echo htmlspecialchars($mensagem); ?></div>
        </div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: 300px 1fr; gap: 25px;">

        <!-- CARD PERFIL -->
        <div class="content-section" style="text-align:center;">
            <div class="perfil-avatar"><?php echo mb_substr($nome, 0, 1); ?></div>
            <div class="perfil-header-info">
                <h2><?php echo htmlspecialchars($nome); ?></h2>
                <p><?php echo htmlspecialchars($email); ?></p>
                <span class="badge badge-primary" style="margin-top:10px; font-size:13px; padding:6px 15px;"> Aluno</span>
            </div>

            <?php if ($aluno): ?>
            <div style="text-align:left;">
                <div class="info-item" style="margin-bottom:10px;">
                    <div class="label">Número de Aluno</div>
                    <div class="valor"><?php echo htmlspecialchars($aluno['numero_aluno'] ?? '-'); ?></div>
                </div>
                <div class="info-item" style="margin-bottom:10px;">
                    <div class="label">Turma</div>
                    <div class="valor"><?php echo htmlspecialchars($aluno['nome_turma'] ?? '-'); ?> &nbsp; (<?php echo htmlspecialchars($aluno['ano_letivo'] ?? '-'); ?>)</div>
                </div>
                <div class="info-item">
                    <div class="label">Curso</div>
                    <div class="valor" style="font-size:13px;"><?php echo htmlspecialchars($aluno['nome_curso'] ?? '-'); ?></div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- FORMULÁRIOS -->
        <div>
            <!-- TABS -->
            <div class="tabs">
                <button class="tab-btn active" onclick="showTab('editar', this)">Editar Perfil</button>
                <button class="tab-btn" onclick="showTab('password', this)">Alterar Palavra-passe</button>
            </div>

            <!-- TAB EDITAR PERFIL -->
            <div id="tab-editar" class="tab-content active content-section" style="margin-bottom:0;">
                <h2 class="section-title">Informações Pessoais</h2>
                <form method="POST">
                    <input type="hidden" name="acao" value="atualizar_perfil">
                    <div class="form-group">
                        <label>Nome Completo <span class="required">*</span></label>
                        <input type="text" name="nome_completo" value="<?php echo htmlspecialchars($nome); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email (não editável)</label>
                        <input type="email" value="<?php echo htmlspecialchars($email); ?>" disabled style="opacity:0.6; cursor:not-allowed;">
                        <div class="help-text">O email é gerido pelo administrador do sistema.</div>
                    </div>
                    <div class="form-group">
                        <label>Telemovel</label>
                        <input type="tel" name="telemovel" value="<?php echo htmlspecialchars($aluno['telemovel'] ?? ''); ?>" placeholder="9XXXXXXXX">
                    </div>
                    <?php if ($aluno): ?>
                    <div class="info-grid" style="margin-top:10px;">
                        <div class="info-item">
                            <div class="label">Data de Nascimento</div>
                            <div class="valor"><?php echo $aluno['data_nascimento'] ? date('d/m/Y', strtotime($aluno['data_nascimento'])) : '-'; ?></div>
                        </div>
                        <div class="info-item">
                            <div class="label">Ano de Escolaridade</div>
                            <div class="valor"><?php echo ($aluno['ano_escolaridade'] ?? '-') . 'º Ano'; ?></div>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Guardar Alterações</button>
                    </div>
                </form>
            </div>

            <!-- TAB PASSWORD -->
            <div id="tab-password" class="tab-content content-section" style="margin-bottom:0; display:none;">
                <h2 class="section-title">Alterar Palavra-passe</h2>
                <form method="POST">
                    <input type="hidden" name="acao" value="alterar_password">
                    <div class="form-group">
                        <label>Palavra-passe Atual <span class="required">*</span></label>
                        <input type="password" name="password_atual" required>
                    </div>
                    <div class="form-group">
                        <label>Nova Palavra-passe <span class="required">*</span></label>
                        <input type="password" name="password_nova" required minlength="6">
                        <div class="help-text">Mínimo de 6 caracteres.</div>
                    </div>
                    <div class="form-group">
                        <label>Confirmar Nova Palavra-passe <span class="required">*</span></label>
                        <input type="password" name="password_confirmar" required minlength="6">
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Alterar Palavra-passe</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<script>
function showTab(tab, btn) {
    document.querySelectorAll('.tab-content').forEach(t => { t.classList.remove('active'); t.style.display = 'none'; });
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + tab).style.display = 'block';
    document.getElementById('tab-' + tab).classList.add('active');
    btn.classList.add('active');
}
</script>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
