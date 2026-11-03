// Exibe as atividades em sala e as notas lançadas pelo professor.
const atividadesRoot = $('atividades');

async function carregarNotasAluno() {
    try {
        const dados = await api('../php/atividades_aluno.php');
        if (!dados.atividades.length) { atividadesRoot.replaceChildren(el('p', { text: 'Ainda não há atividades cadastradas para sua turma.' })); return; }
        atividadesRoot.replaceChildren(...dados.atividades.map((a) => {
            const card = el('article', { class: `activity-card ${a.status}` });
            card.append(el('div', { class: 'activity-head' }, el('h3', { text: a.titulo }), el('span', { class: `badge ${a.status}`, text: a.status === 'avaliada' ? 'Nota lançada' : 'Aguardando nota' })));
            card.append(el('p', { class: 'meta', text: `${a.materia} · ${a.turma}` }));
            if (a.descricao) card.append(el('p', { text: a.descricao }));
            card.append(el('p', { class: 'result-line', text: a.nota === null ? 'O professor ainda não lançou sua nota.' : `Nota: ${String(a.nota).replace('.', ',')} / 10 · ${a.pontos}/${a.pontos_maximos} pontos` }));
            return card;
        }));
    } catch (e) { if (e.message !== 'login') atividadesRoot.replaceChildren(el('p', { text: e.message })); }
}

carregarNotasAluno();
