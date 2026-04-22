<?php
if (session_status() === PHP_SESSION_NONE) session_start();

// Se já há sessão activa, redirecionar directamente
if (!empty($_SESSION['logged_in'])) {
    $tipo = $_SESSION['user_tipo'] ?? '';
    if ($tipo === 'aluno')     { header('Location: aluno/dashboard.php');     exit; }
    if ($tipo === 'professor') { header('Location: professor/dashboard.php'); exit; }
    if ($tipo === 'admin')     { header('Location: admin/dashboard.php');     exit; }
    if ($tipo === 'empresa')   { header('Location: empresa/dashboard.php');   exit; }
}

// Se há cookie "Lembrar-me" mas não há sessão, restaurar e redirecionar
if (!empty($_COOKIE['fct_lembrar'])) {
    require_once 'cookies.php';
    if (restaurar_sessao_por_cookie()) {
        $tipo = $_SESSION['user_tipo'] ?? '';
        if ($tipo === 'aluno')     { header('Location: aluno/dashboard.php');     exit; }
        if ($tipo === 'professor') { header('Location: professor/dashboard.php'); exit; }
        if ($tipo === 'admin')     { header('Location: admin/dashboard.php');     exit; }
        if ($tipo === 'empresa')   { header('Location: empresa/dashboard.php');   exit; }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrar — Gestão FCT</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@2.44.0/tabler-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        :root {
            --fonte: 'DM Sans', system-ui, sans-serif;
            --azul: #2563eb; --azul-escuro: #1e3a5f; --azul-fundo: #0f172a;
            --cinza-50: #f9fafb; --cinza-100: #f3f4f6; --cinza-200: #e5e7eb;
            --cinza-400: #9ca3af; --cinza-600: #4b5563; --cinza-800: #1f2937;
            --vermelho: #dc2626; --verde: #16a34a;
        }
        html, body { height:100%; font-family:var(--fonte); background:var(--cinza-50); color:var(--cinza-800); }

        .pagina { display:flex; min-height:100vh; }

        /* ── PAINEL ESQUERDO ── */
        .painel-esquerdo {
            width: 420px; flex-shrink: 0;
            background: var(--azul-fundo);
            background-image:
                radial-gradient(ellipse at 20% 20%, rgba(37,99,235,.35) 0%, transparent 60%),
                radial-gradient(ellipse at 80% 80%, rgba(30,58,95,.6) 0%, transparent 60%);
            display:flex; flex-direction:column; padding:2.5rem 2rem;
            position:relative; overflow:hidden;
        }
        .painel-esquerdo::before {
            content:''; position:absolute; inset:0; pointer-events:none;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/svg%3E");
        }
        .logo-topo {
            display:flex; align-items:center; gap:.75rem;
            margin-bottom:3rem; position:relative; z-index:1;
        }
        .logo-icone {
            width:2.5rem; height:2.5rem; background:var(--azul);
            border-radius:.75rem; display:flex; align-items:center; justify-content:center;
            color:#fff; font-size:1.2rem;
        }
        .logo-nome { font-size:1rem; font-weight:700; color:#fff; line-height:1.2; }
        .logo-nome span { display:block; font-size:.75rem; font-weight:400; color:rgba(255,255,255,.5); }

        .esquerdo-titulo {
            position:relative; z-index:1; flex:1;
            display:flex; flex-direction:column; justify-content:center;
        }
        .esquerdo-titulo h1 {
            font-size:1.875rem; font-weight:800; color:#fff; line-height:1.2; margin-bottom:1rem;
        }
        .esquerdo-titulo p {
            font-size:.9375rem; color:rgba(255,255,255,.65); line-height:1.6; margin-bottom:2.5rem;
        }

        .info-cards { display:flex; flex-direction:column; gap:.75rem; }
        .info-card {
            display:flex; align-items:center; gap:.875rem;
            padding:.875rem 1rem;
            background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.1);
            border-radius:.875rem; transition:background .2s;
        }
        .info-card:hover { background:rgba(255,255,255,.1); }
        .info-card-icone {
            width:2.25rem; height:2.25rem; border-radius:.625rem;
            display:flex; align-items:center; justify-content:center;
            font-size:1.05rem; flex-shrink:0;
        }
        .icone-aluno     { background:rgba(37,99,235,.25);  color:#93c5fd; }
        .icone-professor { background:rgba(22,163,74,.25);  color:#86efac; }
        .icone-empresa   { background:rgba(180,83,9,.25);   color:#fcd34d; }
        .info-card-texto h4 { font-size:.8125rem; font-weight:700; color:#fff; margin-bottom:2px; }
        .info-card-texto p  { font-size:.75rem; color:rgba(255,255,255,.5); margin:0; }

        .esquerdo-rodape { position:relative; z-index:1; margin-top:2.5rem; }
        .link-registo {
            display:flex; align-items:center; gap:.5rem;
            font-size:.875rem; color:rgba(255,255,255,.6); text-decoration:none; transition:color .2s;
        }
        .link-registo:hover { color:#fff; }

        /* ── PAINEL DIREITO ── */
        .painel-direito {
            flex:1; display:flex; align-items:center; justify-content:center;
            padding:2rem; background:var(--cinza-50);
        }
        .caixa-login { width:100%; max-width:420px; }

        .caixa-cabecalho { margin-bottom:2rem; }
        .caixa-cabecalho h2 { font-size:1.625rem; font-weight:800; color:var(--cinza-800); margin-bottom:.375rem; }
        .caixa-cabecalho p  { font-size:.9375rem; color:var(--cinza-600); }

        /* Alertas */
        .alerta {
            padding:.875rem 1rem; border-radius:.75rem; font-size:.875rem; font-weight:500;
            display:flex; align-items:flex-start; gap:.625rem; margin-bottom:1.5rem;
            animation: entrar .25s ease;
        }
        @keyframes entrar { from{opacity:0;transform:translateY(-8px)} to{opacity:1;transform:translateY(0)} }
        .alerta-erro    { background:#fef2f2; color:var(--vermelho); border:1px solid #fecaca; }
        .alerta-sucesso { background:#f0fdf4; color:var(--verde);    border:1px solid #bbf7d0; }
        .alerta-aviso   { background:#fffbeb; color:#92400e;         border:1px solid #fde68a; }
        .alerta i { font-size:1.1rem; flex-shrink:0; margin-top:1px; }

        /* Campos */
        .campo-grupo { margin-bottom:1.25rem; }
        .campo-rotulo { display:block; font-size:.875rem; font-weight:600; color:var(--cinza-800); margin-bottom:.5rem; }

        .campo-input-wrapper { position:relative; }
        .campo-input-wrapper .campo-icone {
            position:absolute; left:.875rem; top:50%; transform:translateY(-50%);
            color:var(--cinza-400); font-size:1.05rem; pointer-events:none;
        }
        .campo-input-wrapper input {
            width:100%; padding:.75rem .875rem .75rem 2.5rem;
            background:var(--cinza-100); border:1.5px solid var(--cinza-200);
            border-radius:.75rem; font-family:var(--fonte); font-size:.9375rem; color:var(--cinza-800);
            transition:border-color .2s, box-shadow .2s, background .2s;
        }
        .campo-input-wrapper input:focus {
            outline:none; background:#fff;
            border-color:var(--azul); box-shadow:0 0 0 3px rgba(37,99,235,.12);
        }
        .campo-input-wrapper input::placeholder { color:var(--cinza-400); }

        /* Toggle password */
        .toggle-pass {
            position:absolute; right:.875rem; top:50%; transform:translateY(-50%);
            background:none; border:none; cursor:pointer;
            color:var(--cinza-400); font-size:1.05rem; padding:4px;
            display:flex; align-items:center; transition:color .2s;
        }
        .toggle-pass:hover { color:var(--cinza-800); }

        /* Linha esqueceu */
        .linha-esqueceu {
            display:flex; justify-content:flex-end; margin-bottom:1.5rem;
        }
        .link-esqueceu {
            font-size:.8125rem; font-weight:600; color:var(--azul); text-decoration:none; transition:color .2s;
        }
        .link-esqueceu:hover { color:var(--azul-escuro); text-decoration:underline; }

        /* Botão */
        .btn-entrar {
            width:100%; padding:.875rem;
            background:var(--azul); color:#fff; border:none;
            border-radius:.75rem; font-family:var(--fonte); font-size:1rem; font-weight:700;
            cursor:pointer; display:flex; align-items:center; justify-content:center; gap:.5rem;
            transition:background .2s, transform .15s, box-shadow .2s;
            box-shadow:0 4px 14px rgba(37,99,235,.3);
        }
        .btn-entrar:hover  { background:#1d4ed8; transform:translateY(-1px); box-shadow:0 6px 18px rgba(37,99,235,.35); }
        .btn-entrar:active { transform:translateY(0); }
        .btn-entrar:disabled { opacity:.6; cursor:not-allowed; transform:none; }

        .separador { text-align:center; margin:1.5rem 0; position:relative; }
        .separador::before { content:''; position:absolute; left:0; top:50%; width:100%; height:1px; background:var(--cinza-200); }
        .separador span { background:var(--cinza-50); padding:0 1rem; position:relative; font-size:.8125rem; color:var(--cinza-400); }

        .link-criar { text-align:center; font-size:.875rem; color:var(--cinza-600); }
        .link-criar a { color:var(--azul); font-weight:700; text-decoration:none; }
        .link-criar a:hover { text-decoration:underline; }

        @media (max-width: 768px) {
            .painel-esquerdo { display:none; }
            .painel-direito { padding:1.5rem; }
        }
    </style>
</head>
<body>
<div class="pagina">

    <!-- ── PAINEL ESQUERDO ───────────────────────────── -->
    <div class="painel-esquerdo">
        <div class="logo-topo">
            <div class="logo-icone"><i class="ti ti-school"></i></div>
            <div class="logo-nome">Gestão FCT <span>Escola Secundária de Peniche</span></div>
        </div>

        <div class="esquerdo-titulo">
            <h1>Bem-vindo de volta</h1>
            <p>Acede à tua conta para acompanhar o teu estágio FCT em tempo real.</p>

            <div class="info-cards">
                <div class="info-card">
                    <div class="info-card-icone icone-aluno"><i class="ti ti-user-graduate"></i></div>
                    <div class="info-card-texto">
                        <h4>Aluno</h4>
                        <p>Regista horas, relatórios e tarefas</p>
                    </div>
                </div>
                <div class="info-card">
                    <div class="info-card-icone icone-professor"><i class="ti ti-chalkboard"></i></div>
                    <div class="info-card-texto">
                        <h4>Professor Orientador</h4>
                        <p>Valida horas e avalia relatórios</p>
                    </div>
                </div>
                <div class="info-card">
                    <div class="info-card-icone icone-empresa"><i class="ti ti-building-factory-2"></i></div>
                    <div class="info-card-texto">
                        <h4>Empresa</h4>
                        <p>Acompanha os teus estagiários</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="esquerdo-rodape">
            <a href="registo.php" class="link-registo">
                <i class="ti ti-user-plus"></i>
                Ainda não tens conta? Regista-te aqui
            </a>
        </div>
    </div>

    <!-- ── PAINEL DIREITO ────────────────────────────── -->
    <div class="painel-direito">
        <div class="caixa-login">

            <div class="caixa-cabecalho">
                <h2>Entrar na conta</h2>
                <p>Introduz o teu email e password para continuar.</p>
            </div>

            <!-- Alertas dinâmicos -->
            <div id="zona-alerta"></div>

            <form id="formLogin" method="POST" action="processar_login.php" novalidate>

                <div class="campo-grupo">
                    <label class="campo-rotulo" for="email">Email</label>
                    <div class="campo-input-wrapper">
                        <i class="ti ti-mail campo-icone"></i>
                        <input type="email" id="email" name="email"
                               placeholder="o.teu@email.pt" autocomplete="email" required>
                    </div>
                </div>

                <div class="campo-grupo">
                    <label class="campo-rotulo" for="password">Password</label>
                    <div class="campo-input-wrapper">
                        <i class="ti ti-lock campo-icone"></i>
                        <input type="password" id="password" name="password"
                               placeholder="••••••••" autocomplete="current-password" required>
                        <button type="button" class="toggle-pass" onclick="togglePass()" title="Mostrar/ocultar password">
                            <i class="ti ti-eye" id="icone-olho"></i>
                        </button>
                    </div>
                </div>

                <!-- Linha com "Lembrar-me" e "Esqueci a password" -->
                <div class="linha-esqueceu" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem;">
                    <label style="display:flex; align-items:center; gap:.5rem; cursor:pointer; font-size:.875rem; color:var(--cinza-600); user-select:none;">
                        <input type="checkbox" name="lembrar" id="lembrar"
                               style="width:16px; height:16px; accent-color:var(--azul); cursor:pointer;">
                        Lembrar-me durante 30 dias
                    </label>
                    <a href="recuperar_password.php" class="link-esqueceu">Esqueceste a password?</a>
                </div>

                <button type="submit" class="btn-entrar" id="btnEntrar">
                    <i class="ti ti-login"></i> Entrar
                </button>

            </form>

            <div class="separador"><span>ou</span></div>

            <div class="link-criar">
                Não tens conta? <a href="registo.php">Cria uma aqui</a>
            </div>

        </div>
    </div>
</div>

<script>
// Toggle password
function togglePass() {
    const input = document.getElementById('password');
    const icone = document.getElementById('icone-olho');
    const visivel = input.type === 'text';
    input.type = visivel ? 'password' : 'text';
    icone.className = visivel ? 'ti ti-eye' : 'ti ti-eye-off';
}

// Mostrar alerta
function mostrarAlerta(msg, tipo) {
    const icones = { erro: 'ti-alert-circle', sucesso: 'ti-circle-check', aviso: 'ti-info-circle' };
    document.getElementById('zona-alerta').innerHTML =
        `<div class="alerta alerta-${tipo}"><i class="ti ${icones[tipo] || 'ti-info-circle'}"></i>${msg}</div>`;
}

// Verificar parâmetros da URL
(function() {
    const p = new URLSearchParams(window.location.search);
    const erro    = p.get('erro');
    const sucesso = p.get('sucesso');

    const erros = {
        credenciais: 'Email ou password incorretos. Verifica os teus dados.',
        inativo:     'A tua conta está inativa. Contacta a escola.',
        pendente:    'A tua conta de empresa ainda está a aguardar aprovação.',
        campos:      'Por favor, preenche todos os campos.',
        sessao:      'A tua sessão expirou. Faz login novamente.',
        tipo:        'Tipo de conta não reconhecido. Contacta o administrador.',
        sistema:     'Erro de sistema. Tenta novamente mais tarde.'
    };

    if (erro)   mostrarAlerta(erros[erro] || 'Erro ao fazer login. Tenta novamente.', 'erro');
    if (sucesso === 'registo') mostrarAlerta('Conta criada com sucesso! Podes fazer login.', 'sucesso');
    if (sucesso === 'registo_empresa') mostrarAlerta('Registo de empresa submetido! Aguarda a aprovação da escola antes de fazer login.', 'aviso');
    if (sucesso === 'logout')  mostrarAlerta('Logout efetuado com sucesso.', 'sucesso');
    if (sucesso === 'password_reset') mostrarAlerta('Password alterada com sucesso! Podes fazer login.', 'sucesso');
})();

// Validação antes de submeter
document.getElementById('formLogin').addEventListener('submit', function(e) {
    const email = document.getElementById('email').value.trim();
    const pass  = document.getElementById('password').value;

    if (!email || !pass) {
        e.preventDefault();
        mostrarAlerta('Por favor, preenche email e password.', 'erro');
        return;
    }

    const emailOk = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    if (!emailOk) {
        e.preventDefault();
        mostrarAlerta('Introduz um endereço de email válido.', 'erro');
        return;
    }

    // Desabilitar botão para evitar duplo submit
    const btn = document.getElementById('btnEntrar');
    btn.disabled = true;
    btn.innerHTML = '<i class="ti ti-loader-2" style="animation:spin .8s linear infinite"></i> A verificar...';
});

document.getElementById('email').focus();
</script>
<style>@keyframes spin{to{transform:rotate(360deg)}}</style>
<?php include 'cookie_consent.php'; ?>
<?php include 'cookie_banner.php'; ?>
</body>
</html>
