<?php
/**
 * EMPRESAS.PHP — Painel de Administração
 * 
 * Lista todas as empresas registadas com filtragem por estado
 * e pesquisa em tempo real por nome, NIF ou localidade.
 * Permite aprovar, rejeitar, activar e desactivar empresas.
 */

require_once '../verificar_auth.php';
verificar_permissao('admin');

$user  = obter_usuario_atual();
$nome  = $user['nome'];
$email = $user['email'];
$pagina_ativa = 'empresas';

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");

// ── Ações de aprovação / rejeição via GET ─────────────────────────────────────
if (isset($_GET['acao']) && isset($_GET['id'])) {
    $id   = intval($_GET['id']);
    $acao = $_GET['acao'];

    if ($acao === 'aprovar') {
        $s = $conn->prepare("UPDATE empresas SET estado='ativa', ativo=1 WHERE id_empresa=?");
        $s->bind_param("i", $id); $s->execute(); $s->close();
        header("Location: empresas.php?msg=aprovada"); exit;
    }
    if ($acao === 'rejeitar') {
        $s = $conn->prepare("UPDATE empresas SET estado='rejeitada', ativo=0 WHERE id_empresa=?");
        $s->bind_param("i", $id); $s->execute(); $s->close();
        header("Location: empresas.php?msg=rejeitada"); exit;
    }
    if ($acao === 'ativar') {
        $s = $conn->prepare("UPDATE empresas SET estado='ativa', ativo=1 WHERE id_empresa=?");
        $s->bind_param("i", $id); $s->execute(); $s->close();
        header("Location: empresas.php?msg=ativada"); exit;
    }
    if ($acao === 'desativar') {
        $s = $conn->prepare("UPDATE empresas SET estado='rejeitada', ativo=0 WHERE id_empresa=?");
        $s->bind_param("i", $id); $s->execute(); $s->close();
        header("Location: empresas.php?msg=desativada"); exit;
    }
}

// Contagem de empresas pendentes (para badge na sidebar)
$pendentes_empresas = $conn->query("SELECT COUNT(*) as t FROM empresas WHERE estado='pendente'")->fetch_assoc()['t'];

// ── Filtro por estado ────────────────────────────────────────────────────────
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : 'todas';
$where  = '';
if ($filtro === 'pendente')  $where = "WHERE estado='pendente'";
if ($filtro === 'ativa')     $where = "WHERE estado='ativa'";
if ($filtro === 'rejeitada') $where = "WHERE estado='rejeitada'";

// Busca empresas ordenadas alfabeticamente por nome
// Pendentes vêm primeiro dentro de cada filtro
$empresas = [];
$res = $conn->query(
    "SELECT id_empresa, nome_empresa, nif, email_contacto, nome_responsavel,
            area_atividade, localidade, telefone, estado, ativo, data_registo
     FROM empresas
     $where
     ORDER BY FIELD(estado,'pendente','ativa','rejeitada'), nome_empresa ASC"
);
while ($r = $res->fetch_assoc()) {
    $empresas[] = $r;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Empresas - Admin FCT</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        /* ── Cores sidebar admin (violeta) ── */
        .sidebar { background-color: #1a0d2e; }
        .sidebar-header { background-color: #2a1548; }
        .menu-item:hover  { background-color: rgba(142,68,173,0.1); border-left-color: #8e44ad; }
        .menu-item.active { background-color: rgba(142,68,173,0.15); border-left-color: #8e44ad; }

        /* ── Filtros de estado ── */
        .filtros { display: flex; gap: 8px; margin-bottom: 20px; flex-wrap: wrap; }
        .filtro-btn {
            padding: 7px 16px; border-radius: 20px; text-decoration: none;
            font-size: 13px; font-weight: 600; border: 2px solid #e0e0e0;
            color: #666; transition: all .2s;
        }
        .filtro-btn.ativo  { background: #8e44ad; color: white; border-color: #8e44ad; }
        .filtro-btn:hover  { border-color: #8e44ad; color: #8e44ad; }

        /* ── Barra de pesquisa ── */
        .barra-pesquisa {
            display: flex; align-items: center; gap: 10px;
            background: white; border: 2px solid #ecf0f1;
            border-radius: 8px; padding: 10px 15px; margin-bottom: 20px;
            transition: border-color .2s;
        }
        .barra-pesquisa:focus-within { border-color: #8e44ad; }
        .barra-pesquisa .icone { color: #95a5a6; flex-shrink: 0; }
        .barra-pesquisa input  {
            border: none; outline: none; flex: 1;
            font-size: 14px; background: transparent; color: #2c3e50;
        }
        .barra-pesquisa input::placeholder { color: #b2bec3; }

        /* ── Cards de empresa ── */
        .empresa-card {
            background: white; border-radius: 10px; padding: 20px 25px;
            margin-bottom: 12px; box-shadow: 0 2px 8px rgba(0,0,0,.05);
            display: flex; justify-content: space-between; align-items: center;
            gap: 20px; border-left: 4px solid #e0e0e0; transition: box-shadow .2s;
        }
        .empresa-card:hover    { box-shadow: 0 4px 15px rgba(0,0,0,.08); }
        .empresa-card.pendente  { border-left-color: #e74c3c; }
        .empresa-card.ativa     { border-left-color: #27ae60; }
        .empresa-card.rejeitada { border-left-color: #95a5a6; opacity: .75; }

        .empresa-info h4  { font-size: 15px; font-weight: 700; color: #2c3e50; margin-bottom: 5px; }
        .empresa-info p   { font-size: 13px; color: #7f8c8d; line-height: 1.6; }
        .empresa-acoes    { display: flex; gap: 8px; flex-shrink: 0; }

        /* Sem resultados */
        .sem-resultados { display: none; text-align: center; padding: 40px 20px; color: #95a5a6; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">

    <!-- Cabeçalho da página -->
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:25px;">
        <div>
            <h1 style="font-size:22px; font-weight:700; color:#2c3e50;">Gestão de Empresas</h1>
            <p style="color:#7f8c8d; font-size:14px; margin-top:4px;">
                <?php echo count($empresas); ?> empresa<?php echo count($empresas) != 1 ? 's' : ''; ?>
                <?php echo $filtro === 'todas' ? 'no total' : 'com filtro «' . htmlspecialchars($filtro) . '»'; ?>
            </p>
        </div>
    </div>

    <!-- Mensagem de feedback após acções -->
    <?php if (isset($_GET['msg'])): ?>
        <?php
        $msgs = [
            'aprovada'   => ['success', 'Empresa aprovada com sucesso.'],
            'rejeitada'  => ['danger',  'Empresa rejeitada.'],
            'ativada'    => ['success', 'Empresa reactivada.'],
            'desativada' => ['warning', 'Empresa desactivada.'],
        ];
        $m = $msgs[$_GET['msg']] ?? null;
        ?>
        <?php if ($m): ?>
            <div class="badge badge-<?php echo $m[0]; ?>" style="padding:12px 18px; font-size:14px; border-radius:8px; display:block; margin-bottom:20px;">
                <?php echo htmlspecialchars($m[1]); ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Filtros por estado -->
    <div class="filtros">
        <a href="empresas.php?filtro=todas"     class="filtro-btn <?php echo $filtro === 'todas'     ? 'ativo' : ''; ?>">Todas</a>
        <a href="empresas.php?filtro=pendente"  class="filtro-btn <?php echo $filtro === 'pendente'  ? 'ativo' : ''; ?>">
            Pendentes
            <?php if ($pendentes_empresas > 0): ?>
                <span style="background:#e74c3c; color:white; border-radius:10px; padding:1px 7px; font-size:11px; margin-left:5px;">
                    <?php echo $pendentes_empresas; ?>
                </span>
            <?php endif; ?>
        </a>
        <a href="empresas.php?filtro=ativa"     class="filtro-btn <?php echo $filtro === 'ativa'     ? 'ativo' : ''; ?>">Ativas</a>
        <a href="empresas.php?filtro=rejeitada" class="filtro-btn <?php echo $filtro === 'rejeitada' ? 'ativo' : ''; ?>">Rejeitadas</a>
    </div>

    <!-- Pesquisa em tempo real por nome, NIF ou localidade -->
    <div class="barra-pesquisa">
        <span class="icone"><?php echo icone('pesquisar', 18); ?></span>
        <input
            type="text"
            id="campoPesquisa"
            placeholder="Pesquisar por nome, NIF ou localidade..."
            oninput="filtrarEmpresas()"
            autocomplete="off"
        >
    </div>

    <!-- Lista de empresas -->
    <?php if (empty($empresas)): ?>
        <div class="empty-state">
            <?php echo icone('empresa', 48); ?>
            <h3>Nenhuma empresa encontrada</h3>
            <p>Não há empresas com este filtro.</p>
        </div>
    <?php else: ?>
        <div id="listaEmpresas">
            <?php foreach ($empresas as $emp):
                $estado = $emp['estado'] ?? ($emp['ativo'] ? 'ativa' : 'rejeitada');
                $labels = [
                    'pendente'  => ['badge-danger',    'Pendente'],
                    'ativa'     => ['badge-success',   'Ativa'],
                    'rejeitada' => ['badge-secondary', 'Rejeitada'],
                ];
                $lbl = $labels[$estado] ?? ['badge-secondary', $estado];

                // Atributos data-* para filtragem no cliente
                $data_nome  = strtolower($emp['nome_empresa']);
                $data_nif   = strtolower($emp['nif'] ?? '');
                $data_local = strtolower($emp['localidade'] ?? '');
            ?>
            <div class="empresa-card <?php echo htmlspecialchars($estado); ?>"
                 data-nome="<?php echo $data_nome; ?>"
                 data-nif="<?php echo $data_nif; ?>"
                 data-localidade="<?php echo $data_local; ?>">

                <div class="empresa-info" style="flex:1;">
                    <h4>
                        <?php echo htmlspecialchars($emp['nome_empresa']); ?>
                        <span class="badge <?php echo $lbl[0]; ?>" style="margin-left:10px; font-size:11px;">
                            <?php echo $lbl[1]; ?>
                        </span>
                    </h4>
                    <p>
                        <?php echo htmlspecialchars($emp['email_contacto']); ?>
                        <?php if ($emp['nome_responsavel']): ?>
                            &nbsp;·&nbsp; <?php echo htmlspecialchars($emp['nome_responsavel']); ?>
                        <?php endif; ?>
                        <?php if ($emp['area_atividade']): ?>
                            &nbsp;·&nbsp; <?php echo htmlspecialchars($emp['area_atividade']); ?>
                        <?php endif; ?>
                        <?php if ($emp['localidade']): ?>
                            &nbsp;·&nbsp; <?php echo htmlspecialchars($emp['localidade']); ?>
                        <?php endif; ?>
                        &nbsp;·&nbsp; <?php echo date('d/m/Y', strtotime($emp['data_registo'])); ?>
                        <?php if ($emp['nif']): ?>
                            &nbsp;·&nbsp; NIF: <?php echo htmlspecialchars($emp['nif']); ?>
                        <?php endif; ?>
                    </p>
                </div>

                <!-- Botões de acção conforme o estado actual -->
                <div class="empresa-acoes">
                    <?php if ($estado === 'pendente'): ?>
                        <a href="empresas.php?acao=aprovar&id=<?php echo $emp['id_empresa']; ?>&filtro=<?php echo $filtro; ?>"
                           class="btn btn-success btn-sm"
                           onclick="return confirm('Aprovar «<?php echo htmlspecialchars(addslashes($emp['nome_empresa'])); ?>»?')">
                            Aprovar
                        </a>
                        <a href="empresas.php?acao=rejeitar&id=<?php echo $emp['id_empresa']; ?>&filtro=<?php echo $filtro; ?>"
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Rejeitar «<?php echo htmlspecialchars(addslashes($emp['nome_empresa'])); ?>»?')">
                            Rejeitar
                        </a>
                    <?php elseif ($estado === 'ativa'): ?>
                        <a href="empresas.php?acao=desativar&id=<?php echo $emp['id_empresa']; ?>&filtro=<?php echo $filtro; ?>"
                           class="btn btn-secondary btn-sm"
                           onclick="return confirm('Desactivar esta empresa?')">
                            Desactivar
                        </a>
                    <?php else: ?>
                        <a href="empresas.php?acao=ativar&id=<?php echo $emp['id_empresa']; ?>&filtro=<?php echo $filtro; ?>"
                           class="btn btn-success btn-sm"
                           onclick="return confirm('Reactivar esta empresa?')">
                            Reactivar
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Mensagem quando a pesquisa não encontra resultados -->
        <div class="sem-resultados" id="semResultados">
            <?php echo icone('pesquisar', 40); ?>
            <p style="margin-top:10px; font-size:14px;">Nenhuma empresa corresponde à pesquisa.</p>
        </div>
    <?php endif; ?>

</main>

<script>
/**
 * Filtra os cards de empresa em tempo real.
 * Compara o termo com nome, NIF e localidade.
 */
function filtrarEmpresas() {
    const termo  = document.getElementById('campoPesquisa').value.toLowerCase().trim();
    const cards  = document.querySelectorAll('.empresa-card');
    let visiveis = 0;

    cards.forEach(card => {
        const coincide =
            card.dataset.nome.includes(termo)       ||
            card.dataset.nif.includes(termo)        ||
            card.dataset.localidade.includes(termo);

        card.style.display = coincide ? '' : 'none';
        if (coincide) visiveis++;
    });

    const msgSem = document.getElementById('semResultados');
    if (msgSem) {
        msgSem.style.display = (termo && visiveis === 0) ? 'block' : 'none';
    }
}
</script>

<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
