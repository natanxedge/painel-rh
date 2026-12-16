# Histórico de versões do tema Fang

Versionamento semântico (MAJOR.MINOR.PATCH):
- **PATCH** (1.0.**1**): correção sem mudança visível de comportamento.
- **MINOR** (1.**1**.0): novidade ou mudança visual compatível.
- **MAJOR** (**2**.0.0): mudança que exige refazer menus, modelos de página ou configurações.

A cada versão nova: rode `wordpress/versao-tema.sh X.Y.Z`, escreva aqui o que mudou e anote também no `CHANGELOG.md` da raiz.

## 1.7.0 (2026-12-16)
- Sem a barra preta do WordPress no site, para todos os usuários (inclusive administradores). O WP Admin continua em `/wp-admin`.
- Menu do usuário no topo sem "Meu perfil" e "Painel do WordPress": ficam Painel de RH (quem tem acesso), Trocar senha e Sair.

## 1.6.0 (2026-12-16)
- **Login dentro do tema**: a tela `wp-login.php` e os links de login (Entrar, acesso ao WP Admin sem login) levam ao cartão de login
  da página inicial, com topo, visual e rodapé do tema; depois de entrar, a pessoa vai para onde queria ir.
- **Troca de senha dentro do tema** (primeiro acesso e "Trocar senha"), na página inicial, com o plugin Painel de RH 1.5.0+.

## 1.5.0 (2026-12-16)
- O tema configura a página inicial sozinho: ao ativar ou atualizar, se o site ainda mostra posts, cria a página "Início" e a
  escolhe como página inicial estática. Com o plugin Painel de RH 1.4.0+, usa a página do plugin (com o `[painel_rh_inicio]`).
- A página inicial não repete o `[painel_rh_inicio]` da página: o tema desenha o login, o painel ou as provas com o visual dele.

## 1.4.0 (2026-12-16)
- A página inicial muda conforme quem está vendo (feita para ser uma página estática, em Configurações > Leitura):
  - sem login: só o logo e o cartão de login (e o texto da página estática, se tiver), sem a lista de posts;
  - Administrador e Analista de RH: o Painel de RH inteiro, com as abas no topo do tema;
  - Funcionário: "Olá, nome" e as Minhas provas;
  - outros perfis: cartão de boas-vindas.
- Os links "Painel de RH" (perfil no topo) levam para a página inicial.
- Página inicial de quem está logado sai sem cache e fora dos buscadores.

## 1.3.0 (2026-12-16)
- Página inicial com **cartão de login** (CPF e senha). Senha errada volta para a página inicial com o aviso.
  Quem já entrou vê um cartão de boas-vindas com Abrir o Painel de RH (Analista de RH e administrador), Trocar senha e Sair.
- Funcionário logado vê as **Minhas provas** na página inicial, logo abaixo do cartão (plugin Painel de RH 1.3.0+).
- Perfil no topo: links Painel de RH e Trocar senha; "Meu perfil" some para o funcionário, que não entra no WP Admin.

## 1.2.0 (2026-12-16)
- As abas do Painel de RH ficam na mesma linha e logo à esquerda do menu principal, com o mesmo estilo, como parte dele
  (antes ficavam numa segunda linha separada). A aba aberta do painel é a destacada em laranja.
- Com as abas no topo, o menu fica em linha a partir de 1280px; entre 768 e 1279px vira menu sanduíche para não quebrar em duas linhas.

## 1.1.0 (2026-12-16)
- Integração com o plugin Painel de RH 1.2.0: na página do `[painel_rh]`, as abas do painel entram no topo do tema
  (segunda linha no computador, dentro do menu sanduíche no celular), sem a barra própria do plugin.
- Perfil no topo: foto e nome do usuário com Meu perfil, Painel do WordPress e Sair (ou "Entrar" para quem não está logado).
- O painel herda o visual do tema: botões, campos, cartões, tabela, janela de edição, avisos e menus usam os componentes do tema,
  e o plugin deixa de carregar o CSS, as fontes e o GSAP próprios.
- As animações do painel passam a ser as do tema (`window.FANG.anim` em `assets/js/tema.js`), com o mesmo respeito a "reduzir movimento".
- Com o plugin 1.1.0 (antigo) o tema continua funcionando como na 1.0.0.

## 1.0.0 (2026-12-16)
- Primeira versão do tema, com o visual do painel: logo Fang (方 em degradê), topo fixo em vidro fosco,
  menu sanduíche no celular, cor principal #ff8c00, fontes Changa One (títulos) e Telex (textos).
- Todas as páginas usam a largura padrão do container do Tailwind: 640, 768, 1024, 1280 e 1536 px, com 1rem de margem nas laterais.
- CSS gerado pelo Tailwind 3 (`npm run build`), sem depender de CDN no site.
- Animações com GSAP 3.15.1 (vem junto no tema); desligam sozinhas sem GSAP ou com "reduzir movimento".
- Convive com o plugin Painel de RH: modelo de página "Painel de RH (sem título)" para o shortcode `[painel_rh]`,
  o topo do painel deixa de ficar preso por cima do topo do tema, o logo não aparece duas vezes e o GSAP não carrega em dobro.
- Cores e fontes da marca também no editor de blocos (`theme.json`).
