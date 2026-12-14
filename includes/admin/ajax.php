<?php
/**
 * AJAX handlers for imports.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Verify the request: capability and nonce.
 */
function sanctoria_companion_ajax_guard() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'You are not allowed to import starter sites.', 'sanctoria-companion' ) ), 403 );
	}
	if ( ! check_ajax_referer( 'sanctoria_companion_import', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Your session expired. Reload the page and try again.', 'sanctoria-companion' ) ), 403 );
	}
}

/**
 * Run one import step.
 */
function sanctoria_companion_ajax_import() {
	sanctoria_companion_ajax_guard();
	check_ajax_referer( 'sanctoria_companion_import', 'nonce' );
	$site    = isset( $_POST['site'] ) ? sanitize_key( wp_unslash( $_POST['site'] ) ) : '';
	$step    = isset( $_POST['step'] ) ? sanitize_key( wp_unslash( $_POST['step'] ) ) : '';
	$options = array();
	if ( isset( $_POST['options'] ) && is_array( $_POST['options'] ) ) {
		foreach ( wp_unslash( $_POST['options'] ) as $key => $value ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is cast below and keys are sanitized.
			$options[ sanitize_key( $key ) ] = '1' === (string) $value;
		}
	}
	$result = Sanctoria_Companion_Importer::run_step( $site, $step, $options );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ) );
	}
	wp_send_json_success( $result );
}
add_action( 'wp_ajax_sanctoria_companion_import', 'sanctoria_companion_ajax_import' );

/**
 * Remove the imported demo.
 */
function sanctoria_companion_ajax_remove() {
	sanctoria_companion_ajax_guard();
	$removed = Sanctoria_Companion_Importer::remove();
	/* translators: 1: posts, 2: terms, 3: menus. */
	$message = sprintf( __( 'Removed %1$d items, %2$d categories and %3$d menus.', 'sanctoria-companion' ), $removed['posts'], $removed['terms'], $removed['menus'] );
	if ( ! empty( $removed['kept'] ) ) {
		$message .= ' ' . __( 'Settings you changed after the import, such as your header and footer layout, were kept as they are.', 'sanctoria-companion' );
	}
	wp_send_json_success( array( 'message' => $message ) );
}
add_action( 'wp_ajax_sanctoria_companion_remove', 'sanctoria_companion_ajax_remove' );
