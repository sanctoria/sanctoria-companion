<?php
/**
 * Counter widget.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Numbers that count up when scrolled into view (static for reduced motion).
 */
class Sanctoria_Companion_Widget_Counter extends Sanctoria_Companion_Widget_Base {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	protected function slug() {
		return 'counter';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return sanctoria_companion_is_white_label() ? __( 'Counter', 'sanctoria-companion' ) : __( 'Sanctoria Counter', 'sanctoria-companion' );
	}

	/**
	 * Keywords.
	 *
	 * @return string[]
	 */
	protected function widget_keywords() {
		return array( 'counter', 'number', 'stats', 'count up', 'facts', 'figures', 'impact' );
	}

	/**
	 * Styles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'sce-free-base', 'sce-counter' );
	}

	/**
	 * Scripts.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'sce-counter' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'counter_section', array( 'label' => __( 'Counters', 'sanctoria-companion' ) ) );
		$r = new Repeater();
		$r->add_control(
			'number',
			array(
				'label'   => __( 'Number', 'sanctoria-companion' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 100,
			)
		);
		$r->add_control(
			'prefix',
			array(
				'label' => __( 'Before the number', 'sanctoria-companion' ),
				'type'  => Controls_Manager::TEXT,
			)
		);
		$r->add_control(
			'suffix',
			array(
				'label' => __( 'After the number', 'sanctoria-companion' ),
				'type'  => Controls_Manager::TEXT,
			)
		);
		$r->add_control(
			'label',
			array(
				'label'       => __( 'Label', 'sanctoria-companion' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Families served', 'sanctoria-companion' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'icon',
			array(
				'label' => __( 'Icon', 'sanctoria-companion' ),
				'type'  => Controls_Manager::ICONS,
			)
		);
		$this->add_control(
			'counters',
			array(
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ prefix }}}{{{ number }}}{{{ suffix }}} {{{ label }}}',
				'default'     => array(
					array(
						'number' => 1200,
						'suffix' => '+',
						'label'  => __( 'Families served', 'sanctoria-companion' ),
					),
					array(
						'number' => 85,
						'label'  => __( 'Volunteers', 'sanctoria-companion' ),
					),
					array(
						'number' => 4.9,
						'label'  => __( 'Average rating', 'sanctoria-companion' ),
					),
				),
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns', 'sanctoria-companion' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 6,
				'default'        => 3,
				'tablet_default' => 3,
				'mobile_default' => 1,
				'selectors'      => array( '{{WRAPPER}} .sce-counter' => '--sce-columns: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'separator',
			array(
				'label'   => __( 'Thousands separator', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'animate',
			array(
				'label'       => __( 'Count up when scrolled into view', 'sanctoria-companion' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => __( 'Visitors who prefer reduced motion see the final numbers right away.', 'sanctoria-companion' ),
			)
		);
		$this->add_control(
			'duration',
			array(
				'label'     => __( 'Duration (ms)', 'sanctoria-companion' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 300,
				'max'       => 10000,
				'step'      => 100,
				'default'   => 2000,
				'condition' => array( 'animate' => 'yes' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'sanctoria-companion' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::align_options(),
				'default'   => 'center',
				'selectors' => array( '{{WRAPPER}} .sce-counter__item' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
		$this->add_box_style( 'item', __( 'Item', 'sanctoria-companion' ), '.sce-counter__item' );
		$this->add_text_style( 'number', __( 'Number', 'sanctoria-companion' ), '.sce-counter__value' );
		$this->add_text_style( 'label', __( 'Label', 'sanctoria-companion' ), '.sce-counter__label', array( 'spacing' => false ) );
		$this->start_controls_section(
			'icon_style',
			array(
				'label' => __( 'Icon', 'sanctoria-companion' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-counter__icon' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Size', 'sanctoria-companion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .sce-counter__icon' => 'font-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Format a number for display.
	 *
	 * @param float $value    Number.
	 * @param int   $decimals Decimals.
	 * @param bool  $group    Thousands separator.
	 * @return string
	 */
	public static function format( $value, $decimals, $group ) {
		$out = number_format_i18n( $value, $decimals );
		if ( ! $group ) {
			global $wp_locale;
			$sep = isset( $wp_locale->number_format['thousands_sep'] ) ? $wp_locale->number_format['thousands_sep'] : ',';
			$out = str_replace( $sep, '', $out );
		}
		return $out;
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s        = $this->get_settings_for_display();
		$counters = isset( $s['counters'] ) && is_array( $s['counters'] ) ? $s['counters'] : array();
		if ( ! $counters ) {
			return;
		}
		$group    = 'yes' === ( $s['separator'] ?? '' );
		$animate  = 'yes' === ( $s['animate'] ?? '' );
		$duration = max( 300, min( 10000, absint( $s['duration'] ?? 2000 ) ) );
		printf( '<ul class="sce-counter" role="list"%s>', $animate ? ' data-sce-counter="' . esc_attr( (string) $duration ) . '"' : '' );
		foreach ( $counters as $c ) {
			$raw      = (string) ( $c['number'] ?? '0' );
			$value    = (float) $raw;
			$decimals = false !== strpos( $raw, '.' ) ? min( 3, strlen( substr( strrchr( $raw, '.' ), 1 ) ) ) : 0;
			$display  = self::format( $value, $decimals, $group );
			$prefix   = (string) ( $c['prefix'] ?? '' );
			$suffix   = (string) ( $c['suffix'] ?? '' );
			$label    = (string) ( $c['label'] ?? '' );
			printf( '<li class="sce-counter__item elementor-repeater-item-%s">', esc_attr( sanitize_html_class( $c['_id'] ?? '' ) ) );
			if ( ! empty( $c['icon']['value'] ) ) {
				echo '<span class="sce-counter__icon" aria-hidden="true">';
				$this->print_icon( $c['icon'] );
				echo '</span>';
			}
			printf(
				'<span class="sce-counter__value"><span class="screen-reader-text">%1$s</span><span aria-hidden="true">%2$s<span class="sce-counter__number" data-to="%3$s" data-decimals="%4$d" data-group="%5$d">%6$s</span>%7$s</span></span>',
				esc_html( $prefix . $display . $suffix ),
				esc_html( $prefix ),
				esc_attr( (string) $value ),
				(int) $decimals,
				$group ? 1 : 0,
				esc_html( $display ),
				esc_html( $suffix )
			);
			if ( '' !== $label ) {
				echo '<span class="sce-counter__label">' . esc_html( $label ) . '</span>';
			}
			echo '</li>';
		}
		echo '</ul>';
	}
}
