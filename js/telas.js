// =============================================
// TELAS: acesso, início, tabela e formulário
// =============================================

const nomeTela = tela => CONFIG.telas[tela] || tela;

function telaChave(msg) {
    limpar($("nav"));
    UI.menuTopo.logado(false);
    const campo = UI.campo({ type: "password", placeholder: "Chave de acesso", class: "campo w-full mb-4" });
    const form = el("form", { class: "painel max-w-sm mx-auto mt-16 p-8" }, [
        el("div", { class: "flex justify-center mb-6" }, UI.logo("logo-entrada")),
        el("h2", { class: "titulo mb-2", text: "Entrar" }),
        el("p", { class: "texto-apoio mb-4", text: msg || "Digite a chave de acesso do Painel de RH." }),
        campo,
        el("button", { class: ESTILOS.botao.primario + " w-full", text: "Entrar" })
    ]);
    form.addEventListener("submit", ev => { ev.preventDefault(); estado.chave = campo.value.trim(); iniciar(); });
    limpar($("main")).appendChild(form);
    ANIM.entrada(form, Boolean(msg) && /inválida|não foi possível/i.test(msg));
    campo.focus();
}

function desenharNav() {
    UI.menuTopo.fechar();
    const n = limpar($("nav"));
    Object.keys(CONFIG.telas).forEach(t =>
        n.appendChild(UI.botao(nomeTela(t), () => abrir(t), estado.tela === t ? "navAtivo" : "nav")));
}

function telaInicio() {
    estado.tela = null;
    desenharNav();
    const itens = [...estado.menu];
    const extra = CONFIG.cartaoExtra;
    if (extra && !itens.some(i => i.tela === extra.tela)) itens.push(extra);
    const grade = el("div", { class: "grid gap-4 sm:grid-cols-2 lg:grid-cols-3" },
        itens.map(it => UI.cartao(it.titulo, it.descricao, () => abrir(it.tela))));
    limpar($("main")).appendChild(grade);
    ANIM.cartoes(grade.children);
}

async function abrir(tela) {
    estado.tela = tela;
    desenharNav();
    UI.carregando("Carregando " + nomeTela(tela) + "…");
    try {
        estado.dados = await API.listar(tela);
        telaTabela("");
    } catch (e) {
        UI.aviso("Erro: " + e.message, true);
        if (estado.chave) UI.carregando("Não foi possível carregar.");
    }
}

// ---------- tabela ----------
function telaTabela(filtro) {
    const d = estado.dados;
    const tipos = d.headers.map(tipoColuna);
    const busca = UI.campo({ type: "search", placeholder: "Buscar…", class: "campo w-full sm:w-72" });
    busca.value = filtro;
    const contador = el("p", { class: "contador" });
    const tbody = el("tbody");

    const thead = el("thead", {}, el("tr", {}, [el("th", { class: "col-acoes" })]
        .concat(d.headers.map(h => el("th", { text: h })))));

    limpar($("main")).append(
        el("div", { class: "barra-tela" }, [
            el("h2", { class: "titulo mr-auto", text: nomeTela(estado.tela) }),
            busca,
            UI.botao("+ Novo", () => formulario(null))
        ]),
        contador,
        el("div", { class: "tabela-caixa" }, el("table", { class: "tabela" }, [thead, tbody]))
    );

    function linhaTabela(r) {
        return el("tr", {}, [el("td", { class: "col-acoes" }, UI.botao("Editar", () => formulario(r), "pequeno"))]
            .concat(r.values.map((v, j) => el("td", { title: v, class: tipos[j] === "telefone" ? "" : "truncate" }, desenharCelula(tipos[j], v)))));
    }

    function preencher(f) {
        const q = f.trim().toLowerCase();
        const linhas = d.rows.filter(r => !q || r.values.join(" ").toLowerCase().includes(q));
        contador.textContent = linhas.length + (linhas.length === 1 ? " registro" : " registros") + (q ? " encontrados de " + d.rows.length : "");
        limpar(tbody);
        if (!linhas.length) {
            tbody.appendChild(el("tr", {}, el("td", { colspan: d.headers.length + 1, class: "mensagem-vazia", text: "Nenhum registro." })));
            return;
        }
        linhas.forEach(r => tbody.appendChild(linhaTabela(r)));
        ANIM.linhas(tbody);
    }

    busca.addEventListener("input", () => preencher(busca.value));
    preencher(filtro);
    ANIM.tela();
}

// ---------- formulário ----------
function campoFormulario(d, h, j, reg) {
    const fixo = j === 0 || d.formulaCols.includes(j);
    const valor = reg ? reg.values[j] : "";
    const longo = tipoColuna(h) === "longo";
    let campo;

    if (longo && !fixo) {
        campo = el("textarea", { rows: 3, "data-h": h, class: "campo" });
        campo.value = valor;
    } else if (fixo) {
        campo = UI.campo({ "data-h": h, class: "campo campo-fixo" });
        campo.readOnly = true;
        campo.value = reg ? valor : (j === 0 ? "(automático)" : "(calculado)");
    } else {
        campo = UI.campo({ "data-h": h });
        campo.value = valor;
        // Sugestões com valores já usados na coluna (status, cargo, área…)
        const lista = [...new Set(d.rows.map(r => r.values[j]).filter(Boolean))].sort();
        if (lista.length && lista.length <= CONFIG.limiteSugestoes) {
            campo.setAttribute("list", "dl" + j);
            return [el("datalist", { id: "dl" + j }, lista.map(v => el("option", { value: v }))), rotulo(h, campo, longo)];
        }
    }
    return [rotulo(h, campo, longo)];
}

const rotulo = (texto, campo, largo) => el("label", { class: "rotulo" + (largo ? " sm:col-span-2" : "") }, [texto, campo]);

function formulario(reg) {
    const d = estado.dados;
    estado.editando = reg ? reg.values[0] : null;
    const c = limpar($("campos"));
    d.headers.forEach((h, j) => campoFormulario(d, h, j, reg).forEach(n => c.appendChild(n)));
    UI.modal.abrir(reg ? "Editar " + reg.values[0] : "Novo registro em " + nomeTela(estado.tela));
}

async function salvarFormulario(ev) {
    ev.preventDefault();
    const registro = {};
    document.querySelectorAll("#campos [data-h]").forEach(i => { if (!i.readOnly) registro[i.dataset.h] = i.value; });
    const btn = $("salvar");
    btn.disabled = true; btn.textContent = "Salvando…";
    try {
        const r = await API.salvar(estado.tela, estado.editando, registro);
        UI.modal.fechar();
        UI.aviso("Salvo na planilha: " + r.id);
        abrir(estado.tela);
    } catch (e) {
        UI.aviso("Não foi salvo: " + e.message, true);
    } finally {
        btn.disabled = false; btn.textContent = "Salvar";
    }
}
