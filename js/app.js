// =============================================
// PAINEL DE RH: telas, formulário e chamadas à API
// =============================================

const estado = { chave: localStorage.getItem("rh_chave") || "", menu: [], tela: null, dados: null, editando: null };
const $ = id => document.getElementById(id);

// ---------- utilidades ----------
function el(tag, attrs = {}, filhos = []) {
    const e = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) {
        if (k === "text") e.textContent = v;
        else if (k === "class") e.className = v;
        else if (k.startsWith("on")) e.addEventListener(k.slice(2), v);
        else e.setAttribute(k, v);
    }
    filhos.forEach(f => f && e.appendChild(f));
    return e;
}

function aviso(msg, erro) {
    const a = $("aviso");
    a.textContent = msg;
    a.className = "fixed bottom-5 left-1/2 -translate-x-1/2 z-30 rounded-lg px-4 py-2 text-sm text-white shadow-lg " + (erro ? "bg-red-700" : "bg-slate-800");
    clearTimeout(aviso.t);
    aviso.t = setTimeout(() => a.classList.add("hidden"), erro ? 7000 : 2500);
}

function carregando(txt) {
    $("main").innerHTML = "";
    $("main").appendChild(el("div", { class: "py-16 text-center text-slate-500", text: txt }));
}

// ---------- API (Apps Script) ----------
// POST com text/plain: o Apps Script aceita sem bloqueio de CORS.
async function api(corpo) {
    const response = await fetch(API_URL, {
        method: "POST",
        headers: { "Content-Type": "text/plain;charset=utf-8" },
        body: JSON.stringify({ ...corpo, chave: estado.chave })
    });
    if (!response.ok) throw new Error("Falha na resposta do servidor");
    const resposta = await response.json();
    if (!resposta || resposta.sucesso !== true) {
        if (resposta && resposta.chaveInvalida) { sair("Chave de acesso inválida."); }
        throw new Error(resposta?.mensagem || "A API retornou uma resposta inválida.");
    }
    return resposta;
}

// ---------- acesso ----------
function telaChave(msg) {
    $("nav").innerHTML = "";
    $("sair").classList.add("hidden");
    const m = $("main"); m.innerHTML = "";
    const campo = el("input", { type: "password", placeholder: "Chave de acesso", class: "w-full rounded-md border border-slate-300 px-3 py-2 mb-4" });
    const form = el("form", { class: "max-w-sm mx-auto mt-16 bg-white rounded-xl shadow p-8" }, [
        el("h2", { class: "text-xl font-semibold mb-2", text: "Entrar" }),
        el("p", { class: "text-sm text-slate-500 mb-4", text: msg || "Digite a chave de acesso do Painel de RH." }),
        campo,
        el("button", { class: "w-full rounded-md bg-blue-900 text-white px-5 py-2", text: "Entrar" })
    ]);
    form.addEventListener("submit", ev => { ev.preventDefault(); estado.chave = campo.value.trim(); iniciar(); });
    m.appendChild(form);
    campo.focus();
}

function sair(msg) {
    estado.chave = "";
    localStorage.removeItem("rh_chave");
    telaChave(msg || "Você saiu.");
}

async function iniciar() {
    if (API_URL.startsWith("COLE_AQUI")) { carregando("Falta colocar a URL do Apps Script em js/config.js."); return; }
    if (!estado.chave) { telaChave(); return; }
    carregando("Carregando…");
    try {
        const r = await api({ acao: "menu" });
        estado.menu = r.items;
        localStorage.setItem("rh_chave", estado.chave);
        $("sair").classList.remove("hidden");
        inicio();
    } catch (e) {
        if (estado.chave) telaChave("Não foi possível entrar: " + e.message);
    }
}

// ---------- telas ----------
function nav() {
    const n = $("nav"); n.innerHTML = "";
    Object.keys(NOMES_TELAS).forEach(t => n.appendChild(el("button", {
        text: NOMES_TELAS[t],
        onclick: () => abrir(t),
        class: "rounded-md px-3 py-1 text-sm border " + (estado.tela === t ? "bg-white text-blue-900 border-white" : "border-white/40 hover:bg-white/10")
    })));
}

function inicio() {
    estado.tela = null; nav();
    const m = $("main"); m.innerHTML = "";
    const grade = el("div", { class: "grid gap-4 sm:grid-cols-2 lg:grid-cols-3" });
    const itens = [...estado.menu];
    if (!itens.some(i => i.tela === "Resultados")) {
        itens.push({ titulo: "Resultados de provas", descricao: "Consulta e lança notas das provas aplicadas", tela: "Resultados" });
    }
    itens.forEach(it => grade.appendChild(el("button", {
        class: "text-left bg-white rounded-xl border border-slate-200 p-5 hover:border-blue-900 hover:shadow transition",
        onclick: () => abrir(it.tela)
    }, [
        el("h3", { class: "font-semibold text-blue-900 mb-1", text: it.titulo }),
        el("p", { class: "text-sm text-slate-500", text: it.descricao || "" })
    ])));
    m.appendChild(grade);
}

async function abrir(tela) {
    estado.tela = tela; nav();
    carregando("Carregando " + (NOMES_TELAS[tela] || tela) + "…");
    try {
        estado.dados = await api({ acao: "listar", tela });
        desenhar("");
    } catch (e) {
        aviso("Erro: " + e.message, true);
        if (estado.chave) carregando("Não foi possível carregar.");
    }
}

function tagStatus(v) {
    const s = v.toLowerCase();
    let cor = "bg-slate-100 text-slate-700";
    if (/venc|aguard|rascunho|pendente|reprov/.test(s)) cor = "bg-amber-100 text-amber-800";
    else if (/conclu|ativo|aprovad|efetiv|^sim$/.test(s)) cor = "bg-green-100 text-green-800";
    return el("span", { class: "rounded-full px-2 py-0.5 text-xs " + cor, text: v });
}

// ---------- contatos: WhatsApp e email ----------
const COL_TELEFONE = /telefone|celular|whats|fone/i;
const COL_EMAIL = /e-?mail/i;
const RE_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

// Converte um telefone em número do wa.me (com 55 do Brasil). Retorna "" se não parecer telefone.
function numeroWhats(t) {
    let n = String(t).replace(/\D/g, "").replace(/^0+/, "");
    if (n.length === 10 || n.length === 11) n = "55" + n;
    return /^55\d{10,11}$/.test(n) ? n : "";
}

function celulaTelefone(v) {
    const box = el("div", { class: "flex flex-wrap gap-1" });
    v.split(/\s*(?:[\/,;|]|\se\s)\s*/).filter(Boolean).forEach(t => {
        const n = numeroWhats(t);
        box.appendChild(n
            ? el("a", { href: "https://wa.me/" + n, target: "_blank", rel: "noopener", title: "Abrir no WhatsApp",
                class: "inline-flex items-center gap-1 rounded-full bg-green-50 text-green-800 border border-green-200 px-2 py-0.5 text-xs hover:bg-green-100" },
                [el("span", { "aria-hidden": "true", text: "🟢" }), el("span", { text: t })])
            : el("span", { text: t }));
    });
    return box;
}

function fecharMenuEmail() {
    const m = $("menuEmail");
    if (m) m.remove();
}

async function copiar(texto) {
    try { await navigator.clipboard.writeText(texto); }
    catch {
        const t = el("textarea", { class: "fixed opacity-0" }); t.value = texto;
        document.body.appendChild(t); t.select(); document.execCommand("copy"); t.remove();
    }
    aviso("Email copiado: " + texto);
}

function abrirMenuEmail(botao, email) {
    const jaAberto = $("menuEmail")?.dataset.email === email;
    fecharMenuEmail();
    if (jaAberto) return;
    const r = botao.getBoundingClientRect();
    const item = "block w-full text-left px-4 py-2 text-sm hover:bg-slate-100";
    const menu = el("div", { id: "menuEmail", "data-email": email, role: "menu",
        class: "fixed z-40 min-w-[11rem] rounded-lg border border-slate-200 bg-white py-1 shadow-lg" }, [
        el("button", { type: "button", role: "menuitem", class: item, text: "📋 Copiar email", onclick: () => { fecharMenuEmail(); copiar(email); } }),
        el("a", { role: "menuitem", class: item, href: "mailto:" + email, text: "✉️ Enviar email", onclick: fecharMenuEmail })
    ]);
    document.body.appendChild(menu);
    const top = r.bottom + 4 + menu.offsetHeight > window.innerHeight ? r.top - menu.offsetHeight - 4 : r.bottom + 4;
    menu.style.top = top + "px";
    menu.style.left = Math.min(r.left, window.innerWidth - menu.offsetWidth - 8) + "px";
}

function celulaEmail(v) {
    return el("button", { type: "button", title: "Copiar ou enviar email", "aria-haspopup": "menu",
        class: "inline-flex items-center gap-1 text-blue-800 hover:underline",
        onclick: ev => { ev.stopPropagation(); abrirMenuEmail(ev.currentTarget, v.trim()); } },
        [el("span", { text: v }), el("span", { "aria-hidden": "true", class: "text-xs", text: "▾" })]);
}

document.addEventListener("click", ev => { if (!ev.target.closest("#menuEmail")) fecharMenuEmail(); });
document.addEventListener("keydown", ev => { if (ev.key === "Escape") fecharMenuEmail(); });
window.addEventListener("resize", fecharMenuEmail);
document.addEventListener("scroll", fecharMenuEmail, true);

function desenhar(filtro) {
    const d = estado.dados, m = $("main"); m.innerHTML = "";
    const busca = el("input", { type: "search", placeholder: "Buscar…", class: "rounded-md border border-slate-300 px-3 py-2 w-full sm:w-72" });
    busca.value = filtro;
    m.appendChild(el("div", { class: "flex flex-wrap items-center gap-3 mb-4" }, [
        el("h2", { class: "text-xl font-semibold mr-auto", text: NOMES_TELAS[estado.tela] || estado.tela }),
        busca,
        el("button", { class: "rounded-md bg-blue-900 text-white px-4 py-2", text: "+ Novo", onclick: () => formulario(null) })
    ]));

    const tbody = el("tbody");
    const thead = el("thead", { class: "bg-blue-900 text-white sticky top-0 z-10" }, [el("tr", {}, [el("th", { class: "sticky left-0 bg-blue-900 w-px" })].concat(
        d.headers.map(h => el("th", { class: "px-3 py-2.5 text-left text-xs font-semibold uppercase tracking-wide whitespace-nowrap border-l border-white/10", text: h }))))]);
    const contador = el("p", { class: "text-xs text-slate-500 mb-2" });
    m.appendChild(contador);
    m.appendChild(el("div", { class: "bg-white rounded-xl border border-slate-200 shadow-sm overflow-auto max-h-[calc(100vh-200px)]" }, [
        el("table", { class: "min-w-full text-sm" }, [thead, tbody])
    ]));
    const ehStatus = d.headers.map(h => /^(status|resultado|ativo)$/i.test(h) || /^decis/i.test(h));
    const ehTelefone = d.headers.map(h => COL_TELEFONE.test(h));

    function corpo(f) {
        tbody.innerHTML = "";
        const q = f.trim().toLowerCase();
        const linhas = d.rows.filter(r => !q || r.values.join(" ").toLowerCase().includes(q));
        contador.textContent = linhas.length + (linhas.length === 1 ? " registro" : " registros") + (q ? " encontrados de " + d.rows.length : "");
        if (!linhas.length) {
            tbody.appendChild(el("tr", {}, [el("td", { colspan: d.headers.length + 1, class: "py-10 text-center text-slate-500", text: "Nenhum registro." })]));
            return;
        }
        linhas.forEach((r, i) => {
            const fundo = i % 2 ? "bg-slate-50" : "bg-white";
            const tr = el("tr", { class: "group border-t border-slate-100 hover:bg-blue-50 " + fundo }, [
                el("td", { class: "sticky left-0 px-2 py-1 group-hover:bg-blue-50 " + fundo }, [
                    el("button", { class: "rounded border border-blue-900 text-blue-900 px-2 py-1 text-xs", text: "Editar", onclick: () => formulario(r) })
                ])
            ]);
            r.values.forEach((v, j) => {
                const td = el("td", { class: "px-3 py-2 whitespace-nowrap max-w-xs truncate border-l border-slate-100", title: v });
                if (ehStatus[j] && v) td.appendChild(tagStatus(v));
                else if (ehTelefone[j] && v) { td.classList.remove("truncate"); td.appendChild(celulaTelefone(v)); }
                else if (v && RE_EMAIL.test(v.trim())) td.appendChild(celulaEmail(v));
                else td.textContent = v;
                tr.appendChild(td);
            });
            tbody.appendChild(tr);
        });
    }
    busca.addEventListener("input", () => corpo(busca.value));
    corpo(filtro);
}

function formulario(reg) {
    const d = estado.dados;
    estado.editando = reg ? reg.values[0] : null;
    $("modalTitulo").textContent = reg ? "Editar " + reg.values[0] : "Novo registro em " + (NOMES_TELAS[estado.tela] || estado.tela);
    const c = $("campos"); c.innerHTML = "";
    const base = "rounded-md border border-slate-300 px-3 py-2 text-sm";
    d.headers.forEach((h, j) => {
        const fixo = j === 0 || d.formulaCols.includes(j);
        const valor = reg ? reg.values[j] : "";
        const longo = CAMPOS_LONGOS.test(h);
        let campo;
        if (longo && !fixo) {
            campo = el("textarea", { rows: 3, "data-h": h, class: base });
            campo.value = valor;
        } else {
            campo = el("input", { "data-h": h, class: base });
            campo.value = fixo && !reg ? (j === 0 ? "(automático)" : "(calculado)") : valor;
            if (fixo) { campo.readOnly = true; campo.className = base + " bg-slate-100 text-slate-500"; }
            else {
                // Sugestões com valores já usados na coluna (status, cargo, área…)
                const lista = [...new Set(d.rows.map(r => r.values[j]).filter(Boolean))];
                if (lista.length && lista.length <= 25) {
                    const dl = el("datalist", { id: "dl" + j });
                    lista.sort().forEach(v => dl.appendChild(el("option", { value: v })));
                    c.appendChild(dl);
                    campo.setAttribute("list", "dl" + j);
                }
            }
        }
        c.appendChild(el("label", { class: "flex flex-col gap-1 text-xs text-slate-500" + (longo ? " sm:col-span-2" : "") }, [document.createTextNode(h), campo]));
    });
    $("modal").classList.remove("hidden");
}

$("frm").addEventListener("submit", async ev => {
    ev.preventDefault();
    const registro = {};
    document.querySelectorAll("#campos [data-h]").forEach(i => { if (!i.readOnly) registro[i.dataset.h] = i.value; });
    const btn = $("salvar"); btn.disabled = true; btn.textContent = "Salvando…";
    try {
        const r = await api({ acao: "salvar", tela: estado.tela, id: estado.editando, registro });
        $("modal").classList.add("hidden");
        aviso("Salvo na planilha: " + r.id);
        abrir(estado.tela);
    } catch (e) {
        aviso("Não foi salvo: " + e.message, true);
    } finally {
        btn.disabled = false; btn.textContent = "Salvar";
    }
});
$("cancelar").addEventListener("click", () => $("modal").classList.add("hidden"));
$("home").addEventListener("click", () => { if (estado.menu.length) inicio(); });
$("sair").addEventListener("click", () => sair());

iniciar();
