# Painel de RH no GitHub Pages (mesmo modelo do Controle de Formandos)

Página Tailwind estática + Apps Script como API, igual ao `formaturacontrole`. Sem Google Cloud, sem OAuth.

```
index.html          página
js/config.js        URL da API e nomes das telas
js/app.js           telas, formulário e chamadas à API
apps-script/Code.gs vai no Apps Script da planilha (não sobe pro GitHub)
```

## 1. API no Apps Script
1. Na planilha: **Extensões > Apps Script**. Apague o código antigo e cole `apps-script/Code.gs`. Se existir o arquivo `Index` da versão anterior, pode apagar.
2. **Configurações do projeto** (engrenagem) > **Propriedades do script** > **Adicionar propriedade**: nome `CHAVE_ACESSO`, valor uma senha forte que você escolher. Salve.
3. **Implantar > Nova implantação > App da Web**:
   - Executar como: **Eu**
   - Quem pode acessar: **Qualquer pessoa**
4. Copie a URL que termina em `/exec`.

## 2. Página
1. Em `js/config.js`, cole a URL em `API_URL`.
2. Suba `index.html` e a pasta `js/` para um repositório no GitHub e ative o **GitHub Pages** (Settings > Pages > branch main).
3. Abra a página, digite a chave de acesso e pronto. A chave fica salva no navegador até clicar em **Sair**.

## Segurança
- A planilha tem CPF e telefone, por isso a API só responde com a chave certa. A chave **não** fica no código do GitHub, só no Apps Script e no navegador de quem digitou.
- Para trocar a chave (ex.: alguém saiu da empresa), mude o valor de `CHAVE_ACESSO`. Todo mundo precisa digitar a nova.
- Não coloque a chave em `config.js`: repositório público no GitHub é visível para qualquer pessoa.

## Atualizar a API depois de mudar o Code.gs
**Implantar > Gerenciar implantações > lápis > Versão: Nova versão > Implantar.** A URL continua a mesma.

## O que faz
Cartões da aba Painel, uma tela por aba com busca, **Editar** e **+ Novo** com ID automático, colunas com fórmula protegidas e copiadas para linhas novas, sugestões de preenchimento e status coloridos.

## Como fazer mudanças
1. Cada mudança é feita num **pull request**, nunca direto na `main`. Teste e só então faça o merge.
2. Toda mudança ganha uma linha no `CHANGELOG.md`.
3. Mudanças só visuais mexem em `index.html` e `js/`: o GitHub Pages atualiza sozinho depois do merge.
4. Se a mudança alterar `apps-script/Code.gs` (marcada com **[API]** no CHANGELOG e no pull request), depois do merge:
   cole o `Code.gs` novo no Apps Script e faça **Implantar > Gerenciar implantações > lápis > Nova versão > Implantar**.
