<?php
/**
 * Tabs widget.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

/**
 * Accessible tabs (WAI-ARIA tabs pattern): arrow keys, Home/End, links to a tab with #id.
 */
class Sanctoria_Companion_Widget_Tabs extends Sanctoria_Companion_Widget_Base {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	protected function slug() {
		return 'tabs';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return sanctoria_companion_is_white_label() ? __( 'Tabs', 'sanctoria-companion' ) : __( 'Sanctoria Tabs', 'sanctoria-companion' );
	}

	/**
	 * Keywords.
	 *
	 * @return string[]
	 */
	protected function widget_keywords() {
		return array( 'tabs', 'tab', 'panels', 'switcher', 'toggle' );
	}

	/**
	 * Styles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'sce-free-base', 'sce-tabs' );
	}

	/**
	 * Scripts.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'sce-tabs' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'tabs_section', array( 'label' => __( 'Tabs', 'sanctoria-companion' ) ) );
		$r = new Repeater();
		$r->add_control(
			'title',
			array(
				'label'   => __( 'Title', 'sanctoria-companion' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Tab title', 'sanctoria-companion' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'icon',
			array(
				'label' => __( 'Icon', 'sanctoria-companion' ),
				'type'  => Controls_Manager::ICONS,
			)
		);
		$r->add_control(
			'content',
			array(
				'label'   => __( 'Content', 'sanctoria-companion' ),
				'type'    => Controls_Manager::WYSIWYG,
				'default' => '<p>' . __( 'Tab content. Add text, links and images here.', 'sanctoria-companion' ) . '</p>',
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'anchor',
			array(
				'label'       => __( 'Link name', 'sanctoria-companion' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Optional. Open this tab with a link to #name.', 'sanctoria-companion' ),
			)
		);
		$this->add_control(
			'tabs',
			array(
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => array(
					array(
						'title'   => __( 'Overview', 'sanctoria-companion' ),
						'content' => '<p>' . __( 'A short introduction to what we do and who it is for.', 'sanctoria-companion' ) . '</p>',
					),
					array(
						'title'   => __( 'Details', 'sanctoria-companion' ),
						'content' => '<p>' . __( 'The specifics: what is included, how long it takes and what you need to bring.', 'sanctoria-companion' ) . '</p>',
					),
					array(
						'title'   => __( 'Pricing', 'sanctoria-companion' ),
						'content' => '<p>' . __( 'Clear prices with no surprises. Ask us about discounts for groups.', 'sanctoria-companion' ) . '</p>',
					),
				),
			)
		);
		$this->add_control(
			'orientation',
			array(
				'label'   => __( 'Layout', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'horizontal',
				'options' => array(
					'horizontal' => __( 'Tabs on top', 'sanctoria-companion' ),
					'vertical'   => __( 'Tabs at the side', 'sanctoria-companion' ),
				),
			)
		);
		$this->add_control(
			'justify',
			array(
				'label'     => __( 'Tab alignment', 'sanctoria-companion' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'start',
				'options'   => array(
					'start'   => __( 'Start', 'sanctoria-companion' ),
					'center'  => __( 'Center', 'sanctoria-companion' ),
					'stretch' => __( 'Full width', 'sanctoria-companion' ),
				),
				'condition' => array( 'orientation' => 'horizontal' ),
			)
		);
		$this->add_control(
			'style',
			array(
				'label'   => __( 'Style', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'underline',
				'options' => array(
					'underline' => __( 'Underline', 'sanctoria-companion' ),
					'pills'     => __( 'Pills', 'sanctoria-companion' ),
					'boxed'     => __( 'Boxed', 'sanctoria-companion' ),
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'tab_style',
			array(
				'label' => __( 'Tabs', 'sanctoria-companion' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'tab_typography',
				'selector' => '{{WRAPPER}} .sce-tabs__tab',
			)
		);
		$this->add_control(
			'tab_color',
			array(
				'label'     => __( 'Text color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-tabs__tab' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'tab_active_color',
			array(
				'label'     => __( 'Active text color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-tabs__tab[aria-selected="true"]' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'tab_accent',
			array(
				'label'     => __( 'Active accent color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-tabs' => '--sce-tab-accent: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
		$this->add_box_style( 'panel', __( 'Panel', 'sanctoria-companion' ), '.sce-tabs__panel' );
		$this->add_text_style( 'content', __( 'Content text', 'sanctoria-companion' ), '.sce-tabs__panel', array( 'spacing' => false ) );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$tabs = isset( $s['tabs'] ) && is_array( $s['tabs'] ) ? array_values( $s['tabs'] ) : array();
		if ( ! $tabs ) {
			return;
		}
		$vertical = 'vertical' === ( $s['orientation'] ?? '' );
		$justify  = in_array( $s['justify'] ?? '', array( 'start', 'center', 'stretch' ), true ) ? $s['justify'] : 'start';
		$style    = in_array( $s['style'] ?? '', array( 'underline', 'pills', 'boxed' ), true ) ? $s['style'] : 'underline';
		$classes  = 'sce-tabs sce-tabs--' . ( $vertical ? 'vertical' : 'horizontal' ) . ' sce-tabs--' . $style . ' sce-tabs--justify-' . $justify;
		echo '<div class="' . esc_attr( $classes ) . '" data-sce-tabs>';
		printf( '<div class="sce-tabs__list" role="tablist"%s>', $vertical ? ' aria-orientation="vertical"' : '' );
		foreach ( $tabs as $i => $tab ) {
			$id = $this->dom_id( 'tab-' . $i );
			printf(
				'<button type="button" class="sce-tabs__tab" role="tab" id="%1$s" aria-controls="%2$s" aria-selected="%3$s" tabindex="%4$s">',
				esc_attr( $id ),
				esc_attr( $this->dom_id( 'panel-' . $i ) ),
				0 === $i ? 'true' : 'false',
				0 === $i ? '0' : '-1'
			);
			$this->print_icon( $tab['icon'] ?? array() );
			echo '<span>' . esc_html( (string) ( $tab['title'] ?? '' ) ) . '</span></button>';
		}
		echo '</div>';
		foreach ( $tabs as $i => $tab ) {
			$anchor = sanitize_title( (string) ( $tab['anchor'] ?? '' ) );
			printf(
				'<div class="sce-tabs__panel elementor-repeater-item-%1$s" role="tabpanel" id="%2$s" aria-labelledby="%3$s" tabindex="0"%4$s%5$s>',
				esc_attr( sanitize_html_class( $tab['_id'] ?? '' ) ),
				esc_attr( $this->dom_id( 'panel-' . $i ) ),
				esc_attr( $this->dom_id( 'tab-' . $i ) ),
				$anchor ? ' data-anchor="' . esc_attr( $anchor ) . '"' : '',
				0 === $i ? '' : ' hidden'
			);
			echo wp_kses_post( $this->parse_text_editor( (string) ( $tab['content'] ?? '' ) ) );
			echo '</div>';
		}
		echo '</div>';
	}
}
