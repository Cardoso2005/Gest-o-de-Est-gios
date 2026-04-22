<?php
/**
 * SIDEBAR DA EMPRESA
 * 
 * Variáveis necessárias (definidas na página antes do include):
 *   $nome         — nome completo do utilizador
 *   $email        — e-mail do utilizador
 *   $pagina_ativa — chave da página atual (ex: 'dashboard', 'estagiarios')
 */

require_once __DIR__ . '/../icones.php';

// Estilo activo reutilizável para o menu de empresa (âmbar)
$estilo_activo = 'border-left-color:#b45309; background:rgba(180,83,9,0.15);';
?>
<aside class="sidebar empresa-sidebar">

    <!-- Cabeçalho: logótipo + info do utilizador -->
    <div class="sidebar-header">
        <div class="logo">
            <div class="logo-icon" style="background:rgba(180,83,9,0.2);">
                <?php echo icone('empresa', 24); ?>
            </div>
            <div class="logo-text">
                <h2>Gestão FCT</h2>
                <p>Painel Empresa</p>
            </div>
        </div>
        <div class="user-info" style="background:rgba(180,83,9,0.15);">
            <div class="user-name"><?php echo htmlspecialchars($nome); ?></div>
            <div class="user-email"><?php echo htmlspecialchars($email); ?></div>
            <span class="user-role" style="background:#b45309;">Empresa</span>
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

            <!-- Propostas de estágio da empresa -->
            <a href="propostas.php"
               class="menu-item <?php echo $pagina_ativa === 'propostas' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'propostas' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('propostas'); ?></span>
                <span class="menu-item-text">Propostas</span>
            </a>

            <!-- Tarefas atribuídas aos estagiários -->
            <a href="tarefas.php"
               class="menu-item <?php echo $pagina_ativa === 'tarefas' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'tarefas' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('tarefas'); ?></span>
                <span class="menu-item-text">Tarefas</span>
            </a>

            <!-- Lista completa de estagiários da empresa -->
            <a href="estagiarios.php"
               class="menu-item <?php echo $pagina_ativa === 'estagiarios' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'estagiarios' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('aluno'); ?></span>
                <span class="menu-item-text">Estagiários</span>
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
