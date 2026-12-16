// =============================================
// TEMA FANG: menu sanduíche, perfil e animações (GSAP)
// Se o GSAP não carregar, ou se a pessoa pediu "reduzir movimento" no sistema,
// tudo aparece na hora, sem animação.
//
// window.FANG é usado pelo plugin Painel de RH (1.2.0+) para pôr as abas dele no topo do tema
// (FANG.painel.menu) e usar as mesmas animações do site (FANG.anim).
// =============================================
(() => {
    const animar = () => typeof window.gsap !== "undefined" && !window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    // Menu em linha a partir de 768px; com as abas do Painel de RH no topo, só a partir de 1280px (veja tema.css)
    const mqMd = window.matchMedia("(min-width: 768px)");
    const mqXl = window.matchMedia("(min-width: 1280px)");
    const temAbasPainel = () => !!document.querySelector("#fang-menu-painel:not([hidden])");
    const telaGrande = { get matches() { return temAbasPainel() ? mqXl.matches : mqMd.matches; } };
    const padrao = { duration: 0.35, ease: "power2.out" };
    const LIMITE_LINHAS = 40; // anima só as primeiras linhas de tabelas grandes

    // ---------- animações (as mesmas no site e no painel) ----------
    function entrar(alvos, extra = {}) {
        if (!animar() || !alvos || alvos.length === 0) return;
        gsap.from(alvos, { ...padrao, opacity: 0, y: 12, clearProps: "opacity,transform", ...extra });
    }

    const anim = {
        entrar,
        // Conteúdo novo numa área (troca de tela)
        tela(container) { entrar(container.children, { stagger: 0.06 }); },
        // Cartões em cascata
        cartoes(lista) { entrar(lista, { stagger: 0.05, y: 18, scale: 0.97, duration: 0.4 }); },
        // Linhas de tabela
        linhas(tbody) { entrar([...tbody.rows].slice(0, LIMITE_LINHAS), { y: 6, duration: 0.25, stagger: 0.015 }); },
        // Itens de menu do topo
        itensMenu(itens) { entrar(itens, { y: -6, duration: 0.25, stagger: 0.03 }); },
        // Janela (modal)
        modalAbrir(fundo, caixa) {
            if (!animar()) return;
            gsap.fromTo(fundo, { opacity: 0 }, { opacity: 1, duration: 0.2, clearProps: "opacity" });
            gsap.fromTo(caixa, { opacity: 0, y: 24, scale: 0.97 }, { ...padrao, opacity: 1, y: 0, scale: 1, clearProps: "opacity,transform" });
            entrar(caixa.querySelectorAll("label"), { y: 8, duration: 0.25, stagger: 0.02, delay: 0.1 });
        },
        modalFechar(fundo, caixa, aoTerminar) {
            if (!animar()) return aoTerminar();
            gsap.to(caixa, { duration: 0.18, ease: "power1.in", opacity: 0, y: 16, scale: 0.98 });
            gsap.to(fundo, { duration: 0.2, opacity: 0, onComplete: () => { gsap.set([fundo, caixa], { clearProps: "all" }); aoTerminar(); } });
        },
        // Menu suspenso
        menu(menu) {
            if (!animar()) return;
            gsap.from(menu, { duration: 0.18, ease: "power2.out", opacity: 0, y: -6, scale: 0.96, transformOrigin: "top left", clearProps: "opacity,transform" });
        },
        // Aviso flutuante (centralizado com xPercent para não brigar com o translate do CSS)
        aviso(aviso) {
            if (!animar()) return;
            gsap.fromTo(aviso, { opacity: 0, y: 20, xPercent: -50, x: 0 }, { duration: 0.3, ease: "back.out(1.7)", opacity: 1, y: 0, clearProps: "opacity,transform" });
        },
        avisoSair(aviso, aoTerminar) {
            if (!animar()) return aoTerminar();
            gsap.to(aviso, { duration: 0.2, opacity: 0, y: 10, onComplete: () => { gsap.set(aviso, { clearProps: "all" }); aoTerminar(); } });
        }
    };

    // ---------- menu sanduíche ----------
    const botao = document.getElementById("btnMenu");
    const menu = document.getElementById("menuTopo");
    const itensTopo = () => menu ? menu.querySelectorAll(".menu-topo-nav > li, .perfil, .perfil-entrar") : [];

    function alternarMenu(abrir) {
        if (!botao || !menu) return;
        menu.classList.toggle("aberto", abrir);
        botao.setAttribute("aria-expanded", String(abrir));
        botao.setAttribute("aria-label", abrir ? "Fechar menu" : "Abrir menu");
        if (abrir && animar() && !telaGrande.matches) {
            gsap.fromTo(menu, { height: 0, opacity: 0 }, { duration: 0.3, ease: "power2.out", height: "auto", opacity: 1, clearProps: "height,opacity" });
            entrar(itensTopo(), { y: -6, duration: 0.2, stagger: 0.03, delay: 0.05 });
        }
    }
    if (botao && menu) {
        botao.addEventListener("click", () => alternarMenu(!menu.classList.contains("aberto")));
        [mqMd, mqXl].forEach((mq) => mq.addEventListener("change", () => { if (telaGrande.matches) alternarMenu(false); }));
    }

    // ---------- perfil (menu suspenso no computador) ----------
    const btnPerfil = document.getElementById("btnPerfil");
    const menuPerfil = document.getElementById("menuPerfil");
    function alternarPerfil(abrir) {
        if (!btnPerfil || !menuPerfil) return;
        menuPerfil.classList.toggle("aberto", abrir);
        btnPerfil.setAttribute("aria-expanded", String(abrir));
        if (abrir && telaGrande.matches) anim.menu(menuPerfil);
    }
    if (btnPerfil && menuPerfil) {
        btnPerfil.addEventListener("click", (e) => { e.stopPropagation(); alternarPerfil(!menuPerfil.classList.contains("aberto")); });
        document.addEventListener("click", (e) => { if (!e.target.closest(".perfil")) alternarPerfil(false); });
    }

    document.addEventListener("keydown", (e) => {
        if (e.key !== "Escape") return;
        if (menuPerfil && menuPerfil.classList.contains("aberto")) { alternarPerfil(false); btnPerfil.focus(); }
        if (menu && menu.classList.contains("aberto")) { alternarMenu(false); botao.focus(); }
    });

    // ---------- API para o plugin Painel de RH ----------
    window.FANG = {
        anim,
        menu: { fechar: () => { alternarMenu(false); alternarPerfil(false); } },
        painel: { menu: document.getElementById("fang-menu-painel") }
    };

    if (!animar()) return;

    // ---------- entrada da página ----------
    gsap.from(".topo", { ...padrao, y: -20, opacity: 0, clearProps: "opacity,transform" });
    gsap.from(".logo-topo", { duration: 0.6, ease: "back.out(2)", scale: 0.6, opacity: 0, delay: 0.1, clearProps: "opacity,transform" });
    if (telaGrande.matches) entrar(itensTopo(), { y: -6, duration: 0.25, stagger: 0.03, delay: 0.15 });

    // Conteúdo: cabeçalho, artigo, cartões em cascata (o painel do plugin anima sozinho)
    const conteudo = document.querySelector(".conteudo");
    if (conteudo) {
        entrar([...conteudo.children].filter((el) => !el.querySelector(".prh") && !el.classList.contains("prh")), { stagger: 0.06 });
        entrar(conteudo.querySelectorAll(".cartao:not(.prh-cartao)"), { y: 18, scale: 0.97, duration: 0.4, stagger: 0.05, delay: 0.1 });
        gsap.from(conteudo.querySelectorAll(".logo-entrada"), { duration: 0.7, ease: "back.out(2)", scale: 0.6, opacity: 0, delay: 0.15, clearProps: "opacity,transform" });
    }
})();
