<?php
/**
 * Onde o painel aparece: menu "Painel de RH" no WP Admin e shortcode [painel_rh].
 * O HTML entregue é só um <div>; o painel inteiro é montado pelo JavaScript (DOM).
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Script do tema que assume o visual do painel no site, ou null.
 * Um tema compatível (ex.: Fang 1.1.0+) responde ao filtro "painel_rh_tema_script" com o handle do JS dele,
 * que define window.FANG (abas no topo do tema, animações). Aí o plugin não carrega o próprio CSS, fontes nem GSAP.
 * No WP Admin o painel usa sempre o visual próprio.
 */
function painel_rh_tema_script($no_admin) {
    if ($no_admin) {
        return null;
    }
    $handle = apply_filters('painel_rh_tema_script', null);
    return (is_string($handle) && $handle !== '' && wp_script_is($handle, 'registered')) ? $handle : null;
}

/** Carrega o CSS e o JS do painel e passa a configuração para o navegador (sem a chave). */
function painel_rh_carregar_arquivos($no_admin) {
    $tema = painel_rh_tema_script($no_admin);
    if ($tema) {
        // Visual, fontes e animações vêm do tema
        wp_enqueue_script('painel-rh', PAINEL_RH_URL . 'assets/painel-rh.js', array($tema), PAINEL_RH_VERSAO, true);
    } else {
        wp_enqueue_style('painel-rh-fontes', 'https://fonts.googleapis.com/css2?family=Changa+One&family=Noto+Sans+SC:wght@900&family=Telex&display=swap', array(), null);
        wp_enqueue_style('painel-rh', PAINEL_RH_URL . 'assets/painel-rh.css', array('painel-rh-fontes'), PAINEL_RH_VERSAO);
        // GSAP para as animações (vem junto no plugin). Sem ele o painel funciona sem animar.
        wp_enqueue_script('painel-rh-gsap', PAINEL_RH_URL . 'assets/vendor/gsap.min.js', array(), '3.15.1', true);
        wp_enqueue_script('painel-rh', PAINEL_RH_URL . 'assets/painel-rh.js', array('painel-rh-gsap'), PAINEL_RH_VERSAO, true);
    }
    wp_add_inline_script('painel-rh', 'window.PAINEL_RH = ' . wp_json_encode(array(
        'api'      => rest_url('painel-rh/v1/api'),
        'nonce'    => wp_create_nonce('wp_rest'),
        'config'   => painel_rh_config_tela(),
        'noAdmin'  => (bool) $no_admin,
        'tema'     => (bool) $tema,
        'ajustes'  => current_user_can('manage_options') ? admin_url('options-general.php?page=painel-rh') : '',
    )) . ';', 'before');
}

function painel_rh_container() {
    return '<div id="painel-rh" class="prh"><p class="prh-vazio">Carregando o Painel de RH…</p></div>';
}

// ---------- WP Admin ----------
add_action('admin_menu', function () {
    if (!painel_rh_usuario_pode()) {
        return;
    }
    add_menu_page('Painel de RH', 'Painel de RH', 'read', 'painel-rh-painel', function () {
        if (!painel_rh_usuario_pode()) {
            wp_die('Você não tem acesso ao Painel de RH.');
        }
        echo '<div class="wrap prh-wrap-admin">' . painel_rh_container() . '</div>';
    }, 'dashicons-groups', 3);
});

add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook === 'toplevel_page_painel-rh-painel' && painel_rh_usuario_pode()) {
        painel_rh_carregar_arquivos(true);
    }
});

// ---------- Shortcode [painel_rh] ----------
add_shortcode('painel_rh', function () {
    if (!is_user_logged_in()) {
        $url = wp_login_url(get_permalink());
        return '<p class="prh-aviso-acesso">Entre no site para acessar o Painel de RH. <a href="' . esc_url($url) . '">Fazer login</a></p>';
    }
    if (!painel_rh_usuario_pode()) {
        return '<p class="prh-aviso-acesso">Seu usuário não tem acesso ao Painel de RH. Fale com o administrador do site.</p>';
    }
    painel_rh_carregar_arquivos(false);
    return painel_rh_container();
});

// Página com o painel não deve ficar em cache de página nem ser indexada
add_action('template_redirect', function () {
    if (is_singular() && has_shortcode((string) get_post_field('post_content', get_queried_object_id()), 'painel_rh')) {
        nocache_headers();
        add_filter('wp_robots', 'wp_robots_no_robots');
    }
});
