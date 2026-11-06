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
    const skin = safeColor(data.cor_pele, '#f4d4bf');
    const hair = safeColor(data.cor_cabelo, '#5b3828');
    const eyes = safeColor(data.cor_olhos, '#3974a8');
    const clothes = safeColor(data.cor_roupa, '#f1c40f');
    const trim = safeColor(data.cor_roupa_secundaria, '#315c9b');
    const style = data.cabelo === 'longo' ? 'longo_liso' : (data.cabelo || 'liso');
    const hairBack = ['longo','longo_liso','longo_ondulado','trancas','coque'].includes(style) ? '<path d="M25 38Q20 12 50 10Q80 12 75 38L72 77L65 88L60 52H40L35 88L28 77Z"/>' : '';
    const hairFront = {
        raspado: '<path d="M27 35Q27 13 50 12Q73 13 73 35Q63 25 50 25Q37 25 27 35Z"/>',
        ondulado: '<path d="M25 37Q20 12 43 12Q50 6 58 12Q80 12 75 38Q68 30 62 32Q56 24 49 31Q40 25 35 34Z"/>',
        cacheado: '<path d="M25 38Q18 18 31 17Q31 7 42 13Q49 4 56 13Q69 7 70 17Q83 18 75 38Q66 29 59 32Q50 26 42 32Q33 28 25 38Z"/>',
        afro: '<path d="M25 40Q14 32 21 23Q17 13 29 12Q32 3 42 10Q50 1 58 10Q70 3 72 13Q84 15 79 26Q83 34 75 40Q65 31 58 33Q50 28 42 33Q34 30 25 40Z"/>',
        trancas: '<path d="M25 38Q22 12 50 10Q78 12 75 38Q65 29 58 32Q50 26 42 32Q33 28 25 38Z"/><path d="M28 35Q24 59 31 83M72 35Q76 59 69 83" fill="none" stroke="currentColor" stroke-width="6"/><path d="M28 46l6 5-5 6 6 6-5 6 6 6M72 46l-6 5 5 6-6 6 5 6-6 6" fill="none" stroke="#d4a36a" stroke-width="1.8"/>',
        coque: '<path d="M26 37Q22 12 50 10Q78 12 74 37Q64 29 57 31Q50 26 42 32Q34 28 26 37Z"/><circle cx="50" cy="10" r="10"/>',
        longo_liso: '<path d="M25 38Q22 10 50 9Q78 10 75 38Q65 30 58 32Q50 26 42 32Q34 28 25 38Z"/>',
        longo_ondulado: '<path d="M24 38Q18 14 39 11Q49 4 57 11Q78 12 76 38Q68 30 61 32Q52 25 44 32Q34 27 24 38Z"/>',
        curto: '<path d="M26 38Q22 10 50 9Q78 10 74 38Q63 28 50 29Q37 28 26 38Z"/>',
        liso: '<path d="M26 38Q22 10 50 9Q78 10 74 38Q63 28 50 29Q37 28 26 38Z"/>'
    }[style] || '';
    const outfit = data.roupa === 'vestido' ? 'M39 70H61Q66 79 72 120H28Q34 79 39 70Z' : data.roupa === 'jaqueta' ? 'M25 70Q34 66 42 68H58Q68 66 75 70L88 120H12Z' : data.roupa === 'moletom' ? 'M22 70Q32 66 42 68H58Q68 66 78 70L88 120H12Z' : data.sexo === 'masculino' ? 'M22 70Q33 65 42 68H58Q67 65 78 70L88 120H12Z' : 'M28 70Q36 66 43 68H57Q64 66 72 70L84 120H16Z';
    const clothesDetail = data.roupa === 'uniforme' ? `<path d="M41 69L50 78L59 69L55 88H45Z" fill="${trim}"/><path d="M50 78V119" stroke="${trim}" stroke-width="3"/>` : data.roupa === 'moletom' ? `<path d="M41 69Q50 81 59 69M50 82V119M34 99H66" fill="none" stroke="${trim}" stroke-width="3"/>` : data.roupa === 'jaqueta' ? `<path d="M50 70V120M39 72L47 87L39 91M61 72L53 87L61 91" fill="none" stroke="${trim}" stroke-width="3"/>` : data.roupa === 'vestido' ? `<path d="M39 70L50 81L61 70M31 105H69" fill="none" stroke="${trim}" stroke-width="3"/>` : data.roupa === 'esportiva' ? `<path d="M22 80H78M18 91H82" stroke="${trim}" stroke-width="5"/><text x="50" y="111" text-anchor="middle" font-size="17" font-weight="700" fill="${trim}">7</text>` : data.roupa === 'fantasia' ? `<path d="M50 84L54 94L65 95L57 102L59 113L50 107L41 113L43 102L35 95L46 94Z" fill="${trim}"/>` : `<path d="M42 69L50 77L58 69" fill="none" stroke="${trim}" stroke-width="3"/>`;
    const cape = data.roupa === 'fantasia' ? `<path d="M31 71L18 120H82L69 71L61 77H39Z" fill="${trim}" opacity=".82"/>` : '';
    const accessory = data.acessorio === 'oculos' ? '<g fill="none" stroke="#343434" stroke-width="2.5"><rect x="31" y="37" width="17" height="12" rx="5"/><rect x="52" y="37" width="17" height="12" rx="5"/><path d="M48 42h4"/></g>' : data.acessorio === 'bone' ? `<path fill="${trim}" d="M27 30Q29 10 50 10Q71 10 73 30H27M22 30H78Q73 38 50 37Q29 37 22 30Z"/>` : data.acessorio === 'coroa' ? '<path fill="#e0ad36" stroke="#8b641e" stroke-width="1.5" d="M32 23L25 10L40 18L50 5L60 18L75 10L68 23Z"/>' : '';
    const styledHair = hairFront.replaceAll('currentColor', hair);
    const faceShape = data.sexo === 'masculino' ? 'M26 36Q25 17 50 15Q75 17 74 36V47Q72 61 60 66L50 69L40 66Q28 61 26 47Z' : 'M26 36Q25 17 50 15Q75 17 74 36V48Q73 65 50 68Q27 65 26 48Z';
    return `<svg viewBox="0 0 100 120" aria-hidden="true"><path fill="${clothes}" d="${outfit}"/>${cape}${clothesDetail}<path fill="${skin}" d="M43 58H57V72H43Z"/><path fill="${hair}" d="${hairBack}"/><path fill="${skin}" stroke="#754c3a" stroke-width=".8" d="${faceShape}"/><ellipse cx="25" cy="43" rx="4" ry="7" fill="${skin}"/><ellipse cx="75" cy="43" rx="4" ry="7" fill="${skin}"/><path d="M34 37Q40 33 46 37M54 37Q60 33 66 37" fill="none" stroke="${hair}" stroke-width="2.4" stroke-linecap="round"/><ellipse cx="40" cy="43" rx="4" ry="3.5" fill="#fff"/><ellipse cx="60" cy="43" rx="4" ry="3.5" fill="#fff"/><circle cx="40" cy="43" r="2.5" fill="${eyes}"/><circle cx="60" cy="43" r="2.5" fill="${eyes}"/><circle cx="40" cy="43" r="1.1" fill="#202020"/><circle cx="60" cy="43" r="1.1" fill="#202020"/><path d="M50 43L47 51L51 52" fill="none" stroke="#9b6853" stroke-width="1.4" stroke-linecap="round"/><path d="M44 58Q50 62 56 58" fill="none" stroke="#9b4d4d" stroke-width="1.8" stroke-linecap="round"/><path fill="${hair}" d="${styledHair}"/>${accessory}</svg>`;
}
function paintAvatar(node, data) { if (node) node.innerHTML = avatarSvg(data); }
function updateAvatarPreview() { const form = document.getElementById('avatarForm'); if (!form) return; const values = Object.fromEntries(new FormData(form)); paintAvatar(document.getElementById('avatarPreview'), values); paintAvatar(document.getElementById('avatarLauncherPreview'), values); const skin = form.elements.namedItem('cor_pele'); if (skin) skin.style.borderLeftColor = skin.value; }
function setupAvatar(user) {
    const form = document.getElementById('avatarForm'), panel = document.getElementById('avatarPanel'), launcher = document.getElementById('avatarLauncher'); if (!form || !panel || !launcher) return;
    Object.entries(user?.avatar || {}).forEach(([key, value]) => { const field = form.elements.namedItem(key); if (field && value) field.value = value; });
    const skinField = form.elements.namedItem('cor_pele');
    if (skinField && !Array.from(skinField.options).some((option) => option.value === skinField.value)) skinField.value = '#d99b72';
    updateAvatarPreview();
    const toggle = (open) => { panel.hidden = !open; launcher.setAttribute('aria-expanded', String(open)); if (open) panel.querySelector('select')?.focus(); };
    launcher.addEventListener('click', () => toggle(panel.hidden)); document.getElementById('avatarMenuClose')?.addEventListener('click', () => toggle(false)); form.addEventListener('change', updateAvatarPreview);
    form.addEventListener('submit', async (event) => { event.preventDefault(); const feedback = document.getElementById('avatarFeedback'); try { const response = await fetch('../php/avatar.php', { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'}, body:JSON.stringify(Object.fromEntries(new FormData(form))) }); feedback.textContent = response.ok ? 'Avatar salvo.' : 'Nao foi possivel salvar o avatar.'; if (response.ok) toggle(false); } catch (_) { feedback.textContent = 'Não foi possível salvar o avatar.'; } });
}loadCsrf(); loadClasses(); setupAccountType(); loadDashboard();
if (document.getElementById('avatarForm') && !document.body.matches('[data-dashboard]')) { fetch('../php/session_status.php', { credentials: 'same-origin', cache: 'no-store' }).then((r) => r.ok ? r.json() : null).then((data) => { if (data?.autenticado) setupAvatar(data.usuario); }); }
