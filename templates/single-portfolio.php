<?php
/**
 * Fallback single project page: title, project facts, the gallery (grid or slider,
 * opening in the lightbox), the description and links to the previous and next
 * projects. Copy single-sanctoria_portfolio.php into a theme to override it; an
 * Elementor or Sanctoria Pro "Single" template takes over when one is assigned.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$sanctoria_companion_located = function_exists( 'sanctoria_elementor_location' ) ? sanctoria_elementor_location( 'single' ) : ( function_exists( 'elementor_theme_do_location' ) && elementor_theme_do_location( 'single' ) );

if ( ! $sanctoria_companion_located ) :
	?>
<div class="site-content sc-project-page">
	<main id="primary" class="site-main">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'sc-project' ); ?>>
				<header class="entry-header sc-project__header">
					<?php the_title( '<h1 class="entry-title sc-project__title">', '</h1>' ); ?>
					<?php if ( has_excerpt() ) : ?>
						<p class="sc-project__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>
					<?php echo sanctoria_companion_portfolio_facts_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the renderer. ?>
				</header>
				<?php echo sanctoria_companion_portfolio_gallery_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the renderer. ?>
				<div class="entry-content sc-project__content">
					<?php
					the_content();
					wp_link_pages(
						array(
							'before' => '<nav class="page-links" aria-label="' . esc_attr__( 'Page', 'sanctoria-companion' ) . '">' . esc_html__( 'Pages:', 'sanctoria-companion' ),
							'after'  => '</nav>',
						)
					);
					?>
				</div>
			</article>
			<?php
			the_post_navigation(
				array(
					'aria_label' => __( 'More projects', 'sanctoria-companion' ),
					'prev_text'  => '<span class="nav-subtitle">' . esc_html__( 'Previous project:', 'sanctoria-companion' ) . '</span> <span class="nav-title">%title</span>',
					'next_text'  => '<span class="nav-subtitle">' . esc_html__( 'Next project:', 'sanctoria-companion' ) . '</span> <span class="nav-title">%title</span>',
				)
			);
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
		endwhile;
		?>
	</main>
</div>
	<?php
endif;

get_footer();
