<?php
/**
 * WP-CLI: wp sanctoria settings.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Export and import Sanctoria theme settings (Customizer values).
 */
class Sanctoria_Companion_CLI_Settings {

	/**
	 * Export settings as JSON.
	 *
	 * ## OPTIONS
	 *
	 * [--file=<file>]
	 * : Write to a file instead of standard output.
	 *
	 * @param array $args       Positional.
	 * @param array $assoc_args Assoc.
	 */
	public function export( $args, $assoc_args ) {
		$mods = array();
		foreach ( (array) get_theme_mods() as $key => $value ) {
			if ( 0 === strpos( (string) $key, 'sanctoria_' ) ) {
				$mods[ $key ] = $value;
			}
		}
		$json = wp_json_encode(
			array(
				'type'     => 'sanctoria-settings',
				'version'  => 1,
				'theme'    => wp_get_theme( get_template() )->get( 'Version' ),
				'settings' => $mods,
				'modules'  => get_option( 'sanctoria_companion_modules', array() ),
			),
			JSON_PRETTY_PRINT
		);
		if ( ! empty( $assoc_args['file'] ) ) {
			if ( false === file_put_contents( $assoc_args['file'], $json ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- CLI output file.
				WP_CLI::error( 'Could not write ' . $assoc_args['file'] );
			}
			WP_CLI::success( sprintf( 'Exported %d settings to %s', count( $mods ), $assoc_args['file'] ) );
			return;
		}
		WP_CLI::line( $json );
	}

	/**
	 * Import settings from a JSON file made by "wp sanctoria settings export".
	 * Values are checked against the theme's option list and sanitized.
	 *
	 * ## OPTIONS
	 *
	 * <file>
	 * : JSON file.
	 *
	 * @param array $args       Positional.
	 * @param array $assoc_args Assoc.
	 */
	public function import( $args, $assoc_args ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- WP-CLI signature.
		if ( ! sanctoria_companion_theme_active() ) {
			WP_CLI::error( 'Activate the Sanctoria theme first.' );
		}
		if ( ! is_readable( $args[0] ) ) {
			WP_CLI::error( 'Cannot read ' . $args[0] );
		}
		$data = json_decode( (string) file_get_contents( $args[0] ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- CLI input file.
		if ( ! is_array( $data ) || ( isset( $data['type'] ) && 'sanctoria-settings' !== $data['type'] ) ) {
			WP_CLI::error( 'This is not a Sanctoria settings file.' );
		}
		$settings = isset( $data['settings'] ) ? (array) $data['settings'] : $data;
		$result   = Sanctoria_Companion_Importer::apply_theme_mods( $settings );
		$skipped  = count( $settings ) - count( $result['values'] );
		if ( isset( $data['modules'] ) && is_array( $data['modules'] ) ) {
			$modules = array();
			foreach ( array_keys( sanctoria_companion_modules() ) as $id ) {
				if ( isset( $data['modules'][ $id ] ) ) {
					$modules[ $id ] = $data['modules'][ $id ] ? 1 : 0;
				}
			}
			if ( $modules ) {
				update_option( 'sanctoria_companion_modules', $modules, true );
			}
		}
		WP_CLI::success( sprintf( 'Imported %d settings%s.', count( $result['values'] ), $skipped ? sprintf( ' (%d unknown keys skipped)', $skipped ) : '' ) );
	}
}
