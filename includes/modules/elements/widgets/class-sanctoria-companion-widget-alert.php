<?php
/**
 * Alert widget.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;

/**
 * A highlighted message (info, success, warning, important, note) that can be dismissed.
 */
class Sanctoria_Companion_Widget_Alert extends Sanctoria_Companion_Widget_Base {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	protected function slug() {
		return 'alert';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return sanctoria_companion_is_white_label() ? __( 'Notice Box', 'sanctoria-companion' ) : __( 'Sanctoria Alert', 'sanctoria-companion' );
	}

	/**
	 * Keywords.
	 *
	 * @return string[]
	 */
	protected function widget_keywords() {
		return array( 'alert', 'notice', 'message', 'announcement', 'callout', 'warning', 'info', 'banner' );
	}

	/**
	 * Styles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'sce-free-base', 'sce-alert' );
	}

	/**
	 * Scripts (only used when dismissible).
	 *
	 * @return string[]
	 */
	public function get_script_depends(): array {
		return array( 'sce-alert' );
	}

	/**
	 * Types.
	 *
	 * @return array
	 */
	public static function types() {
		return array(
			'info'    => __( 'Info', 'sanctoria-companion' ),
			'success' => __( 'Success', 'sanctoria-companion' ),
			'warning' => __( 'Warning', 'sanctoria-companion' ),
			'danger'  => __( 'Important', 'sanctoria-companion' ),
			'note'    => __( 'Note', 'sanctoria-companion' ),
		);
	}

	/**
	 * Built-in icon per type (inline SVG paths, 24px grid).
	 *
	 * @param string $type Type.
	 * @return string
	 */
	public static function type_svg( $type ) {
		$paths = array(
			'info'    => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5.5M12 7.6v.2"/>',
			'success' => '<circle cx="12" cy="12" r="9"/><path d="M8 12.3l2.7 2.7L16.2 9.5"/>',
			'warning' => '<path d="M12 3.5l9.5 16.5h-19z"/><path d="M12 10v4.5M12 17.2v.2"/>',
			'danger'  => '<path d="M8.3 3h7.4L21 8.3v7.4L15.7 21H8.3L3 15.7V8.3z"/><path d="M12 7.5v5.5M12 16.2v.2"/>',
			'note'    => '<path d="M5 3.5h10l4 4v13H5z"/><path d="M15 3.5v4h4M8.5 12h7M8.5 15.5h5"/>',
		);
		$body  = isset( $paths[ $type ] ) ? $paths[ $type ] : $paths['info'];
		return '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $body . '</svg>';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'alert_section', array( 'label' => __( 'Alert', 'sanctoria-companion' ) ) );
		$this->add_control(
			'type',
			array(
				'label'   => __( 'Type', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'info',
				'options' => self::types(),
			)
		);
		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'sanctoria-companion' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Christmas schedule', 'sanctoria-companion' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'text',
			array(
				'label'   => __( 'Text', 'sanctoria-companion' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => __( 'The parish office is closed from December 24 to 26. Midnight Mass begins at 11:30 pm.', 'sanctoria-companion' ),
				'rows'    => 3,
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'link_text',
			array(
				'label'   => __( 'Link text', 'sanctoria-companion' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);
		$this->add_control(
			'link',
			array(
				'label'     => __( 'Link', 'sanctoria-companion' ),
				'type'      => Controls_Manager::URL,
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'link_text!' => '' ),
			)
		);
		$this->add_control(
			'show_icon',
			array(
				'label'     => __( 'Icon', 'sanctoria-companion' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'separator' => 'before',
			)
		);
		$this->add_control(
			'icon',
			array(
				'label'       => __( 'Custom icon', 'sanctoria-companion' ),
				'type'        => Controls_Manager::ICONS,
				'description' => __( 'Leave empty to use the icon of the chosen type.', 'sanctoria-companion' ),
				'skin'        => 'inline',
				'condition'   => array( 'show_icon' => 'yes' ),
			)
		);
		$this->add_control(
			'skin',
			array(
				'label'   => __( 'Style', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'soft',
				'options' => array(
					'soft'    => __( 'Soft', 'sanctoria-companion' ),
					'solid'   => __( 'Solid', 'sanctoria-companion' ),
					'outline' => __( 'Outline', 'sanctoria-companion' ),
					'accent'  => __( 'Side bar', 'sanctoria-companion' ),
				),
			)
		);
		$this->add_control(
			'dismiss',
			array(
				'label'   => __( 'Can be closed', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => '',
			)
		);
		$this->add_control(
			'remember',
			array(
				'label'       => __( 'Remember when closed', 'sanctoria-companion' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'description' => __( 'Stays closed for that visitor on this browser (saved in the browser only). Change the text to show it again.', 'sanctoria-companion' ),
				'condition'   => array( 'dismiss' => 'yes' ),
			)
		);
		$this->add_control(
			'announce',
			array(
				'label'       => __( 'Announce to screen readers', 'sanctoria-companion' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'description' => __( 'Only for urgent messages: screen readers read it as soon as the page loads.', 'sanctoria-companion' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'colors_style',
			array(
				'label' => __( 'Colors', 'sanctoria-companion' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'tone',
			array(
				'label'       => __( 'Main color', 'sanctoria-companion' ),
				'type'        => Controls_Manager::COLOR,
				'description' => __( 'Overrides the color of the type.', 'sanctoria-companion' ),
				'selectors'   => array( '{{WRAPPER}} .sce-alert' => '--sce-alert-tone: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'bg',
			array(
				'label'     => __( 'Background', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-alert' => 'background: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'fg',
			array(
				'label'     => __( 'Text color', 'sanctoria-companion' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sce-alert' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'radius',
			array(
				'label'      => __( 'Border radius', 'sanctoria-companion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .sce-alert' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'padding',
			array(
				'label'      => __( 'Padding', 'sanctoria-companion' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .sce-alert' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
		$this->add_text_style( 'title', __( 'Title', 'sanctoria-companion' ), '.sce-alert__title' );
		$this->add_text_style(
			'text',
			__( 'Text', 'sanctoria-companion' ),
			'.sce-alert__text',
			array( 'spacing' => false )
		);
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$type  = array_key_exists( $s['type'] ?? '', self::types() ) ? $s['type'] : 'info';
		$skin  = in_array( $s['skin'] ?? '', array( 'soft', 'solid', 'outline', 'accent' ), true ) ? $s['skin'] : 'soft';
		$title = (string) ( $s['title'] ?? '' );
		$text  = (string) ( $s['text'] ?? '' );
		if ( '' === trim( $title . $text ) ) {
			return;
		}
		$dismiss = 'yes' === ( $s['dismiss'] ?? '' );
		$attrs   = array(
			'class' => 'sce-alert sce-alert--' . $type . ' sce-alert--' . $skin,
		);
		if ( 'yes' === ( $s['announce'] ?? '' ) ) {
			$attrs['role'] = in_array( $type, array( 'warning', 'danger' ), true ) ? 'alert' : 'status';
		}
		if ( $dismiss ) {
			$attrs['data-sce-alert'] = 'yes' === ( $s['remember'] ?? '' ) ? 'sce-alert-' . substr( md5( $this->get_id() . $title . $text ), 0, 10 ) : '1';
		}
		$html = '';
		foreach ( $attrs as $k => $v ) {
			$html .= ' ' . $k . '="' . esc_attr( $v ) . '"';
		}
		echo '<div' . $html . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes escaped above.
		if ( 'yes' === ( $s['show_icon'] ?? '' ) ) {
			echo '<span class="sce-alert__icon" aria-hidden="true">';
			if ( ! empty( $s['icon']['value'] ) ) {
				$this->print_icon( $s['icon'] );
			} else {
				echo self::type_svg( $type ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
			}
			echo '</span>';
		}
		echo '<div class="sce-alert__body">';
		if ( '' !== $title ) {
			echo '<p class="sce-alert__title"><strong>' . esc_html( $title ) . '</strong></p>';
		}
		if ( '' !== $text ) {
			echo '<p class="sce-alert__text">' . wp_kses_post( nl2br( $text ) );
			if ( ! empty( $s['link_text'] ) && ! empty( $s['link']['url'] ) ) {
				$this->add_link_attributes( 'alert_link', $s['link'] );
				$this->add_render_attribute( 'alert_link', 'class', 'sce-alert__link' );
				echo ' <a ' . $this->get_render_attribute_string( 'alert_link' ) . '>' . esc_html( $s['link_text'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes render attributes.
			}
			echo '</p>';
		}
		echo '</div>';
		if ( $dismiss ) {
			/* translators: %s: alert title. */
			$label = '' !== $title ? sprintf( __( 'Close: %s', 'sanctoria-companion' ), $title ) : __( 'Close message', 'sanctoria-companion' );
			echo '<button type="button" class="sce-alert__close" aria-label="' . esc_attr( $label ) . '"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button>';
		}
		echo '</div>';
	}
}
