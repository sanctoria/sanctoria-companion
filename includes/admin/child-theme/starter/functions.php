<?php
/**
 * Sanctoria Child functions.
 *
 * Add your own PHP below. This file loads before the parent theme's
 * functions.php, so you can use Sanctoria's filters and actions here.
 *
 * @package Sanctoria_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Load this child theme's style.css after Sanctoria's stylesheet.
 * (Sanctoria loads its own style.css itself; nothing else is needed.)
 */
function sanctoria_child_enqueue_styles() {
	wp_enqueue_style(
		'sanctoria-child-style',
		get_stylesheet_uri(),
		array( 'sanctoria-style' ),
		wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'sanctoria_child_enqueue_styles', 20 );

/**
 * First activation: copy Sanctoria's Customizer settings, logo and menu
 * locations (WordPress keeps them per theme), so the site looks the same.
 * Runs once and never overwrites settings made in the child theme.
 */
function sanctoria_child_copy_parent_settings() {
	if ( get_option( 'sanctoria_child_settings_copied' ) ) {
		return;
	}
	$parent = get_option( 'theme_mods_sanctoria' );
	$child  = get_option( 'theme_mods_sanctoria-child' );
	if ( is_array( $parent ) ) {
		update_option( 'theme_mods_sanctoria-child', array_merge( $parent, is_array( $child ) ? $child : array() ) );
	}
	update_option( 'sanctoria_child_settings_copied', 1, false );
}
add_action( 'after_switch_theme', 'sanctoria_child_copy_parent_settings', 5 );

/*
 * Your PHP goes below this line. Example: hide the "Powered by" footer credit.
 *
 * add_filter( 'sanctoria_show_footer_credit', '__return_false' );
 */
