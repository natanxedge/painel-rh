<?php if (!defined('ABSPATH')) { exit; } ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class('pagina'); ?>>
<?php wp_body_open(); ?>
<a class="pular-conteudo" href="#conteudo"><?php esc_html_e('Pular para o conteúdo', 'fang'); ?></a>

<header class="topo">
    <div class="topo-conteudo">
        <a class="topo-marca" href="<?php echo esc_url(home_url('/')); ?>" rel="home" title="<?php esc_attr_e('Ir para o início', 'fang'); ?>">
            <?php fang_logo('topo'); ?>
        </a>
        <!-- Menu sanduíche: aparece só no celular (abaixo de 768px) -->
        <button id="btnMenu" type="button" class="btn-sanduiche" aria-label="<?php esc_attr_e('Abrir menu', 'fang'); ?>" aria-expanded="false" aria-controls="menuTopo">
            <svg viewBox="0 0 24 24" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path class="icone-abrir" d="M4 7h16M4 12h16M4 17h16"/>
                <path class="icone-fechar" d="M6 6l12 12M18 6L6 18"/>
            </svg>
        </button>
        <nav id="menuTopo" class="menu-topo" aria-label="<?php esc_attr_e('Menu do topo', 'fang'); ?>">
            <!-- Abas do Painel de RH: o plugin preenche esta lista quando o [painel_rh] está na página.
                 Ficam logo à esquerda do menu principal, como parte dele. -->
            <ul id="fang-menu-painel" class="menu-topo-nav menu-painel" aria-label="<?php esc_attr_e('Painel de RH', 'fang'); ?>" hidden></ul>
            <?php fang_menu_topo(); ?>
            <?php fang_perfil(); ?>
        </nav>
    </div>
</header>

<main id="conteudo" class="conteudo">
