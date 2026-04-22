<?php
/**
 * COOKIE_CONSENT.PHP — Popup de consentimento de cookies (RGPD)
 *
 * Incluir no <body> de todas as páginas públicas E protegidas.
 * O popup só aparece se o utilizador ainda não fez uma escolha.
 *
 * A preferência é guardada num cookie "fct_gdpr" (1 ano).
 * Não é necessária qualquer chamada ao servidor — tudo acontece
 * no browser via localStorage + cookie.
 *
 * Cookies usados nesta plataforma:
 *   Essenciais (sempre activos):
 *     PHPSESSID    — sessão de autenticação (técnico, não rastreável)
 *     fct_lembrar  — "Lembrar-me" (activado pelo utilizador)
 *   Preferências (requerem consentimento):
 *     fct_gdpr     — guarda a própria preferência de consentimento
 */
?>
<!-- ════════════════════════════════════════════════════════
     POPUP DE CONSENTIMENTO DE COOKIES  (RGPD / Cookie Law)
     ════════════════════════════════════════════════════════ -->
<div id="cookieBanner" class="cookie-banner" role="dialog" aria-modal="true"
     aria-labelledby="cookieTitulo" aria-describedby="cookieDesc" hidden>

    <div class="cookie-inner">
        <div class="cookie-icon">
            <!-- Ícone SVG de cookie, sem dependências externas -->
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor" stroke-width="1.8"
                 stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"/>
                <path d="M8.5 8.5v.01"/><path d="M16 15.5v.01"/><path d="M12 12v.01"/>
            </svg>
        </div>

        <div class="cookie-texto">
            <h3 id="cookieTitulo">Esta plataforma usa cookies</h3>
            <p id="cookieDesc">
                Usamos cookies <strong>essenciais</strong> para o funcionamento da sessão de login.
                Se activares o "Lembrar-me", é guardado um cookie adicional durante 30 dias —
                apenas para te manter autenticado.
                Não usamos cookies de rastreamento, publicidade ou análise de terceiros.
                <a href="#" onclick="mostrarDetalhesCookies(); return false;" class="cookie-link">
                    Saber mais
                </a>
            </p>
        </div>

        <div class="cookie-acoes">
            <button id="btnAceitarCookies" class="cookie-btn cookie-btn-aceitar"
                    onclick="aceitarCookies()">
                Aceitar cookies essenciais
            </button>
            <button id="btnRejeitarCookies" class="cookie-btn cookie-btn-rejeitar"
                    onclick="rejeitarCookies()">
                Apenas essenciais
            </button>
        </div>
    </div>
</div>

<!-- Painel de detalhes (expandível) -->
<div id="cookieDetalhes" class="cookie-detalhes" hidden>
    <div class="cookie-detalhes-inner">
        <button onclick="fecharDetalhesCookies()"
                style="float:right; background:none; border:none; cursor:pointer; font-size:20px; color:#6c757d;"
                aria-label="Fechar">×</button>
        <h4 style="margin-bottom:12px; color:#2c3e50;">Cookies utilizados nesta plataforma</h4>

        <table class="cookie-tabela">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>Tipo</th>
                    <th>Duração</th>
                    <th>Finalidade</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><code>PHPSESSID</code></td>
                    <td><span class="tag-essencial">Essencial</span></td>
                    <td>Sessão</td>
                    <td>Mantém a sessão de autenticação activa enquanto o browser está aberto.</td>
                </tr>
                <tr>
                    <td><code>fct_lembrar</code></td>
                    <td><span class="tag-essencial">Funcional</span></td>
                    <td>30 dias</td>
                    <td>Activo apenas se o utilizador marcar "Lembrar-me". Guarda um token de sessão persistente.</td>
                </tr>
                <tr>
                    <td><code>fct_gdpr</code></td>
                    <td><span class="tag-essencial">Preferência</span></td>
                    <td>1 ano</td>
                    <td>Guarda a tua escolha sobre cookies para não mostrar este aviso de novo.</td>
                </tr>
            </tbody>
        </table>

        <p style="font-size:13px; color:#6c757d; margin-top:12px;">
            Não utilizamos quaisquer cookies de rastreamento, marketing ou análise de terceiros.
            Todos os dados são processados ao abrigo do
            <a href="https://www.cnpd.pt/" target="_blank" class="cookie-link">RGPD</a>
            e da Diretiva ePrivacy (Lei n.º 46/2012).
        </p>

        <div style="margin-top:16px; display:flex; gap:10px;">
            <button class="cookie-btn cookie-btn-aceitar" onclick="aceitarCookies(); fecharDetalhesCookies()">
                Aceitar
            </button>
            <button class="cookie-btn cookie-btn-rejeitar" onclick="rejeitarCookies(); fecharDetalhesCookies()">
                Apenas essenciais
            </button>
        </div>
    </div>
</div>

<style>
/* ── Cookie banner ──────────────────────────────────────────────────────────── */
.cookie-banner {
    position: fixed;
    bottom: 20px;
    left: 50%;
    transform: translateX(-50%);
    width: min(680px, calc(100vw - 32px));
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 14px;
    box-shadow: 0 8px 32px rgba(0,0,0,.14);
    z-index: 99999;
    padding: 20px 24px;
    animation: cookieSlideUp .35s ease;
}
@keyframes cookieSlideUp {
    from { opacity: 0; transform: translateX(-50%) translateY(20px); }
    to   { opacity: 1; transform: translateX(-50%) translateY(0); }
}
.cookie-banner[hidden] { display: none !important; }

.cookie-inner {
    display: flex;
    align-items: flex-start;
    gap: 16px;
}
.cookie-icon {
    color: #b45309;
    flex-shrink: 0;
    margin-top: 2px;
}
.cookie-texto h3 {
    font-size: 15px;
    font-weight: 700;
    color: #1f2937;
    margin-bottom: 5px;
}
.cookie-texto p {
    font-size: 13px;
    color: #6c757d;
    line-height: 1.55;
    margin: 0;
}
.cookie-link { color: #2563eb; text-decoration: underline; }

.cookie-acoes {
    display: flex;
    flex-direction: column;
    gap: 8px;
    flex-shrink: 0;
}
.cookie-btn {
    padding: 9px 18px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    border: none;
    white-space: nowrap;
    transition: opacity .15s;
}
.cookie-btn:hover { opacity: .85; }
.cookie-btn-aceitar {
    background: #2563eb;
    color: white;
}
.cookie-btn-rejeitar {
    background: #f1f3f5;
    color: #495057;
    border: 1px solid #dee2e6;
}

/* ── Painel de detalhes ─────────────────────────────────────────────────────── */
.cookie-detalhes {
    position: fixed;
    bottom: 0; left: 0; right: 0;
    background: white;
    border-top: 2px solid #dee2e6;
    box-shadow: 0 -4px 24px rgba(0,0,0,.1);
    z-index: 100000;
    max-height: 80vh;
    overflow-y: auto;
    animation: cookieSlideFromBottom .3s ease;
}
@keyframes cookieSlideFromBottom {
    from { transform: translateY(100%); }
    to   { transform: translateY(0); }
}
.cookie-detalhes[hidden] { display: none !important; }
.cookie-detalhes-inner {
    max-width: 800px;
    margin: 0 auto;
    padding: 24px;
}

.cookie-tabela {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.cookie-tabela th {
    background: #f8f9fa;
    padding: 8px 12px;
    text-align: left;
    border-bottom: 2px solid #dee2e6;
    color: #495057;
    font-weight: 700;
}
.cookie-tabela td {
    padding: 10px 12px;
    border-bottom: 1px solid #f0f0f0;
    color: #495057;
    vertical-align: top;
}
.tag-essencial {
    background: #dcfce7;
    color: #15803d;
    padding: 2px 8px;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}
code {
    background: #f1f3f5;
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 12px;
    color: #e03131;
}

/* Mobile */
@media (max-width: 580px) {
    .cookie-inner { flex-direction: column; }
    .cookie-acoes { flex-direction: row; flex-wrap: wrap; }
    .cookie-btn { flex: 1; text-align: center; }
}
</style>

<script>
(function() {
    'use strict';

    const COOKIE_GDPR  = 'fct_gdpr';
    const DURACAO_DIAS = 365;

    /** Lê um cookie por nome */
    function lerCookie(nome) {
        return document.cookie.split('; ').reduce(function(acc, par) {
            var kv = par.split('=');
            return kv[0] === nome ? decodeURIComponent(kv[1] || '') : acc;
        }, null);
    }

    /** Grava um cookie com expiração */
    function gravarCookie(nome, valor, dias) {
        var exp = new Date();
        exp.setDate(exp.getDate() + dias);
        document.cookie = nome + '=' + encodeURIComponent(valor) +
            '; expires=' + exp.toUTCString() +
            '; path=/; SameSite=Strict';
    }

    /** Mostra o banner se a preferência ainda não foi gravada */
    function verificarConsentimento() {
        if (!lerCookie(COOKIE_GDPR)) {
            document.getElementById('cookieBanner').removeAttribute('hidden');
        }
    }

    /** Utilizador aceitou — guardar preferência e fechar */
    window.aceitarCookies = function() {
        gravarCookie(COOKIE_GDPR, 'aceite', DURACAO_DIAS);
        document.getElementById('cookieBanner').setAttribute('hidden', '');
    };

    /** Utilizador rejeitou cookies não-essenciais — guardar e fechar */
    window.rejeitarCookies = function() {
        gravarCookie(COOKIE_GDPR, 'essencial', DURACAO_DIAS);
        // Se tiver "Lembrar-me" activo, removemos o cookie persistente
        document.cookie = 'fct_lembrar=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
        document.getElementById('cookieBanner').setAttribute('hidden', '');
    };

    window.mostrarDetalhesCookies = function() {
        document.getElementById('cookieDetalhes').removeAttribute('hidden');
    };

    window.fecharDetalhesCookies = function() {
        document.getElementById('cookieDetalhes').setAttribute('hidden', '');
    };

    // Inicializar quando o DOM estiver pronto
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', verificarConsentimento);
    } else {
        verificarConsentimento();
    }
})();
</script>
