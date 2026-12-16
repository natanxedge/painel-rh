# Histórico de versões do plugin

Versionamento semântico (MAJOR.MINOR.PATCH):
- **PATCH** (1.1.**1**): correção sem mudança visível de comportamento.
- **MINOR** (1.**2**.0): novidade ou mudança visual compatível (as configurações salvas continuam valendo).
- **MAJOR** (**2**.0.0): mudança que exige refazer configurações ou atualizar o Apps Script.

A cada versão nova: rode `wordpress/versao.sh X.Y.Z`, escreva aqui o que mudou e anote também no `CHANGELOG.md` da raiz.

## 1.1.0 (2026-12-16)
- Visual igual ao do site principal: logo Fang no topo (sem o texto ao lado), topo em vidro fosco fixo ao rolar,
  cor principal #ff8c00 (classes `prh-bg-fang`, `prh-texto-fang`, `prh-borda-fang`) e fontes Changa One (principal) e Telex (secundária).
- Menu sanduíche no celular (abas e Configurações atrás do ícone ☰).
- Animações com GSAP 3.15.1, que vem junto no plugin; desligam sozinhas sem GSAP ou com "reduzir movimento".

## 1.0.0 (2026-12-16)
- Primeira versão: painel no menu **Painel de RH** do WP Admin e no shortcode `[painel_rh]`.
- Tela **Configurações > Painel de RH**: URL do Apps Script, chave de acesso, perfis com acesso, teste de conexão e telas/colunas em JSON.
- Chave guardada só no servidor; rota REST `painel-rh/v1/api` repassa ao Apps Script.
