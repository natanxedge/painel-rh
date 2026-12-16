<?php
/** Lista de posts (blog, categorias, tags, autor, datas e busca usam este modelo). */
if (!defined('ABSPATH')) { exit; }
get_header();
?>
<header class="cabecalho-pagina">
    <?php if (is_search()) : ?>
        <h1 class="titulo"><?php printf(esc_html__('Busca: %s', 'fang'), '<span class="texto-fang">' . esc_html(get_search_query()) . '</span>'); ?></h1>
        <div class="mt-4 max-w-md"><?php get_search_form(); ?></div>
    <?php elseif (is_archive()) : ?>
        <?php the_archive_title('<h1 class="titulo">', '</h1>'); ?>
        <?php the_archive_description('<div class="texto-apoio mt-1">', '</div>'); ?>
    <?php elseif (is_home() && !is_front_page()) : ?>
        <h1 class="titulo"><?php single_post_title(); ?></h1>
    <?php else : ?>
        <h1 class="titulo"><?php bloginfo('name'); ?></h1>
        <?php if (get_bloginfo('description')) : ?><p class="texto-apoio mt-1"><?php bloginfo('description'); ?></p><?php endif; ?>
    <?php endif; ?>
</header>

<?php if (have_posts()) : ?>
    <div class="grade-cartoes">
        <?php while (have_posts()) : the_post(); get_template_part('template-parts/cartao'); endwhile; ?>
    </div>
    <nav class="paginacao" aria-label="<?php esc_attr_e('Páginas', 'fang'); ?>">
        <?php echo paginate_links(array('prev_text' => '‹', 'next_text' => '›')); ?>
    </nav>
<?php else : ?>
    <div class="painel p-8 text-center">
        <p class="texto-apoio"><?php esc_html_e('Nada encontrado por aqui.', 'fang'); ?></p>
        <div class="mx-auto mt-4 max-w-md"><?php get_search_form(); ?></div>
    </div>
<?php endif; ?>
<?php
get_footer();
