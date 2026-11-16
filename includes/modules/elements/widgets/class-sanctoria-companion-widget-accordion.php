<?php
/**
 * Accordion widget.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Native disclosure accordion (details/summary): works without JavaScript, optional one-open-at-a-time
 * and FAQPage schema.
 */
class Sanctoria_Companion_Widget_Accordion extends Sanctoria_Companion_Widget_Base {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	protected function slug() {
		return 'accordion';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return sanctoria_companion_is_white_label() ? __( 'Accordion', 'sanctoria-companion' ) : __( 'Sanctoria Accordion', 'sanctoria-companion' );
	}

	/**
	 * Keywords.
	 *
	 * @return string[]
	 */
	protected function widget_keywords() {
		return array( 'accordion', 'faq', 'toggle', 'collapse', 'questions', 'schema' );
	}

	/**
	 * Styles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'sce-free-base', 'sce-accordion' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'items_section', array( 'label' => __( 'Items', 'sanctoria-companion' ) ) );
		$r = new Repeater();
		$r->add_control(
			'title',
			array(
				'label'   => __( 'Title', 'sanctoria-companion' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'A question people ask', 'sanctoria-companion' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'content',
			array(
				'label'   => __( 'Answer', 'sanctoria-companion' ),
				'type'    => Controls_Manager::WYSIWYG,
				'default' => '<p>' . __( 'A clear, short answer.', 'sanctoria-companion' ) . '</p>',
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'open',
			array(
				'label' => __( 'Open on load', 'sanctoria-companion' ),
				'type'  => Controls_Manager::SWITCHER,
			)
		);
		$this->add_control(
			'items',
			array(
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => array(
					array(
						'title'   => __( 'How do I book?', 'sanctoria-companion' ),
						'content' => '<p>' . __( 'Use the form on our contact page or call us. We reply within one working day.', 'sanctoria-companion' ) . '</p>',
						'open'    => 'yes',
					),
					array(
						'title'   => __( 'Can I change my booking?', 'sanctoria-companion' ),
						'content' => '<p>' . __( 'Yes, free of charge up to 48 hours before.', 'sanctoria-companion' ) . '</p>',
					),
					array(
						'title'   => __( 'Do you offer group rates?', 'sanctoria-companion' ),
						'content' => '<p>' . __( 'Groups of six or more get 10% off.', 'sanctoria-companion' ) . '</p>',
					),
				),
			)
		);
		$this->add_control(
			'single',
			array(
				'label'   => __( 'One open at a time', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML tag', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array(
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'span' => __( 'None', 'sanctoria-companion' ),
				),
			)
		);
		$this->add_control(
			'icon',
			array(
				'label'   => __( 'Icon', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'plus',
				'options' => array(
					'plus'    => __( 'Plus / minus', 'sanctoria-companion' ),
					'chevron' => __( 'Chevron', 'sanctoria-companion' ),
					'none'    => __( 'None', 'sanctoria-companion' ),
				),
			)
		);
		$this->add_control(
			'icon_position',
			array(
				'label'     => __( 'Icon position', 'sanctoria-companion' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'end',
				'options'   => array(
					'start' => __( 'Start', 'sanctoria-companion' ),
					'end'   => __( 'End', 'sanctoria-companion' ),
				),
				'condition' => array( 'icon!' => 'none' ),
			)
		);
		$this->add_control(
			'faq_schema',
			array(
				'label'       => __( 'Add FAQ schema', 'sanctoria-companion' ),
				'type'        => Controls_Manager::SWITCHER,
				'description' => __( 'Adds FAQPage structured data for search engines. Use it only for real questions and answers.', 'sanctoria-companion' ),
			)
		);
		$this->end_controls_section();

		$this->add_box_style( 'item', __( 'Item', 'sanctoria-companion' ), '.sce-accordion__item', array( 'margin' => true ) );
		$this->add_text_style( 'title', __( 'Title', 'sanctoria-companion' ), '.sce-accordion__title', array( 'spacing' => false ) );
		$this->add_text_style( 'answer', __( 'Answer', 'sanctoria-companion' ), '.sce-accordion__content', array( 'spacing' => false ) );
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
		$tag    = in_array( $s['title_tag'] ?? '', array( 'h2', 'h3', 'h4', 'h5', 'h6', 'span' ), true ) ? $s['title_tag'] : 'h3';
		$icon   = in_array( $s['icon'] ?? '', array( 'plus', 'chevron', 'none' ), true ) ? $s['icon'] : 'plus';
		$pos    = 'start' === ( $s['icon_position'] ?? '' ) ? 'start' : 'end';
		$group  = 'yes' === ( $s['single'] ?? '' ) ? $this->dom_id( 'group' ) : '';
		$opened = false;
		echo '<div class="sce-accordion sce-accordion--icon-' . esc_attr( $icon ) . ' sce-accordion--icon-' . esc_attr( $pos ) . '">';
		foreach ( $items as $item ) {
			$open = 'yes' === ( $item['open'] ?? '' ) && ! ( $group && $opened );
			if ( $open ) {
				$opened = true;
			}
			printf(
				'<details class="sce-accordion__item elementor-repeater-item-%1$s"%2$s%3$s>',
				esc_attr( sanitize_html_class( $item['_id'] ?? '' ) ),
				$group ? ' name="' . esc_attr( $group ) . '"' : '',
				$open ? ' open' : ''
			);
			printf(
				'<summary class="sce-accordion__summary"><%1$s class="sce-accordion__title">%2$s</%1$s>%3$s</summary>',
				tag_escape( $tag ),
				esc_html( (string) ( $item['title'] ?? '' ) ),
				'none' === $icon ? '' : '<span class="sce-accordion__icon" aria-hidden="true"></span>'
			);
			echo '<div class="sce-accordion__content">' . wp_kses_post( $this->parse_text_editor( (string) ( $item['content'] ?? '' ) ) ) . '</div>';
			echo '</details>';
		}
		echo '</div>';

		$seo = function_exists( 'sanctoria_companion_seo_plugin_active' ) && sanctoria_companion_seo_plugin_active();
		if ( 'yes' === ( $s['faq_schema'] ?? '' ) && ! $seo && ! self::in_editor() ) {
			$faq = array();
			foreach ( $items as $item ) {
				$q = trim( wp_strip_all_tags( (string) ( $item['title'] ?? '' ) ) );
				$a = trim(
					wp_kses(
						(string) ( $item['content'] ?? '' ),
						array(
							'a'      => array( 'href' => true ),
							'br'     => array(),
							'p'      => array(),
							'strong' => array(),
							'em'     => array(),
							'ul'     => array(),
							'ol'     => array(),
							'li'     => array(),
						)
					)
				);
				if ( '' !== $q && '' !== $a ) {
					$faq[] = array(
						'@type'          => 'Question',
						'name'           => $q,
						'acceptedAnswer' => array(
							'@type' => 'Answer',
							'text'  => $a,
						),
					);
				}
			}
			if ( $faq ) {
				echo '<script type="application/ld+json">' . wp_json_encode(
					array(
						'@context'   => 'https://schema.org',
						'@type'      => 'FAQPage',
						'mainEntity' => $faq,
					),
					JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
				) . '</script>';
			}
		}
	}
}
