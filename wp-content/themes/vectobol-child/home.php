<?php
/**
 * VECTOBOL — Main blog archive (posts page).
 * Uses OceanWP's native post-entry templates and pagination.
 *
 * @package VECTOBOL
 */

get_header();
?>

<?php do_action( 'ocean_before_content_wrap' ); ?>

<div id="content-wrap" class="container clr">

    <?php do_action( 'ocean_before_primary' ); ?>

    <div id="primary" class="content-area clr">

        <?php do_action( 'ocean_before_content' ); ?>

        <div id="content" class="site-content clr">

            <?php do_action( 'ocean_before_content_inner' ); ?>

            <?php vb_blog_archive_render_header_and_filters(); ?>

            <?php if ( have_posts() ) : ?>

                <?php
                // Preserve Elementor archive support if a dedicated archive template exists.
                if ( ! function_exists( 'elementor_theme_do_location' ) || ! elementor_theme_do_location( 'archive' ) ) :
                    global $oceanwp_count;
                    $oceanwp_count = 0;
                    ?>

                    <div id="blog-entries" class="<?php oceanwp_blog_wrap_classes(); ?>">
                        <?php while ( have_posts() ) : the_post(); ?>
                            <?php
                            $oceanwp_count++;
                            get_template_part( 'partials/entry/layout', get_post_type() );
                            ?>
                        <?php endwhile; ?>
                    </div><!-- #blog-entries -->

                    <?php
                    if ( function_exists( 'oceanwp_blog_pagination' ) ) {
                        oceanwp_blog_pagination();
                    } else {
                        the_posts_pagination();
                    }
                    ?>

                <?php endif; ?>

            <?php else : ?>

                <?php vb_blog_archive_render_empty_state(); ?>

            <?php endif; ?>

            <?php do_action( 'ocean_after_content_inner' ); ?>

        </div><!-- #content -->

        <?php do_action( 'ocean_after_content' ); ?>

    </div><!-- #primary -->

    <?php do_action( 'ocean_after_primary' ); ?>

</div><!-- #content-wrap -->

<?php do_action( 'ocean_after_content_wrap' ); ?>

<?php get_footer(); ?>
