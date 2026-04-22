<?php
// Verificar autenticação e permissão
require_once '../verificar_auth.php';
verificar_permissao('aluno');

// Obter informação do utilizador
$user = obter_usuario_atual();
$nome = $user['nome'];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Aluno</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f6fa;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 24px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background-color: rgba(255,255,255,0.3);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            font-weight: bold;
        }

        .btn-logout {
            background-color: rgba(255,255,255,0.2);
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
            padding: 8px 20px;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-logout:hover {
            background-color: rgba(255,255,255,0.3);
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        /* Welcome Card */
        .welcome-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .welcome-card h2 {
            color: #333;
            margin-bottom: 10px;
        }

        .welcome-card p {
            color: #666;
        }

        /* Cards Grid */
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
            text-transform: uppercase;
        }

        .stat-value {
            font-size: 32px;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #999;
            font-size: 12px;
        }

        /* Menu */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .menu-item {
            background: white;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            text-decoration: none;
            color: #333;
        }

        .menu-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .menu-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }

        .menu-title {
            font-weight: 600;
            font-size: 16px;
        }

        .menu-description {
            font-size: 12px;
            margin-top: 5px;
            opacity: 0.8;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1> Gestão de Estágios</h1>
        <div class="user-info">
            <div class="user-avatar">
                <?php echo strtoupper(substr($nome, 0, 1)); ?>
            </div>
            <span><?php echo htmlspecialchars($nome); ?></span>
            <a href="../logout.php" class="btn-logout">Sair</a>
        </div>
    </div>

    <div class="container">
        <div class="welcome-card">
            <h2>Bem-vindo, <?php echo htmlspecialchars(explode(' ', $nome)[0]); ?>! </h2>
            <p>Aqui pode gerir o seu estágio e acompanhar o seu progresso.</p>
        </div>

        <div class="cards-grid">
            <div class="stat-card">
                <h3>Horas Realizadas</h3>
                <div class="stat-value">0</div>
                <div class="stat-label">de 600 horas</div>
            </div>

            <div class="stat-card">
                <h3>Progresso</h3>
                <div class="stat-value">0%</div>
                <div class="stat-label">do estágio</div>
            </div>

            <div class="stat-card">
                <h3>Relatórios</h3>
                <div class="stat-value">0</div>
                <div class="stat-label">submetidos</div>
            </div>

            <div class="stat-card">
                <h3>Tarefas</h3>
                <div class="stat-value">0</div>
                <div class="stat-label">documentadas</div>
            </div>
        </div>

        <h2 style="margin-bottom: 20px; color: #333;">Menu Principal</h2>

        <div class="menu-grid">
            <a href="registar_horas.php" class="menu-item">
                <div class="menu-icon"></div>
                <div class="menu-title">Registar Horas</div>
                <div class="menu-description">Registe as suas horas diárias</div>
            </a>

            <a href="ver_horas.php" class="menu-item">
                <div class="menu-icon"></div>
                <div class="menu-title">Ver Horas</div>
                <div class="menu-description">Consulte o histórico de horas</div>
            </a>

            <a href="tarefas.php" class="menu-item">
                <div class="menu-icon"></div>
                <div class="menu-title">Tarefas</div>
                <div class="menu-description">Documente as suas atividades</div>
            </a>

            <a href="relatorios.php" class="menu-item">
                <div class="menu-icon"></div>
                <div class="menu-title">Relatórios</div>
                <div class="menu-description">Crie relatórios semanais</div>
            </a>

            <a href="perfil.php" class="menu-item">
                <div class="menu-icon"></div>
                <div class="menu-title">Perfil</div>
                <div class="menu-description">Gerir a sua conta</div>
            </a>

            <a href="ajuda.php" class="menu-item">
                <div class="menu-icon"></div>
                <div class="menu-title">Ajuda</div>
                <div class="menu-description">Precisa de ajuda?</div>
            </a>
        </div>
    </div>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
