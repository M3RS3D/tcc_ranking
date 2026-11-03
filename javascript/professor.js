// Tela do professor: consultar medias e desempenho dos alunos.
let aulas = [];

async function iniciar() {
    try {
        const dados = await api('../php/professor_aulas.php'); aulas = dados.aulas;
        if (!aulas.length) { aviso('Você ainda não tem aulas cadastradas (matéria e sala).'); }
        const materias = [...new Set(aulas.map((a) => a.materia))].join(', ');
        $('resumoAulas').textContent = aulas.length ? `Você leciona ${materias} em ${aulas.length} sala(s). Consulte as médias dos alunos.` : $('resumoAulas').textContent;
        $('aulaMedia').replaceChildren(new Option('Selecione...', ''), ...aulas.map((a) => new Option(`${a.materia} — ${a.turma}`, `${a.materia_id}:${a.turma_id}`)));
    } catch (e) { if (e.message !== 'login') aviso(e.message); }
}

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
