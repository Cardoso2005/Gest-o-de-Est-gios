<?php
require_once '../verificar_auth.php';
verificar_permissao('professor');
$user = obter_usuario_atual();
$nome = $user['nome']; $email = $user['email']; $id_utilizador = $user['id'];
$pagina_ativa = 'chat';
require_once '../config.php'; require_once '../icones.php';
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME); $conn->set_charset("utf8mb4");
$stmt = $conn->prepare("SELECT id_professor FROM professores WHERE id_utilizador=?");
$stmt->bind_param("i",$id_utilizador); $stmt->execute();
$prof = $stmt->get_result()->fetch_assoc(); $stmt->close();
$id_professor = $prof['id_professor'] ?? null;
$pendentes_horas = 0; $pendentes_relatorios = 0;

$estagios = [];
if ($id_professor) {
    $res = $conn->query("SELECT e.id_estagio, u.nome_completo AS nome_aluno FROM estagios e INNER JOIN alunos al ON e.id_aluno=al.id_aluno INNER JOIN utilizadores u ON al.id_utilizador=u.id_utilizador WHERE e.id_professor_orientador=$id_professor AND e.estado='em_curso' ORDER BY u.nome_completo ASC");
    while($r=$res->fetch_assoc()) $estagios[]=$r;
}
$conn->close();
$id_est_sel = intval($_GET['estagio'] ?? ($estagios[0]['id_estagio'] ?? 0));
$nome_aluno_sel = '';
foreach($estagios as $e) { if($e['id_estagio']==$id_est_sel) $nome_aluno_sel=$e['nome_aluno']; }
?>
<!DOCTYPE html><html lang="pt"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Chat - Professor FCT</title><link rel="stylesheet" href="../css/estilo.css">
<style>
.sidebar{background-color:#1a2e1a}.sidebar-header{background-color:#243824}
.menu-item:hover{background-color:rgba(39,174,96,0.1);border-left-color:#27ae60}
.menu-item.active{background-color:rgba(39,174,96,0.15);border-left-color:#27ae60}
.chat-wrapper{display:flex;height:calc(100vh - 150px);min-height:400px;background:white;border:1px solid #ecf0f1;border-radius:12px;overflow:hidden;}
.chat-sidebar{width:220px;flex-shrink:0;border-right:1px solid #ecf0f1;background:#f8f9fa;}
.chat-sidebar-titulo{padding:16px 18px;font-size:13px;font-weight:700;color:#6c757d;text-transform:uppercase;border-bottom:1px solid #ecf0f1;}
.chat-tab{padding:13px 18px;cursor:pointer;border-left:3px solid transparent;transition:background .15s;display:flex;align-items:center;gap:10px;font-size:14px;}
.chat-tab:hover{background:#ecf0f1}.chat-tab.active{background:white;border-left-color:#27ae60;font-weight:600;color:#27ae60;}
.chat-main{flex:1;display:flex;flex-direction:column;min-width:0;}
.chat-header{padding:16px 22px;border-bottom:1px solid #ecf0f1;display:flex;align-items:center;gap:12px;}
.chat-header h2{font-size:16px;color:#2c3e50;font-weight:700;}
.chat-mensagens{flex:1;overflow-y:auto;padding:20px;display:flex;flex-direction:column;gap:12px;background:#f8f9fa;}
.msg-bloco{display:flex;flex-direction:column;max-width:72%;}
.msg-bloco.minha{align-self:flex-end;align-items:flex-end;}.msg-bloco.deles{align-self:flex-start;align-items:flex-start;}
.msg-remetente{font-size:11px;color:#6c757d;margin-bottom:3px;}
.msg-bolha{padding:10px 14px;border-radius:14px;font-size:14px;line-height:1.5;word-break:break-word;}
.msg-bloco.minha .msg-bolha{background:#27ae60;color:white;border-bottom-right-radius:4px;}
.msg-bloco.deles .msg-bolha{background:white;color:#2c3e50;border:1px solid #dee2e6;border-bottom-left-radius:4px;}
.msg-hora{font-size:11px;color:#9ca3af;margin-top:3px;}
.chat-input-area{padding:16px 20px;border-top:1px solid #ecf0f1;display:flex;gap:10px;align-items:flex-end;}
.chat-input-area textarea{flex:1;padding:10px 14px;border:2px solid #dee2e6;border-radius:10px;font-family:inherit;font-size:14px;resize:none;max-height:120px;}
.chat-input-area textarea:focus{outline:none;border-color:#27ae60;}
.btn-enviar{padding:10px 18px;background:#27ae60;color:white;border:none;border-radius:10px;cursor:pointer;font-size:14px;font-weight:600;white-space:nowrap;}
.btn-enviar:hover{background:#1a8a4a;}.btn-enviar:disabled{opacity:.5;}
</style></head><body>
<?php include 'sidebar.php'; ?>
<main class="main-content" style="padding-bottom:0;">
<div class="page-header" style="margin-bottom:16px;"><h1>Chat com Alunos</h1></div>
<?php if(empty($estagios)): ?>
<div class="content-section"><div class="empty-state"><?php echo icone('email',48); ?><h3>Sem alunos em curso</h3></div></div>
<?php else: ?>
<div class="chat-wrapper">
  <div class="chat-sidebar">
    <div class="chat-sidebar-titulo">Alunos</div>
    <?php foreach($estagios as $e): ?>
    <div class="chat-tab <?php echo $e['id_estagio']==$id_est_sel?'active':''; ?>"
         onclick="location.href='chat.php?estagio=<?php echo $e['id_estagio']; ?>'">
        <?php echo icone('aluno',16); ?>
        <?php echo htmlspecialchars(mb_strimwidth($e['nome_aluno'],0,18,'…')); ?>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="chat-main">
    <div class="chat-header">
        <div style="width:10px;height:10px;border-radius:50%;background:#27ae60;flex-shrink:0;"></div>
        <div><h2><?php echo htmlspecialchars($nome_aluno_sel); ?></h2><p style="font-size:13px;color:#6c757d;">Aluno</p></div>
    </div>
    <div class="chat-mensagens" id="chatMensagens"><div style="text-align:center;color:#9ca3af;font-size:13px;padding:20px;">A carregar…</div></div>
    <div class="chat-input-area">
        <textarea id="inputMensagem" placeholder="Escreve uma mensagem…" rows="1"
                  onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();enviar();}"
                  oninput="this.style.height='auto';this.style.height=Math.min(this.scrollHeight,120)+'px'"></textarea>
        <button class="btn-enviar" id="btnEnviar" onclick="enviar()"><?php echo icone('seta-dir',16); ?> Enviar</button>
    </div>
  </div>
</div>
<script>
const ID_ESTAGIO=<?php echo $id_est_sel; ?>;
const MEU_ID=<?php echo $id_utilizador; ?>;
const API='../chat_api.php';
const TIPO='professor_aluno';
let ultimoId=0;
function htmlMsg(m){
    const minha=parseInt(m.remetente_id)===MEU_ID&&m.remetente_tipo==='professor';
    const texto=m.mensagem.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>');
    const rem=minha?'Tu':'Aluno';
    return `<div class="msg-bloco ${minha?'minha':'deles'}"><div class="msg-remetente">${rem}</div><div class="msg-bolha">${texto}</div><div class="msg-hora">${m.hora}</div></div>`;
}
async function carregar(inicial=false){
    const url=`${API}?acao=listar&id_estagio=${ID_ESTAGIO}&tipo_chat=${TIPO}`+(inicial?'':`&desde_id=${ultimoId}`);
    try{const r=await fetch(url);const d=await r.json();if(d.erro)return;
        const a=document.getElementById('chatMensagens');
        const nb=a.scrollTop+a.clientHeight>=a.scrollHeight-40;
        if(inicial){a.innerHTML=d.mensagens.length===0?'<div style="text-align:center;color:#9ca3af;font-size:13px;padding:40px;">Sem mensagens ainda.</div>':d.mensagens.map(htmlMsg).join('');}
        else if(d.mensagens.length>0){d.mensagens.forEach(m=>a.insertAdjacentHTML('beforeend',htmlMsg(m)));}
        if(d.mensagens.length>0){ultimoId=Math.max(...d.mensagens.map(m=>m.id_mensagem));if(inicial||nb)a.scrollTop=a.scrollHeight;}
    }catch(e){}
}
async function enviar(){
    const inp=document.getElementById('inputMensagem');const txt=inp.value.trim();if(!txt)return;
    document.getElementById('btnEnviar').disabled=true;inp.disabled=true;
    try{const fd=new FormData();fd.append('acao','enviar');fd.append('id_estagio',ID_ESTAGIO);fd.append('tipo_chat',TIPO);fd.append('mensagem',txt);
        const r=await fetch(API,{method:'POST',body:fd});const d=await r.json();
        if(d.ok){inp.value='';inp.style.height='auto';await carregar(false);}
    }catch(e){}
    document.getElementById('btnEnviar').disabled=false;inp.disabled=false;inp.focus();
}
carregar(true);setInterval(()=>carregar(false),5000);
</script>
<?php endif; ?>
</main><?php include '../cookie_banner.php'; ?>
</body></html>
