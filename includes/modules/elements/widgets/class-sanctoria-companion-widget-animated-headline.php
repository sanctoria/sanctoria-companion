<?php
/**
 * Animated Headline widget.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Heading with rotating words or a hand-drawn highlight. Screen readers always get the full,
 * static sentence; the animation stops after a set number of loops, pauses on hover and is
 * replaced by static text for reduced motion.
 */
class Sanctoria_Companion_Widget_Animated_Headline extends Sanctoria_Companion_Widget_Base {

	/**
	 * Highlight shapes (SVG paths in a 500x150 box).
	 *
	 * @var array<string,string>
	 */
	const SHAPES = array(
		'underline' => 'M6,132 C130,118 370,118 494,134',
		'double'    => 'M6,124 C150,113 350,113 494,124 M40,142 C170,133 330,133 460,142',
		'curly'     => 'M2,130 Q27,108 52,130 T102,130 T152,130 T202,130 T252,130 T302,130 T352,130 T402,130 T452,130 T498,128',
		'circle'    => 'M262,10 C96,6 12,38 12,76 C12,116 112,143 258,143 C408,143 490,114 490,74 C490,36 404,10 236,16',
		'strike'    => 'M6,82 C160,76 340,74 494,70',
		'cross'     => 'M14,14 C170,60 330,100 486,138 M486,12 C330,58 170,100 14,140',
	);

	/**
	 * Slug.
	 *
	 * @return string
	 */
	protected function slug() {
		return 'animated-headline';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return sanctoria_companion_is_white_label() ? __( 'Animated Headline', 'sanctoria-companion' ) : __( 'Sanctoria Animated Headline', 'sanctoria-companion' );
	}

	/**
	 * Keywords.
	 *
	 * @return string[]
	 */
	protected function widget_keywords() {
		return array( 'headline', 'heading', 'animated', 'rotating', 'typing', 'highlight', 'title' );
	}

	/**
	 * Styles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'sce-free-base', 'sce-headline' );
	}

	/**
	 * Scripts.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'sce-headline', 'sce-reveal' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'headline_section', array( 'label' => __( 'Headline', 'sanctoria-companion' ) ) );
		$this->add_control(
			'mode',
			array(
				'label'   => __( 'Style', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'rotate',
				'options' => array(
					'rotate'    => __( 'Rotating words', 'sanctoria-companion' ),
					'highlight' => __( 'Highlighted words', 'sanctoria-companion' ),
				),
			)
		);
		$this->add_control(
			'before',
			array(
				'label'   => __( 'Before text', 'sanctoria-companion' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'We build websites that are', 'sanctoria-companion' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'words',
			array(
				'label'       => __( 'Rotating words', 'sanctoria-companion' ),
				'type'        => Controls_Manager::TEXTAREA,
				'default'     => "fast\naccessible\nbeautiful",
				'description' => __( 'One per line.', 'sanctoria-companion' ),
				'condition'   => array( 'mode' => 'rotate' ),
			)
		);
		$this->add_control(
			'highlight',
			array(
				'label'     => __( 'Highlighted text', 'sanctoria-companion' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'remarkable', 'sanctoria-companion' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'mode' => 'highlight' ),
			)
		);
		$this->add_control(
			'after',
			array(
				'label'   => __( 'After text', 'sanctoria-companion' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'effect',
			array(
				'label'     => __( 'Animation', 'sanctoria-companion' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'slide',
				'options'   => array(
					'slide' => __( 'Slide up', 'sanctoria-companion' ),
					'fade'  => __( 'Fade', 'sanctoria-companion' ),
					'type'  => __( 'Typing', 'sanctoria-companion' ),
					'flip'  => __( 'Flip', 'sanctoria-companion' ),
				),
				'condition' => array( 'mode' => 'rotate' ),
			)
		);
		$this->add_control(
			'shape',
			array(
				'label'     => __( 'Shape', 'sanctoria-companion' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'underline',
				'options'   => array(
					'underline' => __( 'Underline', 'sanctoria-companion' ),
					'double'    => __( 'Double underline', 'sanctoria-companion' ),
					'curly'     => __( 'Wave', 'sanctoria-companion' ),
					'circle'    => __( 'Circle', 'sanctoria-companion' ),
					'strike'    => __( 'Strikethrough', 'sanctoria-companion' ),
					'cross'     => __( 'Cross out', 'sanctoria-companion' ),
				),
				'condition' => array( 'mode' => 'highlight' ),
			)
		);
		$this->add_control(
			'delay',
			array(
				'label'     => __( 'Time per word (ms)', 'sanctoria-companion' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1000,
				'max'       => 10000,
				'step'      => 100,
				'default'   => 2500,
				'condition' => array( 'mode' => 'rotate' ),
			)
		);
		$this->add_control(
			'loops',
			array(
				'label'       => __( 'Loops', 'sanctoria-companion' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'max'         => 10,
				'default'     => 3,
				'description' => __( 'The animation stops after this many cycles so it never distracts readers.', 'sanctoria-companion' ),
				'condition'   => array( 'mode' => 'rotate' ),
			)
		);
		$this->add_control(
			'tag',
			array(
				'label'   => __( 'HTML tag', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h2',
				'options' => self::tag_options(),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'sanctoria-companion' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::align_options(),
				'selectors' => array( '{{WRAPPER}} .sce-headline' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->add_text_style( 'headline', __( 'Headline', 'sanctoria-companion' ), '.sce-headline', array( 'spacing' => false ) );
		$this->start_controls_section(
			'accent_style',
			array(
				'label' => __( 'Animated words', 'sanctoria-companion' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'accent_color',
			array(
				'label'     => __( 'Text color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-headline__accent' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'accent_typography',
				'selector' => '{{WRAPPER}} .sce-headline__accent',
			)
		);
		$this->add_control(
			'shape_color',
			array(
				'label'     => __( 'Shape color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-headline__shape path' => 'stroke: {{VALUE}};' ),
				'condition' => array( 'mode' => 'highlight' ),
			)
		);
		$this->add_control(
			'shape_width',
			array(
				'label'     => __( 'Shape thickness', 'sanctoria-companion' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 2,
						'max' => 30,
					),
				),
				'selectors' => array( '{{WRAPPER}} .sce-headline__shape path' => 'stroke-width: {{SIZE}};' ),
				'condition' => array( 'mode' => 'highlight' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$tag    = self::safe_tag( $s['tag'] ?? 'h2', 'h2' );
		$mode   = 'highlight' === ( $s['mode'] ?? '' ) ? 'highlight' : 'rotate';
		$before = trim( (string) ( $s['before'] ?? '' ) );
		$after  = trim( (string) ( $s['after'] ?? '' ) );

		if ( 'rotate' === $mode ) {
			$words = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) ( $s['words'] ?? '' ) ) ), 'strlen' ) );
			if ( ! $words ) {
				$words = array( '' );
			}
			$effect = in_array( $s['effect'] ?? '', array( 'slide', 'fade', 'type', 'flip' ), true ) ? $s['effect'] : 'slide';
			/* translators: separator between alternative words read by screen readers. */
			$sr = trim( $before . ' ' . implode( _x( ', ', 'word list separator', 'sanctoria-companion' ), $words ) . ' ' . $after );
			printf(
				'<%1$s class="sce-headline sce-headline--rotate sce-headline--%2$s" data-sce-headline data-delay="%3$d" data-loops="%4$d">',
				tag_escape( $tag ),
				esc_attr( $effect ),
				absint( max( 1000, min( 10000, (int) ( $s['delay'] ?? 2500 ) ) ) ),
				absint( max( 1, min( 10, (int) ( $s['loops'] ?? 3 ) ) ) )
			);
			echo '<span class="screen-reader-text">' . esc_html( $sr ) . '</span><span class="sce-headline__visual" aria-hidden="true">';
			if ( '' !== $before ) {
				echo '<span class="sce-headline__plain">' . esc_html( $before ) . '</span> ';
			}
			echo '<span class="sce-headline__accent sce-headline__words">';
			foreach ( $words as $i => $word ) {
				printf( '<span class="sce-headline__word%1$s">%2$s</span>', 0 === $i ? ' is-active' : '', esc_html( $word ) );
			}
			echo '</span>';
			if ( '' !== $after ) {
				echo ' <span class="sce-headline__plain">' . esc_html( $after ) . '</span>';
			}
			echo '</span></' . tag_escape( $tag ) . '>';
			return;
		}

		$shape = array_key_exists( (string) ( $s['shape'] ?? '' ), self::SHAPES ) ? $s['shape'] : 'underline';
		$text  = trim( (string) ( $s['highlight'] ?? '' ) );
		printf( '<%1$s class="sce-headline sce-headline--highlight sce-headline--shape-%2$s" data-sce-reveal>', tag_escape( $tag ), esc_attr( $shape ) );
		if ( '' !== $before ) {
			echo '<span class="sce-headline__plain">' . esc_html( $before ) . '</span> ';
		}
		printf(
			'<span class="sce-headline__accent sce-headline__mark" data-sce-reveal-item>%1$s<svg class="sce-headline__shape" viewBox="0 0 500 150" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="%2$s" pathLength="1"/></svg></span>',
			esc_html( $text ),
			esc_attr( self::SHAPES[ $shape ] )
		);
		if ( '' !== $after ) {
			echo ' <span class="sce-headline__plain">' . esc_html( $after ) . '</span>';
		}
		echo '</' . tag_escape( $tag ) . '>';
	}
}
