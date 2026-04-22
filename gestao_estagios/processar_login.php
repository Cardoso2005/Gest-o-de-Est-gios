<?php
/**
 * PROCESSAR_LOGIN.PHP
 *
 * Autentica o utilizador e cria a sessão.
 * Se "lembrar" estiver marcado, emite também o cookie persistente.
 *
 * NÃO inclui verificar_auth.php (evita loop de redirecionamento).
 * Inclui apenas cookies.php para as funções de "Lembrar-me".
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => false,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

// Só cookies.php — sem lógica de auth que redireciona
require_once 'cookies.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$email    = trim($_POST['email']    ?? '');
$password =      $_POST['password'] ?? '';
$lembrar  = !empty($_POST['lembrar']);

if (empty($email) || empty($password)) {
    header('Location: login.php?erro=campos');
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    header('Location: login.php?erro=sistema');
    exit;
}
$conn->set_charset('utf8mb4');

// ── 1. Tentar em utilizadores (aluno / professor / admin) ─────────────────────
$stmt = $conn->prepare(
    'SELECT id_utilizador, email, password_hash, nome_completo, tipo_utilizador, ativo
     FROM utilizadores WHERE email = ? LIMIT 1'
);
$stmt->bind_param('s', $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// ── 2. Se não encontrou, tentar em empresas ───────────────────────────────────
$empresa = null;
if (!$user) {
    $s2 = $conn->prepare(
        'SELECT id_empresa, email_contacto, password_hash, nome_empresa, estado
         FROM empresas WHERE email_contacto = ? LIMIT 1'
    );
    $s2->bind_param('s', $email);
    $s2->execute();
    $empresa = $s2->get_result()->fetch_assoc();
    $s2->close();
}

if (!$user && !$empresa) {
    $conn->close();
    header('Location: login.php?erro=credenciais');
    exit;
}

// ══════════════════════════════════════════════════════════════════════════════
// FLUXO EMPRESA
// ══════════════════════════════════════════════════════════════════════════════
if ($empresa) {
    if (empty($empresa['password_hash']) || !password_verify($password, $empresa['password_hash'])) {
        $conn->close();
        header('Location: login.php?erro=credenciais');
        exit;
    }
    if (($empresa['estado'] ?? '') === 'pendente') {
        $conn->close();
        header('Location: login.php?erro=pendente');
        exit;
    }

    $upd = $conn->prepare('UPDATE empresas SET ultimo_acesso = NOW() WHERE id_empresa = ?');
    if ($upd) { $upd->bind_param('i', $empresa['id_empresa']); $upd->execute(); $upd->close(); }
    $conn->close();

    $_SESSION['logged_in']  = true;
    $_SESSION['user_id']    = $empresa['id_empresa'];
    $_SESSION['user_email'] = $empresa['email_contacto'];
    $_SESSION['user_nome']  = $empresa['nome_empresa'];
    $_SESSION['user_tipo']  = 'empresa';
    $_SESSION['login_time'] = time();

    if ($lembrar) emitir_cookie_lembrar($empresa['id_empresa'], 'empresa');

    header('Location: empresa/dashboard.php');
    exit;
}

// ══════════════════════════════════════════════════════════════════════════════
// FLUXO ALUNO / PROFESSOR / ADMIN
// ══════════════════════════════════════════════════════════════════════════════
if (!$user['ativo']) {
    $conn->close();
    header('Location: login.php?erro=inativo');
    exit;
}
if (!password_verify($password, $user['password_hash'])) {
    $conn->close();
    header('Location: login.php?erro=credenciais');
    exit;
}

$upd = $conn->prepare('UPDATE utilizadores SET ultimo_acesso = NOW() WHERE id_utilizador = ?');
$upd->bind_param('i', $user['id_utilizador']);
$upd->execute();
$upd->close();
$conn->close();

$_SESSION['logged_in']  = true;
$_SESSION['user_id']    = $user['id_utilizador'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_nome']  = $user['nome_completo'];
$_SESSION['user_tipo']  = $user['tipo_utilizador'];
$_SESSION['login_time'] = time();

if ($lembrar) emitir_cookie_lembrar($user['id_utilizador'], $user['tipo_utilizador']);

switch ($user['tipo_utilizador']) {
    case 'aluno':     header('Location: aluno/dashboard.php');     break;
    case 'professor': header('Location: professor/dashboard.php'); break;
    case 'admin':     header('Location: admin/dashboard.php');     break;
    default:          header('Location: login.php?erro=tipo');
}
exit;
