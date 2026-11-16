<?php
/**
 * Progress Bar widget.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * One or more labelled bars or rings that fill when scrolled into view.
 */
class Sanctoria_Companion_Widget_Progress_Bar extends Sanctoria_Companion_Widget_Base {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	protected function slug() {
		return 'progress-bar';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return sanctoria_companion_is_white_label() ? __( 'Progress Bars', 'sanctoria-companion' ) : __( 'Sanctoria Progress Bars', 'sanctoria-companion' );
	}

	/**
	 * Keywords.
	 *
	 * @return string[]
	 */
	protected function widget_keywords() {
		return array( 'progress', 'bar', 'skills', 'percent', 'circle', 'ring', 'meter', 'goal' );
	}

	/**
	 * Styles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'sce-free-base', 'sce-progress' );
	}

	/**
	 * Scripts.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'sce-reveal' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'bars_section', array( 'label' => __( 'Bars', 'sanctoria-companion' ) ) );
		$r = new Repeater();
		$r->add_control(
			'label',
			array(
				'label'   => __( 'Label', 'sanctoria-companion' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Design', 'sanctoria-companion' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'value',
			array(
				'label'   => __( 'Percent', 'sanctoria-companion' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 100,
				'default' => 80,
			)
		);
		$r->add_control(
			'color',
			array(
				'label'     => __( 'Color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--sce-bar: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'bars',
			array(
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ label }}} ({{{ value }}}%)',
				'default'     => array(
					array(
						'label' => __( 'Design', 'sanctoria-companion' ),
						'value' => 90,
					),
					array(
						'label' => __( 'Development', 'sanctoria-companion' ),
						'value' => 80,
					),
					array(
						'label' => __( 'Support', 'sanctoria-companion' ),
						'value' => 95,
					),
				),
			)
		);
		$this->add_control(
			'type',
			array(
				'label'   => __( 'Type', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'line',
				'options' => array(
					'line'   => __( 'Bar', 'sanctoria-companion' ),
					'circle' => __( 'Ring', 'sanctoria-companion' ),
				),
			)
		);
		$this->add_control(
			'show_value',
			array(
				'label'   => __( 'Show percent', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'animate',
			array(
				'label'       => __( 'Fill when scrolled into view', 'sanctoria-companion' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => __( 'Visitors who prefer reduced motion see the bars already filled.', 'sanctoria-companion' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'bar_style',
			array(
				'label' => __( 'Bars', 'sanctoria-companion' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'bar_color',
			array(
				'label'     => __( 'Fill color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-progress' => '--sce-bar: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'track_color',
			array(
				'label'     => __( 'Track color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-progress' => '--sce-track: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'thickness',
			array(
				'label'      => __( 'Thickness', 'sanctoria-companion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 2,
						'max' => 40,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .sce-progress' => '--sce-thick: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'ring_size',
			array(
				'label'      => __( 'Ring size', 'sanctoria-companion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 60,
						'max' => 300,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .sce-progress' => '--sce-ring: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'type' => 'circle' ),
			)
		);
		$this->end_controls_section();
		$this->add_text_style( 'label', __( 'Label', 'sanctoria-companion' ), '.sce-progress__label', array( 'spacing' => false ) );
		$this->add_text_style( 'value', __( 'Percent', 'sanctoria-companion' ), '.sce-progress__value', array( 'spacing' => false ) );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$bars = isset( $s['bars'] ) && is_array( $s['bars'] ) ? array_values( $s['bars'] ) : array();
		if ( ! $bars ) {
			return;
		}
		$type = 'circle' === ( $s['type'] ?? '' ) ? 'circle' : 'line';
		$anim = 'yes' === ( $s['animate'] ?? '' );
		printf( '<ul class="sce-progress sce-progress--%1$s"%2$s>', esc_attr( $type ), $anim ? ' data-sce-reveal' : '' );
		foreach ( $bars as $i => $bar ) {
			$value = max( 0, min( 100, (float) ( $bar['value'] ?? 0 ) ) );
			$label = (string) ( $bar['label'] ?? '' );
			$lid   = $this->dom_id( 'label-' . $i );
			printf(
				'<li class="sce-progress__item elementor-repeater-item-%1$s" style="--sce-value:%2$s"%3$s>',
				esc_attr( sanitize_html_class( $bar['_id'] ?? '' ) ),
				esc_attr( (string) $value ),
				$anim ? ' data-sce-reveal-item' : ''
			);
			$pct = 'yes' === ( $s['show_value'] ?? '' ) ? '<span class="sce-progress__value" aria-hidden="true">' . esc_html( number_format_i18n( $value ) ) . '%</span>' : '';
			if ( 'circle' === $type ) {
				printf(
					'<div class="sce-progress__ring" role="progressbar" aria-labelledby="%1$s" aria-valuemin="0" aria-valuemax="100" aria-valuenow="%2$s"><svg viewBox="0 0 120 120" aria-hidden="true" focusable="false"><circle class="sce-progress__track" cx="60" cy="60" r="52" pathLength="100"/><circle class="sce-progress__fill" cx="60" cy="60" r="52" pathLength="100"/></svg>%3$s</div><span class="sce-progress__label" id="%1$s">%4$s</span>',
					esc_attr( $lid ),
					esc_attr( (string) $value ),
					$pct, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
					esc_html( $label )
				);
			} else {
				printf(
					'<div class="sce-progress__head"><span class="sce-progress__label" id="%1$s">%2$s</span>%3$s</div><div class="sce-progress__bar" role="progressbar" aria-labelledby="%1$s" aria-valuemin="0" aria-valuemax="100" aria-valuenow="%4$s"><span class="sce-progress__fill"></span></div>',
					esc_attr( $lid ),
					esc_html( $label ),
					$pct, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
					esc_attr( (string) $value )
				);
			}
			echo '</li>';
		}
		echo '</ul>';
	}
}
