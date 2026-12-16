# Histórico de mudanças

Uma linha por mudança, da mais recente para a mais antiga.
Marque com **[API]** quando a mudança exigir colar o `Code.gs` novo e publicar uma nova versão no Apps Script.

## 2026-12-16
- Plugin WordPress em `wordpress/painel-rh`: painel no WP Admin e no shortcode `[painel_rh]`, URL do Apps Script e chave configuradas em Configurações > Painel de RH, chave guardada só no servidor e acesso por perfil de usuário. O Apps Script não muda. Inclui o logo Fang, o topo em vidro fosco e o degradê Fang como cor principal (classes `prh-bg-fang`, `prh-texto-fang` e `prh-borda-fang`).
- Cor principal passa a ser o degradê Fang (#ff0000 → #ff8c00): cores `fang-*` no Tailwind e classes `bg-fang`, `texto-fang` e `borda-fang`.
- Barra do topo transparente com efeito de vidro fosco (desfoque), fixa ao rolar a página.
- Logo Fang (方 Fang) no topo do painel, na tela de entrada e como ícone da aba.
- Código reorganizado em módulos reaproveitáveis (`util`, `api`, `ui`, `celulas`, `telas`, `app`), configuração em `js/config.json` e visual Tailwind em classes nomeadas no `index.html`.
- Tabelas com layout mais definido (cabeçalho azul, linhas alternadas, contador de registros); telefones viram links de WhatsApp (wa.me) e emails abrem menu com Copiar email ou Enviar email.
- Fluxo de trabalho: mudanças passam a ser feitas por pull request; criado este CHANGELOG.
- Configurada a URL da API do Apps Script em `js/config.js`.
- **[API]** Primeira versão: página Tailwind no GitHub Pages + API no Apps Script com chave de acesso. Telas Colaboradores, Desligamentos, Experiências, Provas e Resultados com busca, edição, inclusão e ID automático.
