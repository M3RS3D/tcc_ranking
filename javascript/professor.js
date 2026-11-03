// Tela do professor: consultar medias e desempenho dos alunos.
let aulas = [];

async function iniciar() {
    try {
        const dados = await api('../php/professor_aulas.php'); aulas = dados.aulas;
        if (!aulas.length) { aviso('Você ainda não tem aulas cadastradas (matéria e sala).'); }
        const materias = [...new Set(aulas.map((a) => a.materia))].join(', ');
        $('resumoAulas').textContent = aulas.length ? `Você leciona ${materias} em ${aulas.length} sala(s). Lance notas das atividades feitas em sala.` : $('resumoAulas').textContent;
        const opcoesAula = aulas.map((a) => new Option(`${a.materia} — ${a.turma}`, `${a.materia_id}:${a.turma_id}`));
        $('aulaMedia').replaceChildren(new Option('Selecione...', ''), ...opcoesAula.map((o) => o.cloneNode(true)));
        $('aulaNotas').replaceChildren(new Option('Selecione...', ''), ...opcoesAula);
    } catch (e) { if (e.message !== 'login') aviso(e.message); }
}

async function carregarAtividadesNotas() {
    const v = $('aulaNotas').value; const atividadeSelect = $('atividadeNota');
    $('notasForm').hidden = true; $('avisoNotas').textContent = '';
    if (!v) { atividadeSelect.disabled = true; atividadeSelect.replaceChildren(new Option('Selecione uma aula primeiro', '')); return; }
    const [materia_id, turma_id] = v.split(':');
    try {
        const d = await api(`../php/professor_notas.php?materia_id=${materia_id}&turma_id=${turma_id}`);
        atividadeSelect.replaceChildren(new Option('Selecione...', ''), ...d.atividades.map((a) => new Option(`${a.titulo} (máx. ${a.pontos_maximos} pts)`, a.id)));
        atividadeSelect.disabled = !d.atividades.length;
        if (!d.atividades.length) $('avisoNotas').textContent = 'Ainda não há atividades cadastradas para esta matéria e sala.';
    } catch (e) { aviso(e.message); }
}

async function carregarAlunosNotas() {
    const v = $('aulaNotas').value; const atividade_id = $('atividadeNota').value;
    $('notasForm').hidden = true; $('avisoNotas').textContent = '';
    if (!v || !atividade_id) return;
    const [materia_id, turma_id] = v.split(':');
    try {
        const dadosNotaAtual = await api(`../php/professor_notas.php?materia_id=${materia_id}&turma_id=${turma_id}&atividade_id=${atividade_id}`);
        $('listaNotas').replaceChildren(...dadosNotaAtual.alunos.map((aluno) => {
            const campo = el('input', { type: 'number', min: '0', max: '10', step: '1', required: 'required', name: `nota_${aluno.id}`, value: aluno.nota ?? '', 'aria-label': `Nota de ${aluno.aluno}` });
            return el('tr', {}, el('td', { text: aluno.aluno }), el('td', {}, campo));
        }));
        $('notasForm').hidden = false;
        if (!dadosNotaAtual.alunos.length) $('avisoNotas').textContent = 'Não há alunos cadastrados nesta sala.';
    } catch (e) { aviso(e.message); }
}

$('aulaNotas').addEventListener('change', carregarAtividadesNotas);
$('atividadeNota').addEventListener('change', carregarAlunosNotas);
$('notasForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    const notas = {};
    $('notasForm').querySelectorAll('input[name^="nota_"]').forEach((campo) => { notas[campo.name.slice(5)] = campo.value; });
    try {
        const result = await api('../php/professor_notas.php', { atividade_id: Number($('atividadeNota').value), notas });
        await carregarAlunosNotas();
        $('avisoNotas').textContent = `${result.salvas} nota(s) salva(s).`;
    } catch (e) { aviso(e.message); }
});

$('aulaMedia').addEventListener('change', async () => {
    const corpo = $('listaMedia'); const v = $('aulaMedia').value;
    if (!v) { corpo.replaceChildren(el('tr', {}, el('td', { colspan: 3, text: 'Selecione uma sala.' }))); $('mediaTurma').textContent = ''; return; }
    const [materia_id, turma_id] = v.split(':');
    try {
        const d = await api(`../php/professor_alunos.php?materia_id=${materia_id}&turma_id=${turma_id}`);
        $('mediaTurma').textContent = `Média da turma: ${pct(d.media_turma)}`;
        corpo.replaceChildren(...(d.alunos.length ? d.alunos.map((a) => el('tr', {}, el('td', { text: a.aluno }), el('td', { text: a.maximo ? pct(a.media) : '-' }), el('td', { text: a.maximo ? String(a.nota).replace('.', ',') : '-' }))) : [el('tr', {}, el('td', { colspan: 3, text: 'Nenhum aluno cadastrado nesta sala ainda.' }))]));
    } catch (e) { aviso(e.message); }
});

iniciar();
