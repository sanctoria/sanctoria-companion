<?php
/**
 * Call to Action widget.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;

/**
 * Banner with a heading, text and up to two buttons, on color or an image.
 */
class Sanctoria_Companion_Widget_Call_To_Action extends Sanctoria_Companion_Widget_Base {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	protected function slug() {
		return 'call-to-action';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return sanctoria_companion_is_white_label() ? __( 'Call to Action', 'sanctoria-companion' ) : __( 'Sanctoria Call to Action', 'sanctoria-companion' );
	}

	/**
	 * Keywords.
	 *
	 * @return string[]
	 */
	protected function widget_keywords() {
		return array( 'cta', 'call to action', 'banner', 'button', 'promo', 'donate', 'signup' );
	}

	/**
	 * Styles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'sce-free-base', 'sce-cta' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'cta_section', array( 'label' => __( 'Call to Action', 'sanctoria-companion' ) ) );
		$this->add_control(
			'eyebrow',
			array(
				'label'   => __( 'Small label', 'sanctoria-companion' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'heading',
			array(
				'label'       => __( 'Heading', 'sanctoria-companion' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Join us this Sunday', 'sanctoria-companion' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'text',
			array(
				'label'   => __( 'Text', 'sanctoria-companion' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => __( 'Everyone is welcome. Find service times, parking and what to expect.', 'sanctoria-companion' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		foreach ( array(
			'primary'   => __( 'Plan your visit', 'sanctoria-companion' ),
			'secondary' => '',
		) as $key => $default ) {
			$this->add_control(
				$key . '_text',
				array(
					'label'     => 'primary' === $key ? __( 'Button text', 'sanctoria-companion' ) : __( 'Second button text', 'sanctoria-companion' ),
					'type'      => Controls_Manager::TEXT,
					'default'   => $default,
					'dynamic'   => array( 'active' => true ),
					'separator' => 'before',
				)
			);
			$this->add_control(
				$key . '_link',
				array(
					'label'   => 'primary' === $key ? __( 'Button link', 'sanctoria-companion' ) : __( 'Second button link', 'sanctoria-companion' ),
					'type'    => Controls_Manager::URL,
					'default' => array( 'url' => 'primary' === $key ? '#' : '' ),
					'dynamic' => array( 'active' => true ),
				)
			);
		}
		$this->add_control(
			'heading_tag',
			array(
				'label'     => __( 'Heading tag', 'sanctoria-companion' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => self::tag_options(),
				'default'   => 'h2',
				'separator' => 'before',
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'stacked',
				'options' => array(
					'stacked' => __( 'Stacked', 'sanctoria-companion' ),
					'inline'  => __( 'Text beside buttons', 'sanctoria-companion' ),
				),
			)
		);
		$this->add_control(
			'skin',
			array(
				'label'   => __( 'Color scheme', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'primary',
				'options' => array(
					'primary' => __( 'Brand', 'sanctoria-companion' ),
					'soft'    => __( 'Soft', 'sanctoria-companion' ),
					'dark'    => __( 'Dark', 'sanctoria-companion' ),
					'image'   => __( 'Background image', 'sanctoria-companion' ),
				),
			)
		);
		$this->add_control(
			'image',
			array(
				'label'     => __( 'Background image', 'sanctoria-companion' ),
				'type'      => Controls_Manager::MEDIA,
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'skin' => 'image' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Alignment', 'sanctoria-companion' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => self::align_options(),
				'default'              => 'center',
				'selectors_dictionary' => array(
					'left'   => '--sce-cta-align: left; --sce-cta-items: flex-start;',
					'center' => '--sce-cta-align: center; --sce-cta-items: center;',
					'right'  => '--sce-cta-align: right; --sce-cta-items: flex-end;',
				),
				'selectors'            => array( '{{WRAPPER}} .sce-cta' => '{{VALUE}}' ),
				'condition'            => array( 'layout' => 'stacked' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'cta_style',
			array(
				'label' => __( 'Banner', 'sanctoria-companion' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'min_height',
			array(
				'label'      => __( 'Minimum height', 'sanctoria-companion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 800,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .sce-cta' => 'min-height: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'overlay',
			array(
				'label'     => __( 'Overlay color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-cta__overlay' => 'background: {{VALUE}};' ),
				'condition' => array( 'skin' => 'image' ),
			)
		);
		$this->add_box_style( 'cta', '', '.sce-cta' );
		$this->end_controls_section();
		$this->add_text_style( 'eyebrow', __( 'Small label', 'sanctoria-companion' ), '.sce-cta__eyebrow' );
		$this->add_text_style( 'heading', __( 'Heading', 'sanctoria-companion' ), '.sce-cta__heading' );
		$this->add_text_style( 'text', __( 'Text', 'sanctoria-companion' ), '.sce-cta__text' );
		$this->add_button_style( 'btn', '.sce-cta__button--primary' );
		$this->add_button_style( 'btn2', '.sce-cta__button--secondary', array( 'secondary_text!' => '' ), __( 'Second button', 'sanctoria-companion' ) );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$skin   = in_array( $s['skin'] ?? '', array( 'primary', 'soft', 'dark', 'image' ), true ) ? $s['skin'] : 'primary';
		$layout = 'inline' === ( $s['layout'] ?? '' ) ? 'inline' : 'stacked';
		$tag    = self::safe_tag( $s['heading_tag'] ?? 'h2', 'h2' );
		$image  = 'image' === $skin && ! empty( $s['image']['url'] ) ? $s['image']['url'] : '';
		printf( '<div class="sce-cta sce-cta--%1$s sce-cta--%2$s">', esc_attr( $skin ), esc_attr( $layout ) );
		if ( $image ) {
			printf( '<span class="sce-cta__bg" style="background-image:url(%s)" aria-hidden="true"></span><span class="sce-cta__overlay" aria-hidden="true"></span>', esc_url( $image ) );
		}
		echo '<div class="sce-cta__content">';
		if ( '' !== (string) ( $s['eyebrow'] ?? '' ) ) {
			echo '<p class="sce-cta__eyebrow">' . esc_html( $s['eyebrow'] ) . '</p>';
		}
		if ( '' !== (string) ( $s['heading'] ?? '' ) ) {
			printf( '<%1$s class="sce-cta__heading">%2$s</%1$s>', tag_escape( $tag ), esc_html( $s['heading'] ) );
		}
		if ( '' !== (string) ( $s['text'] ?? '' ) ) {
			echo '<p class="sce-cta__text">' . wp_kses_post( nl2br( $s['text'] ) ) . '</p>';
		}
		echo '</div>';
		$buttons = '';
		foreach ( array( 'primary', 'secondary' ) as $key ) {
			$text = (string) ( $s[ $key . '_text' ] ?? '' );
			if ( '' === $text || empty( $s[ $key . '_link' ]['url'] ) ) {
				continue;
			}
			$attr = 'cta_' . $key;
			$this->add_link_attributes( $attr, $s[ $key . '_link' ] );
			$this->add_render_attribute( $attr, 'class', 'sce-button sce-cta__button sce-cta__button--' . $key );
			$buttons .= sprintf( '<a %1$s>%2$s</a>', $this->get_render_attribute_string( $attr ), esc_html( $text ) );
		}
		if ( $buttons ) {
			echo '<div class="sce-cta__actions">' . $buttons . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while building.
		}
		echo '</div>';
	}
}
