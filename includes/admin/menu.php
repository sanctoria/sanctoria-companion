<?php
/**
 * Top-level "Sanctoria" admin menu.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Menu icon as a data URI (WordPress recolors it to match the admin color scheme).
 *
 * @return string
 */
function sanctoria_companion_menu_icon() {
	// A base64 data URI lets WordPress size the icon to 20px and tint it to the admin color scheme; a file URL renders as an untinted, full-size image.
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" d="M10 1 2.5 4v5.2c0 4.6 3.2 8.4 7.5 9.8 4.3-1.4 7.5-5.2 7.5-9.8V4L10 1Zm2.9 5.3c-.6-.5-1.6-.9-2.7-.9-1.3 0-2.1.6-2.1 1.3 0 .8.8 1.1 2.2 1.5 2 .5 3.4 1.2 3.4 3 0 1.9-1.7 3.1-4 3.1-1.5 0-2.9-.5-3.9-1.3l.9-1.4c.8.6 1.9 1.1 3 1.1 1.2 0 2-.5 2-1.3 0-.8-.8-1.1-2.3-1.5-1.9-.5-3.3-1.2-3.3-2.9 0-1.8 1.6-3 3.9-3 1.4 0 2.6.4 3.6 1.1l-.7 1.2Z"/></svg>';
	return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Admin menu icon data URI, the format WordPress core tints.
}

/**
 * Submenu pages. Add-ons can add their own through the filter.
 *
 * @return array slug => array( title, capability, callback, theme_only, position ).
 */
function sanctoria_companion_admin_pages() {
	$pages = array(
		'sanctoria-dashboard'                              => array(
			'title'      => __( 'Dashboard', 'sanctoria-companion' ),
			'capability' => 'edit_theme_options',
			'callback'   => 'sanctoria_companion_render_dashboard',
			'theme_only' => false,
			'position'   => 10,
		),
		'customize.php?autofocus[panel]=sanctoria_options' => array(
			'title'      => __( 'Theme Options', 'sanctoria-companion' ),
			'capability' => 'customize',
			'callback'   => '',
			'theme_only' => true,
			'position'   => 20,
		),
		'sanctoria-templates'                              => array(
			'title'      => __( 'Pre-made Templates', 'sanctoria-companion' ),
			'capability' => 'manage_options',
			'callback'   => 'sanctoria_companion_render_templates',
			'theme_only' => true,
			'position'   => 30,
		),
		'sanctoria-plugins'                                => array(
			'title'      => __( 'Recommended Plugins', 'sanctoria-companion' ),
			'capability' => 'install_plugins',
			'callback'   => 'sanctoria_companion_render_plugins',
			'theme_only' => false,
			'position'   => 40,
		),
		'sanctoria-icons'                                  => array(
			'title'      => __( 'Icons Manager', 'sanctoria-companion' ),
			'capability' => 'manage_options',
			'callback'   => 'sanctoria_companion_render_icons',
			'theme_only' => false,
			'position'   => 50,
		),
		'sanctoria-post-types'                             => array(
			'title'      => __( 'Post Type Builder', 'sanctoria-companion' ),
			'capability' => 'manage_options',
			'callback'   => 'sanctoria_companion_render_post_types',
			'theme_only' => false,
			'position'   => 60,
		),
		'sanctoria-status'                                 => array(
			'title'      => __( 'System Status', 'sanctoria-companion' ),
			'capability' => 'edit_theme_options',
			'callback'   => 'sanctoria_companion_render_status',
			'theme_only' => false,
			'position'   => 90,
		),
	);

	/**
	 * Filter the Sanctoria admin submenu pages.
	 *
	 * @param array $pages Pages keyed by menu slug.
	 */
	$pages = apply_filters( 'sanctoria_companion_admin_pages', $pages );
	uasort(
		$pages,
		function ( $a, $b ) {
			return ( isset( $a['position'] ) ? $a['position'] : 50 ) <=> ( isset( $b['position'] ) ? $b['position'] : 50 );
		}
	);
	return $pages;
}

/**
 * Register the menu.
 */
function sanctoria_companion_admin_menu() {
	$brand  = sanctoria_companion_brand();
	$hook   = add_menu_page( $brand, $brand, 'edit_theme_options', 'sanctoria-dashboard', 'sanctoria_companion_render_dashboard', sanctoria_companion_menu_icon(), 61 );
	$active = sanctoria_companion_theme_active();

	foreach ( sanctoria_companion_admin_pages() as $slug => $page ) {
		if ( ! empty( $page['theme_only'] ) && ! $active ) {
			continue;
		}
		add_submenu_page( 'sanctoria-dashboard', $page['title'] . ' &lsaquo; ' . $brand, $page['title'], $page['capability'], $slug, $page['callback'] ? $page['callback'] : '' );
	}

	/**
	 * Fires after the Sanctoria menu is registered.
	 *
	 * @param string $parent Parent menu slug.
	 * @param string $hook   Top-level page hook.
	 */
	do_action( 'sanctoria_companion_admin_menu', 'sanctoria-dashboard', $hook );

	// The theme's own Appearance > Sanctoria page defers to this menu.
	if ( $active ) {
		remove_submenu_page( 'themes.php', 'sanctoria' );
	}
}
add_action( 'admin_menu', 'sanctoria_companion_admin_menu', 99 );

/**
 * Keep Dashboard as the first Sanctoria submenu item, so the top-level menu opens it.
 *
 * Add-ons may register submenus under this parent before the companion menu runs
 * (for example Sanctoria Companion Pro's Site Templates CPT, via show_in_menu at
 * admin_menu priority 10). WordPress then uses that first item as the top-level link.
 */
function sanctoria_companion_promote_dashboard_submenu() {
	global $submenu;

	$parent = 'sanctoria-dashboard';
	if ( empty( $submenu[ $parent ] ) || ! is_array( $submenu[ $parent ] ) ) {
		return;
	}

	$dashboard = null;
	$rest      = array();

	foreach ( $submenu[ $parent ] as $item ) {
		if ( isset( $item[2] ) && 'sanctoria-dashboard' === $item[2] ) {
			if ( null === $dashboard ) {
				$item[0]   = __( 'Dashboard', 'sanctoria-companion' );
				$dashboard = $item;
			}
			continue;
		}
		$rest[] = $item;
	}

	if ( null === $dashboard ) {
		$brand     = sanctoria_companion_brand();
		$dashboard = array(
			__( 'Dashboard', 'sanctoria-companion' ),
			'edit_theme_options',
			'sanctoria-dashboard',
			__( 'Dashboard', 'sanctoria-companion' ) . ' &lsaquo; ' . $brand,
		);
	}

	$submenu[ $parent ] = array_merge( array( $dashboard ), $rest ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Reorder so Dashboard stays first.
}
add_action( 'admin_menu', 'sanctoria_companion_promote_dashboard_submenu', 999 );

/**
 * Send the theme's old dashboard URL to the companion dashboard.
 */
function sanctoria_companion_redirect_theme_dashboard() {
	global $pagenow;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect.
	if ( 'themes.php' === $pagenow && isset( $_GET['page'] ) && 'sanctoria' === $_GET['page'] && sanctoria_companion_theme_active() ) {
		wp_safe_redirect( sanctoria_companion_admin_url( 'dashboard' ) );
		exit;
	}
}
add_action( 'admin_init', 'sanctoria_companion_redirect_theme_dashboard' );

/**
 * Tags and attributes allowed in the bundled admin header icon (SVG).
 *
 * @return array
 */
function sanctoria_companion_menu_icon_kses() {
	return array(
		'svg'  => array(
			'xmlns'       => true,
			'viewbox'     => true,
			'width'       => true,
			'height'      => true,
			'aria-hidden' => true,
			'focusable'   => true,
		),
		'path' => array(
			'd'    => true,
			'fill' => true,
		),
	);
}

/**
 * Admin assets for companion screens.
 *
 * @param string $hook Page hook.
 */
function sanctoria_companion_admin_assets( $hook ) {
	if ( false === strpos( $hook, 'sanctoria-' ) ) {
		return;
	}
	wp_enqueue_style( 'sanctoria-companion-admin', SANCTORIA_COMPANION_URL . 'assets/css/admin.css', array(), SANCTORIA_COMPANION_VERSION );

	if ( false !== strpos( $hook, 'sanctoria-templates' ) ) {
		wp_enqueue_script( 'sanctoria-companion-templates', SANCTORIA_COMPANION_URL . 'assets/js/templates.js', array( 'wp-i18n' ), SANCTORIA_COMPANION_VERSION, true );
		wp_set_script_translations( 'sanctoria-companion-templates', 'sanctoria-companion' );
		$steps = array();
		foreach ( Sanctoria_Companion_Importer::steps() as $id => $label ) {
			$steps[] = array(
				'id'    => $id,
				'label' => $label,
			);
		}
		wp_localize_script(
			'sanctoria-companion-templates',
			'sanctoriaCompanion',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'sanctoria_companion_import' ),
				'steps'   => $steps,
			)
		);
	}
}
add_action( 'admin_enqueue_scripts', 'sanctoria_companion_admin_assets' );

/**
 * Shared page header with the brand and tabs.
 *
 * @param string $title Screen title.
 */
function sanctoria_companion_screen_header( $title ) {
	?>
	<div class="sc-header">
		<div class="sc-header__brand">
			<?php if ( ! sanctoria_companion_is_white_label() ) : ?>
				<span class="sc-header__logo" aria-hidden="true"><?php echo wp_kses( (string) file_get_contents( SANCTORIA_COMPANION_DIR . 'assets/images/menu-icon.svg' ), sanctoria_companion_menu_icon_kses() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Bundled local file. ?></span>
			<?php endif; ?>
			<h1><?php echo esc_html( $title ); ?></h1>
		</div>
		<?php if ( ! sanctoria_companion_is_white_label() ) : ?>
			<span class="sc-header__version">
				<?php
				/* translators: %s: version. */
				printf( esc_html__( 'Companion %s', 'sanctoria-companion' ), esc_html( SANCTORIA_COMPANION_VERSION ) );
				?>
			</span>
		<?php endif; ?>
	</div>
	<hr class="wp-header-end">
	<?php
}

/**
 * Notice shown on theme-specific screens when Sanctoria is not the active theme.
 */
function sanctoria_companion_theme_inactive_notice() {
	?>
	<div class="notice notice-warning inline"><p>
		<?php esc_html_e( 'The Sanctoria theme is not active, so theme options and starter sites are hidden.', 'sanctoria-companion' ); ?>
		<?php if ( current_user_can( 'switch_themes' ) ) : ?>
			<a href="<?php echo esc_url( admin_url( 'themes.php' ) ); ?>"><?php esc_html_e( 'Go to Themes', 'sanctoria-companion' ); ?></a>
		<?php endif; ?>
	</p></div>
	<?php
}

/**
 * Place the Sanctoria menu directly below Dashboard.
 *
 * @param array $order Menu order.
 * @return array
 */
function sanctoria_companion_menu_order( $order ) {
	if ( ! is_array( $order ) ) {
		return $order;
	}
	$key = array_search( 'sanctoria-dashboard', $order, true );
	if ( false === $key ) {
		return $order;
	}
	unset( $order[ $key ] );
	$order = array_values( $order );
	$after = array_search( 'index.php', $order, true );
	array_splice( $order, false === $after ? 0 : $after + 1, 0, array( 'sanctoria-dashboard' ) );
	return $order;
}
add_filter( 'custom_menu_order', '__return_true' );
add_filter( 'menu_order', 'sanctoria_companion_menu_order', 20 );
