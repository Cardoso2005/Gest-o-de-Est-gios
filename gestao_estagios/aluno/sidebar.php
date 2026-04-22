<?php
/**
 * SIDEBAR DO ALUNO
 * 
 * Variáveis necessárias (definidas na página antes do include):
 *   $nome              — nome completo do utilizador
 *   $email             — e-mail do utilizador
 *   $pagina_ativa      — chave da página atual
 *   $aguardam_resposta — número de propostas por responder (badge, opcional)
 */

require_once __DIR__ . '/../icones.php';

// Estilo activo reutilizável para o menu de aluno (azul)
$estilo_activo = 'border-left-color:#2563eb; background:rgba(37,99,235,0.12);';
?>
<aside class="sidebar">

    <!-- Cabeçalho: logótipo + info do utilizador -->
    <div class="sidebar-header">
        <div class="logo">
            <div class="logo-icon">
                <?php echo icone('aluno', 26); ?>
            </div>
            <div class="logo-text">
                <h2>Gestão FCT</h2>
                <p>Sistema de Estágios</p>
            </div>
        </div>
        <div class="user-info">
            <div class="user-name"><?php echo htmlspecialchars($nome); ?></div>
            <div class="user-email"><?php echo htmlspecialchars($email); ?></div>
            <span class="user-role">Aluno</span>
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

            <!-- Propostas recebidas do professor — badge com as que aguardam resposta -->
            <a href="propostas.php"
               class="menu-item <?php echo $pagina_ativa === 'propostas' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'propostas' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('propostas'); ?></span>
                <span class="menu-item-text">Propostas</span>
                <?php if (!empty($aguardam_resposta) && $aguardam_resposta > 0): ?>
                    <span class="menu-item-badge"><?php echo $aguardam_resposta; ?></span>
                <?php endif; ?>
            </a>

            <a href="estagio.php"
               class="menu-item <?php echo $pagina_ativa === 'estagio' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'estagio' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('estagio'); ?></span>
                <span class="menu-item-text">Meu Estágio</span>
            </a>
        </div>

        <div class="menu-section">
            <div class="menu-section-title">Registos</div>

            <a href="registar_horas.php"
               class="menu-item <?php echo $pagina_ativa === 'registar_horas' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'registar_horas' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('horas'); ?></span>
                <span class="menu-item-text">Registar Horas</span>
            </a>

            <a href="ver_horas.php"
               class="menu-item <?php echo $pagina_ativa === 'ver_horas' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'ver_horas' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('grafico'); ?></span>
                <span class="menu-item-text">Ver Horas</span>
            </a>

            <a href="tarefas.php"
               class="menu-item <?php echo $pagina_ativa === 'tarefas' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'tarefas' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('tarefas'); ?></span>
                <span class="menu-item-text">Tarefas</span>
            </a>
        </div>

        <div class="menu-section">
            <div class="menu-section-title">Relatórios</div>

            <a href="relatorios.php"
               class="menu-item <?php echo $pagina_ativa === 'relatorios' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'relatorios' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('relatorios'); ?></span>
                <span class="menu-item-text">Relatórios Semanais</span>
            </a>

            <a href="avaliacoes.php"
               class="menu-item <?php echo $pagina_ativa === 'avaliacoes' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'avaliacoes' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('avaliacoes'); ?></span>
                <span class="menu-item-text">Avaliações</span>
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

            <a href="notificacoes.php"
               class="menu-item <?php echo $pagina_ativa === 'notificacoes' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'notificacoes' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('notificacoes'); ?></span>
                <span class="menu-item-text">Notificações</span>
            </a>

            <a href="chat.php"
               class="menu-item <?php echo $pagina_ativa === 'chat' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'chat' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('email'); ?></span>
                <span class="menu-item-text">Chat</span>
            </a>

            <a href="ajuda.php"
               class="menu-item <?php echo $pagina_ativa === 'ajuda' ? 'active' : ''; ?>"
               style="<?php echo $pagina_ativa === 'ajuda' ? $estilo_activo : ''; ?>">
                <span class="menu-item-icon"><?php echo icone('ajuda'); ?></span>
                <span class="menu-item-text">Ajuda</span>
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
