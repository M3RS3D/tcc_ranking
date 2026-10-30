// Tela do professor: criar atividades, ver relatorios e medias dos alunos.
let aulas = [];

function opcaoAula(a) { return new Option(`${a.materia} — ${a.turma}`, `${a.materia_id}:${a.turma_id}`); }

async function iniciar() {
    try {
        const dados = await api('../php/professor_aulas.php'); aulas = dados.aulas;
        if (!aulas.length) { aviso('Você ainda não tem aulas cadastradas (matéria e sala).'); }
        const materias = [...new Set(aulas.map((a) => a.materia))].join(', ');
        $('resumoAulas').textContent = aulas.length ? `Você leciona ${materias} em ${aulas.length} sala(s). Crie atividades e acompanhe a média dos alunos.` : $('resumoAulas').textContent;
        $('aula').replaceChildren(...aulas.map(opcaoAula)); $('aulaMedia').replaceChildren(new Option('Selecione...', ''), ...aulas.map(opcaoAula));
        addQuestao(); carregarAtividades();
    } catch (e) { if (e.message !== 'login') aviso(e.message); }
}

function addQuestao() {
    const wrap = $('questoes'); const n = wrap.children.length + 1;
    const campo = (rotulo, classe, tipo = 'text') => el('label', { class: 'q-field' }, rotulo, el(tipo === 'textarea' ? 'textarea' : 'input', tipo === 'textarea' ? { class: classe, rows: 2 } : { class: classe, type: tipo, maxlength: 500 }));
    const correta = el('select', { class: 'q-correta' }, ...['A', 'B', 'C', 'D'].map((l) => new Option(l, l)));
    const peso = el('input', { class: 'q-peso', type: 'number', min: 1, max: 10, value: 1 });
    const bloco = el('div', { class: 'q-block' },
        el('div', { class: 'q-head' }, el('strong', { class: 'q-num', text: `Questão ${n}` }), el('button', { type: 'button', class: 'link-btn', text: 'Remover', onclick: () => { if (wrap.children.length > 1) { bloco.remove(); renumerar(); } } })),
        campo('Enunciado', 'q-enun', 'textarea'), campo('Alternativa A', 'q-a'), campo('Alternativa B', 'q-b'), campo('Alternativa C', 'q-c'), campo('Alternativa D', 'q-d'),
        el('div', { class: 'q-row' }, el('label', {}, 'Correta ', correta), el('label', {}, 'Peso ', peso)));
    wrap.append(bloco);
}
function renumerar() { [...$('questoes').children].forEach((b, i) => { b.querySelector('.q-num').textContent = `Questão ${i + 1}`; }); }

function lerQuestoes() {
    return [...$('questoes').children].map((b) => ({ enunciado: b.querySelector('.q-enun').value, alternativa_a: b.querySelector('.q-a').value, alternativa_b: b.querySelector('.q-b').value,
        alternativa_c: b.querySelector('.q-c').value, alternativa_d: b.querySelector('.q-d').value, correta: b.querySelector('.q-correta').value, peso: Number(b.querySelector('.q-peso').value) }));
}

$('addQuestao').addEventListener('click', addQuestao);
$('formAtividade').addEventListener('submit', async (ev) => {
    ev.preventDefault(); aviso('');
    const [materia_id, turma_id] = ($('aula').value || ':').split(':').map(Number);
    try {
        await api('../php/professor_atividades.php', { materia_id, turma_id, titulo: $('titulo').value, descricao: $('descricao').value, pontos_maximos: Number($('pontos').value), data_entrega: $('prazo').value, questoes: lerQuestoes() });
        $('formAtividade').reset(); $('questoes').replaceChildren(); addQuestao(); aviso('Atividade publicada! Os alunos da sala já podem responder.', 'ok'); carregarAtividades();
    } catch (e) { aviso(e.message); }
});

async function carregarAtividades() {
    try {
        const { atividades } = await api('../php/professor_atividades.php'); const corpo = $('listaAtividades');
        if (!atividades.length) { corpo.replaceChildren(el('tr', {}, el('td', { colspan: 6, text: 'Você ainda não publicou atividades.' }))); return; }
        corpo.replaceChildren(...atividades.map((a) => el('tr', {},
            el('td', {}, el('strong', { text: a.titulo }), el('br'), el('small', { text: `${a.materia} • ${a.total_questoes} questões • ${a.pontos_maximos} pts` })),
            el('td', { text: a.turma }), el('td', { text: dataBr(a.data_entrega) + (a.prazo_encerrado ? ' (encerrado)' : '') }),
            el('td', { text: `${a.entregas}/${a.alunos}` }), el('td', { text: a.media == null ? '-' : pct(a.media) }),
            el('td', { class: 'acoes' }, el('button', { type: 'button', class: 'logout-btn', text: 'Relatório', onclick: () => relatorio(a.id) }),
                el('button', { type: 'button', class: 'link-btn danger', text: 'Excluir', onclick: () => excluir(a) })))));
    } catch (e) { if (e.message !== 'login') aviso(e.message); }
}

async function excluir(a) {
    if (!confirm(`Excluir "${a.titulo}"? As respostas e notas dos alunos nesta atividade também serão apagadas.`)) return;
    try { await api('../php/professor_excluir_atividade.php', { id: a.id }); $('relatorioPanel').hidden = true; carregarAtividades(); aviso('Atividade excluída.', 'ok'); } catch (e) { aviso(e.message); }
}

async function relatorio(id) {
    try {
        const d = await api(`../php/professor_relatorio.php?id=${id}`); const { atividade, resumo } = d;
        $('relTitulo').textContent = `${atividade.titulo} — ${atividade.materia}, ${atividade.turma}`;
        $('relResumo').replaceChildren(
            el('div', { class: 'stat' }, el('b', { text: pct(resumo.media_percentual) }), el('span', { text: 'média da turma' })),
            el('div', { class: 'stat' }, el('b', { text: String(resumo.media_nota).replace('.', ',') }), el('span', { text: 'nota média (0-10)' })),
            el('div', { class: 'stat' }, el('b', { text: `${resumo.entregas}/${resumo.alunos}` }), el('span', { text: 'entregas' })));
        $('relAlunos').replaceChildren(...d.alunos.map((a) => el('tr', {}, el('td', { text: a.aluno }), el('td', { text: a.entregou ? `${a.acertos}/${a.total}` : 'não entregou' }), el('td', { text: a.entregou ? nota(a.percentual) : '-' }), el('td', { text: a.entregou ? `${a.pontos}/${atividade.pontos_maximos}` : '-' }))));
        $('relQuestoes').replaceChildren(...d.questoes.map((q) => el('div', { class: 'bar-row' }, el('span', { class: 'bar-label', text: `Q${q.ordem}` }), el('span', { class: 'bar' }, el('span', { class: 'bar-fill', style: `width:${q.percentual_acerto}%` })), el('span', { text: `${pct(q.percentual_acerto)} (${q.acertos}/${q.respondidas})` }))));
        $('relatorioPanel').hidden = false; $('relatorioPanel').scrollIntoView({ behavior: 'smooth' });
    } catch (e) { aviso(e.message); }
}
$('fecharRelatorio').addEventListener('click', () => { $('relatorioPanel').hidden = true; });

$('aulaMedia').addEventListener('change', async () => {
    const corpo = $('listaMedia'); const v = $('aulaMedia').value;
    if (!v) { corpo.replaceChildren(el('tr', {}, el('td', { colspan: 5, text: 'Selecione uma sala.' }))); $('mediaTurma').textContent = ''; return; }
    const [materia_id, turma_id] = v.split(':');
    try {
        const d = await api(`../php/professor_alunos.php?materia_id=${materia_id}&turma_id=${turma_id}`);
        $('mediaTurma').textContent = `Média da turma: ${pct(d.media_turma)}`;
        corpo.replaceChildren(...(d.alunos.length ? d.alunos.map((a) => el('tr', {}, el('td', { text: a.aluno }), el('td', { text: a.entregues }), el('td', { text: a.atrasadas }), el('td', { text: a.maximo ? pct(a.media) : '-' }), el('td', { text: a.maximo ? String(a.nota).replace('.', ',') : '-' }))) : [el('tr', {}, el('td', { colspan: 5, text: 'Nenhum aluno cadastrado nesta sala ainda.' }))]));
    } catch (e) { aviso(e.message); }
});

iniciar();
