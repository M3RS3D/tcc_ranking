// Funcoes comuns das telas de atividades (aluno e professor).
const $ = (id) => document.getElementById(id);

function el(tag, props = {}, ...filhos) {
    const e = document.createElement(tag);
    Object.entries(props).forEach(([k, v]) => { if (k === 'class') e.className = v; else if (k === 'text') e.textContent = v; else if (k.startsWith('on')) e.addEventListener(k.slice(2), v); else e.setAttribute(k, v); });
    filhos.flat().forEach((f) => { if (f != null) e.append(f.nodeType ? f : document.createTextNode(String(f))); });
    return e;
}

function aviso(mensagem, tipo = 'erro') {
    const a = $('aviso'); if (!a) return;
    a.textContent = mensagem; a.hidden = !mensagem; a.className = `notice ${tipo}`;
    if (mensagem) window.scrollTo({ top: 0, behavior: 'smooth' });
}

async function api(url, corpo) {
    const opcoes = { credentials: 'same-origin', cache: 'no-store' };
    if (corpo) {
        const t = await fetch('../php/gerar_csrf_token.php', { credentials: 'same-origin', cache: 'no-store' }).then((r) => r.json()).catch(() => ({}));
        Object.assign(opcoes, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ...corpo, csrf_token: t.token }) });
    }
    const r = await fetch(url, opcoes);
    if (r.status === 401) { window.location.replace('login.html?erro=restrito'); throw new Error('login'); }
    const dados = await r.json().catch(() => ({}));
    if (!r.ok) { const e = new Error(dados.erro || 'Erro inesperado.'); e.dados = dados; throw e; }
    return dados;
}

function dataBr(iso) { return iso ? iso.split('-').reverse().join('/') : 'sem prazo'; }
function pct(v) { return v == null ? '-' : `${String(Number(v).toFixed(1)).replace('.', ',')}%`; }
function nota(p) { return p == null ? '-' : String((Number(p) / 10).toFixed(1)).replace('.', ','); }
