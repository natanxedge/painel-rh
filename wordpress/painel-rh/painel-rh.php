<?php
/**
 * Plugin Name:       Painel de RH
 * Description:       Painel de RH ligado à planilha do Google (Apps Script). Configure a URL e a chave em Configurações > Painel de RH e use o shortcode [painel_rh] numa página.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            natan
 * License:           GPL-2.0-or-later
 * Text Domain:       painel-rh
 */

if (!defined('ABSPATH')) {
    exit;
}

define('PAINEL_RH_VERSAO', '1.1.0');
define('PAINEL_RH_ARQUIVO', __FILE__);
define('PAINEL_RH_DIR', plugin_dir_path(__FILE__));
define('PAINEL_RH_URL', plugin_dir_url(__FILE__));
define('PAINEL_RH_OPCAO', 'painel_rh_config');

require_once PAINEL_RH_DIR . 'includes/opcoes.php';
require_once PAINEL_RH_DIR . 'includes/configuracoes.php';
require_once PAINEL_RH_DIR . 'includes/api.php';
require_once PAINEL_RH_DIR . 'includes/pagina.php';

// Link "Configurações" na lista de plugins
add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
    array_unshift($links, '<a href="' . esc_url(admin_url('options-general.php?page=painel-rh')) . '">Configurações</a>');
    return $links;
});
