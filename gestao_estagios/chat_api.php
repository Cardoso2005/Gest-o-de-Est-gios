<?php
/**
 * CHAT_API.PHP — API JSON para o sistema de mensagens
 *
 * Endpoints (via GET ?acao=):
 *   listar   — devolve mensagens de uma conversa (paginadas)
 *   enviar   — POST, guarda nova mensagem
 *   marcar   — marca mensagens como lidas
 *
 * Uma "conversa" é identificada pelo par (id_estagio, tipo_chat).
 * tipo_chat:
 *   'empresa_aluno'   — entre a empresa e o aluno do estágio
 *   'professor_aluno' — entre o professor e o aluno do estágio
 *
 * Segurança: apenas os participantes do estágio podem ler/enviar.
 */

require_once 'verificar_auth.php';
require_once 'config.php';

// Responder sempre em JSON
header('Content-Type: application/json; charset=utf-8');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    echo json_encode(['erro' => 'Sem ligação à base de dados']);
    exit;
}
$conn->set_charset("utf8mb4");


$user     = obter_usuario_atual();
$uid      = $user['id'];
$tipo     = $user['tipo'];
$acao     = $_GET['acao'] ?? $_POST['acao'] ?? '';
$id_est   = intval($_GET['id_estagio'] ?? $_POST['id_estagio'] ?? 0);
$tipo_ch  = $_GET['tipo_chat']  ?? $_POST['tipo_chat'] ?? '';

// Validar tipo_chat
if (!in_array($tipo_ch, ['empresa_aluno','professor_aluno'], true)) {
    echo json_encode(['erro' => 'tipo_chat inválido']);
    exit;
}

/**
 * Verifica que o utilizador tem acesso a esta conversa.
 * Devolve true se pertencer ao estágio com o papel certo.
 */
function tem_acesso(mysqli $conn, int $id_est, string $tipo_ch, int $uid, string $tipo): bool {
    if ($tipo === 'aluno') {
        $stmt = $conn->prepare(
            "SELECT e.id_estagio FROM estagios e
             INNER JOIN alunos a ON e.id_aluno = a.id_aluno
             WHERE e.id_estagio = ? AND a.id_utilizador = ?
             LIMIT 1"
        );
        $stmt->bind_param("ii", $id_est, $uid);
        $stmt->execute();
        $ok = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $ok;
    }
    if ($tipo === 'empresa' && $tipo_ch === 'empresa_aluno') {
        $stmt = $conn->prepare("SELECT id_estagio FROM estagios WHERE id_estagio=? AND id_empresa=? LIMIT 1");
        $stmt->bind_param("ii", $id_est, $uid);
        $stmt->execute();
        $ok = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $ok;
    }
    if ($tipo === 'professor' && $tipo_ch === 'professor_aluno') {
        $stmt = $conn->prepare(
            "SELECT e.id_estagio FROM estagios e
             INNER JOIN professores p ON e.id_professor_orientador = p.id_professor
             WHERE e.id_estagio = ? AND p.id_utilizador = ?
             LIMIT 1"
        );
        $stmt->bind_param("ii", $id_est, $uid);
        $stmt->execute();
        $ok = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $ok;
    }
    if ($tipo === 'admin') return true; // Admins têm acesso total
    return false;
}

if (!$id_est || !tem_acesso($conn, $id_est, $tipo_ch, $uid, $tipo)) {
    echo json_encode(['erro' => 'Acesso negado']);
    exit;
}

// ── LISTAR mensagens ──────────────────────────────────────────────────────────
if ($acao === 'listar') {
    $desde = intval($_GET['desde_id'] ?? 0); // Apenas mensagens mais recentes que este ID

    if ($desde > 0) {
        $stmt = $conn->prepare(
            "SELECT id_mensagem, remetente_id, remetente_tipo, mensagem, lida,
                    DATE_FORMAT(enviado_em, '%d/%m %H:%i') AS hora
             FROM chat_mensagens
             WHERE id_estagio = ? AND tipo_chat = ? AND id_mensagem > ?
             ORDER BY id_mensagem ASC"
        );
        $stmt->bind_param("isi", $id_est, $tipo_ch, $desde);
    } else {
        // Primeiros 60 para carregar o histórico inicial
        $stmt = $conn->prepare(
            "SELECT id_mensagem, remetente_id, remetente_tipo, mensagem, lida,
                    DATE_FORMAT(enviado_em, '%d/%m %H:%i') AS hora
             FROM chat_mensagens
             WHERE id_estagio = ? AND tipo_chat = ?
             ORDER BY id_mensagem DESC
             LIMIT 60"
        );
        $stmt->bind_param("is", $id_est, $tipo_ch);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $msgs = [];
    while ($m = $res->fetch_assoc()) $msgs[] = $m;
    $stmt->close();

    // Se foi busca inicial, inverter para ordem cronológica
    if (!$desde) $msgs = array_reverse($msgs);

    // Marcar como lidas as mensagens que não são deste utilizador
    $conn->query(
        "UPDATE chat_mensagens SET lida=1
         WHERE id_estagio=$id_est AND tipo_chat='" . $conn->real_escape_string($tipo_ch) . "'
         AND remetente_id != $uid AND lida = 0"
    );

    echo json_encode(['mensagens' => $msgs, 'uid' => $uid]);
    exit;
}

// ── ENVIAR mensagem ───────────────────────────────────────────────────────────
if ($acao === 'enviar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $texto = trim($_POST['mensagem'] ?? '');
    if (empty($texto)) {
        echo json_encode(['erro' => 'Mensagem vazia']);
        exit;
    }
    if (mb_strlen($texto) > 2000) {
        echo json_encode(['erro' => 'Mensagem demasiado longa (máx. 2000 caracteres)']);
        exit;
    }

    $stmt = $conn->prepare(
        "INSERT INTO chat_mensagens (id_estagio, tipo_chat, remetente_id, remetente_tipo, mensagem)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("isiss", $id_est, $tipo_ch, $uid, $tipo, $texto);

    if ($stmt->execute()) {
        $id_novo = $conn->insert_id;
        echo json_encode(['ok' => true, 'id_mensagem' => $id_novo]);
    } else {
        echo json_encode(['erro' => 'Erro ao guardar']);
    }
    $stmt->close();
    exit;
}

// ── CONTAR não lidas ──────────────────────────────────────────────────────────
if ($acao === 'nao_lidas') {
    $res = $conn->query(
        "SELECT COUNT(*) AS t FROM chat_mensagens
         WHERE id_estagio=$id_est AND tipo_chat='" . $conn->real_escape_string($tipo_ch) . "'
         AND remetente_id != $uid AND lida = 0"
    );
    $total = $res->fetch_assoc()['t'];
    echo json_encode(['nao_lidas' => $total]);
    exit;
}

echo json_encode(['erro' => 'Ação desconhecida']);
$conn->close();
