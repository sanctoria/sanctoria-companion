<?php
/**
 * Social Icons widget.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Links to social profiles, email and phone, with brand or theme colors.
 */
class Sanctoria_Companion_Widget_Social_Icons extends Sanctoria_Companion_Widget_Base {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	protected function slug() {
		return 'social-icons';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return sanctoria_companion_is_white_label() ? __( 'Social Icons', 'sanctoria-companion' ) : __( 'Sanctoria Social Icons', 'sanctoria-companion' );
	}

	/**
	 * Keywords.
	 *
	 * @return string[]
	 */
	protected function widget_keywords() {
		return array( 'social', 'icons', 'facebook', 'instagram', 'follow', 'links', 'email', 'phone' );
	}

	/**
	 * Styles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'sce-free-base', 'sce-social' );
	}

	/**
	 * Network choices.
	 *
	 * @return array
	 */
	public static function network_options() {
		$out = array();
		foreach ( sanctoria_companion_social_networks() as $slug => $n ) {
			$out[ $slug ] = $n[0];
		}
		return $out;
	}

	/**
	 * Normalise a profile address (mailto: for email, tel: for phone).
	 *
	 * @param string $network Network slug.
	 * @param string $url     Entered address.
	 * @return string
	 */
	public static function normalise_url( $network, $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return '';
		}
		if ( 'email' === $network && false === strpos( $url, ':' ) && is_email( $url ) ) {
			return 'mailto:' . $url;
		}
		if ( 'phone' === $network && preg_match( '/^[\d\s+().-]+$/', $url ) ) {
			return 'tel:' . preg_replace( '/[^\d+]/', '', $url );
		}
		return $url;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'icons_section', array( 'label' => __( 'Social Icons', 'sanctoria-companion' ) ) );
		$r = new Repeater();
		$r->add_control(
			'network',
			array(
				'label'   => __( 'Network', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'options' => self::network_options(),
				'default' => 'facebook',
			)
		);
		$r->add_control(
			'url',
			array(
				'label'       => __( 'Profile address', 'sanctoria-companion' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'https://',
				'description' => __( 'For Email enter the address, for Phone the number.', 'sanctoria-companion' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'label',
			array(
				'label'       => __( 'Accessible name', 'sanctoria-companion' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Leave empty to use the network name.', 'sanctoria-companion' ),
			)
		);
		$this->add_control(
			'icons',
			array(
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ network }}}',
				'default'     => array(
					array(
						'network' => 'facebook',
						'url'     => 'https://facebook.com/',
					),
					array(
						'network' => 'instagram',
						'url'     => 'https://instagram.com/',
					),
					array(
						'network' => 'youtube',
						'url'     => 'https://youtube.com/',
					),
					array(
						'network' => 'email',
						'url'     => 'hello@example.com',
					),
				),
			)
		);
		$this->add_control(
			'skin',
			array(
				'label'   => __( 'Colors', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'brand',
				'options' => array(
					'brand'   => __( 'Brand colors', 'sanctoria-companion' ),
					'theme'   => __( 'Theme color', 'sanctoria-companion' ),
					'outline' => __( 'Outline', 'sanctoria-companion' ),
					'plain'   => __( 'Icon only', 'sanctoria-companion' ),
				),
			)
		);
		$this->add_control(
			'shape',
			array(
				'label'     => __( 'Shape', 'sanctoria-companion' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'circle',
				'options'   => array(
					'circle'  => __( 'Circle', 'sanctoria-companion' ),
					'rounded' => __( 'Rounded', 'sanctoria-companion' ),
					'square'  => __( 'Square', 'sanctoria-companion' ),
				),
				'condition' => array( 'skin!' => 'plain' ),
			)
		);
		$this->add_control(
			'new_tab',
			array(
				'label'   => __( 'Open in a new tab', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Alignment', 'sanctoria-companion' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => self::align_options(),
				'selectors_dictionary' => array(
					'left'   => 'flex-start',
					'center' => 'center',
					'right'  => 'flex-end',
				),
				'selectors'            => array( '{{WRAPPER}} .sce-social' => 'justify-content: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'icons_style',
			array(
				'label' => __( 'Icons', 'sanctoria-companion' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'size',
			array(
				'label'      => __( 'Size', 'sanctoria-companion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 12,
						'max' => 64,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .sce-social' => '--sce-so-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space between', 'sanctoria-companion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .sce-social' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'color',
			array(
				'label'     => __( 'Icon color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-social__link' => 'color: {{VALUE}};' ),
				'condition' => array( 'skin!' => 'brand' ),
			)
		);
		$this->add_control(
			'bg',
			array(
				'label'     => __( 'Background', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-social__link' => 'background-color: {{VALUE}};' ),
				'condition' => array( 'skin' => 'theme' ),
			)
		);
		$this->add_control(
			'hover_color',
			array(
				'label'     => __( 'Hover color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-social__link:hover, {{WRAPPER}} .sce-social__link:focus-visible' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s        = $this->get_settings_for_display();
		$icons    = isset( $s['icons'] ) && is_array( $s['icons'] ) ? $s['icons'] : array();
		$networks = sanctoria_companion_social_networks();
		$skin     = in_array( $s['skin'] ?? '', array( 'brand', 'theme', 'outline', 'plain' ), true ) ? $s['skin'] : 'brand';
		$shape    = in_array( $s['shape'] ?? '', array( 'circle', 'rounded', 'square' ), true ) ? $s['shape'] : 'circle';
		$new_tab  = 'yes' === ( $s['new_tab'] ?? '' );
		$out      = '';
		foreach ( $icons as $icon ) {
			$network = (string) ( $icon['network'] ?? '' );
			$url     = self::normalise_url( $network, $icon['url'] ?? '' );
			if ( ! isset( $networks[ $network ] ) || '' === $url ) {
				continue;
			}
			$label  = '' !== trim( (string) ( $icon['label'] ?? '' ) ) ? $icon['label'] : $networks[ $network ][0];
			$is_web = 0 === strpos( $url, 'http' );
			$target = $new_tab && $is_web ? ' target="_blank" rel="noopener me"' : ( $is_web ? ' rel="me"' : '' );
			$sr_tab = $new_tab && $is_web ? ' <span class="screen-reader-text">' . esc_html__( '(opens in a new tab)', 'sanctoria-companion' ) . '</span>' : '';
			$out   .= sprintf(
				'<li><a class="sce-social__link" href="%1$s" data-network="%2$s"%3$s>%4$s<span class="screen-reader-text">%5$s</span>%6$s</a></li>',
				esc_url( $url, array( 'http', 'https', 'mailto', 'tel' ) ),
				esc_attr( $network ),
				$target,
				sanctoria_companion_social_svg( $network ),
				esc_html( $label ),
				$sr_tab
			);
		}
		if ( '' === $out ) {
			if ( self::in_editor() ) {
				echo '<p class="sce-empty">' . esc_html__( 'Add a profile address to show the icons.', 'sanctoria-companion' ) . '</p>';
			}
			return;
		}
		printf( '<ul class="sce-social sce-social--%1$s sce-social--%2$s" role="list">%3$s</ul>', esc_attr( $skin ), esc_attr( $shape ), $out ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while building.
	}
}
