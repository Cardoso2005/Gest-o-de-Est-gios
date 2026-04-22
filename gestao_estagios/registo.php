<?php
/**
 * Página de registo — mostra mensagens de erro vindas do processar_registo.php
 */
$mensagem_erro = '';
$tipo_pre = isset($_GET['tipo']) ? $_GET['tipo'] : 'aluno';

$erros_map = [
    'campos'          => 'Por favor preenche todos os campos obrigatórios.',
    'campos_aluno'    => 'Preenche o número de aluno e a data de nascimento.',
    'campos_empresa'  => 'Preenche pelo menos o nome da empresa, email e password.',
    'passwords'       => 'As palavras-passe não coincidem. Verifica e tenta novamente.',
    'password_curta'  => 'A palavra-passe deve ter pelo menos 6 caracteres.',
    'email_existe'    => 'Já existe uma conta com esse email. Tenta fazer login.',
    'tipo_invalido'   => 'Tipo de conta inválido. Tenta novamente.',
    'sistema'         => 'Ocorreu um erro no sistema. Verifica se a base de dados está ligada e tenta novamente.',
];

if (!empty($_GET['erro']) && isset($erros_map[$_GET['erro']])) {
    $mensagem_erro = $erros_map[$_GET['erro']];
} elseif (!empty($_GET['erro'])) {
    $mensagem_erro = 'Ocorreu um erro. Tenta novamente.';
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar Conta — Gestão FCT</title>

    <!-- Tabler Icons (substitui emojis) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@2.44.0/tabler-icons.min.css">

    <!-- Google Fonts: DM Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* ── RESET ───────────────────────────────────────────── */
        *, *::before, *::after {
            margin: 0; padding: 0;
            box-sizing: border-box;
        }

        /* ── VARIÁVEIS ───────────────────────────────────────── */
        :root {
            --fonte: 'DM Sans', system-ui, sans-serif;

            /* Cores por tipo de conta */
            --cor-aluno:      #2563eb;  /* azul */
            --cor-professor:  #16a34a;  /* verde */
            --cor-empresa:    #b45309;  /* âmbar */

            /* Fundos suaves de cada tipo */
            --fundo-aluno:    #eff6ff;
            --fundo-professor:#f0fdf4;
            --fundo-empresa:  #fffbeb;

            /* Bordas */
            --borda-aluno:    #bfdbfe;
            --borda-professor:#bbf7d0;
            --borda-empresa:  #fde68a;

            /* Neutros */
            --cinza-50:  #f9fafb;
            --cinza-100: #f3f4f6;
            --cinza-200: #e5e7eb;
            --cinza-300: #d1d5db;
            --cinza-400: #9ca3af;
            --cinza-500: #6b7280;
            --cinza-700: #374151;
            --cinza-800: #1f2937;
            --cinza-900: #111827;
            --branco: #fff;
        }

        /* ── PÁGINA ──────────────────────────────────────────── */
        body {
            font-family: var(--fonte);
            background-color: #f0f4ff;
            min-height: 100vh;
            display: flex;
        }

        /* ── COLUNA ESQUERDA (painel informativo) ─────────────── */
        .painel-esq {
            width: 420px;
            background: linear-gradient(160deg, #0f172a 0%, #1e3a5f 100%);
            color: #fff;
            padding: 3rem 2.5rem;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        /* Logo no painel esquerdo */
        .logo-bloco {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 3rem;
        }

        .logo-icone {
            width: 2.75rem; height: 2.75rem;
            background-color: var(--cor-aluno);
            border-radius: 0.75rem;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem; color: #fff;
        }

        .logo-texto h1 {
            font-size: 1.125rem;
            font-weight: 800;
            color: #fff;
            line-height: 1.2;
        }

        .logo-texto span {
            font-size: 0.75rem;
            color: rgba(255,255,255,0.45);
        }

        /* Título do painel */
        .painel-titulo {
            font-size: 1.75rem;
            font-weight: 800;
            color: #fff;
            line-height: 1.25;
            margin-bottom: 1rem;
        }

        .painel-subtitulo {
            font-size: 0.9rem;
            color: rgba(255,255,255,0.55);
            line-height: 1.7;
            margin-bottom: 2.5rem;
        }

        /* Cartões de tipo de conta no painel esquerdo */
        .tipo-info-lista {
            display: flex;
            flex-direction: column;
            gap: 0.875rem;
        }

        .tipo-info-item {
            display: flex;
            align-items: flex-start;
            gap: 0.875rem;
            padding: 1rem 1.25rem;
            border-radius: 0.875rem;
            border: 1px solid rgba(255,255,255,0.08);
            background-color: rgba(255,255,255,0.05);
            cursor: pointer;
            transition: all 0.2s;
        }

        .tipo-info-item:hover {
            background-color: rgba(255,255,255,0.09);
        }

        /* Estado ativo no painel */
        .tipo-info-item.selecionado-aluno     { background-color: rgba(37,99,235,0.2);  border-color: rgba(37,99,235,0.4); }
        .tipo-info-item.selecionado-professor  { background-color: rgba(22,163,74,0.2);  border-color: rgba(22,163,74,0.4); }
        .tipo-info-item.selecionado-empresa    { background-color: rgba(180,83,9,0.2);   border-color: rgba(180,83,9,0.4); }

        .tipo-info-icone {
            width: 2.25rem; height: 2.25rem;
            border-radius: 0.625rem;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .icone-aluno    { background-color: rgba(37,99,235,0.25); color: #93c5fd; }
        .icone-professor { background-color: rgba(22,163,74,0.25); color: #86efac; }
        .icone-empresa   { background-color: rgba(180,83,9,0.25);  color: #fcd34d; }

        .tipo-info-texto h4 {
            font-size: 0.875rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 3px;
        }

        .tipo-info-texto p {
            font-size: 0.75rem;
            color: rgba(255,255,255,0.45);
            line-height: 1.5;
        }

        /* Aviso de empresa pendente */
        .aviso-aprovacao {
            display: none;
            margin-top: 1.5rem;
            padding: 0.875rem 1rem;
            background-color: rgba(180,83,9,0.2);
            border: 1px solid rgba(180,83,9,0.35);
            border-radius: 0.75rem;
            font-size: 0.78rem;
            color: #fcd34d;
            line-height: 1.6;
            gap: 0.5rem;
            align-items: flex-start;
        }

        .aviso-aprovacao.visivel {
            display: flex;
        }

        /* Rodapé do painel */
        .painel-rodape {
            margin-top: auto;
            padding-top: 2rem;
        }

        .painel-rodape a {
            font-size: 0.8rem;
            color: rgba(255,255,255,0.4);
        }

        .painel-rodape a:hover {
            color: rgba(255,255,255,0.7);
        }


        /* ── COLUNA DIREITA (formulário) ──────────────────────── */
        .painel-dir {
            margin-left: 420px;
            flex: 1;
            padding: 3rem 3.5rem;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            overflow-y: auto;
        }

        /* Topo do formulário */
        .form-topo {
            margin-bottom: 2rem;
        }

        .form-topo .texto-voltar {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.8rem;
            color: var(--cinza-500);
            text-decoration: none;
            margin-bottom: 1.5rem;
            transition: color 0.15s;
        }

        .form-topo .texto-voltar:hover {
            color: var(--cinza-900);
        }

        /* Título do formulário */
        .form-titulo {
            font-size: 1.625rem;
            font-weight: 800;
            color: var(--cinza-900);
            margin-bottom: 0.25rem;
        }

        .form-subtitulo {
            font-size: 0.875rem;
            color: var(--cinza-500);
        }

        /* ── SELETOR DE TIPO DE CONTA ─────────────────────────── */
        .seletor-tipo {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.75rem;
            margin: 1.75rem 0;
        }

        .seletor-tipo-opcao {
            display: none; /* esconde os radio inputs */
        }

        .seletor-tipo-label {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.625rem;
            padding: 1.25rem 0.75rem;
            border: 2px solid var(--cinza-200);
            border-radius: 0.875rem;
            cursor: pointer;
            transition: all 0.2s;
            text-align: center;
            background-color: var(--branco);
        }

        .seletor-tipo-label:hover {
            border-color: var(--cinza-400);
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        /* Ícone no seletor */
        .seletor-tipo-icone {
            width: 2.5rem; height: 2.5rem;
            border-radius: 0.75rem;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.25rem;
            background-color: var(--cinza-100);
            color: var(--cinza-500);
            transition: all 0.2s;
        }

        .seletor-tipo-nome {
            font-size: 0.8125rem;
            font-weight: 700;
            color: var(--cinza-700);
        }

        /* Aluno selecionado */
        #tipo-aluno:checked ~ .seletor-tipo .label-aluno {
            border-color: var(--cor-aluno);
            background-color: var(--fundo-aluno);
        }
        #tipo-aluno:checked ~ .seletor-tipo .label-aluno .seletor-tipo-icone {
            background-color: var(--cor-aluno);
            color: #fff;
        }
        #tipo-aluno:checked ~ .seletor-tipo .label-aluno .seletor-tipo-nome {
            color: var(--cor-aluno);
        }

        /* Professor selecionado */
        #tipo-professor:checked ~ .seletor-tipo .label-professor {
            border-color: var(--cor-professor);
            background-color: var(--fundo-professor);
        }
        #tipo-professor:checked ~ .seletor-tipo .label-professor .seletor-tipo-icone {
            background-color: var(--cor-professor);
            color: #fff;
        }
        #tipo-professor:checked ~ .seletor-tipo .label-professor .seletor-tipo-nome {
            color: var(--cor-professor);
        }

        /* Empresa selecionada */
        #tipo-empresa:checked ~ .seletor-tipo .label-empresa {
            border-color: var(--cor-empresa);
            background-color: var(--fundo-empresa);
        }
        #tipo-empresa:checked ~ .seletor-tipo .label-empresa .seletor-tipo-icone {
            background-color: var(--cor-empresa);
            color: #fff;
        }
        #tipo-empresa:checked ~ .seletor-tipo .label-empresa .seletor-tipo-nome {
            color: var(--cor-empresa);
        }


        /* ── FORMULÁRIO ───────────────────────────────────────── */

        /* Secção do formulário */
        .form-secao {
            display: none;
            animation: entrar 0.25s ease;
        }

        .form-secao.visivel {
            display: block;
        }

        @keyframes entrar {
            from { opacity: 0; transform: translateY(8px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* Título da secção */
        .secao-titulo {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            color: var(--cinza-400);
            margin-bottom: 1rem;
            padding-bottom: 0.625rem;
            border-bottom: 1px solid var(--cinza-200);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Linha dupla de campos */
        .linha-campos {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        /* Campo individual */
        .campo {
            margin-bottom: 1.125rem;
        }

        /* Rótulo */
        .campo label {
            display: block;
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--cinza-700);
            margin-bottom: 0.375rem;
        }

        .campo label .obrig {
            color: #dc2626;
            margin-left: 2px;
        }

        /* Input / Select */
        .campo input,
        .campo select,
        .campo textarea {
            width: 100%;
            padding: 0.625rem 0.875rem;
            border: 2px solid var(--cinza-200);
            border-radius: 0.5rem;
            font-family: var(--fonte);
            font-size: 0.875rem;
            color: var(--cinza-900);
            background-color: var(--cinza-50);
            transition: border-color 0.15s, box-shadow 0.15s;
            outline: none;
        }

        .campo input:focus,
        .campo select:focus,
        .campo textarea:focus {
            border-color: var(--cor-aluno);
            background-color: #fff;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
        }

        .campo textarea {
            resize: vertical;
            min-height: 90px;
        }

        /* Texto de ajuda */
        .campo .ajuda {
            font-size: 0.72rem;
            color: var(--cinza-400);
            margin-top: 0.25rem;
        }

        /* ── ALERTA DE APROVAÇÃO (empresa) ────────────────────── */
        .bloco-aprovacao {
            display: none;
            background-color: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 0.875rem;
            padding: 1rem 1.25rem;
            margin-bottom: 1.5rem;
            font-size: 0.8125rem;
            color: #92400e;
            line-height: 1.6;
        }

        .bloco-aprovacao.visivel {
            display: flex;
            align-items: flex-start;
            gap: 0.625rem;
        }

        .bloco-aprovacao .icone-aviso {
            color: #d97706;
            font-size: 1.1rem;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .bloco-aprovacao strong {
            display: block;
            margin-bottom: 0.25rem;
            color: #78350f;
        }

        /* ── BOTÃO DE SUBMISSÃO ───────────────────────────────── */
        .btn-registar {
            width: 100%;
            padding: 0.875rem;
            border: none;
            border-radius: 0.75rem;
            font-family: var(--fonte);
            font-size: 0.9375rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 1.5rem;
            color: #fff;
            background-color: var(--cor-aluno);
        }

        .btn-registar:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(37,99,235,0.35);
        }

        /* Variante professor */
        .btn-registar.btn-professor {
            background-color: var(--cor-professor);
        }
        .btn-registar.btn-professor:hover {
            box-shadow: 0 6px 20px rgba(22,163,74,0.35);
        }

        /* Variante empresa */
        .btn-registar.btn-empresa {
            background-color: var(--cor-empresa);
        }
        .btn-registar.btn-empresa:hover {
            box-shadow: 0 6px 20px rgba(180,83,9,0.35);
        }

        /* ── DIVISOR ──────────────────────────────────────────── */
        .divisor {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin: 1.25rem 0;
            font-size: 0.75rem;
            color: var(--cinza-400);
        }

        .divisor::before,
        .divisor::after {
            content: '';
            flex: 1;
            height: 1px;
            background-color: var(--cinza-200);
        }

        /* ── LINK DE LOGIN ────────────────────────────────────── */
        .link-login {
            text-align: center;
            font-size: 0.8125rem;
            color: var(--cinza-500);
        }

        .link-login a {
            color: var(--cor-aluno);
            font-weight: 700;
        }

        /* ── ALERTA DE SUCESSO (após submissão) ───────────────── */
        .alerta-sucesso {
            display: none;
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding: 3rem 2rem;
        }

        .alerta-sucesso.visivel {
            display: flex;
        }

        .sucesso-icone {
            width: 5rem; height: 5rem;
            border-radius: 50%;
            background-color: #dcfce7;
            color: var(--cor-professor);
            display: flex; align-items: center; justify-content: center;
            font-size: 2.5rem;
            margin-bottom: 1.5rem;
        }

        .sucesso-titulo {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--cinza-900);
            margin-bottom: 0.5rem;
        }

        .sucesso-texto {
            font-size: 0.875rem;
            color: var(--cinza-500);
            line-height: 1.7;
            max-width: 380px;
            margin-bottom: 2rem;
        }

        /* ── RESPONSIVO ───────────────────────────────────────── */
        @media (max-width: 900px) {
            .painel-esq { display: none; }
            .painel-dir { margin-left: 0; padding: 2rem 1.5rem; }
        }

        @media (max-width: 480px) {
            .linha-campos { grid-template-columns: 1fr; }
            .seletor-tipo { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<!-- ─── PAINEL ESQUERDO ─────────────────────────────────── -->
<div class="painel-esq">
    <div class="logo-bloco">
        <div class="logo-icone">
            <i class="ti ti-school"></i>
        </div>
        <div class="logo-texto">
            <h1>Gestão FCT</h1>
            <span>Formação em Contexto de Trabalho</span>
        </div>
    </div>

    <h2 class="painel-titulo">Cria a<br>tua conta.</h2>
    <p class="painel-subtitulo">Escolhe o tipo de conta que melhor descreve o teu papel no processo de estágio.</p>

    <!-- Lista de tipos de conta (clicáveis) -->
    <div class="tipo-info-lista">
        <div class="tipo-info-item selecionado-aluno" onclick="selecionarTipo('aluno')" id="info-aluno">
            <div class="tipo-info-icone icone-aluno"><i class="ti ti-user-graduate"></i></div>
            <div class="tipo-info-texto">
                <h4>Aluno</h4>
                <p>Regista horas, tarefas e relatórios do teu estágio.</p>
            </div>
        </div>

        <div class="tipo-info-item" onclick="selecionarTipo('professor')" id="info-professor">
            <div class="tipo-info-icone icone-professor"><i class="ti ti-chalkboard"></i></div>
            <div class="tipo-info-texto">
                <h4>Professor Orientador</h4>
                <p>Acompanha e avalia os alunos que orientas.</p>
            </div>
        </div>

        <div class="tipo-info-item" onclick="selecionarTipo('empresa')" id="info-empresa">
            <div class="tipo-info-icone icone-empresa"><i class="ti ti-building-factory-2"></i></div>
            <div class="tipo-info-texto">
                <h4>Empresa</h4>
                <p>Fica registada no sistema para receber estagiários.</p>
            </div>
        </div>
    </div>

    <!-- Aviso de aprovação para empresa -->
    <div class="aviso-aprovacao" id="aviso-empresa">
        <i class="ti ti-info-circle" style="flex-shrink:0; margin-top:2px;"></i>
        <div>
            <strong>Requer aprovação</strong>
            O registo de empresa passa por um processo de verificação antes de ser ativado. Recebes uma confirmação por email.
        </div>
    </div>

    <div class="painel-rodape">
        <a href="login.php">
            <i class="ti ti-arrow-left"></i> Já tens conta? Faz login
        </a>
    </div>
</div>


<!-- ─── PAINEL DIREITO (formulário) ─────────────────────── -->
<div class="painel-dir">

    <!-- Topo com link de voltar -->
    <div class="form-topo">
        <a href="login.php" class="texto-voltar">
            <i class="ti ti-arrow-left"></i> Voltar ao login
        </a>
        <div class="form-titulo" id="form-titulo">Criar conta de Aluno</div>
        <div class="form-subtitulo" id="form-subtitulo">Preenche os teus dados para começar</div>
    </div>

    <!-- ─── MENSAGEM DE ERRO (vinda do servidor) ─────────────── -->
    <?php if (!empty($mensagem_erro)): ?>
    <div class="bloco-erro" id="bloco-erro-servidor">
        <i class="ti ti-alert-circle icone-erro"></i>
        <div>
            <strong>Algo correu mal</strong>
            <?php echo htmlspecialchars($mensagem_erro); ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ─── SELETOR DE TIPO DE CONTA ─────────────────────── -->
    <form id="formRegisto" method="POST" action="processar_registo.php" autocomplete="off">
        <input type="hidden" name="tipo_conta" id="input-tipo" value="aluno">

        <!-- Cards de seleção do tipo -->
        <div class="seletor-tipo">
            <div class="seletor-tipo-label label-aluno" onclick="selecionarTipo('aluno')">
                <div class="seletor-tipo-icone"><i class="ti ti-user-graduate"></i></div>
                <div class="seletor-tipo-nome">Aluno</div>
            </div>
            <div class="seletor-tipo-label label-professor" onclick="selecionarTipo('professor')">
                <div class="seletor-tipo-icone"><i class="ti ti-chalkboard"></i></div>
                <div class="seletor-tipo-nome">Professor</div>
            </div>
            <div class="seletor-tipo-label label-empresa" onclick="selecionarTipo('empresa')">
                <div class="seletor-tipo-icone"><i class="ti ti-building-factory-2"></i></div>
                <div class="seletor-tipo-nome">Empresa</div>
            </div>
        </div>

        <!-- ─── CAMPOS COMUNS (todos os tipos) ─────────────── -->
        <div class="secao-titulo"><i class="ti ti-user"></i> Dados de Acesso</div>

        <div class="campo" id="campo-nome-completo">
            <label id="label-nome-completo">Nome Completo <span class="obrig">*</span></label>
            <input type="text" name="nome_completo" id="input-nome-completo" placeholder="Ex: Maria Silva" required>
        </div>
        <div class="linha-campos">
            <div class="campo">
                <label>Email <span class="obrig">*</span></label>
                <input type="email" name="email" placeholder="nome@escola.pt" required>
            </div>
            <div class="campo">
                <label>Telemovel</label>
                <input type="tel" name="telemovel" placeholder="9XX XXX XXX">
            </div>
        </div>
        <div class="linha-campos">
            <div class="campo">
                <label>Palavra-passe <span class="obrig">*</span></label>
                <input type="password" name="password" id="campo-pass" placeholder="Mínimo 8 caracteres" required minlength="8">
            </div>
            <div class="campo">
                <label>Confirmar Palavra-passe <span class="obrig">*</span></label>
                <input type="password" name="password_confirmar" id="campo-pass-conf" placeholder="Repetir palavra-passe" required minlength="8">
            </div>
        </div>


        <!-- ─── SECÇÃO: ALUNO ───────────────────────────────── -->
        <div class="form-secao visivel" id="secao-aluno">
            <div class="secao-titulo"><i class="ti ti-id-badge"></i> Dados de Aluno</div>
            <div class="linha-campos">
                <div class="campo">
                    <label>Número de Aluno <span class="obrig">*</span></label>
                    <input type="text" name="numero_aluno" placeholder="Ex: 2024001">
                </div>
                <div class="campo">
                    <label>Data de Nascimento <span class="obrig">*</span></label>
                    <input type="date" name="data_nascimento">
                </div>
            </div>
            <div class="campo">
                <label>Turma / Curso</label>
                <input type="text" name="turma" placeholder="Ex: 12ºA — Técnico de Gestão e Programação">
                <div class="ajuda"><i class="ti ti-info-circle"></i> O coordenador irá associar-te à turma correta após aprovação do registo.</div>
            </div>
        </div>


        <!-- ─── SECÇÃO: PROFESSOR ───────────────────────────── -->
        <div class="form-secao" id="secao-professor">
            <div class="secao-titulo"><i class="ti ti-award"></i> Dados de Professor</div>
            <div class="linha-campos">
                <div class="campo">
                    <label>Departamento</label>
                    <input type="text" name="departamento" placeholder="Ex: Informática">
                </div>
                <div class="campo">
                    <label>Número de Funcionário</label>
                    <input type="text" name="num_funcionario" placeholder="Ex: PROF-2024-001">
                </div>
            </div>
            <div class="campo">
                <label>Escola / Agrupamento</label>
                <input type="text" name="escola" placeholder="Ex: Agrupamento de Escolas X">
                <div class="ajuda"><i class="ti ti-info-circle"></i> O administrador irá validar o teu registo antes de poderes entrar.</div>
            </div>
        </div>


        <!-- ─── SECÇÃO: EMPRESA ─────────────────────────────── -->
        <div class="form-secao" id="secao-empresa">

            <!-- Aviso de aprovação -->
            <div class="bloco-aprovacao visivel" id="bloco-aviso-empresa">
                <i class="ti ti-clock icone-aviso"></i>
                <div>
                    <strong>Registo sujeito a aprovação</strong>
                    Após submeteres o formulário, o teu registo ficará em estado <strong>Pendente</strong> até ser aprovado pelo administrador da plataforma. Receberás um email de confirmação.
                </div>
            </div>

            <div class="secao-titulo"><i class="ti ti-building"></i> Dados da Empresa</div>
            <div class="linha-campos">
                <div class="campo">
                    <label>Nome da Empresa <span class="obrig">*</span></label>
                    <input type="text" name="nome_empresa" placeholder="Ex: TechSolutions Lda">
                </div>
                <div class="campo">
                    <label>NIF da Empresa</label>
                    <input type="text" name="nif" placeholder="Ex: 501234567" maxlength="9">
                </div>
            </div>
            <div class="campo">
                <label>Área de Atividade</label>
                <select name="area_atividade">
                    <option value="">— Selecionar área —</option>
                    <option>Desenvolvimento de Software</option>
                    <option>Redes e Infraestrutura</option>
                    <option>Cibersegurança</option>
                    <option>Design e Multimédia</option>
                    <option>Gestão e Administração</option>
                    <option>Comércio e Retalho</option>
                    <option>Saúde e Cuidados</option>
                    <option>Indústria e Produção</option>
                    <option>Educação e Formação</option>
                    <option>Outro</option>
                </select>
            </div>
            <div class="linha-campos">
                <div class="campo">
                    <label>Morada</label>
                    <input type="text" name="morada" placeholder="Rua, número, andar">
                </div>
                <div class="campo">
                    <label>Localidade</label>
                    <input type="text" name="localidade" placeholder="Ex: Lisboa">
                </div>
            </div>
            <div class="linha-campos">
                <div class="campo">
                    <label>Código Postal</label>
                    <input type="text" name="codigo_postal" placeholder="XXXX-XXX" maxlength="8">
                </div>
                <div class="campo">
                    <label>Telefone da Empresa</label>
                    <input type="tel" name="telefone_empresa" placeholder="2XX XXX XXX">
                </div>
            </div>
            <div class="secao-titulo" style="margin-top:0.5rem;"><i class="ti ti-user-check"></i> Responsável de Contacto</div>
            <div class="linha-campos">
                <div class="campo">
                    <label>Nome do Responsável</label>
                    <input type="text" name="nome_responsavel" placeholder="Nome completo">
                </div>
                <div class="campo">
                    <label>Cargo</label>
                    <input type="text" name="cargo_responsavel" placeholder="Ex: Diretor de RH">
                </div>
            </div>
            <div class="campo">
                <label>Vagas disponíveis para estágio</label>
                <select name="vagas_estagio">
                    <option value="1">1 vaga</option>
                    <option value="2">2 vagas</option>
                    <option value="3">3 vagas</option>
                    <option value="4">4 ou mais vagas</option>
                </select>
            </div>
        </div>

        <!-- ─── BOTÃO SUBMETER ──────────────────────────────── -->
        <button type="submit" class="btn-registar" id="btn-submeter">
            <i class="ti ti-user-plus"></i>
            <span id="btn-texto">Criar Conta de Aluno</span>
        </button>

        <!-- Divisor e link de login -->
        <div class="divisor">ou</div>
        <div class="link-login">
            Já tens conta? <a href="login.php">Fazer login</a>
        </div>

    </form>

    <!-- ─── MENSAGEM DE SUCESSO (após submissão) ─────────── -->
    <div class="alerta-sucesso" id="sucesso-bloco">
        <div class="sucesso-icone">
            <i class="ti ti-circle-check"></i>
        </div>
        <div class="sucesso-titulo">Registo submetido!</div>
        <div class="sucesso-texto" id="sucesso-texto">
            A tua conta foi criada com sucesso. Podes fazer login de imediato.
        </div>
        <a href="login.php" style="background:#2563eb; color:#fff; padding:0.75rem 2rem; border-radius:0.75rem; font-weight:700; font-size:0.875rem; text-decoration:none; display:inline-flex; align-items:center; gap:0.5rem;">
            <i class="ti ti-login"></i> Ir para o Login
        </a>
    </div>
</div>


<!-- ─── JAVASCRIPT ──────────────────────────────────────── -->
<script>
    /* Tipo selecionado atualmente */
    var tipoAtual = 'aluno';

    /**
     * Alterna entre os tipos de conta:
     * atualiza seletor, secção do formulário, painel e botão
     */
    function selecionarTipo(tipo) {
        tipoAtual = tipo;

        /* — Atualiza input oculto — */
        document.getElementById('input-tipo').value = tipo;

        /* — Secções do formulário — */
        ['aluno', 'professor', 'empresa'].forEach(function(t) {
            var secao = document.getElementById('secao-' + t);
            if (secao) secao.classList.toggle('visivel', t === tipo);
        });

        /* — Labels do seletor — */
        document.querySelectorAll('.seletor-tipo-label').forEach(function(el) {
            /* Remove todos os estados ativos */
            el.style.borderColor   = '';
            el.style.backgroundColor = '';
            el.querySelector('.seletor-tipo-icone').style.backgroundColor = '';
            el.querySelector('.seletor-tipo-icone').style.color = '';
            el.querySelector('.seletor-tipo-nome').style.color = '';
        });

        /* Cores por tipo */
        var cores = {
            aluno:     { borda: '#2563eb', fundo: '#eff6ff', icone: '#2563eb', nome: '#2563eb' },
            professor: { borda: '#16a34a', fundo: '#f0fdf4', icone: '#16a34a', nome: '#16a34a' },
            empresa:   { borda: '#b45309', fundo: '#fffbeb', icone: '#b45309', nome: '#b45309' }
        };

        var labelAtiva = document.querySelector('.label-' + tipo);
        if (labelAtiva && cores[tipo]) {
            labelAtiva.style.borderColor = cores[tipo].borda;
            labelAtiva.style.backgroundColor = cores[tipo].fundo;
            labelAtiva.querySelector('.seletor-tipo-icone').style.backgroundColor = cores[tipo].icone;
            labelAtiva.querySelector('.setetor-tipo-icone > i') && (labelAtiva.querySelector('.seletor-tipo-icone').style.color = '#fff');
            labelAtiva.querySelector('.seletor-tipo-nome').style.color = cores[tipo].nome;
        }

        /* — Painel esquerdo — */
        ['aluno', 'professor', 'empresa'].forEach(function(t) {
            var item = document.getElementById('info-' + t);
            item.className = 'tipo-info-item';
            if (t === tipo) item.className += ' selecionado-' + tipo;
        });

        /* — Aviso empresa (painel esq.) — */
        var avisoEsq = document.getElementById('aviso-empresa');
        avisoEsq.classList.toggle('visivel', tipo === 'empresa');

        /* — Títulos e botão — */
        var titulos = {
            aluno:     ['Criar conta de Aluno',            'Preenche os teus dados escolares'],
            professor: ['Criar conta de Professor',        'Vai ser validado pelo administrador'],
            empresa:   ['Registar Empresa',                'Sujeito a aprovação antes de ser ativado']
        };

        var btnTextos = {
            aluno:     'Criar Conta de Aluno',
            professor: 'Criar Conta de Professor',
            empresa:   'Submeter Registo de Empresa'
        };

        document.getElementById('form-titulo').textContent    = titulos[tipo][0];
        document.getElementById('form-subtitulo').textContent = titulos[tipo][1];
        document.getElementById('btn-texto').textContent       = btnTextos[tipo];

        var btn = document.getElementById('btn-submeter');
        btn.className = 'btn-registar' + (tipo !== 'aluno' ? ' btn-' + tipo : '');

        // Atualiza campos comuns conforme o tipo selecionado
        atualizarCamposComuns(tipo);
    }

    /**
     * Atualiza a visibilidade do campo nome_completo:
     * - Para empresa: esconde (não é necessário, existe nome_responsavel na empresa)
     * - Para aluno/professor: mostra e torna obrigatório
     */
    function atualizarCamposComuns(tipo) {
        var campNome = document.getElementById('campo-nome-completo');
        var inputNome = document.getElementById('input-nome-completo');
        var campTel = document.getElementById('campo-telemovel-comum');

        if (tipo === 'empresa') {
            // Empresa: esconde nome_completo e telemovel comuns
            if (campNome)  { campNome.style.display = 'none'; }
            if (inputNome) { inputNome.removeAttribute('required'); inputNome.value = ''; }
            if (campTel)   { campTel.style.display = 'none'; }
        } else {
            // Aluno / Professor: mostra e torna obrigatório
            if (campNome)  { campNome.style.display = ''; }
            if (inputNome) { inputNome.setAttribute('required', 'required'); }
            if (campTel)   { campTel.style.display = ''; }
        }
    }

    /**
     * Valida o formulário antes de enviar:
     * verifica se as passwords coincidem
     */
    document.getElementById('formRegisto').addEventListener('submit', function(e) {
        var pass  = document.getElementById('campo-pass').value;
        var conf  = document.getElementById('campo-pass-conf').value;

        if (pass !== conf) {
            e.preventDefault();
            alert('As palavras-passe não coincidem. Verifica os campos e tenta novamente.');
            document.getElementById('campo-pass-conf').focus();
            return;
        }

        // Backend ligado — o form submete normalmente para processar_registo.php
    });

    /**
     * Mostra mensagem de sucesso após submissão
     */
    function mostrarSucesso(tipo) {
        document.getElementById('formRegisto').style.display = 'none';
        document.querySelector('.form-topo').style.display   = 'none';
        document.querySelector('.seletor-tipo').style.display = 'none';

        var textos = {
            aluno:     'A tua conta de aluno foi criada. Podes fazer login assim que o coordenador te associar à turma.',
            professor: 'O teu registo de professor foi submetido e está pendente de aprovação pelo administrador. Receberás um email em breve.',
            empresa:   'O registo da empresa foi submetido. Será analisado e aprovado pela equipa da escola. Receberás um email de confirmação.'
        };

        document.getElementById('sucesso-texto').textContent = textos[tipo];
        document.getElementById('sucesso-bloco').classList.add('visivel');
    }

    /* Selecionar tipo por URL param ou aluno por defeito */
    var tipoInicial = new URLSearchParams(window.location.search).get('tipo') || 'aluno';
    if (!['aluno', 'professor', 'empresa'].includes(tipoInicial)) tipoInicial = 'aluno';
    selecionarTipo(tipoInicial);
</script>
<?php include 'cookie_consent.php'; ?>
<?php include 'cookie_banner.php'; ?>
</body>
</html>
