<?php
/**
 * VECTOBOL — Articles récents de la barre latérale.
 *
 * Fournit le shortcode [vb_recent_posts].
 */

function vb_recent_posts_sidebar() {

    $query = new WP_Query([
        'post_type'           => 'post',
        'post_status'         => 'publish',
        'posts_per_page'      => 5,
        'ignore_sticky_posts' => true,
        'no_found_rows'       => true,
    ]);

    if (!$query->have_posts()) {
        return '<p>No news available</p>';
    }

    $output = '<ul class="vb-recent-posts">';

    while ($query->have_posts()) {
        $query->the_post();

        $output .= sprintf(
            '<li><a href="%1$s">%2$s</a></li>',
            esc_url(get_permalink()),
            esc_html(get_the_title())
        );
    }

    $output .= '</ul>';

    wp_reset_postdata();

    return $output;
}

add_shortcode('vb_recent_posts', 'vb_recent_posts_sidebar');
