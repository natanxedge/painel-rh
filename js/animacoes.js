// =============================================
// ANIMAÇÕES (GSAP)
// Todas as animações do painel passam por aqui.
// Se o GSAP não carregar, ou se a pessoa pediu "reduzir movimento" no sistema,
// tudo aparece na hora, sem animação, e o painel continua funcionando.
// =============================================

const ANIM = (() => {
    const ativo = () => typeof gsap !== "undefined" && !window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    const LIMITE_LINHAS = 40; // anima só as primeiras linhas da tabela, para não pesar
    const padrao = { duration: 0.35, ease: "power2.out" };

    // Entrada genérica: sobe um pouco e aparece
    function entrar(alvos, extra = {}) {
        if (!ativo() || !alvos || (alvos.length === 0)) return;
        gsap.from(alvos, { ...padrao, opacity: 0, y: 12, clearProps: "opacity,transform", ...extra });
    }

    return {
        // Topo ao carregar a página
        topo() {
            if (!ativo()) return;
            gsap.from(".topo", { ...padrao, y: -20, opacity: 0, clearProps: "opacity,transform" });
            gsap.from(".logo-topo", { duration: 0.6, ease: "back.out(2)", scale: 0.6, opacity: 0, delay: 0.1, clearProps: "opacity,transform" });
        },

        // Conteúdo novo na área principal (troca de tela)
        tela(container = $("main")) {
            entrar(container.children, { stagger: 0.06 });
        },

        // Cartões da tela inicial entrando em cascata
        cartoes(lista) {
            entrar(lista, { stagger: 0.05, y: 18, scale: 0.97, duration: 0.4 });
        },

        // Linhas da tabela (ao abrir e ao filtrar)
        linhas(tbody) {
            entrar([...tbody.rows].slice(0, LIMITE_LINHAS), { y: 6, duration: 0.25, stagger: 0.015 });
        },

        // Abas do topo
        nav(botoes) {
            entrar(botoes, { y: -6, duration: 0.25, stagger: 0.03 });
        },

        // Janela de edição
        modalAbrir(fundo, caixa) {
            if (!ativo()) return;
            gsap.fromTo(fundo, { opacity: 0 }, { opacity: 1, duration: 0.2, clearProps: "opacity" });
            gsap.fromTo(caixa, { opacity: 0, y: 24, scale: 0.97 }, { ...padrao, opacity: 1, y: 0, scale: 1, clearProps: "opacity,transform" });
            entrar(caixa.querySelectorAll("#campos label"), { y: 8, duration: 0.25, stagger: 0.02, delay: 0.1 });
        },
        modalFechar(fundo, caixa, aoTerminar) {
            if (!ativo()) return aoTerminar();
            gsap.to(caixa, { duration: 0.18, ease: "power1.in", opacity: 0, y: 16, scale: 0.98 });
            gsap.to(fundo, { duration: 0.2, opacity: 0, onComplete: () => { gsap.set([fundo, caixa], { clearProps: "all" }); aoTerminar(); } });
        },

        // Menu suspenso (ex.: copiar/enviar email)
        menu(menu) {
            if (!ativo()) return;
            gsap.from(menu, { duration: 0.18, ease: "power2.out", opacity: 0, y: -6, scale: 0.96, transformOrigin: "top left", clearProps: "opacity,transform" });
        },

        // Menu sanduíche do topo (celular)
        menuTopo(menu, abrir) {
            if (!ativo() || window.matchMedia("(min-width: 768px)").matches) return;
            if (abrir) {
                gsap.fromTo(menu, { height: 0, opacity: 0 }, { duration: 0.3, ease: "power2.out", height: "auto", opacity: 1, clearProps: "height,opacity" });
                entrar(menu.querySelectorAll(".btn"), { y: -6, duration: 0.2, stagger: 0.03, delay: 0.05 });
            }
        },

        // Aviso flutuante
        aviso(aviso) {
            if (!ativo()) return;
            gsap.fromTo(aviso, { opacity: 0, y: 20 }, { duration: 0.3, ease: "back.out(1.7)", opacity: 1, y: 0, clearProps: "opacity,transform" });
        },
        avisoSair(aviso, aoTerminar) {
            if (!ativo()) return aoTerminar();
            gsap.to(aviso, { duration: 0.2, opacity: 0, y: 10, onComplete: () => { gsap.set(aviso, { clearProps: "all" }); aoTerminar(); } });
        },

        // Tela de entrada (balança o formulário quando a chave está errada)
        entrada(form, comErro) {
            if (!ativo()) return;
            gsap.from(form, { ...padrao, duration: 0.45, opacity: 0, y: 20, scale: 0.98, clearProps: "opacity,transform" });
            if (comErro) gsap.fromTo(form, { x: 0 }, { x: 8, duration: 0.06, repeat: 5, yoyo: true, delay: 0.45, ease: "power1.inOut", clearProps: "transform" });
        }
    };
})();
