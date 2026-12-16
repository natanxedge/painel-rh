<?php
/**
 * Troca de senha, obrigatória no primeiro acesso dos usuários criados pela planilha.
 *
 * A senha inicial (Nome@ano) é fácil de adivinhar por quem conhece a pessoa. Por isso, todo usuário criado pelo
 * botão "Criar usuários pela planilha" recebe a marca "painel_rh_trocar_senha" e, enquanto não trocar a senha,
 * qualquer página do site ou do WP Admin leva à tela de troca e o Painel de RH fica bloqueado.
 *
 * A tela fica em wp-login.php?action=painel_rh_senha (no visual da tela de login do WordPress, com qualquer tema).
 * Também serve para o funcionário trocar a senha quando quiser (link "Trocar senha" no perfil do tema Fang).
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

function painel_rh_url_trocar_senha() {
    return add_query_arg('action', 'painel_rh_senha', wp_login_url());
}

/** Leva à troca de senha quem ainda precisa trocar (site e WP Admin). */
function painel_rh_exigir_troca() {
    if (!is_user_logged_in() || !painel_rh_precisa_trocar_senha() || wp_doing_ajax() || wp_doing_cron()) {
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

// A tela de troca de senha
add_action('login_form_painel_rh_senha', function () {
    if (!is_user_logged_in()) {
        wp_safe_redirect(wp_login_url(painel_rh_url_trocar_senha()));
        exit;
    }
    nocache_headers();
    $usuario = wp_get_current_user();
    $obrigatoria = painel_rh_precisa_trocar_senha($usuario->ID);
    $erros = new WP_Error();

    if (isset($_POST['prh_nova'])) {
        check_admin_referer('painel_rh_senha');
        $atual = (string) wp_unslash($_POST['prh_atual'] ?? '');
        $nova = (string) wp_unslash($_POST['prh_nova']);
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
        if ($nova !== '' && strpos($nova, '\\') !== false) {
            $erros->add('barra', 'A senha não pode ter o caractere \\.');
        }

        if (!$erros->has_errors()) {
            // wp_update_user troca a senha e renova o login de quem está trocando a própria senha
            $r = wp_update_user(array('ID' => $usuario->ID, 'user_pass' => $nova));
            if (is_wp_error($r)) {
                $erros->add('salvar', $r->get_error_message());
            } else {
                delete_user_meta($usuario->ID, PAINEL_RH_META_TROCAR);
                $destino = painel_rh_so_funcionario($usuario) ? home_url('/') : admin_url();
                wp_safe_redirect(add_query_arg('senha', 'trocada', $destino));
                exit;
            }
        }
    }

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
