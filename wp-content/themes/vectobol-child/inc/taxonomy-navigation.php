<?php
/**
 * Navigation secondaire hiérarchique VECTOBOL.
 *
 * Le bandeau est inséré explicitement dans les pages avec le shortcode
 * [vb_taxonomy_navigation]. Il est disponible sur toutes les pages descendantes
 * de la page « Explorer » et respecte la langue Polylang courante.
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
 * Construit les éléments du bandeau pour la page courante.
 */
function vb_taxonomy_navigation_items($post_id) {
    $items = [];
    $ancestors_nearest_first = get_post_ancestors($post_id);
    $ancestors_root_first = array_reverse($ancestors_nearest_first);

    $explorer_root_id = vb_taxonomy_navigation_find_ancestor(
        $ancestors_nearest_first,
        '/^(explorer|explore|explorar)$/i'
    );

    // Le shortcode est réservé aux pages descendantes de « Explorer ».
    if (!$explorer_root_id) {
        return [];
    }

    // Identifie la branche directe d'Explorer à laquelle appartient la page.
    $explorer_position = array_search($explorer_root_id, $ancestors_root_first, true);

    if ($explorer_position === false) {
        return [];
    }

    $branch_ancestors = array_slice($ancestors_root_first, $explorer_position + 1);
    $branch_root_id = !empty($branch_ancestors)
        ? (int) $branch_ancestors[0]
        : (int) $post_id;

    $species_root_id = vb_taxonomy_navigation_find_ancestor(
        $branch_ancestors,
        '/(esp[eè]ces et biodiversit[eé]|species and biodiversity|especies y biodiversidad)/i'
    );

    // Chemin hiérarchique depuis la branche d'Explorer jusqu'à la page parente.
    foreach ($branch_ancestors as $ancestor_id) {
        $items[] = [
            'id'      => (int) $ancestor_id,
            'title'   => get_the_title($ancestor_id),
            'url'     => get_permalink($ancestor_id),
            'current' => false,
            'kind'    => 'ancestor',
        ];

        // « Toutes les espèces » reste un accès spécifique à cette branche.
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

    // Page courante : toujours visible et identifiée comme telle.
    $items[] = [
        'id'      => (int) $post_id,
        'title'   => get_the_title($post_id),
        'url'     => get_permalink($post_id),
        'current' => true,
        'kind'    => 'current',
    ];

    // Priorité aux pages enfants. Sans enfant publié, proposer les pages sœurs.
    $related_pages = vb_taxonomy_navigation_children($post_id);
    $related_kind = 'child';

    if (empty($related_pages)) {
        $parent_id = (int) wp_get_post_parent_id($post_id);
        $related_pages = vb_taxonomy_navigation_children($parent_id);
        $related_kind = 'sibling';
    }

    foreach ($related_pages as $related_page) {
        if ((int) $related_page->ID === (int) $post_id) {
            continue;
        }

        $items[] = [
            'id'      => (int) $related_page->ID,
            'title'   => get_the_title($related_page),
            'url'     => get_permalink($related_page),
            'current' => false,
            'kind'    => $related_kind,
        ];
    }

    // Accès transversaux : autres branches directement sous « Explorer ».
    foreach (vb_taxonomy_navigation_children($explorer_root_id) as $section) {
        if ((int) $section->ID === $branch_root_id) {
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
 * Génère le HTML du bandeau pour la page contenant le shortcode.
 *
 * Le rendu est déplacé dans wp_body_open afin que le bandeau soit hors
 * des conteneurs du contenu Gutenberg : position: sticky fonctionne alors
 * pendant toute la page. Le shortcode reste le déclencheur d'affichage.
 */
function vb_render_taxonomy_navigation() {
    if (is_admin() || !is_page()) {
        return;
    }

    $post = get_post(get_queried_object_id());

    if (!$post || !has_shortcode($post->post_content, 'vb_taxonomy_navigation')) {
        return;
    }

    $items = vb_taxonomy_navigation_items($post->ID);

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

/**
 * Le shortcode sert de marqueur : le bandeau est rendu sous le header
 * pour préserver le comportement sticky, et non à son emplacement textuel.
 */
function vb_taxonomy_navigation_shortcode($atts = [], $content = null) {
    return '';
}
add_shortcode('vb_taxonomy_navigation', 'vb_taxonomy_navigation_shortcode');

/**
 * Le bandeau est rendu dans wp_body_open pour préserver son comportement sticky.
 */
add_action('wp_body_open', 'vb_render_taxonomy_navigation', 20);

/**
 * Charge le CSS uniquement sur les pages contenant le shortcode.
 */
function vb_enqueue_taxonomy_navigation_style() {
    if (is_admin() || !is_page()) {
        return;
    }

    $post = get_post(get_queried_object_id());

    if (!$post || !has_shortcode($post->post_content, 'vb_taxonomy_navigation')) {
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
