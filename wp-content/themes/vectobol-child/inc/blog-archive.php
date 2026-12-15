<?php
/**
 * VECTOBOL — Blog archive interface and filters.
 *
 * Adds a translated archive header, keyword search, category and tag filters.
 * The main WordPress posts query is retained so native pagination and
 * Polylang language filtering continue to work.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register the query-string parameters used by the blog filter form.
 */
function vb_blog_archive_register_query_vars( $vars ) {
    $vars[] = 'vb_q';
    $vars[] = 'vb_cat';
    $vars[] = 'vb_tag';
    $vars[] = 'vb_year';

    return $vars;
}
add_filter( 'query_vars', 'vb_blog_archive_register_query_vars' );

/**
 * Return the current Polylang language slug, with French as a fallback.
 */
function vb_blog_archive_language() {
    if ( function_exists( 'pll_current_language' ) ) {
        $language = pll_current_language( 'slug' );
        if ( $language ) {
            return $language;
        }
    }

    return 'fr';
}

/**
 * Text strings used by the archive interface.
 */
function vb_blog_archive_labels() {
    $language = vb_blog_archive_language();

    $labels = array(
        'fr' => array(
            'title'              => 'Actualités scientifiques et activités du réseau',
            'intro'              => 'Suivez les actualités scientifiques, les travaux et les activités du réseau VECTOBOL autour des insectes hématophages et de leurs enjeux écologiques et sanitaires.',
            'filters_title'      => 'Rechercher une actualité',
            'search_label'       => 'Mots-clés',
            'search_placeholder' => 'Rechercher dans le blog…',
            'category_label'     => 'Catégorie',
            'all_categories'     => 'Toutes les catégories',
            'tag_label'          => 'Étiquette',
            'all_tags'           => 'Toutes les étiquettes',
            'year_label'         => 'Année',
            'all_years'          => 'Toutes les années',
            'search_button'      => 'Rechercher',
            'reset'              => 'Réinitialiser les filtres',
            'one_result'         => '1 article',
            'many_results'       => '%s articles',
            'no_results'         => 'Aucun article ne correspond à vos critères. Essayez d’autres termes ou réinitialisez les filtres.',
            'empty'              => 'Aucun article n’est disponible pour le moment.',
            'read_more'          => 'Voir plus',
        ),
        'en' => array(
            'title'              => 'Scientific news and network activities',
            'intro'              => 'Follow scientific news, research work and activities of the VECTOBOL network on blood-feeding insects and their ecological and public health relevance.',
            'filters_title'      => 'Search news',
            'search_label'       => 'Keywords',
            'search_placeholder' => 'Search the blog…',
            'category_label'     => 'Category',
            'all_categories'     => 'All categories',
            'tag_label'          => 'Tag',
            'all_tags'           => 'All tags',
            'year_label'         => 'Year',
            'all_years'          => 'All years',
            'search_button'      => 'Search',
            'reset'              => 'Clear filters',
            'one_result'         => '1 article',
            'many_results'       => '%s articles',
            'no_results'         => 'No articles match your criteria. Try different terms or clear the filters.',
            'empty'              => 'No articles are available at the moment.',
            'read_more'          => 'Read more',
        ),
        'es' => array(
            'title'              => 'Noticias científicas y actividades de la red',
            'intro'              => 'Consulte las noticias científicas, los trabajos y las actividades de la red VECTOBOL sobre insectos hematófagos y su importancia ecológica y sanitaria.',
            'filters_title'      => 'Buscar noticias',
            'search_label'       => 'Palabras clave',
            'search_placeholder' => 'Buscar en el blog…',
            'category_label'     => 'Categoría',
            'all_categories'     => 'Todas las categorías',
            'tag_label'          => 'Etiqueta',
            'all_tags'           => 'Todas las etiquetas',
            'year_label'         => 'Año',
            'all_years'          => 'Todos los años',
            'search_button'      => 'Buscar',
            'reset'              => 'Limpiar filtros',
            'one_result'         => '1 artículo',
            'many_results'       => '%s artículos',
            'no_results'         => 'Ningún artículo coincide con los criterios seleccionados. Pruebe otras palabras o limpie los filtros.',
            'empty'              => 'No hay artículos disponibles por el momento.',
            'read_more'          => 'Ver más',
        ),
    );

    return isset( $labels[ $language ] ) ? $labels[ $language ] : $labels['fr'];
}

/**
 * Return the translated URL of the WordPress page assigned as the posts page.
 */
function vb_blog_archive_url() {
    $posts_page_id = absint( get_option( 'page_for_posts' ) );
    $language      = vb_blog_archive_language();

    if ( $posts_page_id && function_exists( 'pll_get_post' ) ) {
        $translated_id = pll_get_post( $posts_page_id, $language );
        if ( $translated_id ) {
            $posts_page_id = absint( $translated_id );
        }
    }

    if ( $posts_page_id ) {
        $url = get_permalink( $posts_page_id );
        if ( $url ) {
            return $url;
        }
    }

    if ( function_exists( 'pll_home_url' ) ) {
        return pll_home_url( $language );
    }

    $archive_url = get_post_type_archive_link( 'post' );

    return $archive_url ? $archive_url : home_url( '/' );
}

/**
 * IDs of the default “Uncategorized / Non classé” term and its translations.
 */
function vb_blog_archive_default_category_ids() {
    $default_id = absint( get_option( 'default_category' ) );
    $ids        = array();

    if ( $default_id ) {
        $ids[] = $default_id;

        if ( function_exists( 'pll_get_term' ) ) {
            $translated_id = pll_get_term( $default_id, vb_blog_archive_language() );
            if ( $translated_id ) {
                $ids[] = absint( $translated_id );
            }
        }
    }

    return array_values( array_unique( array_filter( $ids ) ) );
}

/**
 * Retrieve available filter terms in the current language.
 * Empty terms are hidden so visitors are not offered filters with no articles.
 */
function vb_blog_archive_get_filter_terms( $taxonomy ) {
    $args = array(
        'taxonomy'   => $taxonomy,
        'hide_empty' => true,
        'orderby'    => 'name',
        'order'      => 'ASC',
    );

    if ( function_exists( 'pll_current_language' ) ) {
        $args['lang'] = vb_blog_archive_language();
    }

    if ( 'category' === $taxonomy ) {
        $args['exclude'] = vb_blog_archive_default_category_ids();
    }

    $terms = get_terms( $args );

    if ( is_wp_error( $terms ) || empty( $terms ) ) {
        return array();
    }

    // Also exclude translated default-category slugs if they are not linked
    // to the WordPress default category in Polylang.
    if ( 'category' === $taxonomy ) {
        $terms = array_filter(
            $terms,
            function ( $term ) {
                $slug = strtolower( (string) $term->slug );

                if ( 'uncategorized' === $slug || 'sin-categoria' === $slug ) {
                    return false;
                }

                if ( 0 === strpos( $slug, 'non-classe' ) ) {
                    return false;
                }

                return true;
            }
        );
    }

    return array_values( $terms );
}


/**
 * Return the publication years available in the current Polylang language.
 * The result is cached for the duration of the request.
 */
function vb_blog_archive_get_years() {
    static $years = null;

    if ( null !== $years ) {
        return $years;
    }

    $args = array(
        'post_type'        => 'post',
        'post_status'      => 'publish',
        'numberposts'      => -1,
        'fields'           => 'ids',
        'orderby'          => 'date',
        'order'            => 'DESC',
        'suppress_filters' => false,
    );

    if ( function_exists( 'pll_current_language' ) ) {
        $args['lang'] = vb_blog_archive_language();
    }

    $post_ids = get_posts( $args );
    $years    = array();

    foreach ( $post_ids as $post_id ) {
        $post_date = get_post_field( 'post_date', $post_id );
        if ( $post_date ) {
            $year = (int) substr( $post_date, 0, 4 );
            if ( $year > 0 ) {
                $years[] = $year;
            }
        }
    }

    $years = array_values( array_unique( $years ) );
    rsort( $years, SORT_NUMERIC );

    return $years;
}

/**
 * Validate a selected category or tag against the current language.
 */
function vb_blog_archive_validate_term_id( $term_id, $taxonomy ) {
    $term_id = absint( $term_id );

    if ( ! $term_id ) {
        return 0;
    }

    $term = get_term( $term_id, $taxonomy );
    if ( ! $term || is_wp_error( $term ) ) {
        return 0;
    }

    if ( function_exists( 'pll_get_term_language' ) ) {
        $term_language = pll_get_term_language( $term_id, 'slug' );
        $current_lang  = vb_blog_archive_language();

        if ( $term_language && $current_lang && $term_language !== $current_lang ) {
            return 0;
        }
    }

    if ( 'category' === $taxonomy && in_array( $term_id, vb_blog_archive_default_category_ids(), true ) ) {
        return 0;
    }

    return $term_id;
}

/**
 * Apply search, category, tag and publication-year filters to the main posts-page query.
 */
function vb_blog_archive_filter_main_query( $query ) {
    if ( is_admin() || ! $query->is_main_query() || ! $query->is_home() ) {
        return;
    }

    $query->set( 'post_type', 'post' );
    $posts_per_page = absint( get_option( 'posts_per_page', 8 ) );
    $query->set( 'posts_per_page', max( 1, $posts_per_page ) );
    $query->set( 'ignore_sticky_posts', true );

    $language = vb_blog_archive_language();
    if ( function_exists( 'pll_current_language' ) ) {
        $query->set( 'lang', $language );
    }

    $search = sanitize_text_field( (string) $query->get( 'vb_q' ) );
    if ( '' !== $search ) {
        $query->set( 's', $search );
        $query->set( 'vb_blog_search', true );
    }

    $tax_query = $query->get( 'tax_query' );
    if ( ! is_array( $tax_query ) ) {
        $tax_query = array();
    }

    $category_id = vb_blog_archive_validate_term_id( $query->get( 'vb_cat' ), 'category' );
    if ( $category_id ) {
        $tax_query[] = array(
            'taxonomy'         => 'category',
            'field'            => 'term_id',
            'terms'            => array( $category_id ),
            'include_children' => false,
        );
        $query->set( 'vb_cat', $category_id );
    } else {
        $query->set( 'vb_cat', 0 );
    }

    $year = absint( $query->get( 'vb_year' ) );
    if ( $year && in_array( $year, vb_blog_archive_get_years(), true ) ) {
        $query->set( 'date_query', array(
            array(
                'year' => $year,
            ),
        ) );
        $query->set( 'vb_year', $year );
    } else {
        $query->set( 'vb_year', 0 );
    }

    $tag_id = vb_blog_archive_validate_term_id( $query->get( 'vb_tag' ), 'post_tag' );
    if ( $tag_id ) {
        $tax_query[] = array(
            'taxonomy' => 'post_tag',
            'field'    => 'term_id',
            'terms'    => array( $tag_id ),
        );
        $query->set( 'vb_tag', $tag_id );
    } else {
        $query->set( 'vb_tag', 0 );
    }

    if ( ! empty( $tax_query ) ) {
        if ( ! isset( $tax_query['relation'] ) ) {
            $tax_query['relation'] = 'AND';
        }
        $query->set( 'tax_query', $tax_query );
    }
}
add_action( 'pre_get_posts', 'vb_blog_archive_filter_main_query', 20 );

/**
 * Extend the native WordPress keyword search to include post-tag names.
 */
function vb_blog_archive_search_tag_names( $search, $query ) {
    if (
        is_admin()
        || ! $query->is_main_query()
        || ! $query->get( 'vb_blog_search' )
        || '' === (string) $query->get( 's' )
    ) {
        return $search;
    }

    global $wpdb;

    $keyword = sanitize_text_field( (string) $query->get( 's' ) );
    $like    = '%' . $wpdb->esc_like( $keyword ) . '%';

    $tag_match = $wpdb->prepare(
        "EXISTS (
            SELECT 1
            FROM {$wpdb->term_relationships} AS vb_tr
            INNER JOIN {$wpdb->term_taxonomy} AS vb_tt
                ON vb_tt.term_taxonomy_id = vb_tr.term_taxonomy_id
            INNER JOIN {$wpdb->terms} AS vb_t
                ON vb_t.term_id = vb_tt.term_id
            WHERE vb_tr.object_id = {$wpdb->posts}.ID
              AND vb_tt.taxonomy = %s
              AND vb_t.name LIKE %s
        )",
        'post_tag',
        $like
    );

    $native_search = preg_replace( '/^\s*AND\s*/', '', $search );

    if ( '' === trim( $native_search ) ) {
        return ' AND ' . $tag_match;
    }

    return ' AND ((' . $native_search . ') OR ' . $tag_match . ')';
}
add_filter( 'posts_search', 'vb_blog_archive_search_tag_names', 20, 2 );

/**
 * Force OceanWP's native horizontal thumbnail layout on the blog index.
 */
function vb_blog_archive_force_thumbnail_style( $style ) {
    if ( is_home() || is_category() || is_tag() ) {
        return 'thumbnail-entry';
    }

    return $style;
}
add_filter( 'theme_mod_ocean_blog_style', 'vb_blog_archive_force_thumbnail_style' );
add_filter( 'ocean_blog_entry_style', 'vb_blog_archive_force_thumbnail_style' );

/**
 * Keep the archive thumbnails on the left and avoid a duplicate OceanWP
 * archive title; the child template prints its own translated H1.
 */
function vb_blog_archive_force_left_thumbnail( $position ) {
    if ( is_home() || is_category() || is_tag() ) {
        return 'left';
    }

    return $position;
}
add_filter( 'theme_mod_ocean_blog_thumbnail_image_position', 'vb_blog_archive_force_left_thumbnail' );

function vb_blog_archive_hide_ocean_page_header( $display ) {
    if ( is_home() ) {
        return false;
    }

    return $display;
}
add_filter( 'ocean_display_page_header', 'vb_blog_archive_hide_ocean_page_header' );

/**
 * Use standard pagination on the main blog index so query-string filters
 * are retained by normal WordPress pagination links.
 */
function vb_blog_archive_standard_pagination( $style ) {
    if ( is_home() ) {
        return 'standard';
    }

    return $style;
}
add_filter( 'theme_mod_ocean_blog_pagination_style', 'vb_blog_archive_standard_pagination' );

/**
 * Render the archive heading, search field and available filters.
 */
function vb_blog_archive_render_header_and_filters() {
    $labels     = vb_blog_archive_labels();
    $search     = sanitize_text_field( (string) get_query_var( 'vb_q' ) );
    $cat_id     = absint( get_query_var( 'vb_cat' ) );
    $tag_id     = absint( get_query_var( 'vb_tag' ) );
    $year       = absint( get_query_var( 'vb_year' ) );
    $categories = vb_blog_archive_get_filter_terms( 'category' );
    $tags       = vb_blog_archive_get_filter_terms( 'post_tag' );
    $years      = vb_blog_archive_get_years();
    $action_url = vb_blog_archive_url();
    $form_classes = 'vb-blog-filters';
    if ( ! empty( $categories ) ) {
        $form_classes .= ' has-categories';
    }
    if ( ! empty( $tags ) ) {
        $form_classes .= ' has-tags';
    }
    if ( ! empty( $years ) ) {
        $form_classes .= ' has-years';
    }
    ?>
    <section class="vb-blog-archive" aria-labelledby="vb-blog-title">
        <header class="vb-blog-header">
            <h1 id="vb-blog-title"><?php echo esc_html( $labels['title'] ); ?></h1>
            <p><?php echo esc_html( $labels['intro'] ); ?></p>
        </header>

        <h2 class="vb-blog-filters-title"><?php echo esc_html( $labels['filters_title'] ); ?></h2>

        <form class="<?php echo esc_attr( $form_classes ); ?>" method="get" action="<?php echo esc_url( $action_url ); ?>" role="search">
            <div class="vb-blog-filter-field vb-blog-search-field">
                <label for="vb-blog-q"><?php echo esc_html( $labels['search_label'] ); ?></label>
                <input
                    type="search"
                    id="vb-blog-q"
                    name="vb_q"
                    value="<?php echo esc_attr( $search ); ?>"
                    placeholder="<?php echo esc_attr( $labels['search_placeholder'] ); ?>"
                />
            </div>

            <?php if ( ! empty( $categories ) ) : ?>
                <div class="vb-blog-filter-field">
                    <label for="vb-blog-category"><?php echo esc_html( $labels['category_label'] ); ?></label>
                    <select id="vb-blog-category" name="vb_cat">
                        <option value=""><?php echo esc_html( $labels['all_categories'] ); ?></option>
                        <?php foreach ( $categories as $category ) : ?>
                            <option value="<?php echo esc_attr( $category->term_id ); ?>" <?php selected( $cat_id, (int) $category->term_id ); ?>>
                                <?php echo esc_html( $category->name ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <?php if ( ! empty( $tags ) ) : ?>
                <div class="vb-blog-filter-field">
                    <label for="vb-blog-tag"><?php echo esc_html( $labels['tag_label'] ); ?></label>
                    <select id="vb-blog-tag" name="vb_tag">
                        <option value=""><?php echo esc_html( $labels['all_tags'] ); ?></option>
                        <?php foreach ( $tags as $tag ) : ?>
                            <option value="<?php echo esc_attr( $tag->term_id ); ?>" <?php selected( $tag_id, (int) $tag->term_id ); ?>>
                                <?php echo esc_html( $tag->name ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <?php if ( ! empty( $years ) ) : ?>
                <div class="vb-blog-filter-field">
                    <label for="vb-blog-year"><?php echo esc_html( $labels['year_label'] ); ?></label>
                    <select id="vb-blog-year" name="vb_year">
                        <option value=""><?php echo esc_html( $labels['all_years'] ); ?></option>
                        <?php foreach ( $years as $available_year ) : ?>
                            <option value="<?php echo esc_attr( $available_year ); ?>" <?php selected( $year, $available_year ); ?>>
                                <?php echo esc_html( $available_year ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="vb-blog-filter-actions">
                <button type="submit" class="vb-blog-search-button"><?php echo esc_html( $labels['search_button'] ); ?></button>
                <?php if ( '' !== $search || $cat_id || $tag_id || $year ) : ?>
                    <a class="vb-blog-reset" href="<?php echo esc_url( $action_url ); ?>"><?php echo esc_html( $labels['reset'] ); ?></a>
                <?php endif; ?>
            </div>
        </form>

        <?php global $wp_query; ?>
        <p class="vb-blog-results-count" aria-live="polite">
            <?php
            $found_posts = isset( $wp_query->found_posts ) ? (int) $wp_query->found_posts : 0;
            if ( 1 === $found_posts ) {
                echo esc_html( $labels['one_result'] );
            } else {
                echo esc_html( sprintf( $labels['many_results'], number_format_i18n( $found_posts ) ) );
            }
            ?>
        </p>
    </section>
    <?php
}

/**
 * Return whether the visitor has applied at least one blog filter.
 */
function vb_blog_archive_has_active_filters() {
    return (
        '' !== (string) get_query_var( 'vb_q' )
        || absint( get_query_var( 'vb_cat' ) )
        || absint( get_query_var( 'vb_tag' ) )
        || absint( get_query_var( 'vb_year' ) )
    );
}

/**
 * Render a translated empty state for the blog index.
 */
function vb_blog_archive_render_empty_state() {
    $labels  = vb_blog_archive_labels();
    $message = vb_blog_archive_has_active_filters() ? $labels['no_results'] : $labels['empty'];

    echo '<div class="vb-blog-empty" role="status"><p>' . esc_html( $message ) . '</p></div>';
}

/**
 * Hide the default uncategorized term from category labels on blog entries.
 */
function vb_blog_archive_hide_default_category_from_entries( $categories, $post_id ) {
    if ( ! is_home() && ! is_category() && ! is_tag() ) {
        return $categories;
    }

    $excluded_ids = vb_blog_archive_default_category_ids();
    if ( empty( $excluded_ids ) || ! is_array( $categories ) ) {
        return $categories;
    }

    return array_values(
        array_filter(
            $categories,
            function ( $category ) use ( $excluded_ids ) {
                return ! in_array( (int) $category->term_id, $excluded_ids, true );
            }
        )
    );
}
add_filter( 'get_the_categories', 'vb_blog_archive_hide_default_category_from_entries', 10, 2 );

/**
 * Append a translated link to the full article after each blog archive excerpt.
 */
function vb_blog_archive_append_read_more( $excerpt ) {
    if ( ! is_home() || ! in_the_loop() ) {
        return $excerpt;
    }

    $labels = vb_blog_archive_labels();
    $link   = sprintf(
        ' <a class="vb-blog-read-more" href="%1$s">%2$s</a>',
        esc_url( get_permalink() ),
        esc_html( $labels['read_more'] )
    );

    return $excerpt . $link;
}
add_filter( 'the_excerpt', 'vb_blog_archive_append_read_more', 20 );

