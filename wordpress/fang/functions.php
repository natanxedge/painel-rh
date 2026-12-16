<?php
/**
 * Tema Fang: configuração, menus e arquivos (CSS, fontes, GSAP e JS).
 */

if (!defined('ABSPATH')) {
    exit;
}

define('FANG_VERSAO', wp_get_theme(get_template())->get('Version'));
define('FANG_GSAP_VERSAO', '3.15.1');

add_action('after_setup_theme', function () {
    load_theme_textdomain('fang', get_template_directory() . '/languages');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('automatic-feed-links');
    add_theme_support('responsive-embeds');
    add_theme_support('align-wide');
    add_theme_support('wp-block-styles');
    add_theme_support('html5', array('search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets'));
    add_theme_support('editor-styles');
    add_editor_style(array('assets/css/tema.css'));

    register_nav_menus(array(
        'principal' => __('Menu do topo', 'fang'),
        'rodape'    => __('Menu do rodapé', 'fang'),
    ));
});

/** Fontes do Google: Changa One (títulos), Telex (textos) e Noto Sans SC 900 (símbolo 方 do logo). */
function fang_url_fontes() {
    return 'https://fonts.googleapis.com/css2?family=Changa+One&family=Noto+Sans+SC:wght@900&family=Telex&display=swap';
}

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('fang-fontes', fang_url_fontes(), array(), null);
    wp_enqueue_style('fang', get_template_directory_uri() . '/assets/css/tema.css', array('fang-fontes'), FANG_VERSAO);

    // GSAP (vem junto no tema). Sem ele, ou com "reduzir movimento", o site funciona sem animar.
    wp_enqueue_script('fang-gsap', get_template_directory_uri() . '/assets/vendor/gsap.min.js', array(), FANG_GSAP_VERSAO, true);
    wp_enqueue_script('fang', get_template_directory_uri() . '/assets/js/tema.js', array('fang-gsap'), FANG_VERSAO, true);

    if (is_singular() && comments_open() && get_option('thread_comments')) {
        wp_enqueue_script('comment-reply');
    }
});

// Fontes também no editor de blocos
add_action('enqueue_block_editor_assets', function () {
    wp_enqueue_style('fang-fontes-editor', fang_url_fontes(), array(), null);
});

add_action('wp_head', function () {
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
}, 1);

// O plugin Painel de RH também traz o GSAP. Com o tema ativo, ele já está na página: não carrega duas vezes.
add_filter('script_loader_tag', function ($tag, $handle) {
    if ($handle === 'painel-rh-gsap' && wp_script_is('fang-gsap', 'done')) {
        return '';
    }
    return $tag;
}, 10, 2);

// Ícone do site: o símbolo 方 em degradê, quando não há um ícone definido em Aparência > Personalizar.
add_action('wp_head', function () {
    if (has_site_icon()) {
        return;
    }
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ff0000"/><stop offset="1" stop-color="#ff8c00"/></linearGradient></defs><text x="50" y="86" font-size="90" font-weight="900" text-anchor="middle" fill="url(#g)">方</text></svg>';
    echo '<link rel="icon" href="data:image/svg+xml,' . rawurlencode($svg) . '">' . "\n";
});

/** Logo Fang (方 em degradê + "Fang"). $tamanho: "topo" ou "entrada". */
function fang_logo($tamanho = 'topo') {
    $nome = get_bloginfo('name');
    $nome = $nome !== '' ? $nome : 'Fang';
    printf(
        '<span class="logo logo-%1$s" role="img" aria-label="%2$s"><span class="logo-symbol" aria-hidden="true">方</span><span class="logo-name" aria-hidden="true">Fang</span></span>',
        esc_attr($tamanho),
        esc_attr($nome)
    );
}

/** Menu do topo; sem menu criado, lista as páginas. */
function fang_menu_topo() {
    if (has_nav_menu('principal')) {
        wp_nav_menu(array(
            'theme_location' => 'principal',
            'container'      => false,
            'menu_class'     => 'menu-topo-nav',
            'depth'          => 2,
        ));
        return;
    }
    echo '<ul class="menu-topo-nav">';
    wp_list_pages(array('title_li' => '', 'depth' => 2));
    echo '</ul>';
}

/** Data e autor do post. */
function fang_meta() {
    $autor = get_the_author_posts_link();
    printf(
        '<p class="meta"><time datetime="%1$s">%2$s</time>%3$s</p>',
        esc_attr(get_the_date(DATE_W3C)),
        esc_html(get_the_date()),
        $autor ? ' · ' . $autor : ''
    );
}

// Resumo um pouco menor nos cartões
add_filter('excerpt_length', function () {
    return 24;
});
add_filter('excerpt_more', function () {
    return '…';
});

// O painel do plugin ([painel_rh]) não recebe o estilo de texto dos posts (Tailwind Typography),
// para tabelas e botões dele ficarem com o visual próprio mesmo numa página comum.
add_filter('do_shortcode_tag', function ($saida, $tag) {
    return $tag === 'painel_rh' ? '<div class="not-prose">' . $saida . '</div>' : $saida;
}, 10, 2);
