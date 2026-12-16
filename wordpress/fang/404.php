<?php
if (!defined('ABSPATH')) { exit; }
get_header();
?>
<div class="painel px-6 py-16 text-center">
    <?php fang_logo('entrada'); ?>
    <h1 class="titulo mt-6"><?php esc_html_e('Página não encontrada', 'fang'); ?></h1>
    <p class="texto-apoio mt-2"><?php esc_html_e('O endereço pode ter mudado. Tente buscar ou volte para o início.', 'fang'); ?></p>
    <div class="mx-auto mt-6 max-w-md"><?php get_search_form(); ?></div>
    <a class="btn btn-primario mt-6" href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Ir para o início', 'fang'); ?></a>
</div>
<?php
get_footer();
