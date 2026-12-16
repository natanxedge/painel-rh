<?php
/**
 * Usuários > Criar pela planilha: cria um usuário "Funcionário" para cada colaborador da aba Colaboradores.
 *
 *   Login: CPF só com números (123.456.789-00 → 12345678900)
 *   Senha inicial: primeiro nome com a inicial maiúscula + "@" + ano de nascimento (ex.: Maria@1990)
 *
 * A planilha é lida pelo mesmo Apps Script do painel (ação "listar"), então o Code.gs não muda.
 * Nenhum CPF ou senha fica gravado no plugin. A senha inicial não é mostrada na tela: segue a regra acima.
 * Todo usuário criado aqui é obrigado a trocar a senha no primeiro acesso (includes/senha.php).
 * Quem já tem usuário (mesmo login) é pulado: a senha dele não é mexida.
 */

if (!defined('ABSPATH')) {
    exit;
}

define('PAINEL_RH_META_COLABORADOR', 'painel_rh_colaborador_id');

/** Nomes das colunas da aba Colaboradores. Dá para trocar pelo filtro "painel_rh_colunas_usuarios". */
function painel_rh_colunas_usuarios() {
    return apply_filters('painel_rh_colunas_usuarios', array(
        'aba'        => 'Colaboradores',
        'id'         => 'ID_Colaborador',
        'nome'       => 'Nome Completo',
        'cpf'        => 'CPF',
        'nascimento' => 'Data Nascimento',
        'email'      => 'Email Corporativo',
        'status'     => 'Status',
    ));
}

/** "Maria" a partir de "maria aparecida da silva" (mantém acentos). */
function painel_rh_primeiro_nome($nome_completo) {
    $partes = preg_split('/\s+/u', trim((string) $nome_completo));
    $primeiro = $partes[0] ?? '';
    if ($primeiro === '') {
        return '';
    }
    $primeiro = mb_strtolower($primeiro, 'UTF-8');
    return mb_strtoupper(mb_substr($primeiro, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($primeiro, 1, null, 'UTF-8');
}

/** Ano com 4 dígitos de "14/03/1988", "1988-03-14" ou "14-03-1988". Vazio se não reconhecer. */
function painel_rh_ano_nascimento($data) {
    $data = trim((string) $data);
    if (preg_match('/^\d{1,2}[\/.\-]\d{1,2}[\/.\-](\d{4})$/', $data, $m) || preg_match('/^(\d{4})-\d{1,2}-\d{1,2}/', $data, $m)) {
        $ano = (int) $m[1];
        return ($ano >= 1900 && $ano <= (int) gmdate('Y')) ? (string) $ano : '';
    }
    return '';
}

/** CPF só com números (11 dígitos). Completa zeros à esquerda que a planilha possa ter perdido. Vazio se inválido. */
function painel_rh_cpf_numeros($cpf) {
    $n = preg_replace('/\D/', '', (string) $cpf);
    if (strlen($n) >= 9 && strlen($n) < 11) {
        $n = str_pad($n, 11, '0', STR_PAD_LEFT);
    }
    return strlen($n) === 11 ? $n : '';
}

/** CPF com o meio escondido, para mostrar na tela: 123.***.***-00 */
function painel_rh_cpf_mascarado($n) {
    return substr($n, 0, 3) . '.***.***-' . substr($n, 9, 2);
}

/**
 * Lê a aba Colaboradores e monta a lista do que fazer com cada linha.
 * Cada item: nome, cpf (números), id, email, status, situacao (criar | existe | pular | erro), motivo, senha (só para criar).
 */
function painel_rh_planejar_usuarios($incluir_desligados) {
    $col = painel_rh_colunas_usuarios();
    $dados = painel_rh_chamar_apps_script(array('acao' => 'listar', 'tela' => $col['aba']));
    if (is_wp_error($dados)) {
        return $dados;
    }
    if (empty($dados['sucesso'])) {
        return new WP_Error('painel_rh', $dados['mensagem'] ?? 'O Apps Script não conseguiu ler a aba ' . $col['aba'] . '.');
    }

    $cab = array_map('trim', (array) ($dados['headers'] ?? array()));
    $pos = array();
    foreach ($col as $chave => $nome) {
        $pos[$chave] = array_search($nome, $cab, true);
    }
    foreach (array('nome', 'cpf', 'nascimento') as $obrigatoria) {
        if ($pos[$obrigatoria] === false) {
            return new WP_Error('painel_rh', 'A aba ' . $col['aba'] . ' não tem a coluna "' . $col[$obrigatoria] . '".');
        }
    }

    $lista = array();
    $vistos = array();
    foreach ((array) ($dados['rows'] ?? array()) as $linha) {
        $v = (array) ($linha['values'] ?? array());
        $pega = function ($chave) use ($v, $pos) {
            return $pos[$chave] === false ? '' : trim((string) ($v[$pos[$chave]] ?? ''));
        };
        $item = array(
            'nome'   => $pega('nome'),
            'cpf'    => painel_rh_cpf_numeros($pega('cpf')),
            'id'     => $pega('id'),
            'email'  => sanitize_email($pega('email')),
            'status' => $pega('status'),
            'situacao' => 'criar',
            'motivo' => '',
            'senha'  => '',
        );
        $primeiro = painel_rh_primeiro_nome($item['nome']);
        $ano = painel_rh_ano_nascimento($pega('nascimento'));

        if ($item['nome'] === '' && $item['cpf'] === '') {
            continue;
        }
        if (!$incluir_desligados && preg_match('/deslig|inativ/i', $item['status'])) {
            $item['situacao'] = 'pular';
            $item['motivo'] = 'Status: ' . $item['status'];
        } elseif ($item['cpf'] === '') {
            $item['situacao'] = 'erro';
            $item['motivo'] = 'CPF vazio ou inválido';
        } elseif ($primeiro === '') {
            $item['situacao'] = 'erro';
            $item['motivo'] = 'Sem nome';
        } elseif ($ano === '') {
            $item['situacao'] = 'erro';
            $item['motivo'] = 'Data de nascimento vazia ou em formato desconhecido';
        } elseif (isset($vistos[$item['cpf']])) {
            $item['situacao'] = 'erro';
            $item['motivo'] = 'CPF repetido na planilha';
        } elseif (username_exists($item['cpf'])) {
            $item['situacao'] = 'existe';
            $item['motivo'] = 'Já tem usuário (senha mantida)';
        } else {
            $item['senha'] = $primeiro . '@' . $ano;
        }
        if ($item['cpf'] !== '') {
            $vistos[$item['cpf']] = true;
        }
        $lista[] = $item;
    }
    return $lista;
}

/** Cria o usuário Funcionário de um item "criar". Devolve o ID ou WP_Error. */
function painel_rh_criar_usuario_funcionario(array $item) {
    $partes = preg_split('/\s+/u', $item['nome']);
    array_shift($partes);
    $primeiro = painel_rh_primeiro_nome($item['nome']);
    $email = ($item['email'] !== '' && is_email($item['email']) && !email_exists($item['email'])) ? $item['email'] : '';

    $id = wp_insert_user(array(
        'user_login'   => $item['cpf'],
        'user_pass'    => $item['senha'],
        'user_email'   => $email,
        'display_name' => $item['nome'],
        'nickname'     => $primeiro,
        'first_name'   => $primeiro,
        'last_name'    => implode(' ', $partes),
        'role'         => 'funcionario',
    ));
    if (is_wp_error($id)) {
        return $id;
    }
    update_user_meta($id, PAINEL_RH_META_TROCAR, '1');
    if ($item['id'] !== '') {
        update_user_meta($id, PAINEL_RH_META_COLABORADOR, $item['id']);
    }
    return $id;
}

add_action('admin_menu', function () {
    add_users_page('Criar usuários pela planilha', 'Criar pela planilha', 'create_users', 'painel-rh-usuarios', 'painel_rh_tela_usuarios');
});

function painel_rh_tela_usuarios() {
    if (!current_user_can('create_users')) {
        wp_die('Você não pode criar usuários.');
    }
    $incluir = !empty($_POST['prh_desligados']);
    $acao = isset($_POST['prh_acao']) ? sanitize_key($_POST['prh_acao']) : '';
    $lista = null;
    $resultado = null;

    if ($acao === 'ler' || $acao === 'criar') {
        check_admin_referer('painel_rh_usuarios');
        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }
        // Sempre lê a planilha de novo no servidor: nada do que é criado vem do navegador
        $lista = painel_rh_planejar_usuarios($incluir);
        if (!is_wp_error($lista) && $acao === 'criar') {
            $resultado = array('criados' => 0, 'falhas' => array());
            foreach ($lista as &$item) {
                if ($item['situacao'] !== 'criar') {
                    continue;
                }
                $r = painel_rh_criar_usuario_funcionario($item);
                if (is_wp_error($r)) {
                    $item['situacao'] = 'erro';
                    $item['motivo'] = $r->get_error_message();
                    $resultado['falhas'][] = $item['nome'];
                } else {
                    $item['situacao'] = 'criado';
                    $resultado['criados']++;
                }
            }
            unset($item);
        }
    }

    $rotulos = array(
        'criar'  => array('Será criado', '#2271b1'),
        'criado' => array('Criado', '#008a20'),
        'existe' => array('Já existe', '#646970'),
        'pular'  => array('Pulado', '#646970'),
        'erro'   => array('Erro', '#d63638'),
    );
    $a_criar = is_array($lista) ? count(array_filter($lista, function ($i) { return $i['situacao'] === 'criar'; })) : 0;
    ?>
    <div class="wrap">
        <h1>Criar usuários pela planilha</h1>
        <p>Cria um usuário com o perfil <strong>Funcionário</strong> para cada colaborador da aba <strong><?php echo esc_html(painel_rh_colunas_usuarios()['aba']); ?></strong>.</p>
        <ul style="list-style:disc;margin-left:20px">
            <li><strong>Login:</strong> CPF só com números. Na tela de entrada a pessoa também pode digitar o CPF com pontos e traço.</li>
            <li><strong>Senha inicial:</strong> primeiro nome com a inicial maiúscula + <code>@</code> + ano de nascimento com 4 dígitos (ex.: <code>Maria@1990</code>). Acentos do nome são mantidos.</li>
            <li><strong>Primeiro acesso:</strong> a pessoa é obrigada a criar uma senha nova antes de usar o site, porque a senha inicial é fácil de adivinhar.</li>
            <li>Quem já tem usuário com aquele CPF é pulado e a senha dele não muda. Os usuários são ligados ao colaborador pelo ID da planilha, para mostrar as provas de cada um.</li>
        </ul>

        <?php if (is_wp_error($lista)) : ?>
            <div class="notice notice-error"><p><?php echo esc_html($lista->get_error_message()); ?></p></div>
        <?php endif; ?>
        <?php if ($resultado) : ?>
            <div class="notice notice-success"><p>
                <?php echo esc_html(sprintf(_n('%d usuário criado.', '%d usuários criados.', $resultado['criados']), $resultado['criados'])); ?>
                <?php if ($resultado['falhas']) { echo ' ' . esc_html(sprintf('%d com erro (veja a tabela).', count($resultado['falhas']))); } ?>
                Avise cada funcionário do login e da senha inicial: ele vai trocar a senha no primeiro acesso.
            </p></div>
        <?php endif; ?>

        <form method="post">
            <?php wp_nonce_field('painel_rh_usuarios'); ?>
            <p>
                <label><input type="checkbox" name="prh_desligados" value="1" <?php checked($incluir); ?>> Incluir colaboradores com status Desligado</label>
            </p>
            <p>
                <button type="submit" name="prh_acao" value="ler" class="button">Ler planilha</button>
                <?php if ($a_criar > 0 && !$resultado) : ?>
                    <button type="submit" name="prh_acao" value="criar" class="button button-primary"
                            onclick="return confirm('Criar <?php echo (int) $a_criar; ?> usuário(s) agora?');">
                        Criar <?php echo (int) $a_criar; ?> usuário(s)
                    </button>
                <?php endif; ?>
            </p>
        </form>

        <?php if (is_array($lista)) : ?>
            <?php if (!$lista) : ?>
                <p>A aba não tem colaboradores.</p>
            <?php else : ?>
                <table class="widefat striped" style="max-width:960px">
                    <thead><tr><th>Colaborador</th><th>Login (CPF)</th><th>Status na planilha</th><th>Situação</th></tr></thead>
                    <tbody>
                    <?php foreach ($lista as $item) : $r = $rotulos[$item['situacao']]; ?>
                        <tr>
                            <td><?php echo esc_html($item['nome']); ?><?php if ($item['id'] !== '') : ?> <span class="description">(<?php echo esc_html($item['id']); ?>)</span><?php endif; ?></td>
                            <td><code><?php echo $item['cpf'] !== '' ? esc_html(painel_rh_cpf_mascarado($item['cpf'])) : '—'; ?></code></td>
                            <td><?php echo esc_html($item['status']); ?></td>
                            <td><strong style="color:<?php echo esc_attr($r[1]); ?>"><?php echo esc_html($r[0]); ?></strong>
                                <?php if ($item['motivo'] !== '') : ?><br><span class="description"><?php echo esc_html($item['motivo']); ?></span><?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <?php
}
