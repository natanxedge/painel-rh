/**
 * PAINEL DE RH (WordPress)
 * Toda a interface é montada aqui com JavaScript (DOM). O PHP só entrega um <div id="painel-rh">.
 * As chamadas vão para a rota REST do WordPress, que repassa ao Apps Script com a chave.
 *
 * Seções: utilidades → api → animações → componentes → células → telas → início
 */
(function () {
    "use strict";

    const PRH = window.PAINEL_RH;
    const raiz = document.getElementById("painel-rh");
    if (!PRH || !raiz) return;

    const CONFIG = PRH.config;
    // Com um tema compatível (Fang 1.1.0+), as abas vão para o topo do tema e o visual e as animações vêm dele.
    const TEMA = PRH.tema && window.FANG && window.FANG.painel && window.FANG.painel.menu ? window.FANG : null;
    const estado = { menu: [], tela: null, dados: null, editando: null };
    const tela$ = {}; // elementos fixos do painel: nav, main, modal, campos, salvar, aviso

    // =============================================
    // UTILIDADES
    // =============================================

    // el("button", { class: "prh-btn", text: "Ok", onclick: fn }, [filhos])
    function el(tag, attrs = {}, filhos = []) {
        const e = document.createElement(tag);
        for (const [k, v] of Object.entries(attrs)) {
            if (v === undefined || v === null || v === false) continue;
            if (k === "text") e.textContent = v;
            else if (k === "class") e.className = v;
            else if (k.startsWith("on")) e.addEventListener(k.slice(2), v);
            else e.setAttribute(k, v === true ? "" : v);
        }
        [].concat(filhos).forEach(f => f && e.appendChild(typeof f === "string" ? document.createTextNode(f) : f));
        return e;
    }

    // Igual ao el(), para ícones SVG
    function svg(tag, attrs = {}, filhos = []) {
        const e = document.createElementNS("http://www.w3.org/2000/svg", tag);
        for (const [k, v] of Object.entries(attrs)) e.setAttribute(k, v);
        filhos.forEach(f => e.appendChild(f));
        return e;
    }

    const limpar = alvo => { alvo.replaceChildren(); return alvo; };
    const regex = padrao => new RegExp(padrao, "i");
    const somenteDigitos = t => String(t).replace(/\D/g, "");
    const ehEmail = t => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(t).trim());
    // Separa "31 9999-1111 / 31 8888-2222" em itens
    const separarLista = t => String(t).split(/\s*(?:[\/,;|]|\se\s)\s*/).filter(Boolean);
    const nomeTela = t => (CONFIG.telas && CONFIG.telas[t]) || t;

    async function copiarTexto(texto) {
        try {
            await navigator.clipboard.writeText(texto);
        } catch {
            const t = el("textarea", { class: "prh-oculto-copia" });
            t.value = texto;
            document.body.appendChild(t);
            t.select();
            document.execCommand("copy");
            t.remove();
        }
    }

    // =============================================
    // API (rota REST do WordPress)
    // =============================================

    async function api(corpo) {
        let resposta;
        try {
            const r = await fetch(PRH.api, {
                method: "POST",
                credentials: "same-origin",
                headers: { "Content-Type": "application/json", "X-WP-Nonce": PRH.nonce },
                body: JSON.stringify(corpo)
            });
            resposta = await r.json();
        } catch {
            throw new Error("Falha na comunicação com o servidor.");
        }
        if (resposta && resposta.code === "rest_cookie_invalid_nonce") {
            throw new Error("Sua sessão expirou. Recarregue a página.");
        }
        if (resposta && (resposta.code === "rest_forbidden" || resposta.data?.status === 401 || resposta.data?.status === 403)) {
            throw new Error("Seu usuário não tem acesso ao Painel de RH.");
        }
        if (!resposta || resposta.sucesso !== true) {
            throw new Error(resposta?.mensagem || resposta?.message || "Resposta inválida do servidor.");
        }
        return resposta;
    }

    const API = {
        menu: () => api({ acao: "menu" }),
        listar: tela => api({ acao: "listar", tela }),
        salvar: (tela, id, registro) => api({ acao: "salvar", tela, id, registro })
    };

    // =============================================
    // ANIMAÇÕES (GSAP)
    // Se o GSAP não carregar, ou se a pessoa pediu "reduzir movimento" no sistema,
    // tudo aparece na hora, sem animação, e o painel continua funcionando.
    // =============================================

    const ANIM_PROPRIO = (() => {
        const ativo = () => typeof window.gsap !== "undefined" && !window.matchMedia("(prefers-reduced-motion: reduce)").matches;
        const LIMITE_LINHAS = 40; // anima só as primeiras linhas da tabela, para não pesar
        const padrao = { duration: 0.35, ease: "power2.out" };

        // Entrada genérica: sobe um pouco e aparece
        function entrar(alvos, extra = {}) {
            if (!ativo() || !alvos || alvos.length === 0) return;
            gsap.from(alvos, { ...padrao, opacity: 0, y: 12, clearProps: "opacity,transform", ...extra });
        }

        return {
            // Topo ao carregar o painel
            topo(topo) {
                if (!ativo()) return;
                gsap.from(topo, { ...padrao, y: -20, opacity: 0, clearProps: "opacity,transform" });
                gsap.from(topo.querySelector(".prh-logo"), { duration: 0.6, ease: "back.out(2)", scale: 0.6, opacity: 0, delay: 0.1, clearProps: "opacity,transform" });
            },

            // Conteúdo novo na área principal (troca de tela)
            tela(container) {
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

            // Janela de edição
            modalAbrir(fundo, caixa) {
                if (!ativo()) return;
                gsap.fromTo(fundo, { opacity: 0 }, { opacity: 1, duration: 0.2, clearProps: "opacity" });
                gsap.fromTo(caixa, { opacity: 0, y: 24, scale: 0.97 }, { ...padrao, opacity: 1, y: 0, scale: 1, clearProps: "opacity,transform" });
                entrar(caixa.querySelectorAll(".prh-rotulo"), { y: 8, duration: 0.25, stagger: 0.02, delay: 0.1 });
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
                if (!ativo() || !abrir || window.matchMedia("(min-width: 768px)").matches) return;
                gsap.fromTo(menu, { height: 0, opacity: 0 }, { duration: 0.3, ease: "power2.out", height: "auto", opacity: 1, clearProps: "height,opacity" });
                entrar(menu.querySelectorAll(".prh-btn"), { y: -6, duration: 0.2, stagger: 0.03, delay: 0.05 });
            },

            // Aviso flutuante (a centralização usa xPercent para não brigar com o translateX(-50%) do CSS)
            aviso(aviso) {
                if (!ativo()) return;
                gsap.fromTo(aviso, { opacity: 0, y: 20, xPercent: -50, x: 0 }, { duration: 0.3, ease: "back.out(1.7)", opacity: 1, y: 0, clearProps: "opacity,transform" });
            },
            avisoSair(aviso, aoTerminar) {
                if (!ativo()) return aoTerminar();
                gsap.to(aviso, { duration: 0.2, opacity: 0, y: 10, onComplete: () => { gsap.set(aviso, { clearProps: "all" }); aoTerminar(); } });
            }
        };
    })();
    // Com o tema, as animações são as do site (window.FANG.anim); o que o tema não tiver fica com as do plugin.
    const ANIM = TEMA && TEMA.anim ? { ...ANIM_PROPRIO, ...TEMA.anim } : ANIM_PROPRIO;

    // =============================================
    // COMPONENTES
    // =============================================

    const ESTILOS = {
        botao: {
            primario: "prh-btn prh-btn-primario",
            secundario: "prh-btn prh-btn-secundario",
            pequeno: "prh-btn prh-btn-secundario prh-btn-pequeno",
            nav: "prh-btn prh-btn-nav",
            navAtivo: "prh-btn prh-btn-nav prh-ativo"
        },
        badge: {
            neutro: "prh-badge prh-badge-neutro",
            alerta: "prh-badge prh-badge-alerta",
            ok: "prh-badge prh-badge-ok"
        }
    };

    const UI = {
        botao(texto, onclick, variante = "primario", attrs = {}) {
            return el("button", { type: "button", class: ESTILOS.botao[variante], text: texto, onclick, ...attrs });
        },

        badge(texto, tom = "neutro") {
            return el("span", { class: ESTILOS.badge[tom], text: texto });
        },

        campo(attrs = {}) {
            return el("input", { class: "prh-campo", ...attrs });
        },

        cartao(titulo, descricao, onclick) {
            return el("button", { type: "button", class: "prh-cartao", onclick }, [
                el("span", { class: "prh-cartao-titulo", text: titulo }),
                el("span", { class: "prh-cartao-texto", text: descricao || "" })
            ]);
        },

        aviso(msg, erro = false) {
            const a = tela$.aviso;
            a.textContent = msg;
            a.className = "prh-aviso" + (erro ? " prh-aviso-erro" : "");
            ANIM.aviso(a);
            clearTimeout(UI.aviso.t);
            UI.aviso.t = setTimeout(() => ANIM.avisoSair(a, () => { a.className = "prh-aviso prh-escondido"; }), erro ? 7000 : 2500);
        },

        carregando(texto) {
            limpar(tela$.main).appendChild(el("p", { class: "prh-vazio", text: texto }));
        },

        // Menu suspenso preso a um elemento. itens: [{ texto, onclick } | { texto, href }]
        menu: {
            atual: null,
            abrir(ancora, itens, chave) {
                const jaAberto = UI.menu.atual?.dataset.chave === chave;
                UI.menu.fechar();
                if (jaAberto) return;
                const menu = el("div", { class: "prh-menu", role: "menu", "data-chave": chave },
                    itens.map(i => i.href
                        ? el("a", { class: "prh-menu-item", role: "menuitem", href: i.href, text: i.texto, onclick: UI.menu.fechar })
                        : el("button", { type: "button", class: "prh-menu-item", role: "menuitem", text: i.texto,
                            onclick: () => { UI.menu.fechar(); i.onclick(); } })));
                document.body.appendChild(menu);
                UI.menu.atual = menu;
                const r = ancora.getBoundingClientRect();
                const cabeAbaixo = r.bottom + 4 + menu.offsetHeight <= window.innerHeight;
                menu.style.top = (cabeAbaixo ? r.bottom + 4 : r.top - menu.offsetHeight - 4) + "px";
                menu.style.left = Math.max(8, Math.min(r.left, window.innerWidth - menu.offsetWidth - 8)) + "px";
                ANIM.menu(menu);
            },
            fechar() {
                UI.menu.atual?.remove();
                UI.menu.atual = null;
            }
        },

        // Menu sanduíche do topo (celular)
        menuTopo: {
            alternar(abrir = !tela$.menuTopo.classList.contains("prh-aberto")) {
                tela$.menuTopo.classList.toggle("prh-aberto", abrir);
                tela$.btnMenu.setAttribute("aria-expanded", String(abrir));
                tela$.btnMenu.setAttribute("aria-label", abrir ? "Fechar menu" : "Abrir menu");
                ANIM.menuTopo(tela$.menuTopo, abrir);
            },
            fechar() {
                if (TEMA) TEMA.menu.fechar();
                else if (tela$.menuTopo) UI.menuTopo.alternar(false);
            }
        },

        modal: {
            abrir(titulo) {
                tela$.modalTitulo.textContent = titulo;
                tela$.modal.classList.remove("prh-escondido");
                document.documentElement.classList.add("prh-sem-rolagem");
                ANIM.modalAbrir(tela$.modal, tela$.modal.firstChild);
                tela$.campos.querySelector("input:not([readonly]), textarea")?.focus();
            },
            fechar() {
                if (!tela$.modal || tela$.modal.classList.contains("prh-escondido") || UI.modal.fechando) return;
                UI.modal.fechando = true;
                ANIM.modalFechar(tela$.modal, tela$.modal.firstChild, () => {
                    tela$.modal.classList.add("prh-escondido");
                    document.documentElement.classList.remove("prh-sem-rolagem");
                    UI.modal.fechando = false;
                });
            }
        }
    };

    // =============================================
    // CÉLULAS: tipo de cada coluna e como é desenhada
    // =============================================

    function tipoColuna(cabecalho) {
        const tipo = Object.entries(CONFIG.colunas || {}).find(([, padrao]) => regex(padrao).test(cabecalho));
        return tipo ? tipo[0] : "texto";
    }

    function numeroWhats(telefone) {
        const ddi = (CONFIG.whatsapp && CONFIG.whatsapp.ddi) || "55";
        let n = somenteDigitos(telefone).replace(/^0+/, "");
        if (n.length === 10 || n.length === 11) n = ddi + n;
        return new RegExp("^" + ddi + "\\d{10,11}$").test(n) ? n : "";
    }

    function tomStatus(valor) {
        const s = CONFIG.status || {};
        if (s.alerta && regex(s.alerta).test(valor)) return "alerta";
        if (s.ok && regex(s.ok).test(valor)) return "ok";
        return "neutro";
    }

    const CELULAS = {
        texto: v => document.createTextNode(v),

        longo: v => document.createTextNode(v),

        status: v => UI.badge(v, tomStatus(v)),

        telefone: v => el("div", { class: "prh-lista" }, separarLista(v).map(t => {
            const n = numeroWhats(t);
            return n
                ? el("a", { class: "prh-chip-whats", href: "https://wa.me/" + n, target: "_blank", rel: "noopener", title: "Abrir no WhatsApp" },
                    [el("span", { "aria-hidden": "true", text: "🟢" }), t])
                : el("span", { text: t });
        })),

        email: v => {
            const email = v.trim();
            if (!ehEmail(email)) return document.createTextNode(v);
            return el("button", {
                type: "button", class: "prh-link-email", title: "Copiar ou enviar email", "aria-haspopup": "menu",
                onclick: ev => {
                    ev.stopPropagation();
                    UI.menu.abrir(ev.currentTarget, [
                        { texto: "📋 Copiar email", onclick: () => copiarTexto(email).then(() => UI.aviso("Email copiado: " + email)) },
                        { texto: "✉️ Enviar email", href: "mailto:" + email }
                    ], email);
                }
            }, [el("span", { text: email }), el("span", { "aria-hidden": "true", class: "prh-seta", text: "▾" })]);
        }
    };

    function desenharCelula(tipo, valor) {
        if (!valor) return null;
        if (tipo === "texto" && ehEmail(valor)) tipo = "email";
        return (CELULAS[tipo] || CELULAS.texto)(valor);
    }

    // =============================================
    // TELAS: estrutura, início, tabela e formulário
    // =============================================

    // Janela do formulário e aviso flutuante (iguais com ou sem o tema)
    function montarPartesComuns() {
        tela$.main = el("div", { class: "prh-conteudo" });
        tela$.modalTitulo = el("h3", { class: "prh-modal-titulo" });
        tela$.campos = el("div", { class: "prh-modal-campos" });
        tela$.salvar = el("button", { type: "submit", class: ESTILOS.botao.primario, text: "Salvar" });
        tela$.aviso = el("div", { class: "prh-aviso prh-escondido", role: "status", "aria-live": "polite" });

        const form = el("form", { class: "prh-modal-caixa", onsubmit: salvarFormulario }, [
            tela$.modalTitulo,
            tela$.campos,
            el("div", { class: "prh-modal-rodape" }, [
                UI.botao("Cancelar", UI.modal.fechar, "secundario"),
                tela$.salvar
            ])
        ]);
        tela$.modal = el("div", { class: "prh-modal prh-escondido", role: "dialog", "aria-modal": "true",
            onclick: ev => { if (ev.target === tela$.modal) UI.modal.fechar(); } }, form);
    }

    // Com o tema: sem topo próprio; as abas vão para o topo do site, junto do menu e do perfil
    function montarEstruturaTema() {
        montarPartesComuns();
        tela$.nav = TEMA.painel.menu;
        tela$.nav.hidden = false;
        raiz.classList.add("prh-tema");
        limpar(raiz).append(tela$.main, tela$.modal, tela$.aviso);
    }

    function montarEstrutura() {
        if (TEMA) return montarEstruturaTema();
        tela$.nav = el("nav", { class: "prh-nav", "aria-label": "Telas do Painel de RH" });
        // Menu do topo: em linha no computador; no celular vira menu sanduíche
        tela$.menuTopo = el("div", { id: "prh-menu-topo", class: "prh-menu-topo" }, [
            tela$.nav,
            PRH.ajustes ? el("a", { class: "prh-btn prh-btn-nav prh-ajustes", href: PRH.ajustes, text: "⚙ Configurações" }) : null
        ]);
        tela$.btnMenu = el("button", { type: "button", class: "prh-btn-sanduiche", "aria-label": "Abrir menu",
            "aria-expanded": "false", "aria-controls": "prh-menu-topo", onclick: () => UI.menuTopo.alternar() });
        tela$.btnMenu.appendChild(svg("svg", { viewBox: "0 0 24 24", width: 24, height: 24, fill: "none", stroke: "currentColor",
            "stroke-width": 2, "stroke-linecap": "round", "aria-hidden": "true" }, [
            svg("path", { class: "prh-icone-abrir", d: "M4 7h16M4 12h16M4 17h16" }),
            svg("path", { class: "prh-icone-fechar", d: "M6 6l12 12M18 6L6 18" })
        ]));
        montarPartesComuns();

        const topo = el("header", { class: "prh-topo" }, [
            el("button", { type: "button", class: "prh-marca", title: "Ir para o início",
                onclick: () => { if (estado.menu.length) telaInicio(); } }, [
                el("span", { class: "prh-logo", role: "img", "aria-label": "Fang" }, [
                    el("span", { class: "prh-logo-simbolo", "aria-hidden": "true", text: "方" }),
                    el("span", { class: "prh-logo-nome", "aria-hidden": "true", text: "Fang" })
                ])
            ]),
            tela$.btnMenu,
            tela$.menuTopo
        ]);

        limpar(raiz).append(topo, tela$.main, tela$.modal, tela$.aviso);
        ANIM.topo(topo);
        if (PRH.noAdmin) raiz.classList.add("prh-no-admin");
    }

    // Abas no topo do tema: itens de lista com o mesmo estilo do menu do site
    function desenharNavTema() {
        const n = limpar(tela$.nav);
        const primeira = !desenharNavTema.feito;
        const item = (texto, ativo, acao, href) => el("li", { class: "menu-item" + (ativo ? " current-menu-item" : "") },
            el("a", { href: href || "#", text: texto, "aria-current": ativo ? "page" : null,
                onclick: acao ? ev => { ev.preventDefault(); TEMA.menu.fechar(); acao(); } : null }));
        n.appendChild(item("Início do RH", estado.tela === null, () => { if (estado.menu.length) telaInicio(); }));
        Object.keys(CONFIG.telas || {}).forEach(t => n.appendChild(item(nomeTela(t), estado.tela === t, () => abrir(t))));
        if (PRH.ajustes) n.appendChild(item("⚙ Configurações", false, null, PRH.ajustes));
        if (primeira && ANIM.itensMenu) ANIM.itensMenu(n.children);
        desenharNavTema.feito = true;
    }

    function desenharNav() {
        UI.menuTopo.fechar();
        if (TEMA) return desenharNavTema();
        const n = limpar(tela$.nav);
        Object.keys(CONFIG.telas || {}).forEach(t =>
            n.appendChild(UI.botao(nomeTela(t), () => abrir(t), estado.tela === t ? "navAtivo" : "nav",
                { "aria-current": estado.tela === t ? "page" : null })));
    }

    function telaInicio() {
        estado.tela = null;
        desenharNav();
        const itens = [...estado.menu];
        const extra = CONFIG.cartaoExtra;
        if (extra && !itens.some(i => i.tela === extra.tela)) itens.push(extra);
        if (!itens.length) {
            limpar(tela$.main).appendChild(el("p", { class: "prh-vazio", text: "Escolha uma tela no menu acima." }));
            return;
        }
        const grade = el("div", { class: "prh-cartoes" },
            itens.map(it => UI.cartao(it.titulo, it.descricao, () => abrir(it.tela))));
        limpar(tela$.main).appendChild(grade);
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
            UI.carregando("Não foi possível carregar: " + e.message);
        }
    }

    // ---------- tabela ----------
    function telaTabela(filtro) {
        const d = estado.dados;
        const tipos = d.headers.map(tipoColuna);
        const busca = UI.campo({ type: "search", placeholder: "Buscar…", class: "prh-campo prh-busca", "aria-label": "Buscar" });
        busca.value = filtro;
        const contador = el("p", { class: "prh-contador" });
        const tbody = el("tbody");

        const thead = el("thead", {}, el("tr", {}, [el("th", { class: "prh-col-acoes" })]
            .concat(d.headers.map(h => el("th", { text: h })))));

        limpar(tela$.main).append(
            el("div", { class: "prh-barra" }, [
                el("h2", { class: "prh-titulo", text: nomeTela(estado.tela) }),
                busca,
                UI.botao("+ Novo", () => formulario(null))
            ]),
            contador,
            el("div", { class: "prh-tabela-caixa" }, el("table", { class: "prh-tabela" }, [thead, tbody]))
        );

        function linhaTabela(r) {
            return el("tr", {}, [el("td", { class: "prh-col-acoes" }, UI.botao("Editar", () => formulario(r), "pequeno"))]
                .concat(r.values.map((v, j) => el("td", { title: v, class: tipos[j] === "telefone" ? "" : "prh-truncar" },
                    desenharCelula(tipos[j], v)))));
        }

        function preencher(f) {
            const q = f.trim().toLowerCase();
            const linhas = d.rows.filter(r => !q || r.values.join(" ").toLowerCase().includes(q));
            contador.textContent = linhas.length + (linhas.length === 1 ? " registro" : " registros") +
                (q ? " encontrados de " + d.rows.length : "");
            limpar(tbody);
            if (!linhas.length) {
                tbody.appendChild(el("tr", {}, el("td", { colspan: d.headers.length + 1, class: "prh-vazio", text: "Nenhum registro." })));
                return;
            }
            linhas.forEach(r => tbody.appendChild(linhaTabela(r)));
            ANIM.linhas(tbody);
        }

        busca.addEventListener("input", () => preencher(busca.value));
        preencher(filtro);
        ANIM.tela(tela$.main);
    }

    // ---------- formulário ----------
    const rotulo = (texto, campo, largo) => el("label", { class: "prh-rotulo" + (largo ? " prh-largo" : "") }, [texto, campo]);

    function campoFormulario(d, h, j, reg) {
        const fixo = j === 0 || d.formulaCols.includes(j);
        const valor = reg ? reg.values[j] : "";
        const longo = tipoColuna(h) === "longo";
        let campo;

        if (longo && !fixo) {
            campo = el("textarea", { rows: 3, "data-h": h, class: "prh-campo" });
            campo.value = valor;
        } else if (fixo) {
            campo = UI.campo({ "data-h": h, class: "prh-campo prh-campo-fixo" });
            campo.readOnly = true;
            campo.value = reg ? valor : (j === 0 ? "(automático)" : "(calculado)");
        } else {
            campo = UI.campo({ "data-h": h });
            campo.value = valor;
            // Sugestões com valores já usados na coluna (status, cargo, área…)
            const lista = [...new Set(d.rows.map(r => r.values[j]).filter(Boolean))].sort();
            if (lista.length && lista.length <= (CONFIG.limiteSugestoes || 25)) {
                const idLista = "prh-dl" + j;
                campo.setAttribute("list", idLista);
                return [el("datalist", { id: idLista }, lista.map(v => el("option", { value: v }))), rotulo(h, campo, longo)];
            }
        }
        return [rotulo(h, campo, longo)];
    }

    function formulario(reg) {
        const d = estado.dados;
        estado.editando = reg ? reg.values[0] : null;
        const c = limpar(tela$.campos);
        d.headers.forEach((h, j) => campoFormulario(d, h, j, reg).forEach(n => c.appendChild(n)));
        UI.modal.abrir(reg ? "Editar " + reg.values[0] : "Novo registro em " + nomeTela(estado.tela));
    }

    async function salvarFormulario(ev) {
        ev.preventDefault();
        const registro = {};
        tela$.campos.querySelectorAll("[data-h]").forEach(i => { if (!i.readOnly) registro[i.dataset.h] = i.value; });
        const btn = tela$.salvar;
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

    // =============================================
    // INÍCIO
    // =============================================

    async function iniciar() {
        montarEstrutura();
        UI.carregando("Carregando…");
        try {
            const r = await API.menu();
            estado.menu = r.items || [];
            telaInicio();
        } catch (e) {
            desenharNav();
            limpar(tela$.main).appendChild(el("div", { class: "prh-erro" }, [
                el("strong", { text: "Não foi possível abrir o painel." }),
                el("p", { text: e.message }),
                PRH.ajustes ? el("a", { href: PRH.ajustes, text: "Abrir Configurações > Painel de RH" }) : null
            ]));
        }
    }

    document.addEventListener("click", ev => { if (!ev.target.closest(".prh-menu")) UI.menu.fechar(); });
    document.addEventListener("keydown", ev => { if (ev.key === "Escape") { UI.menu.fechar(); UI.modal.fechar(); UI.menuTopo.fechar(); } });
    document.addEventListener("scroll", UI.menu.fechar, true);

    iniciar();
})();
