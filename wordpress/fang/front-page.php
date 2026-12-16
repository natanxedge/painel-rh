<?php
/**
 * Página inicial: cartão de login (ou de boas-vindas, para quem já entrou) e, abaixo, o conteúdo de sempre
 * (a página escolhida como inicial em Configurações > Leitura, ou a lista de posts).
 * O funcionário logado vê aqui as próprias provas (plugin Painel de RH 1.3.0+).
 */
if (!defined('ABSPATH')) { exit; }
get_header();

$fang_logado = is_user_logged_in();
?>
<section class="inicio" aria-label="<?php esc_attr_e('Acesso', 'fang'); ?>">
    <div class="inicio-texto">
        <?php fang_logo('entrada'); ?>
        <?php if (get_bloginfo('description')) : ?>
            <p class="inicio-descricao"><?php bloginfo('description'); ?></p>
        <?php endif; ?>
    </div>
    <?php fang_cartao_acesso(); ?>
</section>

<?php
// Funcionário logado: as provas dele logo abaixo do cartão
if ($fang_logado && shortcode_exists('painel_rh_minhas_provas') && current_user_can('painel_rh_ver_provas')) {
    echo '<div class="inicio-provas">' . do_shortcode('[painel_rh_minhas_provas]') . '</div>';
}

if (is_home()) :
    // Página inicial mostrando os posts
    if (have_posts()) : ?>
        <div class="grade-cartoes mt-8">
            <?php while (have_posts()) : the_post(); get_template_part('template-parts/cartao'); endwhile; ?>
        </div>
        <nav class="paginacao" aria-label="<?php esc_attr_e('Páginas', 'fang'); ?>">
            <?php echo paginate_links(array('prev_text' => '‹', 'next_text' => '›')); ?>
        </nav>
    <?php endif;
else :
    // Página estática escolhida como inicial: mostra o conteúdo dela, se tiver
    while (have_posts()) : the_post();
        if (trim((string) get_the_content()) === '') {
            continue;
        } ?>
        <article id="post-<?php the_ID(); ?>" <?php post_class('artigo mt-8'); ?>>
            <div class="texto-post"><?php the_content(); ?></div>
        </article>
    <?php endwhile;
endif;

get_footer();
