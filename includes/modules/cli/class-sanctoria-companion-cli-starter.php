<?php
/**
 * WP-CLI: wp sanctoria starter.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manage Sanctoria starter sites.
 */
class Sanctoria_Companion_CLI_Starter {

	/**
	 * List available starter sites.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : table, csv, json or yaml.
	 * ---
	 * default: table
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp sanctoria starter list
	 *
	 * @subcommand list
	 * @param array $args       Positional.
	 * @param array $assoc_args Assoc.
	 */
	public function list_( $args, $assoc_args ) {
		$log  = Sanctoria_Companion_Importer::get_log();
		$rows = array();
		foreach ( sanctoria_companion_get_sites() as $id => $site ) {
			$rows[] = array(
				'slug'       => $id,
				'title'      => $site['title'],
				'categories' => implode( ',', $site['categories'] ),
				'requires'   => implode( ',', $site['required_plugins'] ),
				'pro'        => $site['pro'] ? ( $site['locked'] ? 'locked' : 'unlocked' ) : 'no',
				'imported'   => ( isset( $log['site'] ) && $log['site'] === $id ) ? ( empty( $log['complete'] ) ? 'incomplete' : 'yes' ) : '',
			);
		}
		WP_CLI\Utils\format_items( isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table', $rows, array( 'slug', 'title', 'categories', 'requires', 'pro', 'imported' ) );
	}

	/**
	 * Import a starter site.
	 *
	 * ## OPTIONS
	 *
	 * <slug>
	 * : Starter site slug (see wp sanctoria starter list).
	 *
	 * [--skip=<parts>]
	 * : Comma-separated parts to skip: content, customizer, elementor, widgets, front_page.
	 *
	 * ## EXAMPLES
	 *
	 *     wp sanctoria starter import business
	 *     wp sanctoria starter import shop --skip=front_page
	 *
	 * @param array $args       Positional.
	 * @param array $assoc_args Assoc.
	 */
	public function import( $args, $assoc_args ) {
		$slug    = sanitize_key( $args[0] );
		$options = Sanctoria_Companion_Importer::default_options();
		if ( ! empty( $assoc_args['skip'] ) ) {
			foreach ( explode( ',', $assoc_args['skip'] ) as $part ) {
				$options[ sanitize_key( trim( $part ) ) ] = false;
			}
		}
		foreach ( Sanctoria_Companion_Importer::steps() as $step => $label ) {
			WP_CLI::log( $label . '...' );
			do {
				$result = Sanctoria_Companion_Importer::run_step( $slug, $step, $options );
				if ( is_wp_error( $result ) ) {
					WP_CLI::error( $result->get_error_message() );
				}
			} while ( ! empty( $result['more'] ) );
			if ( ! empty( $result['message'] ) ) {
				WP_CLI::log( '  ' . $result['message'] );
			}
		}
		WP_CLI::success( sprintf( 'Imported "%s". Visit %s', $slug, home_url( '/' ) ) );
	}

	/**
	 * Remove the imported starter site (only items it created) and restore changed settings.
	 *
	 * ## OPTIONS
	 *
	 * [--yes]
	 * : Skip the confirmation.
	 *
	 * @param array $args       Positional.
	 * @param array $assoc_args Assoc.
	 */
	public function remove( $args, $assoc_args ) {
		$log = Sanctoria_Companion_Importer::get_log();
		if ( empty( $log['site'] ) ) {
			WP_CLI::warning( 'No imported starter site was recorded. Removing any tagged demo items anyway.' );
		}
		WP_CLI::confirm( 'Remove all imported demo items?', $assoc_args );
		$removed = Sanctoria_Companion_Importer::remove();
		if ( ! empty( $removed['kept'] ) ) {
			WP_CLI::log( 'Kept because they were changed after the import: ' . implode( ', ', $removed['kept'] ) );
		}
		WP_CLI::success( sprintf( 'Removed %d items, %d categories and %d menus.', $removed['posts'], $removed['terms'], $removed['menus'] ) );
	}
}
