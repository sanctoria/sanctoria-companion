<?php
/**
 * White Label submenu: an information notice about the Pro add-on when it is not active.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add the teaser screen when Pro is not installed. Hidden in white label mode
 * (another product already turned the shared flag on).
 *
 * @param array $pages Pages.
 * @return array
 */
function sanctoria_companion_white_label_teaser_page( $pages ) {
	if ( defined( 'SANCTORIA_PRO_VERSION' ) || sanctoria_companion_is_white_label() ) {
		return $pages;
	}
	$pages['sanctoria-white-label'] = array(
		'title'      => __( 'White Label', 'sanctoria-companion' ),
		'capability' => 'manage_options',
		'callback'   => 'sanctoria_companion_render_white_label_teaser',
		'theme_only' => false,
		'position'   => 85,
	);
	return $pages;
}
add_filter( 'sanctoria_companion_admin_pages', 'sanctoria_companion_white_label_teaser_page' );

/**
 * White Label information notice (a Pro add-on feature, not part of this plugin).
 */
function sanctoria_companion_render_white_label_teaser() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	sanctoria_companion_screen_header( __( 'White Label', 'sanctoria-companion' ) );
	?>
	<div class="sc-card" style="max-width:720px">
		<h2>
			<span class="sc-badge sc-badge--pro"><?php esc_html_e( 'Pro', 'sanctoria-companion' ); ?></span>
			<?php esc_html_e( 'White Label', 'sanctoria-companion' ); ?>
		</h2>
		<p><?php esc_html_e( 'For client sites, Pro can rename the theme and the Sanctoria plugins, swap the theme screenshot, set a custom author and description, and hide Sanctoria branding, notices and this screen. Your client still gets every feature; they just will not see the Sanctoria name.', 'sanctoria-companion' ); ?></p>
		<p><?php esc_html_e( 'White label is a feature of the separate Sanctoria Companion Pro add-on. Nothing in this free plugin is limited by it.', 'sanctoria-companion' ); ?></p>
	</div>
	<?php
}
