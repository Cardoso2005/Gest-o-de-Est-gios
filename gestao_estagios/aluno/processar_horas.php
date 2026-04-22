<?php
/**
 * PROCESSAR REGISTO DE HORAS
 * Backend para guardar horas na base de dados
 */

// Verificar autenticação
require_once '../verificar_auth.php';
verificar_permissao('aluno');

// Conectar à base de dados
require_once '../config.php';
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Erro na conexão: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// Verificar se é POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: registar_horas.php');
    exit;
}

// Obter dados do formulário
$id_estagio = isset($_POST['id_estagio']) ? intval($_POST['id_estagio']) : 0;
$data_registo = isset($_POST['data_registo']) ? trim($_POST['data_registo']) : '';
$hora_entrada = isset($_POST['hora_entrada']) ? trim($_POST['hora_entrada']) : '';
$hora_saida = isset($_POST['hora_saida']) ? trim($_POST['hora_saida']) : '';
$minutos_pausa = isset($_POST['minutos_pausa']) ? intval($_POST['minutos_pausa']) : 30;
$observacoes = isset($_POST['observacoes']) ? trim($_POST['observacoes']) : null;

// Validar campos obrigatórios
if (empty($id_estagio) || empty($data_registo) || empty($hora_entrada) || empty($hora_saida)) {
    header('Location: registar_horas.php?erro=campos');
    exit;
}

// Validar minutos de pausa (entre 0 e 240 minutos = 4 horas)
if ($minutos_pausa < 0 || $minutos_pausa > 240) {
    $minutos_pausa = 30; // Valor padrão se inválido
}

// Calcular horas trabalhadas
$entrada = strtotime($hora_entrada);
$saida = strtotime($hora_saida);

// Verificar se saída é posterior à entrada
if ($saida <= $entrada) {
    header('Location: registar_horas.php?erro=horas_invalidas');
    exit;
}

// Calcular diferença em horas (subtraindo os minutos de pausa configurados)
$diferencaSegundos = $saida - $entrada;
$diferencaMinutos = $diferencaSegundos / 60;
$horasTrabalhadas = ($diferencaMinutos - $minutos_pausa) / 60; // Converter para horas

// Garantir que não seja negativo
if ($horasTrabalhadas < 0) {
    $horasTrabalhadas = 0;
}

// Arredondar para 2 casas decimais
$horasTrabalhadas = round($horasTrabalhadas, 2);

// Verificar se já existe registo para esta data neste estágio
$sql_check = "SELECT id_registo FROM registos_horas 
              WHERE id_estagio = ? AND data_registo = ?";

$stmt = $conn->prepare($sql_check);
$stmt->bind_param("is", $id_estagio, $data_registo);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Já existe registo para este dia
    $stmt->close();
    $conn->close();
    header('Location: registar_horas.php?erro=duplicado');
    exit;
}
$stmt->close();

// Inserir registo na base de dados
$sql_insert = "INSERT INTO registos_horas 
               (id_estagio, data_registo, hora_entrada, hora_saida, horas_trabalhadas, minutos_pausa, observacoes, validado) 
               VALUES (?, ?, ?, ?, ?, ?, ?, 0)";

$stmt = $conn->prepare($sql_insert);
$stmt->bind_param("isssdis", $id_estagio, $data_registo, $hora_entrada, $hora_saida, $horasTrabalhadas, $minutos_pausa, $observacoes);

if ($stmt->execute()) {
    // Sucesso!
    $id_registo = $stmt->insert_id;
    
    // Opcional: Criar notificação para o professor
    // (implementar depois)
    
    $stmt->close();
    $conn->close();
    
    header('Location: registar_horas.php?sucesso=1');
    exit;
    
} else {
    // Erro ao inserir
    $stmt->close();
    $conn->close();
    
    header('Location: registar_horas.php?erro=sistema');
    exit;
}
?>
