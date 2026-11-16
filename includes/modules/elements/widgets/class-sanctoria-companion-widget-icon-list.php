<?php
/**
 * Icon List widget.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * A list of short lines, each with an icon and an optional link.
 */
class Sanctoria_Companion_Widget_Icon_List extends Sanctoria_Companion_Widget_Base {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	protected function slug() {
		return 'icon-list';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return sanctoria_companion_is_white_label() ? __( 'Icon List', 'sanctoria-companion' ) : __( 'Sanctoria Icon List', 'sanctoria-companion' );
	}

	/**
	 * Keywords.
	 *
	 * @return string[]
	 */
	protected function widget_keywords() {
		return array( 'icon', 'list', 'features', 'checklist', 'bullets', 'benefits' );
	}

	/**
	 * Styles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'sce-free-base', 'sce-icon-list' );
	}

	/**
	 * Default icon (Sanctoria Line check).
	 *
	 * @return array
	 */
	public static function default_icon() {
		return array(
			'value'   => 'sci sci-check',
			'library' => 'sanctoria-line',
		);
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'list_section', array( 'label' => __( 'List', 'sanctoria-companion' ) ) );
		$r = new Repeater();
		$r->add_control(
			'text',
			array(
				'label'       => __( 'Text', 'sanctoria-companion' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'List item', 'sanctoria-companion' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'icon',
			array(
				'label'   => __( 'Icon', 'sanctoria-companion' ),
				'type'    => Controls_Manager::ICONS,
				'default' => self::default_icon(),
			)
		);
		$r->add_control(
			'link',
			array(
				'label'   => __( 'Link', 'sanctoria-companion' ),
				'type'    => Controls_Manager::URL,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'item_color',
			array(
				'label'     => __( 'Icon color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--sce-il-icon: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'items',
			array(
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ text }}}',
				'default'     => array(
					array( 'text' => __( 'Free shipping on orders over $50', 'sanctoria-companion' ) ),
					array( 'text' => __( 'Blessed and packed by hand', 'sanctoria-companion' ) ),
					array( 'text' => __( '30-day returns, no questions asked', 'sanctoria-companion' ) ),
				),
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'sanctoria-companion' ),
				'type'    => Controls_Manager::CHOOSE,
				'default' => 'list',
				'options' => array(
					'list'   => array(
						'title' => __( 'List', 'sanctoria-companion' ),
						'icon'  => 'eicon-editor-list-ul',
					),
					'inline' => array(
						'title' => __( 'Inline', 'sanctoria-companion' ),
						'icon'  => 'eicon-ellipsis-h',
					),
				),
				'toggle'  => false,
			)
		);
		$this->add_control(
			'divider',
			array(
				'label'   => __( 'Divider', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => '',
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
				'selectors'            => array( '{{WRAPPER}} .sce-icon-list' => '--sce-il-justify: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'list_style',
			array(
				'label' => __( 'List', 'sanctoria-companion' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'space',
			array(
				'label'      => __( 'Space between', 'sanctoria-companion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 60,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .sce-icon-list' => '--sce-il-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'divider_color',
			array(
				'label'     => __( 'Divider color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-icon-list' => '--sce-il-line: {{VALUE}};' ),
				'condition' => array( 'divider' => 'yes' ),
			)
		);
		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .sce-icon-list' => '--sce-il-icon: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Icon size', 'sanctoria-companion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 8,
						'max' => 64,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .sce-icon-list' => '--sce-il-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'icon_bg',
			array(
				'label'     => __( 'Icon background', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-icon-list__icon' => 'background-color: {{VALUE}}; padding: .4em; border-radius: 50%;' ),
			)
		);
		$this->end_controls_section();
		$this->add_text_style(
			'text',
			__( 'Text', 'sanctoria-companion' ),
			'.sce-icon-list__text',
			array(
				'hover'   => true,
				'spacing' => false,
			)
		);
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = isset( $s['items'] ) && is_array( $s['items'] ) ? $s['items'] : array();
		if ( ! $items ) {
			return;
		}
		$classes = array( 'sce-icon-list', 'sce-icon-list--' . ( 'inline' === ( $s['layout'] ?? '' ) ? 'inline' : 'list' ) );
		if ( 'yes' === ( $s['divider'] ?? '' ) ) {
			$classes[] = 'has-divider';
		}
		echo '<ul class="' . esc_attr( implode( ' ', $classes ) ) . '" role="list">';
		foreach ( $items as $i => $item ) {
			printf( '<li class="sce-icon-list__item elementor-repeater-item-%s">', esc_attr( sanitize_html_class( $item['_id'] ?? '' ) ) );
			$has_link = ! empty( $item['link']['url'] );
			if ( $has_link ) {
				$key = 'il_link_' . $i;
				$this->add_link_attributes( $key, $item['link'] );
				$this->add_render_attribute( $key, 'class', 'sce-icon-list__link' );
				echo '<a ' . $this->get_render_attribute_string( $key ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes render attributes.
			}
			if ( ! empty( $item['icon']['value'] ) ) {
				echo '<span class="sce-icon-list__icon" aria-hidden="true">';
				$this->print_icon( $item['icon'] );
				echo '</span>';
			}
			echo '<span class="sce-icon-list__text">' . esc_html( (string) ( $item['text'] ?? '' ) ) . '</span>';
			if ( $has_link ) {
				echo '</a>';
			}
			echo '</li>';
		}
		echo '</ul>';
	}
}
