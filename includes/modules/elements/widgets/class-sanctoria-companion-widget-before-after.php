<?php
/**
 * Before/After image comparison widget.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Utils;

/**
 * Two stacked images with a draggable divider. The divider is a native range input, so it works
 * with the keyboard, touch and assistive technology.
 */
class Sanctoria_Companion_Widget_Before_After extends Sanctoria_Companion_Widget_Base {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	protected function slug() {
		return 'before-after';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return sanctoria_companion_is_white_label() ? __( 'Before / After', 'sanctoria-companion' ) : __( 'Sanctoria Before / After', 'sanctoria-companion' );
	}

	/**
	 * Keywords.
	 *
	 * @return string[]
	 */
	protected function widget_keywords() {
		return array( 'before', 'after', 'compare', 'comparison', 'slider', 'image', 'juxtapose' );
	}

	/**
	 * Styles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'sce-free-base', 'sce-before-after' );
	}

	/**
	 * Scripts.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'sce-before-after' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'images_section', array( 'label' => __( 'Images', 'sanctoria-companion' ) ) );
		foreach ( array(
			'before' => __( 'Before image', 'sanctoria-companion' ),
			'after'  => __( 'After image', 'sanctoria-companion' ),
		) as $key => $label ) {
			$this->add_control(
				$key . '_image',
				array(
					'label'   => $label,
					'type'    => Controls_Manager::MEDIA,
					'default' => array( 'url' => Utils::get_placeholder_image_src() ),
					'dynamic' => array( 'active' => true ),
				)
			);
		}
		$this->add_control(
			'before_label',
			array(
				'label'   => __( 'Before label', 'sanctoria-companion' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Before', 'sanctoria-companion' ),
			)
		);
		$this->add_control(
			'after_label',
			array(
				'label'   => __( 'After label', 'sanctoria-companion' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'After', 'sanctoria-companion' ),
			)
		);
		$this->add_control(
			'show_labels',
			array(
				'label'   => __( 'Show labels', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'orientation',
			array(
				'label'   => __( 'Direction', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'horizontal',
				'options' => array(
					'horizontal' => __( 'Side by side', 'sanctoria-companion' ),
					'vertical'   => __( 'Top and bottom', 'sanctoria-companion' ),
				),
			)
		);
		$this->add_control(
			'start',
			array(
				'label'   => __( 'Starting position (%)', 'sanctoria-companion' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 100,
				'default' => 50,
			)
		);
		$this->add_responsive_control(
			'ratio',
			array(
				'label'     => __( 'Aspect ratio', 'sanctoria-companion' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '16 / 10',
				'options'   => array(
					'1 / 1'   => '1:1',
					'4 / 3'   => '4:3',
					'3 / 2'   => '3:2',
					'16 / 10' => '16:10',
					'16 / 9'  => '16:9',
					'21 / 9'  => '21:9',
					'3 / 4'   => '3:4',
				),
				'selectors' => array( '{{WRAPPER}} .sce-ba' => 'aspect-ratio: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'divider_style',
			array(
				'label' => __( 'Divider', 'sanctoria-companion' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'divider_color',
			array(
				'label'     => __( 'Color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-ba' => '--sce-ba-line: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'radius',
			array(
				'label'      => __( 'Corner radius', 'sanctoria-companion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'selectors'  => array( '{{WRAPPER}} .sce-ba' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
		$this->add_text_style( 'labels', __( 'Labels', 'sanctoria-companion' ), '.sce-ba__label', array( 'spacing' => false ) );
	}

	/**
	 * Image markup.
	 *
	 * @param array  $media Media setting.
	 * @param string $css_class Class.
	 * @param string $alt   Fallback alt.
	 * @return string
	 */
	private static function image( $media, $css_class, $alt ) {
		if ( ! empty( $media['id'] ) ) {
			$html = wp_get_attachment_image(
				(int) $media['id'],
				'large',
				false,
				array(
					'class'     => $css_class,
					'draggable' => 'false',
				)
			);
			if ( $html ) {
				if ( '' === trim( (string) get_post_meta( (int) $media['id'], '_wp_attachment_image_alt', true ) ) ) {
					$html = preg_replace( '/\salt="[^"]*"/', ' alt="' . esc_attr( $alt ) . '"', $html );
				}
				return $html;
			}
		}
		$url = ! empty( $media['url'] ) ? $media['url'] : Utils::get_placeholder_image_src();
		return sprintf( '<img class="%1$s" src="%2$s" alt="%3$s" draggable="false" loading="lazy" decoding="async">', esc_attr( $css_class ), esc_url( $url ), esc_attr( $alt ) );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$vert   = 'vertical' === ( $s['orientation'] ?? '' );
		$start  = max( 0, min( 100, (int) ( $s['start'] ?? 50 ) ) );
		$blabel = (string) ( $s['before_label'] ?? '' );
		$alabel = (string) ( $s['after_label'] ?? '' );
		$blabel = '' !== $blabel ? $blabel : __( 'Before', 'sanctoria-companion' );
		$alabel = '' !== $alabel ? $alabel : __( 'After', 'sanctoria-companion' );
		printf(
			'<div class="sce-ba sce-ba--%1$s" data-sce-ba style="--sce-pos:%2$d%%">',
			$vert ? 'vertical' : 'horizontal',
			(int) $start
		);
		echo self::image( $s['after_image'] ?? array(), 'sce-ba__img sce-ba__img--after', $alabel ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in image().
		echo '<div class="sce-ba__before">' . self::image( $s['before_image'] ?? array(), 'sce-ba__img sce-ba__img--before', $blabel ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in image().
		if ( 'yes' === ( $s['show_labels'] ?? '' ) ) {
			printf( '<span class="sce-ba__label sce-ba__label--before" aria-hidden="true">%s</span>', esc_html( $blabel ) );
			printf( '<span class="sce-ba__label sce-ba__label--after" aria-hidden="true">%s</span>', esc_html( $alabel ) );
		}
		printf(
			'<input class="sce-ba__range" type="range" min="0" max="100" step="1" value="%1$d" aria-label="%2$s"%3$s aria-valuetext="%4$s" data-label="%5$s">',
			(int) $start,
			/* translators: 1: before label, 2: after label. */
			esc_attr( sprintf( __( 'Compare %1$s and %2$s', 'sanctoria-companion' ), $blabel, $alabel ) ),
			$vert ? ' aria-orientation="vertical"' : '',
			/* translators: 1: percent, 2: before label. */
			esc_attr( sprintf( __( '%1$s%% %2$s', 'sanctoria-companion' ), number_format_i18n( $start ), $blabel ) ),
			esc_attr( $blabel )
		);
		echo '<span class="sce-ba__handle" aria-hidden="true"><span class="sce-ba__knob"></span></span>';
		echo '</div>';
	}
}
