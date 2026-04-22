<?php
require_once '../verificar_auth.php';
verificar_permissao('admin');
$user = obter_usuario_atual();
$nome = $user['nome']; $email = $user['email'];
$id_utilizador = $user['id'];
$pagina_ativa = 'perfil';

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");

$pendentes_empresas = $conn->query("SELECT COUNT(*) as t FROM empresas WHERE estado='pendente'")->fetch_assoc()['t'];

$msg = ''; $msg_tipo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $novo_nome = trim($_POST['nome_completo'] ?? '');
    $nova_pass = $_POST['nova_password'] ?? '';
    $conf_pass = $_POST['confirmar_password'] ?? '';

    if (!empty($novo_nome)) {
        $s = $conn->prepare("UPDATE utilizadores SET nome_completo=? WHERE id_utilizador=?");
        $s->bind_param("si", $novo_nome, $id_utilizador); $s->execute(); $s->close();
        $_SESSION['user_nome'] = $novo_nome;
        $nome = $novo_nome;
        $msg = 'Perfil atualizado.'; $msg_tipo = 'success';
    }
    if (!empty($nova_pass)) {
        if ($nova_pass !== $conf_pass) { $msg = 'As passwords não coincidem.'; $msg_tipo = 'danger'; }
        elseif (strlen($nova_pass) < 6) { $msg = 'A password deve ter pelo menos 6 caracteres.'; $msg_tipo = 'danger'; }
        else {
            $hash = password_hash($nova_pass, PASSWORD_BCRYPT);
            $s = $conn->prepare("UPDATE utilizadores SET password_hash=? WHERE id_utilizador=?");
            $s->bind_param("si", $hash, $id_utilizador); $s->execute(); $s->close();
            $msg = 'Password alterada com sucesso.'; $msg_tipo = 'success';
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
<title>Perfil - Admin FCT</title>
<link rel="stylesheet" href="../css/estilo.css">
<style>
.sidebar{background-color:#1a0d2e}.sidebar-header{background-color:#2a1548}
.menu-item:hover{background-color:rgba(142,68,173,0.1);border-left-color:#8e44ad}
.menu-item.active{background-color:rgba(142,68,173,0.15);border-left-color:#8e44ad}
.perfil-card{background:white;border-radius:12px;padding:30px;box-shadow:0 2px 8px rgba(0,0,0,.06);max-width:520px;}
.perfil-card h3{font-size:16px;font-weight:700;color:#2c3e50;margin-bottom:20px;padding-bottom:12px;border-bottom:2px solid #f0f0f0;}
.campo{margin-bottom:18px;}
.campo label{display:block;font-size:13px;font-weight:600;color:#2c3e50;margin-bottom:6px;}
.campo input{width:100%;padding:10px 14px;border:1.5px solid #e0e0e0;border-radius:8px;font-size:14px;font-family:inherit;transition:border-color .2s;}
.campo input:focus{outline:none;border-color:#8e44ad;box-shadow:0 0 0 3px rgba(142,68,173,.1);}
.campo input[disabled]{background:#f8f9fa;color:#95a5a6;}
</style>
</head>
<body>
<?php include 'sidebar.php'; ?>
<main class="main-content">

  <h1 style="font-size:22px;font-weight:700;color:#2c3e50;margin-bottom:25px;"> Perfil do Administrador</h1>

  <?php if ($msg): ?>
    <div class="badge badge-<?php echo $msg_tipo; ?>" style="padding:12px 18px;font-size:14px;border-radius:8px;display:block;margin-bottom:20px;max-width:520px;"><?php echo htmlspecialchars($msg); ?></div>
  <?php endif; ?>

  <form method="POST" action="perfil.php">
    <div class="perfil-card" style="margin-bottom:20px;">
      <h3>Informação da Conta</h3>
      <div class="campo">
        <label>Nome completo</label>
        <input type="text" name="nome_completo" value="<?php echo htmlspecialchars($nome); ?>" required>
      </div>
      <div class="campo">
        <label>Email (não editável)</label>
        <input type="email" value="<?php echo htmlspecialchars($email); ?>" disabled>
      </div>
      <div class="campo">
        <label>Tipo de conta</label>
        <input type="text" value="Administrador do Sistema" disabled>
      </div>
      <button type="submit" class="btn btn-primary">Guardar Alterações</button>
    </div>
  </form>

  <form method="POST" action="perfil.php">
    <div class="perfil-card">
      <h3>Alterar Password</h3>
      <div class="campo">
        <label>Nova password</label>
        <input type="password" name="nova_password" placeholder="Mínimo 6 caracteres" autocomplete="new-password">
      </div>
      <div class="campo">
        <label>Confirmar nova password</label>
        <input type="password" name="confirmar_password" placeholder="Repetir password" autocomplete="new-password">
      </div>
      <button type="submit" class="btn btn-danger">Alterar Password</button>
    </div>
  </form>

</main>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>