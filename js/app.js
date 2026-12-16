// =============================================
// PAINEL DE RH: estado, configuração e início
// Ordem dos arquivos: util → animacoes → api → ui → celulas → telas → app
// =============================================

let CONFIG = null;
const estado = { chave: localStorage.getItem("rh_chave") || "", menu: [], tela: null, dados: null, editando: null };

async function carregarConfig() {
    const r = await fetch("js/config.json", { cache: "no-cache" });
    if (!r.ok) throw new Error("Não foi possível ler js/config.json");
    CONFIG = await r.json();
    if (CONFIG.versao) $("versao").textContent = "Fang v" + CONFIG.versao;
}

function sair(msg) {
    estado.chave = "";
    localStorage.removeItem("rh_chave");
    telaChave(msg || "Você saiu.");
}

async function iniciar() {
    if (!CONFIG.apiUrl || CONFIG.apiUrl.startsWith("COLE_AQUI")) { UI.carregando("Falta colocar a URL do Apps Script em js/config.json."); return; }
    if (!estado.chave) { telaChave(); return; }
    UI.carregando("Carregando…");
    try {
        const r = await API.menu();
        estado.menu = r.items;
        localStorage.setItem("rh_chave", estado.chave);
        UI.menuTopo.logado(true);
        telaInicio();
    } catch (e) {
        if (estado.chave) telaChave("Não foi possível entrar: " + e.message);
    }
}

$("frm").addEventListener("submit", salvarFormulario);
$("cancelar").addEventListener("click", UI.modal.fechar);
$("home").addEventListener("click", () => { if (estado.menu.length) telaInicio(); });
$("sair").addEventListener("click", () => sair());
$("btnMenu").addEventListener("click", () => UI.menuTopo.alternar());

ANIM.topo();
carregarConfig()
    .then(iniciar)
    .catch(e => UI.carregando("Erro ao carregar a configuração: " + e.message));
