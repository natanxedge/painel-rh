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
    const thead = el("thead", { class: "bg-slate-200 sticky top-0 z-10" }, [el("tr", {}, [el("th", { class: "sticky left-0 bg-slate-200" })].concat(
        d.headers.map(h => el("th", { class: "px-3 py-2 text-left font-medium whitespace-nowrap", text: h }))))]);
    m.appendChild(el("div", { class: "bg-white rounded-lg border border-slate-200 overflow-auto max-h-[calc(100vh-180px)]" }, [
        el("table", { class: "min-w-full text-sm" }, [thead, tbody])
    ]));
    const ehStatus = d.headers.map(h => /^(status|resultado|ativo)$/i.test(h) || /^decis/i.test(h));

    function corpo(f) {
        tbody.innerHTML = "";
        const q = f.trim().toLowerCase();
        const linhas = d.rows.filter(r => !q || r.values.join(" ").toLowerCase().includes(q));
        if (!linhas.length) {
            tbody.appendChild(el("tr", {}, [el("td", { colspan: d.headers.length + 1, class: "py-10 text-center text-slate-500", text: "Nenhum registro." })]));
            return;
        }
        linhas.forEach(r => {
            const tr = el("tr", { class: "border-t border-slate-100 hover:bg-slate-50" }, [
                el("td", { class: "sticky left-0 bg-white px-2 py-1" }, [
                    el("button", { class: "rounded border border-blue-900 text-blue-900 px-2 py-1 text-xs", text: "Editar", onclick: () => formulario(r) })
                ])
            ]);
            r.values.forEach((v, j) => {
                const td = el("td", { class: "px-3 py-2 whitespace-nowrap max-w-xs truncate", title: v });
                if (ehStatus[j] && v) td.appendChild(tagStatus(v)); else td.textContent = v;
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
