<?php
/**
 * SIDEBAR DO ADMINISTRADOR
 * 
 * Variáveis necessárias (definidas na página antes do include):
 *   $nome               — nome completo do utilizador
 *   $email              — e-mail do utilizador
 *   $pagina_ativa       — chave da página atual (ex: 'dashboard', 'empresas')
 *   $pendentes_empresas — número de empresas a aguardar aprovação (opcional)
 */

require_once __DIR__ . '/../icones.php';

// Estilo activo reutilizável para o menu de admin (violeta)
$estilo_activo = 'border-left-color:#8e44ad; background:rgba(142,68,173,0.15);';
?>
<aside class="sidebar admin-sidebar">

    <!-- Cabeçalho: logótipo + info do utilizador -->
    <div class="sidebar-header">
        <div class="logo">
            <div class="logo-icon" style="background:rgba(142,68,173,0.2);">
                <?php echo icone('admin', 24); ?>
            </div>
            <div class="logo-text">
                <h2>Gestão FCT</h2>
                <p>Painel Administrador</p>
            </div>
        </div>
        <div class="user-info" style="background:rgba(142,68,173,0.15);">
            <div class="user-name"><?php echo htmlspecialchars($nome); ?></div>
            <div class="user-email"><?php echo htmlspecialchars($email); ?></div>
            <span class="user-role" style="background:#8e44ad;">Administrador</span>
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
        </div>

        <div class="menu-section">
            <div class="menu-section-title">Gestão</div>

            <!-- Empresas — badge mostra quantas estão pendentes de aprovação -->
            <a href="empresas.php"
               class="menu-item <?php echo $pagina_ativa === 'empresas' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'empresas' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('empresa'); ?></span>
                <span class="menu-item-text">Empresas</span>
                <?php if (!empty($pendentes_empresas) && $pendentes_empresas > 0): ?>
                    <span class="menu-item-badge"><?php echo $pendentes_empresas; ?></span>
                <?php endif; ?>
            </a>

            <a href="utilizadores.php"
               class="menu-item <?php echo $pagina_ativa === 'utilizadores' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'utilizadores' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('utilizadores'); ?></span>
                <span class="menu-item-text">Utilizadores</span>
            </a>

            <a href="estagios.php"
               class="menu-item <?php echo $pagina_ativa === 'estagios' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'estagios' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('estagio'); ?></span>
                <span class="menu-item-text">Estágios</span>
            </a>
        </div>

        <div class="menu-section">
            <div class="menu-section-title">Conta</div>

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
