<?php
/**
 * Section library: ready-made Elementor sections inserted from a "Sanctoria Library"
 * button in the editor. Sections are bundled JSON files; nothing is fetched from
 * outside the site. Sanctoria Pro adds its sections through the
 * sanctoria_companion_sections filter.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Section entries from a manifest (library/index.json) in a plugin folder.
 *
 * @param string $dir Plugin folder with a trailing slash.
 * @param string $url Plugin URL with a trailing slash.
 * @param bool   $pro Whether these sections need a Pro license.
 * @return array id => entry.
 */
function sanctoria_companion_sections_from_manifest( $dir, $url, $pro = false ) {
	$file = $dir . 'library/index.json';
	if ( ! is_readable( $file ) ) {
		return array();
	}
	$list   = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local bundled file.
	$out    = array();
	$bundle = is_readable( $dir . 'library/sections.json' ) ? $dir . 'library/sections.json' : '';
	foreach ( is_array( $list ) ? $list : array() as $item ) {
		if ( empty( $item['id'] ) || empty( $item['title'] ) ) {
			continue;
		}
		$id         = sanitize_key( $item['id'] );
		$out[ $id ] = array(
			'id'       => $id,
			'title'    => (string) $item['title'],
			'category' => sanitize_key( $item['category'] ?? 'other' ),
			'tags'     => array_map( 'strval', (array) ( $item['tags'] ?? array() ) ),
			'pro'      => (bool) $pro,
			// One bundle file (library/sections.json, keyed by id) or, in older add-ons, one file per section.
			'file'     => $bundle ? $bundle : $dir . 'library/sections/' . $id . '.json',
			'key'      => $bundle ? $id : '',
			'thumb'    => is_readable( $dir . 'library/thumbs/' . $id . '.jpg' ) ? $url . 'library/thumbs/' . $id . '.jpg' : '',
		);
	}
	return $out;
}

/**
 * All sections.
 *
 * @return array id => array( id, title, category, tags, pro, file, thumb ).
 */
function sanctoria_companion_sections() {
	static $cache = null;
	if ( null === $cache ) {
		/**
		 * Filter the section library. Entries need id, title, category, tags, pro, file (absolute JSON path) and thumb (URL).
		 *
		 * @param array $sections id => entry.
		 */
		$cache = (array) apply_filters( 'sanctoria_companion_sections', sanctoria_companion_sections_from_manifest( SANCTORIA_COMPANION_DIR, SANCTORIA_COMPANION_URL ) );
	}
	return $cache;
}

/**
 * Whether Pro sections can be inserted (Sanctoria Pro with an active license).
 *
 * @return bool
 */
function sanctoria_companion_sections_pro_unlocked() {
	/**
	 * Filter whether Pro sections are unlocked.
	 *
	 * @param bool $unlocked Unlocked.
	 */
	return (bool) apply_filters( 'sanctoria_companion_sections_pro_unlocked', false );
}

/**
 * Category labels in display order.
 *
 * @return array slug => label.
 */
function sanctoria_companion_section_categories() {
	return array(
		'hero'         => __( 'Hero', 'sanctoria-companion' ),
		'about'        => __( 'About', 'sanctoria-companion' ),
		'features'     => __( 'Features & services', 'sanctoria-companion' ),
		'cta'          => __( 'Call to action', 'sanctoria-companion' ),
		'testimonials' => __( 'Testimonials', 'sanctoria-companion' ),
		'team'         => __( 'Team', 'sanctoria-companion' ),
		'stats'        => __( 'Numbers', 'sanctoria-companion' ),
		'pricing'      => __( 'Pricing', 'sanctoria-companion' ),
		'faq'          => __( 'FAQ', 'sanctoria-companion' ),
		'contact'      => __( 'Contact', 'sanctoria-companion' ),
		'gallery'      => __( 'Gallery & portfolio', 'sanctoria-companion' ),
		'blog'         => __( 'Blog', 'sanctoria-companion' ),
		'events'       => __( 'Events & Mass times', 'sanctoria-companion' ),
		'giving'       => __( 'Giving', 'sanctoria-companion' ),
		'shop'         => __( 'Shop', 'sanctoria-companion' ),
		'media'        => __( 'Video & media', 'sanctoria-companion' ),
		'logos'        => __( 'Logos', 'sanctoria-companion' ),
		'newsletter'   => __( 'Newsletter', 'sanctoria-companion' ),
		'other'        => __( 'More', 'sanctoria-companion' ),
	);
}

/**
 * Register the section styles.
 */
function sanctoria_companion_sections_register_style() {
	wp_register_style( 'sce-sections', SANCTORIA_COMPANION_URL . 'assets/library/sections.css', array(), SANCTORIA_COMPANION_VERSION );
}
add_action( 'init', 'sanctoria_companion_sections_register_style' );

/**
 * Load the section styles on Elementor pages that use a library section.
 */
function sanctoria_companion_sections_front_style() {
	if ( ! is_singular() ) {
		return;
	}
	$data = get_post_meta( get_queried_object_id(), '_elementor_data', true );
	if ( is_string( $data ) && false !== strpos( $data, 'sce-sec' ) ) {
		wp_enqueue_style( 'sce-sections' );
	}
}
add_action( 'wp_enqueue_scripts', 'sanctoria_companion_sections_front_style', 20 );

/**
 * Fallback for sections in templates (header, footer, archives): enqueue when one renders.
 *
 * @param \Elementor\Element_Base $element Element.
 */
function sanctoria_companion_sections_late_style( $element ) {
	if ( wp_style_is( 'sce-sections', 'enqueued' ) ) {
		return;
	}
	$classes = (string) $element->get_settings( 'css_classes' );
	if ( false !== strpos( $classes, 'sce-sec' ) ) {
		wp_enqueue_style( 'sce-sections' );
	}
}
add_action( 'elementor/frontend/container/before_render', 'sanctoria_companion_sections_late_style' );

/**
 * Editor preview: section styles, and the library button styles.
 */
function sanctoria_companion_sections_preview_style() {
	wp_enqueue_style( 'sce-sections' );
	if ( current_user_can( 'edit_posts' ) ) {
		wp_enqueue_style( 'sce-library-preview', SANCTORIA_COMPANION_URL . 'assets/library/library-preview.css', array(), SANCTORIA_COMPANION_VERSION );
	}
}
add_action( 'elementor/preview/enqueue_styles', 'sanctoria_companion_sections_preview_style' );

/**
 * Editor: library button and window.
 */
function sanctoria_companion_sections_editor_assets() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	$white    = sanctoria_companion_is_white_label();
	$unlocked = sanctoria_companion_sections_pro_unlocked();
	$cats     = sanctoria_companion_section_categories();
	$items    = array();
	$has_pro  = false;
	foreach ( sanctoria_companion_sections() as $s ) {
		$has_pro = $has_pro || $s['pro'];
		$items[] = array(
			'id'       => $s['id'],
			'title'    => $s['title'],
			'category' => isset( $cats[ $s['category'] ] ) ? $s['category'] : 'other',
			'tags'     => implode( ' ', $s['tags'] ),
			'pro'      => $s['pro'],
			'locked'   => $s['pro'] && ! $unlocked,
			'thumb'    => $s['thumb'],
		);
	}
	wp_enqueue_style( 'sce-library-editor', SANCTORIA_COMPANION_URL . 'assets/library/library-editor.css', array(), SANCTORIA_COMPANION_VERSION );
	wp_enqueue_script( 'sce-library-editor', SANCTORIA_COMPANION_URL . 'assets/library/library-editor.js', array(), SANCTORIA_COMPANION_VERSION, true );
	$total = count( $items );
	wp_localize_script(
		'sce-library-editor',
		'sanctoriaLibrary',
		array(
			'ajax'       => admin_url( 'admin-ajax.php' ),
			'nonce'      => wp_create_nonce( 'sanctoria_sections' ),
			'items'      => $items,
			'categories' => $cats,
			'whiteLabel' => $white,
			// Labeled upsell card only without Pro and without white label.
			'upsell'     => ( ! $has_pro && ! defined( 'SANCTORIA_PRO_VERSION' ) && ! $white ) ? array(
				'url'   => 'https://sanctoria.com/',
				'title' => __( '60 more sections with Sanctoria Pro', 'sanctoria-companion' ),
				'text'  => __( 'Slides, pricing tables, countdowns, carousels, video playlists, Mass times and more.', 'sanctoria-companion' ),
			) : null,
			'strings'    => array(
				'button'    => $white ? __( 'Section library', 'sanctoria-companion' ) : __( 'Sanctoria Library', 'sanctoria-companion' ),
				'title'     => $white ? __( 'Section library', 'sanctoria-companion' ) : __( 'Sanctoria Library', 'sanctoria-companion' ),
				/* translators: %d: number of sections. */
				'intro'     => sprintf( _n( '%d ready-made section. Pick one to add it to your page; everything stays editable.', '%d ready-made sections. Pick one to add it to your page; everything stays editable.', $total, 'sanctoria-companion' ), $total ),
				'search'    => __( 'Search sections', 'sanctoria-companion' ),
				'all'       => __( 'All', 'sanctoria-companion' ),
				'free'      => __( 'Free', 'sanctoria-companion' ),
				'pro'       => __( 'Pro', 'sanctoria-companion' ),
				'plan'      => __( 'Plan', 'sanctoria-companion' ),
				'category'  => __( 'Category', 'sanctoria-companion' ),
				'close'     => __( 'Close', 'sanctoria-companion' ),
				'locked'    => __( 'Locked: needs an active Pro license', 'sanctoria-companion' ),
				'inserting' => __( 'Adding section…', 'sanctoria-companion' ),
				/* translators: %s: section name. */
				'inserted'  => __( 'Added: %s', 'sanctoria-companion' ),
				'error'     => __( 'The section could not be added. Please try again.', 'sanctoria-companion' ),
				'none'      => __( 'No sections match. Try another word or category.', 'sanctoria-companion' ),
				/* translators: %d: number of sections shown. */
				'count'     => __( '%d sections', 'sanctoria-companion' ),
				'proBadge'  => __( 'Pro', 'sanctoria-companion' ),
			),
		)
	);
}
add_action( 'elementor/editor/after_enqueue_scripts', 'sanctoria_companion_sections_editor_assets' );

/**
 * Bundled image path (relative to the companion folder) to an image setting.
 * With upload rights the image is copied into the media library once and reused.
 *
 * @param string $rel Relative path.
 * @return array|null Image setting array( url, id ), or null when the path is not allowed.
 */
function sanctoria_companion_sections_image( $rel ) {
	static $done = array();
	$rel         = ltrim( str_replace( '\\', '/', (string) $rel ), '/' );
	if ( isset( $done[ $rel ] ) ) {
		return $done[ $rel ];
	}
	$base = realpath( SANCTORIA_COMPANION_DIR );
	$path = realpath( SANCTORIA_COMPANION_DIR . $rel );
	if ( ! $base || ! $path || 0 !== strpos( $path, $base . DIRECTORY_SEPARATOR ) || ! preg_match( '/\.(jpe?g|png|webp)$/i', $path ) ) {
		return null;
	}
	$image = array(
		'url' => SANCTORIA_COMPANION_URL . $rel,
		'id'  => '',
	);
	if ( current_user_can( 'upload_files' ) ) {
		$found = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_sanctoria_library_image', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Runs only when a section is inserted.
				'meta_value'     => $rel, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Same.
			)
		);
		$id    = $found ? (int) $found[0] : 0;
		if ( ! $id ) {
			if ( ! function_exists( 'wp_tempnam' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}
			if ( ! function_exists( 'media_handle_sideload' ) ) {
				require_once ABSPATH . 'wp-admin/includes/media.php';
			}
			if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
				require_once ABSPATH . 'wp-admin/includes/image.php';
			}
			$tmp = wp_tempnam( basename( $path ) );
			if ( $tmp && copy( $path, $tmp ) ) {
				$new = media_handle_sideload(
					array(
						'name'     => 'sanctoria-' . str_replace( '/', '-', preg_replace( '~^(starter-sites|assets/library/img)/~', '', $rel ) ),
						'tmp_name' => $tmp,
					),
					0
				);
				if ( is_wp_error( $new ) ) {
					wp_delete_file( $tmp );
				} else {
					$id = (int) $new;
					update_post_meta( $id, '_sanctoria_library_image', $rel );
				}
			}
		}
		if ( $id ) {
			$image = array(
				'url' => wp_get_attachment_url( $id ),
				'id'  => $id,
			);
		}
	}
	$done[ $rel ] = $image;
	return $image;
}

/**
 * Prepare section content for insertion: fresh element ids and real image settings.
 *
 * @param mixed $node Content node.
 * @return mixed
 */
function sanctoria_companion_sections_prepare( $node ) {
	if ( ! is_array( $node ) ) {
		return $node;
	}
	if ( isset( $node['url'] ) && is_string( $node['url'] ) && 0 === strpos( $node['url'], 'sce-lib:' ) ) {
		$image = sanctoria_companion_sections_image( substr( $node['url'], 8 ) );
		return $image ? array_merge( $node, $image ) : array_merge(
			$node,
			array(
				'url' => '',
				'id'  => '',
			)
		);
	}
	if ( isset( $node['elType'] ) ) {
		$node['id'] = class_exists( '\Elementor\Utils' ) ? \Elementor\Utils::generate_random_string() : strtolower( wp_generate_password( 7, false ) );
		if ( 'widget' === $node['elType'] && ! empty( $node['widgetType'] ) ) {
			$node['settings'] = sanctoria_companion_sections_unset_global_defaults( (string) $node['widgetType'], isset( $node['settings'] ) && is_array( $node['settings'] ) ? $node['settings'] : array() );
		}
	}
	foreach ( $node as $key => $value ) {
		if ( is_array( $value ) ) {
			$node[ $key ] = sanctoria_companion_sections_prepare( $value );
		}
	}
	return $node;
}

/**
 * Opt section widgets out of Elementor's default global colors and fonts.
 *
 * The editor paints unset controls with the kit's default globals, which the front end
 * does not, so sections would look different while editing. An empty global keeps the
 * section on the theme palette (and its dark mode) in both places; anything the user
 * sets later still wins.
 *
 * @param string $type     Widget type.
 * @param array  $settings Widget settings.
 * @return array
 */
function sanctoria_companion_sections_unset_global_defaults( $type, $settings ) {
	static $cache = array();
	if ( ! isset( $cache[ $type ] ) ) {
		$cache[ $type ] = array();
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->widgets_manager ) ) {
			$widget = \Elementor\Plugin::$instance->widgets_manager->get_widget_types( $type );
			if ( $widget ) {
				foreach ( (array) $widget->get_controls() as $name => $control ) {
					if ( ! empty( $control['global']['default'] ) ) {
						$cache[ $type ][ $name ] = 0 === strpos( (string) $control['global']['default'], 'globals/typography' ) ? 'typography' : 'colors';
					}
				}
			}
		}
	}
	$globals = isset( $settings['__globals__'] ) && is_array( $settings['__globals__'] ) ? $settings['__globals__'] : array();
	foreach ( $cache[ $type ] as $name => $kind ) {
		if ( ! array_key_exists( $name, $globals ) && ( ! isset( $settings[ $name ] ) || '' === $settings[ $name ] ) ) {
			$globals[ $name ] = 'globals/' . $kind . '?id=sanctoria-theme';
		}
	}
	if ( $globals ) {
		$settings['__globals__'] = $globals;
	}
	return $settings;
}

/**
 * One section's stored data (title, content...) from its bundle or its own file.
 *
 * @param array $section Section entry.
 * @return array|null
 */
function sanctoria_companion_section_data( $section ) {
	static $files = array();
	$file         = isset( $section['file'] ) ? (string) $section['file'] : '';
	if ( '' === $file || ! is_readable( $file ) ) {
		return null;
	}
	if ( ! isset( $files[ $file ] ) ) {
		$files[ $file ] = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local bundled file.
	}
	$data = $files[ $file ];
	if ( ! empty( $section['key'] ) ) {
		$data = isset( $data['sections'][ $section['key'] ] ) ? $data['sections'][ $section['key'] ] : null;
	}
	return is_array( $data ) ? $data : null;
}

/**
 * AJAX: one section's content, ready for the editor.
 */
function sanctoria_companion_sections_ajax_get() {
	check_ajax_referer( 'sanctoria_sections', 'nonce' );
	$post_id = isset( $_POST['post'] ) ? absint( $_POST['post'] ) : 0;
	if ( ! current_user_can( 'edit_posts' ) || ( $post_id && ! current_user_can( 'edit_post', $post_id ) ) ) {
		wp_send_json_error( array( 'message' => __( 'You are not allowed to edit this page.', 'sanctoria-companion' ) ), 403 );
	}
	$id       = isset( $_POST['section'] ) ? sanitize_key( wp_unslash( $_POST['section'] ) ) : '';
	$sections = sanctoria_companion_sections();
	if ( ! isset( $sections[ $id ] ) ) {
		wp_send_json_error( array( 'message' => __( 'Unknown section.', 'sanctoria-companion' ) ), 404 );
	}
	$section = $sections[ $id ];
	if ( $section['pro'] && ! sanctoria_companion_sections_pro_unlocked() ) {
		wp_send_json_error(
			array(
				'message' => __( 'This section needs an active Pro license.', 'sanctoria-companion' ),
				'locked'  => true,
			),
			403
		);
	}
	$data = sanctoria_companion_section_data( $section );
	if ( ! is_array( $data ) || empty( $data['content'] ) || ! is_array( $data['content'] ) ) {
		wp_send_json_error( array( 'message' => __( 'This section file is missing or damaged.', 'sanctoria-companion' ) ), 500 );
	}
	wp_send_json_success(
		array(
			'title'   => $section['title'],
			'content' => sanctoria_companion_sections_prepare( $data['content'] ),
		)
	);
}
add_action( 'wp_ajax_sanctoria_sections_get', 'sanctoria_companion_sections_ajax_get' );
