const formLogin = document.getElementById('loginForm');
const formRegister = document.getElementById('registerForm');
const formRecover = document.getElementById('recoverForm');
const formReset = document.getElementById('resetForm');
const feedbackMessage = document.getElementById('feedbackMessage');
const params = new URLSearchParams(window.location.search);
const erro = params.get('erro');
const sucesso = params.get('sucesso');
const token = params.get('token');
const redirectMessage = params.get('mensagem');
const formsWithExit = [formLogin, formRegister, formRecover, formReset].filter(Boolean);

const regras = {
    email: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
    ra: /^0000[0-9]{9}[0-9x]sp$/i
};

const mensagensErro = {
    campos: 'Preencha todos os campos obrigatorios.',
    login: 'RA/e-mail ou senha incorretos.',
    restrito: 'Faca login para acessar essa area.',
    campos_cadastro: 'Preencha os dados de cadastro corretamente.',
    identificador_invalido: 'Use e-mail válido ou RA como 0000123456789XSP / 00001234567891SP.',
    email_invalido: 'Digite um e-mail valido, como teste@gmail.com.',
    ra_invalido: 'No RA, o dígito antes de SP deve ser um número (0–9) ou X.',
    senha_fraca: 'A senha precisa ter 12 caracteres, maiuscula, numero e simbolo.',
    senhas_diferentes: 'As senhas digitadas nao conferem.',
    email_existe: 'Este RA ou e-mail ja esta cadastrado.',
    usuario_nao_encontrado: 'Nao encontramos uma conta com esse RA ou e-mail.',
    token_invalido: 'O link de recuperacao expirou ou ja foi usado.',
    cadastro: 'Nao foi possivel concluir o cadastro.',
    upload: 'Falha ao enviar o arquivo. Tente novamente.',
    formatonao: 'O arquivo deve ser um CSV válido.',
    arquivo: 'Nao foi possivel ler o arquivo enviado.',
    cabecalho: 'Cabeçalho invalido. Use ra, materia, titulo e pontos.',
    csrf_invalido: 'Sessao expirada. Recarregue a pagina e tente novamente.'
};

const mensagensSucesso = {
    reset: 'Se existir uma conta com esses dados, enviaremos as instrucoes de recuperacao por e-mail.',
    senha_redefinida: 'Senha redefinida com sucesso. Faca login para continuar.',
    upload: 'Planilha importada com sucesso. Ranking atualizado.'
};

function mostrarFeedback(texto, tipo = 'erro') {
    if (!feedbackMessage || !texto) {
        return;
    }

    feedbackMessage.textContent = texto;
    feedbackMessage.classList.add('show');
    feedbackMessage.classList.toggle('success', tipo === 'sucesso');
}

if (erro && mensagensErro[erro]) {
    mostrarFeedback(mensagensErro[erro]);
}

if (sucesso && mensagensSucesso[sucesso]) {
    mostrarFeedback(mensagensSucesso[sucesso], 'sucesso');
}

if (redirectMessage) {
    mostrarFeedback(redirectMessage, 'erro');
}

const resetTokenInput = document.getElementById('resetToken');

if (resetTokenInput && token) {
    resetTokenInput.value = token;
}

const resetLinkBox = document.getElementById('resetLinkBox');

if (resetLinkBox && token) {
    const link = `nova-senha.html?token=${encodeURIComponent(token)}`;
    resetLinkBox.innerHTML = `<a class="text-action text-action-primary page-link" href="${link}">Abrir redefinicao de senha</a>`;
    resetLinkBox.classList.add('show');
}

function setFieldError(input, mensagem) {
    const field = input.closest('.field');
    const error = field ? field.querySelector('.field-error') : null;

    if (!field || !error) {
        return;
    }

    field.classList.toggle('invalid', Boolean(mensagem));
    error.textContent = mensagem || '';
}

function validarIdentificador(input) {
    const valor = input.value.trim();

    if (valor === '') {
        return 'Preencha este campo.';
    }

    if (!regras.email.test(valor) && !regras.ra.test(valor)) {
        return 'Use e-mail válido ou RA como 0000123456789XSP / 00001234567891SP.';
    }

    return '';
}

function validarEmail(input) {
    const valor = input.value.trim();

    if (valor === '') {
        return 'Digite seu e-mail.';
    }

    return regras.email.test(valor) ? '' : 'Use um e-mail como teste@gmail.com.';
}

function validarRa(input) {
    const valor = input.value.trim();

    if (valor === '') {
        return 'Digite seu RA.';
    }

    return regras.ra.test(valor) ? '' : 'Use número (0–9) ou X no dígito antes de SP.';
}

function calcularForcaSenha(senha) {
    let pontos = 0;

    if (senha.length >= 12) pontos += 1;
    if (/[A-Z]/.test(senha)) pontos += 1;
    if (/[0-9]/.test(senha)) pontos += 1;
    if (/[^A-Za-z0-9]/.test(senha)) pontos += 1;

    return pontos;
}

function senhaEhForte(senha) {
    return calcularForcaSenha(senha) === 4;
}

function atualizarMedidor(input) {
    const field = input.closest('.field');
    const meter = field ? field.querySelector('.strength-meter span') : null;

    if (!meter) {
        return;
    }

    const forca = calcularForcaSenha(input.value);
    meter.style.width = `${forca * 25}%`;
    meter.dataset.level = String(forca);
}

function validarSenha(input) {
    atualizarMedidor(input);

    if (input.value.trim() === '') {
        return 'Digite uma senha.';
    }

    return senhaEhForte(input.value) ? '' : 'Use 12 caracteres, maiuscula, numero e simbolo.';
}

function validarConfirmacao(input) {
    const form = input.form;
    const senha = form ? form.querySelector('[name="senha"]') : null;

    if (input.value.trim() === '') {
        return 'Confirme a senha.';
    }

    return senha && input.value === senha.value ? '' : 'As senhas nao conferem.';
}

function validarCampo(input) {
    let mensagem = '';

    if (input.hasAttribute('data-auth-id')) {
        mensagem = validarIdentificador(input);
    } else if (input.hasAttribute('data-email')) {
        mensagem = validarEmail(input);
    } else if (input.hasAttribute('data-ra')) {
        mensagem = validarRa(input);
    } else if (input.hasAttribute('data-password-strength')) {
        mensagem = validarSenha(input);
    } else if (input.hasAttribute('data-password-confirm')) {
        mensagem = validarConfirmacao(input);
    } else if (input.required && input.value.trim() === '') {
        mensagem = 'Preencha este campo.';
    }

    setFieldError(input, mensagem);
    return mensagem === '';
}

document.querySelectorAll('.input').forEach(function(input) {
    const field = input.closest('.field');

    function syncValueState() {
        field.classList.toggle('has-value', input.value.trim() !== '');
    }

    syncValueState();
    input.addEventListener('input', function() {
        syncValueState();
        validarCampo(input);
    });
    input.addEventListener('blur', function() {
        validarCampo(input);
    });
});

document.querySelectorAll('[data-password-toggle]').forEach(function(button) {
    const wrapper = button.closest('.password-wrap');
    const input = wrapper ? wrapper.querySelector('input') : null;

    if (!input) {
        return;
    }

    button.addEventListener('click', function() {
        const shouldShow = input.type === 'password';

        input.type = shouldShow ? 'text' : 'password';
        button.textContent = shouldShow ? 'Ocultar' : 'Ver';
        button.setAttribute('aria-label', shouldShow ? 'Ocultar senha' : 'Mostrar senha');
        input.focus();
    });
});

document.querySelectorAll('.page-link').forEach(function(link) {
    link.addEventListener('click', function(event) {
        const href = link.getAttribute('href');

        if (!href || href.startsWith('#')) {
            return;
        }

        event.preventDefault();
        document.body.classList.add('fade-out');

        setTimeout(function() {
            window.location.href = href;
        }, 260);
    });
});

formsWithExit.forEach(function(form) {
    form.addEventListener('submit', function(event) {
        const campos = Array.from(form.querySelectorAll('.input'));
        const valido = campos.every(validarCampo);

        if (!valido) {
            event.preventDefault();
            mostrarFeedback('Corrija os campos destacados para continuar.');
            return;
        }

        event.preventDefault();
        document.body.classList.add('fade-out');

        setTimeout(function() {
            form.submit();
        }, 320);
    });
});

async function carregarTokenCSRF() {
    const endpointAutenticado = '../php/gerar_csrf_token.php';
    const endpointPublico = '../php/gerar_csrf_token_publico.php';
    const ehDashboard = document.body.matches('[data-dashboard]');
    const endpoint = ehDashboard ? endpointAutenticado : endpointPublico;

    try {
        const resposta = await fetch(endpoint, { credentials: 'same-origin' });
        if (resposta.ok) {
            const dados = await resposta.json();
            if (dados.token) {
                document.querySelectorAll('input[name="csrf_token"]').forEach(input => {
                    input.value = dados.token;
                });
            }
        }
    } catch (error) {
        console.error('Erro ao carregar token CSRF:', error);
    }
}

async function carregarTurmas() {
    const selectTurma = document.querySelector('select[name="turma_id"]');
    if (!selectTurma) {
        return;
    }

    try {
        const resposta = await fetch('../php/obter_turmas.php');
        if (!resposta.ok) {
            return;
        }

        const turmas = await resposta.json();
        if (!Array.isArray(turmas)) {
            return;
        }

        selectTurma.innerHTML = '<option value="">Selecione sua turma</option>';
        turmas.forEach(function(turma) {
            const option = document.createElement('option');
            option.value = String(turma.id);
            option.textContent = turma.descricao ? turma.nome + ' - ' + turma.descricao : turma.nome;
            selectTurma.appendChild(option);
        });
    } catch (error) {
        console.error('Erro ao carregar turmas:', error);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    carregarTokenCSRF();
    carregarTurmas();
});

async function carregarDashboard() {
    if (!document.body.matches('[data-dashboard]')) {
        return;
    }

    try {
        const sessao = await fetch('../php/session_status.php', { credentials: 'same-origin' });

        if (!sessao.ok) {
            window.location.href = 'login.html?erro=restrito';
            return;
        }

        const dadosSessao = await sessao.json();
        const welcome = document.getElementById('welcomeUser');
        const professorCards = document.querySelectorAll('.professor-only');
        const uploadButton = document.getElementById('uploadPlanButton');
        const desempenhoButton = document.getElementById('desempenhoButton');

        if (welcome && dadosSessao.usuario.display) {
            welcome.textContent = `Bem-vindo, ${dadosSessao.usuario.display}`;
        }

        const teacherArea = document.getElementById('teacherArea');
        if (teacherArea && ['professor', 'admin'].includes(dadosSessao.usuario.tipo)) {
            teacherArea.hidden = false;
        }

        if (dadosSessao.usuario.tipo === 'professor') {
            professorCards.forEach(card => card.style.display = 'inline-flex');

            if (uploadButton) {
                uploadButton.addEventListener('click', function() {
                    window.location.href = 'upload-planilha.html';
                });
            }
        }

        if (desempenhoButton) {
            desempenhoButton.addEventListener('click', async function() {
                const dados = await carregarDesempenho();
                if (dados) {
                    aplicarDadosDesempenho(dados);
                    abrirModalDesempenho();
                } else {
                    mostrarFeedback('Nao foi possivel carregar os dados de desempenho. Tente novamente.', 'erro');
                }
            });
        }

        await carregarRanking();
    } catch (error) {
        window.location.href = 'login.html?erro=restrito';
    }
}

async function carregarRanking(materia = '') {
    const tbody = document.getElementById('rankingRows');
    const filtro = document.getElementById('subjectFilter');

    if (!tbody || !filtro) {
        return;
    }

    const resposta = await fetch(`../php/ranking.php?materia=${encodeURIComponent(materia)}`, {
        credentials: 'same-origin'
    });

    if (!resposta.ok) {
        tbody.innerHTML = '<tr><td colspan="4">Nao foi possivel carregar o ranking.</td></tr>';
        return;
    }

    const dados = await resposta.json();
    const completed = document.getElementById('completedActivities');
    const score = document.getElementById('currentScore');
    const position = document.getElementById('rankingPosition');

    if (completed) completed.textContent = dados.resumo.atividades;
    if (score) score.textContent = `${dados.resumo.pontos} pts`;
    if (position) position.textContent = dados.posicao_usuario !== null ? dados.posicao_usuario : '-';

    if (filtro.options.length <= 1) {
        dados.materias.forEach(function(nome) {
            const option = document.createElement('option');
            option.value = nome;
            option.textContent = nome;
            filtro.appendChild(option);
        });
    }

    if (!dados.ranking.length) {
        tbody.innerHTML = '<tr><td colspan="4">Ainda nao ha pontuacoes cadastradas.</td></tr>';
        return;
    }

    tbody.replaceChildren();
    dados.ranking.forEach(function(item) {
        const row = document.createElement('tr');

        ['posicao', 'aluno', 'materia', 'pontos'].forEach(function(campo) {
            const cell = document.createElement('td');
            cell.textContent = item[campo];
            row.appendChild(cell);
        });

        tbody.appendChild(row);
    });
}

async function carregarDesempenho() {
    const resposta = await fetch('../php/desempenho.php', { credentials: 'same-origin' });

    if (!resposta.ok) {
        return null;
    }

    return await resposta.json();
}

function aplicarDadosDesempenho(dados) {
    const modalOverlay = document.getElementById('desempenhoModal');
    const chartMeuTitulo = document.getElementById('chartMeuTitulo');
    const chartMeuPercent = document.getElementById('chartMeuPercent');
    const chartMeuResumo = document.getElementById('chartMeuResumo');
    const chartSalaTitulo = document.getElementById('chartSalaTitulo');
    const chartSalaPercent = document.getElementById('chartSalaPercent');
    const chartSalaResumo = document.getElementById('chartSalaResumo');
    const chartEscolaTitulo = document.getElementById('chartEscolaTitulo');
    const chartEscolaPercent = document.getElementById('chartEscolaPercent');
    const chartEscolaResumo = document.getElementById('chartEscolaResumo');

    if (!modalOverlay || !chartMeuTitulo || !chartMeuPercent || !chartMeuResumo || !chartSalaTitulo || !chartSalaPercent || !chartSalaResumo || !chartEscolaTitulo || !chartEscolaPercent || !chartEscolaResumo) {
        return;
    }

    chartMeuTitulo.textContent = dados.meu.titulo;
    chartMeuPercent.textContent = `${dados.meu.percentual}%`;
    chartMeuResumo.textContent = `${dados.meu.pontos} de ${dados.meu.maximo} pontos`;

    chartSalaTitulo.textContent = dados.sala.titulo;
    chartSalaPercent.textContent = `${dados.sala.percentual}%`;
    chartSalaResumo.textContent = `${dados.sala.pontos} de ${dados.sala.maximo} pontos`;

    chartEscolaTitulo.textContent = dados.escola.titulo;
    chartEscolaPercent.textContent = `${dados.escola.percentual}%`;
    chartEscolaResumo.textContent = `${dados.escola.pontos} de ${dados.escola.maximo} pontos`;

    const chartCircles = modalOverlay.querySelectorAll('.chart-circle');
    if (chartCircles.length === 3) {
        chartCircles[0].style.background = `conic-gradient(var(--cor-amarela) 0deg ${dados.meu.percentual}%, rgba(241, 196, 15, 0.14) ${dados.meu.percentual}% 360deg)`;
        chartCircles[1].style.background = `conic-gradient(#5dade2 0deg ${dados.sala.percentual}%, rgba(93, 173, 226, 0.18) ${dados.sala.percentual}% 360deg)`;
        chartCircles[2].style.background = `conic-gradient(#7d3c98 0deg ${dados.escola.percentual}%, rgba(125, 60, 152, 0.16) ${dados.escola.percentual}% 360deg)`;
    }
}

const rankingToggle = document.querySelector('[data-ranking-toggle]');
const rankingPanel = document.getElementById('rankingPanel');
const subjectFilter = document.getElementById('subjectFilter');

if (rankingToggle && rankingPanel) {
    rankingToggle.addEventListener('click', function() {
        rankingPanel.hidden = !rankingPanel.hidden;

        if (!rankingPanel.hidden) {
            rankingPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
}

if (subjectFilter) {
    subjectFilter.addEventListener('change', function() {
        carregarRanking(subjectFilter.value);
    });
}

function abrirModalDesempenho() {
    const modalOverlay = document.getElementById('desempenhoModal');
    const modalCloseButton = document.getElementById('modalCloseButton');

    if (!modalOverlay || !modalCloseButton) {
        return;
    }

    modalOverlay.hidden = false;
    modalOverlay.querySelector('.modal-card').focus();

    modalCloseButton.addEventListener('click', fecharModalDesempenho);
    modalOverlay.addEventListener('click', function(event) {
        if (event.target === modalOverlay) {
            fecharModalDesempenho();
        }
    });

    document.addEventListener('keydown', function handleEscape(event) {
        if (event.key === 'Escape') {
            fecharModalDesempenho();
            document.removeEventListener('keydown', handleEscape);
        }
    });
}

function fecharModalDesempenho() {
    const modalOverlay = document.getElementById('desempenhoModal');
    if (!modalOverlay) {
        return;
    }
    modalOverlay.hidden = true;
    modalOverlay.style.display = 'none';
}

function abrirModalDesempenho() {
    const modalOverlay = document.getElementById('desempenhoModal');
    const modalCloseButton = document.getElementById('modalCloseButton');

    if (!modalOverlay || !modalCloseButton) {
        return;
    }

    modalOverlay.hidden = false;
    modalOverlay.style.display = 'grid';
    modalOverlay.querySelector('.modal-card').focus();

    modalCloseButton.addEventListener('click', fecharModalDesempenho);
    modalOverlay.addEventListener('click', function(event) {
        if (event.target === modalOverlay) {
            fecharModalDesempenho();
        }
    });

    document.addEventListener('keydown', function handleEscape(event) {
        if (event.key === 'Escape') {
            fecharModalDesempenho();
            document.removeEventListener('keydown', handleEscape);
        }
    });
}

carregarDashboard();
