// Botão "Testar conexão" da tela Configurações > Painel de RH
(function () {
    const botao = document.getElementById("prh-testar");
    const saida = document.getElementById("prh-teste-resultado");
    if (!botao || !window.PAINEL_RH_TESTE) return;

    function mostrar(texto, ok) {
        saida.textContent = texto;
        saida.style.color = ok ? "#00a32a" : "#d63638";
    }

    botao.addEventListener("click", async () => {
        botao.disabled = true;
        mostrar("Testando…", true);
        saida.style.color = "";
        try {
            const r = await fetch(PAINEL_RH_TESTE.url, {
                method: "POST",
                credentials: "same-origin",
                headers: { "X-WP-Nonce": PAINEL_RH_TESTE.nonce }
            });
            const d = await r.json();
            if (d && d.sucesso === true) {
                const n = (d.items || []).length;
                mostrar("Conectado. A aba Painel tem " + n + (n === 1 ? " cartão ativo." : " cartões ativos."), true);
            } else {
                mostrar("Falhou: " + ((d && (d.mensagem || d.message)) || "resposta inválida"), false);
            }
        } catch (e) {
            mostrar("Falhou: " + e.message, false);
        } finally {
            botao.disabled = false;
        }
    });
})();
