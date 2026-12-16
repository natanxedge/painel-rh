# Painel de RH para WordPress

Plugin que coloca o Painel de RH dentro do WordPress. A URL do Apps Script e a chave de acesso
ficam em **Configurações > Painel de RH** no WP Admin, salvas no banco do WordPress.
O painel inteiro é montado em JavaScript (DOM) a partir de um único `<div>`.

```
painel-rh.php            cabeçalho do plugin e carregamento dos arquivos
config-padrao.json       telas, tipos de coluna e cores de status (padrão)
includes/opcoes.php      leitura das opções e quem pode acessar
includes/configuracoes.php  tela Configurações > Painel de RH
includes/api.php         rota REST que repassa ao Apps Script com a chave
includes/pagina.php      menu "Painel de RH" no admin e shortcode [painel_rh]
includes/perfis.php      perfis Funcionário e Analista de RH, bloqueio do WP Admin para o funcionário
includes/senha.php       troca de senha (obrigatória no primeiro acesso)
includes/usuarios.php    Usuários > Criar pela planilha
includes/provas.php      "Minhas provas" ([painel_rh_minhas_provas]) e link para o painel
includes/inicio.php      página inicial automática e [painel_rh_inicio]
assets/inicio.css        visual do [painel_rh_inicio] com temas que não são o Fang
assets/painel-rh.js      o painel (telas, tabela, formulário, animações), todo em DOM
assets/vendor/gsap.min.js  GSAP 3.15.1 para as animações (sem ele, o painel funciona sem animar)
assets/painel-rh.css     visual do painel (classes prh-, sem Tailwind)
assets/configuracoes.js  botão "Testar conexão"
uninstall.php            apaga as opções ao excluir o plugin
CHANGELOG.md             histórico de versões do plugin
```

## Instalar
1. Baixe `painel-rh.zip` e vá em **Plugins > Adicionar novo > Enviar plugin**. Ative.
2. Em **Configurações > Painel de RH**:
   - cole a **URL do Apps Script** (a mesma `/exec` de hoje);
   - digite a **Chave de acesso** (o mesmo valor de `CHAVE_ACESSO` no Apps Script);
   - marque os **perfis** que podem usar o painel (Administrador sempre pode);
   - clique em **Salvar** e depois em **Testar conexão**.
3. Pronto. O painel aparece:
   - no menu **Painel de RH** do WP Admin, para quem tem acesso;
   - em qualquer página onde você colocar o shortcode `[painel_rh]`. Dica: use um modelo de página "largura total" para a tabela ter mais espaço.

## Com o tema Fang
Com o tema **Fang** (`wordpress/fang`, 1.1.0 ou mais novo) ativo, o painel se integra ao site: as abas vão para o topo do tema,
junto do menu e do perfil do usuário (no celular, dentro do menu sanduíche), e o painel usa o visual, as fontes e as animações do tema.
Use o modelo de página **Painel de RH (sem título)**. No WP Admin o painel continua com o visual próprio.

Outro tema pode fazer o mesmo respondendo ao filtro `painel_rh_tema_script` com o handle do JS dele, que precisa definir
`window.FANG` (`painel.menu`: a lista `<ul>` das abas; `menu.fechar()`; `anim`: as animações) e estilizar as classes `prh-*`.

O Apps Script (`apps-script/Code.gs`) **não muda**: o plugin usa a mesma API.

## Página inicial
Ao ativar ou atualizar o plugin, se o site ainda mostra os posts na página inicial, ele cria a página **Início** com o shortcode
`[painel_rh_inicio]` e a escolhe como página inicial estática (Configurações > Leitura). Se já houver uma página estática, nada muda:
basta colocar `[painel_rh_inicio]` nela. O shortcode funciona com qualquer tema e mostra:
- sem login: o cartão de login (CPF e senha); senha errada volta para a mesma página com o aviso;
- Administrador e Analista de RH: o Painel de RH;
- Funcionário: "Olá, nome" e as Minhas provas;
- outros perfis: boas-vindas com Trocar senha e Sair.

Com o tema Fang 1.5.0+, a página inicial é desenhada pelo tema, com o mesmo comportamento.

**Login e troca de senha dentro do site (1.5.0+)**: com o tema Fang 1.6.0+ ou a página inicial com `[painel_rh_inicio]`, quem abre
`wp-login.php` ou um link de login vai para o cartão de login da página inicial, e a troca de senha fica em `/?trocar_senha=1`.
Outro tema pode pedir o mesmo com `add_theme_support('painel-rh-login')` e mostrando `painel_rh_html_troca_senha()` na página inicial.

## Perfis e usuários dos funcionários
O plugin cria dois perfis ao ser ativado ou atualizado:
- **Funcionário**: entra no site e vê só as próprias provas. Não vê a barra do WordPress nem entra no WP Admin.
- **Analista de RH**: usa o Painel de RH no site e no menu do WP Admin, sem ser administrador (não instala plugins nem cria usuários).

Para criar os usuários dos funcionários, um administrador vai em **Usuários > Criar pela planilha**, clica em **Ler planilha**,
confere a lista e clica em **Criar**. A planilha é lida pelo mesmo Apps Script do painel (aba Colaboradores, colunas
`ID_Colaborador`, `Nome Completo`, `CPF`, `Data Nascimento`, `Email Corporativo` e `Status`).
- Login: CPF só com números (na tela de entrada também dá para digitar com pontos e traço).
- Senha inicial: primeiro nome com a inicial maiúscula + `@` + ano de nascimento (ex.: `Maria@1990`).
- No primeiro acesso a pessoa é obrigada a criar uma senha nova (mínimo de 8 caracteres), porque a inicial é fácil de adivinhar.
- Quem já tem usuário com o CPF é pulado e a senha não muda. Desligados ficam de fora, a não ser que você marque a opção.
- Nenhum CPF ou senha fica gravado no plugin nem aparece inteiro na tela.

**Minhas provas**: o shortcode `[painel_rh_minhas_provas]` (e a página inicial do tema Fang 1.3.0+) mostra as provas do funcionário logado.
As provas ainda não existem; quando existirem, responda ao filtro `painel_rh_provas_do_usuario` (exemplo em `includes/provas.php`).

## Segurança
- A chave fica só no servidor. O navegador chama `/wp-json/painel-rh/v1/api`; o WordPress confere se o usuário está logado
  e tem um perfil liberado, acrescenta a chave e repassa ao Apps Script.
- Só as ações `menu`, `listar` e `salvar` e só as telas configuradas passam pela rota.
- A página com o shortcode é enviada sem cache e marcada para não ser indexada.
- Quem tem acesso pode ver e editar tudo da planilha (inclui CPF e telefone). Libere só os perfis necessários.

## Versões
Toda atualização do plugin ganha uma versão nova (MAJOR.MINOR.PATCH, regras no `CHANGELOG.md` do plugin):
1. Escreva a seção da versão nova em `painel-rh/CHANGELOG.md` e uma linha no `CHANGELOG.md` da raiz.
2. Rode `wordpress/versao.sh X.Y.Z`. O script troca a versão no cabeçalho do plugin, na constante `PAINEL_RH_VERSAO`
   (que também força o navegador a baixar o CSS e o JS novos) e no `readme.txt`, e gera `painel-rh-X.Y.Z.zip`.

## Atualizar o plugin
Use o `painel-rh-X.Y.Z.zip` da versão nova e envie de novo em
**Plugins > Adicionar novo > Enviar plugin**. O WordPress pergunta se quer substituir: confirme. As configurações ficam.
