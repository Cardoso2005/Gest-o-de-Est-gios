<?php
/**
 * CHAT.PHP — Painel do Aluno
 *
 * Ecrã de chat com dois separadores:
 *   - Chat com a Empresa
 *   - Chat com o Professor Orientador
 *
 * As mensagens são actualizadas a cada 5 segundos via AJAX
 * (polling leve — não requer WebSockets).
 */

require_once '../verificar_auth.php';
verificar_permissao('aluno');

$user          = obter_usuario_atual();
$nome          = $user['nome'];
$email         = $user['email'];
$id_utilizador = $user['id'];
$pagina_ativa  = 'chat';

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");

// Estágio activo do aluno
$stmt = $conn->prepare(
    "SELECT e.id_estagio, emp.nome_empresa, u.nome_completo AS nome_professor
     FROM estagios e
     INNER JOIN alunos al ON e.id_aluno = al.id_aluno
     INNER JOIN empresas emp ON e.id_empresa = emp.id_empresa
     INNER JOIN professores p ON e.id_professor_orientador = p.id_professor
     INNER JOIN utilizadores u ON p.id_utilizador = u.id_utilizador
     WHERE al.id_utilizador = ? AND e.estado = 'em_curso'
     LIMIT 1"
);
$stmt->bind_param("i", $id_utilizador);
$stmt->execute();
$estagio = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat - Gestão FCT</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        /* ── Layout do chat ──────────────────────────────────────── */
        .chat-wrapper {
            display: flex;
            height: calc(100vh - 140px);
            min-height: 400px;
            background: white;
            border: 1px solid #ecf0f1;
            border-radius: 12px;
            overflow: hidden;
        }

        /* Painel lateral com os dois chats */
        .chat-sidebar {
            width: 220px;
            flex-shrink: 0;
            border-right: 1px solid #ecf0f1;
            background: #f8f9fa;
            display: flex;
            flex-direction: column;
        }
        .chat-sidebar-titulo {
            padding: 16px 18px;
            font-size: 13px;
            font-weight: 700;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: .5px;
            border-bottom: 1px solid #ecf0f1;
        }
        .chat-tab {
            padding: 14px 18px;
            cursor: pointer;
            border-left: 3px solid transparent;
            transition: background .15s;
            display: flex; align-items: center; gap: 10px;
        }
        .chat-tab:hover { background: #ecf0f1; }
        .chat-tab.active {
            background: white;
            border-left-color: #2563eb;
            font-weight: 600;
            color: #2563eb;
        }
        .chat-tab-nome { font-size: 14px; flex: 1; }
        .chat-badge {
            background: #dc2626; color: white;
            font-size: 11px; font-weight: 700;
            padding: 1px 7px; border-radius: 10px;
            display: none;
        }

        /* Área principal do chat */
        .chat-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        .chat-header {
            padding: 16px 22px;
            border-bottom: 1px solid #ecf0f1;
            display: flex; align-items: center; gap: 12px;
        }
        .chat-header h2 { font-size: 16px; color: #2c3e50; font-weight: 700; }
        .chat-header p  { font-size: 13px; color: #6c757d; margin-top: 2px; }
        .chat-status {
            width: 10px; height: 10px; border-radius: 50%;
            background: #27ae60; flex-shrink: 0;
        }

        /* Mensagens */
        .chat-mensagens {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            background: #f8f9fa;
        }

        .msg-bloco {
            display: flex;
            flex-direction: column;
            max-width: 72%;
        }
        .msg-bloco.minha { align-self: flex-end; align-items: flex-end; }
        .msg-bloco.deles  { align-self: flex-start; align-items: flex-start; }

        .msg-remetente { font-size: 11px; color: #6c757d; margin-bottom: 3px; }

        .msg-bolha {
            padding: 10px 14px;
            border-radius: 14px;
            font-size: 14px;
            line-height: 1.5;
            word-break: break-word;
        }
        .msg-bloco.minha .msg-bolha {
            background: #2563eb;
            color: white;
            border-bottom-right-radius: 4px;
        }
        .msg-bloco.deles .msg-bolha {
            background: white;
            color: #2c3e50;
            border: 1px solid #dee2e6;
            border-bottom-left-radius: 4px;
        }

        .msg-hora { font-size: 11px; color: #9ca3af; margin-top: 3px; }

        /* Campo de envio */
        .chat-input-area {
            padding: 16px 20px;
            border-top: 1px solid #ecf0f1;
            display: flex; gap: 10px; align-items: flex-end;
        }
        .chat-input-area textarea {
            flex: 1;
            padding: 10px 14px;
            border: 2px solid #dee2e6;
            border-radius: 10px;
            font-family: inherit;
            font-size: 14px;
            resize: none;
            max-height: 120px;
            overflow-y: auto;
            line-height: 1.4;
        }
        .chat-input-area textarea:focus { outline: none; border-color: #2563eb; }
        .btn-enviar {
            padding: 10px 18px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: background .15s;
            display: flex; align-items: center; gap: 6px;
            white-space: nowrap;
        }
        .btn-enviar:hover { background: #1d4ed8; }
        .btn-enviar:disabled { opacity: .5; cursor: not-allowed; }

        .sem-estagio { padding: 60px 20px; text-align: center; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content" style="padding-bottom:0;">
    <div class="page-header" style="margin-bottom:16px;">
        <h1>Chat</h1>
        <p>Comunica com a empresa e o teu professor orientador</p>
    </div>

    <?php if (!$estagio): ?>
        <div class="content-section">
            <div class="sem-estagio empty-state">
                <?php echo icone('email', 48); ?>
                <h3>Sem estágio activo</h3>
                <p>O chat fica disponível quando tiveres um estágio em curso.</p>
            </div>
        </div>
    <?php else: ?>

    <div class="chat-wrapper">

        <!-- Painel lateral: escolher com quem falar -->
        <div class="chat-sidebar">
            <div class="chat-sidebar-titulo">Conversas</div>

            <div class="chat-tab active" id="tab-empresa"
                 onclick="mudarChat('empresa_aluno', '<?php echo htmlspecialchars(addslashes($estagio['nome_empresa'])); ?>', this)">
                <?php echo icone('empresa', 18); ?>
                <span class="chat-tab-nome"><?php echo htmlspecialchars(mb_strimwidth($estagio['nome_empresa'], 0, 18, '…')); ?></span>
                <span class="chat-badge" id="badge-empresa">0</span>
            </div>

            <div class="chat-tab" id="tab-professor"
                 onclick="mudarChat('professor_aluno', '<?php echo htmlspecialchars(addslashes($estagio['nome_professor'])); ?>', this)">
                <?php echo icone('professor', 18); ?>
                <span class="chat-tab-nome"><?php echo htmlspecialchars(mb_strimwidth($estagio['nome_professor'], 0, 18, '…')); ?></span>
                <span class="chat-badge" id="badge-professor">0</span>
            </div>
        </div>

        <!-- Área principal -->
        <div class="chat-main">
            <div class="chat-header">
                <div class="chat-status"></div>
                <div>
                    <h2 id="chatNome"><?php echo htmlspecialchars($estagio['nome_empresa']); ?></h2>
                    <p id="chatSub">Empresa de acolhimento</p>
                </div>
            </div>

            <div class="chat-mensagens" id="chatMensagens">
                <div style="text-align:center; color:#9ca3af; font-size:13px; padding:20px;">
                    A carregar mensagens…
                </div>
            </div>

            <div class="chat-input-area">
                <textarea id="inputMensagem" placeholder="Escreve uma mensagem…"
                          rows="1"
                          onkeydown="if(event.key==='Enter' && !event.shiftKey){event.preventDefault();enviarMensagem();}"
                          oninput="this.style.height='auto';this.style.height=Math.min(this.scrollHeight,120)+'px'"></textarea>
                <button class="btn-enviar" id="btnEnviar" onclick="enviarMensagem()">
                    <?php echo icone('seta-dir', 16); ?>
                    Enviar
                </button>
            </div>
        </div>
    </div>

    <script>
    const ID_ESTAGIO = <?php echo $estagio['id_estagio']; ?>;
    const MEU_ID     = <?php echo $id_utilizador; ?>;
    const API        = '../chat_api.php';

    let tipoChatActual = 'empresa_aluno';
    let ultimoId       = 0;       // ID da última mensagem carregada
    let pollingTimer   = null;

    /** Formata uma mensagem e devolve o HTML */
    function htmlMensagem(m) {
        const minha = parseInt(m.remetente_id) === MEU_ID;
        const lado  = minha ? 'minha' : 'deles';
        const texto = m.mensagem.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>');
        const rem   = minha ? 'Tu' : ({empresa:'Empresa', professor:'Professor', admin:'Administrador'}[m.remetente_tipo] || m.remetente_tipo);
        return `
            <div class="msg-bloco ${lado}">
                <div class="msg-remetente">${rem}</div>
                <div class="msg-bolha">${texto}</div>
                <div class="msg-hora">${m.hora}</div>
            </div>`;
    }

    /** Carrega mensagens iniciais ou novas (polling) */
    async function carregarMensagens(inicial = false) {
        const url = `${API}?acao=listar&id_estagio=${ID_ESTAGIO}&tipo_chat=${tipoChatActual}` +
                    (inicial ? '' : `&desde_id=${ultimoId}`);
        try {
            const r    = await fetch(url);
            const data = await r.json();
            if (data.erro) return;

            const area = document.getElementById('chatMensagens');
            const noFundo = area.scrollTop + area.clientHeight >= area.scrollHeight - 40;

            if (inicial) {
                area.innerHTML = data.mensagens.length === 0
                    ? '<div style="text-align:center;color:#9ca3af;font-size:13px;padding:40px;">Sem mensagens ainda. Começa a conversa!</div>'
                    : data.mensagens.map(htmlMensagem).join('');
            } else if (data.mensagens.length > 0) {
                // Remover placeholder se existir
                const ph = area.querySelector('[data-placeholder]');
                if (ph) ph.remove();
                data.mensagens.forEach(m => area.insertAdjacentHTML('beforeend', htmlMensagem(m)));
            }

            // Actualizar último ID e scroll
            if (data.mensagens.length > 0) {
                ultimoId = Math.max(...data.mensagens.map(m => m.id_mensagem));
                if (inicial || noFundo) area.scrollTop = area.scrollHeight;
            }
        } catch (e) {
            // Falha silenciosa — voltará a tentar no próximo intervalo
        }
    }

    /** Envia uma nova mensagem */
    async function enviarMensagem() {
        const input = document.getElementById('inputMensagem');
        const texto = input.value.trim();
        if (!texto) return;

        const btn = document.getElementById('btnEnviar');
        btn.disabled = true;
        input.disabled = true;

        try {
            const fd = new FormData();
            fd.append('acao',       'enviar');
            fd.append('id_estagio', ID_ESTAGIO);
            fd.append('tipo_chat',  tipoChatActual);
            fd.append('mensagem',   texto);

            const r    = await fetch(API, { method: 'POST', body: fd });
            const data = await r.json();

            if (data.ok) {
                input.value = '';
                input.style.height = 'auto';
                // Carregar imediatamente para mostrar a mensagem enviada
                await carregarMensagens(false);
            }
        } catch (e) { /* falha silenciosa */ }

        btn.disabled  = false;
        input.disabled = false;
        input.focus();
    }

    /** Muda de conversa (empresa ↔ professor) */
    function mudarChat(tipo, nomeInterlocutor, tabEl) {
        tipoChatActual = tipo;
        ultimoId       = 0;

        // Actualizar UI do tab
        document.querySelectorAll('.chat-tab').forEach(t => t.classList.remove('active'));
        tabEl.classList.add('active');

        // Actualizar cabeçalho
        document.getElementById('chatNome').textContent = nomeInterlocutor;
        document.getElementById('chatSub').textContent  =
            tipo === 'empresa_aluno' ? 'Empresa de acolhimento' : 'Professor Orientador';

        // Carregar mensagens
        document.getElementById('chatMensagens').innerHTML =
            '<div style="text-align:center;color:#9ca3af;font-size:13px;padding:20px;">A carregar…</div>';
        carregarMensagens(true);
    }

    /** Inicia polling a cada 5 segundos */
    function iniciarPolling() {
        clearInterval(pollingTimer);
        pollingTimer = setInterval(() => carregarMensagens(false), 5000);
    }

    // Arrancar
    carregarMensagens(true);
    iniciarPolling();
    document.getElementById('inputMensagem').focus();
    </script>

    <?php endif; ?>
</main>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
