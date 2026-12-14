<?php
/**
 * Base class for the free Sanctoria Elements widgets in the companion.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

/**
 * Shared helpers: category, icon, keywords, asset handles and common Style controls.
 */
abstract class Sanctoria_Companion_Widget_Base extends \Elementor\Widget_Base {

	/**
	 * Widget slug without prefix (posts-grid ...).
	 *
	 * @return string
	 */
	abstract protected function slug();

	/**
	 * Widget-specific search keywords.
	 *
	 * @return string[]
	 */
	abstract protected function widget_keywords();

	/**
	 * Element name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'sce-' . $this->slug();
	}

	/**
	 * Panel icon (editor.css draws it).
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'sce-icon sce-free sce-icon-' . $this->slug();
	}

	/**
	 * Category.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( SANCTORIA_COMPANION_ELEMENTS_CATEGORY );
	}

	/**
	 * Search keywords.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		$brand = sanctoria_companion_is_white_label() ? array() : array( 'sanctoria', 'sanctoria elements' );
		return array_merge( $brand, $this->widget_keywords() );
	}

	/**
	 * Styles this widget needs.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'sce-free-base' );
	}

	/**
	 * Help link shown in the panel ("Need help?").
	 *
	 * @return string
	 */
	public function get_help_url() {
		$default = sanctoria_companion_is_white_label() ? '' : 'https://sanctoria.com/docs/elements/' . $this->slug() . '/';
		/**
		 * Filter the help URL of a Sanctoria Elements widget.
		 *
		 * @param string $url  URL.
		 * @param string $slug Widget slug.
		 */
		return (string) apply_filters( 'sanctoria_companion_widget_help_url', $default, $this->slug() );
	}

	/**
	 * Same as get_help_url().
	 *
	 * @return string
	 */
	public function get_custom_help_url() {
		return $this->get_help_url();
	}

	/**
	 * Whether we are rendering for the Elementor editor (preview iframe or AJAX render).
	 *
	 * @return bool
	 */
	protected static function in_editor() {
		$plugin = \Elementor\Plugin::$instance;
		return ( isset( $plugin->editor ) && $plugin->editor->is_edit_mode() ) || ( isset( $plugin->preview ) && $plugin->preview->is_preview_mode() );
	}

	/**
	 * Typography + color (+ optional hover color and spacing) for a text part.
	 *
	 * @param string $id       Control id prefix.
	 * @param string $label    Section label.
	 * @param string $selector Selector inside {{WRAPPER}}.
	 * @param array  $opts     hover (bool), spacing (bool), section (bool), condition (array), align (bool).
	 */
	protected function add_text_style( $id, $label, $selector, $opts = array() ) {
		$opts = wp_parse_args(
			$opts,
			array(
				'hover'     => false,
				'spacing'   => true,
				'section'   => true,
				'condition' => array(),
				'align'     => false,
			)
		);
		$sel  = '{{WRAPPER}} ' . $selector;
		if ( $opts['section'] ) {
			$this->start_controls_section(
				$id . '_style',
				array(
					'label'     => $label,
					'tab'       => Controls_Manager::TAB_STYLE,
					'condition' => $opts['condition'],
				)
			);
		} else {
			$this->add_control(
				$id . '_heading',
				array(
					'label'     => $label,
					'type'      => Controls_Manager::HEADING,
					'separator' => 'before',
				)
			);
		}
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => $id . '_typography',
				'selector' => $sel,
			)
		);
		$this->add_control(
			$id . '_color',
			array(
				'label'     => __( 'Color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $sel => 'color: {{VALUE}};' ),
			)
		);
		if ( $opts['hover'] ) {
			$this->add_control(
				$id . '_hover_color',
				array(
					'label'     => __( 'Hover color', 'sanctoria-companion' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array(
						$sel . ':hover'         => 'color: {{VALUE}};',
						$sel . ':focus-visible' => 'color: {{VALUE}};',
					),
				)
			);
		}
		if ( $opts['align'] ) {
			$this->add_responsive_control(
				$id . '_align',
				array(
					'label'     => __( 'Alignment', 'sanctoria-companion' ),
					'type'      => Controls_Manager::CHOOSE,
					'options'   => self::align_options(),
					'selectors' => array( $sel => 'text-align: {{VALUE}};' ),
				)
			);
		}
		if ( $opts['spacing'] ) {
			$this->add_responsive_control(
				$id . '_spacing',
				array(
					'label'      => __( 'Bottom spacing', 'sanctoria-companion' ),
					'type'       => Controls_Manager::SLIDER,
					'size_units' => array( 'px', 'em', 'rem' ),
					'range'      => array(
						'px' => array(
							'min' => 0,
							'max' => 100,
						),
					),
					'selectors'  => array( $sel => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
				)
			);
		}
		if ( $opts['section'] ) {
			$this->end_controls_section();
		}
	}

	/**
	 * Box styling: background, border, radius, shadow, padding.
	 *
	 * @param string $id       Control id prefix.
	 * @param string $label    Section label (empty to add inside the current section).
	 * @param string $selector Selector inside {{WRAPPER}}.
	 * @param array  $opts     margin (bool), condition (array), hover (bool).
	 */
	protected function add_box_style( $id, $label, $selector, $opts = array() ) {
		$opts = wp_parse_args(
			$opts,
			array(
				'margin'    => false,
				'condition' => array(),
				'hover'     => false,
			)
		);
		$sel  = '{{WRAPPER}} ' . $selector;
		if ( $label ) {
			$this->start_controls_section(
				$id . '_style',
				array(
					'label'     => $label,
					'tab'       => Controls_Manager::TAB_STYLE,
					'condition' => $opts['condition'],
				)
			);
		}
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => $id . '_background',
				'types'    => array( 'classic', 'gradient' ),
				'exclude'  => array( 'image' ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- Elementor group control argument (hides the image background option), not a WP_Query parameter.
				'selector' => $sel,
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => $id . '_border',
				'selector' => $sel,
			)
		);
		$this->add_responsive_control(
			$id . '_radius',
			array(
				'label'      => __( 'Border radius', 'sanctoria-companion' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem' ),
				'selectors'  => array( $sel => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => $id . '_shadow',
				'selector' => $sel,
			)
		);
		if ( $opts['hover'] ) {
			$this->add_group_control(
				Group_Control_Box_Shadow::get_type(),
				array(
					'name'     => $id . '_hover_shadow',
					'label'    => __( 'Hover shadow', 'sanctoria-companion' ),
					'selector' => $sel . ':hover',
				)
			);
		}
		$this->add_responsive_control(
			$id . '_padding',
			array(
				'label'      => __( 'Padding', 'sanctoria-companion' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem' ),
				'selectors'  => array( $sel => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		if ( $opts['margin'] ) {
			$this->add_responsive_control(
				$id . '_margin',
				array(
					'label'      => __( 'Margin', 'sanctoria-companion' ),
					'type'       => Controls_Manager::DIMENSIONS,
					'size_units' => array( 'px', '%', 'em', 'rem' ),
					'selectors'  => array( $sel => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
				)
			);
		}
		if ( $label ) {
			$this->end_controls_section();
		}
	}

	/**
	 * Button Style section (typography, normal/hover colors, border, radius, padding).
	 *
	 * @param string $id        Control id prefix.
	 * @param string $selector  Selector inside {{WRAPPER}}.
	 * @param array  $condition Section condition.
	 * @param string $label     Section label.
	 */
	protected function add_button_style( $id, $selector, $condition = array(), $label = '' ) {
		$sel = '{{WRAPPER}} ' . $selector;
		$this->start_controls_section(
			$id . '_style',
			array(
				'label'     => $label ? $label : __( 'Button', 'sanctoria-companion' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => $condition,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => $id . '_typography',
				'selector' => $sel,
			)
		);
		$this->start_controls_tabs( $id . '_tabs' );
		foreach ( array(
			'normal' => __( 'Normal', 'sanctoria-companion' ),
			'hover'  => __( 'Hover', 'sanctoria-companion' ),
		) as $state => $state_label ) {
			$s = 'hover' === $state ? $sel . ':hover, ' . $sel . ':focus-visible' : $sel;
			$this->start_controls_tab( $id . '_tab_' . $state, array( 'label' => $state_label ) );
			$this->add_control(
				$id . '_' . $state . '_color',
				array(
					'label'     => __( 'Text color', 'sanctoria-companion' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $s => 'color: {{VALUE}};' ),
				)
			);
			$this->add_control(
				$id . '_' . $state . '_bg',
				array(
					'label'     => __( 'Background color', 'sanctoria-companion' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $s => 'background-color: {{VALUE}};' ),
				)
			);
			$this->add_control(
				$id . '_' . $state . '_border_color',
				array(
					'label'     => __( 'Border color', 'sanctoria-companion' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $s => 'border-color: {{VALUE}};' ),
				)
			);
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => $id . '_border',
				'selector'  => $sel,
				'separator' => 'before',
			)
		);
		$this->add_responsive_control(
			$id . '_radius',
			array(
				'label'      => __( 'Border radius', 'sanctoria-companion' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem' ),
				'selectors'  => array( $sel => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			$id . '_padding',
			array(
				'label'      => __( 'Padding', 'sanctoria-companion' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'selectors'  => array( $sel => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Left/center/right choices.
	 *
	 * @return array
	 */
	protected static function align_options() {
		return array(
			'left'   => array(
				'title' => __( 'Left', 'sanctoria-companion' ),
				'icon'  => 'eicon-text-align-left',
			),
			'center' => array(
				'title' => __( 'Center', 'sanctoria-companion' ),
				'icon'  => 'eicon-text-align-center',
			),
			'right'  => array(
				'title' => __( 'Right', 'sanctoria-companion' ),
				'icon'  => 'eicon-text-align-right',
			),
		);
	}

	/**
	 * Heading tag choices.
	 *
	 * @return array
	 */
	protected static function tag_options() {
		$tags = array();
		foreach ( array( 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div' ) as $tag ) {
			$tags[ $tag ] = strtoupper( $tag );
		}
		return $tags;
	}

	/**
	 * Validate a heading tag setting.
	 *
	 * @param string $tag     Tag.
	 * @param string $fallback Fallback.
	 * @return string
	 */
	protected static function safe_tag( $tag, $fallback = 'h3' ) {
		return array_key_exists( (string) $tag, self::tag_options() ) ? $tag : $fallback;
	}

	/**
	 * Render an Elementor icon setting (escaped by Elementor).
	 *
	 * @param array $icon  Icon setting.
	 * @param array $attrs Attributes.
	 */
	protected function print_icon( $icon, $attrs = array( 'aria-hidden' => 'true' ) ) {
		if ( ! empty( $icon['value'] ) ) {
			\Elementor\Icons_Manager::render_icon( $icon, $attrs );
		}
	}

	/**
	 * Unique DOM id for this widget instance.
	 *
	 * @param string $suffix Suffix.
	 * @return string
	 */
	protected function dom_id( $suffix = '' ) {
		return 'sce-' . $this->get_id() . ( $suffix ? '-' . $suffix : '' );
	}
}
