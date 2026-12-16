# Histórico de versões do tema Fang

Versionamento semântico (MAJOR.MINOR.PATCH):
- **PATCH** (1.0.**1**): correção sem mudança visível de comportamento.
- **MINOR** (1.**1**.0): novidade ou mudança visual compatível.
- **MAJOR** (**2**.0.0): mudança que exige refazer menus, modelos de página ou configurações.

A cada versão nova: rode `wordpress/versao-tema.sh X.Y.Z`, escreva aqui o que mudou e anote também no `CHANGELOG.md` da raiz.

## 1.0.0 (2026-12-16)
- Primeira versão do tema, com o visual do painel: logo Fang (方 em degradê), topo fixo em vidro fosco,
  menu sanduíche no celular, cor principal #ff8c00, fontes Changa One (títulos) e Telex (textos).
- Todas as páginas usam a largura padrão do container do Tailwind: 640, 768, 1024, 1280 e 1536 px, com 1rem de margem nas laterais.
- CSS gerado pelo Tailwind 3 (`npm run build`), sem depender de CDN no site.
- Animações com GSAP 3.15.1 (vem junto no tema); desligam sozinhas sem GSAP ou com "reduzir movimento".
- Convive com o plugin Painel de RH: modelo de página "Painel de RH (sem título)" para o shortcode `[painel_rh]`,
  o topo do painel deixa de ficar preso por cima do topo do tema, o logo não aparece duas vezes e o GSAP não carrega em dobro.
- Cores e fontes da marca também no editor de blocos (`theme.json`).
