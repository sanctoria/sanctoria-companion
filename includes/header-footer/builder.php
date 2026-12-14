<?php
/**
 * Header & Footer Builder: data model, element registry and sanitization.
 *
 * Layouts are stored in one option. Each area (header, footer) has devices
 * (the header has desktop and phone layouts; the footer is shared by all
 * screens), each device has three rows (top, main,
 * bottom), each row has zones holding element ids in order. Element settings
 * and row settings are stored once and shared by every device.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SANCTORIA_COMPANION_HF_OPTION = 'sanctoria_companion_hf';

/**
 * Rows of every area.
 *
 * @return string[]
 */
function sanctoria_companion_hf_rows() {
	return array( 'top', 'main', 'bottom' );
}

/**
 * Zones of a row in an area. Header rows have start/center/end; footer rows
 * have up to four columns.
 *
 * @param string $area header|footer.
 * @return string[]
 */
function sanctoria_companion_hf_zones( $area ) {
	return 'footer' === $area ? array( 'c1', 'c2', 'c3', 'c4' ) : array( 'start', 'center', 'end' );
}

/**
 * Builder configuration: devices per area. The header has a desktop layout and
 * a separate phone layout (both free); the footer is one layout for all screens.
 *
 * @return array area => array( devices => id => array( label ) ).
 */
function sanctoria_companion_hf_config() {
	$config = array(
		'header' => array(
			'devices' => array(
				'desktop' => array(
					'label' => __( 'Desktop', 'sanctoria-companion' ),
				),
				'mobile'  => array(
					'label' => __( 'Phone', 'sanctoria-companion' ),
				),
			),
		),
		'footer' => array(
			'devices' => array(
				'desktop' => array(
					'label' => __( 'All screens', 'sanctoria-companion' ),
				),
			),
		),
	);

	/**
	 * Filter the builder configuration (for example to add a tablet layout).
	 *
	 * @param array $config Configuration.
	 */
	$config = apply_filters( 'sanctoria_companion_hf_config', $config );

	// Desktop and phone layouts are built in and always editable, whatever an add-on changes.
	$builtin = array(
		'header' => array( 'desktop', 'mobile' ),
		'footer' => array( 'desktop' ),
	);
	foreach ( $builtin as $area => $devices ) {
		foreach ( $devices as $device ) {
			if ( isset( $config[ $area ]['devices'][ $device ] ) ) {
				unset( $config[ $area ]['devices'][ $device ]['locked'], $config[ $area ]['devices'][ $device ]['pro'] );
			}
		}
	}
	return $config;
}

/**
 * Element registry.
 *
 * Each element: label, area (header|footer|both), icon (dashicon), description,
 * fields (id => array( type, label, default, choices )), render (callable),
 * pro (bool), locked (bool).
 *
 * @return array id => element.
 */
function sanctoria_companion_hf_elements() {
	static $cache = null;
	if ( null !== $cache && ! doing_filter( 'sanctoria_companion_hf_elements' ) ) {
		return $cache;
	}

	$link_targets = array(
		'same' => __( 'Same tab', 'sanctoria-companion' ),
		'new'  => __( 'New tab', 'sanctoria-companion' ),
	);
	$button_style = array(
		'fill'    => __( 'Filled', 'sanctoria-companion' ),
		'outline' => __( 'Outline', 'sanctoria-companion' ),
		'text'    => __( 'Text link', 'sanctoria-companion' ),
	);

	$e = array();

	$e['logo']           = array(
		'label'       => __( 'Logo / site title', 'sanctoria-companion' ),
		'area'        => 'both',
		'icon'        => 'dashicons-format-image',
		'description' => __( 'Uses the logo and site title from Appearance > Customize > Site Identity.', 'sanctoria-companion' ),
		'fields'      => array(
			'max_height' => array(
				'type'    => 'number',
				'label'   => __( 'Logo height (px)', 'sanctoria-companion' ),
				'default' => 60,
				'min'     => 16,
				'max'     => 200,
			),
			'tagline'    => array(
				'type'    => 'checkbox',
				'label'   => __( 'Show tagline', 'sanctoria-companion' ),
				'default' => true,
			),
		),
		'render'      => 'sanctoria_companion_hf_el_logo',
	);
	$e['menu-primary']   = array(
		'label'       => __( 'Primary menu', 'sanctoria-companion' ),
		'area'        => 'header',
		'icon'        => 'dashicons-menu',
		'description' => __( 'The menu assigned to the Primary location. On phones it moves into the off-canvas menu.', 'sanctoria-companion' ),
		'fields'      => array(),
		'render'      => 'sanctoria_companion_hf_el_menu',
	);
	$e['menu-secondary'] = array(
		'label'       => __( 'Secondary menu', 'sanctoria-companion' ),
		'area'        => 'header',
		'icon'        => 'dashicons-list-view',
		'description' => __( 'The menu assigned to the Secondary location (handy for a top bar). One level deep.', 'sanctoria-companion' ),
		'fields'      => array(),
		'render'      => 'sanctoria_companion_hf_el_menu',
	);
	$e['search']         = array(
		'label'  => __( 'Search', 'sanctoria-companion' ),
		'area'   => 'both',
		'icon'   => 'dashicons-search',
		'fields' => array(
			'style' => array(
				'type'    => 'select',
				'label'   => __( 'Style', 'sanctoria-companion' ),
				'default' => 'icon',
				'choices' => array(
					'icon' => __( 'Icon that opens a search field', 'sanctoria-companion' ),
					'form' => __( 'Search field', 'sanctoria-companion' ),
				),
			),
		),
		'render' => 'sanctoria_companion_hf_el_search',
	);
	if ( class_exists( 'WooCommerce' ) ) {
		$e['cart'] = array(
			'label'       => __( 'Cart', 'sanctoria-companion' ),
			'area'        => 'header',
			'icon'        => 'dashicons-cart',
			'description' => __( 'WooCommerce cart with a live item count and the mini-cart panel.', 'sanctoria-companion' ),
			'fields'      => array(),
			'render'      => 'sanctoria_companion_hf_el_cart',
		);
	}
	foreach ( array( 1, 2 ) as $n ) {
		$e[ 'button-' . $n ] = array(
			/* translators: %d: button number. */
			'label'  => sprintf( __( 'Button %d', 'sanctoria-companion' ), $n ),
			'area'   => 'both',
			'icon'   => 'dashicons-button',
			'fields' => array(
				'text'   => array(
					'type'    => 'text',
					'label'   => __( 'Text', 'sanctoria-companion' ),
					'default' => 1 === $n ? __( 'Get in touch', 'sanctoria-companion' ) : __( 'Learn more', 'sanctoria-companion' ),
				),
				'url'    => array(
					'type'    => 'url',
					'label'   => __( 'Link', 'sanctoria-companion' ),
					'default' => '#',
				),
				'target' => array(
					'type'    => 'select',
					'label'   => __( 'Open in', 'sanctoria-companion' ),
					'default' => 'same',
					'choices' => $link_targets,
				),
				'style'  => array(
					'type'    => 'select',
					'label'   => __( 'Style', 'sanctoria-companion' ),
					'default' => 1 === $n ? 'fill' : 'outline',
					'choices' => $button_style,
				),
			),
			'render' => 'sanctoria_companion_hf_el_button',
		);
	}
	$e['social'] = array(
		'label'       => __( 'Social icons', 'sanctoria-companion' ),
		'area'        => 'both',
		'icon'        => 'dashicons-share',
		'description' => __( 'One set of links, usable in the header and the footer.', 'sanctoria-companion' ),
		'fields'      => array(
			'links' => array(
				'type'    => 'links',
				'label'   => __( 'Links', 'sanctoria-companion' ),
				'default' => array(
					array(
						'network' => 'facebook',
						'url'     => '',
					),
					array(
						'network' => 'instagram',
						'url'     => '',
					),
				),
				'choices' => wp_list_pluck( sanctoria_companion_social_networks(), 0 ),
			),
			'style' => array(
				'type'    => 'select',
				'label'   => __( 'Style', 'sanctoria-companion' ),
				'default' => 'plain',
				'choices' => array(
					'plain'  => __( 'Icons only', 'sanctoria-companion' ),
					'circle' => __( 'Circles', 'sanctoria-companion' ),
				),
			),
		),
		'render'      => 'sanctoria_companion_hf_el_social',
	);
	foreach ( array(
		'header' => array( 1, 2 ),
		'footer' => array( 1, 2 ),
	) as $area => $nums ) {
		foreach ( $nums as $n ) {
			$id       = ( 'footer' === $area ? 'footer-html-' : 'html-' ) . $n;
			$e[ $id ] = array(
				/* translators: %d: block number. */
				'label'       => sprintf( __( 'Text / HTML %d', 'sanctoria-companion' ), $n ),
				'area'        => $area,
				'icon'        => 'dashicons-editor-code',
				'description' => __( 'Text with basic HTML and shortcodes, for a phone number, a notice or an address.', 'sanctoria-companion' ),
				'fields'      => array(
					'content' => array(
						'type'    => 'html',
						'label'   => __( 'Content', 'sanctoria-companion' ),
						'default' => 'footer' === $area && 1 === $n ? __( 'A short line about your business, with an address or opening hours.', 'sanctoria-companion' ) : __( 'Call us: (555) 010-0000', 'sanctoria-companion' ),
					),
				),
				'render'      => 'sanctoria_companion_hf_el_html',
			);
		}
	}
	$e['dark-toggle'] = array(
		'label'       => __( 'Dark mode switch', 'sanctoria-companion' ),
		'area'        => 'both',
		'icon'        => 'dashicons-visibility',
		'description' => __( 'Shows when Theme Options > Dark mode is set to "Toggle in header".', 'sanctoria-companion' ),
		'fields'      => array(),
		'render'      => 'sanctoria_companion_hf_el_dark_toggle',
	);
	$e['footer-menu'] = array(
		'label'       => __( 'Footer menu', 'sanctoria-companion' ),
		'area'        => 'footer',
		'icon'        => 'dashicons-menu-alt3',
		'description' => __( 'The menu assigned to the Footer location. One level deep.', 'sanctoria-companion' ),
		'fields'      => array(
			'layout' => array(
				'type'    => 'select',
				'label'   => __( 'Layout', 'sanctoria-companion' ),
				'default' => 'inline',
				'choices' => array(
					'inline'  => __( 'In a row', 'sanctoria-companion' ),
					'stacked' => __( 'Stacked', 'sanctoria-companion' ),
				),
			),
		),
		'render'      => 'sanctoria_companion_hf_el_footer_menu',
	);
	$e['copyright']   = array(
		'label'  => __( 'Copyright', 'sanctoria-companion' ),
		'area'   => 'footer',
		'icon'   => 'dashicons-editor-paragraph',
		'fields' => array(
			'text' => array(
				'type'    => 'html',
				'label'   => __( 'Text', 'sanctoria-companion' ),
				'default' => '&copy; {year} {site}',
				'help'    => __( 'Use {year} for the current year and {site} for the site name.', 'sanctoria-companion' ),
			),
		),
		'render' => 'sanctoria_companion_hf_el_copyright',
	);

	/**
	 * Filter builder elements. Add-ons add elements here with their own render callback.
	 *
	 * @param array $e Elements keyed by id.
	 */
	$e = apply_filters( 'sanctoria_companion_hf_elements', $e );

	foreach ( $e as $id => $el ) {
		$e[ $id ] = array_merge(
			array(
				'label'       => $id,
				'area'        => 'both',
				'icon'        => 'dashicons-admin-generic',
				'description' => '',
				'fields'      => array(),
				'render'      => '',
				'pro'         => false,
				'locked'      => false,
			),
			$el
		);
	}
	$cache = $e;
	return $e;
}

/**
 * Row settings fields.
 *
 * @param string $area header|footer.
 * @return array
 */
function sanctoria_companion_hf_row_fields( $area ) {
	$fields = array(
		'min_height'  => array(
			'type'    => 'number',
			'label'   => __( 'Minimum height (px, 0 = auto)', 'sanctoria-companion' ),
			'default' => 0,
			'min'     => 0,
			'max'     => 400,
		),
		'width'       => array(
			'type'    => 'select',
			'label'   => __( 'Width', 'sanctoria-companion' ),
			'default' => 'contained',
			'choices' => array(
				'contained' => __( 'Contained', 'sanctoria-companion' ),
				'full'      => __( 'Full width', 'sanctoria-companion' ),
			),
		),
		'bg'          => array(
			'type'    => 'color',
			'label'   => __( 'Background', 'sanctoria-companion' ),
			'default' => '',
		),
		'color'       => array(
			'type'    => 'color',
			'label'   => __( 'Text and links', 'sanctoria-companion' ),
			'default' => '',
		),
		'hide_mobile' => array(
			'type'    => 'checkbox',
			'label'   => __( 'Hide on phones', 'sanctoria-companion' ),
			'default' => false,
		),
	);
	if ( 'footer' === $area ) {
		$fields = array_merge(
			array(
				'columns' => array(
					'type'    => 'select',
					'label'   => __( 'Columns', 'sanctoria-companion' ),
					'default' => '3',
					'choices' => array(
						'1' => '1',
						'2' => '2',
						'3' => '3',
						'4' => '4',
					),
				),
			),
			$fields
		);
	}
	return $fields;
}

/**
 * Default data: mirrors the theme's default header and a simple three-column footer.
 *
 * @return array
 */
function sanctoria_companion_hf_defaults() {
	$empty_header = array_fill_keys( sanctoria_companion_hf_zones( 'header' ), array() );
	$empty_footer = array_fill_keys( sanctoria_companion_hf_zones( 'footer' ), array() );
	$header       = array(
		'top'    => $empty_header,
		'main'   => array_merge(
			$empty_header,
			array(
				'start' => array( 'logo' ),
				'end'   => array_values( array_filter( array( 'menu-primary', 'search', 'dark-toggle', class_exists( 'WooCommerce' ) ? 'cart' : '' ) ) ),
			)
		),
		'bottom' => $empty_header,
	);
	$footer       = array(
		'top'    => $empty_footer,
		'main'   => array_merge(
			$empty_footer,
			array(
				'c1' => array( 'logo', 'footer-html-1' ),
				'c2' => array( 'footer-menu' ),
				'c3' => array( 'social' ),
			)
		),
		'bottom' => array_merge( $empty_footer, array( 'c1' => array( 'copyright' ) ) ),
	);

	$rows = array();
	foreach ( array( 'header', 'footer' ) as $area ) {
		foreach ( sanctoria_companion_hf_rows() as $row ) {
			$rows[ $area . '_' . $row ] = wp_list_pluck( sanctoria_companion_hf_row_fields( $area ), 'default' );
		}
	}
	$rows['footer_main']['columns']   = '3';
	$rows['footer_bottom']['columns'] = '2';
	$rows['footer_top']['columns']    = '1';

	return array(
		'version'        => 1,
		'header_enabled' => false,
		'footer_enabled' => false,
		'header'         => array( 'desktop' => $header ),
		'footer'         => array( 'desktop' => $footer ),
		'rows'           => $rows,
		'elements'       => array(),
	);
}

/**
 * Unsaved layout posted by the builder's live preview (editors only, nonce checked).
 *
 * @return array|null
 */
function sanctoria_companion_hf_preview_data() {
	static $cache = false;
	if ( false !== $cache ) {
		return $cache;
	}
	if ( is_admin() || ! did_action( 'init' ) ) {
		return null; // Not cached: the user is not known before init.
	}
	$cache = null;
	if ( ! isset( $_POST['sanctoria_hf_preview'], $_POST['sanctoria_hf_preview_nonce'] ) ) {
		return null;
	}
	if ( ! current_user_can( 'edit_theme_options' ) || ! wp_verify_nonce( sanitize_key( $_POST['sanctoria_hf_preview_nonce'] ), 'sanctoria_hf_preview' ) ) {
		return null;
	}
	// Nonce and capability are checked above; the decoded layout is sanitized against the builder schema next.
	$raw = sanctoria_companion_hf_decode_json( wp_unslash( $_POST['sanctoria_hf_preview'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Unslashed here; sanitized by sanctoria_companion_hf_sanitize().
	if ( ! $raw ) {
		return null;
	}
	$cache = sanctoria_companion_hf_sanitize( $raw );
	if ( ! headers_sent() ) {
		nocache_headers();
	}
	return $cache;
}

/**
 * Live preview frame: no WordPress toolbar (it would push the page down and
 * offset the sticky header inside the small preview frame).
 *
 * @param bool $show Whether to show the toolbar.
 * @return bool
 */
function sanctoria_companion_hf_preview_admin_bar( $show ) {
	// Display-only flag set on the builder's preview frame URL; it changes nothing but the toolbar.
	if ( isset( $_GET['sanctoria_hf_frame'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display flag.
		return false;
	}
	return null !== sanctoria_companion_hf_preview_data() ? false : $show;
}
add_filter( 'show_admin_bar', 'sanctoria_companion_hf_preview_admin_bar', 20 );

/**
 * Saved data merged over the defaults.
 *
 * @return array
 */
function sanctoria_companion_hf_data() {
	$preview  = sanctoria_companion_hf_preview_data();
	$saved    = null !== $preview ? $preview : get_option( SANCTORIA_COMPANION_HF_OPTION, array() );
	$saved    = is_array( $saved ) ? $saved : array();
	$defaults = sanctoria_companion_hf_defaults();
	$data     = array_merge( $defaults, $saved );
	foreach ( array( 'header', 'footer' ) as $area ) {
		$data[ $area ] = is_array( $data[ $area ] ) ? array_merge( $defaults[ $area ], $data[ $area ] ) : $defaults[ $area ];
	}
	foreach ( $defaults['rows'] as $key => $row ) {
		$data['rows'][ $key ] = array_merge( $row, isset( $data['rows'][ $key ] ) && is_array( $data['rows'][ $key ] ) ? $data['rows'][ $key ] : array() );
	}
	return $data;
}

/**
 * Settings of one element, merged over its field defaults.
 *
 * @param string $id Element id.
 * @return array
 */
function sanctoria_companion_hf_element_settings( $id ) {
	$elements = sanctoria_companion_hf_elements();
	$data     = sanctoria_companion_hf_data();
	$defaults = isset( $elements[ $id ] ) ? wp_list_pluck( $elements[ $id ]['fields'], 'default' ) : array();
	$saved    = isset( $data['elements'][ $id ] ) && is_array( $data['elements'][ $id ] ) ? $data['elements'][ $id ] : array();
	return array_merge( $defaults, $saved );
}

/**
 * Whether the builder renders an area.
 *
 * @param string $area header|footer.
 * @return bool
 */
function sanctoria_companion_hf_enabled( $area ) {
	if ( ! sanctoria_companion_theme_active() ) {
		return false;
	}
	$data = sanctoria_companion_hf_data();
	return ! empty( $data[ $area . '_enabled' ] );
}

/**
 * Sanitize one field value.
 *
 * @param array $field Field definition.
 * @param mixed $value Raw value.
 * @return mixed
 */
function sanctoria_companion_hf_sanitize_field( $field, $value ) {
	$default = isset( $field['default'] ) ? $field['default'] : '';
	switch ( $field['type'] ) {
		case 'text':
			return sanitize_text_field( (string) $value );
		case 'url':
			$value = trim( (string) $value );
			return ( '' === $value || '#' === $value[0] ) ? sanitize_text_field( $value ) : esc_url_raw( $value );
		case 'html':
			return wp_kses_post( (string) $value );
		case 'number':
			$value = is_numeric( $value ) ? (int) $value : (int) $default;
			$min   = isset( $field['min'] ) ? (int) $field['min'] : PHP_INT_MIN;
			$max   = isset( $field['max'] ) ? (int) $field['max'] : PHP_INT_MAX;
			return max( $min, min( $max, $value ) );
		case 'checkbox':
			return (bool) $value;
		case 'color':
			$color = sanitize_hex_color( (string) $value );
			return $color ? $color : '';
		case 'select':
			return array_key_exists( (string) $value, (array) $field['choices'] ) ? (string) $value : $default;
		case 'links':
			$out = array();
			foreach ( (array) $value as $link ) {
				if ( ! is_array( $link ) || empty( $link['network'] ) || ! array_key_exists( $link['network'], (array) $field['choices'] ) ) {
					continue;
				}
				$url = isset( $link['url'] ) ? trim( (string) $link['url'] ) : '';
				if ( 'email' === $link['network'] ) {
					$url = sanitize_email( preg_replace( '/^mailto:/i', '', $url ) );
				} elseif ( 'phone' === $link['network'] ) {
					$url = preg_replace( '/[^0-9+()\-. ]/', '', preg_replace( '/^tel:/i', '', $url ) );
				} else {
					$url = esc_url_raw( $url );
				}
				$out[] = array(
					'network' => sanitize_key( $link['network'] ),
					'url'     => $url,
				);
				if ( count( $out ) >= 20 ) {
					break;
				}
			}
			return $out;
		case 'select_post':
			return absint( $value );
	}
	return $default;
}

/**
 * Decode a JSON layout posted by the builder. Callers check the nonce and the
 * capability first; the result is still untrusted until it has gone through
 * sanctoria_companion_hf_sanitize().
 *
 * @param mixed $json Unslashed JSON string.
 * @return array Decoded array, empty when invalid or too large.
 */
function sanctoria_companion_hf_decode_json( $json ) {
	if ( ! is_string( $json ) || '' === $json || strlen( $json ) > 1048576 ) {
		return array();
	}
	$data = json_decode( $json, true, 16 );
	return is_array( $data ) ? $data : array();
}

/**
 * Sanitize a full data set posted by the builder. Elements an add-on has
 * locked keep their stored values; unknown element ids (for example from a
 * deactivated add-on) are kept so nothing is lost.
 *
 * @param array $raw Raw decoded data.
 * @return array
 */
function sanctoria_companion_hf_sanitize( $raw ) {
	$raw      = is_array( $raw ) ? $raw : array();
	$current  = sanctoria_companion_hf_data();
	$config   = sanctoria_companion_hf_config();
	$elements = sanctoria_companion_hf_elements();
	$out      = $current;

	$out['header_enabled'] = ! empty( $raw['header_enabled'] );
	$out['footer_enabled'] = ! empty( $raw['footer_enabled'] );

	foreach ( array( 'header', 'footer' ) as $area ) {
		$zones = sanctoria_companion_hf_zones( $area );
		foreach ( array_keys( $config[ $area ]['devices'] ) as $device ) {
			if ( ! isset( $raw[ $area ][ $device ] ) ) {
				continue;
			}
			$layout = array();
			$seen   = array();
			foreach ( sanctoria_companion_hf_rows() as $row ) {
				foreach ( $zones as $zone ) {
					$ids = isset( $raw[ $area ][ $device ][ $row ][ $zone ] ) ? (array) $raw[ $area ][ $device ][ $row ][ $zone ] : array();
					$ok  = array();
					foreach ( $ids as $id ) {
						$id = sanitize_key( (string) $id );
						if ( '' === $id || isset( $seen[ $id ] ) ) {
							continue;
						}
						if ( isset( $elements[ $id ] ) && 'both' !== $elements[ $id ]['area'] && $area !== $elements[ $id ]['area'] ) {
							continue;
						}
						$seen[ $id ] = true;
						$ok[]        = $id;
					}
					$layout[ $row ][ $zone ] = $ok;
				}
			}
			$out[ $area ][ $device ] = $layout;
		}

		foreach ( sanctoria_companion_hf_rows() as $row ) {
			$key = $area . '_' . $row;
			foreach ( sanctoria_companion_hf_row_fields( $area ) as $fid => $field ) {
				if ( isset( $raw['rows'][ $key ] ) && is_array( $raw['rows'][ $key ] ) ) {
					$out['rows'][ $key ][ $fid ] = sanctoria_companion_hf_sanitize_field( $field, isset( $raw['rows'][ $key ][ $fid ] ) ? $raw['rows'][ $key ][ $fid ] : false );
				}
			}
		}
	}

	$raw_elements = isset( $raw['elements'] ) && is_array( $raw['elements'] ) ? $raw['elements'] : array();
	foreach ( $raw_elements as $id => $settings ) {
		$id = sanitize_key( (string) $id );
		if ( ! isset( $elements[ $id ] ) || ! empty( $elements[ $id ]['locked'] ) || ! is_array( $settings ) ) {
			continue;
		}
		$clean = array();
		foreach ( $elements[ $id ]['fields'] as $fid => $field ) {
			$clean[ $fid ] = sanctoria_companion_hf_sanitize_field( $field, isset( $settings[ $fid ] ) ? $settings[ $fid ] : ( 'checkbox' === $field['type'] ? false : ( $field['default'] ?? '' ) ) );
		}
		$out['elements'][ $id ] = $clean;
	}

	/**
	 * Filter sanitized builder data before it is saved (add-ons sanitize their own keys).
	 *
	 * @param array $out Sanitized data.
	 * @param array $raw Posted data with keys and values cleaned as plain text (use $out for the schema-sanitized values).
	 */
	return apply_filters( 'sanctoria_companion_hf_sanitize', $out, sanctoria_companion_sanitize_deep( $raw ) );
}
