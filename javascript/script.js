const forms = ['loginForm', 'registerForm', 'recoverForm', 'resetForm'].map((id) => document.getElementById(id)).filter(Boolean);
const feedback = document.getElementById('feedbackMessage');
const rules = { email: /^\S+@\S+\.\S+$/, ra: /^0000[0-9]{9}[0-9x]sp$/i, cpf: /^\d{11}$/ };
const errors = { codigo_invalido: 'Código de professor incorreto.', professor_indisponivel: 'O cadastro de professores não está habilitado nesta escola.', campos_professor: 'Professor: informe nome, matéria e ao menos uma sala.', campos: 'Preencha todos os campos obrigatorios.', login: 'RA/e-mail ou senha incorretos.', restrito: 'Faca login para acessar esta area.', campos_cadastro: 'Preencha os dados de cadastro corretamente.', identificador_invalido: 'Use um e-mail ou RA valido.', email_invalido: 'Digite um e-mail valido.', ra_invalido: 'Digite um RA valido.', senha_fraca: 'Use no minimo 12 caracteres, maiuscula, minuscula, numero e simbolo.', senhas_diferentes: 'As senhas digitadas nao conferem.', email_existe: 'Este RA ou e-mail ja esta cadastrado.', usuario_nao_encontrado: 'Nao encontramos uma conta com esse RA ou e-mail.', token_invalido: 'O link de recuperacao expirou ou ja foi usado.', cadastro: 'Nao foi possivel concluir o cadastro.', csrf_invalido: 'Sessao expirada. Recarregue a pagina e tente novamente.' };
const successes = { reset: 'Se existir uma conta, enviaremos as instrucoes de recuperacao por e-mail.', senha_redefinida: 'Senha redefinida com sucesso. Faca login para continuar.' };

function showFeedback(message, type = 'error') {
    if (!feedback || !message) return;
    feedback.textContent = message;
    feedback.classList.add('show');
    feedback.classList.toggle('success', type === 'success');
}
function passwordStrength(value) { return Number(value.length >= 12) + Number(/[A-Z]/.test(value)) + Number(/[a-z]/.test(value)) + Number(/[0-9]/.test(value)) + Number(/[^A-Za-z0-9]/.test(value)); }
function setError(input, message) {
    const field = input.closest('.field');
    const error = field?.querySelector('.field-error');
    if (!field || !error) return;
    field.classList.toggle('invalid', Boolean(message));
    error.textContent = message || '';
}
function validate(input) {
    if (input.disabled) { setError(input, ''); return true; }
    const value = input.value.trim(); let message = '';
    if (input.hasAttribute('data-auth-id')) {
        const professor = input.form?.elements.namedItem('tipo')?.value === 'professor';
        const cpf = value.replace(/\D/g, '');
        message = !value ? 'Preencha este campo.' : (rules.email.test(value) || rules.ra.test(value) || (professor && rules.cpf.test(cpf)) ? '' : (professor ? 'Use um CPF com 11 dígitos ou e-mail.' : 'Use um e-mail ou RA valido.'));
    }
    else if (input.hasAttribute('data-email')) message = !value ? 'Digite seu e-mail.' : (rules.email.test(value) ? '' : 'Use um e-mail valido.');
    else if (input.hasAttribute('data-ra')) message = !value ? 'Digite seu RA.' : (rules.ra.test(value) ? '' : 'Use um RA valido.');
    else if (input.hasAttribute('data-password-strength')) {
        const strength = passwordStrength(input.value); const meter = input.closest('.field')?.querySelector('.strength-meter span');
        if (meter) { meter.style.width = `${strength * 20}%`; meter.dataset.level = String(strength); }
        message = !value ? 'Digite uma senha.' : (strength === 5 ? '' : 'Use no minimo 12 caracteres, maiuscula, minuscula, numero e simbolo.');
    } else if (input.hasAttribute('data-password-confirm')) message = !value ? 'Confirme a senha.' : (input.value === input.form?.querySelector('[name="senha"]')?.value ? '' : 'As senhas nao conferem.');
    else if (input.required && !value) message = 'Preencha este campo.';
    setError(input, message); return !message;
}

document.querySelectorAll('.input').forEach((input) => ['input', 'blur'].forEach((event) => input.addEventListener(event, () => validate(input))));
document.querySelectorAll('[data-password-toggle]').forEach((button) => button.addEventListener('click', () => {
    const input = button.closest('.password-wrap')?.querySelector('input'); if (!input) return;
    const visible = input.type === 'password'; input.type = visible ? 'text' : 'password'; button.textContent = visible ? 'Ocultar' : 'Ver'; button.setAttribute('aria-label', visible ? 'Ocultar senha' : 'Mostrar senha');
}));
forms.forEach((form) => form.addEventListener('submit', (event) => { if (!Array.from(form.querySelectorAll('.input')).every(validate)) { event.preventDefault(); showFeedback('Corrija os campos destacados para continuar.'); } }));

async function loadCsrf() {
    const inputs = document.querySelectorAll('input[name="csrf_token"]'); if (!inputs.length) return;
    try { const response = await fetch('../php/gerar_csrf_token_publico.php', { credentials: 'same-origin', cache: 'no-store' }); const data = response.ok ? await response.json() : null; const token = data?.csrf_token || data?.token; if (token) inputs.forEach((input) => { input.value = token; }); } catch (_) { showFeedback('Nao foi possivel preparar o formulario. Recarregue a pagina.'); }
}
async function loadClasses() {
    const select = document.querySelector('select[name="turma_id"]'); if (!select) return;
    try {
        const response = await fetch('../php/obter_turmas.php', { credentials: 'same-origin', cache: 'no-store' });
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        const classes = await response.json();
        if (!Array.isArray(classes)) throw new Error('Resposta inválida ao carregar turmas.');
        if (!classes.length) {
            select.options[0].textContent = 'Nenhuma turma cadastrada';
            showFeedback('Nenhuma turma foi encontrada. Verifique se o banco tcc_ranking foi inicializado.');
            return;
        }
        const fragment = document.createDocumentFragment(); classes.forEach((item) => fragment.appendChild(new Option(item.descricao ? `${item.nome} - ${item.descricao}` : item.nome, String(item.id)))); select.appendChild(fragment);
        const checks = document.getElementById('turmasProfessor');
        if (checks) classes.forEach((item) => { const label = document.createElement('label'); label.className = 'check-item'; const box = document.createElement('input'); box.type = 'checkbox'; box.name = 'turmas_ids[]'; box.value = String(item.id); box.disabled = true; label.append(box, document.createTextNode(` ${item.nome}`)); checks.appendChild(label); });
        const materias = document.querySelector('select[name="materia_id"]');
        if (materias) { const r = await fetch('../php/obter_materias.php', { cache: 'no-store' }); const list = r.ok ? await r.json() : []; list.forEach((m) => materias.appendChild(new Option(m.nome, String(m.id)))); }
    } catch (_) {
        select.options[0].textContent = 'Não foi possível carregar as turmas';
        showFeedback('Não foi possível carregar as turmas. Verifique o php/config.php, a conexão com MySQL e se a página está sendo aberta pelo Apache.');
    }
}
function setupAccountType() {
    const radios = document.querySelectorAll('input[name="tipo"][type="radio"]'); if (!radios.length || !document.getElementById('registerForm')) return;
    const apply = () => {
        const tipo = document.querySelector('input[name="tipo"]:checked').value;
        document.querySelectorAll('[data-for]').forEach((box) => { const on = box.dataset.for === tipo; box.hidden = !on; box.querySelectorAll('input, select').forEach((el) => { el.disabled = !on; }); });
    };
    radios.forEach((r) => r.addEventListener('change', apply)); apply();
    document.getElementById('registerForm').addEventListener('submit', (event) => {
        if (document.querySelector('input[name="tipo"]:checked').value === 'professor' && !document.querySelector('#turmasProfessor input:checked')) { event.preventDefault(); showFeedback('Marque ao menos uma sala em que você dá aula.'); }
    });
}

let rankingLoaded = false;
async function loadRanking(subject = '') {
    const body = document.getElementById('rankingRows'); const filter = document.getElementById('subjectFilter'); if (!body || !filter) return;
    body.innerHTML = '<tr><td colspan="4">Carregando ranking...</td></tr>';
    try {
        const response = await fetch(`../php/ranking.php?materia=${encodeURIComponent(subject)}`, { credentials: 'same-origin', cache: 'no-store' }); const data = response.ok ? await response.json() : null; if (!data) throw new Error('ranking');
        document.getElementById('completedActivities').textContent = data.resumo.atividades; document.getElementById('currentScore').textContent = `${data.resumo.pontos} pts`; document.getElementById('rankingPosition').textContent = data.posicao_usuario ?? '-';
        if (!rankingLoaded) data.materias.forEach((name) => filter.add(new Option(name, name))); rankingLoaded = true; body.replaceChildren();
        if (!data.ranking.length) { body.innerHTML = '<tr><td colspan="4">Ainda nao ha pontuacoes cadastradas.</td></tr>'; return; }
        data.ranking.forEach((item) => { const row = document.createElement('tr'); ['posicao', 'aluno', 'materia', 'pontos'].forEach((key) => { const cell = document.createElement('td'); if (key === 'aluno') { const avatar = document.createElement('span'); avatar.className = 'avatar-mini'; avatar.innerHTML = avatarSvg(item.avatar || {}); avatar.style.backgroundColor = safeColor(item.avatar?.fundo, '#fff2bd'); avatar.style.color = safeColor(item.avatar?.cor_personagem, '#333333'); avatar.style.setProperty('--hair', safeColor(item.avatar?.cor_cabelo, '#6b4423')); avatar.style.setProperty('--accessory', safeColor(item.avatar?.cor_acessorios, '#4285f4')); avatar.style.setProperty('--clothes', safeColor(item.avatar?.cor_roupa, '#f1c40f')); avatar.dataset.acessorio = ({'óculos':'🕶️','boné':'🧢','coroa':'👑'}[item.avatar?.acessorio] || ''); avatar.dataset.roupa = ({'camiseta':'👕','uniforme':'🎽','moletom':'🧥','fantasia':'🦸'}[item.avatar?.roupa] || ''); cell.append(avatar, document.createTextNode(item[key])); } else cell.textContent = item[key]; row.appendChild(cell); }); body.appendChild(row); });
    } catch (_) { body.innerHTML = '<tr><td colspan="4">Nao foi possivel carregar o ranking.</td></tr>'; }
}
function closePerformance() { document.getElementById('desempenhoModal').hidden = true; }
async function openPerformance() {
    const modal = document.getElementById('desempenhoModal'); if (!modal) return;
    try {
        const response = await fetch('../php/desempenho.php', { credentials: 'same-origin', cache: 'no-store' }); const data = response.ok ? await response.json() : null; if (!data) throw new Error('performance');
        [['meu', 'Meu'], ['sala', 'Sala'], ['escola', 'Escola']].forEach(([key, label], index) => { document.getElementById(`chart${label}Titulo`).textContent = data[key].titulo; document.getElementById(`chart${label}Percent`).textContent = `${data[key].percentual}%`; document.getElementById(`chart${label}Resumo`).textContent = `${data[key].pontos} de ${data[key].maximo} pontos`; modal.querySelectorAll('.chart-circle')[index].style.setProperty('--percentual', `${data[key].percentual}%`); });
        const lista = document.getElementById('detalhesDesempenho'); document.getElementById('detalhesTitulo').textContent = data.detalhes?.itens?.length ? data.detalhes.titulo : '';
        lista.replaceChildren(...(data.detalhes?.itens || []).map((item) => { const row = document.createElement('div'); row.className = 'bar-row'; const label = document.createElement('span'); label.className = 'bar-label'; label.textContent = item.rotulo; const bar = document.createElement('span'); bar.className = 'bar'; const fill = document.createElement('span'); fill.className = 'bar-fill'; fill.style.width = `${item.percentual}%`; bar.appendChild(fill); const value = document.createElement('span'); value.textContent = `${item.percentual}% (${item.pontos}/${item.maximo})`; row.append(label, bar, value); return row; }));
        modal.hidden = false; document.getElementById('modalCloseButton').focus();
    } catch (_) { showFeedback('Nao foi possivel carregar os dados de desempenho.'); }
}
async function loadStudentPerformance() {
    const resumo = document.getElementById('performanceSummary');
    if (!resumo) return;
    try {
        const response = await fetch('../php/desempenho.php', { credentials: 'same-origin', cache: 'no-store' });
        const data = response.ok ? await response.json() : null;
        if (!data?.meu) throw new Error('performance');
        resumo.textContent = data.meu.maximo > 0 ? `Desempenho atual: ${data.meu.percentual}%.` : 'Desempenho atual: sem notas lançadas.';
    } catch (_) { resumo.textContent = 'Desempenho atual indisponível.'; }
}
async function loadDashboard() {
    if (!document.body.matches('[data-dashboard]')) return;
    try {
        const response = await fetch('../php/session_status.php', { credentials: 'same-origin', cache: 'no-store' }); const session = response.ok ? await response.json() : null; if (!session?.autenticado) throw new Error('session');
        document.getElementById('welcomeUser').textContent = `Bem-vindo, ${session.usuario.display}`;
        const turmas = session.usuario.turmas || ''; const isTeacher = ['professor', 'admin'].includes(session.usuario.tipo); const userClass = document.getElementById('userClass');
        if (userClass && turmas.length) { userClass.textContent = `${isTeacher ? (turmas.length > 1 ? 'Turmas' : 'Turma') : 'Sua turma'}: ${turmas.join(', ')}`; userClass.hidden = false; }
        if (isTeacher) { document.getElementById('activitiesCard').href = 'professor.html'; document.getElementById('activitiesTitle').textContent = 'Minhas turmas'; document.getElementById('activitiesText').textContent = 'Acompanhe as médias e o desempenho dos alunos.'; }
        if (session.usuario.tipo === 'aluno') { loadRanking(); loadStudentPerformance(); }
        if (isTeacher) document.getElementById('summaryGrid').hidden = true;
        if (isTeacher) document.querySelector('[data-ranking-toggle]')?.click();
        setupAvatar(session.usuario);
    } catch (_) { window.location.replace('login.html?erro=restrito'); }
}

document.querySelector('[data-ranking-toggle]')?.addEventListener('click', () => { const panel = document.getElementById('rankingPanel'); panel.hidden = !panel.hidden; if (!panel.hidden) { if (!rankingLoaded) loadRanking(); window.scrollTo({ top: 0, behavior: 'smooth' }); } });
document.getElementById('subjectFilter')?.addEventListener('change', (event) => loadRanking(event.target.value));
document.getElementById('desempenhoButton')?.addEventListener('click', openPerformance);
document.getElementById('modalCloseButton')?.addEventListener('click', closePerformance);
document.getElementById('desempenhoModal')?.addEventListener('click', (event) => { if (event.target.id === 'desempenhoModal') closePerformance(); });
document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closePerformance(); });
const query = new URLSearchParams(window.location.search); if (errors[query.get('erro')]) showFeedback(errors[query.get('erro')]); if (successes[query.get('sucesso')]) showFeedback(successes[query.get('sucesso')], 'success'); if (query.get('token') && document.getElementById('resetToken')) document.getElementById('resetToken').value = query.get('token');
if (document.getElementById('loginTipo')) {
    const professor = query.get('tipo') === 'professor';
    document.getElementById('loginTipo').value = professor ? 'professor' : 'aluno';
    const label = document.getElementById('loginIdentifierLabel');
    const input = document.querySelector('[data-auth-id]');
    if (professor) { if (label) label.textContent = 'CPF ou e-mail'; if (input) input.placeholder = 'CPF com 11 dígitos ou e-mail'; }
}
function safeColor(value, fallback) { return /^#[0-9a-f]{6}$/i.test(value || '') ? value : fallback; }
function avatarSvg(data = {}) {
    const skin = safeColor(data.cor_pele, '#ffd979'), hair = safeColor(data.cor_cabelo, '#49301f');
    const clothes = safeColor(data.cor_roupa, '#111111'), trim = safeColor(data.cor_roupa_secundaria, '#f6f6f6'), eyes = safeColor(data.cor_olhos, '#382b21');
    const style = data.cabelo === 'longo' ? 'longo_liso' : (data.cabelo || 'liso');
    const hairBack = ['longo_liso','longo_ondulado','trancas','coque'].includes(style) ? `<path fill="${hair}" d="M24 37Q19 10 46 9Q67 4 77 30Q80 39 76 49L78 70Q77 82 67 82Q63 82 61 76L60 48H39L36 74Q34 83 26 82Q18 81 20 70L21 50Q18 43 24 37Z"/><path fill="none" stroke="#fff" stroke-opacity=".18" stroke-width="2" stroke-linecap="round" d="M26 49Q23 62 26 74M73 48Q76 62 73 74"/>` : '';
    const hairstyles = {
        liso:'M23 41Q18 10 48 8Q72 7 78 32Q77 43 69 47L64 30Q47 29 38 19Q34 31 23 41Z',
        curto:'M22 40Q17 12 47 8Q73 7 78 34L70 44L65 27Q46 28 37 18Q33 31 22 40Z',
        raspado:'M25 31Q28 10 50 9Q72 10 75 31Q60 24 50 25Q38 24 25 31Z',
        ondulado:'M21 40Q15 30 23 21Q21 10 34 12Q41 3 50 10Q62 5 67 15Q82 15 79 31L70 43L64 27Q51 31 42 21Q34 32 21 40Z',
        cacheado:'M22 40Q14 34 19 25Q13 14 27 12Q31 2 41 10Q49 1 57 9Q69 3 73 14Q85 18 78 29L70 42L64 29Q51 31 43 21Q34 32 22 40Z',
        afro:'M22 43Q12 36 18 27Q10 17 23 12Q24 2 36 9Q43 0 51 8Q64 2 68 11Q82 10 80 22Q87 31 77 39L69 44L64 29Q51 31 43 21Q34 33 22 43Z',
        trancas:'M22 40Q19 13 48 9Q73 8 77 34L70 44L64 27Q49 30 41 20Q32 33 22 40ZM25 36Q18 54 25 78M72 35Q80 55 73 78',
        coque:'M23 40Q18 12 48 9Q72 8 77 34L70 44L64 27Q49 30 41 20Q32 33 23 40Z',
        longo_liso:'M22 42Q18 11 48 9Q75 8 78 35L70 45L65 28Q49 30 41 19Q34 33 22 42Z',
        longo_ondulado:'M21 42Q15 33 22 25Q17 13 32 12Q42 3 50 10Q67 4 72 18Q82 21 77 36L70 46L65 29Q50 31 42 21Q33 34 21 42Z'
    }[style] || '';
    const shirt = data.roupa === 'vestido'
        ? `<path fill="${clothes}" d="M39 71H61L66 80L73 119H27L34 80Z"/>`
        : `<path fill="${clothes}" d="M34 70Q25 72 17 82L7 102Q22 117 50 120Q78 117 93 102L83 82Q75 72 66 70L59 78H41Z"/>`;
    let detail = `<path fill="none" stroke="${trim}" stroke-width="3" d="M35 88V116M65 88V116"/>`;
    if (data.roupa === 'uniforme') detail = `<path fill="${trim}" d="M39 71L50 80L61 71L56 85H44Z"/><path fill="none" stroke="${trim}" stroke-width="2.5" d="M50 81V119"/><rect x="59" y="91" width="8" height="7" rx="1.5" fill="${trim}"/><path d="M61 94h4" stroke="${clothes}" stroke-width="1.2"/>`;
    if (data.roupa === 'moletom') detail = `<path fill="none" stroke="${trim}" stroke-width="3" d="M39 71Q50 84 61 71M50 84V119"/>`;
    if (data.roupa === 'jaqueta') detail = `<path fill="none" stroke="${trim}" stroke-width="3" d="M50 78V119M39 73L46 86M61 73L54 86"/>`;
    if (data.roupa === 'esportiva') detail = `<path fill="none" stroke="${trim}" stroke-width="4" d="M18 91H82M14 101H86"/>`;
    if (data.roupa === 'vestido') detail = `<path fill="none" stroke="${trim}" stroke-width="2.4" stroke-linecap="round" d="M39 72Q50 81 61 72M36 94Q50 99 64 94M39 101L37 115M61 101L63 115"/>`;
    if (data.roupa === 'uniforme') detail += `<path fill="none" stroke="${clothes}" stroke-opacity=".35" stroke-width="1.2" d="M42 89v26M58 89v26"/>`;
    if (data.roupa === 'fantasia') detail = `<circle cx="50" cy="98" r="12" fill="${trim}"/><path fill="${clothes}" d="M50 87L53 95L62 96L55 102L57 110L50 106L43 110L45 102L38 96L47 95Z"/>`;
    const hairAccessory = style === 'coque' ? `<circle cx="51" cy="9" r="10" fill="${hair}"/>` : '';
    const accessory = ['oculos','oculos_redondo','oculos_sol'].includes(data.acessorio) ? `<g fill="${data.acessorio === 'oculos_sol' ? '#343a40' : 'none'}" stroke="#30343b" stroke-width="3.5"><rect x="25" y="34" width="22" height="17" rx="${data.acessorio === 'oculos_redondo' ? '9' : '7'}"/><rect x="53" y="34" width="22" height="17" rx="${data.acessorio === 'oculos_redondo' ? '9' : '7'}"/><path d="M47 40Q50 37 53 40"/></g>` : data.acessorio === 'bone' ? `<g><path fill="${clothes}" stroke="${trim}" stroke-width="1.5" d="M27 28Q30 10 50 10Q71 10 73 29H27ZM21 29Q48 34 79 29Q72 39 49 37Q29 37 21 29Z"/><path fill="none" stroke="${trim}" stroke-opacity=".75" stroke-width="1.4" d="M50 13Q51 21 50 28"/><circle cx="50" cy="12" r="1.8" fill="${trim}"/></g>` : data.acessorio === 'coroa' ? '<path fill="#f4c542" stroke="#996d14" stroke-width="2" d="M31 23L27 9L42 18L50 5L59 18L74 9L69 25Z"/>' : data.acessorio === 'tiara' ? `<g><path fill="none" stroke="${trim}" stroke-width="5" stroke-linecap="round" d="M25 36Q27 9 50 7Q73 9 75 36"/><path fill="none" stroke="#e8b94f" stroke-width="2" d="M27 31Q30 12 50 11Q70 12 73 31"/><path fill="#f2a3b3" stroke="#a64f6c" stroke-width="1" d="M50 5L54 10L50 15L46 10Z"/><circle cx="35" cy="17" r="2" fill="#f3d36b"/><circle cx="65" cy="17" r="2" fill="#f3d36b"/></g>` : '';
    const braid = style === 'trancas' ? `<path fill="none" stroke="${hair}" stroke-width="7" stroke-linecap="round" d="M25 36Q18 54 25 78M72 35Q80 55 73 78"/>` : '';
    const cape = data.roupa === 'fantasia' ? `<path fill="${trim}" d="M36 72L19 78L0 105Q7 116 22 119L42 83ZM64 72L81 78L100 105Q93 116 78 119L58 83Z"/>` : '';
    return `<svg viewBox="0 0 100 120" aria-hidden="true"><path fill="${skin}" d="M42 58H58V78H42Z"/>${cape}<path fill="${clothes}" stroke="#17233a" stroke-opacity=".22" stroke-width="1.5" d="${data.roupa === 'vestido' ? 'M39 71H61L66 80L73 119H27L34 80Z' : 'M34 70Q25 72 17 82L7 102Q22 117 50 120Q78 117 93 102L83 82Q75 72 66 70L59 78H41Z'}"/>${detail}${hairBack}<ellipse cx="25" cy="46" rx="4" ry="7" fill="${skin}"/><ellipse cx="75" cy="46" rx="4" ry="7" fill="${skin}"/><path fill="${skin}" stroke="#704a37" stroke-opacity=".22" stroke-width="1.2" d="M25 37Q25 16 50 15Q75 16 75 37V47Q74 64 50 69Q26 64 25 47Z"/><path fill="${hair}" d="${hairstyles}"/>${hairAccessory}${braid}<path fill="none" stroke="#fff" stroke-opacity=".32" stroke-width="1.2" stroke-linecap="round" d="M30 25Q36 15 47 15M34 76Q50 82 66 76"/><path fill="none" stroke="${hair}" stroke-width="2" stroke-linecap="round" d="M34 35Q40 32 46 35M54 35Q60 32 66 35"/><ellipse cx="40" cy="43" rx="4.2" ry="3.8" fill="#fff"/><ellipse cx="60" cy="43" rx="4.2" ry="3.8" fill="#fff"/><circle cx="40" cy="43" r="2.5" fill="${eyes}"/><circle cx="60" cy="43" r="2.5" fill="${eyes}"/><circle cx="39.2" cy="42.2" r=".8" fill="#fff"/><circle cx="59.2" cy="42.2" r=".8" fill="#fff"/><path fill="none" stroke="#9c7651" stroke-width="1.5" stroke-linecap="round" d="M50 45L47.5 51Q50 53 52 51"/><path fill="none" stroke="#9b4e52" stroke-width="1.8" stroke-linecap="round" d="M44 59Q50 64 56 59"/><path fill="none" stroke="#fff" stroke-opacity=".3" stroke-width="1.2" stroke-linecap="round" d="M29 49Q30 56 35 59M71 49Q70 56 65 59"/>${accessory}</svg>`;
}
function paintAvatar(node, data) { if (node) node.innerHTML = avatarSvg(data); }
function updateAvatarPreview() { const form = document.getElementById('avatarForm'); if (!form) return; const values = Object.fromEntries(new FormData(form)); paintAvatar(document.getElementById('avatarPreview'), values); paintAvatar(document.getElementById('avatarLauncherPreview'), values); form.querySelectorAll('[data-avatar-option]').forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.value === form.elements.namedItem(button.dataset.field)?.value))); }
function enhanceAvatarChoices(form) {
    const labels = { acessorio: 'Acessórios', cabelo: 'Cabelo', roupa: 'Roupas', cor_pele: 'Tom de pele' };
    const descriptions = { acessorio: 'Um toque final para completar o visual.', cabelo: 'Escolha um corte ou estilo que combine com você.', roupa: 'Veja cada modelo aplicado no avatar.', cor_pele: 'Selecione o tom que mais representa você.' };
    form.querySelectorAll('label').forEach((label) => {
        const select = label.querySelector('select'); if (!select || !labels[select.name]) return;
        const section = document.createElement('section'); section.className = `avatar-choice-section avatar-section-${select.name.replace('_', '-')}`;
        const heading = document.createElement('h3'); heading.className = 'avatar-choice-title'; heading.textContent = labels[select.name];
        const hint = document.createElement('p'); hint.className = 'avatar-choice-hint'; hint.textContent = descriptions[select.name];
        const choices = document.createElement('div'); choices.className = `avatar-choices avatar-choices-${select.name.replace('_', '-')}`; choices.setAttribute('role', 'group'); choices.setAttribute('aria-label', labels[select.name]);
        Array.from(select.options).forEach((option) => {
            const button = document.createElement('button'); button.type = 'button'; button.className = 'avatar-choice'; button.dataset.avatarOption = ''; button.dataset.field = select.name; button.dataset.value = option.value;
            if (select.name === 'cor_pele') { button.classList.add('avatar-swatch'); button.style.setProperty('--swatch', option.value); button.setAttribute('aria-label', option.textContent.trim()); button.title = option.textContent.trim(); }
            else { const mini = document.createElement('span'); mini.className = 'avatar-choice-preview'; const sample = { cabelo: 'curto', roupa: 'camiseta', acessorio: 'nenhum', cor_pele: '#ffd979', cor_cabelo: '#171717', cor_roupa: '#414141', cor_roupa_secundaria: '#dedede', cor_olhos: '#382b21' }; if (select.name === 'cabelo') sample.cabelo = option.value; if (select.name === 'roupa') sample.roupa = option.value; if (select.name === 'acessorio') sample.acessorio = option.value; paintAvatar(mini, sample); button.append(mini, document.createTextNode(option.textContent.trim())); }
            button.addEventListener('click', () => { select.value = option.value; updateAvatarPreview(); }); choices.appendChild(button);
        });
        select.classList.add('avatar-native-select'); select.tabIndex = -1; select.setAttribute('aria-hidden', 'true'); section.append(heading, hint, select, choices); label.replaceWith(section);
    });
    const colorLabels = Array.from(form.querySelectorAll('label:has(input[type="color"])'));
    if (colorLabels.length) {
        const section = document.createElement('section'); section.className = 'avatar-color-section';
        const heading = document.createElement('h3'); heading.className = 'avatar-choice-title'; heading.textContent = 'Cores e detalhes';
        const hint = document.createElement('p'); hint.className = 'avatar-choice-hint'; hint.textContent = 'Personalize o cabelo, os olhos e as cores da roupa.';
        const grid = document.createElement('div'); grid.className = 'avatar-color-grid';
        colorLabels[0].before(section);
        colorLabels.forEach((label) => grid.appendChild(label));
        section.append(heading, hint, grid);
    }
}
function setupAvatar(user) {
    const form = document.getElementById('avatarForm'), panel = document.getElementById('avatarPanel'), launcher = document.getElementById('avatarLauncher'); if (!form || !panel || !launcher) return;
    Object.entries(user?.avatar || {}).forEach(([key, value]) => { const field = form.elements.namedItem(key); if (field && value) field.value = value; });
    const skinField = form.elements.namedItem('cor_pele');
    if (skinField && !Array.from(skinField.options).some((option) => option.value === skinField.value)) skinField.value = '#d99b72';
    enhanceAvatarChoices(form); updateAvatarPreview();
    const toggle = (open) => { panel.hidden = !open; launcher.setAttribute('aria-expanded', String(open)); if (open) panel.querySelector('[data-avatar-option]')?.focus(); };
    launcher.addEventListener('click', () => toggle(panel.hidden)); document.getElementById('avatarMenuClose')?.addEventListener('click', () => { toggle(false); launcher.focus(); }); form.addEventListener('change', updateAvatarPreview);
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !panel.hidden) { toggle(false); launcher.focus(); } });
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const feedback = document.getElementById('avatar-feedback');
        const saveButton = form.querySelector('[type="submit"]');
        const buttonLabel = saveButton.textContent;
        saveButton.disabled = true;
        saveButton.textContent = 'Salvando…';
        feedback.textContent = 'Salvando seu avatar…';
        try {
            let csrfToken = form.elements.namedItem('csrf_token')?.value || '';
            if (!csrfToken) {
                const tokenResponse = await fetch('../php/gerar_csrf_token.php', { credentials:'same-origin', cache:'no-store' });
                const tokenData = tokenResponse.ok ? await tokenResponse.json() : null;
                csrfToken = tokenData?.token || '';
                if (!csrfToken) throw new Error('csrf');
                form.elements.namedItem('csrf_token').value = csrfToken;
            }
            const payload = Object.fromEntries(new FormData(form));
            payload.csrf_token = csrfToken;
            const response = await fetch('../php/avatar.php', { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) });
            const result = await response.json().catch(() => ({}));
            if (response.ok && result.salvo) {
                feedback.textContent = 'Avatar salvo com sucesso!';
                const hint = launcher.querySelector('.avatar-launcher-hint');
                if (hint) {
                    const originalHint = hint.textContent;
                    hint.textContent = 'Avatar salvo';
                    window.setTimeout(() => { hint.textContent = originalHint; }, 1800);
                }
                toggle(false);
                launcher.focus();
            }
            else if (response.status === 401 || response.status === 403) feedback.textContent = 'Sua sessão expirou. Atualize a página e entre novamente.';
            else if (response.status === 422) feedback.textContent = 'Alguma opção está inválida. Revise suas escolhas e tente novamente.';
            else feedback.textContent = 'Não foi possível salvar o avatar. Tente novamente.';
        } catch (_) {
            feedback.textContent = 'Não foi possível conectar ao servidor para salvar o avatar.';
        } finally {
            saveButton.disabled = false;
            saveButton.textContent = buttonLabel;
        }
    });
}loadCsrf(); loadClasses(); setupAccountType(); loadDashboard();
if (document.getElementById('avatarForm') && !document.body.matches('[data-dashboard]')) { fetch('../php/session_status.php', { credentials: 'same-origin', cache: 'no-store' }).then((r) => r.ok ? r.json() : null).then((data) => { if (data?.autenticado) setupAvatar(data.usuario); }); }
