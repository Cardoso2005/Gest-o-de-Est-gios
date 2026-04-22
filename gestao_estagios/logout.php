<?php
/**
 * LOGOUT.PHP
 *
 * Termina a sessão e revoga o cookie "Lembrar-me".
 * Usa apenas cookies.php — sem verificar_auth.php.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Apenas cookies.php — sem lógica de autenticação
require_once 'cookies.php';

// Revogar tokens "Lembrar-me" da BD
if (!empty($_SESSION['user_id']) && !empty($_SESSION['user_tipo'])) {
    revogar_tokens_lembrar((int)$_SESSION['user_id'], $_SESSION['user_tipo']);
}

// Apagar cookie do browser
apagar_cookie_lembrar();

// Destruir sessão PHP
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
}
session_destroy();

header('Location: login.php?sucesso=logout');
exit;
