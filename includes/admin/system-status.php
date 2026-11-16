<?php
/**
 * Sanctoria > System Status.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Status rows.
 *
 * @param bool $compact Only the key rows.
 * @return array List of array( label, value, state ) where state is ok, warn or muted.
 */
function sanctoria_companion_status_rows( $compact = false ) {
	$white = sanctoria_companion_is_white_label();
	$theme = wp_get_theme( get_template() );
	$rows  = array();

	if ( sanctoria_companion_theme_active() ) {
		$value = $theme->get( 'Version' );
		if ( is_child_theme() ) {
			/* translators: %s: child theme name. */
			$value .= ' ' . sprintf( __( '(child theme: %s)', 'sanctoria-companion' ), wp_get_theme()->get( 'Name' ) );
		}
		$rows['theme'] = array( $white ? __( 'Theme', 'sanctoria-companion' ) : __( 'Sanctoria theme', 'sanctoria-companion' ), $value, 'ok' );
	} else {
		$rows['theme'] = array( $white ? __( 'Theme', 'sanctoria-companion' ) : __( 'Sanctoria theme', 'sanctoria-companion' ), __( 'Not active', 'sanctoria-companion' ), 'warn' );
	}
	/* translators: %s: version. */
	$rows['companion'] = array( $white ? __( 'Companion plugin', 'sanctoria-companion' ) : __( 'Sanctoria Companion', 'sanctoria-companion' ), sprintf( __( 'Active (%s)', 'sanctoria-companion' ), SANCTORIA_COMPANION_VERSION ), 'ok' );

	$rows['wp']  = array( __( 'WordPress', 'sanctoria-companion' ), get_bloginfo( 'version' ), version_compare( get_bloginfo( 'version' ), '6.6', '>=' ) ? 'ok' : 'warn' );
	$rows['php'] = array( __( 'PHP', 'sanctoria-companion' ), PHP_VERSION, version_compare( PHP_VERSION, '7.4', '>=' ) ? 'ok' : 'warn' );

	$plugins = array(
		'elementor'     => array( 'Elementor', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '' ),
		'elementor_pro' => array( 'Elementor Pro', defined( 'ELEMENTOR_PRO_VERSION' ) ? ELEMENTOR_PRO_VERSION : '' ),
		'woocommerce'   => array( 'WooCommerce', defined( 'WC_VERSION' ) ? WC_VERSION : '' ),
	);
	foreach ( $plugins as $key => $plugin ) {
		$rows[ $key ] = array( $plugin[0], $plugin[1] ? $plugin[1] : __( 'Not active', 'sanctoria-companion' ), $plugin[1] ? 'ok' : 'muted' );
	}
	if ( defined( 'ELEMENTOR_VERSION' ) && ! $compact ) {
		$gf                   = sanctoria_companion_elementor_google_fonts_status();
		$rows['google_fonts'] = array( __( 'Elementor Google Fonts', 'sanctoria-companion' ), $gf[0], $gf[1] );
	}

	if ( function_exists( 'sanctoria_companion_module_enabled' ) && sanctoria_companion_module_enabled( 'schema' ) ) {
		$seo = function_exists( 'sanctoria_companion_seo_plugin_name' ) ? sanctoria_companion_seo_plugin_name() : '';
		if ( $seo ) {
			/* translators: %s: SEO plugin name. */
			$rows['schema'] = array( __( 'Schema markup', 'sanctoria-companion' ), sprintf( __( 'Off while %s is active, so schema is not doubled', 'sanctoria-companion' ), $seo ), 'muted' );
		} elseif ( function_exists( 'sanctoria_companion_schema_output_allowed' ) && sanctoria_companion_schema_output_allowed() ) {
			$rows['schema'] = array( __( 'Schema markup', 'sanctoria-companion' ), __( 'On (Organization, WebSite, BreadcrumbList, Article)', 'sanctoria-companion' ), 'ok' );
		} else {
			$rows['schema'] = array( __( 'Schema markup', 'sanctoria-companion' ), __( 'Off', 'sanctoria-companion' ), 'muted' );
		}
	}

	if ( ! $compact ) {
		$memory           = wp_convert_hr_to_bytes( (string) ini_get( 'memory_limit' ) );
		$rows['memory']   = array( __( 'PHP memory limit', 'sanctoria-companion' ), $memory < 0 ? __( 'No limit', 'sanctoria-companion' ) : size_format( $memory ), ( $memory < 0 || $memory >= 128 * MB_IN_BYTES ) ? 'ok' : 'warn' );
		$time             = (int) ini_get( 'max_execution_time' );
		$rows['time']     = array( __( 'PHP time limit', 'sanctoria-companion' ), 0 === $time ? __( 'No limit', 'sanctoria-companion' ) : $time . 's', ( 0 === $time || $time >= 60 ) ? 'ok' : 'warn' );
		$rows['upload']   = array( __( 'Max upload size', 'sanctoria-companion' ), size_format( wp_max_upload_size() ), 'ok' );
		$rows['perma']    = array( __( 'Permalinks', 'sanctoria-companion' ), get_option( 'permalink_structure' ) ? __( 'Pretty permalinks', 'sanctoria-companion' ) : __( 'Plain (pretty permalinks recommended)', 'sanctoria-companion' ), get_option( 'permalink_structure' ) ? 'ok' : 'warn' );
		$rows['modules']  = array(
			__( 'Modules on', 'sanctoria-companion' ),
			implode(
				', ',
				array_map(
					function ( $m ) {
						return $m['title'];
					},
					array_filter(
						sanctoria_companion_modules(),
						function ( $id ) {
							return sanctoria_companion_module_enabled( $id );
						},
						ARRAY_FILTER_USE_KEY
					)
				)
			),
			'ok',
		);
		$log              = Sanctoria_Companion_Importer::get_log();
		$rows['imported'] = array( __( 'Imported starter site', 'sanctoria-companion' ), ! empty( $log['title'] ) ? $log['title'] . ( empty( $log['complete'] ) ? ' ' . __( '(incomplete)', 'sanctoria-companion' ) : '' ) : __( 'None', 'sanctoria-companion' ), ! empty( $log['title'] ) && empty( $log['complete'] ) ? 'warn' : 'muted' );
	}

	/**
	 * Filter System Status rows (add-ons such as Sanctoria Companion Pro add their own).
	 *
	 * @param array $rows    Rows keyed by id: array( label, value, state ).
	 * @param bool  $compact Compact mode.
	 */
	return apply_filters( 'sanctoria_companion_status_rows', $rows, $compact );
}

/**
 * Render the status table.
 *
 * @param bool $compact Compact mode.
 */
function sanctoria_companion_status_table( $compact = false ) {
	?>
	<table class="sc-status widefat striped">
		<tbody>
		<?php foreach ( sanctoria_companion_status_rows( $compact ) as $id => $row ) : ?>
			<tr>
				<th scope="row"><?php echo esc_html( $row[0] ); ?></th>
				<td><span class="sc-state sc-state--<?php echo esc_attr( $row[2] ); ?>"><?php echo esc_html( $row[1] ); ?></span></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/**
 * Render the System Status page.
 */
function sanctoria_companion_render_status() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	?>
	<div class="wrap sc-wrap">
		<?php sanctoria_companion_screen_header( __( 'System Status', 'sanctoria-companion' ) ); ?>
		<div class="sc-card sc-card--wide">
			<?php sanctoria_companion_status_table(); ?>
		</div>
	</div>
	<?php
}
