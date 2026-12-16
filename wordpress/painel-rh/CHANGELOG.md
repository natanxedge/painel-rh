# Histórico de versões do plugin

Versionamento semântico (MAJOR.MINOR.PATCH):
- **PATCH** (1.1.**1**): correção sem mudança visível de comportamento.
- **MINOR** (1.**2**.0): novidade ou mudança visual compatível (as configurações salvas continuam valendo).
- **MAJOR** (**2**.0.0): mudança que exige refazer configurações ou atualizar o Apps Script.

A cada versão nova: rode `wordpress/versao.sh X.Y.Z`, escreva aqui o que mudou e anote também no `CHANGELOG.md` da raiz.

## 1.5.0 (2026-12-16)
- **Login dentro do site**: com o tema Fang 1.6.0+ (ou a página inicial com `[painel_rh_inicio]`), a tela de login do WordPress
  (`wp-login.php`) e os links de login levam ao cartão de login da página inicial, guardando para onde a pessoa queria ir.
  Sair volta para a página inicial. O envio do formulário e "esqueci a senha" continuam no WordPress.
- **Troca de senha dentro do site** (`/?trocar_senha=1`), inclusive a obrigatória do primeiro acesso, com o visual do tema.
  Sem tema compatível nem página inicial do plugin, segue na tela do WordPress como antes.

## 1.4.0 (2026-12-16)
- **Página inicial automática**: ao ativar ou atualizar, se o site ainda mostra posts na página inicial, o plugin cria a página
  "Início" com o shortcode `[painel_rh_inicio]` e a escolhe como página inicial estática (Configurações > Leitura).
  Se o site já tem uma página estática escolhida, nada muda.
- Shortcode **`[painel_rh_inicio]`**, que funciona com qualquer tema: cartão de login para quem não entrou (senha errada volta
  para a mesma página com o aviso), Painel de RH para Administrador e Analista de RH, "Olá, nome" e Minhas provas para o Funcionário.
  Com o tema Fang 1.5.0+, a página inicial é desenhada pelo tema.
- Os links "Painel de RH" levam para a página inicial quando ela tem o `[painel_rh_inicio]`.

## 1.3.0 (2026-12-16)
- Perfis novos: **Funcionário** (entra no site e vê só as próprias provas; não vê a barra do WordPress nem entra no WP Admin)
  e **Analista de RH** (usa o Painel de RH no site e no WP Admin, sem ser administrador). Criados sozinhos ao ativar ou atualizar.
- **Usuários > Criar pela planilha**: lê a aba Colaboradores pelo Apps Script e cria um usuário Funcionário por colaborador
  (login = CPF só números; senha inicial = primeiro nome com inicial maiúscula + "@" + ano de nascimento). Mostra antes o que
  vai criar, pula quem já tem usuário e, por padrão, os desligados. O Apps Script não muda.
- **Troca de senha obrigatória no primeiro acesso** para os usuários criados pela planilha (a senha inicial é fácil de adivinhar),
  com mínimo de 8 caracteres. Até trocar, o site e o painel levam para a troca. A mesma tela serve para trocar a senha depois.
- Login aceita o CPF com pontos e traço (vira só números).
- Estrutura de **Minhas provas** (shortcode `[painel_rh_minhas_provas]` e filtro `painel_rh_provas_do_usuario`), pronta para quando
  as provas existirem. Cada usuário criado fica ligado ao colaborador pelo ID da planilha.

## 1.2.0 (2026-12-16)
- Integração com temas compatíveis (tema Fang 1.1.0+), pelo filtro `painel_rh_tema_script`: no site, as abas vão para o topo do tema,
  junto do menu e do perfil, e o painel usa o visual, as fontes e as animações do tema (sem carregar CSS, fontes e GSAP próprios).
- Aba "Início do RH" no topo do tema, para voltar aos cartões.
- Sem tema compatível, e sempre no WP Admin, o painel funciona como antes, com topo e visual próprios.

## 1.1.0 (2026-12-16)
- Visual igual ao do site principal: logo Fang no topo (sem o texto ao lado), topo em vidro fosco fixo ao rolar,
  cor principal #ff8c00 (classes `prh-bg-fang`, `prh-texto-fang`, `prh-borda-fang`) e fontes Changa One (principal) e Telex (secundária).
- Menu sanduíche no celular (abas e Configurações atrás do ícone ☰).
- Animações com GSAP 3.15.1, que vem junto no plugin; desligam sozinhas sem GSAP ou com "reduzir movimento".

## 1.0.0 (2026-12-16)
- Primeira versão: painel no menu **Painel de RH** do WP Admin e no shortcode `[painel_rh]`.
- Tela **Configurações > Painel de RH**: URL do Apps Script, chave de acesso, perfis com acesso, teste de conexão e telas/colunas em JSON.
- Chave guardada só no servidor; rota REST `painel-rh/v1/api` repassa ao Apps Script.
