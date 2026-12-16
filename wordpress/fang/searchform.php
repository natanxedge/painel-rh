<?php if (!defined('ABSPATH')) { exit; } ?>
<form role="search" method="get" class="busca" action="<?php echo esc_url(home_url('/')); ?>">
    <label class="screen-reader-text" for="busca-<?php echo esc_attr(wp_unique_id()); ?>"><?php esc_html_e('Buscar', 'fang'); ?></label>
    <input type="search" class="campo" name="s" value="<?php echo esc_attr(get_search_query()); ?>" placeholder="<?php esc_attr_e('Buscar…', 'fang'); ?>">
    <button type="submit" class="btn btn-primario"><?php esc_html_e('Buscar', 'fang'); ?></button>
</form>
