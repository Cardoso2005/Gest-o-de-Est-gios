<?php
session_start();
require_once "config.php";
$mensagem = ""; $tipo_msg = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["email"])) {
    $email = trim(strtolower($_POST["email"]));
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensagem = "Introduz um email valido.";
        $tipo_msg = "erro";
    } else {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $conn->set_charset("utf8mb4");
        $existe = false;

        $s = $conn->prepare("SELECT id_utilizador FROM utilizadores WHERE email = ? AND ativo = 1 LIMIT 1");
        $s->bind_param("s", $email); $s->execute(); $s->store_result();
        if ($s->num_rows > 0) $existe = true;
        $s->close();

        if (!$existe) {
            $s2 = $conn->prepare("SELECT id_empresa FROM empresas WHERE email_contacto = ? AND (estado IS NULL OR estado = \"ativa\") LIMIT 1");
            $s2->bind_param("s", $email); $s2->execute(); $s2->store_result();
            if ($s2->num_rows > 0) $existe = true;
            $s2->close();
        }
        $conn->close();

        // Mesma mensagem independentemente de o email existir (seguranca)
        $mensagem = "Se esse email estiver registado no sistema, receberas instrucoes para recuperar a password. Se nao receberes nada, contacta a escola diretamente.";
        $tipo_msg = "sucesso";
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Recuperar Password &mdash; Gestao FCT</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@2.44.0/tabler-icons.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
:root{--fonte:"DM Sans",system-ui,sans-serif;--azul:#2563eb;--azul-fundo:#0f172a;--cinza-50:#f9fafb;--cinza-100:#f3f4f6;--cinza-200:#e5e7eb;--cinza-400:#9ca3af;--cinza-600:#4b5563;--cinza-800:#1f2937;--vermelho:#dc2626;--verde:#16a34a}
html,body{height:100%;font-family:var(--fonte);background:var(--cinza-50)}
.pagina{display:flex;min-height:100vh}
.painel-esquerdo{width:420px;flex-shrink:0;background:var(--azul-fundo);background-image:radial-gradient(ellipse at 20% 20%,rgba(37,99,235,.35) 0%,transparent 60%),radial-gradient(ellipse at 80% 80%,rgba(30,58,95,.6) 0%,transparent 60%);display:flex;flex-direction:column;padding:2.5rem 2rem;position:relative;overflow:hidden}
.logo-topo{display:flex;align-items:center;gap:.75rem;margin-bottom:3rem;position:relative;z-index:1}
.logo-icone{width:2.5rem;height:2.5rem;background:var(--azul);border-radius:.75rem;display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.2rem}
.logo-nome{font-size:1rem;font-weight:700;color:#fff;line-height:1.2}
.logo-nome span{display:block;font-size:.75rem;color:rgba(255,255,255,.5);font-weight:400}
.esquerdo-titulo{position:relative;z-index:1;flex:1;display:flex;flex-direction:column;justify-content:center}
.esquerdo-titulo h1{font-size:1.875rem;font-weight:800;color:#fff;line-height:1.2;margin-bottom:1rem}
.esquerdo-titulo p{font-size:.9375rem;color:rgba(255,255,255,.65);line-height:1.6;margin-bottom:2rem}
.passos{display:flex;flex-direction:column;gap:1rem}
.passo{display:flex;align-items:flex-start;gap:.875rem;color:rgba(255,255,255,.7);font-size:.875rem;line-height:1.5}
.passo-num{width:1.75rem;height:1.75rem;background:rgba(37,99,235,.4);border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;color:#93c5fd;font-size:.8125rem;flex-shrink:0;margin-top:1px}
.esquerdo-rodape{position:relative;z-index:1;margin-top:2.5rem}
.link-voltar{display:flex;align-items:center;gap:.5rem;font-size:.875rem;color:rgba(255,255,255,.6);text-decoration:none;transition:color .2s}
.link-voltar:hover{color:#fff}
.painel-direito{flex:1;display:flex;align-items:center;justify-content:center;padding:2rem;background:var(--cinza-50)}
.caixa{width:100%;max-width:420px}
.caixa-cabecalho{margin-bottom:2rem}
.caixa-cabecalho h2{font-size:1.625rem;font-weight:800;color:var(--cinza-800);margin-bottom:.375rem}
.caixa-cabecalho p{font-size:.9375rem;color:var(--cinza-600)}
.alerta{padding:.875rem 1rem;border-radius:.75rem;font-size:.875rem;font-weight:500;display:flex;align-items:flex-start;gap:.625rem;margin-bottom:1.5rem;animation:entrar .25s ease}
@keyframes entrar{from{opacity:0;transform:translateY(-8px)}to{opacity:1;transform:translateY(0)}}
.alerta-erro{background:#fef2f2;color:var(--vermelho);border:1px solid #fecaca}
.alerta-sucesso{background:#f0fdf4;color:var(--verde);border:1px solid #bbf7d0}
.alerta i{font-size:1.1rem;flex-shrink:0;margin-top:1px}
.campo-grupo{margin-bottom:1.25rem}
.campo-rotulo{display:block;font-size:.875rem;font-weight:600;color:var(--cinza-800);margin-bottom:.5rem}
.campo-input-wrapper{position:relative}
.campo-icone{position:absolute;left:.875rem;top:50%;transform:translateY(-50%);color:var(--cinza-400);font-size:1.05rem;pointer-events:none}
.campo-input-wrapper input{width:100%;padding:.75rem .875rem .75rem 2.5rem;background:var(--cinza-100);border:1.5px solid var(--cinza-200);border-radius:.75rem;font-family:var(--fonte);font-size:.9375rem;color:var(--cinza-800);transition:border-color .2s,box-shadow .2s,background .2s}
.campo-input-wrapper input:focus{outline:none;background:#fff;border-color:var(--azul);box-shadow:0 0 0 3px rgba(37,99,235,.12)}
.campo-input-wrapper input::placeholder{color:var(--cinza-400)}
.aviso-contacto{font-size:.8125rem;color:var(--cinza-600);line-height:1.5;margin-bottom:1.5rem;padding:.75rem 1rem;background:var(--cinza-100);border-radius:.75rem;border-left:3px solid var(--azul)}
.btn-enviar{width:100%;padding:.875rem;background:var(--azul);color:#fff;border:none;border-radius:.75rem;font-family:var(--fonte);font-size:1rem;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:.5rem;transition:background .2s,transform .15s;box-shadow:0 4px 14px rgba(37,99,235,.3)}
.btn-enviar:hover{background:#1d4ed8;transform:translateY(-1px)}
.btn-enviar:disabled{opacity:.6;cursor:not-allowed;transform:none}
.link-login{text-align:center;margin-top:1.5rem;font-size:.875rem;color:var(--cinza-600)}
.link-login a{color:var(--azul);font-weight:700;text-decoration:none}
.link-login a:hover{text-decoration:underline}
@media(max-width:768px){.painel-esquerdo{display:none}.painel-direito{padding:1.5rem}}
</style>
</head>
<body>
<div class="pagina">

  <!-- PAINEL ESQUERDO -->
  <div class="painel-esquerdo">
    <div class="logo-topo">
      <div class="logo-icone"><i class="ti ti-school"></i></div>
      <div class="logo-nome">Gestao FCT <span>Escola Secundaria de Peniche</span></div>
    </div>
    <div class="esquerdo-titulo">
      <h1>Recuperar password</h1>
      <p>Esqueceste a password? Segue os passos para voltares a ter acesso.</p>
      <div class="passos">
        <div class="passo">
          <div class="passo-num">1</div>
          <div>Introduz o email da tua conta</div>
        </div>
        <div class="passo">
          <div class="passo-num">2</div>
          <div>Receberas um email com instrucoes de recuperacao</div>
        </div>
        <div class="passo">
          <div class="passo-num">3</div>
          <div>Segue o link no email para definires uma nova password</div>
        </div>
      </div>
    </div>
    <div class="esquerdo-rodape">
      <a href="login.php" class="link-voltar">
        <i class="ti ti-arrow-left"></i> Voltar ao login
      </a>
    </div>
  </div>

  <!-- PAINEL DIREITO -->
  <div class="painel-direito">
    <div class="caixa">
      <div class="caixa-cabecalho">
        <h2>Recuperar password</h2>
        <p>Introduz o email associado a tua conta.</p>
      </div>

      <?php if ($mensagem): ?>
        <?php $icone = ($tipo_msg === 'sucesso') ? 'ti-circle-check' : 'ti-alert-circle'; ?>
        <div class="alerta alerta-<?= $tipo_msg ?>">
          <i class="ti <?= $icone ?>"></i>
          <?= htmlspecialchars($mensagem) ?>
        </div>
      <?php endif; ?>

      <?php if ($tipo_msg !== 'sucesso'): ?>
      <form method="POST" action="recuperar_password.php" novalidate>
        <div class="campo-grupo">
          <label class="campo-rotulo" for="email">Email da conta</label>
          <div class="campo-input-wrapper">
            <i class="ti ti-mail campo-icone"></i>
            <input type="email" id="email" name="email" placeholder="o.teu@email.pt" required autocomplete="email">
          </div>
        </div>

        <div class="aviso-contacto">
          <i class="ti ti-info-circle" style="margin-right:6px"></i>
          Se nao receberes o email em alguns minutos, verifica o spam ou contacta a escola.
        </div>

        <button type="submit" class="btn-enviar" id="btnEnviar">
          <i class="ti ti-send"></i> Enviar instrucoes
        </button>
      </form>
      <?php else: ?>
        <a href="login.php" class="btn-enviar" style="text-decoration:none;margin-top:.5rem">
          <i class="ti ti-login"></i> Voltar ao login
        </a>
      <?php endif; ?>

      <div class="link-login">
        Lembras-te da password? <a href="login.php">Entra aqui</a>
      </div>
    </div>
  </div>
</div>
<script>
document.querySelector('form') && document.querySelector('form').addEventListener('submit', function() {
  var btn = document.getElementById('btnEnviar');
  btn.disabled = true;
  btn.innerHTML = '<i class="ti ti-loader-2" style="animation:spin .8s linear infinite"></i> A enviar...';
});
</script>
<style>@keyframes spin{to{transform:rotate(360deg)}}</style>
<?php include 'cookie_consent.php'; ?>
<?php include 'cookie_banner.php'; ?>
</body>
</html>