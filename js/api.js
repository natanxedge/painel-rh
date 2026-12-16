// =============================================
// API (Apps Script)
// POST com text/plain: o Apps Script aceita sem bloqueio de CORS.
// =============================================

async function api(corpo) {
    const response = await fetch(CONFIG.apiUrl, {
        method: "POST",
        headers: { "Content-Type": "text/plain;charset=utf-8" },
        body: JSON.stringify({ ...corpo, chave: estado.chave })
    });
    if (!response.ok) throw new Error("Falha na resposta do servidor");
    const resposta = await response.json();
    if (!resposta || resposta.sucesso !== true) {
        if (resposta && resposta.chaveInvalida) sair("Chave de acesso inválida.");
        throw new Error(resposta?.mensagem || "A API retornou uma resposta inválida.");
    }
    return resposta;
}

const API = {
    menu: () => api({ acao: "menu" }),
    listar: tela => api({ acao: "listar", tela }),
    salvar: (tela, id, registro) => api({ acao: "salvar", tela, id, registro })
};
