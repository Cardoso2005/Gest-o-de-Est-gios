<?php
/**
 * SIDEBAR DA EMPRESA
 */
?>
<aside class="sidebar empresa-sidebar">
    <div class="sidebar-header">
        <div class="logo">
            <div class="logo-icon" style="background:rgba(180,83,9,0.2);">
                <span style="font-size:26px;"></span>
            </div>
            <div class="logo-text">
                <h2>Gestão FCT</h2>
                <p>Painel Empresa</p>
            </div>
        </div>
        <div class="user-info" style="background:rgba(180,83,9,0.15);">
            <div class="user-name"><?php echo htmlspecialchars($nome); ?></div>
            <div class="user-email"><?php echo htmlspecialchars($email); ?></div>
            <span class="user-role" style="background:#b45309;"> Empresa</span>
        </div>
    </div>

    <nav class="menu">
        <div class="menu-section">
            <div class="menu-section-title">Principal</div>
            <a href="dashboard.php" class="menu-item <?php echo ($pagina_ativa === 'dashboard') ? 'active' : ''; ?>"
               style="<?php echo ($pagina_ativa === 'dashboard') ? 'border-left-color:#b45309;background:rgba(180,83,9,0.15);' : ''; ?>">
                <span class="menu-item-icon"></span>
                <span class="menu-item-text">Dashboard</span>
            </a>
            <a href="estagiarios.php" class="menu-item <?php echo ($pagina_ativa === 'estagiarios') ? 'active' : ''; ?>"
               style="<?php echo ($pagina_ativa === 'estagiarios') ? 'border-left-color:#b45309;background:rgba(180,83,9,0.15);' : ''; ?>">
                <span class="menu-item-icon"></span>
                <span class="menu-item-text">Estagiários</span>
            </a>
        </div>

        <div class="menu-section">
            <div class="menu-section-title">Conta</div>
            <a href="perfil.php" class="menu-item <?php echo ($pagina_ativa === 'perfil') ? 'active' : ''; ?>">
                <span class="menu-item-icon"></span>
                <span class="menu-item-text">Perfil</span>
            </a>
        </div>
    </nav>

    <div class="logout-section">
        <a href="../logout.php" class="btn-logout">
            <span></span>
            <span>Terminar Sessão</span>
        </a>
    </div>
</aside>
