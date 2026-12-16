<?php
/** Post, página ou qualquer item único. */
if (!defined('ABSPATH')) { exit; }
get_header();
while (have_posts()) : the_post();
?>
<article id="post-<?php the_ID(); ?>" <?php post_class('artigo'); ?>>
    <header class="cabecalho-pagina">
        <?php the_title('<h1 class="titulo">', '</h1>'); ?>
        <?php if (is_singular('post')) { fang_meta(); } ?>
    </header>
    <?php if (has_post_thumbnail()) { the_post_thumbnail('large', array('class' => 'artigo-imagem')); } ?>
    <div class="texto-post">
        <?php
        the_content();
        wp_link_pages(array('before' => '<nav class="paginacao">', 'after' => '</nav>'));
        ?>
    </div>
    <?php if (is_singular('post') && has_tag()) : ?>
        <p class="meta mt-6"><?php the_tags('', ' · '); ?></p>
    <?php endif; ?>
</article>
<?php
if (is_singular('post')) {
    the_post_navigation(array(
        'class'     => 'nav-posts',
        'prev_text' => '<span class="texto-apoio">' . esc_html__('Anterior', 'fang') . '</span><br><span class="cartao-titulo">%title</span>',
        'next_text' => '<span class="texto-apoio">' . esc_html__('Próximo', 'fang') . '</span><br><span class="cartao-titulo">%title</span>',
    ));
}
if (comments_open() || get_comments_number()) {
    comments_template();
}
endwhile;
get_footer();
