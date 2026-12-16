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
    // Login e troca de senha dentro do tema, na página inicial (o plugin Painel de RH 1.5.0+ usa isso)
    add_theme_support('painel-rh-login');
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

/** Perfil no topo: foto, nome e menu (editar perfil, painel do WordPress, sair). Sem login, mostra "Entrar". */
function fang_perfil() {
    if (!is_user_logged_in()) {
        printf('<a class="btn btn-claro perfil-entrar" href="%s">%s</a>', esc_url(wp_login_url(get_permalink() ?: home_url('/'))), esc_html__('Entrar', 'fang'));
        return;
    }
    $usuario = wp_get_current_user();
    $voltar  = is_singular() ? get_permalink() : home_url('/');
    ?>
    <div class="perfil">
        <button type="button" id="btnPerfil" class="perfil-botao" aria-expanded="false" aria-controls="menuPerfil">
            <?php echo get_avatar($usuario->ID, 56, '', '', array('class' => 'perfil-foto')); ?>
            <span class="perfil-nome"><?php echo esc_html($usuario->display_name); ?></span>
            <span class="perfil-seta" aria-hidden="true">▾</span>
        </button>
        <ul id="menuPerfil" class="perfil-menu">
            <?php if (!fang_so_funcionario()) : // funcionário não entra no WP Admin, onde fica "Meu perfil" ?>
                <li><a href="<?php echo esc_url(get_edit_profile_url($usuario->ID)); ?>"><?php esc_html_e('Meu perfil', 'fang'); ?></a></li>
            <?php endif; ?>
            <?php if (fang_pode_painel_rh()) : ?>
                <li><a href="<?php echo esc_url(painel_rh_link_painel()); ?>"><?php esc_html_e('Painel de RH', 'fang'); ?></a></li>
            <?php endif; ?>
            <?php if (current_user_can('edit_posts')) : ?>
                <li><a href="<?php echo esc_url(admin_url()); ?>"><?php esc_html_e('Painel do WordPress', 'fang'); ?></a></li>
            <?php endif; ?>
            <?php if (function_exists('painel_rh_url_trocar_senha')) : ?>
                <li><a href="<?php echo esc_url(painel_rh_url_trocar_senha()); ?>"><?php esc_html_e('Trocar senha', 'fang'); ?></a></li>
            <?php endif; ?>
            <li><a href="<?php echo esc_url(wp_logout_url($voltar)); ?>"><?php esc_html_e('Sair', 'fang'); ?></a></li>
        </ul>
    </div>
    <?php
}

/**
 * Página inicial estática: cria a página "Início" e a escolhe em Configurações > Leitura, se o site ainda mostra posts.
 * Com o plugin Painel de RH 1.4.0+, usa a função do plugin (a página leva o [painel_rh_inicio], que funciona com qualquer tema).
 * Roda ao ativar o tema e uma vez depois de atualizar pelo .zip.
 */
function fang_configurar_inicio() {
    update_option('fang_inicio_versao', '1');
    if (function_exists('painel_rh_configurar_inicio')) {
        painel_rh_configurar_inicio();
        return;
    }
    $atual = (int) get_option('page_on_front');
    if (get_option('show_on_front') === 'page' && $atual && get_post_status($atual) === 'publish') {
        return;
    }
    $pagina = get_page_by_path('inicio');
    $id = ($pagina && $pagina->post_status !== 'trash') ? $pagina->ID : wp_insert_post(array(
        'post_type'   => 'page',
        'post_status' => 'publish',
        'post_title'  => 'Início',
        'post_name'   => 'inicio',
    ));
    if ($id && !is_wp_error($id)) {
        if (get_post_status($id) !== 'publish') {
            wp_update_post(array('ID' => $id, 'post_status' => 'publish'));
        }
        update_option('page_on_front', (int) $id);
        update_option('show_on_front', 'page');
    }
}
add_action('after_switch_theme', 'fang_configurar_inicio');
add_action('init', function () {
    if (get_option('fang_inicio_versao') !== '1') {
        fang_configurar_inicio();
    }
}, 21);

/** O usuário pode abrir o Painel de RH (plugin 1.3.0+)? */
function fang_pode_painel_rh() {
    return function_exists('painel_rh_usuario_pode') && function_exists('painel_rh_link_painel') && painel_rh_usuario_pode();
}

/** O usuário é só "Funcionário" (plugin 1.3.0+)? */
function fang_so_funcionario() {
    return function_exists('painel_rh_so_funcionario') && painel_rh_so_funcionario();
}

/**
 * O que a página inicial mostra para o usuário atual:
 *   "painel" (Administrador e Analista de RH), "provas" (Funcionário) ou "cartao" (sem login e outros perfis).
 */
function fang_modo_inicio() {
    if (!is_user_logged_in()) {
        return 'cartao';
    }
    if (fang_pode_painel_rh() && shortcode_exists('painel_rh')) {
        return 'painel';
    }
    if (shortcode_exists('painel_rh_minhas_provas') && current_user_can('painel_rh_ver_provas')) {
        return 'provas';
    }
    return 'cartao';
}

/** Primeiro nome do usuário logado (ou o nome de exibição). */
function fang_primeiro_nome() {
    $usuario = wp_get_current_user();
    return $usuario->first_name !== '' ? $usuario->first_name : $usuario->display_name;
}

/** Aviso da página inicial: senha errada, senha trocada ou saiu. */
function fang_aviso_acesso() {
    $aviso = '';
    $tipo = 'erro';
    if (isset($_GET['login']) && $_GET['login'] === 'falhou') {
        $aviso = __('CPF ou senha incorretos. Confira e tente de novo.', 'fang');
    } elseif (isset($_GET['senha']) && $_GET['senha'] === 'trocada') {
        $aviso = __('Senha trocada com sucesso.', 'fang');
        $tipo = 'ok';
    } elseif (isset($_GET['loggedout'])) {
        $aviso = __('Você saiu.', 'fang');
        $tipo = 'ok';
    }
    if ($aviso !== '') {
        printf('<p class="aviso-acesso aviso-%1$s" role="%2$s">%3$s</p>', esc_attr($tipo), $tipo === 'erro' ? 'alert' : 'status', esc_html($aviso));
    }
}

// Página inicial com o painel ou as provas: sem cache de página e fora dos buscadores.
add_action('template_redirect', function () {
    if (is_front_page() && is_user_logged_in()) {
        nocache_headers();
        add_filter('wp_robots', 'wp_robots_no_robots');
    }
});

// O Painel de RH fica na página inicial: os links "Painel de RH" levam para ela.
add_filter('painel_rh_link_painel', function () {
    return home_url('/');
});

/**
 * Cartão da página inicial. Sem login: formulário de entrada (CPF e senha). Logado: boas-vindas e atalhos.
 * Erro de senha volta para a página inicial com o aviso, em vez de ir para a tela de login do WordPress.
 */
function fang_cartao_acesso() {
    ?>
    <div id="entrar" class="cartao-acesso">
        <?php fang_aviso_acesso(); ?>

        <?php if (!is_user_logged_in()) : ?>
            <h1 class="cartao-acesso-titulo"><?php esc_html_e('Entrar', 'fang'); ?></h1>
            <p class="texto-apoio mb-4"><?php esc_html_e('Use o seu CPF (só números) e a sua senha.', 'fang'); ?></p>
            <?php
            wp_login_form(array(
                'redirect'       => fang_destino_login(),
                'form_id'        => 'fang-login',
                'label_username' => __('CPF', 'fang'),
                'label_password' => __('Senha', 'fang'),
                'label_remember' => __('Manter conectado', 'fang'),
                'label_log_in'   => __('Entrar', 'fang'),
                'id_username'    => 'fang-login-usuario',
                'id_password'    => 'fang-login-senha',
                'id_remember'    => 'fang-login-lembrar',
                'id_submit'      => 'fang-login-entrar',
                'remember'       => true,
            ));
            ?>
            <p class="texto-apoio mt-4"><?php esc_html_e('Esqueceu a senha? Fale com o RH.', 'fang'); ?></p>
        <?php else :
            ?>
            <h1 class="cartao-acesso-titulo"><?php printf(esc_html__('Olá, %s!', 'fang'), esc_html(fang_primeiro_nome())); ?></h1>
            <p class="texto-apoio mb-4"><?php esc_html_e('Você está conectado.', 'fang'); ?></p>
            <div class="cartao-acesso-acoes">
                <?php if (fang_pode_painel_rh()) : ?>
                    <a class="btn btn-primario" href="<?php echo esc_url(painel_rh_link_painel()); ?>"><?php esc_html_e('Abrir o Painel de RH', 'fang'); ?></a>
                <?php elseif (current_user_can('painel_rh_ver_provas')) : ?>
                    <a class="btn btn-primario" href="#minhas-provas-titulo"><?php esc_html_e('Minhas provas', 'fang'); ?></a>
                <?php endif; ?>
                <?php if (function_exists('painel_rh_url_trocar_senha')) : ?>
                    <a class="btn btn-secundario" href="<?php echo esc_url(painel_rh_url_trocar_senha()); ?>"><?php esc_html_e('Trocar senha', 'fang'); ?></a>
                <?php endif; ?>
                <a class="btn btn-claro" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>"><?php esc_html_e('Sair', 'fang'); ?></a>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

/** Para onde ir depois de entrar: o redirect_to da URL (se for do site) ou a página inicial. */
function fang_destino_login() {
    if (function_exists('painel_rh_destino_login')) {
        return painel_rh_destino_login(home_url('/'));
    }
    return !empty($_GET['redirect_to']) ? wp_validate_redirect(wp_unslash($_GET['redirect_to']), home_url('/')) : home_url('/');
}

/*
 * Login dentro do tema: links de login e a tela wp-login.php levam ao cartão da página inicial.
 * Com o plugin Painel de RH 1.5.0+ quem faz isso é o plugin; o tema só faz quando o plugin não está ativo.
 * O envio do formulário, a saída e "esqueci a senha" continuam no WordPress, que devolve a pessoa para o site.
 */
add_filter('login_url', function ($url, $redirect) {
    if (function_exists('painel_rh_login_no_site')) {
        return $url;
    }
    $destino = $redirect ? add_query_arg('redirect_to', rawurlencode($redirect), home_url('/')) : home_url('/');
    return $destino . '#entrar';
}, 10, 2);

add_action('login_init', function () {
    if (function_exists('painel_rh_login_no_site') || $_SERVER['REQUEST_METHOD'] !== 'GET' || !empty($_REQUEST['interim-login'])) {
        return;
    }
    $acao = isset($_REQUEST['action']) ? sanitize_key($_REQUEST['action']) : 'login';
    if ($acao !== 'login' && $acao !== '') {
        return;
    }
    $args = array();
    if (!empty($_GET['redirect_to'])) {
        $args['redirect_to'] = rawurlencode(wp_unslash($_GET['redirect_to']));
    }
    if (isset($_GET['loggedout'])) {
        $args['loggedout'] = '1';
    }
    wp_safe_redirect(add_query_arg($args, home_url('/')) . '#entrar');
    exit;
});

// O formulário da página inicial marca a origem: se a senha estiver errada, volta para lá com o aviso.
add_filter('login_form_bottom', function ($html, $args) {
    if (($args['form_id'] ?? '') === 'fang-login') {
        $html .= '<input type="hidden" name="fang_origem" value="inicio">';
    }
    return $html;
}, 10, 2);

add_action('wp_login_failed', function () {
    if (isset($_POST['fang_origem']) && $_POST['fang_origem'] === 'inicio') {
        wp_safe_redirect(add_query_arg('login', 'falhou', home_url('/')) . '#entrar');
        exit;
    }
});

// CPF ou senha em branco não chegam a "wp_login_failed": também volta para a página inicial.
add_filter('authenticate', function ($usuario, $login, $senha) {
    if (isset($_POST['fang_origem']) && $_POST['fang_origem'] === 'inicio' && ($login === '' || $senha === '')) {
        wp_safe_redirect(add_query_arg('login', 'falhou', home_url('/')) . '#entrar');
        exit;
    }
    return $usuario;
}, 99, 3);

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

// Integração com o plugin Painel de RH (1.2.0 ou mais novo): no site, o plugin deixa de usar o próprio topo,
// CSS, fontes e GSAP. As abas dele entram no topo do tema (#fang-menu-painel), o visual vem do CSS do tema
// e as animações vêm de window.FANG.anim (assets/js/tema.js). No WP Admin o plugin continua com o visual próprio.
add_filter('painel_rh_tema_script', function () {
    return 'fang';
});

// O painel do plugin ([painel_rh]) não recebe o estilo de texto dos posts (Tailwind Typography),
// para tabelas e botões dele ficarem com o visual próprio mesmo numa página comum.
add_filter('do_shortcode_tag', function ($saida, $tag) {
    return $tag === 'painel_rh' ? '<div class="not-prose">' . $saida . '</div>' : $saida;
}, 10, 2);
