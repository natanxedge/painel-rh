// =============================================
// TIPOS DE COLUNA E COMO CADA CÉLULA É DESENHADA
// Para um tipo novo: adicione o padrão em config.json > colunas
// e uma função com o mesmo nome em CELULAS.
// =============================================

// Descobre o tipo de uma coluna pelo nome do cabeçalho
function tipoColuna(cabecalho) {
    const tipo = Object.entries(CONFIG.colunas).find(([, padrao]) => regex(padrao).test(cabecalho));
    return tipo ? tipo[0] : "texto";
}

// Converte um telefone no número do wa.me (com DDI). Retorna "" se não parecer telefone.
function numeroWhats(telefone) {
    const ddi = CONFIG.whatsapp.ddi;
    let n = somenteDigitos(telefone).replace(/^0+/, "");
    if (n.length === 10 || n.length === 11) n = ddi + n;
    return new RegExp("^" + ddi + "\\d{10,11}$").test(n) ? n : "";
}

function tomStatus(valor) {
    if (regex(CONFIG.status.alerta).test(valor)) return "alerta";
    if (regex(CONFIG.status.ok).test(valor)) return "ok";
    return "neutro";
}

const CELULAS = {
    texto: v => document.createTextNode(v),

    longo: v => document.createTextNode(v),

    status: v => UI.badge(v, tomStatus(v)),

    telefone: v => el("div", { class: "flex flex-wrap gap-1" }, separarLista(v).map(t => {
        const n = numeroWhats(t);
        return n
            ? el("a", { class: "chip-whats", href: "https://wa.me/" + n, target: "_blank", rel: "noopener", title: "Abrir no WhatsApp" },
                [el("span", { "aria-hidden": "true", text: "🟢" }), t])
            : el("span", { text: t });
    })),

    email: v => {
        const email = v.trim();
        if (!ehEmail(email)) return document.createTextNode(v);
        return el("button", {
            type: "button", class: "link-email", title: "Copiar ou enviar email", "aria-haspopup": "menu",
            onclick: ev => {
                ev.stopPropagation();
                UI.menu.abrir(ev.currentTarget, [
                    { texto: "📋 Copiar email", onclick: () => copiarTexto(email).then(() => UI.aviso("Email copiado: " + email)) },
                    { texto: "✉️ Enviar email", href: "mailto:" + email }
                ], email);
            }
        }, [el("span", { text: email }), el("span", { "aria-hidden": "true", class: "text-xs", text: "▾" })]);
    }
};

// Desenha o conteúdo de uma célula. Um email numa coluna de outro tipo também vira menu.
function desenharCelula(tipo, valor) {
    if (!valor) return null;
    if (tipo === "texto" && ehEmail(valor)) tipo = "email";
    return (CELULAS[tipo] || CELULAS.texto)(valor);
}
