<?php
/**
 * Header & Footer Builder: front-end rendering.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the Secondary menu location used by the Secondary menu element.
 */
function sanctoria_companion_hf_menus() {
	if ( sanctoria_companion_theme_active() ) {
		register_nav_menus( array( 'secondary' => __( 'Secondary Menu (header builder)', 'sanctoria-companion' ) ) );
	}
}
add_action( 'after_setup_theme', 'sanctoria_companion_hf_menus', 20 );

/**
 * Provide the header and footer through the theme's location hook. Elementor
 * Pro's Theme Builder runs before this hook, and Pro templates (priority 20)
 * override it where their conditions match.
 *
 * @param callable|null $callback Current renderer.
 * @param string        $location Location.
 * @return callable|null
 */
function sanctoria_companion_hf_location( $callback, $location ) {
	if ( null !== $callback || ! in_array( $location, array( 'header', 'footer' ), true ) ) {
		return $callback;
	}
	return sanctoria_companion_hf_enabled( $location ) ? 'sanctoria_companion_hf_render' : null;
}
add_filter( 'sanctoria_location_callback', 'sanctoria_companion_hf_location', 10, 2 );

/**
 * Body classes.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function sanctoria_companion_hf_body_class( $classes ) {
	foreach ( array( 'header', 'footer' ) as $area ) {
		if ( sanctoria_companion_hf_enabled( $area ) ) {
			$classes[] = 'sanctoria-hf-' . $area;
		}
	}
	return $classes;
}
add_filter( 'body_class', 'sanctoria_companion_hf_body_class' );

/**
 * Front-end assets (only while the builder renders an area).
 */
function sanctoria_companion_hf_assets() {
	if ( ! sanctoria_companion_hf_enabled( 'header' ) && ! sanctoria_companion_hf_enabled( 'footer' ) ) {
		return;
	}
	wp_enqueue_style( 'sanctoria-companion-hf', SANCTORIA_COMPANION_URL . 'assets/css/header-footer.css', array( 'sanctoria-style' ), SANCTORIA_COMPANION_VERSION );
	wp_enqueue_script(
		'sanctoria-companion-hf',
		SANCTORIA_COMPANION_URL . 'assets/js/header-footer.js',
		array(),
		SANCTORIA_COMPANION_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'sanctoria_companion_hf_assets', 20 );

/**
 * Whether a device layout has any element.
 *
 * @param array $layout Rows => zones => ids.
 * @return bool
 */
function sanctoria_companion_hf_layout_has_elements( $layout ) {
	foreach ( (array) $layout as $zones ) {
		foreach ( (array) $zones as $ids ) {
			if ( ! empty( $ids ) ) {
				return true;
			}
		}
	}
	return false;
}

/**
 * Whether a layout contains an element.
 *
 * @param array  $layout Layout.
 * @param string $id     Element id.
 * @return bool
 */
function sanctoria_companion_hf_layout_has( $layout, $id ) {
	foreach ( (array) $layout as $zones ) {
		foreach ( (array) $zones as $ids ) {
			if ( in_array( $id, (array) $ids, true ) ) {
				return true;
			}
		}
	}
	return false;
}

/**
 * Print the header or footer.
 *
 * @param string $area header|footer.
 */
function sanctoria_companion_hf_render( $area ) {
	$area   = 'footer' === $area ? 'footer' : 'header';
	$data   = sanctoria_companion_hf_data();
	$config = sanctoria_companion_hf_config();

	// Devices with their own layout; desktop is always there.
	$devices = array();
	foreach ( array_keys( $config[ $area ]['devices'] ) as $device ) {
		if ( 'desktop' === $device || ( isset( $data[ $area ][ $device ] ) && sanctoria_companion_hf_layout_has_elements( $data[ $area ][ $device ] ) ) ) {
			$devices[] = $device;
		}
	}
	/**
	 * Filter the devices rendered for an area.
	 *
	 * @param string[] $devices Device ids.
	 * @param string   $area    Area.
	 */
	$devices  = (array) apply_filters( 'sanctoria_companion_hf_render_devices', $devices, $area );
	$separate = count( $devices ) > 1;

	if ( 'header' === $area ) {
		echo '<header id="masthead" class="site-header sanctoria-hf sanctoria-hf--header">';
	} else {
		echo '<footer id="colophon" class="site-footer sanctoria-hf sanctoria-hf--footer">';
	}

	foreach ( $devices as $device ) {
		$layout = isset( $data[ $area ][ $device ] ) ? $data[ $area ][ $device ] : array();
		$class  = 'hf-device hf-device--' . sanitize_html_class( $device ) . ( $separate ? ' hf-device--separate' : ' hf-device--all' );
		echo '<div class="' . esc_attr( $class ) . '">';
		sanctoria_companion_hf_render_rows( $area, $device, $layout, $data, $separate );
		echo '</div>';
	}

	echo 'header' === $area ? '</header>' : '</footer>';
}

/**
 * Print the rows of one device layout.
 *
 * @param string $area     Area.
 * @param string $device   Device id.
 * @param array  $layout   Rows => zones => ids.
 * @param array  $data     Builder data.
 * @param bool   $separate Whether each device has its own layout.
 */
function sanctoria_companion_hf_render_rows( $area, $device, $layout, $data, $separate ) {
	$zones_all = sanctoria_companion_hf_zones( $area );

	// Without a separate mobile layout the header adds a menu button for phones
	// in the main row, unless the layout already has an off-canvas trigger. The
	// desktop layout always gets one (hidden by CSS) so a crowded header can
	// fold its menu behind it.
	$auto_toggle = 'header' === $area && ( ! $separate || 'desktop' === $device ) && ! sanctoria_companion_hf_layout_has( $layout, 'offcanvas-trigger' );

	foreach ( sanctoria_companion_hf_rows() as $row ) {
		$zones    = isset( $layout[ $row ] ) ? (array) $layout[ $row ] : array();
		$settings = isset( $data['rows'][ $area . '_' . $row ] ) ? $data['rows'][ $area . '_' . $row ] : array();
		$cols     = 'footer' === $area ? max( 1, min( 4, absint( $settings['columns'] ?? 3 ) ) ) : 3;
		$use      = array_slice( $zones_all, 0, $cols );
		$has_any  = false;
		foreach ( $use as $zone ) {
			if ( ! empty( $zones[ $zone ] ) ) {
				$has_any = true;
			}
		}
		$toggle_here = $auto_toggle && 'main' === $row;
		if ( ! $has_any && ! $toggle_here ) {
			continue;
		}

		$classes = array( 'hf-row', 'hf-row--' . $row );
		if ( 'full' === ( $settings['width'] ?? '' ) ) {
			$classes[] = 'hf-row--full';
		}
		if ( ! empty( $settings['hide_mobile'] ) && ! $separate ) {
			$classes[] = 'hf-row--hide-mobile';
		}
		if ( 'header' === $area && ! empty( $zones['center'] ) ) {
			$classes[] = 'hf-row--has-center';
		}
		$style = array();
		if ( ! empty( $settings['min_height'] ) ) {
			$style[] = '--hf-row-min-height:' . absint( $settings['min_height'] ) . 'px';
		}
		if ( ! empty( $settings['bg'] ) && sanitize_hex_color( $settings['bg'] ) ) {
			$style[] = '--hf-row-bg:' . $settings['bg'];
		}
		if ( ! empty( $settings['color'] ) && sanitize_hex_color( $settings['color'] ) ) {
			$style[] = '--hf-row-color:' . $settings['color'];
		}
		if ( 'footer' === $area ) {
			$style[] = '--hf-cols:' . $cols;
		}

		printf(
			'<div class="%1$s"%2$s><div class="hf-row__inner">',
			esc_attr( implode( ' ', $classes ) ),
			$style ? ' style="' . esc_attr( implode( ';', $style ) ) . '"' : ''
		);
		foreach ( $use as $zone ) {
			echo '<div class="hf-zone hf-zone--' . esc_attr( $zone ) . '">';
			foreach ( isset( $zones[ $zone ] ) ? (array) $zones[ $zone ] : array() as $id ) {
				sanctoria_companion_hf_render_element( $id, $area, $device, $separate );
			}
			if ( $toggle_here && 'end' === $zone ) {
				sanctoria_companion_hf_menu_button( 'hf-el hf-el--auto-toggle' );
			}
			echo '</div>';
		}
		echo '</div></div>';
	}
}

/**
 * Print one element.
 *
 * @param string $id       Element id.
 * @param string $area     Area.
 * @param string $device   Device id.
 * @param bool   $separate Whether each device has its own layout.
 */
function sanctoria_companion_hf_render_element( $id, $area, $device, $separate ) {
	$elements = sanctoria_companion_hf_elements();
	if ( ! isset( $elements[ $id ] ) || ! is_callable( $elements[ $id ]['render'] ) ) {
		return;
	}
	$context = array(
		'id'       => $id,
		'area'     => $area,
		'device'   => $device,
		'separate' => $separate,
	);
	ob_start();
	call_user_func( $elements[ $id ]['render'], sanctoria_companion_hf_element_settings( $id ), $context );
	$html = trim( (string) ob_get_clean() );
	if ( '' === $html ) {
		return;
	}
	echo '<div class="hf-el hf-el--' . esc_attr( $id ) . '">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Element callbacks escape their own output.
}

/**
 * The menu button that opens the theme's off-canvas menu.
 *
 * @param string $classes Extra classes.
 * @param string $label Visible label ('' for an icon-only button with a screen reader label).
 */
function sanctoria_companion_hf_menu_button( $classes = '', $label = '' ) {
	printf(
		'<button type="button" class="menu-toggle hf-menu-toggle %1$s" aria-controls="sanctoria-offcanvas" aria-expanded="false"><span class="menu-toggle__icon" aria-hidden="true"></span><span class="%2$s">%3$s</span></button>',
		esc_attr( $classes ),
		'' === $label ? 'screen-reader-text' : 'menu-toggle__text',
		esc_html( '' === $label ? __( 'Menu', 'sanctoria-companion' ) : $label )
	);
}

// Element renderers.

/**
 * Temporary logo display height while a header-footer logo is printed.
 *
 * @param int|false|null $set Height to set, false to clear, null to read.
 * @return int|null
 */
function sanctoria_companion_hf_logo_height_override( $set = null ) {
	static $height = null;
	if ( false === $set ) {
		$height = null;
	} elseif ( null !== $set ) {
		$height = absint( $set );
	}
	return $height;
}

/**
 * Use the header-footer logo max-height when computing image sizes.
 *
 * @param int    $height  Default height.
 * @param string $context Logo context.
 * @return int
 */
function sanctoria_companion_hf_filter_logo_height( $height, $context = 'primary' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Signature matches the theme filter.
	$override = sanctoria_companion_hf_logo_height_override();
	return $override ? $override : $height;
}
add_filter( 'sanctoria_logo_display_height', 'sanctoria_companion_hf_filter_logo_height', 10, 2 );

/**
 * Logo / site title.
 *
 * The first visible (desktop, or shared all-devices) header logo gets
 * fetchpriority=high. Mobile, tablet, off-canvas and footer copies are lazy.
 *
 * @param array $s       Settings.
 * @param array $context Render context (area, device).
 */
function sanctoria_companion_hf_el_logo( $s, $context = array() ) {
	if ( ! function_exists( 'sanctoria_site_branding' ) ) {
		return;
	}
	$h       = absint( isset( $s['max_height'] ) ? $s['max_height'] : 0 );
	$h       = $h ? $h : 60;
	$area    = isset( $context['area'] ) ? $context['area'] : 'header';
	$device  = isset( $context['device'] ) ? $context['device'] : 'desktop';
	$primary = ( 'header' === $area && ! in_array( $device, array( 'mobile', 'tablet', 'offcanvas' ), true ) );

	if ( function_exists( 'sanctoria_logo_context' ) ) {
		sanctoria_logo_context( $primary ? 'primary' : 'secondary' );
	}
	sanctoria_companion_hf_logo_height_override( $h );

	echo '<div class="hf-logo' . ( empty( $s['tagline'] ) ? ' hf-logo--no-tagline' : '' ) . '" style="--hf-logo-height:' . esc_attr( (string) $h ) . 'px">';
	sanctoria_site_branding();
	echo '</div>';

	sanctoria_companion_hf_logo_height_override( false );
	if ( function_exists( 'sanctoria_logo_context' ) ) {
		sanctoria_logo_context( 'primary' );
	}
}

/**
 * Primary or secondary menu.
 *
 * @param array $s       Settings.
 * @param array $context Context.
 */
function sanctoria_companion_hf_el_menu( $s, $context ) {
	static $printed_primary = false;
	$secondary              = 'menu-secondary' === $context['id'];
	$location               = $secondary ? 'secondary' : 'primary';
	if ( ! has_nav_menu( $location ) && ( $secondary || ! current_user_can( 'edit_theme_options' ) ) ) {
		return;
	}
	$classes = array( 'main-navigation', 'hf-menu', $secondary ? 'hf-menu--secondary' : 'hf-menu--primary' );
	if ( $context['separate'] && 'desktop' !== $context['device'] ) {
		$classes[] = 'is-mobile-visible';
	}
	$id = '';
	if ( ! $secondary && ! $printed_primary ) {
		$id              = ' id="site-navigation"';
		$printed_primary = true;
	}
	printf(
		'<nav%1$s class="%2$s" aria-label="%3$s">',
		$id, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static attribute.
		esc_attr( implode( ' ', $classes ) ),
		esc_attr( $secondary ? __( 'Secondary', 'sanctoria-companion' ) : __( 'Primary', 'sanctoria-companion' ) )
	);
	wp_nav_menu(
		array(
			'theme_location' => $location,
			'menu_id'        => $secondary ? 'secondary-menu-' . $context['device'] : ( $id ? 'primary-menu' : 'primary-menu-' . $context['device'] ),
			'container'      => false,
			'depth'          => $secondary ? 1 : 0,
			'fallback_cb'    => $secondary ? false : 'sanctoria_primary_menu_fallback',
		)
	);
	echo '</nav>';
}

/**
 * Search.
 *
 * @param array $s       Settings.
 * @param array $context Context.
 */
function sanctoria_companion_hf_el_search( $s, $context ) {
	if ( 'form' === $s['style'] ) {
		echo '<div class="hf-search hf-search--form">';
		get_search_form();
		echo '</div>';
		return;
	}
	$panel = 'hf-search-' . $context['area'] . '-' . $context['device'];
	printf(
		'<div class="hf-search hf-search--icon"><button type="button" class="hf-icon-button hf-search__toggle" aria-expanded="false" aria-controls="%1$s"><svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="m16 16 4.5 4.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><span class="screen-reader-text">%2$s</span></button><div id="%1$s" class="hf-search__panel" hidden>',
		esc_attr( $panel ),
		esc_html__( 'Search', 'sanctoria-companion' )
	);
	get_search_form();
	echo '</div></div>';
}

/**
 * WooCommerce cart.
 */
function sanctoria_companion_hf_el_cart() {
	if ( function_exists( 'sanctoria_wc_header_cart' ) ) {
		sanctoria_wc_header_cart( true );
	}
}

/**
 * Button.
 *
 * @param array $s Settings.
 */
function sanctoria_companion_hf_el_button( $s ) {
	if ( '' === trim( (string) $s['text'] ) ) {
		return;
	}
	$new = 'new' === $s['target'];
	printf(
		'<a class="hf-button hf-button--%1$s%2$s" href="%3$s"%4$s>%5$s%6$s</a>',
		esc_attr( $s['style'] ),
		'text' === $s['style'] ? '' : ' wp-element-button',
		esc_url( '' === $s['url'] ? '#' : $s['url'] ),
		$new ? ' target="_blank" rel="noopener"' : '',
		esc_html( $s['text'] ),
		$new ? '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'sanctoria-companion' ) . '</span>' : ''
	);
}

/**
 * Social icons.
 *
 * @param array $s       Settings.
 * @param array $context Context.
 */
function sanctoria_companion_hf_el_social( $s, $context ) {
	$networks = sanctoria_companion_social_networks();
	$items    = '';
	foreach ( (array) $s['links'] as $link ) {
		if ( empty( $link['url'] ) || ! isset( $networks[ $link['network'] ] ) ) {
			continue;
		}
		$url = $link['url'];
		if ( 'email' === $link['network'] ) {
			$url = 'mailto:' . $url;
		} elseif ( 'phone' === $link['network'] ) {
			$url = 'tel:' . preg_replace( '/[^0-9+]/', '', $url );
		}
		$external = ! in_array( $link['network'], array( 'email', 'phone' ), true );
		$items   .= sprintf(
			'<li><a href="%1$s"%2$s>%3$s<span class="screen-reader-text">%4$s</span></a></li>',
			esc_url( $url, array( 'http', 'https', 'mailto', 'tel' ) ),
			$external ? ' target="_blank" rel="noopener me"' : '',
			sanctoria_companion_social_svg( $link['network'] ),
			esc_html( $networks[ $link['network'] ][0] . ( $external ? ' ' . __( '(opens in a new tab)', 'sanctoria-companion' ) : '' ) )
		);
	}
	if ( '' === $items ) {
		return;
	}
	printf(
		'<ul class="hf-social hf-social--%1$s" aria-label="%2$s">%3$s</ul>',
		esc_attr( $s['style'] ),
		esc_attr__( 'Social media', 'sanctoria-companion' ),
		$items // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	);
	unset( $context );
}

/**
 * Text / HTML.
 *
 * @param array $s Settings.
 */
function sanctoria_companion_hf_el_html( $s ) {
	$content = trim( (string) $s['content'] );
	if ( '' === $content ) {
		return;
	}
	echo '<div class="hf-html">' . do_shortcode( wp_kses_post( $content ) ) . '</div>';
}

/**
 * Dark mode switch (from the theme).
 */
function sanctoria_companion_hf_el_dark_toggle() {
	if ( function_exists( 'sanctoria_dark_mode_toggle' ) ) {
		sanctoria_dark_mode_toggle();
	}
}

/**
 * Footer menu.
 *
 * @param array $s Settings.
 */
function sanctoria_companion_hf_el_footer_menu( $s ) {
	if ( ! has_nav_menu( 'footer' ) ) {
		return;
	}
	echo '<nav class="footer-navigation hf-footer-menu hf-footer-menu--' . esc_attr( $s['layout'] ) . '" aria-label="' . esc_attr__( 'Footer', 'sanctoria-companion' ) . '">';
	wp_nav_menu(
		array(
			'theme_location' => 'footer',
			'container'      => false,
			'depth'          => 1,
		)
	);
	echo '</nav>';
}

/**
 * Copyright line.
 *
 * @param array $s Settings.
 */
function sanctoria_companion_hf_el_copyright( $s ) {
	$text = strtr(
		(string) $s['text'],
		array(
			'{year}' => wp_date( 'Y' ),
			'{site}' => get_bloginfo( 'name' ),
		)
	);
	echo '<p class="hf-copyright site-info__copyright">' . wp_kses_post( $text ) . '</p>';
}

/**
 * Off-canvas menu: repeat the header's buttons (and search) below the menu,
 * since phones hide header buttons to keep the bar on one line.
 */
function sanctoria_companion_hf_offcanvas_actions() {
	if ( ! sanctoria_companion_hf_enabled( 'header' ) ) {
		return;
	}
	$data   = sanctoria_companion_hf_data();
	$layout = isset( $data['header']['desktop'] ) ? $data['header']['desktop'] : array();
	/**
	 * Filter the header elements repeated in the off-canvas menu.
	 *
	 * @param string[] $ids Element ids.
	 */
	$ids = (array) apply_filters( 'sanctoria_companion_hf_offcanvas_elements', array( 'search', 'button-1', 'button-2' ) );
	ob_start();
	foreach ( $ids as $id ) {
		if ( ! sanctoria_companion_hf_layout_has( $layout, $id ) ) {
			continue;
		}
		if ( 'search' === $id ) {
			echo '<div class="hf-el hf-el--search">';
			get_search_form();
			echo '</div>';
			continue;
		}
		sanctoria_companion_hf_render_element( $id, 'header', 'offcanvas', false );
	}
	$html = trim( (string) ob_get_clean() );
	if ( '' !== $html ) {
		echo '<div class="offcanvas__actions">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Element callbacks escape their own output.
	}
}
add_action( 'sanctoria_offcanvas_content', 'sanctoria_companion_hf_offcanvas_actions', 5 );
