<?php
/**
 * Fil d’Ariane Yoast SEO — VECTOBOL
 *
 * Première étape : activation uniquement sur la page Gutenberg
 * française de la liste des espèces (especes-fr).
 *
 * Le fil d’Ariane est inséré avant le contenu Gutenberg.
 * Le dernier libellé reprend le premier titre H1 du contenu.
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
 * Remplace le libellé du dernier élément Yoast par le H1 Gutenberg.
 * Pour cette première étape, le filtre ne concerne que especes-fr.
 */
function vb_breadcrumbs_use_gutenberg_h1($links) {
    if (!is_page('especes-fr') || empty($links) || !is_array($links)) {
        return $links;
    }

    $post = get_post(get_queried_object_id());

    if (!$post) {
        return $links;
    }

    $blocks = parse_blocks($post->post_content);
    $h1 = vb_breadcrumbs_find_h1_in_blocks($blocks);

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
 * Insère le fil d’Ariane juste avant le contenu Gutenberg.
 * Limité à la page pilote pour éviter toute incidence sur Elementor.
 */
function vb_breadcrumbs_insert_before_species_list($content) {
    if (
        is_admin() ||
        !is_singular('page') ||
        !is_page('especes-fr') ||
        !in_the_loop() ||
        !is_main_query()
    ) {
        return $content;
    }

    if (!function_exists('yoast_breadcrumb')) {
        return $content;
    }

    $breadcrumb = yoast_breadcrumb('', '', false);

    if (!is_string($breadcrumb) || trim($breadcrumb) === '') {
        return $content;
    }

    return '<nav class="vb-breadcrumbs" aria-label="' . esc_attr__('Fil d’Ariane', 'vectobol-child') . '">' .
        $breadcrumb .
        '</nav>' .
        $content;
}
add_filter('the_content', 'vb_breadcrumbs_insert_before_species_list', 5);

/**
 * Charge le style du fil d’Ariane uniquement sur la page pilote.
 */
function vb_breadcrumbs_enqueue_style() {
    if (!is_page('especes-fr')) {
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
