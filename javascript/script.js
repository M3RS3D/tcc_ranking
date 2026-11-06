const forms = ['loginForm', 'registerForm', 'recoverForm', 'resetForm'].map((id) => document.getElementById(id)).filter(Boolean);
const feedback = document.getElementById('feedbackMessage');
const rules = { email: /^\S+@\S+\.\S+$/, ra: /^0000[0-9]{9}[0-9x]sp$/i };
const errors = { codigo_invalido: 'Código de professor incorreto.', professor_indisponivel: 'O cadastro de professores não está habilitado nesta escola.', campos_professor: 'Professor: informe nome, matéria e ao menos uma sala.', campos: 'Preencha todos os campos obrigatorios.', login: 'RA/e-mail ou senha incorretos.', restrito: 'Faca login para acessar esta area.', campos_cadastro: 'Preencha os dados de cadastro corretamente.', identificador_invalido: 'Use um e-mail ou RA valido.', email_invalido: 'Digite um e-mail valido.', ra_invalido: 'Digite um RA valido.', senha_fraca: 'A senha precisa ter 12 caracteres, maiuscula, numero e simbolo.', senhas_diferentes: 'As senhas digitadas nao conferem.', email_existe: 'Este RA ou e-mail ja esta cadastrado.', usuario_nao_encontrado: 'Nao encontramos uma conta com esse RA ou e-mail.', token_invalido: 'O link de recuperacao expirou ou ja foi usado.', cadastro: 'Nao foi possivel concluir o cadastro.', csrf_invalido: 'Sessao expirada. Recarregue a pagina e tente novamente.' };
const successes = { reset: 'Se existir uma conta, enviaremos as instrucoes de recuperacao por e-mail.', senha_redefinida: 'Senha redefinida com sucesso. Faca login para continuar.' };

function showFeedback(message, type = 'error') {
    if (!feedback || !message) return;
    feedback.textContent = message;
    feedback.classList.add('show');
    feedback.classList.toggle('success', type === 'success');
}
function passwordStrength(value) { return Number(value.length >= 12) + Number(/[A-Z]/.test(value)) + Number(/[0-9]/.test(value)) + Number(/[^A-Za-z0-9]/.test(value)); }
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
    if (input.hasAttribute('data-auth-id')) message = !value ? 'Preencha este campo.' : (rules.email.test(value) || rules.ra.test(value) ? '' : 'Use um e-mail ou RA valido.');
    else if (input.hasAttribute('data-email')) message = !value ? 'Digite seu e-mail.' : (rules.email.test(value) ? '' : 'Use um e-mail valido.');
    else if (input.hasAttribute('data-ra')) message = !value ? 'Digite seu RA.' : (rules.ra.test(value) ? '' : 'Use um RA valido.');
    else if (input.hasAttribute('data-password-strength')) {
        const strength = passwordStrength(input.value); const meter = input.closest('.field')?.querySelector('.strength-meter span');
        if (meter) { meter.style.width = `${strength * 25}%`; meter.dataset.level = String(strength); }
        message = !value ? 'Digite uma senha.' : (strength === 4 ? '' : 'Use 12 caracteres, maiuscula, numero e simbolo.');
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
        const response = await fetch('../php/obter_turmas.php', { cache: 'no-store' }); const classes = response.ok ? await response.json() : []; if (!Array.isArray(classes)) return;
        const fragment = document.createDocumentFragment(); classes.forEach((item) => fragment.appendChild(new Option(item.descricao ? `${item.nome} - ${item.descricao}` : item.nome, String(item.id)))); select.appendChild(fragment);
        const checks = document.getElementById('turmasProfessor');
        if (checks) classes.forEach((item) => { const label = document.createElement('label'); label.className = 'check-item'; const box = document.createElement('input'); box.type = 'checkbox'; box.name = 'turmas_ids[]'; box.value = String(item.id); box.disabled = true; label.append(box, document.createTextNode(` ${item.nome}`)); checks.appendChild(label); });
        const materias = document.querySelector('select[name="materia_id"]');
        if (materias) { const r = await fetch('../php/obter_materias.php', { cache: 'no-store' }); const list = r.ok ? await r.json() : []; list.forEach((m) => materias.appendChild(new Option(m.nome, String(m.id)))); }
    } catch (_) { showFeedback('Nao foi possivel carregar as turmas.'); }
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

document.querySelector('[data-ranking-toggle]')?.addEventListener('click', () => { const panel = document.getElementById('rankingPanel'); panel.hidden = !panel.hidden; if (!panel.hidden) { if (!rankingLoaded) loadRanking(); panel.scrollIntoView({ behavior: 'smooth', block: 'start' }); } });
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
    const skin = safeColor(data.cor_pele, '#d99b72'), hair = safeColor(data.cor_cabelo, '#6b4423'), eyes = safeColor(data.cor_olhos, '#3974a8'), clothes = safeColor(data.cor_roupa, '#f1c40f');
    const longHair = ['longo','cacheado'].includes(data.cabelo) || (data.sexo === 'feminino' && data.cabelo === 'curto');
    const hairShape = longHair ? '<path d="M25 36Q22 8 50 9Q78 8 75 36L72 72H64V39H36V72H28Z"/>' : '<path d="M26 36Q22 8 50 9Q78 8 74 36Q62 27 50 29Q38 27 26 36Z"/>';
    const curls = data.cabelo === 'cacheado' ? '<circle cx="29" cy="27" r="7"/><circle cx="71" cy="27" r="7"/><circle cx="38" cy="19" r="7"/><circle cx="62" cy="19" r="7"/>' : '';
    const accessory = data.acessorio === 'oculos' ? '<g fill="none" stroke="#30343b" stroke-width="3"><circle cx="40" cy="42" r="8"/><circle cx="60" cy="42" r="8"/><path d="M48 42h4"/></g>' : data.acessorio === 'bone' ? '<path fill="#d9544d" d="M25 30Q28 8 50 10Q72 8 75 30H25M24 30h52q-5 8-28 7-20 0-24-7"/>' : data.acessorio === 'coroa' ? '<path fill="#f4c542" d="M31 19l-8-12 16 8 11-13 11 13 16-8-8 12z"/>' : '';
    const outfit = data.roupa === 'uniforme' ? 'M18 100q2-31 22-34h20q20 3 22 34z' : data.roupa === 'moletom' ? 'M15 100q2-34 25-35h20q23 1 25 35z' : 'M20 100q2-30 22-34h16q20 4 22 34z';
    return `<svg viewBox="0 0 100 100" aria-hidden="true"><path fill="${clothes}" d="${outfit}"/><path fill="${skin}" d="M43 58h14v14H43z"/><ellipse fill="${skin}" cx="50" cy="40" rx="25" ry="29"/><g fill="${eyes}"><ellipse cx="40" cy="42" rx="3" ry="4"/><ellipse cx="60" cy="42" rx="3" ry="4"/></g><path fill="none" stroke="#7a3434" stroke-width="2" d="M43 53q7 6 14 0"/><g fill="${hair}">${hairShape}${curls}</g>${accessory}</svg>`;
}
function paintAvatar(node, data) { if (node) node.innerHTML = avatarSvg(data); }
function updateAvatarPreview() { const form = document.getElementById('avatarForm'); if (!form) return; const values = Object.fromEntries(new FormData(form)); paintAvatar(document.getElementById('avatarPreview'), values); paintAvatar(document.getElementById('avatarLauncherPreview'), values); }
function setupAvatar(user) {
    const form = document.getElementById('avatarForm'), panel = document.getElementById('avatarPanel'), launcher = document.getElementById('avatarLauncher'); if (!form || !panel || !launcher) return;
    Object.entries(user?.avatar || {}).forEach(([key, value]) => { const field = form.elements.namedItem(key); if (field && value) field.value = value; }); updateAvatarPreview();
    const toggle = (open) => { panel.hidden = !open; launcher.setAttribute('aria-expanded', String(open)); if (open) panel.querySelector('select')?.focus(); };
    launcher.addEventListener('click', () => toggle(panel.hidden)); document.getElementById('avatarMenuClose')?.addEventListener('click', () => toggle(false)); form.addEventListener('change', updateAvatarPreview);
    form.addEventListener('submit', async (event) => { event.preventDefault(); const feedback = document.getElementById('avatarFeedback'); try { const response = await fetch('../php/avatar.php', { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'}, body:JSON.stringify(Object.fromEntries(new FormData(form))) }); feedback.textContent = response.ok ? 'Avatar salvo.' : 'Nao foi possivel salvar o avatar.'; if (response.ok) toggle(false); } catch (_) { feedback.textContent = 'Não foi possível salvar o avatar.'; } });
}loadCsrf(); loadClasses(); setupAccountType(); loadDashboard();
if (document.getElementById('avatarForm') && !document.body.matches('[data-dashboard]')) { fetch('../php/session_status.php', { credentials: 'same-origin', cache: 'no-store' }).then((r) => r.ok ? r.json() : null).then((data) => { if (data?.autenticado) setupAvatar(data.usuario); }); }
