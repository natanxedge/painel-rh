<?php if (!defined('ABSPATH')) { exit; } ?>
<article id="post-<?php the_ID(); ?>" <?php post_class('cartao'); ?>>
    <?php if (has_post_thumbnail()) : ?>
        <a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail('medium_large', array('class' => 'cartao-imagem')); ?></a>
    <?php endif; ?>
    <div class="cartao-corpo">
        <h2 class="cartao-titulo"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
        <?php if (get_post_type() === 'post') { fang_meta(); } ?>
        <div class="cartao-texto"><?php the_excerpt(); ?></div>
    </div>
</article>
