<?php
/**
 * Starter site library. Sites come from sources: the bundled local manifest now,
 * and later a remote library at sanctoria.com or add-ons, through the
 * sanctoria_companion_library_sources filter.
 *
 * A source is an array with:
 * - id:        unique source id.
 * - get_sites: callable returning a list of site entries.
 * - load_site: callable( $site ) returning the site data array (pages, kit, customizer...).
 * - get_file:  callable( $site, $relative ) returning a readable local path (download remote files first).
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Directory holding the bundled starter sites.
 *
 * @return string
 */
function sanctoria_companion_local_library_dir() {
	return SANCTORIA_COMPANION_DIR . 'starter-sites/';
}

/**
 * Registered library sources.
 *
 * @return array
 */
function sanctoria_companion_library_sources() {
	$sources = array(
		'local' => array(
			'id'        => 'local',
			'get_sites' => 'sanctoria_companion_local_sites',
			'load_site' => 'sanctoria_companion_local_load_site',
			'get_file'  => 'sanctoria_companion_local_file',
		),
	);

	/**
	 * Filter starter site sources. Add a remote library or an add-on's sites here.
	 *
	 * @param array $sources Sources keyed by id.
	 */
	return apply_filters( 'sanctoria_companion_library_sources', $sources );
}

/**
 * Read a JSON file from disk.
 *
 * @param string $path File path.
 * @return array
 */
function sanctoria_companion_read_json( $path ) {
	if ( ! is_readable( $path ) ) {
		return array();
	}
	$data = json_decode( (string) file_get_contents( $path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local bundled file.
	return is_array( $data ) ? $data : array();
}

/**
 * Sites in the bundled manifest.
 *
 * @return array
 */
function sanctoria_companion_local_sites() {
	$manifest = sanctoria_companion_read_json( sanctoria_companion_local_library_dir() . 'library.json' );
	$sites    = isset( $manifest['sites'] ) && is_array( $manifest['sites'] ) ? $manifest['sites'] : array();
	foreach ( $sites as &$site ) {
		if ( ! empty( $site['thumbnail'] ) ) {
			$site['thumbnail'] = SANCTORIA_COMPANION_URL . 'starter-sites/' . ltrim( $site['thumbnail'], '/' );
		}
	}
	return $sites;
}

/**
 * Load a bundled site's data.
 *
 * @param array $site Site entry.
 * @return array
 */
function sanctoria_companion_local_load_site( $site ) {
	return sanctoria_companion_read_json( sanctoria_companion_local_library_dir() . sanitize_key( $site['id'] ) . '/site.json' );
}

/**
 * Path of a file inside a bundled site.
 *
 * @param array  $site     Site entry.
 * @param string $relative Relative path.
 * @return string Empty when the file is missing or outside the site folder.
 */
function sanctoria_companion_local_file( $site, $relative ) {
	$base = realpath( sanctoria_companion_local_library_dir() . sanitize_key( $site['id'] ) );
	$path = realpath( sanctoria_companion_local_library_dir() . sanitize_key( $site['id'] ) . '/' . ltrim( $relative, '/' ) );
	if ( ! $base || ! $path || 0 !== strpos( $path, $base . DIRECTORY_SEPARATOR ) || ! is_readable( $path ) ) {
		return '';
	}
	return $path;
}

/**
 * Normalise one site entry.
 *
 * @param array  $site   Raw entry.
 * @param string $source Source id.
 * @return array|null
 */
function sanctoria_companion_normalize_site( $site, $source ) {
	if ( empty( $site['id'] ) || empty( $site['title'] ) ) {
		return null;
	}
	$site = wp_parse_args(
		$site,
		array(
			'description'      => '',
			'categories'       => array(),
			'tags'             => array(),
			'thumbnail'        => '',
			'preview_url'      => '',
			'required_plugins' => array(),
			'pro'              => false,
		)
	);

	$site['id']               = sanitize_key( $site['id'] );
	$site['source']           = $source;
	$site['categories']       = array_map( 'sanitize_key', (array) $site['categories'] );
	$site['required_plugins'] = array_map( 'sanitize_key', (array) $site['required_plugins'] );
	$site['pro']              = (bool) $site['pro'];
	if ( $site['pro'] && ! in_array( 'pro', $site['categories'], true ) ) {
		$site['categories'][] = 'pro';
	}

	/**
	 * Filter the live demo URL behind a starter site's Preview button (empty hides the link).
	 *
	 * @param string $url  Demo URL.
	 * @param string $id   Starter site id.
	 * @param array  $site Site entry.
	 */
	$site['preview_url'] = esc_url_raw( (string) apply_filters( 'sanctoria_companion_preview_url', (string) $site['preview_url'], $site['id'], $site ) );

	/**
	 * Whether a Pro starter site can be imported. Sanctoria Companion Pro unlocks it with a valid license.
	 *
	 * @param bool  $unlocked Default false for Pro sites.
	 * @param array $site     Site entry.
	 */
	$site['locked'] = $site['pro'] && ! apply_filters( 'sanctoria_companion_site_unlocked', false, $site );
	return $site;
}

/**
 * All starter sites from every source.
 *
 * @return array id => site.
 */
function sanctoria_companion_get_sites() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	$cache = array();
	foreach ( sanctoria_companion_library_sources() as $source_id => $source ) {
		if ( empty( $source['get_sites'] ) || ! is_callable( $source['get_sites'] ) ) {
			continue;
		}
		foreach ( (array) call_user_func( $source['get_sites'] ) as $raw ) {
			$site = sanctoria_companion_normalize_site( (array) $raw, $source_id );
			if ( $site && ! isset( $cache[ $site['id'] ] ) ) {
				$cache[ $site['id'] ] = $site;
			}
		}
	}

	/**
	 * Filter the final list of starter sites (add, remove or reorder entries).
	 *
	 * @param array $sites Sites keyed by id.
	 */
	$cache = apply_filters( 'sanctoria_companion_starter_sites', $cache );
	return $cache;
}

/**
 * One site by id.
 *
 * @param string $id Site id.
 * @return array|null
 */
function sanctoria_companion_get_site( $id ) {
	$sites = sanctoria_companion_get_sites();
	return isset( $sites[ $id ] ) ? $sites[ $id ] : null;
}

/**
 * The source definition for a site.
 *
 * @param array $site Site.
 * @return array|null
 */
function sanctoria_companion_site_source( $site ) {
	$sources = sanctoria_companion_library_sources();
	return isset( $sources[ $site['source'] ] ) ? $sources[ $site['source'] ] : null;
}

/**
 * Filter tabs for the templates screen.
 *
 * @return array slug => label.
 */
function sanctoria_companion_template_categories() {
	return apply_filters(
		'sanctoria_companion_template_categories',
		array(
			'all'       => __( 'All', 'sanctoria-companion' ),
			'business'  => __( 'Business', 'sanctoria-companion' ),
			'creative'  => __( 'Creative', 'sanctoria-companion' ),
			'community' => __( 'Church & nonprofit', 'sanctoria-companion' ),
			'food'      => __( 'Food & events', 'sanctoria-companion' ),
			'shop'      => __( 'Shop', 'sanctoria-companion' ),
			'pro'       => __( 'Pro', 'sanctoria-companion' ),
		)
	);
}
