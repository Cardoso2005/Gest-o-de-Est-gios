<?php
require_once '../verificar_auth.php';
verificar_permissao('admin');
$user = obter_usuario_atual();
$nome = $user['nome']; $email = $user['email'];
$pagina_ativa = 'estagios';

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");

$pendentes_empresas = $conn->query("SELECT COUNT(*) as t FROM empresas WHERE estado='pendente'")->fetch_assoc()['t'];

$msg = ''; $msg_tipo = '';

// ── CRIAR ESTÁGIO ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'criar') {
    $id_aluno       = intval($_POST['id_aluno']);
    $id_empresa     = intval($_POST['id_empresa']);
    $id_professor   = intval($_POST['id_professor']);
    $data_inicio    = $_POST['data_inicio'];
    $data_fim       = $_POST['data_fim'];
    $horas_previstas= intval($_POST['horas_previstas']);
    $descricao      = trim($_POST['descricao'] ?? '');

    if ($id_aluno && $id_empresa && $id_professor && $data_inicio && $data_fim && $horas_previstas) {
        $s = $conn->prepare("INSERT INTO estagios (id_aluno,id_empresa,id_professor_orientador,data_inicio,data_fim,horas_totais_previstas,descricao_funcoes,estado) VALUES (?,?,?,?,?,?,?,'planeado')");
        $s->bind_param("iiissis", $id_aluno, $id_empresa, $id_professor, $data_inicio, $data_fim, $horas_previstas, $descricao);
        if ($s->execute()) { $msg = 'Estágio criado com sucesso!'; $msg_tipo = 'success'; }
        else               { $msg = 'Erro ao criar estágio.';      $msg_tipo = 'danger'; }
        $s->close();
    } else {
        $msg = 'Preenche todos os campos obrigatórios.'; $msg_tipo = 'warning';
    }
}

// ── MUDAR ESTADO ─────────────────────────────────────────────────────────────
if (isset($_GET['acao']) && isset($_GET['id'])) {
    $id   = intval($_GET['id']);
    $acao = $_GET['acao'];
    $estados_validos = ['planeado','em_curso','concluido','cancelado'];
    if (in_array($acao, $estados_validos)) {
        $s = $conn->prepare("UPDATE estagios SET estado=? WHERE id_estagio=?");
        $s->bind_param("si", $acao, $id); $s->execute(); $s->close();
        header("Location: estagios.php?msg=estado"); exit;
    }
}

// ── LISTAS PARA O FORMULÁRIO ──────────────────────────────────────────────────
$alunos = [];
$res = $conn->query("SELECT a.id_aluno, u.nome_completo, a.numero_aluno FROM alunos a INNER JOIN utilizadores u ON a.id_utilizador=u.id_utilizador WHERE u.ativo=1 ORDER BY u.nome_completo");
while ($r = $res->fetch_assoc()) $alunos[] = $r;

$professores = [];
$res = $conn->query("SELECT p.id_professor, u.nome_completo FROM professores p INNER JOIN utilizadores u ON p.id_utilizador=u.id_utilizador WHERE u.ativo=1 ORDER BY u.nome_completo");
while ($r = $res->fetch_assoc()) $professores[] = $r;

$empresas_ativas = [];
$res = $conn->query("SELECT id_empresa, nome_empresa FROM empresas WHERE estado='ativa' ORDER BY nome_empresa");
while ($r = $res->fetch_assoc()) $empresas_ativas[] = $r;

// ── LISTA DE ESTÁGIOS ─────────────────────────────────────────────────────────
$filtro  = isset($_GET['filtro']) ? $_GET['filtro'] : 'todos';
$where   = $filtro !== 'todos' ? "WHERE e.estado='$filtro'" : '';

$estagios = [];
$sql = "SELECT e.id_estagio, e.estado, e.data_inicio, e.data_fim, e.horas_totais_previstas,
               u_aluno.nome_completo AS nome_aluno, a.numero_aluno,
               emp.nome_empresa,
               u_prof.nome_completo AS nome_professor,
               COALESCE(SUM(rh.horas_trabalhadas),0) AS horas_feitas
        FROM estagios e
        INNER JOIN alunos a ON e.id_aluno=a.id_aluno
        INNER JOIN utilizadores u_aluno ON a.id_utilizador=u_aluno.id_utilizador
        INNER JOIN empresas emp ON e.id_empresa=emp.id_empresa
        INNER JOIN professores p ON e.id_professor_orientador=p.id_professor
        INNER JOIN utilizadores u_prof ON p.id_utilizador=u_prof.id_utilizador
        LEFT JOIN registos_horas rh ON e.id_estagio=rh.id_estagio
        $where
        GROUP BY e.id_estagio ORDER BY e.data_inicio DESC";
$res = $conn->query($sql);
while ($r = $res->fetch_assoc()) $estagios[] = $r;
$conn->close();

$estados = ['planeado'=>['badge-info','Planeado'],'em_curso'=>['badge-warning','Em Curso'],'concluido'=>['badge-success',' Concluído'],'cancelado'=>['badge-secondary',' Cancelado']];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Estágios - Admin FCT</title>
<link rel="stylesheet" href="../css/estilo.css">
<style>
.sidebar{background-color:#1a0d2e}.sidebar-header{background-color:#2a1548}
.menu-item:hover{background-color:rgba(142,68,173,0.1);border-left-color:#8e44ad}
.menu-item.active{background-color:rgba(142,68,173,0.15);border-left-color:#8e44ad}
.filtros{display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;}
.filtro-btn{padding:7px 16px;border-radius:20px;text-decoration:none;font-size:13px;font-weight:600;border:2px solid #e0e0e0;color:#666;transition:all .2s;}
.filtro-btn.ativo{background:#8e44ad;color:white;border-color:#8e44ad;}
.filtro-btn:hover{border-color:#8e44ad;color:#8e44ad;}
.form-criar{background:white;border-radius:12px;padding:25px 30px;box-shadow:0 2px 8px rgba(0,0,0,.06);margin-bottom:25px;display:none;}
.form-criar.aberto{display:block;}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:15px;}
.form-grid-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:15px;}
.campo label{display:block;font-size:13px;font-weight:600;color:#2c3e50;margin-bottom:5px;}
.campo select, .campo input, .campo textarea{width:100%;padding:9px 12px;border:1.5px solid #e0e0e0;border-radius:8px;font-size:14px;font-family:inherit;transition:border-color .2s;}
.campo select:focus,.campo input:focus,.campo textarea:focus{outline:none;border-color:#8e44ad;box-shadow:0 0 0 3px rgba(142,68,173,.1);}
.tabela th{padding:10px 15px;text-align:left;background:#f8f9fa;border-bottom:2px solid #ecf0f1;font-size:11px;font-weight:700;text-transform:uppercase;color:#7f8c8d;}
.tabela td{padding:13px 15px;border-bottom:1px solid #f0f0f0;font-size:13px;vertical-align:middle;}
.tabela tr:hover td{background:#f8f9fa;}
.mini-bar{width:80px;height:5px;background:#ecf0f1;border-radius:3px;display:inline-block;vertical-align:middle;margin-left:6px;}
.mini-bar-fill{height:100%;background:#8e44ad;border-radius:3px;}
.estado-select{font-size:12px;padding:4px 8px;border:1px solid #e0e0e0;border-radius:6px;cursor:pointer;}
</style>
</head>
<body>
<?php include 'sidebar.php'; ?>
<main class="main-content">

  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
    <div>
      <h1 style="font-size:22px;font-weight:700;color:#2c3e50;"> Gestão de Estágios</h1>
      <p style="color:#7f8c8d;font-size:14px;margin-top:4px;"><?php echo count($estagios); ?> estágio<?php echo count($estagios)!=1?'s':''; ?></p>
    </div>
    <button onclick="document.getElementById('formCriar').classList.toggle('aberto')" class="btn btn-primary">
      Novo Estágio
    </button>
  </div>

  <?php if ($msg): ?>
    <div class="badge badge-<?php echo $msg_tipo; ?>" style="padding:12px 18px;font-size:14px;border-radius:8px;display:block;margin-bottom:20px;"><?php echo htmlspecialchars($msg); ?></div>
  <?php endif; ?>
  <?php if (isset($_GET['msg']) && $_GET['msg']==='estado'): ?>
    <div class="badge badge-success" style="padding:12px 18px;font-size:14px;border-radius:8px;display:block;margin-bottom:20px;"> Estado do estágio atualizado.</div>
  <?php endif; ?>

  <!-- FORMULÁRIO CRIAR -->
  <div class="form-criar" id="formCriar">
    <h3 style="font-size:16px;font-weight:700;color:#2c3e50;margin-bottom:20px;">Criar Novo Estágio</h3>
    <form method="POST" action="estagios.php">
      <input type="hidden" name="acao" value="criar">
      <div class="form-grid" style="margin-bottom:15px;">
        <div class="campo">
          <label>Aluno *</label>
          <select name="id_aluno" required>
            <option value="">— Selecionar aluno —</option>
            <?php foreach ($alunos as $a): ?>
              <option value="<?php echo $a['id_aluno']; ?>"><?php echo htmlspecialchars($a['nome_completo']); ?> (<?php echo $a['numero_aluno']; ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="campo">
          <label>Professor Orientador *</label>
          <select name="id_professor" required>
            <option value="">— Selecionar professor —</option>
            <?php foreach ($professores as $p): ?>
              <option value="<?php echo $p['id_professor']; ?>"><?php echo htmlspecialchars($p['nome_completo']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-grid" style="margin-bottom:15px;">
        <div class="campo">
          <label>Empresa *</label>
          <select name="id_empresa" required>
            <option value="">— Selecionar empresa —</option>
            <?php foreach ($empresas_ativas as $emp): ?>
              <option value="<?php echo $emp['id_empresa']; ?>"><?php echo htmlspecialchars($emp['nome_empresa']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="campo">
          <label>Horas FCT Previstas *</label>
          <input type="number" name="horas_previstas" min="1" max="1000" value="600" required>
        </div>
      </div>
      <div class="form-grid-3" style="margin-bottom:15px;">
        <div class="campo">
          <label>Data de Início *</label>
          <input type="date" name="data_inicio" required>
        </div>
        <div class="campo">
          <label>Data de Fim *</label>
          <input type="date" name="data_fim" required>
        </div>
        <div class="campo">
          <label>Descrição de Funções</label>
          <input type="text" name="descricao" placeholder="Ex: Desenvolvimento web">
        </div>
      </div>
      <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary">Criar Estágio</button>
        <button type="button" onclick="document.getElementById('formCriar').classList.remove('aberto')" class="btn btn-secondary">Cancelar</button>
      </div>
    </form>
  </div>

  <!-- FILTROS -->
  <div class="filtros">
    <a href="estagios.php?filtro=todos"     class="filtro-btn <?php echo $filtro==='todos'?'ativo':''; ?>">Todos</a>
    <a href="estagios.php?filtro=planeado"  class="filtro-btn <?php echo $filtro==='planeado'?'ativo':''; ?>">Planeados</a>
    <a href="estagios.php?filtro=em_curso"  class="filtro-btn <?php echo $filtro==='em_curso'?'ativo':''; ?>">Em Curso</a>
    <a href="estagios.php?filtro=concluido" class="filtro-btn <?php echo $filtro==='concluido'?'ativo':''; ?>">Concluídos</a>
    <a href="estagios.php?filtro=cancelado" class="filtro-btn <?php echo $filtro==='cancelado'?'ativo':''; ?>">Cancelados</a>
  </div>

  <!-- TABELA -->
  <div class="content-section" style="padding:0;overflow:hidden;">
    <?php if (empty($estagios)): ?>
      <div class="empty-state" style="padding:40px;"><?php echo icone('lista', 48); ?><h3>Nenhum estágio encontrado</h3></div>
    <?php else: ?>
    <table class="tabela" style="width:100%;border-collapse:collapse;">
      <thead>
        <tr>
          <th>Aluno</th><th>Empresa</th><th>Professor</th><th>Período</th><th>Progresso</th><th>Estado</th><th>Ação</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($estagios as $e):
          $lbl = $estados[$e['estado']] ?? ['badge-secondary',$e['estado']];
          $perc = $e['horas_totais_previstas'] > 0 ? min(100, round(($e['horas_feitas']/$e['horas_totais_previstas'])*100)) : 0;
        ?>
        <tr>
          <td>
            <div style="font-weight:600;color:#2c3e50;"><?php echo htmlspecialchars($e['nome_aluno']); ?></div>
            <div style="font-size:11px;color:#95a5a6;">Nº <?php echo htmlspecialchars($e['numero_aluno']); ?></div>
          </td>
          <td style="color:#7f8c8d;"><?php echo htmlspecialchars($e['nome_empresa']); ?></td>
          <td style="color:#7f8c8d;"><?php echo htmlspecialchars($e['nome_professor']); ?></td>
          <td style="font-size:12px;color:#95a5a6;">
            <?php echo date('d/m/Y',strtotime($e['data_inicio'])); ?><br>→ <?php echo date('d/m/Y',strtotime($e['data_fim'])); ?>
          </td>
          <td>
            <span style="font-size:12px;color:#7f8c8d;"><?php echo horas_para_texto($e['horas_feitas']); ?>/<?php echo $e['horas_totais_previstas']; ?>h</span>
            <div class="mini-bar"><div class="mini-bar-fill" style="width:<?php echo $perc; ?>%"></div></div>
            <span style="font-size:11px;color:#95a5a6;"><?php echo $perc; ?>%</span>
          </td>
          <td><span class="badge <?php echo $lbl[0]; ?>"><?php echo $lbl[1]; ?></span></td>
          <td>
            <select class="estado-select" onchange="location.href='estagios.php?acao='+this.value+'&id=<?php echo $e['id_estagio']; ?>&filtro=<?php echo $filtro; ?>'">
              <?php foreach ($estados as $k=>$v): ?>
                <option value="<?php echo $k; ?>" <?php echo $e['estado']===$k?'selected':''; ?>><?php echo $v[1]; ?></option>
              <?php endforeach; ?>
            </select>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</main>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>