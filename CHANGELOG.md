# Histórico de mudanças

Versões no formato [SemVer](https://semver.org/lang/pt-BR/) `MAIOR.MENOR.CORREÇÃO`, da mais recente para a mais antiga.

- **MAIOR**: muda o jeito de usar ou quebra algo que existia (ex.: API nova que exige republicar e reconfigurar).
- **MENOR**: funcionalidade ou mudança visual nova.
- **CORREÇÃO**: ajuste pequeno ou correção de bug.

Marque com **[API]** quando a mudança exigir colar o `Code.gs` novo e publicar uma nova versão no Apps Script.
Cada versão tem uma tag `vX.Y.Z` e uma release no GitHub, criadas sozinhas pelo workflow `.github/workflows/releases.yml` depois do merge. A versão atual também fica em `js/config.json` (`versao`) e aparece no rodapé do painel.

## Plugin WordPress
O plugin (`wordpress/painel-rh`) tem versões próprias, registradas em `wordpress/painel-rh/CHANGELOG.md` e geradas com `wordpress/versao.sh`. Resumo:
- Plugin WordPress **1.5.0** (`wordpress/painel-rh`): login e troca de senha dentro do site (tema Fang 1.6.0+ ou página com `[painel_rh_inicio]`), em vez da tela do WordPress.
- Plugin WordPress **1.4.0** (`wordpress/painel-rh`): cria sozinho a página inicial estática "Início" e traz o shortcode `[painel_rh_inicio]` (login ou conteúdo por perfil), que funciona com qualquer tema.
- Plugin WordPress **1.3.0** (`wordpress/painel-rh`): perfis Funcionário e Analista de RH, criação dos usuários dos funcionários pela planilha (Usuários > Criar pela planilha), troca de senha obrigatória no primeiro acesso e estrutura de "Minhas provas". O Apps Script não muda.
- Plugin WordPress **1.2.0** (`wordpress/painel-rh`): integração com o tema Fang. No site, as abas do painel vão para o topo do tema, junto do menu e do perfil, e o painel usa o visual, as fontes e as animações do tema. No WP Admin e com outros temas, nada muda.
- Plugin WordPress **1.1.0** (`wordpress/painel-rh`): mesmo visual do site (logo Fang, topo em vidro, cor #ff8c00, fontes Changa One e Telex, menu sanduíche, animações GSAP) e versionamento do plugin com `wordpress/versao.sh` e `wordpress/painel-rh/CHANGELOG.md`. (#4)
- Plugin WordPress **1.0.0** (`wordpress/painel-rh`): painel no WP Admin e no shortcode `[painel_rh]`, URL do Apps Script e chave configuradas em Configurações > Painel de RH, chave guardada só no servidor e acesso por perfil de usuário. O Apps Script não muda. (#4)

## Tema WordPress
O tema Fang (`wordpress/fang`) tem versões próprias, registradas em `wordpress/fang/CHANGELOG.md` e geradas com `wordpress/versao-tema.sh`. Resumo:
- Tema WordPress **1.7.0** (`wordpress/fang`): sem a barra do WordPress no site para todos e menu do usuário sem "Meu perfil" e "Painel do WordPress".
- Tema WordPress **1.6.0** (`wordpress/fang`): login e troca de senha dentro do tema, na página inicial; `wp-login.php` leva ao cartão de login.
- Tema WordPress **1.5.0** (`wordpress/fang`): configura sozinho a página inicial estática ao ativar ou atualizar.
- Tema WordPress **1.4.0** (`wordpress/fang`): página inicial estática com conteúdo por perfil: cartão de login para quem não entrou, Painel de RH para Administrador e Analista de RH e Minhas provas para o Funcionário.
- Tema WordPress **1.3.0** (`wordpress/fang`): cartão de login na página inicial, boas-vindas com atalhos para quem já entrou e "Minhas provas" do funcionário na página inicial.
- Tema WordPress **1.2.0** (`wordpress/fang`): abas do Painel de RH na mesma linha e à esquerda do menu principal, como parte dele; menu sanduíche até 1279px quando as abas aparecem.
- Tema WordPress **1.1.0** (`wordpress/fang`): integração com o plugin 1.2.0 (abas do painel no topo do tema, perfil do usuário no topo, painel com o visual e as animações do tema).
- Tema WordPress **1.0.0** (`wordpress/fang`): visual do painel em todo o site (logo Fang, topo em vidro fixo, menu sanduíche, cor #ff8c00, fontes Changa One e Telex, animações GSAP) e todas as páginas com as larguras padrão do container do Tailwind (640, 768, 1024, 1280 e 1536 px). Convive com o plugin e tem um modelo de página para o `[painel_rh]`.

## [1.10.0] - 2026-12-16
- Versionamento: CHANGELOG organizado por versão, campo `versao` em `js/config.json`, versão exibida no rodapé do painel e workflow que cria tags e releases sozinho a partir do CHANGELOG. (#13)

## [1.9.0] - 2026-12-16
- Animações com GSAP (`js/animacoes.js`): entrada das telas, cartões e linhas em cascata, janela de edição, menus, avisos e tela de entrada. Respeitam "reduzir movimento" do sistema. (#12)

## [1.8.0] - 2026-12-16
- Menu sanduíche no celular: abas e botão Sair ficam num menu que abre pelo ícone ☰ no topo. (#11)

## [1.7.1] - 2026-12-16
- Removido o texto "Painel de RH" ao lado do logo no topo. (#10)

## [1.7.0] - 2026-12-16
- Fontes: Changa One como principal (títulos, botões, abas e cabeçalho da tabela) e Telex como secundária (textos e tabela); classes `font-titulo`/`fonte-titulo` e `font-texto`/`fonte-texto`. (#9)

## [1.6.0] - 2026-12-16
- Cor principal passa a ser só o laranja #ff8c00 (sem degradê) em botões, abas, tabela e realces; o degradê fica apenas no símbolo 方 do logo. (#8)

## [1.5.0] - 2026-12-16
- Cor principal passa a ser o degradê Fang (#ff0000 → #ff8c00): cores `fang-*` no Tailwind e classes `bg-fang`, `texto-fang` e `borda-fang`. (#7)

## [1.4.0] - 2026-12-16
- Barra do topo transparente com efeito de vidro fosco (desfoque), fixa ao rolar a página. (#6)

## [1.3.0] - 2026-12-16
- Logo Fang (方 Fang) no topo do painel, na tela de entrada e como ícone da aba. (#5)

## [1.2.0] - 2026-12-16
- Código reorganizado em módulos reaproveitáveis (`util`, `api`, `ui`, `celulas`, `telas`, `app`), configuração em `js/config.json` e visual Tailwind em classes nomeadas no `index.html`. (#3)

## [1.1.0] - 2026-12-16
- Tabelas com layout mais definido (cabeçalho azul, linhas alternadas, contador de registros); telefones viram links de WhatsApp (wa.me) e emails abrem menu com Copiar email ou Enviar email. (#2)

## [1.0.0] - 2026-12-16
- Fluxo de trabalho: mudanças passam a ser feitas por pull request; criado este CHANGELOG. (#1)
- Configurada a URL da API do Apps Script em `js/config.js`.
- **[API]** Primeira versão: página Tailwind no GitHub Pages + API no Apps Script com chave de acesso. Telas Colaboradores, Desligamentos, Experiências, Provas e Resultados com busca, edição, inclusão e ID automático.
