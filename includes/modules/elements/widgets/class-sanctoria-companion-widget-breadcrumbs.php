<?php
/**
 * Breadcrumbs widget.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Where-am-I trail for pages, posts, archives, search and WooCommerce, with optional BreadcrumbList schema.
 */
class Sanctoria_Companion_Widget_Breadcrumbs extends Sanctoria_Companion_Widget_Base {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	protected function slug() {
		return 'breadcrumbs';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return sanctoria_companion_is_white_label() ? __( 'Breadcrumbs', 'sanctoria-companion' ) : __( 'Sanctoria Breadcrumbs', 'sanctoria-companion' );
	}

	/**
	 * Keywords.
	 *
	 * @return string[]
	 */
	protected function widget_keywords() {
		return array( 'breadcrumbs', 'breadcrumb', 'trail', 'navigation', 'path', 'schema' );
	}

	/**
	 * Styles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'sce-free-base', 'sce-breadcrumbs' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'content_section', array( 'label' => __( 'Breadcrumbs', 'sanctoria-companion' ) ) );
		$this->add_control(
			'home_text',
			array(
				'label'       => __( 'Home label', 'sanctoria-companion' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Home', 'sanctoria-companion' ),
				'description' => __( 'Leave empty to hide the home link.', 'sanctoria-companion' ),
			)
		);
		$this->add_control(
			'separator',
			array(
				'label'   => __( 'Separator', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'chevron',
				'options' => array(
					'chevron' => __( 'Chevron', 'sanctoria-companion' ),
					'slash'   => __( 'Slash', 'sanctoria-companion' ),
					'dot'     => __( 'Dot', 'sanctoria-companion' ),
					'line'    => __( 'Line', 'sanctoria-companion' ),
				),
			)
		);
		$this->add_control(
			'show_current',
			array(
				'label'   => __( 'Show current page', 'sanctoria-companion' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'schema',
			array(
				'label'       => __( 'Add BreadcrumbList schema', 'sanctoria-companion' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => __( 'Skipped automatically when Yoast SEO or Rank Math is active (they add their own).', 'sanctoria-companion' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'sanctoria-companion' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Start', 'sanctoria-companion' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'     => array(
						'title' => __( 'Center', 'sanctoria-companion' ),
						'icon'  => 'eicon-text-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'End', 'sanctoria-companion' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}} .sce-breadcrumbs__list' => 'justify-content: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'trail_style',
			array(
				'label' => __( 'Trail', 'sanctoria-companion' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'trail_typography',
				'selector' => '{{WRAPPER}} .sce-breadcrumbs',
			)
		);
		foreach ( array(
			'text_color' => array(
				__( 'Current page color', 'sanctoria-companion' ),
				'{{WRAPPER}} .sce-breadcrumbs__current' => 'color: {{VALUE}};',
			),
			'link_color' => array(
				__( 'Link color', 'sanctoria-companion' ),
				'{{WRAPPER}} .sce-breadcrumbs a' => 'color: {{VALUE}};',
			),
			'link_hover' => array(
				__( 'Link hover color', 'sanctoria-companion' ),
				'{{WRAPPER}} .sce-breadcrumbs a:hover, {{WRAPPER}} .sce-breadcrumbs a:focus-visible' => 'color: {{VALUE}};',
			),
			'sep_color'  => array(
				__( 'Separator color', 'sanctoria-companion' ),
				'{{WRAPPER}} .sce-breadcrumbs' => '--sce-sep-color: {{VALUE}};',
			),
		) as $id => $c ) {
			$label = array_shift( $c );
			$this->add_control(
				$id,
				array(
					'label'     => $label,
					'type'      => Controls_Manager::COLOR,
					'selectors' => $c,
				)
			);
		}
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Spacing', 'sanctoria-companion' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .sce-breadcrumbs' => '--sce-crumb-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Term ancestors (top first) plus the term.
	 *
	 * @param WP_Term $term Term.
	 * @return array
	 */
	protected static function term_trail( $term ) {
		$out = array();
		foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $id ) {
			$t = get_term( $id, $term->taxonomy );
			if ( $t && ! is_wp_error( $t ) ) {
				$link  = get_term_link( $t );
				$out[] = array( $t->name, is_wp_error( $link ) ? '' : $link );
			}
		}
		$link  = get_term_link( $term );
		$out[] = array( $term->name, is_wp_error( $link ) ? '' : $link );
		return $out;
	}

	/**
	 * Build the trail for the current request: array of array( label, url ).
	 *
	 * @return array
	 */
	public static function trail() {
		$items   = array();
		$shop_id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
		$shop    = $shop_id > 0 ? array( get_the_title( $shop_id ), get_permalink( $shop_id ) ) : null;

		if ( is_front_page() ) {
			return $items;
		}
		if ( function_exists( 'is_shop' ) && is_shop() && $shop ) {
			$items[] = array( $shop[0], '' );
		} elseif ( is_singular() ) {
			$post = get_queried_object();
			if ( ! $post instanceof WP_Post ) {
				return $items;
			}
			if ( 'product' === $post->post_type && $shop ) {
				$items[] = $shop;
				$terms   = get_the_terms( $post, 'product_cat' );
				if ( $terms && ! is_wp_error( $terms ) ) {
					$items = array_merge( $items, self::term_trail( $terms[0] ) );
				}
			} elseif ( 'post' === $post->post_type ) {
				$posts_page = (int) get_option( 'page_for_posts' );
				if ( $posts_page ) {
					$items[] = array( get_the_title( $posts_page ), get_permalink( $posts_page ) );
				}
				$cats = get_the_category( $post->ID );
				if ( $cats ) {
					$items = array_merge( $items, self::term_trail( $cats[0] ) );
				}
			} elseif ( is_post_type_hierarchical( $post->post_type ) ) {
				foreach ( array_reverse( get_post_ancestors( $post ) ) as $id ) {
					$items[] = array( get_the_title( $id ), get_permalink( $id ) );
				}
			} else {
				$type = get_post_type_object( $post->post_type );
				$link = get_post_type_archive_link( $post->post_type );
				if ( $type && $link ) {
					$items[] = array( $type->labels->name, $link );
				}
			}
			$items[] = array( get_the_title( $post ), '' );
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term ) {
				if ( in_array( $term->taxonomy, array( 'product_cat', 'product_tag' ), true ) && $shop ) {
					$items[] = $shop;
				}
				$items = array_merge( $items, self::term_trail( $term ) );
			}
		} elseif ( is_post_type_archive() ) {
			$items[] = array( post_type_archive_title( '', false ), '' );
		} elseif ( is_home() ) {
			$posts_page = (int) get_option( 'page_for_posts' );
			$items[]    = array( $posts_page ? get_the_title( $posts_page ) : __( 'Blog', 'sanctoria-companion' ), '' );
		} elseif ( is_author() ) {
			$items[] = array( get_the_author_meta( 'display_name', (int) get_query_var( 'author' ) ), '' );
		} elseif ( is_search() ) {
			/* translators: %s: search terms. */
			$items[] = array( sprintf( __( 'Search results for "%s"', 'sanctoria-companion' ), get_search_query() ), '' );
		} elseif ( is_404() ) {
			$items[] = array( __( 'Page not found', 'sanctoria-companion' ), '' );
		} elseif ( is_date() ) {
			$items[] = array( get_the_archive_title(), '' );
		}
		$paged = max( (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
		if ( $paged > 1 && $items ) {
			/* translators: %d: page number. */
			$items[] = array( sprintf( __( 'Page %d', 'sanctoria-companion' ), $paged ), '' );
		}
		/**
		 * Filter the breadcrumb trail (without the home link).
		 *
		 * @param array $items Array of array( label, url ).
		 */
		return (array) apply_filters( 'sanctoria_companion_breadcrumbs', $items );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = self::trail();
		$home  = trim( (string) ( $s['home_text'] ?? '' ) );
		if ( '' !== $home ) {
			array_unshift( $items, array( $home, is_front_page() ? '' : home_url( '/' ) ) );
		}
		if ( 'yes' !== ( $s['show_current'] ?? 'yes' ) && count( $items ) > 1 ) {
			array_pop( $items );
		}
		if ( ! $items ) {
			return;
		}
		$sep  = in_array( $s['separator'] ?? '', array( 'chevron', 'slash', 'dot', 'line' ), true ) ? $s['separator'] : 'chevron';
		$last = count( $items ) - 1;
		echo '<nav class="sce-breadcrumbs sce-breadcrumbs--' . esc_attr( $sep ) . '" aria-label="' . esc_attr__( 'Breadcrumb', 'sanctoria-companion' ) . '"><ol class="sce-breadcrumbs__list">';
		foreach ( $items as $i => $item ) {
			$current = $i === $last && ( 'yes' === ( $s['show_current'] ?? 'yes' ) );
			echo '<li class="sce-breadcrumbs__item">';
			if ( $current || '' === (string) $item[1] ) {
				printf( '<span class="sce-breadcrumbs__current"%s>%s</span>', $current ? ' aria-current="page"' : '', esc_html( wp_strip_all_tags( (string) $item[0] ) ) );
			} else {
				printf( '<a href="%s">%s</a>', esc_url( $item[1] ), esc_html( wp_strip_all_tags( (string) $item[0] ) ) );
			}
			echo '</li>';
		}
		echo '</ol></nav>';

		$seo  = function_exists( 'sanctoria_companion_seo_plugin_active' ) && sanctoria_companion_seo_plugin_active();
		$site = function_exists( 'sanctoria_companion_schema_type_enabled' ) && sanctoria_companion_schema_type_enabled( 'BreadcrumbList' );
		if ( 'yes' === ( $s['schema'] ?? '' ) && ! $seo && ! $site && ! self::in_editor() ) {
			$list = array();
			foreach ( $items as $i => $item ) {
				$entry = array(
					'@type'    => 'ListItem',
					'position' => $i + 1,
					'name'     => wp_strip_all_tags( (string) $item[0] ),
				);
				if ( '' !== (string) $item[1] ) {
					$entry['item'] = esc_url_raw( $item[1] );
				}
				$list[] = $entry;
			}
			echo '<script type="application/ld+json">' . wp_json_encode(
				array(
					'@context'        => 'https://schema.org',
					'@type'           => 'BreadcrumbList',
					'itemListElement' => $list,
				),
				JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
			) . '</script>';
		}
	}
}
