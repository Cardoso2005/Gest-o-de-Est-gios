<?php
/**
 * ESTAGIARIOS.PHP — Painel da Empresa
 * 
 * Lista todos os estagiários associados a esta empresa (todos os estados).
 * Permite pesquisa por nome e ordenação alfabética.
 * 
 * Variáveis de sessão necessárias: id_utilizador com tipo 'empresa'
 */

require_once '../verificar_auth.php';
verificar_permissao('empresa');

$user       = obter_usuario_atual();
$nome       = $user['nome'];
$email      = $user['email'];
$id_empresa = $user['id'];
$pagina_ativa = 'estagiarios';

require_once '../config.php';
require_once '../icones.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset("utf8mb4");

// ── Contadores de resumo ──────────────────────────────────────────────────────

// Total de estagiários (todos os estados)
$stmt = $conn->prepare("SELECT COUNT(DISTINCT id_aluno) as t FROM estagios WHERE id_empresa = ?");
$stmt->bind_param("i", $id_empresa);
$stmt->execute();
$total = $stmt->get_result()->fetch_assoc()['t'];
$stmt->close();

// Estagiários actualmente em curso
$stmt = $conn->prepare("SELECT COUNT(*) as t FROM estagios WHERE id_empresa = ? AND estado = 'em_curso'");
$stmt->bind_param("i", $id_empresa);
$stmt->execute();
$em_curso = $stmt->get_result()->fetch_assoc()['t'];
$stmt->close();

// Estagiários com estágio concluído
$stmt = $conn->prepare("SELECT COUNT(*) as t FROM estagios WHERE id_empresa = ? AND estado = 'concluido'");
$stmt->bind_param("i", $id_empresa);
$stmt->execute();
$concluidos = $stmt->get_result()->fetch_assoc()['t'];
$stmt->close();

// ── Busca todos os estagiários da empresa, ordenados por nome (A-Z) ──────────
// Para cada um devolve: dados pessoais, progresso das horas, estado e professor orientador
$sql = "
    SELECT
        u.nome_completo,
        u.email                          AS email_aluno,
        a.numero_aluno,
        a.telemovel,
        e.id_estagio,
        e.estado,
        e.data_inicio,
        e.data_fim,
        e.horas_totais_previstas,
        p_user.nome_completo             AS nome_professor,
        t.nome_turma,
        c.nome_curso,
        COALESCE(SUM(rh.horas_trabalhadas), 0)                                  AS horas_realizadas,
        COUNT(DISTINCT CASE WHEN rh.validado = 0 THEN rh.id_registo END)        AS horas_pendentes
    FROM estagios e
    INNER JOIN alunos         a      ON e.id_aluno              = a.id_aluno
    INNER JOIN utilizadores   u      ON a.id_utilizador         = u.id_utilizador
    INNER JOIN professores    p      ON e.id_professor_orientador = p.id_professor
    INNER JOIN utilizadores   p_user ON p.id_utilizador         = p_user.id_utilizador
    INNER JOIN turmas         t      ON a.id_turma              = t.id_turma
    INNER JOIN cursos         c      ON t.id_curso              = c.id_curso
    LEFT  JOIN registos_horas rh     ON e.id_estagio            = rh.id_estagio
    WHERE e.id_empresa = ?
    GROUP BY e.id_estagio
    ORDER BY u.nome_completo ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_empresa);
$stmt->execute();
$result = $stmt->get_result();

$estagiarios = [];
while ($r = $result->fetch_assoc()) {
    $estagiarios[] = $r;
}
$stmt->close();
$conn->close();

// Mapeamento de estados para texto legível e classe de badge
$estado_info = [
    'planeado'  => ['texto' => 'Planeado',  'badge' => 'badge-info'],
    'em_curso'  => ['texto' => 'Em Curso',  'badge' => 'badge-success'],
    'concluido' => ['texto' => 'Concluído', 'badge' => 'badge-primary'],
    'cancelado' => ['texto' => 'Cancelado', 'badge' => 'badge-danger'],
];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estagiários - Gestão FCT</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        /* ── Cores da sidebar empresa (âmbar) ── */
        .sidebar { background-color: #2d1a06; }
        .sidebar-header { background-color: #3d2408; }
        .menu-item:hover { background-color: rgba(180,83,9,0.1); border-left-color: #b45309; }
        .menu-item.active { background-color: rgba(180,83,9,0.15); border-left-color: #b45309; }

        /* ── Barra de pesquisa ── */
        .barra-pesquisa {
            display: flex;
            align-items: center;
            gap: 10px;
            background: white;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            padding: 10px 15px;
            margin-bottom: 20px;
            transition: border-color .2s;
        }
        .barra-pesquisa:focus-within { border-color: #b45309; }
        .barra-pesquisa .icone { color: #95a5a6; flex-shrink: 0; }
        .barra-pesquisa input {
            border: none; outline: none;
            flex: 1; font-size: 14px; background: transparent; color: #2c3e50;
        }
        .barra-pesquisa input::placeholder { color: #b2bec3; }

        /* ── Cards de estagiário ── */
        .estagiario-card {
            background: white;
            border: 1px solid #ecf0f1;
            border-radius: 10px;
            padding: 20px 24px;
            margin-bottom: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            transition: box-shadow .2s;
            border-left: 4px solid #ecf0f1;
        }
        .estagiario-card:hover { box-shadow: 0 4px 15px rgba(0,0,0,.07); }

        /* Borda colorida conforme estado */
        .estagiario-card.em_curso  { border-left-color: #27ae60; }
        .estagiario-card.concluido { border-left-color: #3498db; }
        .estagiario-card.planeado  { border-left-color: #f39c12; }
        .estagiario-card.cancelado { border-left-color: #e74c3c; }

        .est-nome  { font-size: 15px; font-weight: 700; color: #2c3e50; }
        .est-sub   { font-size: 13px; color: #7f8c8d; margin-top: 4px; line-height: 1.6; }

        /* Barra de progresso das horas */
        .progresso-wrap { min-width: 180px; }
        .progresso-texto { font-size: 12px; color: #7f8c8d; margin-bottom: 5px; }
        .progresso-bar   { height: 6px; background: #ecf0f1; border-radius: 3px; overflow: hidden; }
        .progresso-fill  { height: 100%; background: #b45309; border-radius: 3px; transition: width .3s; }

        /* Badge de horas pendentes */
        .badge-pend      { display:inline-flex; align-items:center; gap:4px; padding:3px 10px; border-radius:12px; font-size:12px; font-weight:600; }
        .badge-pend.ok   { background:#dcfce7; color:#15803d; }
        .badge-pend.pend { background:#fef3c7; color:#92400e; }

        /* Sem resultados ao pesquisar */
        .sem-resultados {
            text-align: center; padding: 50px 20px; color: #95a5a6;
            display: none; /* visível via JS quando necessário */
        }
        .sem-resultados p { font-size: 14px; margin-top: 8px; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">

    <!-- Cabeçalho da página -->
    <div class="page-header">
        <h1>Estagiários</h1>
        <p>Todos os estagiários FCT associados a esta empresa</p>
        <div class="breadcrumb">
            <a href="dashboard.php">Início</a> › <span>Estagiários</span>
        </div>
    </div>

    <!-- Resumo em 3 cartões de estatística -->
    <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 25px;">

        <div class="stat-card" style="border-left-color:#b45309;">
            <div class="stat-header">
                <span class="stat-title">Total de Estagiários</span>
                <div class="stat-icon"><?php echo icone('aluno', 22); ?></div>
            </div>
            <div class="stat-value"><?php echo $total; ?></div>
            <div class="stat-label">todos os períodos</div>
        </div>

        <div class="stat-card" style="border-left-color:#27ae60;">
            <div class="stat-header">
                <span class="stat-title">Em Curso</span>
                <div class="stat-icon"><?php echo icone('horas', 22); ?></div>
            </div>
            <div class="stat-value"><?php echo $em_curso; ?></div>
            <div class="stat-label">estágios activos neste momento</div>
        </div>

        <div class="stat-card" style="border-left-color:#3498db;">
            <div class="stat-header">
                <span class="stat-title">Concluídos</span>
                <div class="stat-icon"><?php echo icone('tarefas', 22); ?></div>
            </div>
            <div class="stat-value"><?php echo $concluidos; ?></div>
            <div class="stat-label">estágios concluídos com sucesso</div>
        </div>
    </div>

    <!-- Barra de pesquisa por nome, número de aluno ou professor -->
    <div class="barra-pesquisa">
        <span class="icone"><?php echo icone('pesquisar', 18); ?></span>
        <input
            type="text"
            id="campoPesquisa"
            placeholder="Pesquisar por nome, número de aluno ou professor..."
            oninput="filtrarEstagiarios()"
            autocomplete="off"
        >
    </div>

    <!-- Lista de estagiários -->
    <div id="listaEstagiarios">

        <?php if (empty($estagiarios)): ?>
            <!-- Estado vazio: empresa sem estagiários registados -->
            <div class="content-section">
                <div class="empty-state" style="padding: 50px;">
                    <?php echo icone('aluno', 48); ?>
                    <h3>Sem estagiários registados</h3>
                    <p>Ainda não existem estagiários FCT associados a esta empresa.</p>
                </div>
            </div>

        <?php else: ?>

            <?php foreach ($estagiarios as $est):
                // Calcula a percentagem de progresso (máx. 100%)
                $perc = $est['horas_totais_previstas'] > 0
                    ? min(100, round(($est['horas_realizadas'] / $est['horas_totais_previstas']) * 100))
                    : 0;

                $info_estado = $estado_info[$est['estado']] ?? ['texto' => ucfirst($est['estado']), 'badge' => 'badge-secondary'];

                // Atributos data-* usados pelo JS de filtragem
                $data_nome     = strtolower($est['nome_completo']);
                $data_numero   = strtolower($est['numero_aluno']);
                $data_professor= strtolower($est['nome_professor']);
            ?>
            <div
                class="estagiario-card <?php echo htmlspecialchars($est['estado']); ?>"
                data-nome="<?php echo $data_nome; ?>"
                data-numero="<?php echo $data_numero; ?>"
                data-professor="<?php echo $data_professor; ?>"
            >
                <!-- Informações principais do estagiário -->
                <div style="flex: 1; min-width: 0;">
                    <div class="est-nome"><?php echo htmlspecialchars($est['nome_completo']); ?></div>
                    <div class="est-sub">
                        Nº <?php echo htmlspecialchars($est['numero_aluno']); ?>
                        &nbsp;·&nbsp;
                        <?php echo htmlspecialchars($est['nome_turma']); ?>
                        &nbsp;·&nbsp;
                        <?php echo htmlspecialchars($est['nome_curso']); ?>
                    </div>
                    <div class="est-sub" style="margin-top:2px;">
                        <?php echo htmlspecialchars($est['email_aluno']); ?>
                        <?php if ($est['telemovel']): ?>
                            &nbsp;·&nbsp; <?php echo htmlspecialchars($est['telemovel']); ?>
                        <?php endif; ?>
                    </div>
                    <div class="est-sub">
                        Professor: <?php echo htmlspecialchars($est['nome_professor']); ?>
                        &nbsp;·&nbsp;
                        <?php echo date('d/m/Y', strtotime($est['data_inicio'])); ?>
                        &nbsp;→&nbsp;
                        <?php echo date('d/m/Y', strtotime($est['data_fim'])); ?>
                    </div>
                </div>

                <!-- Progresso das horas FCT -->
                <div class="progresso-wrap">
                    <div class="progresso-texto">
                        <?php echo horas_para_texto($est['horas_realizadas']); ?>
                        /
                        <?php echo $est['horas_totais_previstas']; ?>h
                        (<?php echo $perc; ?>%)
                    </div>
                    <div class="progresso-bar">
                        <div class="progresso-fill" style="width: <?php echo $perc; ?>%;"></div>
                    </div>
                </div>

                <!-- Horas pendentes de validação -->
                <div style="flex-shrink: 0; text-align: center;">
                    <?php if ($est['horas_pendentes'] == 0): ?>
                        <span class="badge-pend ok"><?php echo icone('validar', 13); ?> Em dia</span>
                    <?php else: ?>
                        <span class="badge-pend pend"><?php echo $est['horas_pendentes']; ?> pendente<?php echo $est['horas_pendentes'] > 1 ? 's' : ''; ?></span>
                    <?php endif; ?>
                </div>

                <!-- Estado do estágio -->
                <div style="flex-shrink: 0;">
                    <span class="badge <?php echo $info_estado['badge']; ?>">
                        <?php echo $info_estado['texto']; ?>
                    </span>
                </div>
            </div>
            <?php endforeach; ?>

        <?php endif; ?>

    </div><!-- #listaEstagiarios -->

    <!-- Mensagem quando a pesquisa não devolve resultados -->
    <div class="sem-resultados" id="semResultados">
        <?php echo icone('pesquisar', 40); ?>
        <p>Nenhum estagiário corresponde à pesquisa.</p>
    </div>

</main>

<script>
/**
 * Filtra os cards de estagiários em tempo real com base no texto digitado.
 * Compara o termo com os atributos data-* (nome, número, professor).
 */
function filtrarEstagiarios() {
    const termo   = document.getElementById('campoPesquisa').value.toLowerCase().trim();
    const cards   = document.querySelectorAll('.estagiario-card');
    let visiveis  = 0;

    cards.forEach(card => {
        // Verifica se algum dos campos relevantes contém o termo
        const coincide =
            card.dataset.nome.includes(termo)      ||
            card.dataset.numero.includes(termo)    ||
            card.dataset.professor.includes(termo);

        card.style.display = coincide ? '' : 'none';
        if (coincide) visiveis++;
    });

    // Mostra mensagem de "sem resultados" se nenhum card corresponder
    document.getElementById('semResultados').style.display =
        (termo && visiveis === 0) ? 'block' : 'none';
}
</script>

<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
