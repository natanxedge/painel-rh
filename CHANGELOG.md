# Histórico de mudanças

Uma linha por mudança, da mais recente para a mais antiga.
Marque com **[API]** quando a mudança exigir colar o `Code.gs` novo e publicar uma nova versão no Apps Script.

## 2026-12-16
- Plugin WordPress **1.1.0** (`wordpress/painel-rh`): mesmo visual do site (logo Fang, topo em vidro, cor #ff8c00, fontes Changa One e Telex, menu sanduíche, animações GSAP) e versionamento do plugin com `wordpress/versao.sh` e `wordpress/painel-rh/CHANGELOG.md`.
- Plugin WordPress **1.0.0** (`wordpress/painel-rh`): painel no WP Admin e no shortcode `[painel_rh]`, URL do Apps Script e chave configuradas em Configurações > Painel de RH, chave guardada só no servidor e acesso por perfil de usuário. O Apps Script não muda.
- Animações com GSAP (`js/animacoes.js`): entrada das telas, cartões e linhas em cascata, janela de edição, menus, avisos e tela de entrada. Respeitam "reduzir movimento" do sistema.
- Menu sanduíche no celular: abas e botão Sair ficam num menu que abre pelo ícone ☰ no topo.
- Removido o texto "Painel de RH" ao lado do logo no topo.
- Fontes: Changa One como principal (títulos, botões, abas e cabeçalho da tabela) e Telex como secundária (textos e tabela); classes `font-titulo`/`fonte-titulo` e `font-texto`/`fonte-texto`.
- Cor principal passa a ser só o laranja #ff8c00 (sem degradê) em botões, abas, tabela e realces; o degradê fica apenas no símbolo 方 do logo.
- Cor principal passa a ser o degradê Fang (#ff0000 → #ff8c00): cores `fang-*` no Tailwind e classes `bg-fang`, `texto-fang` e `borda-fang`.
- Barra do topo transparente com efeito de vidro fosco (desfoque), fixa ao rolar a página.
- Logo Fang (方 Fang) no topo do painel, na tela de entrada e como ícone da aba.
- Código reorganizado em módulos reaproveitáveis (`util`, `api`, `ui`, `celulas`, `telas`, `app`), configuração em `js/config.json` e visual Tailwind em classes nomeadas no `index.html`.
- Tabelas com layout mais definido (cabeçalho azul, linhas alternadas, contador de registros); telefones viram links de WhatsApp (wa.me) e emails abrem menu com Copiar email ou Enviar email.
- Fluxo de trabalho: mudanças passam a ser feitas por pull request; criado este CHANGELOG.
- Configurada a URL da API do Apps Script em `js/config.js`.
- **[API]** Primeira versão: página Tailwind no GitHub Pages + API no Apps Script com chave de acesso. Telas Colaboradores, Desligamentos, Experiências, Provas e Resultados com busca, edição, inclusão e ID automático.
