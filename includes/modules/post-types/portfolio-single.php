<?php
/**
 * Single project pages: the project gallery (featured image plus the "Project gallery"
 * images) as a grid or a slider that opens in the Sanctoria lightbox. Used by the
 * fallback template templates/single-portfolio.php; a theme can override it with
 * single-sanctoria_portfolio.php, and an Elementor or Sanctoria Pro "Single" template
 * still takes over when one is assigned.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Use the plugin's single project template unless the theme has its own.
 *
 * @param string $template Template path.
 * @return string
 */
function sanctoria_companion_portfolio_single_template( $template ) {
	if ( is_singular( 'sanctoria_portfolio' ) && ! locate_template( array( 'single-sanctoria_portfolio.php' ) ) ) {
		return SANCTORIA_COMPANION_DIR . 'templates/single-portfolio.php';
	}
	return $template;
}
add_filter( 'template_include', 'sanctoria_companion_portfolio_single_template', 20 );

/**
 * Register the lightbox and single project assets.
 */
function sanctoria_companion_portfolio_single_register_assets() {
	$ver  = SANCTORIA_COMPANION_VERSION;
	$args = array(
		'in_footer' => true,
		'strategy'  => 'defer',
	);
	wp_register_style( 'sanctoria-lightbox', SANCTORIA_COMPANION_URL . 'assets/css/lightbox.css', array(), $ver );
	wp_register_script( 'sanctoria-lightbox', SANCTORIA_COMPANION_URL . 'assets/js/lightbox.js', array(), $ver, $args );
	wp_register_style( 'sanctoria-project', SANCTORIA_COMPANION_URL . 'assets/css/project.css', array( 'sanctoria-lightbox' ), $ver );
	wp_register_script( 'sanctoria-project', SANCTORIA_COMPANION_URL . 'assets/js/project.js', array( 'sanctoria-lightbox' ), $ver, $args );
	if ( is_singular( 'sanctoria_portfolio' ) ) {
		wp_enqueue_style( 'sanctoria-project' );
	}
}
add_action( 'wp_enqueue_scripts', 'sanctoria_companion_portfolio_single_register_assets', 5 );

/**
 * Site-wide gallery layout for project pages (Customizer > Theme Options > Portfolio).
 *
 * @return string grid|slider
 */
function sanctoria_companion_portfolio_default_layout() {
	return 'slider' === get_theme_mod( 'sanctoria_companion_project_gallery', 'grid' ) ? 'slider' : 'grid';
}

/**
 * Gallery layout for one project: its own choice, else the site-wide one.
 *
 * @param int|WP_Post $post Project.
 * @return string grid|slider|none
 */
function sanctoria_companion_portfolio_layout( $post ) {
	$post = get_post( $post );
	$own  = $post ? (string) get_post_meta( $post->ID, 'sanctoria_gallery_layout', true ) : '';
	$out  = in_array( $own, array( 'grid', 'slider', 'none' ), true ) ? $own : sanctoria_companion_portfolio_default_layout();
	/**
	 * Filter the gallery layout of a single project page.
	 *
	 * @param string  $layout grid, slider or none.
	 * @param WP_Post $post   Project.
	 */
	return (string) apply_filters( 'sanctoria_companion_project_gallery_layout', $out, $post );
}

/**
 * Sanitize the per-project layout.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function sanctoria_companion_sanitize_gallery_layout( $value ) {
	return in_array( $value, array( 'grid', 'slider', 'none' ), true ) ? $value : '';
}

/**
 * Customizer: Portfolio section with the project gallery layout.
 *
 * @param WP_Customize_Manager $wp_customize Manager.
 * @param string               $panel        Theme Options panel id.
 */
function sanctoria_companion_portfolio_customize( $wp_customize, $panel ) {
	$wp_customize->add_section(
		'sanctoria_companion_portfolio',
		array(
			'title'    => __( 'Portfolio', 'sanctoria-companion' ),
			'panel'    => $panel,
			'priority' => 160,
		)
	);
	$wp_customize->add_setting(
		'sanctoria_companion_project_gallery',
		array(
			'default'           => 'grid',
			'sanitize_callback' => function ( $value ) {
				return 'slider' === $value ? 'slider' : 'grid';
			},
		)
	);
	$wp_customize->add_control(
		'sanctoria_companion_project_gallery',
		array(
			'label'       => __( 'Project page gallery', 'sanctoria-companion' ),
			'description' => __( 'How a project page shows its featured image and gallery. A project can choose differently in its Details box.', 'sanctoria-companion' ),
			'section'     => 'sanctoria_companion_portfolio',
			'type'        => 'radio',
			'choices'     => array(
				'grid'   => __( 'Grid', 'sanctoria-companion' ),
				'slider' => __( 'Slider', 'sanctoria-companion' ),
			),
		)
	);
}
add_action( 'sanctoria_companion_customize_register', 'sanctoria_companion_portfolio_customize', 10, 2 );

/**
 * Image IDs shown on a project page: featured image first, then the gallery.
 *
 * @param int|WP_Post $post Project.
 * @return int[]
 */
function sanctoria_companion_portfolio_images( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return array();
	}
	$ids = array();
	if ( has_post_thumbnail( $post ) ) {
		$ids[] = (int) get_post_thumbnail_id( $post );
	}
	return array_values( array_unique( array_merge( $ids, sanctoria_companion_portfolio_gallery( $post ) ) ) );
}

/**
 * Project gallery markup. Each image links to its full size, so it still works without JavaScript.
 *
 * @param int|WP_Post $post   Project.
 * @param string      $layout grid|slider; empty for the project's setting.
 * @return string
 */
function sanctoria_companion_portfolio_gallery_html( $post = null, $layout = '' ) {
	$post   = get_post( $post );
	$layout = '' !== $layout ? $layout : sanctoria_companion_portfolio_layout( $post );
	$ids    = $post ? sanctoria_companion_portfolio_images( $post ) : array();
	if ( ! $ids || 'none' === $layout ) {
		return '';
	}
	$layout = 'slider' === $layout && count( $ids ) > 1 ? 'slider' : 'grid';
	wp_enqueue_style( 'sanctoria-project' );
	wp_enqueue_script( 'sanctoria-project' );
	$title   = get_the_title( $post );
	$count   = count( $ids );
	$config  = array(
		'close'  => __( 'Close', 'sanctoria-companion' ),
		'prev'   => __( 'Previous image', 'sanctoria-companion' ),
		'next'   => __( 'Next image', 'sanctoria-companion' ),
		/* translators: 1: image number, 2: number of images. */
		'count'  => __( '%1$d of %2$d', 'sanctoria-companion' ),
		'dialog' => __( 'Project images', 'sanctoria-companion' ),
	);
	$list_id = 'sc-project-gallery-' . (int) $post->ID;
	$html    = '<section class="sc-project-gallery sc-project-gallery--' . esc_attr( $layout ) . ( 1 === $count ? ' sc-project-gallery--single' : '' ) . '" data-sc-project-gallery data-sc-lightbox="' . esc_attr( wp_json_encode( $config ) ) . '" data-title="' . esc_attr( $title ) . '" aria-label="' . esc_attr__( 'Project images', 'sanctoria-companion' ) . '">';
	if ( 'slider' === $layout ) {
		/* translators: %d: number of images. */
		$html .= '<div class="sc-project-gallery__controls"><p class="sc-project-gallery__status" aria-live="polite" data-template="' . esc_attr__( 'Image %1$d of %2$d', 'sanctoria-companion' ) . '"></p>';
		$html .= '<button type="button" class="sc-project-gallery__nav sc-project-gallery__prev" aria-controls="' . esc_attr( $list_id ) . '" hidden><span aria-hidden="true">&#8249;</span><span class="screen-reader-text">' . esc_html__( 'Previous image', 'sanctoria-companion' ) . '</span></button>';
		$html .= '<button type="button" class="sc-project-gallery__nav sc-project-gallery__next" aria-controls="' . esc_attr( $list_id ) . '" hidden><span aria-hidden="true">&#8250;</span><span class="screen-reader-text">' . esc_html__( 'Next image', 'sanctoria-companion' ) . '</span></button></div>';
	}
	$html .= '<ul class="sc-project-gallery__list" id="' . esc_attr( $list_id ) . '"' . ( 'slider' === $layout ? ' tabindex="0"' : '' ) . '>';
	foreach ( $ids as $i => $id ) {
		$full = wp_get_attachment_image_url( $id, 'full' );
		if ( ! $full ) {
			continue;
		}
		$alt     = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
		$caption = wp_get_attachment_caption( $id );
		$caption = is_string( $caption ) ? $caption : '';
		/* translators: 1: image number, 2: number of images, 3: project title. */
		$label = sprintf( __( 'Open image %1$d of %2$d: %3$s', 'sanctoria-companion' ), $i + 1, $count, '' !== $alt ? $alt : $title );
		$size  = ( 'grid' === $layout && 0 === $i && $count > 2 ) || 'slider' === $layout || 1 === $count ? 'large' : 'medium_large';
		$html .= '<li class="sc-project-gallery__item">';
		$html .= '<figure class="sc-project-gallery__figure">';
		$html .= '<a class="sc-project-gallery__link" href="' . esc_url( $full ) . '" data-index="' . (int) $i . '" data-caption="' . esc_attr( $caption ) . '" aria-label="' . esc_attr( $label ) . '" aria-haspopup="dialog" data-elementor-open-lightbox="no">';
		$html .= wp_get_attachment_image(
			$id,
			$size,
			false,
			array(
				'class'   => 'sc-project-gallery__img',
				'loading' => 0 === $i ? 'eager' : 'lazy',
				'alt'     => $alt,
			)
		);
		$html .= '</a>';
		if ( '' !== $caption ) {
			$html .= '<figcaption class="sc-project-gallery__caption">' . esc_html( $caption ) . '</figcaption>';
		}
		$html .= '</figure></li>';
	}
	$html .= '</ul></section>';
	return $html;
}

/**
 * Shortcode [sanctoria_project_gallery layout="grid|slider" id=""]: the gallery anywhere.
 *
 * @param array $atts Attributes.
 * @return string
 */
function sanctoria_companion_project_gallery_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'id'     => 0,
			'layout' => '',
		),
		(array) $atts,
		'sanctoria_project_gallery'
	);
	$post = $atts['id'] ? get_post( absint( $atts['id'] ) ) : get_post();
	if ( ! $post || 'sanctoria_portfolio' !== $post->post_type ) {
		return '';
	}
	return sanctoria_companion_portfolio_gallery_html( $post, in_array( $atts['layout'], array( 'grid', 'slider' ), true ) ? $atts['layout'] : '' );
}
add_shortcode( 'sanctoria_project_gallery', 'sanctoria_companion_project_gallery_shortcode' );

/**
 * Project facts under the title: categories, client and project link.
 *
 * @param int|WP_Post $post Project.
 * @return string
 */
function sanctoria_companion_portfolio_facts_html( $post = null ) {
	$post  = get_post( $post );
	$facts = array();
	$terms = get_the_terms( $post, 'sanctoria_portfolio_cat' );
	if ( is_array( $terms ) && $terms ) {
		$links = array();
		foreach ( $terms as $t ) {
			$link    = get_term_link( $t );
			$links[] = is_wp_error( $link ) ? esc_html( $t->name ) : '<a href="' . esc_url( $link ) . '">' . esc_html( $t->name ) . '</a>';
		}
		$facts[] = array( __( 'Category', 'sanctoria-companion' ), implode( ', ', $links ) );
	}
	$client = (string) get_post_meta( $post->ID, 'sanctoria_client', true );
	if ( '' !== $client ) {
		$facts[] = array( __( 'Client', 'sanctoria-companion' ), esc_html( $client ) );
	}
	$url = (string) get_post_meta( $post->ID, 'sanctoria_url', true );
	if ( '' !== $url ) {
		$host    = wp_parse_url( $url, PHP_URL_HOST );
		$facts[] = array( __( 'Project link', 'sanctoria-companion' ), '<a href="' . esc_url( $url ) . '" rel="noopener">' . esc_html( $host ? preg_replace( '/^www\./', '', $host ) : $url ) . '</a>' );
	}
	if ( ! $facts ) {
		return '';
	}
	$html = '<dl class="sc-project-facts">';
	foreach ( $facts as $f ) {
		$html .= '<div class="sc-project-facts__item"><dt>' . esc_html( $f[0] ) . '</dt><dd>' . $f[1] . '</dd></div>';
	}
	return $html . '</dl>';
}

/**
 * Per-project gallery layout meta.
 */
function sanctoria_companion_portfolio_layout_meta() {
	register_post_meta(
		'sanctoria_portfolio',
		'sanctoria_gallery_layout',
		array(
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'description'       => __( 'Project page gallery layout: grid, slider, none, or empty for the site setting', 'sanctoria-companion' ),
			'sanitize_callback' => 'sanctoria_companion_sanitize_gallery_layout',
			'auth_callback'     => function () {
				return current_user_can( 'edit_posts' );
			},
		)
	);
}
add_action( 'init', 'sanctoria_companion_portfolio_layout_meta', 11 );
