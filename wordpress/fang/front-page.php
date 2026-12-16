<?php
/**
 * Página inicial. Ao ativar ou atualizar o tema, ele cria a página "Início" e a escolhe como página inicial estática
 * (Configurações > Leitura), se o site ainda mostra posts. Com o plugin Painel de RH 1.4.0+, quem faz isso é o plugin.
 *
 * Sem login: só o logo e o cartão de login (CPF e senha).
 * Com login, o conteúdo depende do perfil (plugin Painel de RH 1.3.0+):
 *   - Administrador e Analista de RH: o Painel de RH inteiro, com as abas no topo do tema;
 *   - Funcionário: "Minhas provas";
 *   - outros perfis: cartão de boas-vindas.
 * O texto da página estática, se tiver, aparece abaixo do cartão de login.
 * Se o site ainda estiver mostrando posts na página inicial, a página funciona igual, sem a lista de posts.
 */
if (!defined('ABSPATH')) { exit; }
get_header();

$fang_modo = fang_modo_inicio();
// Troca de senha (obrigatória no primeiro acesso) dentro do tema: /?trocar_senha=1 (plugin Painel de RH 1.5.0+)
if (is_user_logged_in() && function_exists('painel_rh_na_troca_de_senha') && painel_rh_na_troca_de_senha()) {
    $fang_modo = 'senha';
}

if ($fang_modo === 'senha') : ?>
    <section class="inicio" aria-label="<?php esc_attr_e('Trocar senha', 'fang'); ?>">
        <div class="inicio-texto">
            <?php fang_logo('entrada'); ?>
            <?php if (get_bloginfo('description')) : ?>
                <p class="inicio-descricao"><?php bloginfo('description'); ?></p>
            <?php endif; ?>
        </div>
        <?php echo painel_rh_html_troca_senha(); ?>
    </section>

<?php elseif ($fang_modo === 'painel') :
    // Painel de RH na página inicial (as abas entram no topo do tema)
    echo '<div class="inicio-painel">' . do_shortcode('[painel_rh]') . '</div>';

elseif ($fang_modo === 'provas') : ?>
    <section class="inicio-boas-vindas">
        <?php fang_aviso_acesso(); ?>
        <h1 class="titulo"><?php printf(esc_html__('Olá, %s!', 'fang'), esc_html(fang_primeiro_nome())); ?></h1>
    </section>
    <?php echo do_shortcode('[painel_rh_minhas_provas]'); ?>

<?php else : ?>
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
    // Texto da página estática (só quem não entrou ou perfis sem painel/provas)
    if (is_page()) :
        while (have_posts()) : the_post();
            if (trim((string) get_the_content()) === '' || has_shortcode((string) get_the_content(), 'painel_rh') || has_shortcode((string) get_the_content(), 'painel_rh_inicio')) {
                continue;
            } ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class('artigo mt-8'); ?>>
                <div class="texto-post"><?php the_content(); ?></div>
            </article>
        <?php endwhile;
    endif;
endif;

get_footer();
