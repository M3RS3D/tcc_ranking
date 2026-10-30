// Tela do aluno: lista de atividades, responder e ver o resultado.
let todas = [];

async function carregarLista() {
    try {
        const dados = await api('../php/atividades_aluno.php'); todas = dados.atividades; desenharLista();
        const s = await api('../php/session_status.php'); if (s.usuario.turmas?.length) $('turmaInfo').textContent = `Sua turma: ${s.usuario.turmas.join(', ')}`;
    } catch (e) { if (e.message !== 'login') $('atividades').replaceChildren(el('p', { text: e.message })); }
}

function desenharLista() {
    const filtro = $('filtroStatus').value; const alvo = $('atividades');
    const itens = todas.filter((a) => !filtro || a.status === filtro);
    if (!itens.length) { alvo.replaceChildren(el('p', { text: todas.length ? 'Nenhuma atividade nesta situação.' : 'Seus professores ainda não publicaram atividades.' })); return; }
    const rotulos = { pendente: 'Pendente', atrasada: 'Prazo encerrado', entregue: 'Entregue' };
    alvo.replaceChildren(...itens.map((a) => el('article', { class: `activity-card ${a.status}` },
        el('div', { class: 'activity-head' }, el('h3', { text: a.titulo }), el('span', { class: `badge ${a.status}`, text: rotulos[a.status] })),
        el('p', { class: 'meta', text: `${a.materia}${a.professor ? ` • ${/^prof/i.test(a.professor) ? '' : 'Prof. '}${a.professor}` : ''} • ${a.total_questoes} questões • ${a.pontos_maximos} pontos • Prazo: ${dataBr(a.data_entrega)}` }),
        a.status === 'entregue' ? el('p', { class: 'result-line', text: `Você acertou ${a.acertos} de ${a.total_questoes} (${pct(a.percentual)}) e fez ${a.pontos} de ${a.pontos_maximos} pontos.` }) : null,
        a.status === 'atrasada' ? el('p', { class: 'meta', text: 'O prazo terminou sem entrega: esta atividade conta como 0 na média.' }) : null,
        a.status !== 'atrasada' ? el('button', { type: 'button', class: 'logout-btn', onclick: () => abrir(a.id), text: a.status === 'entregue' ? 'Ver resultado' : 'Responder' }) : null)));
}

async function abrir(id) {
    aviso('');
    try {
        const d = await api(`../php/atividade.php?id=${id}`);
        $('listaPanel').hidden = true; $('quizPanel').hidden = false; desenharQuiz(d); window.scrollTo({ top: 0 });
    } catch (e) { aviso(e.message); }
}

function desenharQuiz(d) {
    const { atividade, entrega, questoes } = d; const alvo = $('quiz');
    const cab = [el('h2', { text: atividade.titulo }), el('p', { class: 'meta', text: `${atividade.materia} • ${atividade.turma} • ${atividade.pontos_maximos} pontos • Prazo: ${dataBr(atividade.data_entrega)}` })];
    if (atividade.descricao) cab.push(el('p', { text: atividade.descricao }));
    if (entrega) cab.push(el('p', { class: 'result-box', text: `Resultado: ${entrega.acertos} de ${entrega.total} acertos (${pct(entrega.percentual)}) → ${entrega.pontos} de ${atividade.pontos_maximos} pontos (nota ${nota(entrega.percentual)}).` }));
    const form = el('form', { id: 'quizForm', novalidate: '' });
    questoes.forEach((q, i) => {
        const bloco = el('fieldset', { class: 'question' }, el('legend', { text: `${i + 1}. ${q.enunciado}${q.peso > 1 ? ` (peso ${q.peso})` : ''}` }));
        Object.entries(q.alternativas).forEach(([letra, texto]) => {
            const input = el('input', { type: 'radio', name: `q${q.id}`, value: letra }); if (entrega) input.disabled = true; if (entrega && q.marcada === letra) input.checked = true;
            let classe = 'option'; if (entrega) { if (letra === q.correta) classe += ' correta'; else if (letra === q.marcada) classe += ' errada'; }
            bloco.append(el('label', { class: classe }, input, ` ${letra}) ${texto}`));
        });
        if (entrega) bloco.append(el('p', { class: 'meta', text: q.marcada === q.correta ? 'Você acertou.' : `${q.marcada ? `Você marcou ${q.marcada}. ` : 'Sem resposta. '}Correta: ${q.correta}.` }));
        form.append(bloco);
    });
    if (!entrega) {
        form.append(el('button', { type: 'submit', class: 'logout-btn primary', text: 'Entregar atividade' }));
        form.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const respostas = {}; questoes.forEach((q) => { const m = form.querySelector(`input[name="q${q.id}"]:checked`); if (m) respostas[q.id] = m.value; });
            const faltam = questoes.length - Object.keys(respostas).length;
            if (faltam > 0 && !confirm(`Você deixou ${faltam} questão(ões) sem resposta (valem como erradas). Entregar mesmo assim?`)) return;
            if (faltam === 0 && !confirm('Depois de entregar não dá para refazer. Entregar agora?')) return;
            try { await api('../php/responder_atividade.php', { atividade_id: atividade.id, respostas }); await carregarLista(); await abrir(atividade.id); aviso('Atividade entregue! Veja abaixo o seu resultado.', 'ok'); } catch (e) { aviso(e.message); }
        });
    }
    alvo.replaceChildren(...cab, form);
}

$('filtroStatus').addEventListener('change', desenharLista);
$('voltarLista').addEventListener('click', () => { $('quizPanel').hidden = true; $('listaPanel').hidden = false; aviso(''); });
carregarLista();
