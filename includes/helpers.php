<?php
/**
 * Shared helpers.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the Sanctoria theme (or a child of it) is active.
 *
 * @return bool
 */
function sanctoria_companion_theme_active() {
	return 'sanctoria' === get_template();
}

/**
 * Whether white label mode is on (hides Sanctoria branding and cross-promotion).
 *
 * @return bool
 */
function sanctoria_companion_is_white_label() {
	return (bool) apply_filters( 'sanctoria_white_label_active', false ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared Sanctoria product-line hook.
}

/**
 * Brand name used in admin UI: "Sanctoria", or a generic label in white label mode.
 *
 * @return string
 */
function sanctoria_companion_brand() {
	if ( ! sanctoria_companion_is_white_label() ) {
		return __( 'Sanctoria', 'sanctoria-companion' );
	}
	/**
	 * Custom brand name when white label is on. Empty uses the generic "Theme".
	 *
	 * @param string $brand Brand name.
	 */
	$custom = apply_filters( 'sanctoria_white_label_brand', '' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared Sanctoria product-line hook.
	return $custom ? $custom : __( 'Theme', 'sanctoria-companion' );
}

/**
 * Admin URL of a companion screen.
 *
 * @param string $page Page slug suffix (dashboard, templates, status).
 * @param array  $args Extra query args.
 * @return string
 */
function sanctoria_companion_admin_url( $page = 'dashboard', $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => 'sanctoria-' . $page ), $args ), admin_url( 'admin.php' ) );
}

/**
 * Plugin state for a plugin file: active, inactive (installed) or missing.
 *
 * @param string $file Plugin basename, e.g. elementor/elementor.php.
 * @return string
 */
function sanctoria_companion_plugin_state( $file ) {
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	if ( is_plugin_active( $file ) ) {
		return 'active';
	}
	$plugins = get_plugins();
	return isset( $plugins[ $file ] ) ? 'inactive' : 'missing';
}

/**
 * Known third-party plugins a starter site may require.
 *
 * @return array slug => array( name, file ).
 */
function sanctoria_companion_known_plugins() {
	return apply_filters(
		'sanctoria_companion_known_plugins',
		array(
			'elementor'   => array(
				'name' => 'Elementor',
				'file' => 'elementor/elementor.php',
			),
			'woocommerce' => array(
				'name' => 'WooCommerce',
				'file' => 'woocommerce/woocommerce.php',
			),
		)
	);
}

/**
 * Nonce-protected core URL to install (from WordPress.org) or activate a plugin.
 *
 * @param string $slug Plugin slug.
 * @param string $file Plugin basename.
 * @return string Empty when the user lacks the capability or no action applies.
 */
function sanctoria_companion_plugin_action_url( $slug, $file ) {
	$state = sanctoria_companion_plugin_state( $file );
	if ( 'missing' === $state && current_user_can( 'install_plugins' ) ) {
		return wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=' . rawurlencode( $slug ) ), 'install-plugin_' . $slug );
	}
	if ( 'inactive' === $state && current_user_can( 'activate_plugins' ) ) {
		return wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $file ) ), 'activate-plugin_' . $file );
	}
	return '';
}

/**
 * Known SEO plugins that already output Organization, WebSite, Article or
 * BreadcrumbList schema. Used to avoid overlapping JSON-LD.
 *
 * @return array slug => array( name, active ).
 */
function sanctoria_companion_seo_plugins() {
	$plugins = array(
		'wordpress-seo'       => array(
			'name'   => 'Yoast SEO',
			'active' => defined( 'WPSEO_VERSION' ),
		),
		'seo-by-rank-math'    => array(
			'name'   => 'Rank Math',
			'active' => defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' ),
		),
		'wp-seopress'         => array(
			'name'   => 'SEOPress',
			'active' => defined( 'SEOPRESS_VERSION' ),
		),
		'all-in-one-seo-pack' => array(
			'name'   => 'All in One SEO',
			'active' => defined( 'AIOSEO_VERSION' ) || function_exists( 'aioseo' ),
		),
		'autodescription'     => array(
			'name'   => 'The SEO Framework',
			'active' => defined( 'THE_SEO_FRAMEWORK_VERSION' ),
		),
	);

	/**
	 * Filter the SEO plugins that suppress Sanctoria schema output.
	 *
	 * @param array $plugins slug => array( name, active ).
	 */
	return apply_filters( 'sanctoria_companion_seo_plugins', $plugins );
}

/**
 * Name of an active overlapping SEO plugin, or empty if none.
 *
 * @return string
 */
function sanctoria_companion_seo_plugin_name() {
	foreach ( sanctoria_companion_seo_plugins() as $plugin ) {
		if ( ! empty( $plugin['active'] ) && ! empty( $plugin['name'] ) ) {
			return (string) $plugin['name'];
		}
	}
	return '';
}

/**
 * Whether an overlapping SEO plugin is active.
 *
 * @return bool
 */
function sanctoria_companion_seo_plugin_active() {
	return '' !== sanctoria_companion_seo_plugin_name();
}

/**
 * Sanitize posted data recursively: keys with sanitize_key(), values as plain text.
 *
 * Objects and other non-scalar values are dropped. Nesting is limited to 8 levels.
 *
 * @param mixed $value Value (already unslashed).
 * @param int   $depth Current depth.
 * @return mixed
 */
function sanctoria_companion_sanitize_deep( $value, $depth = 0 ) {
	if ( is_array( $value ) ) {
		$out = array();
		if ( $depth >= 8 ) {
			return $out;
		}
		foreach ( $value as $key => $item ) {
			$key = is_int( $key ) ? $key : sanitize_key( (string) $key );
			if ( '' === $key ) {
				continue;
			}
			$out[ $key ] = sanctoria_companion_sanitize_deep( $item, $depth + 1 );
		}
		return $out;
	}
	if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) ) {
		return $value;
	}
	return is_string( $value ) ? sanitize_text_field( $value ) : '';
}
