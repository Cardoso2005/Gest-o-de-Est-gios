<?php
/**
 * PROCESSAR REGISTO — aluno | professor | empresa
 */
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: registo.php'); exit; }

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) { header('Location: registo.php?erro=sistema'); exit; }
$conn->set_charset('utf8mb4');

$tipo      = isset($_POST['tipo_conta'])  ? trim($_POST['tipo_conta'])       : '';
$nome      = isset($_POST['nome_completo']) ? trim($_POST['nome_completo'])   : '';
$email     = isset($_POST['email'])       ? trim(strtolower($_POST['email'])): '';
$telemovel = isset($_POST['telemovel'])   ? trim($_POST['telemovel'])        : '';
$password  = isset($_POST['password'])   ? $_POST['password']               : '';
$confirmar = isset($_POST['password_confirmar']) ? $_POST['password_confirmar'] : '';

if (!in_array($tipo, ['aluno','professor','empresa'])) {
    header('Location: registo.php?erro=tipo_invalido'); exit;
}

// Validacoes comuns (aluno e professor)
if ($tipo !== 'empresa') {
    if (empty($nome) || empty($email) || empty($password) || empty($confirmar)) {
        header('Location: registo.php?erro=campos'); exit;
    }
    if ($password !== $confirmar) { header('Location: registo.php?erro=passwords'); exit; }
    if (strlen($password) < 6)    { header('Location: registo.php?erro=password_curta'); exit; }

    // Email duplicado
    $chk = $conn->prepare('SELECT id_utilizador FROM utilizadores WHERE email = ? LIMIT 1');
    $chk->bind_param('s', $email);
    $chk->execute();
    $chk->store_result();
    if ($chk->num_rows > 0) { $chk->close(); $conn->close(); header('Location: registo.php?erro=email_existe'); exit; }
    $chk->close();

    $hash = password_hash($password, PASSWORD_BCRYPT);
}

// ══════════════════════════════════════════════════════════════
// ALUNO
// ══════════════════════════════════════════════════════════════
if ($tipo === 'aluno') {
    $numero_aluno    = isset($_POST['numero_aluno'])    ? trim($_POST['numero_aluno'])    : '';
    $data_nascimento = isset($_POST['data_nascimento']) ? trim($_POST['data_nascimento']) : '';
    $id_turma        = isset($_POST['id_turma'])        ? intval($_POST['id_turma'])      : 1;

    if (empty($numero_aluno) || empty($data_nascimento)) {
        header('Location: registo.php?erro=campos_aluno'); exit;
    }
    if ($id_turma <= 0) $id_turma = 1;

    $conn->begin_transaction();
    try {
        $s = $conn->prepare('INSERT INTO utilizadores (email,password_hash,nome_completo,tipo_utilizador,ativo) VALUES (?,?,?,"aluno",1)');
        $s->bind_param('sss', $email, $hash, $nome);
        $s->execute();
        $id_u = $conn->insert_id;
        $s->close();

        $s2 = $conn->prepare('INSERT INTO alunos (id_utilizador,id_turma,numero_aluno,data_nascimento,telemovel) VALUES (?,?,?,?,?)');
        $s2->bind_param('iisss', $id_u, $id_turma, $numero_aluno, $data_nascimento, $telemovel);
        $s2->execute();
        $s2->close();

        $conn->commit(); $conn->close();
        header('Location: login.php?sucesso=registo'); exit;
    } catch (Exception $e) {
        $conn->rollback(); $conn->close();
        header('Location: registo.php?erro=sistema'); exit;
    }
}

// ══════════════════════════════════════════════════════════════
// PROFESSOR
// ══════════════════════════════════════════════════════════════
if ($tipo === 'professor') {
    $departamento = isset($_POST['departamento']) ? trim($_POST['departamento']) : '';

    $conn->begin_transaction();
    try {
        $s = $conn->prepare('INSERT INTO utilizadores (email,password_hash,nome_completo,tipo_utilizador,ativo) VALUES (?,?,?,"professor",1)');
        $s->bind_param('sss', $email, $hash, $nome);
        $s->execute();
        $id_u = $conn->insert_id;
        $s->close();

        $s2 = $conn->prepare('INSERT INTO professores (id_utilizador,departamento,telemovel) VALUES (?,?,?)');
        $s2->bind_param('iss', $id_u, $departamento, $telemovel);
        $s2->execute();
        $s2->close();

        $conn->commit(); $conn->close();
        header('Location: login.php?sucesso=registo'); exit;
    } catch (Exception $e) {
        $conn->rollback(); $conn->close();
        header('Location: registo.php?erro=sistema'); exit;
    }
}

// ══════════════════════════════════════════════════════════════
// EMPRESA
// ══════════════════════════════════════════════════════════════
if ($tipo === 'empresa') {
    $nome_empresa     = isset($_POST['nome_empresa'])     ? trim($_POST['nome_empresa'])     : '';
    $nif              = isset($_POST['nif'])              ? trim($_POST['nif'])              : '';
    $area_atividade   = isset($_POST['area_atividade'])   ? trim($_POST['area_atividade'])   : '';
    $morada           = isset($_POST['morada'])           ? trim($_POST['morada'])           : '';
    $localidade       = isset($_POST['localidade'])       ? trim($_POST['localidade'])       : '';
    $telefone_empresa = isset($_POST['telefone_empresa']) ? trim($_POST['telefone_empresa']) : '';
    $email_empresa    = !empty($_POST['email_empresa']) ? trim(strtolower($_POST['email_empresa'])) : $email;
    $nome_responsavel = isset($_POST['nome_responsavel']) ? trim($_POST['nome_responsavel']) : '';
    $pass_emp         = isset($_POST['password'])        ? $_POST['password']  : '';
    $conf_emp         = isset($_POST['password_confirmar']) ? $_POST['password_confirmar'] : '';

    if (empty($nome_empresa) || empty($email_empresa) || empty($pass_emp)) {
        header('Location: registo.php?erro=campos_empresa'); exit;
    }
    if ($pass_emp !== $conf_emp)      { header('Location: registo.php?erro=passwords'); exit; }
    if (strlen($pass_emp) < 6)         { header('Location: registo.php?erro=password_curta'); exit; }

    // Email duplicado na tabela empresas
    $chk2 = $conn->prepare('SELECT id_empresa FROM empresas WHERE email_contacto = ? LIMIT 1');
    $chk2->bind_param('s', $email_empresa);
    $chk2->execute();
    $chk2->store_result();
    if ($chk2->num_rows > 0) { $chk2->close(); $conn->close(); header('Location: registo.php?erro=email_existe'); exit; }
    $chk2->close();

    $hash_emp = password_hash($pass_emp, PASSWORD_BCRYPT);

    $codigo_postal = isset($_POST['codigo_postal']) ? trim($_POST['codigo_postal']) : '';

    // Inserir empresa na base de dados — fica em estado 'pendente' até o admin aprovar
    $s = $conn->prepare(
        "INSERT INTO empresas
            (nome_empresa, nif, area_atividade, morada, codigo_postal, localidade, telefone, email_contacto, nome_responsavel, password_hash, estado, ativo)
         VALUES
            (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendente', 0)"
    );
    $s->bind_param(
        'ssssssssss',
        $nome_empresa, $nif, $area_atividade, $morada, $codigo_postal,
        $localidade, $telefone_empresa, $email_empresa, $nome_responsavel, $hash_emp
    );

    if ($s->execute()) {
        $s->close(); $conn->close();
        header('Location: login.php?sucesso=registo_empresa'); exit;
    } else {
        $s->close(); $conn->close();
        header('Location: registo.php?erro=sistema'); exit;
    }
}

$conn->close();
header('Location: registo.php');
exit;
