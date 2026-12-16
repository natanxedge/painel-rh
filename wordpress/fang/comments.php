<?php
if (!defined('ABSPATH') || post_password_required()) { return; }
?>
<section id="comentarios" class="comentarios">
    <?php if (have_comments()) : ?>
        <h2 class="fonte-titulo text-xl mb-2">
            <?php printf(esc_html(_n('%s comentário', '%s comentários', get_comments_number(), 'fang')), esc_html(number_format_i18n(get_comments_number()))); ?>
        </h2>
        <ol><?php wp_list_comments(array('style' => 'ol', 'avatar_size' => 40, 'short_ping' => true)); ?></ol>
        <?php the_comments_pagination(array('class' => 'paginacao')); ?>
    <?php endif; ?>
    <?php comment_form(array('title_reply_before' => '<h2 class="fonte-titulo text-xl mb-3">', 'title_reply_after' => '</h2>')); ?>
</section>
