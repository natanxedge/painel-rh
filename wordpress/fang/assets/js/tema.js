// =============================================
// TEMA FANG: menu sanduíche e animações (GSAP)
// Se o GSAP não carregar, ou se a pessoa pediu "reduzir movimento" no sistema,
// tudo aparece na hora, sem animação.
// =============================================
(() => {
    const animar = () => typeof gsap !== "undefined" && !window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    const celular = () => !window.matchMedia("(min-width: 768px)").matches;
    const padrao = { duration: 0.35, ease: "power2.out", clearProps: "opacity,transform" };

    // ---------- menu sanduíche ----------
    const botao = document.getElementById("btnMenu");
    const menu = document.getElementById("menuTopo");
    if (botao && menu) {
        const alternar = (abrir) => {
            menu.classList.toggle("aberto", abrir);
            botao.setAttribute("aria-expanded", String(abrir));
            botao.setAttribute("aria-label", abrir ? "Fechar menu" : "Abrir menu");
            if (abrir && animar() && celular()) {
                gsap.fromTo(menu, { height: 0, opacity: 0 }, { duration: 0.3, ease: "power2.out", height: "auto", opacity: 1, clearProps: "height,opacity" });
                gsap.from(menu.querySelectorAll(".menu-topo-nav > li"), { ...padrao, y: -6, opacity: 0, duration: 0.2, stagger: 0.03, delay: 0.05 });
            }
        };
        botao.addEventListener("click", () => alternar(!menu.classList.contains("aberto")));
        document.addEventListener("keydown", (e) => {
            if (e.key === "Escape" && menu.classList.contains("aberto")) { alternar(false); botao.focus(); }
        });
        // Fecha ao voltar para a tela grande
        window.matchMedia("(min-width: 768px)").addEventListener("change", (e) => { if (e.matches) alternar(false); });
    }

    if (!animar()) return;

    // ---------- entrada da página ----------
    gsap.from(".topo", { ...padrao, y: -20, opacity: 0 });
    gsap.from(".logo-topo", { duration: 0.6, ease: "back.out(2)", scale: 0.6, opacity: 0, delay: 0.1, clearProps: "opacity,transform" });
    if (!celular()) gsap.from(".menu-topo-nav > li", { ...padrao, y: -6, opacity: 0, duration: 0.25, stagger: 0.03, delay: 0.15 });

    // Conteúdo: cabeçalho, artigo, cartões em cascata (o painel do plugin anima sozinho)
    const conteudo = document.querySelector(".conteudo");
    if (conteudo) {
        const blocos = [...conteudo.children].filter((el) => !el.querySelector(".prh") && !el.classList.contains("prh"));
        gsap.from(blocos, { ...padrao, y: 12, opacity: 0, stagger: 0.06 });
        gsap.from(conteudo.querySelectorAll(".cartao"), { ...padrao, y: 18, scale: 0.97, opacity: 0, duration: 0.4, stagger: 0.05, delay: 0.1 });
        gsap.from(conteudo.querySelectorAll(".logo-entrada"), { duration: 0.7, ease: "back.out(2)", scale: 0.6, opacity: 0, delay: 0.15, clearProps: "opacity,transform" });
    }
})();
