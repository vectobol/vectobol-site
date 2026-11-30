<?php
/**
 * Fil d’Ariane Yoast SEO — VECTOBOL
 *
 * Affichage sur les pages WordPress construites avec Gutenberg,
 * dans les trois langues, à l’exception des pages d’accueil.
 * Les pages Elementor et les contenus sans bloc H1 restent exclus.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Recherche récursive du premier bloc Gutenberg H1.
 */
function vb_breadcrumbs_find_h1_in_blocks($blocks) {
    foreach ($blocks as $block) {
        if (
            isset($block['blockName']) &&
            $block['blockName'] === 'core/heading' &&
            isset($block['attrs']['level']) &&
            (int) $block['attrs']['level'] === 1
        ) {
            $html = isset($block['innerHTML']) ? $block['innerHTML'] : '';
            $text = trim(wp_strip_all_tags($html));

            if ($text !== '') {
                return html_entity_decode($text, ENT_QUOTES, get_bloginfo('charset'));
            }
        }

        if (!empty($block['innerBlocks'])) {
            $heading = vb_breadcrumbs_find_h1_in_blocks($block['innerBlocks']);

            if ($heading !== '') {
                return $heading;
            }
        }
    }

    return '';
}

/**
 * Renvoie le H1 de la page courante si elle peut recevoir un fil d’Ariane.
 *
 * Conditions :
 * - page WordPress (pas article, archive ou autre contenu) ;
 * - pas une page d’accueil ;
 * - contenu construit avec Gutenberg ;
 * - pas une page éditée avec Elementor ;
 * - présence d’un bloc H1 Gutenberg.
 */
function vb_breadcrumbs_get_current_page_h1() {
    if (
        is_admin() ||
        !is_singular('page') ||
        is_front_page() ||
        is_home()
    ) {
        return '';
    }

    $post = get_post(get_queried_object_id());

    if (!$post || !has_blocks($post->post_content)) {
        return '';
    }

    // Exclut explicitement les pages éditées avec Elementor.
    if (get_post_meta($post->ID, '_elementor_edit_mode', true) === 'builder') {
        return '';
    }

    $blocks = parse_blocks($post->post_content);

    return vb_breadcrumbs_find_h1_in_blocks($blocks);
}

/**
 * Remplace le libellé du dernier élément Yoast par le H1 Gutenberg.
 */
function vb_breadcrumbs_use_gutenberg_h1($links) {
    if (empty($links) || !is_array($links)) {
        return $links;
    }

    $h1 = vb_breadcrumbs_get_current_page_h1();

    if ($h1 === '') {
        return $links;
    }

    $last_index = count($links) - 1;

    if (isset($links[$last_index]) && is_array($links[$last_index])) {
        $links[$last_index]['text'] = $h1;
    }

    return $links;
}
add_filter('wpseo_breadcrumb_links', 'vb_breadcrumbs_use_gutenberg_h1', 20);

/**
 * Insère le fil d’Ariane avant le contenu Gutenberg.
 */
function vb_breadcrumbs_insert_before_page_content($content) {
    if (
        is_admin() ||
        !in_the_loop() ||
        !is_main_query()
    ) {
        return $content;
    }

    $h1 = vb_breadcrumbs_get_current_page_h1();

    if ($h1 === '' || !function_exists('yoast_breadcrumb')) {
        return $content;
    }

    $breadcrumb = yoast_breadcrumb('', '', false);

    if (!is_string($breadcrumb) || trim($breadcrumb) === '') {
        return $content;
    }

    $language = function_exists('pll_current_language')
        ? pll_current_language('slug')
        : '';

    $aria_label = 'Fil d’Ariane';

    if ($language === 'en') {
        $aria_label = 'Breadcrumb';
    } elseif ($language === 'es') {
        $aria_label = 'Ruta de navegación';
    }

    return '<nav class="vb-breadcrumbs" aria-label="' . esc_attr($aria_label) . '">' .
        $breadcrumb .
        '</nav>' .
        $content;
}
add_filter('the_content', 'vb_breadcrumbs_insert_before_page_content', 5);

/**
 * Charge le style sur les pages Gutenberg éligibles.
 */
function vb_breadcrumbs_enqueue_style() {
    if (vb_breadcrumbs_get_current_page_h1() === '') {
        return;
    }

    $css_path = get_stylesheet_directory() . '/css/breadcrumbs.css';

    if (file_exists($css_path)) {
        wp_enqueue_style(
            'vectobol-breadcrumbs',
            get_stylesheet_directory_uri() . '/css/breadcrumbs.css',
            array('vectobol-child-style'),
            filemtime($css_path)
        );
    }
}
add_action('wp_enqueue_scripts', 'vb_breadcrumbs_enqueue_style');
