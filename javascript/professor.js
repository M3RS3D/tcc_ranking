// Tela do professor: acompanhar atividades existentes, relatorios e medias dos alunos.
let aulas = [];

async function iniciar() {
    try {
        const dados = await api('../php/professor_aulas.php'); aulas = dados.aulas;
        if (!aulas.length) { aviso('Você ainda não tem aulas cadastradas (matéria e sala).'); }
        const materias = [...new Set(aulas.map((a) => a.materia))].join(', ');
        $('resumoAulas').textContent = aulas.length ? `Você leciona ${materias} em ${aulas.length} sala(s). Acompanhe as atividades existentes e a média dos alunos.` : $('resumoAulas').textContent;
        $('aulaMedia').replaceChildren(new Option('Selecione...', ''), ...aulas.map((a) => new Option(`${a.materia} — ${a.turma}`, `${a.materia_id}:${a.turma_id}`)));
        carregarAtividades();
    } catch (e) { if (e.message !== 'login') aviso(e.message); }
}

async function carregarAtividades() {
    try {
        const { atividades } = await api('../php/professor_atividades.php'); const corpo = $('listaAtividades');
        if (!atividades.length) { corpo.replaceChildren(el('tr', {}, el('td', { colspan: 6, text: 'Nenhuma atividade disponível para acompanhamento.' }))); return; }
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
