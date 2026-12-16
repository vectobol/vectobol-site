<?php
/**
 * Navigation secondaire hiérarchique VECTOBOL.
 *
 * Prototype limité à la page Aedes (aedes-fr).
 * La navigation est construite à partir des relations parent/enfant WordPress.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Renvoie les pages publiées qui sont les enfants directs d'une page.
 */
function vb_taxonomy_navigation_children($parent_id) {
    if (!$parent_id) {
        return [];
    }

    $args = [
        'post_type'      => 'page',
        'post_status'    => 'publish',
        'parent'         => (int) $parent_id,
        'sort_column'    => 'menu_order,post_title',
        'sort_order'     => 'ASC',
        'hierarchical'   => false,
    ];

    if (function_exists('pll_current_language')) {
        $args['lang'] = pll_current_language('slug');
    }

    return get_pages($args) ?: [];
}

/**
 * Identifie un ancêtre par son titre, dans les trois langues du site.
 */
function vb_taxonomy_navigation_find_ancestor($ancestors, $pattern) {
    foreach ($ancestors as $ancestor_id) {
        $title = get_the_title($ancestor_id);

        if ($title && preg_match($pattern, remove_accents($title))) {
            return (int) $ancestor_id;
        }
    }

    return 0;
}

/**
 * Construit les éléments du bandeau pour la page Aedes.
 */
function vb_taxonomy_navigation_items($post_id) {
    $items = [];
    $ancestors_nearest_first = get_post_ancestors($post_id);
    $ancestors_root_first = array_reverse($ancestors_nearest_first);

    $species_root_id = vb_taxonomy_navigation_find_ancestor(
        $ancestors_nearest_first,
        '/(esp[eè]ces et biodiversit[eé]|species and biodiversity|especies y biodiversidad)/i'
    );

    $explorer_root_id = vb_taxonomy_navigation_find_ancestor(
        $ancestors_nearest_first,
        '/^(explorer|explore|explorar)$/i'
    );

    // Chemin hiérarchique : racine scientifique, puis ses rubriques.
    // « Toutes les espèces » est placé au même niveau que « Moustiques ».
    foreach ($ancestors_root_first as $ancestor_id) {
        if ((int) $ancestor_id === $explorer_root_id) {
            continue;
        }

        $items[] = [
            'id'      => (int) $ancestor_id,
            'title'   => get_the_title($ancestor_id),
            'url'     => get_permalink($ancestor_id),
            'current' => false,
            'kind'    => 'ancestor',
        ];

        if ((int) $ancestor_id === $species_root_id) {
            foreach (vb_taxonomy_navigation_children($species_root_id) as $section) {
                $title = remove_accents(get_the_title($section));

                if (preg_match('/(toutes les especes|all species|todas las especies)/i', $title)) {
                    $items[] = [
                        'id'      => (int) $section->ID,
                        'title'   => get_the_title($section),
                        'url'     => get_permalink($section),
                        'current' => false,
                        'kind'    => 'all-species',
                    ];
                    break;
                }
            }
        }
    }

    // Pages sœurs du genre courant (par exemple Anopheles, Culex, Autres genres).
    $parent_id = (int) wp_get_post_parent_id($post_id);

    foreach (vb_taxonomy_navigation_children($parent_id) as $sibling) {
        if ((int) $sibling->ID === (int) $post_id) {
            continue;
        }

        $items[] = [
            'id'      => (int) $sibling->ID,
            'title'   => get_the_title($sibling),
            'url'     => get_permalink($sibling),
            'current' => false,
            'kind'    => 'sibling',
        ];
    }

    // Page courante : insérée après les ancêtres et avant les pages sœurs.
    $current_item = [
        'id'      => (int) $post_id,
        'title'   => get_the_title($post_id),
        'url'     => get_permalink($post_id),
        'current' => true,
        'kind'    => 'current',
    ];

    $insert_at = 0;
    foreach ($items as $index => $item) {
        if ($item['kind'] === 'sibling') {
            $insert_at = $index;
            break;
        }
        $insert_at = $index + 1;
    }
    array_splice($items, $insert_at, 0, [$current_item]);

    // Accès transversaux : autres rubriques directement sous « Explorer ».
    if ($explorer_root_id) {
        foreach (vb_taxonomy_navigation_children($explorer_root_id) as $section) {
            if ($species_root_id && (int) $section->ID === $species_root_id) {
                continue;
            }

            $items[] = [
                'id'      => (int) $section->ID,
                'title'   => get_the_title($section),
                'url'     => get_permalink($section),
                'current' => false,
                'kind'    => 'cross-link',
            ];
        }
    }

    // Élimine les doublons éventuels sans modifier l'ordre.
    $unique = [];
    $seen = [];

    foreach ($items as $item) {
        if (isset($seen[$item['id']])) {
            continue;
        }

        $seen[$item['id']] = true;
        $unique[] = $item;
    }

    return $unique;
}

/**
 * Affiche le bandeau uniquement sur la page de test Aedes.
 */
function vb_render_taxonomy_navigation() {
    if (is_admin() || !is_page('aedes-fr')) {
        return;
    }

    $post_id = get_queried_object_id();
    $items = vb_taxonomy_navigation_items($post_id);

    if (empty($items)) {
        return;
    }

    echo '<nav class="vb-taxonomy-nav" aria-label="' . esc_attr__('Navigation dans les rubriques', 'vectobol') . '">';
    echo '<div class="vb-taxonomy-nav__inner">';

    foreach ($items as $item) {
        $classes = ['vb-taxonomy-nav__link', 'vb-taxonomy-nav__link--' . sanitize_html_class($item['kind'])];

        if ($item['current']) {
            $classes[] = 'is-current';
        }

        printf(
            '<a class="%1$s" href="%2$s"%3$s>%4$s</a>',
            esc_attr(implode(' ', $classes)),
            esc_url($item['url']),
            $item['current'] ? ' aria-current="page"' : '',
            esc_html($item['title'])
        );
    }

    echo '</div>';
    echo '</nav>';
}
add_action('wp_body_open', 'vb_render_taxonomy_navigation', 20);

/**
 * CSS chargé uniquement sur la page de test.
 */
function vb_enqueue_taxonomy_navigation_style() {
    if (is_admin() || !is_page('aedes-fr')) {
        return;
    }

    $css_path = get_stylesheet_directory() . '/css/taxonomy-navigation.css';

    if (file_exists($css_path)) {
        wp_enqueue_style(
            'vectobol-taxonomy-navigation',
            get_stylesheet_directory_uri() . '/css/taxonomy-navigation.css',
            ['vectobol-child-style'],
            filemtime($css_path)
        );
    }
}
add_action('wp_enqueue_scripts', 'vb_enqueue_taxonomy_navigation_style');
