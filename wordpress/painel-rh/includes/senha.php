<?php
/**
 * Troca de senha, obrigatória no primeiro acesso dos usuários criados pela planilha, e login dentro do site.
 *
 * A senha inicial (Nome@ano) é fácil de adivinhar por quem conhece a pessoa. Por isso, todo usuário criado pelo
 * botão "Criar usuários pela planilha" recebe a marca "painel_rh_trocar_senha" e, enquanto não trocar a senha,
 * qualquer página do site ou do WP Admin leva à tela de troca e o Painel de RH fica bloqueado.
 *
 * Onde fica a tela (1.5.0+):
 *   - dentro do site, na página inicial: /?trocar_senha=1 (tema Fang 1.6.0+, ou página inicial com o [painel_rh_inicio]);
 *   - senão, na tela do WordPress: wp-login.php?action=painel_rh_senha.
 * Também serve para trocar a senha quando quiser (link "Trocar senha").
 */

if (!defined('ABSPATH')) {
    exit;
}

define('PAINEL_RH_META_TROCAR', 'painel_rh_trocar_senha');
define('PAINEL_RH_SENHA_MINIMO', 8);

function painel_rh_precisa_trocar_senha($id = 0) {
    $id = $id ?: get_current_user_id();
    return $id && get_user_meta($id, PAINEL_RH_META_TROCAR, true) === '1';
}

/** A página inicial mostra o login e a troca de senha dentro do site (tema compatível ou [painel_rh_inicio])? */
function painel_rh_login_no_site() {
    if (current_theme_supports('painel-rh-login')) {
        return true;
    }
    $inicio = (int) get_option('page_on_front');
    return get_option('show_on_front') === 'page' && $inicio
        && has_shortcode((string) get_post_field('post_content', $inicio), 'painel_rh_inicio');
}

function painel_rh_url_trocar_senha() {
    if (painel_rh_login_no_site()) {
        return add_query_arg('trocar_senha', '1', home_url('/'));
    }
    return add_query_arg('action', 'painel_rh_senha', site_url('wp-login.php', 'login'));
}

/** Está na tela de troca de senha dentro do site? */
function painel_rh_na_troca_de_senha() {
    return !empty($_GET['trocar_senha']) && is_front_page();
}

/** Leva à troca de senha quem ainda precisa trocar (site e WP Admin). */
function painel_rh_exigir_troca() {
    if (!is_user_logged_in() || !painel_rh_precisa_trocar_senha() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!is_admin() && painel_rh_na_troca_de_senha()) {
        return;
    }
    wp_safe_redirect(painel_rh_url_trocar_senha());
    exit;
}
add_action('template_redirect', 'painel_rh_exigir_troca', 1);
add_action('admin_init', 'painel_rh_exigir_troca', 1);

// Logo depois de entrar, quem precisa trocar a senha vai direto para a troca
add_filter('login_redirect', function ($destino, $pedido, $usuario) {
    if ($usuario instanceof WP_User && painel_rh_precisa_trocar_senha($usuario->ID)) {
        return painel_rh_url_trocar_senha();
    }
    return $destino;
}, 20, 3);

/** Confere o formulário de troca de senha e troca. Devolve WP_Error com os problemas, ou redireciona e encerra. */
function painel_rh_processar_troca_senha() {
    $usuario = wp_get_current_user();
    $erros = new WP_Error();
    check_admin_referer('painel_rh_senha');
    $atual = (string) wp_unslash($_POST['prh_atual'] ?? '');
    $nova = (string) wp_unslash($_POST['prh_nova'] ?? '');
    $repete = (string) wp_unslash($_POST['prh_repete'] ?? '');

    if (!wp_check_password($atual, $usuario->user_pass, $usuario->ID)) {
        $erros->add('atual', 'A senha atual não confere.');
    }
    if (strlen($nova) < PAINEL_RH_SENHA_MINIMO) {
        $erros->add('curta', sprintf('A nova senha precisa ter pelo menos %d caracteres.', PAINEL_RH_SENHA_MINIMO));
    }
    if ($nova !== $repete) {
        $erros->add('repete', 'As duas senhas novas não são iguais.');
    }
    if ($nova !== '' && $nova === $atual) {
        $erros->add('igual', 'A nova senha precisa ser diferente da atual.');
    }
    if (strpos($nova, '\\') !== false) {
        $erros->add('barra', 'A senha não pode ter o caractere \\.');
    }
    if ($erros->has_errors()) {
        return $erros;
    }
    // wp_update_user troca a senha e renova o login de quem está trocando a própria senha
    $r = wp_update_user(array('ID' => $usuario->ID, 'user_pass' => $nova));
    if (is_wp_error($r)) {
        return $r;
    }
    delete_user_meta($usuario->ID, PAINEL_RH_META_TROCAR);
    $destino = (painel_rh_login_no_site() || painel_rh_so_funcionario($usuario)) ? home_url('/') : admin_url();
    wp_safe_redirect(add_query_arg('senha', 'trocada', $destino));
    exit;
}

/** Erros da última tentativa de troca de senha dentro do site. */
function painel_rh_erros_troca_senha($novo = null) {
    static $erros = null;
    if ($novo !== null) {
        $erros = $novo;
    }
    return $erros;
}

// Troca de senha dentro do site: processa o envio antes de desenhar a página
add_action('template_redirect', function () {
    if (!painel_rh_na_troca_de_senha()) {
        return;
    }
    if (!is_user_logged_in()) {
        wp_safe_redirect(home_url('/') . '#entrar');
        exit;
    }
    nocache_headers();
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['prh_nova'])) {
        painel_rh_erros_troca_senha(painel_rh_processar_troca_senha());
    }
}, 5);

/**
 * Formulário de troca de senha, para o tema (Fang 1.6.0+) ou o [painel_rh_inicio] desenharem dentro do site.
 * Usa as mesmas classes do cartão de login (cartao-acesso…).
 */
function painel_rh_html_troca_senha() {
    $obrigatoria = painel_rh_precisa_trocar_senha();
    $erros = painel_rh_erros_troca_senha();
    ob_start();
    ?>
    <div id="trocar-senha" class="cartao-acesso">
        <h2 class="cartao-acesso-titulo">Trocar senha</h2>
        <p class="texto-apoio"><?php echo $obrigatoria
            ? 'Este é o seu primeiro acesso. Para proteger a sua conta, crie uma senha nova antes de continuar.'
            : 'Digite a senha atual e a nova senha.'; ?></p>
        <?php if ($erros instanceof WP_Error && $erros->has_errors()) : ?>
            <div class="aviso-acesso aviso-erro" role="alert">
                <?php foreach ($erros->get_error_messages() as $m) : ?><p><?php echo esc_html($m); ?></p><?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form id="prh-senha" class="prh-form-senha" method="post" action="<?php echo esc_url(painel_rh_url_trocar_senha()); ?>">
            <?php wp_nonce_field('painel_rh_senha'); ?>
            <p>
                <label for="prh_atual"><?php echo $obrigatoria ? 'Senha atual (a que você recebeu)' : 'Senha atual'; ?></label>
                <input type="password" name="prh_atual" id="prh_atual" class="input" autocomplete="current-password" required>
            </p>
            <p>
                <label for="prh_nova">Nova senha (mínimo de <?php echo (int) PAINEL_RH_SENHA_MINIMO; ?> caracteres)</label>
                <input type="password" name="prh_nova" id="prh_nova" class="input" autocomplete="new-password" minlength="<?php echo (int) PAINEL_RH_SENHA_MINIMO; ?>" required>
            </p>
            <p>
                <label for="prh_repete">Repita a nova senha</label>
                <input type="password" name="prh_repete" id="prh_repete" class="input" autocomplete="new-password" required>
            </p>
            <p class="login-submit"><input type="submit" class="button button-primary" value="Salvar nova senha"></p>
        </form>
        <div class="cartao-acesso-acoes">
            <?php if (!$obrigatoria) : ?><a class="btn btn-claro" href="<?php echo esc_url(home_url('/')); ?>">Voltar</a><?php endif; ?>
            <a class="btn btn-claro" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">Sair</a>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

// Tela do WordPress (wp-login.php?action=painel_rh_senha), para sites sem a página inicial do plugin nem tema compatível
add_action('login_form_painel_rh_senha', function () {
    if (painel_rh_login_no_site()) {
        wp_safe_redirect(painel_rh_url_trocar_senha());
        exit;
    }
    if (!is_user_logged_in()) {
        wp_safe_redirect(wp_login_url(painel_rh_url_trocar_senha()));
        exit;
    }
    nocache_headers();
    $obrigatoria = painel_rh_precisa_trocar_senha();
    $erros = isset($_POST['prh_nova']) ? painel_rh_processar_troca_senha() : new WP_Error();

    $mensagem = $obrigatoria
        ? '<p class="message">Este é o seu primeiro acesso. Para proteger a sua conta, crie uma senha nova antes de continuar.</p>'
        : '<p class="message">Troque a sua senha.</p>';
    login_header('Trocar senha', $mensagem, $erros);
    ?>
    <form name="prh-senha" id="prh-senha" action="<?php echo esc_url(painel_rh_url_trocar_senha()); ?>" method="post">
        <?php wp_nonce_field('painel_rh_senha'); ?>
        <p>
            <label for="prh_atual"><?php echo $obrigatoria ? 'Senha atual (a que você recebeu)' : 'Senha atual'; ?></label>
            <input type="password" name="prh_atual" id="prh_atual" class="input" autocomplete="current-password" required>
        </p>
        <p>
            <label for="prh_nova">Nova senha (mínimo de <?php echo (int) PAINEL_RH_SENHA_MINIMO; ?> caracteres)</label>
            <input type="password" name="prh_nova" id="prh_nova" class="input" autocomplete="new-password" minlength="<?php echo (int) PAINEL_RH_SENHA_MINIMO; ?>" required>
        </p>
        <p>
            <label for="prh_repete">Repita a nova senha</label>
            <input type="password" name="prh_repete" id="prh_repete" class="input" autocomplete="new-password" required>
        </p>
        <p class="submit">
            <input type="submit" class="button button-primary button-large" value="Salvar nova senha">
        </p>
    </form>
    <p id="nav"><a href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">Sair</a></p>
    <?php
    login_footer('prh_atual');
    exit;
});

/* ---------- Login dentro do site (1.5.0+) ----------
 * Com a página inicial do plugin ou um tema compatível, quem abre a tela de login do WordPress (wp-login.php)
 * vai para o cartão de login da página inicial. O envio do formulário, a saída e "esqueci a senha" continuam
 * no WordPress, que devolve a pessoa para o site.
 */

// Links de login (wp_login_url, "Entrar", acesso ao WP Admin sem login) apontam para a página inicial.
add_filter('login_url', function ($url, $redirect) {
    if (!painel_rh_login_no_site()) {
        return $url;
    }
    $destino = home_url('/');
    if ($redirect) {
        $destino = add_query_arg('redirect_to', rawurlencode($redirect), $destino);
    }
    return $destino . '#entrar';
}, 10, 2);

// Quem abrir wp-login.php direto (sem enviar o formulário) vai para o cartão de login do site.
add_action('login_init', function () {
    if (!painel_rh_login_no_site() || $_SERVER['REQUEST_METHOD'] !== 'GET' || !empty($_REQUEST['interim-login'])) {
        return;
    }
    $acao = isset($_REQUEST['action']) ? sanitize_key($_REQUEST['action']) : 'login';
    if ($acao !== 'login' && $acao !== '') {
        return; // logout, lostpassword, rp, confirm_admin_email… seguem no WordPress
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

// Sair sem destino escolhido volta para a página inicial
add_filter('logout_redirect', function ($destino, $pedido) {
    return (painel_rh_login_no_site() && $pedido === '') ? add_query_arg('loggedout', '1', home_url('/')) : $destino;
}, 10, 2);

/** Para onde ir depois de entrar pelo cartão: o redirect_to da URL (se for do site) ou $padrao. */
function painel_rh_destino_login($padrao) {
    if (!empty($_GET['redirect_to'])) {
        return wp_validate_redirect(wp_unslash($_GET['redirect_to']), $padrao);
    }
    return $padrao;
}
