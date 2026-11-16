<?php
/**
 * Fallback archive for Portfolio, Team and Testimonials. Copy archive-{post_type}.php
 * into a theme to override it.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

if ( ! ( function_exists( 'elementor_theme_do_location' ) && elementor_theme_do_location( 'archive' ) ) ) :
	?>
<div class="site-content sc-archive">
	<main id="primary" class="site-main">
		<header class="page-header">
			<?php the_archive_title( '<h1 class="page-title">', '</h1>' ); ?>
			<?php the_archive_description( '<div class="archive-description">', '</div>' ); ?>
		</header>
		<?php if ( have_posts() ) : ?>
			<div class="sc-grid" style="--sc-columns:3">
				<?php
				while ( have_posts() ) :
					the_post();
					echo sanctoria_companion_card( get_post() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the card renderer.
				endwhile;
				?>
			</div>
			<?php the_posts_pagination(); ?>
		<?php else : ?>
			<p><?php esc_html_e( 'Nothing has been published here yet.', 'sanctoria-companion' ); ?></p>
		<?php endif; ?>
	</main>
	<?php get_sidebar(); ?>
</div>
	<?php
endif;

get_footer();
