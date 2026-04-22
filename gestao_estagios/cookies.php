<?php
/**
 * COOKIES.PHP — Funções de "Lembrar-me"
 *
 * Ficheiro auxiliar com apenas as funções de gestão de cookies persistentes.
 * NÃO faz verificação de autenticação — pode ser incluído em qualquer página,
 * incluindo o processar_login.php e logout.php.
 *
 * Usado por:
 *   - processar_login.php  (emitir cookie após login bem-sucedido)
 *   - logout.php           (revogar cookie ao fazer logout)
 *   - verificar_auth.php   (verificar cookie em cada pedido protegido)
 */

require_once __DIR__ . '/config.php';

// ── Constantes ─────────────────────────────────────────────────────────────────
if (!defined('COOKIE_NOME'))  define('COOKIE_NOME',  'fct_lembrar');
if (!defined('COOKIE_DIAS'))  define('COOKIE_DIAS',  30);
if (!defined('TOKEN_BYTES'))  define('TOKEN_BYTES',  32);

/**
 * Cria a tabela tokens_lembrar se não existir e limpa tokens expirados.
 * Usa variável estática para não correr mais de uma vez por pedido.
 */
function garantir_tabela_tokens(mysqli $conn): void {
    static $feito = false;
    if ($feito) return;
    $feito = true;

    

    // Aproveitar para limpar tokens antigos
    $conn->query("DELETE FROM tokens_lembrar WHERE expira_em < NOW()");
}

/**
 * Gera um token aleatório seguro, guarda o hash na BD e define o cookie.
 *
 * @param int    $user_id  ID do utilizador ou empresa
 * @param string $tipo     'aluno' | 'professor' | 'admin' | 'empresa'
 */
function emitir_cookie_lembrar(int $user_id, string $tipo): void {
    // Token aleatório de 256 bits em hexadecimal
    $token_raw  = bin2hex(random_bytes(TOKEN_BYTES));
    // Guardar apenas o hash bcrypt — nunca o token em claro
    $token_hash = password_hash($token_raw, PASSWORD_BCRYPT);

    $expira_ts  = time() + (COOKIE_DIAS * 24 * 60 * 60);
    $expira_sql = date('Y-m-d H:i:s', $expira_ts);

    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) return;
    $conn->set_charset('utf8mb4');

    garantir_tabela_tokens($conn);

    $stmt = $conn->prepare(
        "INSERT INTO tokens_lembrar (id_utilizador, tipo_conta, token_hash, expira_em)
         VALUES (?, ?, ?, ?)"
    );
    $stmt->bind_param("isss", $user_id, $tipo, $token_hash, $expira_sql);
    $stmt->execute();
    $stmt->close();
    $conn->close();

    // Definir o cookie HttpOnly — inacessível por JavaScript
    setcookie(COOKIE_NOME, $token_raw, [
        'expires'  => $expira_ts,
        'path'     => '/',
        'secure'   => false,      // true em produção com HTTPS
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
}

/**
 * Apaga o cookie "Lembrar-me" do browser.
 */
function apagar_cookie_lembrar(): void {
    setcookie(COOKIE_NOME, '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    unset($_COOKIE[COOKIE_NOME]);
}

/**
 * Remove todos os tokens de um utilizador da BD (usado no logout).
 * Invalida o "Lembrar-me" em todos os dispositivos.
 *
 * @param int    $user_id
 * @param string $tipo
 */
function revogar_tokens_lembrar(int $user_id, string $tipo): void {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) return;
    $conn->set_charset('utf8mb4');

    garantir_tabela_tokens($conn);

    $stmt = $conn->prepare(
        "DELETE FROM tokens_lembrar WHERE id_utilizador = ? AND tipo_conta = ?"
    );
    $stmt->bind_param("is", $user_id, $tipo);
    $stmt->execute();
    $stmt->close();
    $conn->close();
}

/**
 * Tenta restaurar a sessão a partir do cookie "Lembrar-me".
 * Se válido, recria a sessão e roda o token (emite novo, apaga antigo).
 *
 * @return bool  true se a sessão foi restaurada
 */
function restaurar_sessao_por_cookie(): bool {
    if (empty($_COOKIE[COOKIE_NOME])) return false;

    $token_raw = $_COOKIE[COOKIE_NOME];

    // Comprimento esperado: hex de TOKEN_BYTES = TOKEN_BYTES * 2 caracteres
    if (strlen($token_raw) !== TOKEN_BYTES * 2) {
        apagar_cookie_lembrar();
        return false;
    }

    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) return false;
    $conn->set_charset('utf8mb4');

    garantir_tabela_tokens($conn);

    // Buscar tokens válidos recentes para comparação
    $stmt = $conn->prepare(
        "SELECT id, id_utilizador, tipo_conta, token_hash
         FROM tokens_lembrar
         WHERE expira_em > NOW()
         ORDER BY criado_em DESC
         LIMIT 50"
    );
    $stmt->execute();
    $result = $stmt->get_result();

    $encontrado = null;
    while ($row = $result->fetch_assoc()) {
        // password_verify é timing-safe e compara token_raw com o hash bcrypt
        if (password_verify($token_raw, $row['token_hash'])) {
            $encontrado = $row;
            break;
        }
    }
    $stmt->close();

    if (!$encontrado) {
        apagar_cookie_lembrar();
        $conn->close();
        return false;
    }

    // Carregar dados actuais do utilizador
    $uid  = $encontrado['id_utilizador'];
    $tipo = $encontrado['tipo_conta'];

    if ($tipo === 'empresa') {
        $stmt = $conn->prepare(
            "SELECT id_empresa AS id, nome_empresa AS nome, email_contacto AS email
             FROM empresas WHERE id_empresa = ? AND estado = 'ativa'"
        );
    } else {
        $stmt = $conn->prepare(
            "SELECT id_utilizador AS id, nome_completo AS nome, email
             FROM utilizadores WHERE id_utilizador = ? AND ativo = 1"
        );
    }
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user) {
        // Conta foi desactivada — invalidar tudo
        apagar_cookie_lembrar();
        $del = $conn->prepare("DELETE FROM tokens_lembrar WHERE id = ?");
        $del->bind_param("i", $encontrado['id']);
        $del->execute();
        $del->close();
        $conn->close();
        return false;
    }

    // Rotação de token: apagar o antigo e emitir um novo
    // (se o token for roubado, o utilizador legítimo ao fazer pedido invalida-o)
    $del = $conn->prepare("DELETE FROM tokens_lembrar WHERE id = ?");
    $del->bind_param("i", $encontrado['id']);
    $del->execute();
    $del->close();
    $conn->close();

    // Reconstruir a sessão PHP
    $_SESSION['logged_in']  = true;
    $_SESSION['user_id']    = $user['id'];
    $_SESSION['user_nome']  = $user['nome'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_tipo']  = $tipo;
    $_SESSION['login_time'] = time();

    // Emitir novo token
    emitir_cookie_lembrar($user['id'], $tipo);

    return true;
}
