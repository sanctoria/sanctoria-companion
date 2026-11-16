<?php
/**
 * Star Rating widget.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;

/**
 * Stars (or hearts, circles) filled to a rating, with an optional label and number.
 */
class Sanctoria_Companion_Widget_Star_Rating extends Sanctoria_Companion_Widget_Base {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	protected function slug() {
		return 'star-rating';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return sanctoria_companion_is_white_label() ? __( 'Rating Stars', 'sanctoria-companion' ) : __( 'Sanctoria Star Rating', 'sanctoria-companion' );
	}

	/**
	 * Keywords.
	 *
	 * @return string[]
	 */
	protected function widget_keywords() {
		return array( 'star', 'rating', 'review', 'score', 'stars', 'testimonial' );
	}

	/**
	 * Styles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'sce-free-base', 'sce-rating' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'rating_section', array( 'label' => __( 'Rating', 'sanctoria-companion' ) ) );
		$this->add_control(
			'scale',
			array(
				'label'   => __( 'Out of', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '5',
				'options' => array(
					'5'  => '5',
					'10' => '10',
				),
			)
		);
		$this->add_control(
			'rating',
			array(
				'label'   => __( 'Rating', 'sanctoria-companion' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 10,
				'step'    => 0.1,
				'default' => 4.8,
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'shape',
			array(
				'label'   => __( 'Shape', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'star',
				'options' => array(
					'star'   => __( 'Star', 'sanctoria-companion' ),
					'heart'  => __( 'Heart', 'sanctoria-companion' ),
					'circle' => __( 'Circle', 'sanctoria-companion' ),
				),
			)
		);
		$this->add_control(
			'label',
			array(
				'label'       => __( 'Label', 'sanctoria-companion' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => __( 'e.g. Google reviews', 'sanctoria-companion' ),
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'number',
			array(
				'label'   => __( 'Show the number', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'short',
				'options' => array(
					''      => __( 'No', 'sanctoria-companion' ),
					'short' => __( '4.8', 'sanctoria-companion' ),
					'long'  => __( '4.8 / 5', 'sanctoria-companion' ),
				),
			)
		);
		$this->add_control(
			'caption',
			array(
				'label'       => __( 'Caption', 'sanctoria-companion' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => __( 'e.g. from 320 families', 'sanctoria-companion' ),
				'dynamic'     => array( 'active' => true ),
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
				'selectors'            => array( '{{WRAPPER}} .sce-rating' => 'justify-content: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'stars_style',
			array(
				'label' => __( 'Stars', 'sanctoria-companion' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'size',
			array(
				'label'      => __( 'Size', 'sanctoria-companion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 10,
						'max' => 64,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .sce-rating' => '--sce-rating-size: {{SIZE}}{{UNIT}};' ),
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
						'max' => 20,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .sce-rating' => '--sce-rating-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'on_color',
			array(
				'label'     => __( 'Filled color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-rating' => '--sce-rating-on: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'off_color',
			array(
				'label'     => __( 'Empty color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-rating' => '--sce-rating-off: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
		$this->add_text_style(
			'text',
			__( 'Text', 'sanctoria-companion' ),
			'.sce-rating__text',
			array( 'spacing' => false )
		);
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$scale  = '10' === (string) ( $s['scale'] ?? '5' ) ? 10 : 5;
		$rating = max( 0, min( $scale, round( (float) ( $s['rating'] ?? 0 ), 1 ) ) );
		$shape  = in_array( $s['shape'] ?? '', array( 'star', 'heart', 'circle' ), true ) ? $s['shape'] : 'star';
		$num    = number_format_i18n( $rating, floor( $rating ) === $rating ? 0 : 1 );
		/* translators: 1: rating, 2: maximum. */
		$aria  = sprintf( __( 'Rated %1$s out of %2$s', 'sanctoria-companion' ), $num, number_format_i18n( $scale ) );
		$label = (string) ( $s['label'] ?? '' );
		echo '<div class="sce-rating sce-rating--' . esc_attr( $shape ) . '">';
		if ( '' !== $label ) {
			echo '<span class="sce-rating__text sce-rating__label">' . esc_html( $label ) . '</span>';
		}
		echo '<span class="sce-rating__stars" role="img" aria-label="' . esc_attr( $aria ) . '">';
		for ( $i = 0; $i < $scale; $i++ ) {
			$fill = max( 0, min( 1, $rating - $i ) ) * 100;
			echo '<span class="sce-rating__star" style="--sce-fill:' . esc_attr( round( $fill ) ) . '%"></span>';
		}
		echo '</span>';
		$number = (string) ( $s['number'] ?? '' );
		if ( 'short' === $number || 'long' === $number ) {
			$text = 'long' === $number ? $num . ' / ' . number_format_i18n( $scale ) : $num;
			echo '<span class="sce-rating__text sce-rating__number" aria-hidden="true">' . esc_html( $text ) . '</span>';
		}
		if ( ! empty( $s['caption'] ) ) {
			echo '<span class="sce-rating__text sce-rating__caption">' . esc_html( $s['caption'] ) . '</span>';
		}
		echo '</div>';
	}
}
