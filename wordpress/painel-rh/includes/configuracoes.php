<?php
/**
 * Tela Configurações > Painel de RH no WP Admin.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('admin_menu', function () {
    add_options_page('Painel de RH', 'Painel de RH', 'manage_options', 'painel-rh', 'painel_rh_tela_configuracoes');
});

add_action('admin_init', function () {
    register_setting('painel_rh', PAINEL_RH_OPCAO, array(
        'type'              => 'array',
        'sanitize_callback' => 'painel_rh_limpar_opcoes',
        'default'           => array(),
    ));
});

/** Valida o que veio do formulário antes de salvar. */
function painel_rh_limpar_opcoes($novo) {
    $atual = painel_rh_opcoes();
    $novo = is_array($novo) ? $novo : array();
    $saida = $atual;

    // URL do Apps Script
    $url = esc_url_raw(trim((string) ($novo['api_url'] ?? '')));
    if ($url !== '' && !preg_match('#^https://script\.google(usercontent)?\.com/#', $url)) {
        add_settings_error(PAINEL_RH_OPCAO, 'url', 'A URL precisa ser do Apps Script (https://script.google.com/…/exec).');
    } else {
        $saida['api_url'] = $url;
    }

    // Chave: em branco mantém a atual; marcar "apagar" remove
    if (!empty($novo['apagar_chave'])) {
        $saida['chave'] = '';
    } elseif (isset($novo['chave']) && trim((string) $novo['chave']) !== '') {
        $saida['chave'] = trim(wp_unslash((string) $novo['chave']));
    }

    // Perfis com acesso
    $validos = array_keys(wp_roles()->get_names());
    $saida['perfis'] = array_values(array_intersect((array) ($novo['perfis'] ?? array()), $validos));

    // Configuração avançada (JSON)
    $json = trim(wp_unslash((string) ($novo['config'] ?? '')));
    if ($json === '') {
        $saida['config'] = '';
    } else {
        $c = json_decode($json, true);
        if (!is_array($c) || empty($c['telas']) || !is_array($c['telas'])) {
            add_settings_error(PAINEL_RH_OPCAO, 'config', 'A configuração avançada não foi salva: o JSON é inválido ou não tem "telas".');
        } elseif ($c == painel_rh_config_padrao()) {
            $saida['config'] = '';
        } else {
            $saida['config'] = wp_json_encode($c, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }

    return $saida;
}

function painel_rh_tela_configuracoes() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $op = painel_rh_opcoes();
    $nome = PAINEL_RH_OPCAO;
    $config = wp_json_encode(painel_rh_config_tela(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $pagina_admin = admin_url('admin.php?page=painel-rh-painel');

    wp_enqueue_script('painel-rh-config', PAINEL_RH_URL . 'assets/configuracoes.js', array(), PAINEL_RH_VERSAO, true);
    wp_add_inline_script('painel-rh-config', 'window.PAINEL_RH_TESTE = ' . wp_json_encode(array(
        'url'   => rest_url('painel-rh/v1/testar'),
        'nonce' => wp_create_nonce('wp_rest'),
    )) . ';', 'before');
    ?>
    <div class="wrap">
        <h1>Painel de RH</h1>
        <p>
            Usuários dos funcionários: <a href="<?php echo esc_url(admin_url('users.php?page=painel-rh-usuarios')); ?>">Usuários &gt; Criar pela planilha</a>.
        </p>
        <p>
            O painel aparece no menu <a href="<?php echo esc_url($pagina_admin); ?>"><strong>Painel de RH</strong></a> do WP Admin
            e em qualquer página onde você colocar o shortcode <code>[painel_rh]</code>.
            Só usuários logados com um dos perfis marcados abaixo conseguem ver.
        </p>

        <form method="post" action="options.php">
            <?php settings_fields('painel_rh'); ?>
            <h2 class="title">Conexão com a planilha</h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="prh-url">URL do Apps Script</label></th>
                    <td>
                        <input type="url" id="prh-url" class="large-text code" name="<?php echo esc_attr($nome); ?>[api_url]"
                               value="<?php echo esc_attr($op['api_url']); ?>" placeholder="https://script.google.com/macros/s/…/exec">
                        <p class="description">Em Apps Script: Implantar &gt; Gerenciar implantações. Copie a URL do App da Web (termina em <code>/exec</code>).</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="prh-chave">Chave de acesso</label></th>
                    <td>
                        <input type="password" id="prh-chave" class="regular-text" autocomplete="new-password"
                               name="<?php echo esc_attr($nome); ?>[chave]"
                               placeholder="<?php echo $op['chave'] !== '' ? 'Chave salva. Digite só para trocar.' : 'Mesmo valor de CHAVE_ACESSO'; ?>">
                        <?php if ($op['chave'] !== '') : ?>
                            <label style="margin-left:8px"><input type="checkbox" name="<?php echo esc_attr($nome); ?>[apagar_chave]" value="1"> Apagar a chave salva</label>
                        <?php endif; ?>
                        <p class="description">
                            O mesmo valor de <code>CHAVE_ACESSO</code> nas Propriedades do script.
                            Ela fica só no servidor do WordPress: o navegador de quem usa o painel nunca recebe a chave.
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Testar</th>
                    <td>
                        <button type="button" class="button" id="prh-testar">Testar conexão</button>
                        <span id="prh-teste-resultado" style="margin-left:8px"></span>
                        <p class="description">Usa a URL e a chave já salvas. Salve antes de testar.</p>
                    </td>
                </tr>
            </table>

            <h2 class="title">Quem pode usar o painel</h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">Perfis com acesso</th>
                    <td>
                        <fieldset>
                            <?php foreach (wp_roles()->get_names() as $perfil => $rotulo) :
                                if ($perfil === 'funcionario') {
                                    continue; // Funcionário vê só as próprias provas, nunca o painel
                                }
                                $admin = in_array($perfil, array('administrator', 'analista_rh'), true); ?>
                                <label style="display:block;margin-bottom:4px">
                                    <input type="checkbox" name="<?php echo esc_attr($nome); ?>[perfis][]" value="<?php echo esc_attr($perfil); ?>"
                                        <?php checked($admin || in_array($perfil, (array) $op['perfis'], true)); ?> <?php disabled($admin); ?>>
                                    <?php echo esc_html(translate_user_role($rotulo)); ?>
                                    <?php if ($admin) : ?><span class="description">(sempre tem acesso)</span><?php endif; ?>
                                </label>
                            <?php endforeach; ?>
                        </fieldset>
                        <p class="description">Quem tem acesso pode ver e editar os dados da planilha (inclui CPF e telefone).
                            O perfil <strong>Funcionário</strong> não aparece aqui: ele só vê as próprias provas.</p>
                    </td>
                </tr>
            </table>

            <h2 class="title">Avançado</h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="prh-config">Telas e colunas (JSON)</label></th>
                    <td>
                        <textarea id="prh-config" class="large-text code" rows="16" name="<?php echo esc_attr($nome); ?>[config]"><?php echo esc_textarea($config); ?></textarea>
                        <p class="description">
                            Nomes das telas no menu, tipos de coluna (status, telefone, email, longo), cores de status e DDI do WhatsApp.
                            Apague todo o texto e salve para voltar ao padrão.
                        </p>
                    </td>
                </tr>
            </table>

            <?php submit_button('Salvar configurações'); ?>
        </form>
    </div>
    <?php
}
