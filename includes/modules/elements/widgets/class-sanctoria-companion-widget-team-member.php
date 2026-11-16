<?php
/**
 * Team Member widget.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * One person: photo, name, role, short bio and profile links.
 */
class Sanctoria_Companion_Widget_Team_Member extends Sanctoria_Companion_Widget_Base {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	protected function slug() {
		return 'team-member';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return sanctoria_companion_is_white_label() ? __( 'Team Member', 'sanctoria-companion' ) : __( 'Sanctoria Team Member', 'sanctoria-companion' );
	}

	/**
	 * Keywords.
	 *
	 * @return string[]
	 */
	protected function widget_keywords() {
		return array( 'team', 'member', 'staff', 'person', 'profile', 'clergy', 'bio' );
	}

	/**
	 * Styles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'sce-free-base', 'sce-social', 'sce-team-member' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'member_section', array( 'label' => __( 'Team Member', 'sanctoria-companion' ) ) );
		$this->add_control(
			'image',
			array(
				'label'   => __( 'Photo', 'sanctoria-companion' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'name',
			array(
				'label'       => __( 'Name', 'sanctoria-companion' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Maria Lopez', 'sanctoria-companion' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'role',
			array(
				'label'   => __( 'Role', 'sanctoria-companion' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Director of Music', 'sanctoria-companion' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'bio',
			array(
				'label'   => __( 'Bio', 'sanctoria-companion' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => __( 'Leads the parish choirs and plans music for every Mass.', 'sanctoria-companion' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'link',
			array(
				'label'       => __( 'Profile page', 'sanctoria-companion' ),
				'type'        => Controls_Manager::URL,
				'description' => __( 'Optional: links the name.', 'sanctoria-companion' ),
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r = new Repeater();
		$r->add_control(
			'network',
			array(
				'label'   => __( 'Network', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'options' => Sanctoria_Companion_Widget_Social_Icons::network_options(),
				'default' => 'email',
			)
		);
		$r->add_control(
			'url',
			array(
				'label'       => __( 'Address', 'sanctoria-companion' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'social',
			array(
				'label'       => __( 'Profile links', 'sanctoria-companion' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ network }}}',
				'default'     => array(
					array(
						'network' => 'email',
						'url'     => 'music@example.com',
					),
					array(
						'network' => 'linkedin',
						'url'     => 'https://linkedin.com/',
					),
				),
				'separator'   => 'before',
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'     => __( 'Layout', 'sanctoria-companion' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'card',
				'separator' => 'before',
				'options'   => array(
					'card'    => __( 'Card', 'sanctoria-companion' ),
					'side'    => __( 'Photo beside text', 'sanctoria-companion' ),
					'overlay' => __( 'Text over photo', 'sanctoria-companion' ),
				),
			)
		);
		$this->add_control(
			'shape',
			array(
				'label'     => __( 'Photo shape', 'sanctoria-companion' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'rounded',
				'options'   => array(
					'rounded' => __( 'Rounded', 'sanctoria-companion' ),
					'circle'  => __( 'Circle', 'sanctoria-companion' ),
					'square'  => __( 'Square', 'sanctoria-companion' ),
				),
				'condition' => array( 'layout!' => 'overlay' ),
			)
		);
		$this->add_control(
			'name_tag',
			array(
				'label'   => __( 'Name tag', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'options' => self::tag_options(),
				'default' => 'h3',
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'sanctoria-companion' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::align_options(),
				'selectors' => array( '{{WRAPPER}} .sce-member' => 'text-align: {{VALUE}}; --sce-member-justify: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
		$this->start_controls_section(
			'photo_style',
			array(
				'label' => __( 'Photo', 'sanctoria-companion' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'photo_size',
			array(
				'label'      => __( 'Width', 'sanctoria-companion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 60,
						'max' => 600,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .sce-member' => '--sce-member-photo: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
		$this->add_box_style( 'card', __( 'Card', 'sanctoria-companion' ), '.sce-member', array( 'hover' => true ) );
		$this->add_text_style( 'name', __( 'Name', 'sanctoria-companion' ), '.sce-member__name' );
		$this->add_text_style( 'role', __( 'Role', 'sanctoria-companion' ), '.sce-member__role' );
		$this->add_text_style( 'bio', __( 'Bio', 'sanctoria-companion' ), '.sce-member__bio' );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s        = $this->get_settings_for_display();
		$layout   = in_array( $s['layout'] ?? '', array( 'card', 'side', 'overlay' ), true ) ? $s['layout'] : 'card';
		$shape    = in_array( $s['shape'] ?? '', array( 'rounded', 'circle', 'square' ), true ) ? $s['shape'] : 'rounded';
		$tag      = self::safe_tag( $s['name_tag'] ?? 'h3', 'h3' );
		$name     = (string) ( $s['name'] ?? '' );
		$networks = sanctoria_companion_social_networks();
		printf( '<article class="sce-member sce-member--%1$s sce-member--%2$s">', esc_attr( $layout ), esc_attr( $shape ) );
		echo '<div class="sce-member__photo">';
		if ( ! empty( $s['image']['id'] ) ) {
			echo wp_get_attachment_image(
				(int) $s['image']['id'],
				'medium_large',
				false,
				array(
					'alt'     => $name,
					'loading' => 'lazy',
				)
			);
		} elseif ( ! empty( $s['image']['url'] ) ) {
			printf( '<img src="%1$s" alt="%2$s" loading="lazy">', esc_url( $s['image']['url'] ), esc_attr( $name ) );
		}
		echo '</div><div class="sce-member__body">';
		if ( '' !== $name ) {
			if ( ! empty( $s['link']['url'] ) ) {
				$this->add_link_attributes( 'link', $s['link'] );
				printf( '<%1$s class="sce-member__name"><a %2$s>%3$s</a></%1$s>', tag_escape( $tag ), $this->get_render_attribute_string( 'link' ), esc_html( $name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes render attributes.
			} else {
				printf( '<%1$s class="sce-member__name">%2$s</%1$s>', tag_escape( $tag ), esc_html( $name ) );
			}
		}
		if ( '' !== (string) ( $s['role'] ?? '' ) ) {
			echo '<p class="sce-member__role">' . esc_html( $s['role'] ) . '</p>';
		}
		if ( '' !== (string) ( $s['bio'] ?? '' ) ) {
			echo '<p class="sce-member__bio">' . wp_kses_post( nl2br( $s['bio'] ) ) . '</p>';
		}
		$links = '';
		foreach ( (array) ( $s['social'] ?? array() ) as $item ) {
			$network = (string) ( $item['network'] ?? '' );
			$url     = Sanctoria_Companion_Widget_Social_Icons::normalise_url( $network, $item['url'] ?? '' );
			if ( ! isset( $networks[ $network ] ) || '' === $url ) {
				continue;
			}
			/* translators: 1: network name, 2: person's name. */
			$label  = '' !== $name ? sprintf( __( '%1$s: %2$s', 'sanctoria-companion' ), $networks[ $network ][0], $name ) : $networks[ $network ][0];
			$links .= sprintf(
				'<li><a class="sce-social__link" href="%1$s" data-network="%2$s">%3$s<span class="screen-reader-text">%4$s</span></a></li>',
				esc_url( $url, array( 'http', 'https', 'mailto', 'tel' ) ),
				esc_attr( $network ),
				sanctoria_companion_social_svg( $network ),
				esc_html( $label )
			);
		}
		if ( $links ) {
			echo '<ul class="sce-social sce-social--theme sce-social--circle sce-member__social" role="list">' . $links . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while building.
		}
		echo '</div></article>';
	}
}
