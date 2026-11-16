<?php
/**
 * Icon sets: the bundled "Sanctoria Line" set plus sets uploaded in Icons Manager,
 * registered as tabs in Elementor's icon library.
 *
 * Editor previews use a small mask-image stylesheet; the front end prints the
 * sanitized SVG inline, so no icon font or extra request is needed for visitors.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Upload directory for custom icon sets.
 *
 * @param string $slug Optional set slug.
 * @return array path, url.
 */
function sanctoria_companion_icons_upload_dir( $slug = '' ) {
	$uploads = wp_upload_dir( null, false );
	$sub     = '/sanctoria-icons' . ( $slug ? '/' . $slug : '' );
	return array(
		'path' => $uploads['basedir'] . $sub,
		'url'  => set_url_scheme( $uploads['baseurl'] . $sub ),
	);
}

/**
 * Stored custom sets.
 *
 * @return array slug => array( label, count, enabled, ver ).
 */
function sanctoria_companion_custom_icon_sets() {
	$sets = get_option( 'sanctoria_companion_icon_sets', array() );
	return is_array( $sets ) ? $sets : array();
}

/**
 * All icon sets.
 *
 * @param bool $enabled_only Only return enabled sets.
 * @return array id => set.
 */
function sanctoria_companion_icon_sets( $enabled_only = false ) {
	$bundled_dir = SANCTORIA_COMPANION_DIR . 'assets/icons/sanctoria-line/';
	$bundled_url = SANCTORIA_COMPANION_URL . 'assets/icons/sanctoria-line/';
	$sets        = array(
		'line' => array(
			'id'      => 'line',
			'label'   => sanctoria_companion_is_white_label() ? __( 'Line Icons', 'sanctoria-companion' ) : __( 'Sanctoria Line', 'sanctoria-companion' ),
			'prefix'  => 'sci',
			'path'    => $bundled_dir,
			'url'     => $bundled_url,
			'count'   => count( (array) glob( $bundled_dir . 'svg/*.svg' ) ),
			'enabled' => (bool) get_option( 'sanctoria_companion_icons_bundled', 1 ),
			'custom'  => false,
			'ver'     => SANCTORIA_COMPANION_VERSION,
		),
	);

	foreach ( sanctoria_companion_custom_icon_sets() as $slug => $set ) {
		$dir           = sanctoria_companion_icons_upload_dir( $slug );
		$sets[ $slug ] = array(
			'id'      => $slug,
			'label'   => $set['label'],
			'prefix'  => 'scx-' . $slug,
			'path'    => trailingslashit( $dir['path'] ),
			'url'     => trailingslashit( $dir['url'] ),
			'count'   => (int) $set['count'],
			'enabled' => ! empty( $set['enabled'] ),
			'custom'  => true,
			'ver'     => isset( $set['ver'] ) ? $set['ver'] : '1',
		);
	}

	/**
	 * Filter the icon sets (add-ons can register their own; each needs an svg/ folder,
	 * icons.css and icons.json as built by sanctoria_companion_icons_build_assets()).
	 *
	 * @param array $sets Sets keyed by id.
	 */
	$sets = apply_filters( 'sanctoria_companion_icon_sets', $sets );

	if ( $enabled_only ) {
		$sets = array_filter(
			$sets,
			function ( $set ) {
				return ! empty( $set['enabled'] ) && $set['count'] > 0;
			}
		);
	}
	return $sets;
}

/**
 * Icon names in a set (file names without .svg).
 *
 * @param array $set Set.
 * @return string[]
 */
function sanctoria_companion_icon_names( $set ) {
	$names = array();
	foreach ( (array) glob( $set['path'] . 'svg/*.svg' ) as $file ) {
		$names[] = basename( $file, '.svg' );
	}
	sort( $names );
	return $names;
}

/**
 * Write icons.css (mask images for editor previews) and icons.json (names for
 * Elementor's picker) for a set.
 *
 * @param string $path   Set directory with an svg/ folder.
 * @param string $prefix Class prefix, e.g. scx-brand.
 * @return int Number of icons.
 */
function sanctoria_companion_icons_build_assets( $path, $prefix ) {
	$path  = trailingslashit( $path );
	$names = array();
	$css   = '.' . $prefix . '{display:inline-block;width:1em;height:1em;vertical-align:-.125em;background-color:currentColor;-webkit-mask:var(--' . $prefix . ') center/contain no-repeat;mask:var(--' . $prefix . ') center/contain no-repeat}' . "\n";
	foreach ( (array) glob( $path . 'svg/*.svg' ) as $file ) {
		$name = basename( $file, '.svg' );
		$svg  = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local sanitized file.
		// Masks only use the shape, so draw everything in black.
		$svg     = str_replace( 'currentColor', '#000', $svg );
		$css    .= '.' . $prefix . '-' . $name . '{--' . $prefix . ':url("data:image/svg+xml,' . rawurlencode( $svg ) . '")}' . "\n";
		$names[] = $name;
	}
	file_put_contents( $path . 'icons.css', $css ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Writing generated assets into uploads.
	file_put_contents( $path . 'icons.json', wp_json_encode( array( 'icons' => $names ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Writing generated assets into uploads.
	return count( $names );
}

/**
 * Register enabled sets as Elementor icon library tabs.
 *
 * @param array $tabs Additional tabs.
 * @return array
 */
function sanctoria_companion_elementor_icon_tabs( $tabs ) {
	foreach ( sanctoria_companion_icon_sets( true ) as $id => $set ) {
		$names                      = sanctoria_companion_icon_names( $set );
		$tabs[ 'sanctoria-' . $id ] = array(
			'name'            => 'sanctoria-' . $id,
			'label'           => $set['label'],
			'url'             => $set['url'] . 'icons.css',
			'enqueue'         => array(),
			'prefix'          => $set['prefix'] . '-',
			'displayPrefix'   => $set['prefix'],
			'labelIcon'       => $names ? $set['prefix'] . ' ' . $set['prefix'] . '-' . $names[0] : 'eicon-star',
			'ver'             => $set['ver'],
			'fetchJson'       => $set['url'] . 'icons.json',
			'native'          => false,
			'render_callback' => 'sanctoria_companion_render_icon',
		);
	}
	return $tabs;
}
add_filter( 'elementor/icons_manager/additional_tabs', 'sanctoria_companion_elementor_icon_tabs' );

/**
 * Front-end render: print the sanitized SVG inline.
 *
 * @param array  $icon       Elementor icon value (value, library).
 * @param array  $attributes Attributes.
 * @param string $tag        Fallback tag.
 * @return string
 */
function sanctoria_companion_render_icon( $icon, $attributes = array(), $tag = 'i' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Signature required by Elementor.
	static $cache = array();
	$library      = isset( $icon['library'] ) ? (string) $icon['library'] : '';
	$id           = 0 === strpos( $library, 'sanctoria-' ) ? substr( $library, 10 ) : '';
	$sets         = sanctoria_companion_icon_sets();
	$value        = isset( $icon['value'] ) ? (string) $icon['value'] : '';

	if ( ! isset( $sets[ $id ] ) ) {
		return '';
	}
	$set   = $sets[ $id ];
	$parts = explode( ' ', trim( $value ) );
	$class = end( $parts );
	$name  = sanitize_file_name( substr( $class, strlen( $set['prefix'] ) + 1 ) );
	$file  = $set['path'] . 'svg/' . $name . '.svg';

	if ( ! isset( $cache[ $file ] ) ) {
		$cache[ $file ] = ( '' !== $name && is_readable( $file ) ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local sanitized file.
	}
	$svg = $cache[ $file ];
	if ( '' === $svg ) {
		return '';
	}

	$classes = isset( $attributes['class'] ) ? (array) $attributes['class'] : array();
	$classes = array_merge( $classes, array( 'sc-svg-icon', $set['prefix'] . '-' . $name ) );
	$attr    = ' class="' . esc_attr( implode( ' ', array_filter( array_map( 'strval', $classes ) ) ) ) . '" aria-hidden="true" focusable="false" width="1em" height="1em"';
	return preg_replace( '/^<svg\b/', '<svg' . $attr, $svg, 1 );
}

/**
 * Visitors get inline SVGs, so the editor-only mask stylesheets are swapped for
 * empty handles outside the Elementor editor and preview.
 */
function sanctoria_companion_icons_skip_frontend_css() {
	$elementor = class_exists( '\Elementor\Plugin' ) ? \Elementor\Plugin::$instance : null;
	if ( ! $elementor || ( isset( $elementor->preview ) && $elementor->preview->is_preview_mode() ) || ( isset( $elementor->editor ) && $elementor->editor->is_edit_mode() ) ) {
		return;
	}
	foreach ( array_keys( sanctoria_companion_icon_sets( true ) ) as $id ) {
		$handle = 'elementor-icons-sanctoria-' . $id;
		wp_deregister_style( $handle );
		wp_register_style( $handle, false, array(), SANCTORIA_COMPANION_VERSION );
	}
}
add_action( 'elementor/frontend/after_register_styles', 'sanctoria_companion_icons_skip_frontend_css', 20 );
