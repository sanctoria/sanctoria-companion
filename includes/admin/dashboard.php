<?php
/**
 * Sanctoria > Dashboard with Welcome and Modules tabs.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dashboard tabs. Add-ons add tabs through the filter.
 *
 * @return array slug => array( label, callback, capability ).
 */
function sanctoria_companion_dashboard_tabs() {
	$tabs = array(
		'welcome' => array(
			'label'      => __( 'Welcome', 'sanctoria-companion' ),
			'callback'   => 'sanctoria_companion_tab_welcome',
			'capability' => 'edit_theme_options',
		),
		'modules' => array(
			'label'      => __( 'Modules', 'sanctoria-companion' ),
			'callback'   => 'sanctoria_companion_tab_modules',
			'capability' => 'manage_options',
		),
	);

	/**
	 * Filter dashboard tabs.
	 *
	 * @param array $tabs Tabs keyed by slug.
	 */
	return apply_filters( 'sanctoria_companion_dashboard_tabs', $tabs );
}

/**
 * Customizer deep link.
 *
 * @param string $section Section id.
 * @return string
 */
function sanctoria_companion_customizer_link( $section ) {
	return add_query_arg( array( 'autofocus[section]' => $section ), admin_url( 'customize.php' ) );
}

/**
 * Render the dashboard.
 */
function sanctoria_companion_render_dashboard() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$tabs = array_filter(
		sanctoria_companion_dashboard_tabs(),
		function ( $tab ) {
			return current_user_can( isset( $tab['capability'] ) ? $tab['capability'] : 'manage_options' );
		}
	);
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab navigation only.
	$current = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'welcome';
	if ( ! isset( $tabs[ $current ] ) ) {
		$current = 'welcome';
	}
	?>
	<div class="wrap sc-wrap">
		<?php sanctoria_companion_screen_header( sanctoria_companion_brand() ); ?>
		<nav class="nav-tab-wrapper sc-tabs" aria-label="<?php esc_attr_e( 'Dashboard sections', 'sanctoria-companion' ); ?>">
			<?php foreach ( $tabs as $slug => $tab ) : ?>
				<a href="<?php echo esc_url( sanctoria_companion_admin_url( 'dashboard', array( 'tab' => $slug ) ) ); ?>" class="nav-tab<?php echo $slug === $current ? ' nav-tab-active' : ''; ?>"<?php echo $slug === $current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $tab['label'] ); ?></a>
			<?php endforeach; ?>
		</nav>
		<?php
		if ( is_callable( $tabs[ $current ]['callback'] ) ) {
			call_user_func( $tabs[ $current ]['callback'] );
		}
		?>
	</div>
	<?php
}

/**
 * Welcome tab.
 */
function sanctoria_companion_tab_welcome() {
	if ( ! sanctoria_companion_theme_active() ) {
		sanctoria_companion_theme_inactive_notice();
		return;
	}
	$white = sanctoria_companion_is_white_label();
	$theme = wp_get_theme( get_template() );
	$woo   = class_exists( 'WooCommerce' );
	$links = array(
		'sanctoria_colors'     => __( 'Colors', 'sanctoria-companion' ),
		'sanctoria_typography' => __( 'Typography', 'sanctoria-companion' ),
		'sanctoria_layout'     => __( 'Layout and sidebars', 'sanctoria-companion' ),
		'sanctoria_header'     => __( 'Header', 'sanctoria-companion' ),
		'sanctoria_footer'     => __( 'Footer', 'sanctoria-companion' ),
		'sanctoria_blog'       => __( 'Blog', 'sanctoria-companion' ),
		'sanctoria_buttons'    => __( 'Buttons', 'sanctoria-companion' ),
		'sanctoria_dark_mode'  => __( 'Dark mode', 'sanctoria-companion' ),
		'title_tagline'        => __( 'Logo and site title', 'sanctoria-companion' ),
	);
	if ( $woo ) {
		$links['sanctoria_shop'] = __( 'Shop layout', 'sanctoria-companion' );
	}
	$log = Sanctoria_Companion_Importer::get_log();
	?>
	<div class="sc-hero">
		<h2>
			<?php
			if ( $white ) {
				esc_html_e( 'Welcome', 'sanctoria-companion' );
			} else {
				/* translators: %s: theme version. */
				printf( esc_html__( 'Welcome to Sanctoria %s', 'sanctoria-companion' ), esc_html( $theme->get( 'Version' ) ) );
			}
			?>
		</h2>
		<p><?php esc_html_e( 'Start from a pre-made website, or set your colors, fonts and layout in the Customizer and build pages with blocks or Elementor.', 'sanctoria-companion' ); ?></p>
		<p class="sc-hero__actions">
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<a class="button button-primary button-hero" href="<?php echo esc_url( sanctoria_companion_admin_url( 'templates' ) ); ?>"><?php esc_html_e( 'Browse pre-made templates', 'sanctoria-companion' ); ?></a>
			<?php endif; ?>
			<a class="button button-hero sc-button-ghost" href="<?php echo esc_url( admin_url( 'customize.php?autofocus[panel]=sanctoria_options' ) ); ?>"><?php esc_html_e( 'Open Theme Options', 'sanctoria-companion' ); ?></a>
		</p>
	</div>
	<div class="sc-grid-cards">
		<div class="sc-card">
			<h2><?php esc_html_e( 'Getting started', 'sanctoria-companion' ); ?></h2>
			<ol>
				<li><a href="<?php echo esc_url( sanctoria_companion_admin_url( 'templates' ) ); ?>"><?php esc_html_e( 'Import a starter site, or start from scratch', 'sanctoria-companion' ); ?></a></li>
				<li><a href="<?php echo esc_url( sanctoria_companion_customizer_link( 'title_tagline' ) ); ?>"><?php esc_html_e( 'Upload your logo and set the site title', 'sanctoria-companion' ); ?></a></li>
				<li><a href="<?php echo esc_url( sanctoria_companion_customizer_link( 'sanctoria_colors' ) ); ?>"><?php esc_html_e( 'Choose your brand colors and fonts', 'sanctoria-companion' ); ?></a></li>
				<li><a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>"><?php esc_html_e( 'Create a menu and assign it to Primary Menu', 'sanctoria-companion' ); ?></a></li>
				<li><a href="<?php echo esc_url( admin_url( 'options-reading.php' ) ); ?>"><?php esc_html_e( 'Choose your front page', 'sanctoria-companion' ); ?></a></li>
			</ol>
			<?php if ( ! empty( $log['complete'] ) ) : ?>
				<p class="sc-muted">
					<?php
					/* translators: %s: starter site name. */
					printf( esc_html__( 'Imported starter site: %s.', 'sanctoria-companion' ), esc_html( $log['title'] ) );
					?>
				</p>
			<?php endif; ?>
		</div>
		<div class="sc-card">
			<h2><?php esc_html_e( 'Customize', 'sanctoria-companion' ); ?></h2>
			<ul class="sc-links">
				<?php foreach ( $links as $section => $label ) : ?>
					<li><a href="<?php echo esc_url( sanctoria_companion_customizer_link( $section ) ); ?>"><?php echo esc_html( $label ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<div class="sc-card">
			<h2><?php esc_html_e( 'System status', 'sanctoria-companion' ); ?></h2>
			<?php sanctoria_companion_status_table( true ); ?>
			<p><a href="<?php echo esc_url( sanctoria_companion_admin_url( 'status' ) ); ?>"><?php esc_html_e( 'Full system status', 'sanctoria-companion' ); ?></a></p>
		</div>
		<?php
		/**
		 * Fires after the default Welcome tab cards, for add-on cards.
		 */
		do_action( 'sanctoria_companion_dashboard_cards' );
		?>
	</div>
	<?php
}

/**
 * Modules tab.
 */
function sanctoria_companion_tab_modules() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display flag only.
	if ( isset( $_GET['updated'] ) ) {
		echo '<div class="notice notice-success is-dismissible inline"><p>' . esc_html__( 'Modules saved.', 'sanctoria-companion' ) . '</p></div>';
	}
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sc-modules">
		<input type="hidden" name="action" value="sanctoria_companion_modules">
		<?php wp_nonce_field( 'sanctoria_companion_modules' ); ?>
		<p class="sc-muted"><?php esc_html_e( 'Turn off what you do not use. Disabled modules load no code.', 'sanctoria-companion' ); ?></p>
		<div class="sc-grid-cards">
			<?php foreach ( sanctoria_companion_modules() as $id => $module ) : ?>
				<div class="sc-card sc-module">
					<label class="sc-toggle">
						<input type="checkbox" name="modules[]" value="<?php echo esc_attr( $id ); ?>" <?php checked( sanctoria_companion_module_enabled( $id ) ); ?>>
						<span class="sc-toggle__track" aria-hidden="true"></span>
						<span class="sc-toggle__label"><?php echo esc_html( $module['title'] ); ?></span>
					</label>
					<p><?php echo esc_html( $module['description'] ); ?></p>
					<?php if ( ! empty( $module['pro'] ) ) : ?>
						<span class="sc-badge sc-badge--pro"><?php esc_html_e( 'Pro', 'sanctoria-companion' ); ?></span>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php submit_button( __( 'Save modules', 'sanctoria-companion' ) ); ?>
	</form>
	<?php
}
