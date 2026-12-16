<?php if (!defined('ABSPATH')) { exit; } ?>
</main>

<footer class="rodape">
    <div class="rodape-conteudo">
        <p>&copy; <?php echo esc_html(wp_date('Y')); ?> <?php bloginfo('name'); ?></p>
        <?php
        if (has_nav_menu('rodape')) {
            wp_nav_menu(array(
                'theme_location' => 'rodape',
                'container'      => 'nav',
                'container_attr' => array('aria-label' => __('Menu do rodapé', 'fang')),
                'menu_class'     => 'rodape-menu',
                'depth'          => 1,
            ));
        }
        ?>
    </div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
