<?php
/**
 * Header & Footer Builder admin screen.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add the screen to the Sanctoria menu.
 *
 * @param array $pages Pages.
 * @return array
 */
function sanctoria_companion_hf_admin_page( $pages ) {
	$pages['sanctoria-header-footer'] = array(
		'title'      => __( 'Header & Footer', 'sanctoria-companion' ),
		'capability' => 'edit_theme_options',
		'callback'   => 'sanctoria_companion_render_header_footer',
		'theme_only' => true,
		'position'   => 25,
	);
	return $pages;
}
add_filter( 'sanctoria_companion_admin_pages', 'sanctoria_companion_hf_admin_page' );

/**
 * Pro elements shown as labeled previews when Sanctoria Companion Pro is not installed.
 *
 * @return array
 */
function sanctoria_companion_hf_pro_teasers() {
	if ( defined( 'SANCTORIA_PRO_VERSION' ) || sanctoria_companion_is_white_label() ) {
		return array();
	}
	return array(
		__( 'Separate mobile header layout', 'sanctoria-companion' ),
		__( 'Headers and footers built with Elementor, shown by conditions (pages, posts, archives, shop, specific IDs)', 'sanctoria-companion' ),
		__( 'Per-page header and footer choice', 'sanctoria-companion' ),
		__( 'Account, widget area, off-canvas button and Elementor template elements', 'sanctoria-companion' ),
		__( 'Sticky effects: shrink, color change, hide on scroll down, logo swap', 'sanctoria-companion' ),
		__( 'Full-screen off-canvas menu with extra content', 'sanctoria-companion' ),
		__( 'Mega menus with images, custom widths and Elementor template content', 'sanctoria-companion' ),
		__( 'Single, archive, search and 404 templates with Site Builder widgets', 'sanctoria-companion' ),
		__( 'One-page effects: section snapping, dot navigation, scroll progress, back to top', 'sanctoria-companion' ),
	);
}

/**
 * Assets for the builder screen.
 *
 * @param string $hook Screen hook.
 */
function sanctoria_companion_hf_admin_assets( $hook ) {
	if ( false === strpos( (string) $hook, 'sanctoria-header-footer' ) ) {
		return;
	}
	wp_enqueue_style( 'sanctoria-companion-hf-builder', SANCTORIA_COMPANION_URL . 'assets/css/hf-builder.css', array( 'dashicons' ), SANCTORIA_COMPANION_VERSION );
	wp_enqueue_script( 'sanctoria-companion-hf-builder', SANCTORIA_COMPANION_URL . 'assets/js/hf-builder.js', array( 'wp-a11y' ), SANCTORIA_COMPANION_VERSION, true );

	$elements = array();
	foreach ( sanctoria_companion_hf_elements() as $id => $el ) {
		unset( $el['render'] );
		$elements[ $id ] = $el;
	}
	$rows = array();
	foreach ( array( 'header', 'footer' ) as $area ) {
		$rows[ $area ] = sanctoria_companion_hf_row_fields( $area );
	}

	wp_localize_script(
		'sanctoria-companion-hf-builder',
		'sanctoriaHF',
		array(
			'data'       => sanctoria_companion_hf_data(),
			'config'     => sanctoria_companion_hf_config(),
			'elements'   => $elements,
			'rowFields'  => $rows,
			'rows'       => sanctoria_companion_hf_rows(),
			'zones'      => array(
				'header' => sanctoria_companion_hf_zones( 'header' ),
				'footer' => sanctoria_companion_hf_zones( 'footer' ),
			),
			'previewUrl' => home_url( '/' ),
			'licenseUrl' => class_exists( 'Sanctoria_Pro_License' ) ? Sanctoria_Pro_License::admin_url() : '',
			'i18n'       => array(
				'rows'         => array(
					'top'    => __( 'Top row', 'sanctoria-companion' ),
					'main'   => __( 'Main row', 'sanctoria-companion' ),
					'bottom' => __( 'Bottom row', 'sanctoria-companion' ),
				),
				'zones'        => array(
					'start'  => __( 'Start', 'sanctoria-companion' ),
					'center' => __( 'Center', 'sanctoria-companion' ),
					'end'    => __( 'End', 'sanctoria-companion' ),
					'c1'     => __( 'Column 1', 'sanctoria-companion' ),
					'c2'     => __( 'Column 2', 'sanctoria-companion' ),
					'c3'     => __( 'Column 3', 'sanctoria-companion' ),
					'c4'     => __( 'Column 4', 'sanctoria-companion' ),
				),
				'add'          => __( 'Add element', 'sanctoria-companion' ),
				/* translators: %s: zone name, e.g. "Main row, End". */
				'addTo'        => __( 'Add element to %s', 'sanctoria-companion' ),
				'noneLeft'     => __( 'Every element is already placed.', 'sanctoria-companion' ),
				'settings'     => __( 'Settings', 'sanctoria-companion' ),
				/* translators: %s: element name. */
				'settingsFor'  => __( '%s settings', 'sanctoria-companion' ),
				/* translators: %s: element name. */
				'remove'       => __( 'Remove %s', 'sanctoria-companion' ),
				/* translators: %s: row name. */
				'rowSettings'  => __( '%s settings', 'sanctoria-companion' ),
				'close'        => __( 'Close', 'sanctoria-companion' ),
				'done'         => __( 'Done', 'sanctoria-companion' ),
				/* translators: 1: element name, 2: zone name. */
				'moved'        => __( '%1$s moved to %2$s.', 'sanctoria-companion' ),
				/* translators: 1: element name, 2: zone name. */
				'added'        => __( '%1$s added to %2$s.', 'sanctoria-companion' ),
				/* translators: %s: element name. */
				'removed'      => __( '%s removed.', 'sanctoria-companion' ),
				'moveHelp'     => __( 'Drag to move, or focus an element and use the left and right arrow keys.', 'sanctoria-companion' ),
				'locked'       => __( 'Locked: activate your Sanctoria Pro license to edit. It keeps showing on your site.', 'sanctoria-companion' ),
				'lockedDevice' => __( 'This layout is locked until a Pro license is activated. If one is saved, it keeps showing on your site.', 'sanctoria-companion' ),
				'activate'     => __( 'Activate license', 'sanctoria-companion' ),
				'pro'          => __( 'Pro', 'sanctoria-companion' ),
				'network'      => __( 'Network', 'sanctoria-companion' ),
				'url'          => __( 'Link, email or phone', 'sanctoria-companion' ),
				'addLink'      => __( 'Add link', 'sanctoria-companion' ),
				'removeLink'   => __( 'Remove link', 'sanctoria-companion' ),
				'unsaved'      => __( 'You have unsaved changes.', 'sanctoria-companion' ),
				'mobileAuto'   => __( 'On phones, menus move into the slide-in menu (opened by a menu button added to the main row), the center zone stays, and buttons hide on small screens.', 'sanctoria-companion' ),
				'empty'        => __( 'Drop elements here', 'sanctoria-companion' ),
				'areas'        => __( 'Area', 'sanctoria-companion' ),
				'tabHeader'    => __( 'Header', 'sanctoria-companion' ),
				'tabFooter'    => __( 'Footer', 'sanctoria-companion' ),
				'useHeader'    => __( 'Use this builder for the site header', 'sanctoria-companion' ),
				'useFooter'    => __( 'Use this builder for the site footer', 'sanctoria-companion' ),
				'builderOn'    => __( 'On: visitors see this layout', 'sanctoria-companion' ),
				'builderOff'   => __( 'Off: Theme Options layout is used', 'sanctoria-companion' ),
				'devices'      => __( 'Layout for', 'sanctoria-companion' ),
				'mobileEmpty'  => __( 'Leave the phone layout empty to use the desktop layout on phones too.', 'sanctoria-companion' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'sanctoria_companion_hf_admin_assets' );

/**
 * Render the screen. The builder app fills #sanctoria-hf-app; the form posts
 * the layout as JSON.
 */
function sanctoria_companion_render_header_footer() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$data    = sanctoria_companion_hf_data();
	$teasers = sanctoria_companion_hf_pro_teasers();
	echo '<div class="wrap sanctoria-companion-wrap sanctoria-hf-wrap">';
	sanctoria_companion_screen_header( __( 'Header & Footer Builder', 'sanctoria-companion' ) );

	if ( isset( $_GET['updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Header and footer saved.', 'sanctoria-companion' ) . '</p></div>';
	}
	if ( isset( $_GET['reset'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Header and footer reset to the defaults.', 'sanctoria-companion' ) . '</p></div>';
	}
	?>
	<p class="sanctoria-hf-intro"><?php esc_html_e( 'Build the site header and footer from rows and elements. While the builder is off for an area, the header or footer from Theme Options is used.', 'sanctoria-companion' ); ?></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="sanctoria-hf-form">
		<input type="hidden" name="action" value="sanctoria_companion_hf_save">
		<?php wp_nonce_field( 'sanctoria_companion_hf_save' ); ?>
		<input type="hidden" name="sanctoria_hf" id="sanctoria-hf-json" value="<?php echo esc_attr( wp_json_encode( $data ) ); ?>">
		<div id="sanctoria-hf-app" class="sanctoria-hf-app">
			<noscript><p><?php esc_html_e( 'The builder needs JavaScript.', 'sanctoria-companion' ); ?></p></noscript>
		</div>
		<p class="sanctoria-hf-actions">
			<?php submit_button( __( 'Save header & footer', 'sanctoria-companion' ), 'primary', 'submit', false ); ?>
			<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View site', 'sanctoria-companion' ); ?></a>
		</p>
	</form>
	<?php if ( $teasers ) : ?>
		<aside class="sanctoria-hf-pro" aria-labelledby="sanctoria-hf-pro-title">
			<h2 id="sanctoria-hf-pro-title"><span class="sanctoria-hf-badge"><?php esc_html_e( 'Pro', 'sanctoria-companion' ); ?></span> <?php esc_html_e( 'More with Sanctoria Pro', 'sanctoria-companion' ); ?></h2>
			<ul>
				<?php foreach ( $teasers as $teaser ) : ?>
					<li><?php echo esc_html( $teaser ); ?></li>
				<?php endforeach; ?>
			</ul>
			<p><a href="<?php echo esc_url( 'https://sanctoria.com/' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See what Pro adds', 'sanctoria-companion' ); ?></a></p>
		</aside>
	<?php endif; ?>
	<section class="sanctoria-hf-preview" aria-labelledby="sanctoria-hf-preview-title">
		<div class="sanctoria-hf-preview__bar">
			<h2 id="sanctoria-hf-preview-title"><?php esc_html_e( 'Live preview', 'sanctoria-companion' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Updates as you edit. Visitors see changes only after you save.', 'sanctoria-companion' ); ?></p>
			<div class="sanctoria-hf-preview__sizes" role="group" aria-label="<?php esc_attr_e( 'Preview width', 'sanctoria-companion' ); ?>">
				<button type="button" class="button" data-width="100%" aria-pressed="true"><?php esc_html_e( 'Desktop', 'sanctoria-companion' ); ?></button>
				<button type="button" class="button" data-width="390px" aria-pressed="false"><?php esc_html_e( 'Phone', 'sanctoria-companion' ); ?></button>
			</div>
		</div>
		<div class="sanctoria-hf-preview__frame"><iframe name="sanctoria-hf-preview" title="<?php esc_attr_e( 'Site preview', 'sanctoria-companion' ); ?>" src="<?php echo esc_url( add_query_arg( 'sanctoria_hf_frame', '1', home_url( '/' ) ) ); ?>" loading="lazy"></iframe></div>
	</section>
	<form method="post" action="<?php echo esc_url( add_query_arg( 'sanctoria_hf_frame', '1', home_url( '/' ) ) ); ?>" target="sanctoria-hf-preview" id="sanctoria-hf-preview-form" hidden>
		<input type="hidden" name="sanctoria_hf_preview" value="">
		<input type="hidden" name="sanctoria_hf_preview_nonce" value="<?php echo esc_attr( wp_create_nonce( 'sanctoria_hf_preview' ) ); ?>">
	</form>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sanctoria-hf-reset">
		<input type="hidden" name="action" value="sanctoria_companion_hf_reset">
		<?php wp_nonce_field( 'sanctoria_companion_hf_reset' ); ?>
		<button type="submit" class="button-link button-link-delete" data-confirm="<?php esc_attr_e( 'Reset the header and footer layouts to the defaults?', 'sanctoria-companion' ); ?>"><?php esc_html_e( 'Reset layouts to defaults', 'sanctoria-companion' ); ?></button>
	</form>
	<?php
	echo '</div>';
}

/**
 * Save handler.
 */
function sanctoria_companion_hf_save() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change the header and footer.', 'sanctoria-companion' ), 403 );
	}
	check_admin_referer( 'sanctoria_companion_hf_save' );
	$raw = isset( $_POST['sanctoria_hf'] ) ? json_decode( wp_unslash( $_POST['sanctoria_hf'] ), true ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, sanitized field by field below.
	update_option( SANCTORIA_COMPANION_HF_OPTION, sanctoria_companion_hf_sanitize( $raw ), true );
	wp_safe_redirect( sanctoria_companion_admin_url( 'header-footer', array( 'updated' => 1 ) ) );
	exit;
}
add_action( 'admin_post_sanctoria_companion_hf_save', 'sanctoria_companion_hf_save' );

/**
 * Reset handler: back to the default layouts (the builder stays on or off as it was).
 */
function sanctoria_companion_hf_reset() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change the header and footer.', 'sanctoria-companion' ), 403 );
	}
	check_admin_referer( 'sanctoria_companion_hf_reset' );
	$data                       = sanctoria_companion_hf_data();
	$defaults                   = sanctoria_companion_hf_defaults();
	$defaults['header_enabled'] = $data['header_enabled'];
	$defaults['footer_enabled'] = $data['footer_enabled'];
	update_option( SANCTORIA_COMPANION_HF_OPTION, $defaults, true );
	wp_safe_redirect( sanctoria_companion_admin_url( 'header-footer', array( 'reset' => 1 ) ) );
	exit;
}
add_action( 'admin_post_sanctoria_companion_hf_reset', 'sanctoria_companion_hf_reset' );
