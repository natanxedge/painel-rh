<?php
/**
 * Template Name: Painel de RH (sem título)
 * Template Post Type: page
 *
 * Página para o shortcode [painel_rh]: sem título nem caixa branca, o painel ocupa toda a largura da página.
 */
if (!defined('ABSPATH')) { exit; }
get_header();
while (have_posts()) : the_post();
    the_content();
endwhile;
get_footer();
