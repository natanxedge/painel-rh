<?php
/**
 * "Minhas provas": área do funcionário logado com as provas que são dele.
 *
 * As provas ainda não existem: esta é só a estrutura. Quando elas forem feitas, basta responder ao filtro
 * "painel_rh_provas_do_usuario" com a lista de provas do usuário (ele chega com o ID do colaborador na planilha,
 * gravado quando o usuário é criado em Usuários > Criar pela planilha).
 *
 *   add_filter('painel_rh_provas_do_usuario', function ($provas, $usuario, $colaborador_id) {
 *       // $provas[] = array('titulo' => 'Prova de integração', 'descricao' => 'Até 20/12', 'url' => '…', 'situacao' => 'Pendente');
 *       return $provas;
 *   }, 10, 3);
 *
 * Onde aparece: shortcode [painel_rh_minhas_provas] em qualquer página, e na página inicial do tema Fang 1.3.0+.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Provas do usuário (lista vazia enquanto as provas não forem implementadas). */
function painel_rh_provas_do_usuario($usuario = null) {
    $usuario = $usuario ?: wp_get_current_user();
    if (!$usuario || !$usuario->exists()) {
        return array();
    }
    $colaborador = (string) get_user_meta($usuario->ID, PAINEL_RH_META_COLABORADOR, true);
    $provas = apply_filters('painel_rh_provas_do_usuario', array(), $usuario, $colaborador);
    return is_array($provas) ? $provas : array();
}

/** HTML da área "Minhas provas". Usa as classes do tema Fang (cartões); com outro tema, fica com o estilo do tema. */
function painel_rh_html_minhas_provas() {
    if (!is_user_logged_in()) {
        return '<p class="prh-aviso-acesso">Entre no site para ver as suas provas. <a href="' . esc_url(wp_login_url(get_permalink() ?: home_url('/'))) . '">Fazer login</a></p>';
    }
    if (!current_user_can('painel_rh_ver_provas')) {
        return '';
    }
    $provas = painel_rh_provas_do_usuario();
    ob_start();
    ?>
    <section class="minhas-provas" aria-labelledby="minhas-provas-titulo">
        <h2 id="minhas-provas-titulo" class="minhas-provas-titulo">Minhas provas</h2>
        <?php if (!$provas) : ?>
            <div class="minhas-provas-vazio">
                <p>Nenhuma prova disponível para você no momento.</p>
                <p class="texto-apoio">Quando o RH liberar uma prova para você, ela aparece aqui.</p>
            </div>
        <?php else : ?>
            <div class="grade-cartoes">
                <?php foreach ($provas as $p) :
                    $titulo = (string) ($p['titulo'] ?? 'Prova');
                    $url = (string) ($p['url'] ?? ''); ?>
                    <article class="cartao">
                        <div class="cartao-corpo">
                            <h3 class="cartao-titulo">
                                <?php if ($url !== '') : ?><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($titulo); ?></a>
                                <?php else : echo esc_html($titulo); endif; ?>
                            </h3>
                            <?php if (!empty($p['situacao'])) : ?><p class="meta"><?php echo esc_html($p['situacao']); ?></p><?php endif; ?>
                            <?php if (!empty($p['descricao'])) : ?><p class="cartao-texto"><?php echo esc_html($p['descricao']); ?></p><?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php
    return ob_get_clean();
}

add_shortcode('painel_rh_minhas_provas', 'painel_rh_html_minhas_provas');

/**
 * Link para abrir o Painel de RH: a primeira página publicada com o [painel_rh], ou o menu do WP Admin.
 * Pode ser trocado pelo filtro "painel_rh_link_painel".
 */
function painel_rh_link_painel() {
    static $link = null;
    if ($link === null) {
        $paginas = get_posts(array(
            'post_type'      => 'page',
            'post_status'    => 'publish',
            's'              => '[painel_rh]',
            'posts_per_page' => 5,
            'fields'         => 'ids',
        ));
        $link = admin_url('admin.php?page=painel-rh-painel');
        foreach ($paginas as $id) {
            if (has_shortcode((string) get_post_field('post_content', $id), 'painel_rh')) {
                $link = get_permalink($id);
                break;
            }
        }
        $link = apply_filters('painel_rh_link_painel', $link);
    }
    return $link;
}
