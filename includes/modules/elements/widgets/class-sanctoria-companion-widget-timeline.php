<?php
/**
 * Timeline widget.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Vertical timeline (ordered list) with alternating or single-side layout and an optional
 * scroll reveal.
 */
class Sanctoria_Companion_Widget_Timeline extends Sanctoria_Companion_Widget_Base {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	protected function slug() {
		return 'timeline';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return sanctoria_companion_is_white_label() ? __( 'Timeline', 'sanctoria-companion' ) : __( 'Sanctoria Timeline', 'sanctoria-companion' );
	}

	/**
	 * Keywords.
	 *
	 * @return string[]
	 */
	protected function widget_keywords() {
		return array( 'timeline', 'history', 'milestones', 'steps', 'process', 'events', 'story' );
	}

	/**
	 * Styles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'sce-free-base', 'sce-timeline' );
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
		$this->start_controls_section( 'items_section', array( 'label' => __( 'Milestones', 'sanctoria-companion' ) ) );
		$r = new Repeater();
		$r->add_control(
			'date',
			array(
				'label'   => __( 'Date or step', 'sanctoria-companion' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Year', 'sanctoria-companion' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'title',
			array(
				'label'   => __( 'Title', 'sanctoria-companion' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Milestone title', 'sanctoria-companion' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'text',
			array(
				'label'   => __( 'Description', 'sanctoria-companion' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => __( 'Describe this milestone.', 'sanctoria-companion' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'icon',
			array(
				'label' => __( 'Marker icon', 'sanctoria-companion' ),
				'type'  => Controls_Manager::ICONS,
			)
		);
		$r->add_control(
			'image',
			array(
				'label' => __( 'Image', 'sanctoria-companion' ),
				'type'  => Controls_Manager::MEDIA,
			)
		);
		$this->add_control(
			'items',
			array(
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ date }}} · {{{ title }}}',
				'default'     => array(
					array(
						'date'  => __( 'Year', 'sanctoria-companion' ),
						'title' => __( 'Milestone title', 'sanctoria-companion' ),
						'text'  => __( 'Describe this milestone.', 'sanctoria-companion' ),
					),
					array(
						'date'  => __( 'Year', 'sanctoria-companion' ),
						'title' => __( 'Milestone title', 'sanctoria-companion' ),
						'text'  => __( 'Describe this milestone.', 'sanctoria-companion' ),
					),
					array(
						'date'  => __( 'Year', 'sanctoria-companion' ),
						'title' => __( 'Milestone title', 'sanctoria-companion' ),
						'text'  => __( 'Describe this milestone.', 'sanctoria-companion' ),
					),
				),
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'alternate',
				'options' => array(
					'alternate' => __( 'Alternating', 'sanctoria-companion' ),
					'start'     => __( 'Line at start', 'sanctoria-companion' ),
				),
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML tag', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => self::tag_options(),
			)
		);
		$this->add_control(
			'animate',
			array(
				'label'   => __( 'Reveal on scroll', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'line_style',
			array(
				'label' => __( 'Line and markers', 'sanctoria-companion' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'line_color',
			array(
				'label'     => __( 'Line color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-timeline' => '--sce-tl-line: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'marker_color',
			array(
				'label'     => __( 'Marker color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-timeline' => '--sce-tl-marker: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
		$this->add_box_style( 'card', __( 'Card', 'sanctoria-companion' ), '.sce-timeline__card' );
		$this->add_text_style( 'date', __( 'Date', 'sanctoria-companion' ), '.sce-timeline__date' );
		$this->add_text_style( 'title', __( 'Title', 'sanctoria-companion' ), '.sce-timeline__title' );
		$this->add_text_style( 'text', __( 'Description', 'sanctoria-companion' ), '.sce-timeline__text', array( 'spacing' => false ) );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = isset( $s['items'] ) && is_array( $s['items'] ) ? array_values( $s['items'] ) : array();
		if ( ! $items ) {
			return;
		}
		$layout = 'start' === ( $s['layout'] ?? '' ) ? 'start' : 'alternate';
		$tag    = self::safe_tag( $s['title_tag'] ?? 'h3' );
		$anim   = 'yes' === ( $s['animate'] ?? '' );
		printf( '<ol class="sce-timeline sce-timeline--%1$s"%2$s>', esc_attr( $layout ), $anim ? ' data-sce-reveal' : '' );
		foreach ( $items as $item ) {
			printf(
				'<li class="sce-timeline__item elementor-repeater-item-%1$s"%2$s>',
				esc_attr( sanitize_html_class( $item['_id'] ?? '' ) ),
				$anim ? ' data-sce-reveal-item' : ''
			);
			echo '<span class="sce-timeline__marker" aria-hidden="true">';
			if ( ! empty( $item['icon']['value'] ) ) {
				$this->print_icon( $item['icon'] );
			}
			echo '</span><div class="sce-timeline__card">';
			if ( ! empty( $item['image']['id'] ) ) {
				echo wp_get_attachment_image( (int) $item['image']['id'], 'medium_large', false, array( 'class' => 'sce-timeline__image' ) );
			} elseif ( ! empty( $item['image']['url'] ) ) {
				printf( '<img class="sce-timeline__image" src="%s" alt="" loading="lazy">', esc_url( $item['image']['url'] ) );
			}
			if ( '' !== (string) ( $item['date'] ?? '' ) ) {
				echo '<p class="sce-timeline__date">' . esc_html( $item['date'] ) . '</p>';
			}
			if ( '' !== (string) ( $item['title'] ?? '' ) ) {
				printf( '<%1$s class="sce-timeline__title">%2$s</%1$s>', tag_escape( $tag ), esc_html( $item['title'] ) );
			}
			if ( '' !== (string) ( $item['text'] ?? '' ) ) {
				echo '<p class="sce-timeline__text">' . nl2br( esc_html( $item['text'] ) ) . '</p>';
			}
			echo '</div></li>';
		}
		echo '</ol>';
	}
}
