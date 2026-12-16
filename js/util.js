// =============================================
// UTILIDADES GERAIS (sem regra de negócio)
// =============================================

const $ = id => document.getElementById(id);

// Cria um elemento: el("button", { class: "btn", text: "Ok", onclick: fn }, [filhos])
function el(tag, attrs = {}, filhos = []) {
    const e = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) {
        if (v === undefined || v === null) continue;
        if (k === "text") e.textContent = v;
        else if (k === "class") e.className = v;
        else if (k.startsWith("on")) e.addEventListener(k.slice(2), v);
        else e.setAttribute(k, v);
    }
    [].concat(filhos).forEach(f => f && e.appendChild(typeof f === "string" ? document.createTextNode(f) : f));
    return e;
}

function limpar(alvo) {
    alvo.innerHTML = "";
    return alvo;
}

const regex = padrao => new RegExp(padrao, "i");

const somenteDigitos = t => String(t).replace(/\D/g, "");

const ehEmail = t => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(t).trim());

// Separa "31 9999-1111 / 31 8888-2222" em itens
const separarLista = t => String(t).split(/\s*(?:[\/,;|]|\se\s)\s*/).filter(Boolean);

async function copiarTexto(texto) {
    try {
        await navigator.clipboard.writeText(texto);
    } catch {
        const t = el("textarea", { class: "fixed opacity-0" });
        t.value = texto;
        document.body.appendChild(t);
        t.select();
        document.execCommand("copy");
        t.remove();
    }
}
