<?php
/**
 * Module registry: each module can be switched on or off on the Modules tab.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Module definitions without labels (safe to read before translations load).
 * Add-ons can add modules here and give them labels through sanctoria_companion_modules.
 *
 * @return array id => array( file, default, cli_only ).
 */
function sanctoria_companion_module_definitions() {
	return apply_filters(
		'sanctoria_companion_module_definitions',
		array(
			'post_types' => array(
				'file'    => SANCTORIA_COMPANION_DIR . 'includes/modules/post-types/post-types.php',
				'default' => true,
			),
			'shop'       => array(
				'file'    => SANCTORIA_COMPANION_DIR . 'includes/modules/shop/shop.php',
				'default' => true,
			),
			'widgets'    => array(
				'file'    => SANCTORIA_COMPANION_DIR . 'includes/modules/elements/loader.php',
				'default' => true,
			),
			'sections'   => array(
				'file'    => SANCTORIA_COMPANION_DIR . 'includes/modules/sections/sections.php',
				'default' => true,
			),
			'schema'     => array(
				'file'    => SANCTORIA_COMPANION_DIR . 'includes/modules/schema/schema.php',
				'default' => true,
			),
			'cli'        => array(
				'file'     => SANCTORIA_COMPANION_DIR . 'includes/modules/cli/cli.php',
				'default'  => true,
				'cli_only' => true,
			),
		)
	);
}

/**
 * Registered modules with labels, for the Modules tab.
 *
 * @return array id => array( title, description, file, default ).
 */
function sanctoria_companion_modules() {
	$labels  = array(
		'post_types' => array(
			'title'       => __( 'Post Types', 'sanctoria-companion' ),
			'description' => __( 'Portfolio (with Portfolio Categories), Team and Testimonials content types, with archive pages, Elementor support and [sanctoria_portfolio], [sanctoria_team] and [sanctoria_testimonials] shortcodes.', 'sanctoria-companion' ),
		),
		'shop'       => array(
			'title'       => __( 'Shop: side cart, quick view, filters and wishlist', 'sanctoria-companion' ),
			'description' => __( 'WooCommerce cart drawer that opens from the header cart and after adding a product, a quick view window on product cards, category, price and in-stock filters on shop pages, a wishlist with a wishlist page and a distraction-free checkout. No page reloads, no jQuery. Runs only when WooCommerce is active.', 'sanctoria-companion' ),
		),
		'widgets'    => array(
			'title'       => __( 'Elementor widgets', 'sanctoria-companion' ),
			'description' => __( 'Free widgets in the Sanctoria Elements panel group: Breadcrumbs, Tabs, Accordion (with FAQ schema), Progress Bar, Timeline, Animated Headline, Before/After, Icon List, Info Box, Call to Action, Counter, Social Icons, Team Member, Alert, Map (OpenStreetMap, loads only on click) and Star Rating. Accessible, no jQuery, and each loads its files only on pages that use it. Runs only when Elementor is active.', 'sanctoria-companion' ),
		),
		'sections'   => array(
			'title'       => __( 'Section library', 'sanctoria-companion' ),
			'description' => __( 'A library button in the Elementor editor with ready-made sections (heroes, features, testimonials, pricing, FAQ, contact, Mass times, giving and more) that you add with one click and edit like any other section. Bundled with the plugin; nothing is downloaded from outside your site. Runs only when Elementor is active.', 'sanctoria-companion' ),
		),
		'schema'     => array(
			'title'       => __( 'Schema markup', 'sanctoria-companion' ),
			'description' => __( 'Adds Organization, WebSite, BreadcrumbList and Article structured data (JSON-LD) so search engines can understand the site. Automatically turned off on the front end when Yoast SEO, Rank Math, SEOPress, All in One SEO or The SEO Framework is active, so their markup is not doubled. Filters are available for developers.', 'sanctoria-companion' ),
		),
		'cli'        => array(
			'title'       => __( 'Command line (WP-CLI)', 'sanctoria-companion' ),
			'description' => __( 'wp sanctoria commands to list, import and remove starter sites, export and import theme settings, and show status. Loaded only when WP-CLI runs.', 'sanctoria-companion' ),
		),
	);
	$modules = array();
	foreach ( sanctoria_companion_module_definitions() as $id => $def ) {
		$modules[ $id ] = array_merge(
			array(
				'title'       => $id,
				'description' => '',
			),
			isset( $labels[ $id ] ) ? $labels[ $id ] : array(),
			$def
		);
	}

	/**
	 * Filter the modules shown on the Modules tab (add titles, descriptions or a 'pro' flag).
	 *
	 * @param array $modules Modules keyed by id.
	 */
	return apply_filters( 'sanctoria_companion_modules', $modules );
}

/**
 * Whether a module is enabled.
 *
 * @param string $id Module id.
 * @return bool
 */
function sanctoria_companion_module_enabled( $id ) {
	$modules = sanctoria_companion_module_definitions();
	if ( ! isset( $modules[ $id ] ) ) {
		return false;
	}
	$saved = get_option( 'sanctoria_companion_modules', array() );
	$saved = is_array( $saved ) ? $saved : array();
	return array_key_exists( $id, $saved ) ? (bool) $saved[ $id ] : ! empty( $modules[ $id ]['default'] );
}

/**
 * Load enabled modules.
 */
function sanctoria_companion_load_modules() {
	foreach ( sanctoria_companion_module_definitions() as $id => $module ) {
		if ( ! sanctoria_companion_module_enabled( $id ) ) {
			continue;
		}
		if ( ! empty( $module['cli_only'] ) && ! ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			continue;
		}
		if ( ! empty( $module['file'] ) && is_readable( $module['file'] ) ) {
			require_once $module['file'];
		}
	}
}
add_action( 'plugins_loaded', 'sanctoria_companion_load_modules', 5 );

/**
 * Save the Modules tab (admin-post handler).
 */
function sanctoria_companion_save_modules() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change modules.', 'sanctoria-companion' ), 403 );
	}
	check_admin_referer( 'sanctoria_companion_modules' );

	$posted = isset( $_POST['modules'] ) && is_array( $_POST['modules'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['modules'] ) ) : array();
	$values = array();
	foreach ( array_keys( sanctoria_companion_module_definitions() ) as $id ) {
		$values[ $id ] = in_array( $id, $posted, true ) ? 1 : 0;
	}
	update_option( 'sanctoria_companion_modules', $values, true );
	update_option( 'sanctoria_companion_flush_rewrite', 1, false );

	wp_safe_redirect(
		sanctoria_companion_admin_url(
			'dashboard',
			array(
				'tab'     => 'modules',
				'updated' => 1,
			)
		)
	);
	exit;
}
add_action( 'admin_post_sanctoria_companion_modules', 'sanctoria_companion_save_modules' );

/**
 * Flush rewrite rules once after activation or a module change.
 */
function sanctoria_companion_maybe_flush() {
	if ( get_option( 'sanctoria_companion_flush_rewrite' ) ) {
		delete_option( 'sanctoria_companion_flush_rewrite' );
		flush_rewrite_rules( false );
	}
}
add_action( 'init', 'sanctoria_companion_maybe_flush', 99 );
