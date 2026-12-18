<?php
/**
 * Fil d’Ariane natif — VECTOBOL
 *
 * Construit le fil d’Ariane à partir de la hiérarchie des pages WordPress.
 * Le H1 Gutenberg est utilisé comme libellé lorsqu’il est disponible.
 * Compatible avec Polylang et indépendant de Yoast SEO.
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
 * Renvoie le H1 Gutenberg d’une page, ou une chaîne vide si absent.
 */
function vb_breadcrumbs_get_page_h1($page) {
    if (!($page instanceof WP_Post) || !has_blocks($page->post_content)) {
        return '';
    }

    if (get_post_meta($page->ID, '_elementor_edit_mode', true) === 'builder') {
        return '';
    }

    return vb_breadcrumbs_find_h1_in_blocks(parse_blocks($page->post_content));
}

/**
 * Détermine si la page courante doit recevoir le fil d’Ariane.
 *
 * Le fil est réservé aux pages WordPress Gutenberg possédant un H1,
 * hors page d’accueil et hors contenus Elementor.
 */
function vb_breadcrumbs_get_current_page() {
    if (
        is_admin() ||
        !is_singular('page') ||
        is_front_page() ||
        is_home()
    ) {
        return null;
    }

    $page = get_post(get_queried_object_id());

    if (!$page || $page->post_status !== 'publish') {
        return null;
    }

    return vb_breadcrumbs_get_page_h1($page) !== '' ? $page : null;
}

/**
 * Libellé de la page d’accueil selon la langue Polylang courante.
 */
function vb_breadcrumbs_home_label() {
    $language = function_exists('pll_current_language')
        ? pll_current_language('slug')
        : '';

    if ($language === 'en') {
        return 'Home';
    }

    if ($language === 'es') {
        return 'Inicio';
    }

    return 'Accueil';
}

/**
 * URL de la page d’accueil dans la langue courante.
 */
function vb_breadcrumbs_home_url() {
    if (function_exists('pll_current_language') && function_exists('pll_home_url')) {
        $language = pll_current_language('slug');
        $url = pll_home_url($language);

        if (!empty($url)) {
            return $url;
        }
    }

    return home_url('/');
}

/**
 * Ajoute un élément de fil d’Ariane.
 */
function vb_breadcrumbs_render_item($label, $url = '', $is_current = false) {
    $html = '<span class="vb-breadcrumbs__item">';

    if ($is_current) {
        $html .= '<span class="breadcrumb_last" aria-current="page">' .
            esc_html($label) .
            '</span>';
    } elseif ($url !== '') {
        $html .= '<a href="' . esc_url($url) . '">' .
            esc_html($label) .
            '</a>';
    } else {
        $html .= '<span>' . esc_html($label) . '</span>';
    }

    $html .= '</span>';

    return $html;
}

/**
 * Construit le fil d’Ariane à partir des ancêtres WordPress.
 */
function vb_breadcrumbs_get_markup($current_page) {
    if (!($current_page instanceof WP_Post)) {
        return '';
    }

    $items = [];

    // Accueil.
    $items[] = vb_breadcrumbs_render_item(
        vb_breadcrumbs_home_label(),
        vb_breadcrumbs_home_url()
    );

    // WordPress renvoie les ancêtres du plus proche au plus éloigné.
    // On inverse donc le tableau pour les afficher de la racine vers la page courante.
    $ancestor_ids = array_reverse(get_post_ancestors($current_page));

    $front_page_id = (int) get_option('page_on_front');

    foreach ($ancestor_ids as $ancestor_id) {
        $ancestor = get_post($ancestor_id);

        if (
            !($ancestor instanceof WP_Post) ||
            $ancestor->post_type !== 'page' ||
            $ancestor->post_status !== 'publish' ||
            (int) $ancestor->ID === $front_page_id
        ) {
            continue;
        }

        $label = vb_breadcrumbs_get_page_h1($ancestor);

        if ($label === '') {
            $label = get_the_title($ancestor);
        }

        if ($label === '') {
            continue;
        }

        $items[] = vb_breadcrumbs_render_item(
            $label,
            get_permalink($ancestor)
        );
    }

    // Page courante : H1 Gutenberg, sans lien.
    $current_label = vb_breadcrumbs_get_page_h1($current_page);

    if ($current_label === '') {
        $current_label = get_the_title($current_page);
    }

    $items[] = vb_breadcrumbs_render_item($current_label, '', true);

    $language = function_exists('pll_current_language')
        ? pll_current_language('slug')
        : '';

    $aria_label = 'Fil d’Ariane';

    if ($language === 'en') {
        $aria_label = 'Breadcrumb';
    } elseif ($language === 'es') {
        $aria_label = 'Ruta de navegación';
    }

    $separator = '<span class="vb-breadcrumbs__separator" aria-hidden="true">›</span>';

    return '<nav class="vb-breadcrumbs" aria-label="' . esc_attr($aria_label) . '">' .
        implode($separator, $items) .
        '</nav>';
}

/**
 * Insère le fil d’Ariane avant le contenu principal.
 */
function vb_breadcrumbs_insert_before_page_content($content) {
    if (!in_the_loop() || !is_main_query()) {
        return $content;
    }

    $current_page = vb_breadcrumbs_get_current_page();

    if (!$current_page) {
        return $content;
    }

    $breadcrumb = vb_breadcrumbs_get_markup($current_page);

    if ($breadcrumb === '') {
        return $content;
    }

    return $breadcrumb . $content;
}
add_filter('the_content', 'vb_breadcrumbs_insert_before_page_content', 5);

/**
 * Charge le CSS uniquement sur les pages éligibles.
 */
function vb_breadcrumbs_enqueue_style() {
    if (!vb_breadcrumbs_get_current_page()) {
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
