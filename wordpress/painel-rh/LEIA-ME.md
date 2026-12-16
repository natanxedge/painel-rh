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

O Apps Script (`apps-script/Code.gs`) **não muda**: o plugin usa a mesma API.

## Segurança
- A chave fica só no servidor. O navegador chama `/wp-json/painel-rh/v1/api`; o WordPress confere se o usuário está logado
  e tem um perfil liberado, acrescenta a chave e repassa ao Apps Script.
- Só as ações `menu`, `listar` e `salvar` e só as telas configuradas passam pela rota.
- A página com o shortcode é enviada sem cache e marcada para não ser indexada.
- Quem tem acesso pode ver e editar tudo da planilha (inclui CPF e telefone). Libere só os perfis necessários.

## Atualizar o plugin
Gere um zip novo da pasta `wordpress/painel-rh` (ou baixe o do pull request) e envie de novo em
**Plugins > Adicionar novo > Enviar plugin**. O WordPress pergunta se quer substituir: confirme. As configurações ficam.
