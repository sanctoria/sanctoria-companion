<?php
/**
 * Customizer extension point for add-ons.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Let add-ons add sections to the theme's Theme Options panel.
 *
 * @param WP_Customize_Manager $wp_customize Manager.
 */
function sanctoria_companion_customize_register( $wp_customize ) {
	if ( ! sanctoria_companion_theme_active() ) {
		return;
	}
	/**
	 * Fires after the theme registered its Customizer controls. The panel id is "sanctoria_options".
	 *
	 * @param WP_Customize_Manager $wp_customize Manager.
	 * @param string               $panel        Theme Options panel id.
	 */
	do_action( 'sanctoria_companion_customize_register', $wp_customize, 'sanctoria_options' );
}
add_action( 'customize_register', 'sanctoria_companion_customize_register', 30 );
