<?php
/**
 * COOKIE_BANNER.PHP — Banner de consentimento RGPD
 * Incluir antes de </body>. Usa guarda estática para nunca renderizar mais de uma vez por pedido.
 */

// Guarda: evita que o banner seja renderizado mais do que uma vez por pedido HTTP
// (acontece quando é incluído tanto pela página como pelo sidebar)
if (defined('COOKIE_BANNER_INCLUIDO')) return;
define('COOKIE_BANNER_INCLUIDO', true);

// Guarda: se já foi incluído neste pedido, não renderizar de novo
if (defined('COOKIE_BANNER_INCLUIDO')) return;
define('COOKIE_BANNER_INCLUIDO', true);

$_em_subpasta = preg_match('#/(aluno|professor|admin|empresa)/#', $_SERVER['PHP_SELF'] ?? '');
?>


<!-- CSS do banner em linha para garantir que carrega independentemente do caminho -->
<style>
.ck-overlay{position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:8888;transition:opacity .3s;}
.ck-banner{
    position:fixed;bottom:0;left:0;right:0;z-index:8889;
    background:#fff;border-top:3px solid #2563eb;
    box-shadow:0 -4px 30px rgba(0,0,0,.15);
    transform:translateY(0);transition:transform .4s cubic-bezier(.16,1,.3,1);
}
.ck-banner.ck-hide{transform:translateY(110%);}
.ck-overlay.ck-hide{opacity:0;pointer-events:none;}
.ck-inner{max-width:1100px;margin:0 auto;padding:22px 28px;display:grid;grid-template-columns:1fr auto;gap:20px;align-items:center;}
.ck-titulo{font-size:15px;font-weight:700;color:#1e293b;margin-bottom:8px;}
.ck-texto{font-size:13px;color:#475569;line-height:1.6;margin:0;}
.ck-acoes{display:flex;flex-direction:column;gap:8px;min-width:180px;}
.ck-btn{padding:10px 18px;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;border:2px solid transparent;font-family:inherit;text-align:center;transition:all .2s;white-space:nowrap;}
.ck-aceitar{background:#2563eb;color:#fff;border-color:#2563eb;}
.ck-aceitar:hover{background:#1d4ed8;}
.ck-rejeitar{background:transparent;color:#475569;border-color:#cbd5e1;}
.ck-rejeitar:hover{border-color:#94a3b8;color:#1e293b;}
.ck-link{position:fixed;bottom:12px;right:16px;z-index:8887;background:#f1f5f9;border:1px solid #e2e8f0;border-radius:20px;padding:5px 12px;font-size:12px;color:#64748b;cursor:pointer;border-style:none;font-family:inherit;transition:background .2s;}
.ck-link:hover{background:#e2e8f0;color:#1e293b;}
.ck-hide-link{display:none;}
@media(max-width:680px){
    .ck-inner{grid-template-columns:1fr;gap:14px;}
    .ck-acoes{flex-direction:row;}
    .ck-btn{flex:1;}
}
</style>

<!-- Overlay -->
<div id="ckOverlay" class="ck-overlay"></div>

<!-- Banner -->
<div id="ckBanner" class="ck-banner" role="dialog" aria-modal="true" aria-label="Consentimento de cookies">
    <div class="ck-inner">
        <div>
            <div class="ck-titulo">Esta plataforma usa cookies</div>
            <p class="ck-texto">
                Usamos cookies estritamente necessários para a sua autenticação e segurança.
                Com o seu consentimento, podemos também usar cookies de preferência para
                manter a sessão activa durante 30 dias com a opção "Lembrar-me".
            </p>
        </div>
        <div class="ck-acoes">
            <button class="ck-btn ck-aceitar" onclick="ckAceitar()">Aceitar todos</button>
            <button class="ck-btn ck-rejeitar" onclick="ckRejeitar()">Só essenciais</button>
        </div>
    </div>
</div>

<!-- Botão discreto para rever preferências -->
<button class="ck-link ck-hide-link" id="ckLink" onclick="ckReabrir()">🍪 Cookies</button>

<script>
(function() {
    var NOME = 'fct_cookie_consent';

    function lerCookie(n) {
        var v = document.cookie.split('; ').find(function(r){ return r.startsWith(n+'='); });
        return v ? decodeURIComponent(v.split('=')[1]) : null;
    }

    function setCookie(n, v, dias) {
        var d = new Date();
        d.setTime(d.getTime() + dias*864e5);
        document.cookie = n+'='+encodeURIComponent(v)+';expires='+d.toUTCString()+';path=/;SameSite=Strict';
    }

    function esconder() {
        document.getElementById('ckBanner').classList.add('ck-hide');
        document.getElementById('ckOverlay').classList.add('ck-hide');
        document.getElementById('ckLink').classList.remove('ck-hide-link');
    }

    window.ckAceitar = function() {
        setCookie(NOME, 'todos', 365);
        esconder();
    };

    window.ckRejeitar = function() {
        setCookie(NOME, 'funcionais', 365);
        // Apagar cookie "Lembrar-me" se existir
        document.cookie = 'fct_lembrar=;expires=Thu, 01 Jan 1970 00:00:00 UTC;path=/;SameSite=Strict';
        esconder();
    };

    window.ckReabrir = function() {
        document.getElementById('ckBanner').classList.remove('ck-hide');
        document.getElementById('ckOverlay').classList.remove('ck-hide');
        document.getElementById('ckLink').classList.add('ck-hide-link');
    };

    // Se já deu resposta, esconder imediatamente sem animação
    if (lerCookie(NOME)) {
        var b = document.getElementById('ckBanner');
        var o = document.getElementById('ckOverlay');
        // Remover transição para não mostrar o banner a deslizar
        b.style.transition = 'none';
        o.style.transition = 'none';
        b.classList.add('ck-hide');
        o.classList.add('ck-hide');
        document.getElementById('ckLink').classList.remove('ck-hide-link');
    }
})();
</script>
