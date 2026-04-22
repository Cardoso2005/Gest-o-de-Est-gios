<?php
/**
 * SIDEBAR DO PROFESSOR
 * 
 * Variáveis necessárias (definidas na página antes do include):
 *   $nome                 — nome completo do utilizador
 *   $email                — e-mail do utilizador
 *   $pagina_ativa         — chave da página atual
 *   $pendentes_horas      — registos de horas por validar (para badge)
 *   $pendentes_relatorios — relatórios submetidos por avaliar (para badge)
 */

require_once __DIR__ . '/../icones.php';

// Estilo activo reutilizável para o menu de professor (verde)
$estilo_activo = 'border-left-color:#27ae60; background:rgba(39,174,96,0.15);';
?>
<aside class="sidebar professor-sidebar">

    <!-- Cabeçalho: logótipo + info do utilizador -->
    <div class="sidebar-header">
        <div class="logo">
            <div class="logo-icon" style="background:rgba(39,174,96,0.2);">
                <?php echo icone('professor', 24); ?>
            </div>
            <div class="logo-text">
                <h2>Gestão FCT</h2>
                <p>Painel Professor</p>
            </div>
        </div>
        <div class="user-info" style="background:rgba(39,174,96,0.15);">
            <div class="user-name"><?php echo htmlspecialchars($nome); ?></div>
            <div class="user-email"><?php echo htmlspecialchars($email); ?></div>
            <span class="user-role" style="background:#27ae60;">Professor</span>
        </div>
    </div>

    <!-- Menu de navegação principal -->
    <nav class="menu">

        <div class="menu-section">
            <div class="menu-section-title">Principal</div>

            <a href="dashboard.php"
               class="menu-item <?php echo $pagina_ativa === 'dashboard' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'dashboard' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('dashboard'); ?></span>
                <span class="menu-item-text">Dashboard</span>
            </a>

            <!-- Propostas das empresas para aceitar ou recusar -->
            <a href="propostas.php"
               class="menu-item <?php echo $pagina_ativa === 'propostas' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'propostas' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('propostas'); ?></span>
                <span class="menu-item-text">Propostas</span>
            </a>

            <a href="alunos.php"
               class="menu-item <?php echo $pagina_ativa === 'alunos' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'alunos' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('aluno'); ?></span>
                <span class="menu-item-text">Alunos</span>
            </a>

            <a href="estagios.php"
               class="menu-item <?php echo $pagina_ativa === 'estagios' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'estagios' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('estagio'); ?></span>
                <span class="menu-item-text">Estágios</span>
            </a>
        </div>

        <div class="menu-section">
            <div class="menu-section-title">Validação</div>

            <!-- Badge mostra quantos registos de horas estão por validar -->
            <a href="validar_horas.php"
               class="menu-item <?php echo $pagina_ativa === 'validar_horas' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'validar_horas' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('horas'); ?></span>
                <span class="menu-item-text">Validar Horas</span>
                <?php if (!empty($pendentes_horas) && $pendentes_horas > 0): ?>
                    <span class="menu-item-badge"><?php echo $pendentes_horas; ?></span>
                <?php endif; ?>
            </a>

            <!-- Badge mostra quantos relatórios estão por avaliar -->
            <a href="avaliar_relatorios.php"
               class="menu-item <?php echo $pagina_ativa === 'avaliar_relatorios' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'avaliar_relatorios' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('relatorios'); ?></span>
                <span class="menu-item-text">Avaliar Fichas</span>
                <?php if (!empty($pendentes_relatorios) && $pendentes_relatorios > 0): ?>
                    <span class="menu-item-badge"><?php echo $pendentes_relatorios; ?></span>
                <?php endif; ?>
            </a>

            <!-- Ficha de Avaliação FCT oficial (grelha completa) -->
            <a href="ficha_avaliacao.php"
               class="menu-item <?php echo $pagina_ativa === 'ficha_avaliacao' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'ficha_avaliacao' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('avaliacoes'); ?></span>
                <span class="menu-item-text">Ficha de Avaliação</span>
            </a>
        </div>

        <div class="menu-section">
            <div class="menu-section-title">Conta</div>

            <a href="chat.php"
               class="menu-item <?php echo $pagina_ativa === 'chat' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'chat' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('email'); ?></span>
                <span class="menu-item-text">Chat</span>
            </a>

            <a href="perfil.php"
               class="menu-item <?php echo $pagina_ativa === 'perfil' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'perfil' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('perfil'); ?></span>
                <span class="menu-item-text">Perfil</span>
            </a>
        </div>
    </nav>

    <!-- Botão de terminar sessão -->
    <div class="logout-section">
        <a href="../logout.php" class="btn-logout">
            <?php echo icone('logout'); ?>
            <span>Terminar Sessão</span>
        </a>
    </div>
</aside>
