<?php
/**
 * Map widget (OpenStreetMap, no Google, nothing loaded until asked).
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;

/**
 * An OpenStreetMap map with a marker. By default the map only loads when the visitor
 * clicks "Show map", so no outside request is made on page load.
 */
class Sanctoria_Companion_Widget_Map extends Sanctoria_Companion_Widget_Base {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	protected function slug() {
		return 'map';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return sanctoria_companion_is_white_label() ? __( 'Location Map', 'sanctoria-companion' ) : __( 'Sanctoria Map', 'sanctoria-companion' );
	}

	/**
	 * Keywords.
	 *
	 * @return string[]
	 */
	protected function widget_keywords() {
		return array( 'map', 'openstreetmap', 'osm', 'location', 'address', 'directions', 'contact' );
	}

	/**
	 * Styles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'sce-free-base', 'sce-map' );
	}

	/**
	 * Scripts.
	 *
	 * @return string[]
	 */
	public function get_script_depends(): array {
		return array( 'sce-map' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'map_section', array( 'label' => __( 'Map', 'sanctoria-companion' ) ) );
		$this->add_control(
			'place',
			array(
				'label'       => __( 'Place name', 'sanctoria-companion' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'St. Mary Parish', 'sanctoria-companion' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'address',
			array(
				'label'   => __( 'Address', 'sanctoria-companion' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 2,
				'default' => __( '120 Church Street, Springfield', 'sanctoria-companion' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'lat',
			array(
				'label'       => __( 'Latitude', 'sanctoria-companion' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '41.9022',
				'separator'   => 'before',
				'description' => sprintf(
					/* translators: %s: openstreetmap.org link. */
					__( 'Find the place on %s, right-click it and choose "Show address" to copy the two numbers.', 'sanctoria-companion' ),
					'<a href="https://www.openstreetmap.org/" target="_blank" rel="noopener">openstreetmap.org</a>'
				),
			)
		);
		$this->add_control(
			'lng',
			array(
				'label'   => __( 'Longitude', 'sanctoria-companion' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '12.4539',
			)
		);
		$this->add_control(
			'zoom',
			array(
				'label'   => __( 'Zoom', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SLIDER,
				'default' => array( 'size' => 16 ),
				'range'   => array(
					'px' => array(
						'min' => 3,
						'max' => 19,
					),
				),
			)
		);
		$this->add_control(
			'load',
			array(
				'label'       => __( 'Load the map', 'sanctoria-companion' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'click',
				'options'     => array(
					'click' => __( 'When the visitor clicks (privacy friendly)', 'sanctoria-companion' ),
					'auto'  => __( 'Right away', 'sanctoria-companion' ),
				),
				'description' => __( 'The map comes from openstreetmap.org. "When the visitor clicks" makes no outside request until then.', 'sanctoria-companion' ),
			)
		);
		$this->add_control(
			'links',
			array(
				'label'   => __( '"Open map" and "Directions" links', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_responsive_control(
			'height',
			array(
				'label'      => __( 'Height', 'sanctoria-companion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'default'    => array(
					'size' => 380,
					'unit' => 'px',
				),
				'range'      => array(
					'px' => array(
						'min' => 160,
						'max' => 900,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .sce-map' => '--sce-map-h: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'map_style',
			array(
				'label' => __( 'Map', 'sanctoria-companion' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'grayscale',
			array(
				'label'   => __( 'Grayscale', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => '',
			)
		);
		$this->add_control(
			'dim_dark',
			array(
				'label'   => __( 'Darker map in dark mode', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_responsive_control(
			'radius',
			array(
				'label'      => __( 'Border radius', 'sanctoria-companion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .sce-map' => '--sce-map-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'button_bg',
			array(
				'label'     => __( 'Button color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-map__load' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Clamp coordinates.
	 *
	 * @param mixed $v   Value.
	 * @param float $max Max abs.
	 * @return float|null
	 */
	private static function coord( $v, $max ) {
		$v = str_replace( ',', '.', trim( (string) $v ) );
		if ( ! is_numeric( $v ) ) {
			return null;
		}
		$v = (float) $v;
		return abs( $v ) <= $max ? round( $v, 6 ) : null;
	}

	/**
	 * Embed URL for the OpenStreetMap iframe.
	 *
	 * @param float $lat  Latitude.
	 * @param float $lng  Longitude.
	 * @param int   $zoom Zoom.
	 * @return string
	 */
	public static function embed_url( $lat, $lng, $zoom ) {
		$dlon = 360 / pow( 2, $zoom ) * 1.6;
		$dlat = $dlon * max( 0.2, cos( deg2rad( $lat ) ) ) * 0.55;
		$bbox = implode(
			',',
			array(
				round( $lng - $dlon / 2, 6 ),
				round( $lat - $dlat / 2, 6 ),
				round( $lng + $dlon / 2, 6 ),
				round( $lat + $dlat / 2, 6 ),
			)
		);
		return 'https://www.openstreetmap.org/export/embed.html?bbox=' . rawurlencode( $bbox ) . '&layer=mapnik&marker=' . rawurlencode( $lat . ',' . $lng );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$lat  = self::coord( $s['lat'] ?? '', 90 );
		$lng  = self::coord( $s['lng'] ?? '', 180 );
		$zoom = max( 3, min( 19, (int) ( $s['zoom']['size'] ?? 16 ) ) );
		if ( null === $lat || null === $lng ) {
			if ( self::in_editor() ) {
				echo '<p class="sce-empty">' . esc_html__( 'Enter the latitude and longitude of the place.', 'sanctoria-companion' ) . '</p>';
			}
			return;
		}
		$place   = (string) ( $s['place'] ?? '' );
		$address = (string) ( $s['address'] ?? '' );
		$src     = self::embed_url( $lat, $lng, $zoom );
		$auto    = 'auto' === ( $s['load'] ?? '' );
		/* translators: %s: place name. */
		$title   = '' !== $place ? sprintf( __( 'Map: %s', 'sanctoria-companion' ), $place ) : __( 'Map', 'sanctoria-companion' );
		$classes = array( 'sce-map' );
		if ( 'yes' === ( $s['grayscale'] ?? '' ) ) {
			$classes[] = 'is-gray';
		}
		if ( 'yes' === ( $s['dim_dark'] ?? '' ) ) {
			$classes[] = 'is-dim-dark';
		}
		$iframe = '<iframe class="sce-map__frame" title="' . esc_attr( $title ) . '" src="%s" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" sandbox="allow-scripts allow-same-origin allow-popups"></iframe>';
		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-sce-map="' . esc_attr( $src ) . '" data-title="' . esc_attr( $title ) . '">';
		echo '<div class="sce-map__canvas">';
		if ( $auto ) {
			printf( $iframe, esc_url( $src ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Template escaped above, URL escaped here.
		} else {
			echo '<div class="sce-map__placeholder">';
			echo '<span class="sce-map__pin" aria-hidden="true"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg></span>';
			if ( '' !== $place ) {
				echo '<p class="sce-map__place">' . esc_html( $place ) . '</p>';
			}
			if ( '' !== $address ) {
				echo '<p class="sce-map__address">' . nl2br( esc_html( $address ) ) . '</p>';
			}
			echo '<button type="button" class="sce-map__load">' . esc_html__( 'Show map', 'sanctoria-companion' ) . '</button>';
			echo '<p class="sce-map__note">' . esc_html__( 'Loads a map from OpenStreetMap.', 'sanctoria-companion' ) . '</p>';
			echo '</div>';
		}
		echo '</div>';
		if ( 'yes' === ( $s['links'] ?? '' ) ) {
			$open = 'https://www.openstreetmap.org/?mlat=' . rawurlencode( (string) $lat ) . '&mlon=' . rawurlencode( (string) $lng ) . '#map=' . $zoom . '/' . $lat . '/' . $lng;
			$dir  = 'https://www.openstreetmap.org/directions?to=' . rawurlencode( $lat . ',' . $lng );
			$nt   = '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'sanctoria-companion' ) . '</span>';
			echo '<p class="sce-map__links">';
			echo '<a href="' . esc_url( $open ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open larger map', 'sanctoria-companion' ) . $nt . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			echo '<a href="' . esc_url( $dir ) . '" target="_blank" rel="noopener">' . esc_html__( 'Directions', 'sanctoria-companion' ) . $nt . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			echo '</p>';
		}
		echo '</div>';
	}
}
