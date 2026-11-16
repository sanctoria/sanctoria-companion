<?php
/**
 * WP-CLI commands: wp sanctoria starter|settings|status. Loaded only under WP-CLI.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

require_once __DIR__ . '/class-sanctoria-companion-cli-starter.php';
require_once __DIR__ . '/class-sanctoria-companion-cli-settings.php';

/**
 * Show Sanctoria status.
 *
 * ## OPTIONS
 *
 * [--format=<format>]
 * : table, csv, json or yaml.
 * ---
 * default: table
 * ---
 *
 * @param array $args       Positional.
 * @param array $assoc_args Assoc.
 */
function sanctoria_companion_cli_status( $args, $assoc_args ) {
	require_once SANCTORIA_COMPANION_DIR . 'includes/admin/system-status.php';
	$rows = array();
	foreach ( sanctoria_companion_status_rows() as $id => $row ) {
		$rows[] = array(
			'check'  => $row[0],
			'value'  => $row[1],
			'status' => $row[2],
		);
	}
	WP_CLI\Utils\format_items( isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table', $rows, array( 'check', 'value', 'status' ) );
}

WP_CLI::add_command( 'sanctoria starter', 'Sanctoria_Companion_CLI_Starter' );
WP_CLI::add_command( 'sanctoria settings', 'Sanctoria_Companion_CLI_Settings' );
WP_CLI::add_command( 'sanctoria status', 'sanctoria_companion_cli_status' );

/**
 * Let add-ons register more commands.
 */
do_action( 'sanctoria_companion_cli_register' );
