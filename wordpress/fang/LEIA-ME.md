# Tema Fang (WordPress)

Tema com o mesmo visual do Painel de RH: logo Fang, topo fixo em vidro fosco, menu sanduíche no celular,
cor #ff8c00, fontes Changa One e Telex e animações GSAP.

## Instalar
1. WP Admin > Aparência > Temas > Adicionar novo > Enviar tema e escolha `fang-X.Y.Z.zip`.
2. Ative o tema.
3. Aparência > Menus: crie um menu e marque **Menu do topo** (e, se quiser, **Menu do rodapé**). Sem menu, o topo lista as páginas.

## Página do Painel de RH
Crie uma página com o shortcode `[painel_rh]` (plugin Painel de RH) e escolha o modelo **Painel de RH (sem título)**.
O painel ocupa toda a largura da página, abaixo do topo do tema. Numa página com o modelo padrão ele também funciona, dentro da caixa branca.

## Página inicial (tema 1.4.0+)
A página inicial é uma página estática. Ao ativar ou atualizar o tema (ou o plugin Painel de RH 1.4.0+), se o site ainda mostra posts,
a página **Início** é criada e escolhida sozinha em Configurações > Leitura. Se já houver uma página estática escolhida, ela é mantida.
A página inicial (`front-page.php`) mostra:
- **sem login**: o logo e o **cartão de login** (CPF e senha). Senha errada volta para a página inicial com o aviso. O texto da página, se tiver, aparece abaixo;
- **Administrador e Analista de RH**: o **Painel de RH** inteiro, com as abas no topo do tema (não precisa de outra página com o `[painel_rh]`);
- **Funcionário**: "Olá, nome" e as **Minhas provas** (plugin Painel de RH 1.3.0+);
- outros perfis: cartão de boas-vindas com Trocar senha e Sair.

**Login e troca de senha dentro do tema (1.6.0+)**: a tela `wp-login.php` e os links de login levam ao cartão de login da página inicial,
e a troca de senha (inclusive a obrigatória do primeiro acesso, com o plugin 1.5.0+) aparece na página inicial, com o visual do tema.

## Integração com o plugin (Painel de RH 1.2.0+)
Na página com o `[painel_rh]`:
- as abas do painel (Início do RH, Colaboradores, Desligamentos…, Configurações) aparecem no topo do tema, na mesma linha e logo à esquerda do menu principal, como parte dele (em telas menores que 1280px, dentro do menu sanduíche);
- o perfil do usuário fica no topo (Painel de RH, Trocar senha, Sair). A barra preta do WordPress não aparece no site (tema 1.7.0+); o WP Admin continua em `/wp-admin`;
- o painel usa o visual do tema (as classes `prh-*` estão em `assets/css/src/tema.css`) e as animações do tema (`window.FANG.anim` em `assets/js/tema.js`). Mudou o tema, mudou o painel.

No WP Admin o painel continua com o visual próprio do plugin.

## Larguras
Todas as páginas (topo, conteúdo e rodapé) usam a classe `largura`, que é o `container` padrão do Tailwind:

| Tela a partir de | Largura máxima |
|---|---|
| 0 (celular) | 100% |
| 640px (sm) | 640px |
| 768px (md) | 768px |
| 1024px (lg) | 1024px |
| 1280px (xl) | 1280px |
| 1536px (2xl) | 1536px |

Com 1rem (16px) de espaço interno nas laterais.

## Mudar o visual
O CSS sai do Tailwind. Edite `assets/css/src/tema.css` (ou as classes nos `.php`) e gere de novo:

```
cd wordpress/fang
npm install
npm run build
```

O arquivo gerado (`assets/css/tema.css`) vai junto no repositório e no .zip, então o site não precisa do Node.

## Nova versão
`wordpress/versao-tema.sh 1.1.0` troca a versão no `style.css`, gera o CSS e cria `fang-1.1.0.zip`.
Escreva o que mudou em `CHANGELOG.md` (do tema e da raiz).
