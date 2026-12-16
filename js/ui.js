// =============================================
// COMPONENTES DE INTERFACE REAPROVEITÁVEIS
// O visual de cada um está nas classes do <style> em index.html.
// =============================================

// Nomes completos das classes (o Tailwind só gera classes escritas por inteiro no código)
const ESTILOS = {
    botao: {
        primario: "btn btn-primario",
        secundario: "btn btn-secundario",
        pequeno: "btn btn-secundario btn-pequeno",
        claro: "btn btn-claro",
        nav: "btn btn-nav",
        navAtivo: "btn btn-nav-ativo"
    },
    badge: {
        neutro: "badge badge-neutro",
        alerta: "badge badge-alerta",
        ok: "badge badge-ok"
    }
};

const UI = {
    // Botão: variante = uma chave de ESTILOS.botao
    botao(texto, onclick, variante = "primario", attrs = {}) {
        return el("button", { type: "button", class: ESTILOS.botao[variante], text: texto, onclick, ...attrs });
    },

    // Etiqueta colorida: tom = uma chave de ESTILOS.badge
    badge(texto, tom = "neutro") {
        return el("span", { class: ESTILOS.badge[tom], text: texto });
    },

    // Logo Fang. tamanho: classe de tamanho do index.html ("logo-topo", "logo-entrada"…)
    logo(tamanho = "logo-entrada") {
        return el("span", { class: "logo " + tamanho, role: "img", "aria-label": "Fang" }, [
            el("span", { class: "logo-symbol", "aria-hidden": "true", text: "方" }),
            el("span", { class: "logo-name", "aria-hidden": "true", text: "Fang" })
        ]);
    },

    campo(attrs = {}) {
        return el("input", { class: "campo", ...attrs });
    },

    cartao(titulo, descricao, onclick) {
        return el("button", { type: "button", class: "cartao", onclick }, [
            el("h3", { class: "cartao-titulo", text: titulo }),
            el("p", { class: "cartao-texto", text: descricao || "" })
        ]);
    },

    aviso(msg, erro = false) {
        const a = $("aviso");
        a.textContent = msg;
        a.className = erro ? "aviso aviso-erro" : "aviso";
        ANIM.aviso(a);
        clearTimeout(UI.aviso.t);
        UI.aviso.t = setTimeout(() => ANIM.avisoSair(a, () => a.classList.add("hidden")), erro ? 7000 : 2500);
    },

    carregando(texto) {
        limpar($("main")).appendChild(el("div", { class: "mensagem-vazia", text: texto }));
    },

    // Menu suspenso preso a um elemento. itens: [{ texto, onclick } | { texto, href }]
    menu: {
        abrir(ancora, itens, chave) {
            const jaAberto = $("menuSuspenso")?.dataset.chave === chave;
            UI.menu.fechar();
            if (jaAberto) return;
            const menu = el("div", { id: "menuSuspenso", class: "menu", role: "menu", "data-chave": chave },
                itens.map(i => i.href
                    ? el("a", { class: "menu-item", role: "menuitem", href: i.href, text: i.texto, onclick: UI.menu.fechar })
                    : el("button", { type: "button", class: "menu-item", role: "menuitem", text: i.texto,
                        onclick: () => { UI.menu.fechar(); i.onclick(); } })));
            document.body.appendChild(menu);
            const r = ancora.getBoundingClientRect();
            const cabeAbaixo = r.bottom + 4 + menu.offsetHeight <= window.innerHeight;
            menu.style.top = (cabeAbaixo ? r.bottom + 4 : r.top - menu.offsetHeight - 4) + "px";
            menu.style.left = Math.max(8, Math.min(r.left, window.innerWidth - menu.offsetWidth - 8)) + "px";
            ANIM.menu(menu);
        },
        fechar() {
            $("menuSuspenso")?.remove();
        }
    },

    // Menu sanduíche do topo (celular)
    menuTopo: {
        alternar(abrir = !$("menuTopo").classList.contains("aberto")) {
            $("menuTopo").classList.toggle("aberto", abrir);
            $("btnMenu").setAttribute("aria-expanded", String(abrir));
            $("btnMenu").setAttribute("aria-label", abrir ? "Fechar menu" : "Abrir menu");
            ANIM.menuTopo($("menuTopo"), abrir);
        },
        fechar() { UI.menuTopo.alternar(false); },
        // Mostra ou esconde o botão sanduíche e o Sair (só aparecem com alguém logado)
        logado(sim) {
            $("btnMenu").classList.toggle("hidden", !sim);
            $("sair").classList.toggle("hidden", !sim);
            if (!sim) UI.menuTopo.fechar();
        }
    },

    modal: {
        abrir(titulo) {
            $("modalTitulo").textContent = titulo;
            $("modal").classList.remove("hidden");
            ANIM.modalAbrir($("modal"), $("frm"));
        },
        fechar() {
            if ($("modal").classList.contains("hidden")) return;
            ANIM.modalFechar($("modal"), $("frm"), () => $("modal").classList.add("hidden"));
        }
    }
};

document.addEventListener("click", ev => { if (!ev.target.closest("#menuSuspenso")) UI.menu.fechar(); });
document.addEventListener("keydown", ev => { if (ev.key === "Escape") { UI.menu.fechar(); UI.modal.fechar(); UI.menuTopo.fechar(); } });
document.addEventListener("scroll", UI.menu.fechar, true);
