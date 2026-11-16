<?php
/**
 * Info Box widget.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;

/**
 * Icon or image, title, text and an optional link (the whole box can be clickable).
 */
class Sanctoria_Companion_Widget_Info_Box extends Sanctoria_Companion_Widget_Base {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	protected function slug() {
		return 'info-box';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return sanctoria_companion_is_white_label() ? __( 'Info Box', 'sanctoria-companion' ) : __( 'Sanctoria Info Box', 'sanctoria-companion' );
	}

	/**
	 * Keywords.
	 *
	 * @return string[]
	 */
	protected function widget_keywords() {
		return array( 'info', 'box', 'feature', 'icon box', 'image box', 'service', 'card' );
	}

	/**
	 * Styles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'sce-free-base', 'sce-info-box' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'box_section', array( 'label' => __( 'Info Box', 'sanctoria-companion' ) ) );
		$this->add_control(
			'media',
			array(
				'label'   => __( 'Media', 'sanctoria-companion' ),
				'type'    => Controls_Manager::CHOOSE,
				'default' => 'icon',
				'toggle'  => false,
				'options' => array(
					'none'  => array(
						'title' => __( 'None', 'sanctoria-companion' ),
						'icon'  => 'eicon-ban',
					),
					'icon'  => array(
						'title' => __( 'Icon', 'sanctoria-companion' ),
						'icon'  => 'eicon-star',
					),
					'image' => array(
						'title' => __( 'Image', 'sanctoria-companion' ),
						'icon'  => 'eicon-image',
					),
				),
			)
		);
		$this->add_control(
			'icon',
			array(
				'label'     => __( 'Icon', 'sanctoria-companion' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'sci sci-heart',
					'library' => 'sanctoria-line',
				),
				'condition' => array( 'media' => 'icon' ),
			)
		);
		$this->add_control(
			'image',
			array(
				'label'     => __( 'Image', 'sanctoria-companion' ),
				'type'      => Controls_Manager::MEDIA,
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'media' => 'image' ),
			)
		);
		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'sanctoria-companion' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Pastoral care', 'sanctoria-companion' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'text',
			array(
				'label'   => __( 'Text', 'sanctoria-companion' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => __( 'Visits, prayer and a listening ear for anyone who needs it.', 'sanctoria-companion' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'button_text',
			array(
				'label'   => __( 'Link text', 'sanctoria-companion' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Learn more', 'sanctoria-companion' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'link',
			array(
				'label'   => __( 'Link', 'sanctoria-companion' ),
				'type'    => Controls_Manager::URL,
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'whole_box',
			array(
				'label'       => __( 'Make the whole box clickable', 'sanctoria-companion' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'description' => __( 'The title becomes the link and its click area covers the box; screen readers hear one link.', 'sanctoria-companion' ),
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title tag', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'options' => self::tag_options(),
				'default' => 'h3',
			)
		);
		$this->add_responsive_control(
			'position',
			array(
				'label'        => __( 'Media position', 'sanctoria-companion' ),
				'type'         => Controls_Manager::CHOOSE,
				'default'      => 'top',
				'toggle'       => false,
				'options'      => array(
					'start' => array(
						'title' => __( 'Start', 'sanctoria-companion' ),
						'icon'  => 'eicon-h-align-left',
					),
					'top'   => array(
						'title' => __( 'Top', 'sanctoria-companion' ),
						'icon'  => 'eicon-v-align-top',
					),
					'end'   => array(
						'title' => __( 'End', 'sanctoria-companion' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'prefix_class' => 'sce-info-box-pos%s-',
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'sanctoria-companion' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::align_options(),
				'selectors' => array( '{{WRAPPER}} .sce-info-box' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'media_style',
			array(
				'label'     => __( 'Media', 'sanctoria-companion' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'media!' => 'none' ),
			)
		);
		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-info-box' => '--sce-ib-icon: {{VALUE}};' ),
				'condition' => array( 'media' => 'icon' ),
			)
		);
		$this->add_control(
			'icon_bg',
			array(
				'label'     => __( 'Icon background', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-info-box' => '--sce-ib-icon-bg: {{VALUE}};' ),
				'condition' => array( 'media' => 'icon' ),
			)
		);
		$this->add_responsive_control(
			'media_size',
			array(
				'label'      => __( 'Size', 'sanctoria-companion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 16,
						'max' => 320,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .sce-info-box' => '--sce-ib-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'media_gap',
			array(
				'label'      => __( 'Spacing', 'sanctoria-companion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .sce-info-box' => '--sce-ib-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
		$this->add_box_style( 'box', __( 'Box', 'sanctoria-companion' ), '.sce-info-box', array( 'hover' => true ) );
		$this->add_text_style( 'title', __( 'Title', 'sanctoria-companion' ), '.sce-info-box__title' );
		$this->add_text_style( 'text', __( 'Text', 'sanctoria-companion' ), '.sce-info-box__text' );
		$this->add_text_style(
			'more',
			__( 'Link', 'sanctoria-companion' ),
			'.sce-info-box__more',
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
		$s        = $this->get_settings_for_display();
		$tag      = self::safe_tag( $s['title_tag'] ?? 'h3', 'h3' );
		$has_link = ! empty( $s['link']['url'] );
		$whole    = $has_link && 'yes' === ( $s['whole_box'] ?? '' );
		$media    = (string) ( $s['media'] ?? 'icon' );
		if ( $has_link ) {
			$this->add_link_attributes( 'link', $s['link'] );
		}
		echo '<div class="sce-info-box' . ( $whole ? ' is-linked' : '' ) . '">';
		if ( 'icon' === $media && ! empty( $s['icon']['value'] ) ) {
			echo '<div class="sce-info-box__media sce-info-box__media--icon" aria-hidden="true">';
			$this->print_icon( $s['icon'] );
			echo '</div>';
		} elseif ( 'image' === $media && ! empty( $s['image']['url'] ) ) {
			echo '<div class="sce-info-box__media sce-info-box__media--image">';
			if ( ! empty( $s['image']['id'] ) ) {
				echo wp_get_attachment_image( (int) $s['image']['id'], 'medium_large', false, array( 'loading' => 'lazy' ) );
			} else {
				printf( '<img src="%s" alt="" loading="lazy">', esc_url( $s['image']['url'] ) );
			}
			echo '</div>';
		}
		echo '<div class="sce-info-box__body">';
		$title = (string) ( $s['title'] ?? '' );
		if ( '' !== $title ) {
			if ( $whole ) {
				$this->add_render_attribute( 'link', 'class', 'sce-info-box__stretch' );
				printf( '<%1$s class="sce-info-box__title"><a %2$s>%3$s</a></%1$s>', tag_escape( $tag ), $this->get_render_attribute_string( 'link' ), esc_html( $title ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes render attributes.
			} else {
				printf( '<%1$s class="sce-info-box__title">%2$s</%1$s>', tag_escape( $tag ), esc_html( $title ) );
			}
		}
		if ( '' !== (string) ( $s['text'] ?? '' ) ) {
			echo '<p class="sce-info-box__text">' . wp_kses_post( nl2br( $s['text'] ) ) . '</p>';
		}
		$more = (string) ( $s['button_text'] ?? '' );
		if ( '' !== $more && $has_link ) {
			if ( $whole ) {
				echo '<span class="sce-info-box__more" aria-hidden="true">' . esc_html( $more ) . ' <span class="sce-info-box__arrow">&rarr;</span></span>';
			} else {
				$this->add_render_attribute( 'link', 'class', 'sce-info-box__more' );
				printf( '<a %1$s>%2$s <span class="sce-info-box__arrow" aria-hidden="true">&rarr;</span></a>', $this->get_render_attribute_string( 'link' ), esc_html( $more ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes render attributes.
			}
		}
		echo '</div></div>';
	}
}
