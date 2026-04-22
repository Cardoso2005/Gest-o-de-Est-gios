<?php
/**
 * UTILIZADORES.PHP — Painel de Administração
 * 
 * Lista todos os utilizadores da plataforma com filtragem por tipo
 * e pesquisa em tempo real por nome ou e-mail.
 * Os resultados são ordenados alfabeticamente (A-Z).
 */

require_once '../verificar_auth.php';
verificar_permissao('admin');

$user  = obter_usuario_atual();
$nome  = $user['nome'];
$email = $user['email'];
$pagina_ativa = 'utilizadores';

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");

// Contagem de empresas pendentes (necessária para o badge da sidebar)
$pendentes_empresas = $conn->query("SELECT COUNT(*) as t FROM empresas WHERE estado='pendente'")->fetch_assoc()['t'];

// ── Ações de activar / desactivar utilizador ──────────────────────────────────
if (isset($_GET['acao']) && isset($_GET['id'])) {
    $id   = intval($_GET['id']);
    $acao = $_GET['acao'];

    if ($acao === 'ativar') {
        $s = $conn->prepare("UPDATE utilizadores SET ativo=1 WHERE id_utilizador=?");
        $s->bind_param("i", $id); $s->execute(); $s->close();
        header("Location: utilizadores.php?msg=ativado"); exit;
    }
    if ($acao === 'desativar') {
        $s = $conn->prepare("UPDATE utilizadores SET ativo=0 WHERE id_utilizador=?");
        $s->bind_param("i", $id); $s->execute(); $s->close();
        header("Location: utilizadores.php?msg=desativado"); exit;
    }
}

// ── Filtro por tipo de utilizador (URL: ?filtro=aluno etc.) ──────────────────
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : 'todos';
$where  = ($filtro !== 'todos') ? "WHERE tipo_utilizador='" . $conn->real_escape_string($filtro) . "'" : '';

// Busca os utilizadores ordenados alfabeticamente por nome (A-Z)
$utilizadores = [];
$res = $conn->query(
    "SELECT id_utilizador, nome_completo, email, tipo_utilizador, ativo, data_registo, ultimo_acesso
     FROM utilizadores
     $where
     ORDER BY nome_completo ASC"
);
while ($r = $res->fetch_assoc()) {
    $utilizadores[] = $r;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilizadores - Admin FCT</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        /* ── Cores sidebar admin (violeta) ── */
        .sidebar { background-color: #1a0d2e; }
        .sidebar-header { background-color: #2a1548; }
        .menu-item:hover  { background-color: rgba(142,68,173,0.1); border-left-color: #8e44ad; }
        .menu-item.active { background-color: rgba(142,68,173,0.15); border-left-color: #8e44ad; }

        /* ── Filtros de tipo ── */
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

        /* ── Tabela de utilizadores ── */
        .tabela th {
            padding: 10px 15px; text-align: left; background: #f8f9fa;
            border-bottom: 2px solid #ecf0f1; font-size: 11px;
            font-weight: 700; text-transform: uppercase; color: #7f8c8d;
        }
        .tabela td { padding: 13px 15px; border-bottom: 1px solid #f0f0f0; font-size: 14px; }
        .tabela tr:hover td { background: #f8f9fa; }

        /* Linha esbatem-se quando o utilizador está inactivo */
        .user-inativo td { opacity: .5; }

        /* Mensagem quando pesquisa não devolve resultados */
        .sem-resultados { display: none; text-align: center; padding: 40px 20px; color: #95a5a6; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">

    <!-- Cabeçalho da página -->
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:25px;">
        <div>
            <h1 style="font-size:22px; font-weight:700; color:#2c3e50;">Utilizadores</h1>
            <p style="color:#7f8c8d; font-size:14px; margin-top:4px;">
                <?php echo count($utilizadores); ?> utilizador<?php echo count($utilizadores) != 1 ? 'es' : ''; ?>
                <?php echo $filtro !== 'todos' ? ' com filtro «' . htmlspecialchars($filtro) . '»' : ''; ?>
            </p>
        </div>
    </div>

    <!-- Mensagem de feedback após acções (activar/desactivar) -->
    <?php if (isset($_GET['msg'])): ?>
        <?php
        $msgs = [
            'ativado'    => ['success', 'Utilizador activado com sucesso.'],
            'desativado' => ['warning', 'Utilizador desactivado.'],
        ];
        $m = $msgs[$_GET['msg']] ?? null;
        ?>
        <?php if ($m): ?>
            <div class="badge badge-<?php echo $m[0]; ?>" style="padding:12px 18px; font-size:14px; border-radius:8px; display:block; margin-bottom:20px;">
                <?php echo htmlspecialchars($m[1]); ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Filtros por tipo de utilizador -->
    <div class="filtros">
        <a href="utilizadores.php?filtro=todos"     class="filtro-btn <?php echo $filtro === 'todos'     ? 'ativo' : ''; ?>">Todos</a>
        <a href="utilizadores.php?filtro=aluno"     class="filtro-btn <?php echo $filtro === 'aluno'     ? 'ativo' : ''; ?>">Alunos</a>
        <a href="utilizadores.php?filtro=professor" class="filtro-btn <?php echo $filtro === 'professor' ? 'ativo' : ''; ?>">Professores</a>
        <a href="utilizadores.php?filtro=admin"     class="filtro-btn <?php echo $filtro === 'admin'     ? 'ativo' : ''; ?>">Admins</a>
    </div>

    <!-- Pesquisa em tempo real por nome ou e-mail -->
    <div class="barra-pesquisa">
        <span class="icone"><?php echo icone('pesquisar', 18); ?></span>
        <input
            type="text"
            id="campoPesquisa"
            placeholder="Pesquisar por nome ou e-mail..."
            oninput="filtrarUtilizadores()"
            autocomplete="off"
        >
    </div>

    <!-- Tabela de utilizadores -->
    <div class="content-section" style="padding:0; overflow:hidden;">
        <?php if (empty($utilizadores)): ?>
            <div class="empty-state" style="padding:40px;">
                <?php echo icone('utilizadores', 48); ?>
                <h3>Nenhum utilizador encontrado</h3>
            </div>
        <?php else: ?>
            <table class="tabela" style="width:100%; border-collapse:collapse;" id="tabelaUtilizadores">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                        <th>Último Acesso</th>
                        <th>Registo</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($utilizadores as $u):
                        // Define a classe de badge conforme o tipo de utilizador
                        $tipos = [
                            'aluno'     => 'badge-primary',
                            'professor' => 'badge-success',
                            'admin'     => 'badge-danger',
                        ];
                        $cls_tipo = $tipos[$u['tipo_utilizador']] ?? 'badge-secondary';
                    ?>
                    <tr class="<?php echo !$u['ativo'] ? 'user-inativo' : ''; ?>"
                        data-nome="<?php echo strtolower(htmlspecialchars($u['nome_completo'])); ?>"
                        data-email="<?php echo strtolower(htmlspecialchars($u['email'])); ?>">

                        <td style="font-weight:600; color:#2c3e50;">
                            <?php echo htmlspecialchars($u['nome_completo']); ?>
                        </td>
                        <td style="color:#7f8c8d;">
                            <?php echo htmlspecialchars($u['email']); ?>
                        </td>
                        <td>
                            <span class="badge <?php echo $cls_tipo; ?>">
                                <?php echo ucfirst($u['tipo_utilizador']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($u['ativo']): ?>
                                <span class="badge badge-success">Activo</span>
                            <?php else: ?>
                                <span class="badge badge-secondary">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td style="color:#95a5a6; font-size:13px;">
                            <?php echo $u['ultimo_acesso']
                                ? date('d/m/Y H:i', strtotime($u['ultimo_acesso']))
                                : '—'; ?>
                        </td>
                        <td style="color:#95a5a6; font-size:13px;">
                            <?php echo date('d/m/Y', strtotime($u['data_registo'])); ?>
                        </td>
                        <td>
                            <?php if ($u['ativo']): ?>
                                <a href="utilizadores.php?acao=desativar&id=<?php echo $u['id_utilizador']; ?>&filtro=<?php echo $filtro; ?>"
                                   class="btn btn-secondary btn-sm"
                                   onclick="return confirm('Desactivar <?php echo htmlspecialchars(addslashes($u['nome_completo'])); ?>?')">
                                    Desactivar
                                </a>
                            <?php else: ?>
                                <a href="utilizadores.php?acao=ativar&id=<?php echo $u['id_utilizador']; ?>&filtro=<?php echo $filtro; ?>"
                                   class="btn btn-success btn-sm"
                                   onclick="return confirm('Activar <?php echo htmlspecialchars(addslashes($u['nome_completo'])); ?>?')">
                                    Activar
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Mensagem apresentada quando a pesquisa não encontra resultados -->
            <div class="sem-resultados" id="semResultados" style="padding:40px;">
                <?php echo icone('pesquisar', 40); ?>
                <p style="margin-top:10px; font-size:14px;">Nenhum utilizador corresponde à pesquisa.</p>
            </div>
        <?php endif; ?>
    </div>

</main>

<script>
/**
 * Filtra as linhas da tabela de utilizadores em tempo real.
 * Compara o termo introduzido com os atributos data-nome e data-email.
 */
function filtrarUtilizadores() {
    const termo  = document.getElementById('campoPesquisa').value.toLowerCase().trim();
    const linhas = document.querySelectorAll('#tabelaUtilizadores tbody tr');
    let visiveis = 0;

    linhas.forEach(tr => {
        const coincide =
            tr.dataset.nome.includes(termo) ||
            tr.dataset.email.includes(termo);

        tr.style.display = coincide ? '' : 'none';
        if (coincide) visiveis++;
    });

    // Mostra / oculta a mensagem de "sem resultados"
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
