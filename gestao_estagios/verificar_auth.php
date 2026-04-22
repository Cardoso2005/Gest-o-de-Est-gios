<?php
/**
 * VERIFICAR_AUTH.PHP
 *
 * Incluir no topo de todas as páginas que requerem login:
 *   require_once '../verificar_auth.php';
 *
 * Verifica sessão PHP activa. Se não existir, tenta o cookie
 * "Lembrar-me". Se nenhum for válido, redireciona para login.
 */

// Arrancar sessão com opções seguras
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

// Carregar funções de cookie (sem lógica de autenticação)
require_once __DIR__ . '/cookies.php';

// ── Verificar sessão PHP ───────────────────────────────────────────────────────
$sessao_ok = false;

if (!empty($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    // Timeout de 8 horas de inactividade
    $timeout = 8 * 60 * 60;
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > $timeout) {
        session_destroy();
    } else {
        $_SESSION['login_time'] = time(); // renovar timestamp
        $sessao_ok = true;
    }
}

// ── Se não há sessão, tentar cookie "Lembrar-me" ─────────────────────────────
if (!$sessao_ok) {
    $sessao_ok = restaurar_sessao_por_cookie();
}

// ── Sem sessão nem cookie → redirecionar para login ──────────────────────────
if (!$sessao_ok) {
    // Determinar o caminho relativo até ao login consoante a pasta da página
    $self = $_SERVER['PHP_SELF'] ?? '';
    $nivel = (
        strpos($self, '/aluno/')     !== false ||
        strpos($self, '/professor/') !== false ||
        strpos($self, '/admin/')     !== false ||
        strpos($self, '/empresa/')   !== false
    ) ? '../' : '';

    header("Location: {$nivel}login.php?erro=sessao");
    exit;
}

// ── Funções disponíveis nas páginas ───────────────────────────────────────────

/**
 * Verifica permissão de tipo de utilizador.
 * Redireciona para acesso_negado.php se não tiver permissão.
 *
 * @param string|string[] $tipos_permitidos  Ex: 'aluno' ou ['aluno','professor']
 */
function verificar_permissao($tipos_permitidos): void {
    if (!is_array($tipos_permitidos)) {
        $tipos_permitidos = [$tipos_permitidos];
    }
    if (!in_array($_SESSION['user_tipo'] ?? '', $tipos_permitidos, true)) {
        header('Location: ../acesso_negado.php');
        exit;
    }
}

/**
 * Devolve dados do utilizador actual.
 *
 * @param string|null $campo  'id' | 'nome' | 'email' | 'tipo' | null (todos)
 */
function obter_usuario_atual(?string $campo = null) {
    $user = [
        'id'    => $_SESSION['user_id']    ?? null,
        'email' => $_SESSION['user_email'] ?? null,
        'nome'  => $_SESSION['user_nome']  ?? null,
        'tipo'  => $_SESSION['user_tipo']  ?? null,
    ];
    return $campo ? ($user[$campo] ?? null) : $user;
}

/**
 * Verifica se o utilizador é de um tipo específico.
 */
function e_tipo(string $tipo): bool {
    return ($_SESSION['user_tipo'] ?? '') === $tipo;
}

// Impedir cache de páginas protegidas
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
