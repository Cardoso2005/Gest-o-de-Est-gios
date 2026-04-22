<?php
require_once '../verificar_auth.php';
verificar_permissao('aluno');

$user = obter_usuario_atual();
$nome = $user['nome'];
$email = $user['email'];
$pagina_ativa = 'ajuda';
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajuda - Gestão FCT</title>
    <link rel="stylesheet" href="../css/estilo.css">
    <style>
        .faq-item { border: 1px solid #ecf0f1; border-radius: 10px; margin-bottom: 10px; overflow: hidden; }
        .faq-pergunta { padding: 18px 20px; cursor: pointer; display: flex; justify-content: space-between; align-items: center; font-weight: 600; color: #2c3e50; font-size: 14px; user-select: none; transition: background 0.2s; }
        .faq-pergunta:hover { background: #f8f9fa; }
        .faq-resposta { padding: 0 20px; max-height: 0; overflow: hidden; transition: max-height 0.3s ease, padding 0.3s ease; font-size: 14px; color: #7f8c8d; line-height: 1.7; }
        .faq-resposta.open { max-height: 300px; padding: 15px 20px; border-top: 1px solid #ecf0f1; }
        .faq-seta { font-size: 18px; transition: transform 0.3s; }
        .faq-seta.open { transform: rotate(180deg); }
        .guia-card { display: flex; align-items: flex-start; gap: 15px; padding: 20px; border: 1px solid #ecf0f1; border-radius: 10px; margin-bottom: 15px; }
        .guia-icon { font-size: 32px; }
        .guia-titulo { font-size: 15px; font-weight: 600; color: #2c3e50; margin-bottom: 5px; }
        .guia-desc { font-size: 13px; color: #7f8c8d; line-height: 1.5; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main class="main-content">
    <div class="page-header">
        <h1> Centro de Ajuda</h1>
        <p>Guias e perguntas frequentes sobre a plataforma</p>
        <div class="breadcrumb">
            <a href="dashboard.php">Início</a> › <span>Ajuda</span>
        </div>
    </div>

    <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 25px;">

        <!-- GUIA RÁPIDO -->
        <div>
            <div class="content-section">
                <h2 class="section-title">Guia Rápido</h2>

                <div class="guia-card">
                    <div class="guia-icon"></div>
                    <div>
                        <div class="guia-titulo">1. Registar Horas Diárias</div>
                        <div class="guia-desc">Aceda a <strong>Registar Horas</strong> todos os dias que trabalhar no estágio. Introduza a hora de entrada, saída e o tempo de pausa. O sistema calcula automaticamente as horas trabalhadas.</div>
                    </div>
                </div>

                <div class="guia-card">
                    <div class="guia-icon"></div>
                    <div>
                        <div class="guia-titulo">2. Documentar Tarefas</div>
                        <div class="guia-desc">Em <strong>Tarefas</strong>, registe as atividades realizadas a cada dia. Descreva o que fez, competências desenvolvidas e dificuldades encontradas.</div>
                    </div>
                </div>

                <div class="guia-card">
                    <div class="guia-icon"></div>
                    <div>
                        <div class="guia-titulo">3. Submeter Relatório Semanal</div>
                        <div class="guia-desc">No final de cada semana, aceda a <strong>Relatórios Semanais</strong> e submeta o relatório. O professor orientador irá avaliar e dar feedback.</div>
                    </div>
                </div>

                <div class="guia-card">
                    <div class="guia-icon"></div>
                    <div>
                        <div class="guia-titulo">4. Acompanhar Avaliações</div>
                        <div class="guia-desc">Em <strong>Avaliações</strong>, consulte as notas e o feedback do professor para cada relatório semanal.</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FAQ -->
        <div>
            <div class="content-section">
                <h2 class="section-title">Perguntas Frequentes</h2>

                <div class="faq-item">
                    <div class="faq-pergunta" onclick="toggleFaq(this)">
                        Posso registar horas de dias anteriores?
                        <span class="faq-seta">▼</span>
                    </div>
                    <div class="faq-resposta">
                        Sim, no formulário de registo de horas pode selecionar uma data anterior. No entanto, só é possível registar uma vez por dia para cada estágio. Se cometeu um erro, contacte o seu professor orientador.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-pergunta" onclick="toggleFaq(this)">
                        O que significa "horas pendentes de validação"?
                        <span class="faq-seta">▼</span>
                    </div>
                    <div class="faq-resposta">
                        Após registar as horas, estas ficam no estado "Pendente" até o professor orientador as validar. Só após validação é que contam oficialmente para o total do estágio.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-pergunta" onclick="toggleFaq(this)">
                        Com que frequência devo submeter relatórios?
                        <span class="faq-seta">▼</span>
                    </div>
                    <div class="faq-resposta">
                        Deve submeter um relatório por semana, no final de cada semana de estágio. O relatório deve resumir as atividades realizadas, aprendizagens e dificuldades encontradas.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-pergunta" onclick="toggleFaq(this)">
                        O que faço se o meu relatório "Necessita Revisão"?
                        <span class="faq-seta">▼</span>
                    </div>
                    <div class="faq-resposta">
                        Leia o feedback do professor na secção de Avaliações e corrija o que for necessário. Contacte o seu professor orientador para esclarecer dúvidas antes de submeter novamente.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-pergunta" onclick="toggleFaq(this)">
                        Como calculo as horas de pausa?
                        <span class="faq-seta">▼</span>
                    </div>
                    <div class="faq-resposta">
                        A pausa é o tempo que não está a trabalhar (almoço, intervalos, etc.). O valor padrão é definido pelo seu professor/empresa. Pode ajustá-lo conforme o tempo real de pausa de cada dia.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-pergunta" onclick="toggleFaq(this)">
                        Não consigo aceder à plataforma. O que fazer?
                        <span class="faq-seta">▼</span>
                    </div>
                    <div class="faq-resposta">
                        Verifique se o email e palavra-passe estão corretos. Se esqueceu a palavra-passe, clique em "Esqueceu a password?" na página de login. Para outros problemas, contacte o administrador da escola.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- CONTACTOS -->
    <div class="content-section">
        <h2 class="section-title">Precisa de Mais Ajuda?</h2>
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(250px,1fr)); gap:20px;">
            <div style="text-align:center; padding:20px; background:#f8f9fa; border-radius:10px;">
                
                <h3 style="font-size:16px; color:#2c3e50; margin-bottom:8px;">Professor Orientador</h3>
                <p style="font-size:13px; color:#7f8c8d;">Contacte o seu professor orientador para questões sobre o conteúdo do estágio.</p>
            </div>
            <div style="text-align:center; padding:20px; background:#f8f9fa; border-radius:10px;">
                <div style="font-size:40px; margin-bottom:15px;"></div>
                <h3 style="font-size:16px; color:#2c3e50; margin-bottom:8px;">Secretaria da Escola</h3>
                <p style="font-size:13px; color:#7f8c8d;">Para questões administrativas ou problemas com a conta, contacte a secretaria.</p>
            </div>
            <div style="text-align:center; padding:20px; background:#f8f9fa; border-radius:10px;">
                
                <h3 style="font-size:16px; color:#2c3e50; margin-bottom:8px;">Suporte Técnico</h3>
                <p style="font-size:13px; color:#7f8c8d;">Para problemas técnicos com a plataforma, contacte o administrador do sistema.</p>
            </div>
        </div>
    </div>
</main>

<script>
function toggleFaq(pergunta) {
    const resposta = pergunta.nextElementSibling;
    const seta = pergunta.querySelector('.faq-seta');
    const isOpen = resposta.classList.contains('open');

    // Fechar todas
    document.querySelectorAll('.faq-resposta.open').forEach(r => r.classList.remove('open'));
    document.querySelectorAll('.faq-seta.open').forEach(s => s.classList.remove('open'));

    if (!isOpen) {
        resposta.classList.add('open');
        seta.classList.add('open');
    }
}
</script>
<?php include '../cookie_consent.php'; ?>
<?php include '../cookie_banner.php'; ?>
</body>
</html>
