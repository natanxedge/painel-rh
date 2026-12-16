<?php
/**
 * Rota REST que repassa as chamadas do painel para o Apps Script.
 * A chave de acesso é colocada aqui, no servidor: o navegador nunca a vê.
 *
 *   POST /wp-json/painel-rh/v1/api   { acao: "menu" | "listar" | "salvar", tela?, id?, registro? }
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('rest_api_init', function () {
    register_rest_route('painel-rh/v1', '/api', array(
        'methods'             => 'POST',
        'callback'            => 'painel_rh_rest_api',
        'permission_callback' => 'painel_rh_usuario_pode',
    ));

    // Botão "Testar conexão" da tela de configurações
    register_rest_route('painel-rh/v1', '/testar', array(
        'methods'             => 'POST',
        'callback'            => function () {
            return painel_rh_resposta(painel_rh_chamar_apps_script(array('acao' => 'menu')));
        },
        'permission_callback' => function () {
            return current_user_can('manage_options');
        },
    ));
});

function painel_rh_rest_api(WP_REST_Request $req) {
    $acao = (string) $req->get_param('acao');
    $corpo = array('acao' => $acao);

    if ($acao === 'listar' || $acao === 'salvar') {
        $tela = (string) $req->get_param('tela');
        $telas = (array) (painel_rh_config_tela()['telas'] ?? array());
        if (!array_key_exists($tela, $telas)) {
            return painel_rh_resposta(new WP_Error('painel_rh', 'Tela desconhecida: ' . $tela));
        }
        $corpo['tela'] = $tela;
    }

    if ($acao === 'salvar') {
        $registro = $req->get_param('registro');
        if (!is_array($registro)) {
            $registro = array();
        }
        $limpo = array();
        foreach ($registro as $coluna => $valor) {
            if (is_scalar($valor) || $valor === null) {
                $limpo[(string) $coluna] = (string) $valor;
            }
        }
        $corpo['id'] = (string) $req->get_param('id');
        $corpo['registro'] = (object) $limpo;
    } elseif (!in_array($acao, array('menu', 'listar'), true)) {
        return painel_rh_resposta(new WP_Error('painel_rh', 'Ação desconhecida.'));
    }

    return painel_rh_resposta(painel_rh_chamar_apps_script($corpo));
}

/** Converte o resultado em resposta REST no mesmo formato do Apps Script. */
function painel_rh_resposta($resultado) {
    if (is_wp_error($resultado)) {
        return new WP_REST_Response(array('sucesso' => false, 'mensagem' => $resultado->get_error_message()), 200);
    }
    return new WP_REST_Response($resultado, 200);
}

/**
 * Faz o POST no Apps Script. O Google responde com um redirecionamento (302)
 * para o resultado, que precisa ser buscado com GET; por isso o redirecionamento
 * é seguido à mão.
 */
function painel_rh_chamar_apps_script(array $corpo) {
    $op = painel_rh_opcoes();
    if ($op['api_url'] === '') {
        return new WP_Error('painel_rh', 'Falta configurar a URL do Apps Script em Configurações > Painel de RH.');
    }
    if ($op['chave'] === '') {
        return new WP_Error('painel_rh', 'Falta configurar a chave de acesso em Configurações > Painel de RH.');
    }

    $corpo['chave'] = $op['chave'];
    $resp = wp_remote_post($op['api_url'], array(
        'headers'     => array('Content-Type' => 'text/plain; charset=utf-8'),
        'body'        => wp_json_encode($corpo),
        'timeout'     => 30,
        'redirection' => 0,
    ));
    if (is_wp_error($resp)) {
        return new WP_Error('painel_rh', 'Não foi possível falar com o Apps Script: ' . $resp->get_error_message());
    }

    $codigo = wp_remote_retrieve_response_code($resp);
    $destino = wp_remote_retrieve_header($resp, 'location');
    if ($codigo >= 300 && $codigo < 400 && $destino) {
        $resp = wp_remote_get($destino, array('timeout' => 30));
        if (is_wp_error($resp)) {
            return new WP_Error('painel_rh', 'Não foi possível ler a resposta do Apps Script: ' . $resp->get_error_message());
        }
        $codigo = wp_remote_retrieve_response_code($resp);
    }

    $dados = json_decode(wp_remote_retrieve_body($resp), true);
    if (!is_array($dados)) {
        return new WP_Error('painel_rh', 'O Apps Script não respondeu em JSON (código ' . $codigo . '). Confira a URL e se a implantação está como "Qualquer pessoa".');
    }
    if (!empty($dados['chaveInvalida'])) {
        return new WP_Error('painel_rh', 'A chave de acesso configurada no WordPress não confere com a CHAVE_ACESSO do Apps Script.');
    }
    return $dados;
}
