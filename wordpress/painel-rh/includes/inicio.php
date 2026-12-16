<?php
/**
 * Página inicial do site com login e conteúdo por perfil, em qualquer tema.
 *
 * Ao ativar ou atualizar o plugin, se o site ainda mostra os posts na página inicial, o plugin cria a página
 * "Início" com o shortcode [painel_rh_inicio] e a escolhe como página inicial estática (Configurações > Leitura).
 * Se o site já tem uma página estática escolhida, nada muda: basta pôr [painel_rh_inicio] nela.
 *
 * [painel_rh_inicio] mostra:
 *   - sem login: cartão de login (CPF e senha). Senha errada volta para a mesma página com o aviso;
 *   - Administrador e Analista de RH: o Painel de RH ([painel_rh]);
 *   - Funcionário: "Olá, nome" e as Minhas provas;
 *   - outros perfis: boas-vindas com Trocar senha e Sair.
 * Com ?trocar_senha=1, mostra a troca de senha (obrigatória no primeiro acesso) dentro do site.
 * Com o tema Fang 1.5.0+ a página inicial é desenhada pelo tema (mesmo comportamento, visual do tema).
 */

if (!defined('ABSPATH')) {
    exit;
}

define('PAINEL_RH_INICIO_VERSAO', '1');

/**
 * Cria a página "Início" e a escolhe como página inicial estática, se o site ainda mostra posts.
 * Roda uma vez (opção painel_rh_inicio_versao). Devolve o ID da página inicial, ou 0.
 */
function painel_rh_configurar_inicio() {
    update_option('painel_rh_inicio_versao', PAINEL_RH_INICIO_VERSAO);

    if (get_option('show_on_front') === 'page' && (int) get_option('page_on_front') > 0 && get_post_status((int) get_option('page_on_front')) === 'publish') {
        return (int) get_option('page_on_front'); // o site já tem página estática: respeita a escolha
    }

    $pagina = get_page_by_path('inicio');
    if (!$pagina || $pagina->post_status === 'trash') {
        $id = wp_insert_post(array(
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => 'Início',
            'post_name'    => 'inicio',
            'post_content' => "<!-- wp:shortcode -->\n[painel_rh_inicio]\n<!-- /wp:shortcode -->",
        ));
        if (is_wp_error($id) || !$id) {
            return 0;
        }
    } else {
        $id = $pagina->ID;
        if ($pagina->post_status !== 'publish') {
            wp_update_post(array('ID' => $id, 'post_status' => 'publish'));
        }
        if (!has_shortcode((string) $pagina->post_content, 'painel_rh_inicio')) {
            wp_update_post(array('ID' => $id, 'post_content' => trim($pagina->post_content . "\n\n<!-- wp:shortcode -->\n[painel_rh_inicio]\n<!-- /wp:shortcode -->")));
        }
    }
    update_option('page_on_front', (int) $id);
    update_option('show_on_front', 'page');
    return (int) $id;
}

register_activation_hook(PAINEL_RH_ARQUIVO, 'painel_rh_configurar_inicio');

// Atualizar pelo .zip não roda a ativação: configura uma vez, na primeira carga depois da atualização.
add_action('init', function () {
    if (get_option('painel_rh_inicio_versao') !== PAINEL_RH_INICIO_VERSAO) {
        painel_rh_configurar_inicio();
    }
}, 20);

/** O que a página inicial mostra para o usuário atual: "painel", "provas", "boas_vindas" ou "login". */
function painel_rh_modo_inicio() {
    if (!is_user_logged_in()) {
        return 'login';
    }
    if (painel_rh_usuario_pode()) {
        return 'painel';
    }
    if (current_user_can('painel_rh_ver_provas')) {
        return 'provas';
    }
    return 'boas_vindas';
}

function painel_rh_primeiro_nome_usuario() {
    $u = wp_get_current_user();
    return $u->first_name !== '' ? $u->first_name : $u->display_name;
}

/** Aviso de senha errada, senha trocada ou saída, vindo da URL. */
function painel_rh_html_aviso_acesso() {
    $aviso = '';
    $tipo = 'erro';
    if (isset($_GET['login']) && $_GET['login'] === 'falhou') {
        $aviso = 'CPF ou senha incorretos. Confira e tente de novo.';
    } elseif (isset($_GET['senha']) && $_GET['senha'] === 'trocada') {
        $aviso = 'Senha trocada com sucesso.';
        $tipo = 'ok';
    } elseif (isset($_GET['loggedout']) && !is_user_logged_in()) {
        $aviso = 'Você saiu.';
        $tipo = 'ok';
    }
    if ($aviso === '') {
        return '';
    }
    return sprintf('<p class="aviso-acesso aviso-%1$s" role="%2$s">%3$s</p>', esc_attr($tipo), $tipo === 'erro' ? 'alert' : 'status', esc_html($aviso));
}

/** Formulário de login (CPF e senha). Senha errada volta para $voltar com ?login=falhou. */
function painel_rh_html_form_login($voltar) {
    return wp_login_form(array(
        'echo'           => false,
        'redirect'       => $voltar,
        'form_id'        => 'prh-login',
        'label_username' => 'CPF',
        'label_password' => 'Senha',
        'label_remember' => 'Manter conectado',
        'label_log_in'   => 'Entrar',
        'id_username'    => 'prh-login-usuario',
        'id_password'    => 'prh-login-senha',
        'id_remember'    => 'prh-login-lembrar',
        'id_submit'      => 'prh-login-entrar',
        'remember'       => true,
    ));
}

/** Cartão de login ou de boas-vindas. Usa as mesmas classes do tema Fang (cartao-acesso…). */
function painel_rh_html_cartao_acesso($voltar = '') {
    $voltar = $voltar ?: home_url('/');
    ob_start();
    ?>
    <div id="entrar" class="cartao-acesso">
        <?php echo painel_rh_html_aviso_acesso(); ?>
        <?php if (!is_user_logged_in()) : ?>
            <h2 class="cartao-acesso-titulo">Entrar</h2>
            <p class="texto-apoio">Use o seu CPF (só números) e a sua senha.</p>
            <?php echo painel_rh_html_form_login(painel_rh_destino_login($voltar)); ?>
            <p class="texto-apoio">Esqueceu a senha? Fale com o RH.</p>
        <?php else : ?>
            <h2 class="cartao-acesso-titulo">Olá, <?php echo esc_html(painel_rh_primeiro_nome_usuario()); ?>!</h2>
            <p class="texto-apoio">Você está conectado.</p>
            <div class="cartao-acesso-acoes">
                <a class="btn btn-secundario" href="<?php echo esc_url(painel_rh_url_trocar_senha()); ?>">Trocar senha</a>
                <a class="btn btn-claro" href="<?php echo esc_url(wp_logout_url($voltar)); ?>">Sair</a>
            </div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

// [painel_rh_inicio]
add_shortcode('painel_rh_inicio', function () {
    $voltar = get_permalink() ?: home_url('/');
    if (!painel_rh_tema_script(false)) {
        wp_enqueue_style('painel-rh-inicio', PAINEL_RH_URL . 'assets/inicio.css', array(), PAINEL_RH_VERSAO);
    }
    if (is_user_logged_in() && painel_rh_na_troca_de_senha()) {
        return '<div class="prh-inicio">' . painel_rh_html_troca_senha() . '</div>';
    }
    switch (painel_rh_modo_inicio()) {
        case 'painel':
            return do_shortcode('[painel_rh]');
        case 'provas':
            return '<div class="prh-inicio"><h2 class="prh-inicio-ola">Olá, ' . esc_html(painel_rh_primeiro_nome_usuario()) . '!</h2>'
                . painel_rh_html_aviso_acesso() . painel_rh_html_minhas_provas() . '</div>';
        default:
            return '<div class="prh-inicio">' . painel_rh_html_cartao_acesso($voltar) . '</div>';
    }
});

// O formulário marca a página de origem: senha errada (ou em branco) volta para ela com o aviso.
add_filter('login_form_bottom', function ($html, $args) {
    if (($args['form_id'] ?? '') === 'prh-login') {
        $html .= '<input type="hidden" name="prh_origem" value="' . esc_url($args['redirect']) . '">';
    }
    return $html;
}, 10, 2);

function painel_rh_voltar_com_erro() {
    if (empty($_POST['prh_origem'])) {
        return;
    }
    $origem = wp_validate_redirect(esc_url_raw(wp_unslash($_POST['prh_origem'])), home_url('/'));
    wp_safe_redirect(add_query_arg('login', 'falhou', remove_query_arg(array('login', 'senha'), $origem)) . '#entrar');
    exit;
}
add_action('wp_login_failed', 'painel_rh_voltar_com_erro');
add_filter('authenticate', function ($usuario, $login, $senha) {
    if (!empty($_POST['prh_origem']) && ($login === '' || $senha === '')) {
        painel_rh_voltar_com_erro();
    }
    return $usuario;
}, 99, 3);

// Página com [painel_rh_inicio] e alguém logado: sem cache e fora dos buscadores.
add_action('template_redirect', function () {
    if (is_user_logged_in() && is_singular() && has_shortcode((string) get_post_field('post_content', get_queried_object_id()), 'painel_rh_inicio')) {
        nocache_headers();
        add_filter('wp_robots', 'wp_robots_no_robots');
    }
});

// O painel também fica na página inicial: os links "Painel de RH" levam para ela.
add_filter('painel_rh_link_painel', function ($link) {
    $inicio = (int) get_option('page_on_front');
    if (get_option('show_on_front') === 'page' && $inicio && has_shortcode((string) get_post_field('post_content', $inicio), 'painel_rh_inicio')) {
        return home_url('/');
    }
    return $link;
}, 5);
