<?php
/**
 * Perfis de usuário (roles) do Painel de RH:
 *   - "Funcionário" (funcionario): entra no site e vê só as próprias provas. Não entra no WP Admin.
 *   - "Analista de RH" (analista_rh): usa o Painel de RH (no site e no WP Admin), sem ser administrador.
 *
 * Capacidades próprias:
 *   - painel_rh_usar        abre o Painel de RH (Analista de RH e Administrador)
 *   - painel_rh_ver_provas  vê a área "Minhas provas" (Funcionário)
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Versão dos perfis: suba quando mudar as capacidades abaixo, para o plugin refazer os perfis sozinho. */
define('PAINEL_RH_PERFIS_VERSAO', '1');

function painel_rh_criar_perfis() {
    // remove_role + add_role garante que as capacidades fiquem exatamente como estão aqui
    remove_role('funcionario');
    add_role('funcionario', 'Funcionário', array(
        'read'                 => true,
        'painel_rh_ver_provas' => true,
    ));

    remove_role('analista_rh');
    add_role('analista_rh', 'Analista de RH', array(
        'read'           => true,
        'painel_rh_usar' => true,
    ));

    $admin = get_role('administrator');
    if ($admin) {
        $admin->add_cap('painel_rh_usar');
    }
    update_option('painel_rh_perfis_versao', PAINEL_RH_PERFIS_VERSAO);
}

register_activation_hook(PAINEL_RH_ARQUIVO, 'painel_rh_criar_perfis');

// Atualizar o plugin pelo .zip não roda a ativação: confere a versão dos perfis a cada carga.
add_action('init', function () {
    if (get_option('painel_rh_perfis_versao') !== PAINEL_RH_PERFIS_VERSAO) {
        painel_rh_criar_perfis();
    }
});

/** O usuário é "só funcionário" (não usa o painel nem edita conteúdo)? Esse não entra no WP Admin. */
function painel_rh_so_funcionario($usuario = null) {
    $usuario = $usuario ?: wp_get_current_user();
    if (!$usuario || !$usuario->exists() || !in_array('funcionario', (array) $usuario->roles, true)) {
        return false;
    }
    return !user_can($usuario, 'painel_rh_usar') && !user_can($usuario, 'edit_posts');
}

// Funcionário não vê a barra preta do WordPress nem entra no WP Admin (volta para a página inicial).
add_filter('show_admin_bar', function ($mostrar) {
    return painel_rh_so_funcionario() ? false : $mostrar;
});

add_action('admin_init', function () {
    if (wp_doing_ajax() || !painel_rh_so_funcionario()) {
        return;
    }
    wp_safe_redirect(home_url('/'));
    exit;
});

// Depois de entrar: funcionário vai para a página inicial (onde ficam as provas dele).
add_filter('login_redirect', function ($destino, $pedido, $usuario) {
    if ($usuario instanceof WP_User && painel_rh_so_funcionario($usuario)) {
        $admin = admin_url();
        if ($destino === '' || strpos($destino, $admin) === 0) {
            return home_url('/');
        }
    }
    return $destino;
}, 10, 3);

// Login pelo CPF digitado com pontos e traço (123.456.789-00): vira só números, que é o nome de usuário.
add_action('wp_authenticate', function (&$login) {
    if (is_string($login) && preg_match('/^\d{3}\.\d{3}\.\d{3}-\d{2}$/', trim($login))) {
        $login = preg_replace('/\D/', '', $login);
    }
}, 1);
