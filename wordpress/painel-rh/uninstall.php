<?php
// Ao excluir o plugin, apaga a URL, a chave e as configurações salvas.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}
delete_option('painel_rh_config');
delete_option('painel_rh_perfis_versao');
delete_option('painel_rh_inicio_versao');
