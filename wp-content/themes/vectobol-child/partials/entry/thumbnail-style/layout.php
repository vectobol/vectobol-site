<?php
/**
 * VECTOBOL child-theme override of OceanWP's thumbnail entry layout.
 *
 * Keeps the parent layout intact and adds a translated link to the full
 * article immediately after the excerpt on the blog index.
 *
 * @package VECTOBOL
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Get post format.
$format = get_post_format();

// Add classes to the blog entry post class.
$classes = oceanwp_post_entry_classes();

// Inner classes.
$inner_classes = array();

// Image position.
$position        = get_theme_mod( 'ocean_blog_thumbnail_image_position', 'left' );
$position        = $position ? $position : 'left';
$inner_classes[] = $position . '-position';

// Vertical position.
$ver_position    = get_theme_mod( 'ocean_blog_thumbnail_vertical_position', 'center' );
$ver_position    = $ver_position ? $ver_position : 'center';
$inner_classes[] = $ver_position;

// Turn inner classes into space-separated string.
$inner_classes = implode( ' ', $inner_classes ); ?>

<article id="post-<?php the_ID(); ?>" <?php post_class( $classes ); ?><?php oceanwp_schema_markup( 'blog_posting' ); ?>>

	<div class="blog-entry-inner clr <?php echo esc_attr( $inner_classes ); ?>">

		<?php
		// If image left.
		if ( 'left' === $position ) {

			// Featured Image.
			get_template_part( 'partials/entry/media/blog-entry', $format );

		}
		?>

		<div class="blog-entry-content">

			<?php
			// Category.
			get_template_part( 'partials/entry/thumbnail-style/category' );

			// Title.
			get_template_part( 'partials/entry/header' );

			// Content.
			get_template_part( 'partials/entry/content' );

			// Translated read-more link, only on the main blog index.
			if ( is_home() && function_exists( 'vb_blog_archive_labels' ) ) {
				$vb_blog_labels = vb_blog_archive_labels();
				?>
				<p class="vb-blog-read-more-wrap">
					<a class="vb-blog-read-more" href="<?php echo esc_url( get_permalink() ); ?>">
						<?php echo esc_html( $vb_blog_labels['read_more'] ); ?>
					</a>
				</p>
				<?php
			}
			?>

			<div class="blog-entry-bottom clr">

				<?php
				// Comments.
				get_template_part( 'partials/entry/thumbnail-style/comments' );

				// Date.
				get_template_part( 'partials/entry/thumbnail-style/date' );
				?>

			</div><!-- .blog-entry-bottom -->

		</div><!-- .blog-entry-content -->

		<?php
		// If image right.
		if ( 'right' === $position ) {

			// Featured Image.
			get_template_part( 'partials/entry/media/blog-entry', $format );

		}
		?>

		<?php
		$oe_disable_edit_post_active_status = get_option( 'oe_disable_edit_post_active_status', 'no' );
		if ( 'no' === $oe_disable_edit_post_active_status ) {
			ocean_edit_post();
		}
		?>

	</div><!-- .blog-entry-inner -->

</article><!-- #post-## -->
