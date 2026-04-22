<?php
// Verificar autenticação e permissão
require_once '../verificar_auth.php';
verificar_permissao('aluno');

// Obter informação do utilizador
$user = obter_usuario_atual();
$nome = $user['nome'];
$email = $user['email'];
$id_utilizador = $user['id'];

// Conectar à base de dados
require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Erro na conexão: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// Obter ID do aluno
$sql_aluno = "SELECT id_aluno FROM alunos WHERE id_utilizador = ?";
$stmt = $conn->prepare($sql_aluno);
$stmt->bind_param("i", $id_utilizador);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Erro: Perfil de aluno não encontrado.");
}

$aluno = $result->fetch_assoc();
$id_aluno = $aluno['id_aluno'];
$stmt->close();

// Obter estágio ativo do aluno
$sql_estagio = "SELECT e.id_estagio, e.horas_totais_previstas, e.minutos_pausa, emp.nome_empresa, e.data_inicio, e.data_fim
                FROM estagios e
                INNER JOIN empresas emp ON e.id_empresa = emp.id_empresa
                WHERE e.id_aluno = ? AND e.estado = 'em_curso'
                LIMIT 1";

$stmt = $conn->prepare($sql_estagio);
$stmt->bind_param("i", $id_aluno);
$stmt->execute();
$result = $stmt->get_result();

$tem_estagio = $result->num_rows > 0;
$estagio = $tem_estagio ? $result->fetch_assoc() : null;
$stmt->close();

// Se tem estágio, verificar se já registou hoje
$ja_registou_hoje = false;
$registo_hoje = null;

if ($tem_estagio) {
    $hoje = date('Y-m-d');
    $sql_hoje = "SELECT * FROM registos_horas 
                 WHERE id_estagio = ? AND data_registo = ?";
    $stmt = $conn->prepare($sql_hoje);
    $stmt->bind_param("is", $estagio['id_estagio'], $hoje);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $ja_registou_hoje = true;
        $registo_hoje = $result->fetch_assoc();
    }
    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registar Horas - Sistema FCT</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            display: flex;
            min-height: 100vh;
        }

        /* SIDEBAR - Igual ao dashboard */
        .sidebar {
            width: 260px;
            background-color: #2c3e50;
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
            z-index: 1000;
        }

        .sidebar-header {
            padding: 25px 20px;
            background-color: #34495e;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 15px;
        }

        .logo-icon {
            width: 40px;
            height: 40px;
            background-color: #3498db;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .logo-text h2 {
            font-size: 18px;
            font-weight: 600;
            color: white;
        }

        .logo-text p {
            font-size: 11px;
            color: #95a5a6;
            margin-top: 2px;
        }

        .user-info {
            padding: 15px;
            background-color: rgba(0,0,0,0.1);
            border-radius: 8px;
            margin-top: 15px;
        }

        .user-info .user-name {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 3px;
            color: white;
        }

        .user-info .user-email {
            font-size: 12px;
            color: #95a5a6;
        }

        .user-info .user-role {
            display: inline-block;
            margin-top: 8px;
            padding: 3px 10px;
            background-color: #3498db;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
        }

        .menu {
            padding: 20px 0;
        }

        .menu-section {
            margin-bottom: 25px;
        }

        .menu-section-title {
            padding: 0 20px 10px 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            color: #95a5a6;
            letter-spacing: 0.5px;
        }

        .menu-item {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: #ecf0f1;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
            gap: 12px;
        }

        .menu-item:hover {
            background-color: rgba(52, 152, 219, 0.1);
            border-left-color: #3498db;
            color: white;
        }

        .menu-item.active {
            background-color: rgba(52, 152, 219, 0.15);
            border-left-color: #3498db;
            color: white;
        }

        .menu-item-icon {
            font-size: 18px;
            width: 20px;
            text-align: center;
        }

        .menu-item-text {
            font-size: 14px;
            font-weight: 500;
        }

        .logout-section {
            padding: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
            margin-top: auto;
        }

        .btn-logout {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            padding: 12px;
            background-color: rgba(231, 76, 60, 0.1);
            color: #e74c3c;
            border: 1px solid rgba(231, 76, 60, 0.3);
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-logout:hover {
            background-color: #e74c3c;
            color: white;
        }

        /* MAIN CONTENT */
        .main-content {
            margin-left: 260px;
            flex: 1;
            padding: 30px;
            width: calc(100% - 260px);
        }

        .page-header {
            background-color: white;
            padding: 25px 30px;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }

        .page-header h1 {
            font-size: 28px;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .page-header p {
            color: #7f8c8d;
            font-size: 14px;
        }

        .breadcrumb {
            display: flex;
            gap: 8px;
            align-items: center;
            font-size: 13px;
            color: #95a5a6;
            margin-top: 10px;
        }

        .breadcrumb a {
            color: #3498db;
            text-decoration: none;
        }

        .breadcrumb a:hover {
            text-decoration: underline;
        }

        /* ALERT */
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .alert-warning {
            background-color: #fff3cd;
            color: #856404;
            border-left: 4px solid #ffc107;
        }

        .alert-info {
            background-color: #d1ecf1;
            color: #0c5460;
            border-left: 4px solid #17a2b8;
        }

        /* FORM CONTAINER */
        .form-container {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            max-width: 800px;
        }

        .form-section {
            margin-bottom: 30px;
        }

        .form-section-title {
            font-size: 16px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #ecf0f1;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
        }

        .form-group label .required {
            color: #e74c3c;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.3s;
            background-color: #f8f9fa;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #3498db;
            background-color: white;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-group .help-text {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 5px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        /* CALCULATED FIELD */
        .calculated-hours {
            background-color: #e8f5e9;
            border: 2px solid #4caf50;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }

        .calculated-hours .label {
            font-size: 13px;
            color: #2e7d32;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .calculated-hours .value {
            font-size: 32px;
            font-weight: 700;
            color: #1b5e20;
        }

        .calculated-hours .subtext {
            font-size: 12px;
            color: #43a047;
            margin-top: 5px;
        }

        /* BUTTONS */
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #ecf0f1;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background-color: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background-color: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(52, 152, 219, 0.3);
        }

        .btn-secondary {
            background-color: #ecf0f1;
            color: #2c3e50;
        }

        .btn-secondary:hover {
            background-color: #d5dbdb;
        }

        /* INFO BOX */
        .info-box {
            background-color: #f8f9fa;
            border-left: 4px solid #3498db;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }

        .info-box h3 {
            font-size: 14px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .info-box p {
            font-size: 13px;
            color: #7f8c8d;
            line-height: 1.6;
        }

        .info-box .info-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #ecf0f1;
        }

        .info-box .info-item:last-child {
            border-bottom: none;
        }

        .info-box .info-label {
            font-weight: 600;
            color: #2c3e50;
        }

        .info-box .info-value {
            color: #7f8c8d;
        }

        /* SUCCESS MESSAGE */
        .success-card {
            text-align: center;
            padding: 40px;
        }

        .success-card .icon {
            font-size: 64px;
            margin-bottom: 20px;
        }

        .success-card h2 {
            font-size: 24px;
            color: #27ae60;
            margin-bottom: 10px;
        }

        .success-card p {
            color: #7f8c8d;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <div class="logo-icon"><?php echo icone('estagio', 28); ?></div>
                <div class="logo-text">
                    <h2>Gestão FCT</h2>
                    <p>Sistema de Estágios</p>
                </div>
            </div>

            <div class="user-info">
                <div class="user-name"><?php echo htmlspecialchars($nome); ?></div>
                <div class="user-email"><?php echo htmlspecialchars($email); ?></div>
                <span class="user-role"> Aluno</span>
            </div>
        </div>

        <nav class="menu">
            <div class="menu-section">
                <div class="menu-section-title">Principal</div>
                <a href="dashboard.php" class="menu-item">
                    <span class="menu-item-icon"><?php echo icone('dashboard', 18); ?></span>
                    <span class="menu-item-text">Dashboard</span>
                </a>
                <a href="estagio.php" class="menu-item">
                    <span class="menu-item-icon"><?php echo icone('estagio', 18); ?></span>
                    <span class="menu-item-text">Meu Estágio</span>
                </a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">Registos</div>
                <a href="registar_horas.php" class="menu-item active">
                    <span class="menu-item-icon"><?php echo icone('horas', 18); ?></span>
                    <span class="menu-item-text">Registar Horas</span>
                </a>
                <a href="ver_horas.php" class="menu-item">
                    <span class="menu-item-icon"><?php echo icone('grafico', 18); ?></span>
                    <span class="menu-item-text">Ver Horas</span>
                </a>
                <a href="tarefas.php" class="menu-item">
                    <span class="menu-item-icon"><?php echo icone('tarefas', 18); ?></span>
                    <span class="menu-item-text">Tarefas</span>
                </a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">Relatórios</div>
                <a href="relatorios.php" class="menu-item">
                    <span class="menu-item-icon"><?php echo icone('relatorios', 18); ?></span>
                    <span class="menu-item-text">Relatórios</span>
                </a>
                <a href="avaliacoes.php" class="menu-item">
                    <span class="menu-item-icon"><?php echo icone('avaliacoes', 18); ?></span>
                    <span class="menu-item-text">Avaliações</span>
                </a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">Conta</div>
                <a href="perfil.php" class="menu-item">
                    <span class="menu-item-icon"><?php echo icone('perfil', 18); ?></span>
                    <span class="menu-item-text">Perfil</span>
                </a>
                <a href="notificacoes.php" class="menu-item">
                    <span class="menu-item-icon"><?php echo icone('notificacoes', 18); ?></span>
                    <span class="menu-item-text">Notificações</span>
                </a>
            </div>
        </nav>

        <div class="logout-section">
            <a href="../logout.php" class="btn-logout">
                <?php echo icone('logout', 18); ?>
                <span>Terminar Sessão</span>
            </a>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <div class="page-header">
            <h1>Registar Horas</h1>
            <p>Registe as suas horas de trabalho diárias</p>
            <div class="breadcrumb">
                <a href="dashboard.php">Início</a>
                <span>›</span>
                <span>Registos</span>
                <span>›</span>
                <span>Registar Horas</span>
            </div>
        </div>

        <?php if (!$tem_estagio): ?>
            <!-- SEM ESTÁGIO -->
            <div class="alert alert-warning">
                <span style="font-size: 24px;"></span>
                <div>
                    <strong>Sem estágio ativo</strong><br>
                    <small>Ainda não tem um estágio registado no sistema. Contacte o seu coordenador para criar um estágio antes de registar horas.</small>
                </div>
            </div>

        <?php elseif ($ja_registou_hoje): ?>
            <!-- JÁ REGISTOU HOJE -->
            <div class="form-container">
                <div class="success-card">
                    <div class="icon"></div>
                    <h2>Já registou hoje!</h2>
                    <p>Já tem um registo de horas para o dia <?php echo date('d/m/Y'); ?></p>
                    
                    <div class="info-box" style="text-align: left; margin: 30px auto; max-width: 400px;">
                        <h3>Detalhes do Registo</h3>
                        <div class="info-item">
                            <span class="info-label">Entrada:</span>
                            <span class="info-value"><?php echo date('H:i', strtotime($registo_hoje['hora_entrada'])); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Saída:</span>
                            <span class="info-value"><?php echo date('H:i', strtotime($registo_hoje['hora_saida'])); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Horas:</span>
                            <span class="info-value"><?php echo horas_para_texto($registo_hoje['horas_trabalhadas']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Estado:</span>
                            <span class="info-value">
                                <?php echo $registo_hoje['validado'] ? 'Validado' : ' Pendente'; ?>
                            </span>
                        </div>
                    </div>

                    <div style="display: flex; gap: 15px; justify-content: center;">
                        <a href="ver_horas.php" class="btn btn-primary">
                             Ver Todas as Horas
                        </a>
                        <a href="dashboard.php" class="btn btn-secondary">
                             Voltar ao Dashboard
                        </a>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- FORMULÁRIO DE REGISTO -->
            
            <!-- Info do Estágio -->
            <div class="info-box">
                <h3>Informações do Estágio</h3>
                <div class="info-item">
                    <span class="info-label">Empresa:</span>
                    <span class="info-value"><?php echo htmlspecialchars($estagio['nome_empresa']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Período:</span>
                    <span class="info-value">
                        <?php echo date('d/m/Y', strtotime($estagio['data_inicio'])); ?> 
                        até 
                        <?php echo date('d/m/Y', strtotime($estagio['data_fim'])); ?>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-label">Horas Previstas:</span>
                    <span class="info-value"><?php echo $estagio['horas_totais_previstas']; ?>h</span>
                </div>
            </div>

            <!-- Alertas -->
            <?php if (isset($_GET['sucesso'])): ?>
                <div class="alert alert-success">
                    <span style="font-size: 24px;"></span>
                    <div>
                        <strong>Horas registadas com sucesso!</strong><br>
                        <small>O seu registo foi guardado e está pendente de validação pelo professor.</small>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['erro'])): ?>
                <div class="alert alert-error">
                    <span style="font-size: 24px;"></span>
                    <div>
                        <strong>Erro ao registar horas!</strong><br>
                        <small>
                            <?php
                            $erro = $_GET['erro'];
                            if ($erro === 'campos') echo 'Por favor, preencha todos os campos obrigatórios.';
                            elseif ($erro === 'duplicado') echo 'Já existe um registo para esta data.';
                            elseif ($erro === 'horas_invalidas') echo 'A hora de saída deve ser posterior à hora de entrada.';
                            else echo 'Ocorreu um erro. Tente novamente.';
                            ?>
                        </small>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Formulário -->
            <div class="form-container">
                <form method="POST" action="processar_horas.php" id="formHoras">
                    <input type="hidden" name="id_estagio" value="<?php echo $estagio['id_estagio']; ?>">

                    <div class="form-section">
                        <div class="form-section-title">Data e Horário</div>

                        <div class="form-group">
                            <label for="data_registo">
                                Data <span class="required">*</span>
                            </label>
                            <input 
                                type="date" 
                                id="data_registo" 
                                name="data_registo" 
                                value="<?php echo date('Y-m-d'); ?>"
                                min="<?php echo $estagio['data_inicio']; ?>"
                                max="<?php echo min(date('Y-m-d'), $estagio['data_fim']); ?>"
                                required
                            >
                            <div class="help-text">Selecione a data do trabalho realizado</div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="hora_entrada">
                                    Hora de Entrada <span class="required">*</span>
                                </label>
                                <input 
                                    type="time" 
                                    id="hora_entrada" 
                                    name="hora_entrada" 
                                    required
                                    onchange="calcularHoras()"
                                >
                            </div>

                            <div class="form-group">
                                <label for="hora_saida">
                                    Hora de Saída <span class="required">*</span>
                                </label>
                                <input 
                                    type="time" 
                                    id="hora_saida" 
                                    name="hora_saida" 
                                    required
                                    onchange="calcularHoras()"
                                >
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="minutos_pausa">
                                Minutos de Pausa <span class="required">*</span>
                            </label>
                            <input 
                                type="number" 
                                id="minutos_pausa" 
                                name="minutos_pausa" 
                                value="<?php echo $estagio['minutos_pausa']; ?>"
                                min="0"
                                max="240"
                                step="5"
                                required
                                onchange="calcularHoras()"
                            >
                            <div class="help-text">
                                Pausa sugerida: <?php echo $estagio['minutos_pausa']; ?> minutos 
                                (pode ajustar se necessário)
                            </div>
                        </div>

                        <!-- Horas Calculadas -->
                        <div class="calculated-hours" id="horasCalculadas" style="display: none;">
                            <div class="label">Horas Trabalhadas</div>
                            <div class="value" id="totalHoras">0.00h</div>
                            <div class="subtext" id="calculoDetalhes">Com pausa de 30 minutos</div>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title"> Observações</div>

                        <div class="form-group">
                            <label for="observacoes">Observações (opcional)</label>
                            <textarea 
                                id="observacoes" 
                                name="observacoes" 
                                placeholder="Descreva brevemente as atividades realizadas neste dia..."
                            ></textarea>
                            <div class="help-text">Pode adicionar detalhes sobre o trabalho realizado</div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            Guardar Registo
                        </button>
                        <a href="dashboard.php" class="btn btn-secondary">
                             Cancelar
                        </a>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </main>

    <script>
        /**
         * Converte um total de minutos para texto legível
         * Exemplos: 90 → "1h 30min" | 60 → "1h" | 45 → "45min"
         */
        function minutosParaTexto(minutos) {
            const h = Math.floor(minutos / 60);
            const m = minutos % 60;
            if (h === 0) return m + 'min';
            if (m === 0) return h + 'h';
            return h + 'h ' + String(m).padStart(2, '0') + 'min';
        }

        function calcularHoras() {
            const entrada = document.getElementById('hora_entrada').value;
            const saida   = document.getElementById('hora_saida').value;
            const minutosPausa = parseInt(document.getElementById('minutos_pausa').value) || 0;

            if (entrada && saida) {
                // Converter horas e minutos para total de minutos desde meia-noite
                const [hEntrada, mEntrada] = entrada.split(':').map(Number);
                const [hSaida,   mSaida  ] = saida.split(':').map(Number);

                const minutosEntrada = hEntrada * 60 + mEntrada;
                const minutosSaida   = hSaida   * 60 + mSaida;

                // Calcular diferença total em minutos
                let diferencaMinutos = minutosSaida - minutosEntrada;

                if (diferencaMinutos <= 0) {
                    alert('A hora de saída deve ser posterior à hora de entrada!');
                    document.getElementById('hora_saida').value = '';
                    return;
                }

                // Minutos totais sem pausa (para mostrar no detalhe)
                const minutosTotais = diferencaMinutos;

                // Subtrair pausa
                diferencaMinutos -= minutosPausa;
                if (diferencaMinutos < 0) diferencaMinutos = 0;

                // Mostrar resultado em formato legível (ex: 7h 30min)
                document.getElementById('totalHoras').textContent = minutosParaTexto(diferencaMinutos);

                // Detalhe do cálculo (ex: 8h 00min total − 30min pausa = 7h 30min trabalhadas)
                document.getElementById('calculoDetalhes').textContent =
                    minutosParaTexto(minutosTotais) + ' total'
                    + ' − ' + minutosParaTexto(minutosPausa) + ' pausa'
                    + ' = ' + minutosParaTexto(diferencaMinutos) + ' trabalhadas';

                document.getElementById('horasCalculadas').style.display = 'block';
            }
        }

        // Validação do formulário
        document.getElementById('formHoras').addEventListener('submit', function(e) {
            const entrada = document.getElementById('hora_entrada').value;
            const saida = document.getElementById('hora_saida').value;
            const minutosPausa = document.getElementById('minutos_pausa').value;
            
            if (!entrada || !saida || !minutosPausa) {
                e.preventDefault();
                alert('Por favor, preencha todos os campos obrigatórios.');
                return false;
            }
        });
    </script>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
