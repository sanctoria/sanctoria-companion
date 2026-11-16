<?php
/**
 * Elementor integration: bundled theme fonts in Elementor's font picker (served
 * locally by the theme, never from Google), and a reserved widget category.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fonts the Sanctoria theme bundles.
 *
 * @return array Family => group.
 */
function sanctoria_companion_bundled_fonts() {
	return apply_filters(
		'sanctoria_companion_bundled_fonts',
		array(
			'Inter'            => 'sanctoria',
			'DM Sans'          => 'sanctoria',
			'Playfair Display' => 'sanctoria',
			'Lora'             => 'sanctoria',
		)
	);
}

/**
 * Move the bundled families out of Elementor's Google group so Elementor does
 * not request them from Google; the theme prints local @font-face rules.
 *
 * @param array $fonts Additional fonts.
 * @return array
 */
function sanctoria_companion_elementor_fonts( $fonts ) {
	if ( ! sanctoria_companion_theme_active() ) {
		return $fonts;
	}
	return array_merge( (array) $fonts, sanctoria_companion_bundled_fonts() );
}
add_filter( 'elementor/fonts/additional_fonts', 'sanctoria_companion_elementor_fonts' );

/**
 * Font group label in the Elementor picker.
 *
 * @param array $groups Groups.
 * @return array
 */
function sanctoria_companion_elementor_font_groups( $groups ) {
	if ( ! sanctoria_companion_theme_active() ) {
		return $groups;
	}
	$label = sanctoria_companion_is_white_label() ? __( 'Theme fonts', 'sanctoria-companion' ) : __( 'Sanctoria (bundled)', 'sanctoria-companion' );
	return array_merge( array( 'sanctoria' => $label ), (array) $groups );
}
add_filter( 'elementor/fonts/groups', 'sanctoria_companion_elementor_font_groups' );

/**
 * Reserve widget categories for Sanctoria widgets (Sanctoria Elements, planned with Pro).
 * Nothing is registered unless a module or add-on adds categories via the filter.
 *
 * @param \Elementor\Elements_Manager $manager Elements manager.
 */
function sanctoria_companion_elementor_categories( $manager ) {
	/**
	 * Filter Elementor widget categories registered by Sanctoria.
	 *
	 * @param array $categories slug => array( 'title' => ..., 'icon' => ... ).
	 */
	$categories = apply_filters( 'sanctoria_companion_elementor_categories', array() );
	foreach ( (array) $categories as $slug => $args ) {
		$manager->add_category( sanitize_key( $slug ), (array) $args );
	}
}
add_action( 'elementor/elements/categories_registered', 'sanctoria_companion_elementor_categories' );

/**
 * Hook for registering Sanctoria widgets (used by add-ons; none ship in the free plugin yet).
 *
 * @param \Elementor\Widgets_Manager $widgets Widgets manager.
 */
function sanctoria_companion_elementor_widgets( $widgets ) {
	/**
	 * Fires when Sanctoria widgets can be registered with Elementor.
	 *
	 * @param \Elementor\Widgets_Manager $widgets Widgets manager.
	 */
	do_action( 'sanctoria_companion_register_elementor_widgets', $widgets );
}
add_action( 'elementor/widgets/register', 'sanctoria_companion_elementor_widgets' );

/**
 * Whether Sanctoria turns Elementor's Google Fonts loading off by default.
 *
 * @return bool
 */
function sanctoria_companion_disable_elementor_google_fonts() {
	/**
	 * Filter whether Elementor's Google Fonts are off by default (return false to opt out).
	 * An explicit choice saved in Elementor > Settings > Advanced always wins.
	 *
	 * @param bool $disable Default true.
	 */
	return (bool) apply_filters( 'sanctoria_companion_disable_elementor_google_fonts', true );
}

/**
 * Default for Elementor's "Google Fonts" setting while it has never been saved:
 * off, so pages make no requests to fonts.googleapis.com / fonts.gstatic.com.
 * Once the option is stored (the user saved Elementor settings), it is used as is.
 *
 * @param mixed $default_value Default passed to get_option().
 * @return mixed
 */
function sanctoria_companion_elementor_google_font_default( $default_value ) {
	if ( '__sanctoria_unset__' === $default_value || ! sanctoria_companion_disable_elementor_google_fonts() ) {
		return $default_value;
	}
	return '0';
}
add_filter( 'default_option_elementor_google_font', 'sanctoria_companion_elementor_google_font_default' );

/**
 * Current Google Fonts state for System Status.
 *
 * @return array array( value, state ).
 */
function sanctoria_companion_elementor_google_fonts_status() {
	$stored = get_option( 'elementor_google_font', '__sanctoria_unset__' );
	if ( '__sanctoria_unset__' !== $stored ) {
		return '1' === (string) $stored
			? array( __( 'Loaded from Google (turned on in Elementor > Settings > Advanced)', 'sanctoria-companion' ), 'warn' )
			: array( __( 'Off (set in Elementor > Settings > Advanced)', 'sanctoria-companion' ), 'ok' );
	}
	if ( sanctoria_companion_disable_elementor_google_fonts() ) {
		return array( __( 'Off by default (Sanctoria Companion). Turn on in Elementor > Settings > Advanced if you need Google Fonts.', 'sanctoria-companion' ), 'ok' );
	}
	return array( __( 'Loaded from Google (Elementor default; Sanctoria default turned off by a filter)', 'sanctoria-companion' ), 'warn' );
}
