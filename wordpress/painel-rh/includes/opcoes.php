<?php
/**
 * Leitura das opções salvas e regra de quem pode usar o painel.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Configuração da tela (telas, colunas, status…) que vem com o plugin. */
function painel_rh_config_padrao() {
    static $padrao = null;
    if ($padrao === null) {
        $json = file_get_contents(PAINEL_RH_DIR . 'config-padrao.json');
        $padrao = json_decode($json, true) ?: array();
    }
    return $padrao;
}

/** Opções salvas no banco, completadas com os valores padrão. */
function painel_rh_opcoes() {
    $salvas = get_option(PAINEL_RH_OPCAO, array());
    return wp_parse_args(is_array($salvas) ? $salvas : array(), array(
        'api_url'  => '',
        'chave'    => '',
        'perfis'   => array('administrator'),
        'config'   => '', // JSON avançado; vazio = config-padrao.json
    ));
}

/** Configuração da tela em uso: a avançada salva, ou a padrão. */
function painel_rh_config_tela() {
    $op = painel_rh_opcoes();
    if ($op['config'] !== '') {
        $c = json_decode($op['config'], true);
        if (is_array($c)) {
            return array_replace(painel_rh_config_padrao(), $c);
        }
    }
    return painel_rh_config_padrao();
}

/**
 * O usuário atual pode abrir o painel? Administradores e o perfil "Analista de RH" (capacidade painel_rh_usar)
 * sempre podem; os outros perfis, se marcados em Configurações > Painel de RH. Quem ainda precisa trocar a senha
 * do primeiro acesso não pode, até trocar.
 */
function painel_rh_usuario_pode() {
    if (!is_user_logged_in() || painel_rh_precisa_trocar_senha()) {
        return false;
    }
    if (current_user_can('manage_options') || current_user_can('painel_rh_usar')) {
        return true;
    }
    $usuario = wp_get_current_user();
    $perfis = (array) painel_rh_opcoes()['perfis'];
    return (bool) array_intersect($perfis, (array) $usuario->roles);
}
