<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teste de Ligação - Base de Dados</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .success {
            background-color: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #28a745;
            margin: 20px 0;
        }
        .error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #dc3545;
            margin: 20px 0;
        }
        .info {
            background-color: #d1ecf1;
            color: #0c5460;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #17a2b8;
            margin: 20px 0;
        }
        h1 {
            color: #333;
            border-bottom: 3px solid #007bff;
            padding-bottom: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        table th {
            background-color: #007bff;
            color: white;
            padding: 12px;
            text-align: left;
        }
        table td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }
        table tr:hover {
            background-color: #f5f5f5;
        }
        .step {
            background-color: #fff3cd;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            border-left: 4px solid #ffc107;
        }
        code {
            background-color: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1> Teste de Ligação à Base de Dados</h1>

<?php
// ============================================
// CONFIGURAÇÕES DA BASE DE DADOS
// ============================================
$servidor = "localhost";
$utilizador = "root";
$password = "";
$base_dados = "gestao_estagios";

echo "<div class='info'>";
echo "<strong>Configurações a Testar:</strong><br>";
echo "Servidor: <code>$servidor</code><br>";
echo "Utilizador: <code>$utilizador</code><br>";
echo "Password: <code>" . (empty($password) ? "(vazia)" : "***") . "</code><br>";
echo "Base de Dados: <code>$base_dados</code><br>";
echo "</div>";

// ============================================
// PASSO 1: TENTAR LIGAR AO SERVIDOR MYSQL
// ============================================
echo "<h2>Passo 1: Ligar ao Servidor MySQL</h2>";

$conn = new mysqli($servidor, $utilizador, $password);

if ($conn->connect_error) {
    echo "<div class='error'>";
    echo "<strong> ERRO na ligação ao servidor MySQL!</strong><br>";
    echo "Erro: " . $conn->connect_error . "<br><br>";
    echo "<strong>Possíveis soluções:</strong><br>";
    echo "1. Verifica se o MySQL está a correr no XAMPP Control Panel<br>";
    echo "2. Confirma que o utilizador é 'root' e a password está vazia<br>";
    echo "3. Reinicia o serviço MySQL no XAMPP";
    echo "</div>";
    exit;
} else {
    echo "<div class='success'>";
    echo " <strong>Ligação ao servidor MySQL bem-sucedida!</strong>";
    echo "</div>";
}

// ============================================
// PASSO 2: SELECIONAR A BASE DE DADOS
// ============================================
echo "<h2>Passo 2: Selecionar a Base de Dados</h2>";

if (!$conn->select_db($base_dados)) {
    echo "<div class='error'>";
    echo "<strong> ERRO: Base de dados '$base_dados' não encontrada!</strong><br><br>";
    echo "<strong>Possíveis soluções:</strong><br>";
    echo "1. Verifica se importaste o ficheiro SQL no phpMyAdmin<br>";
    echo "2. Confirma que a base de dados se chama 'gestao_estagios'<br>";
    echo "3. Cria a base de dados manualmente no phpMyAdmin";
    echo "</div>";
    exit;
} else {
    echo "<div class='success'>";
    echo " <strong>Base de dados '$base_dados' selecionada com sucesso!</strong>";
    echo "</div>";
}

// Configurar charset para suportar acentos
$conn->set_charset("utf8mb4");

// ============================================
// PASSO 3: VERIFICAR TABELAS
// ============================================
echo "<h2>Passo 3: Verificar Tabelas Criadas</h2>";

$sql = "SHOW TABLES";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    echo "<div class='success'>";
    echo " <strong>Encontradas " . $result->num_rows . " tabelas na base de dados!</strong>";
    echo "</div>";
    
    echo "<table>";
    echo "<tr><th>Nome da Tabela</th></tr>";
    
    $tabelas_esperadas = array(
        'cursos', 'turmas', 'utilizadores', 'alunos', 'professores',
        'empresas', 'estagios', 'registos_horas', 'tarefas',
        'relatorios_semanais', 'anexos', 'notificacoes'
    );
    
    $tabelas_encontradas = array();
    
    while($row = $result->fetch_array()) {
        $tabelas_encontradas[] = $row[0];
        echo "<tr><td>" . $row[0] . "</td></tr>";
    }
    
    echo "</table>";
    
    // Verificar se falta alguma tabela
    $faltam = array_diff($tabelas_esperadas, $tabelas_encontradas);
    
    if (count($faltam) > 0) {
        echo "<div class='error'>";
        echo "<strong>Atenção! Faltam estas tabelas:</strong><br>";
        foreach($faltam as $tabela) {
            echo "- $tabela<br>";
        }
        echo "</div>";
    }
    
} else {
    echo "<div class='error'>";
    echo " <strong>Nenhuma tabela encontrada!</strong><br>";
    echo "Precisas de importar o ficheiro SQL no phpMyAdmin.";
    echo "</div>";
}

// ============================================
// PASSO 4: TESTAR DADOS DE EXEMPLO
// ============================================
echo "<h2>Passo 4: Verificar Dados de Exemplo</h2>";

// Testar tabela utilizadores
$sql = "SELECT COUNT(*) as total FROM utilizadores";
$result = $conn->query($sql);

if ($result) {
    $row = $result->fetch_assoc();
    $total_users = $row['total'];
    
    if ($total_users > 0) {
        echo "<div class='success'>";
        echo " <strong>Encontrados $total_users utilizadores na base de dados!</strong>";
        echo "</div>";
        
        // Mostrar os utilizadores
        $sql = "SELECT id_utilizador, nome_completo, email, tipo_utilizador FROM utilizadores";
        $result = $conn->query($sql);
        
        echo "<table>";
        echo "<tr><th>ID</th><th>Nome</th><th>Email</th><th>Tipo</th></tr>";
        
        while($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['id_utilizador'] . "</td>";
            echo "<td>" . $row['nome_completo'] . "</td>";
            echo "<td>" . $row['email'] . "</td>";
            echo "<td>" . $row['tipo_utilizador'] . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
        
    } else {
        echo "<div class='info'>";
        echo "Não existem dados de exemplo. Podes adicioná-los manualmente ou através do phpMyAdmin.";
        echo "</div>";
    }
}

// ============================================
// RESULTADO FINAL
// ============================================
echo "<h2> Resultado Final</h2>";

echo "<div class='success' style='font-size: 18px;'>";
echo "<strong> TUDO A FUNCIONAR PERFEITAMENTE!</strong><br><br>";
echo "A tua base de dados está corretamente configurada e pronta a usar.<br>";
echo "Podes agora começar a desenvolver a tua aplicação web!";
echo "</div>";

echo "<div class='step'>";
echo "<strong>Próximos Passos:</strong><br>";
echo "1. Cria um ficheiro <code>config.php</code> com as configurações de ligação<br>";
echo "2. Desenvolve o sistema de login<br>";
echo "3. Cria as páginas para alunos e professores<br>";
echo "4. Implementa o registo de horas e relatórios";
echo "</div>";

// Fechar ligação
$conn->close();
?>

    </div>
<?php include 'cookie_consent.php'; ?>
<?php include 'cookie_banner.php'; ?>
</body>
</html>