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
