<?php
/**
 * Post Types module: Portfolio, Team and Testimonials.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Post types provided by the module.
 *
 * @return array
 */
function sanctoria_companion_post_types() {
	return apply_filters(
		'sanctoria_companion_post_types',
		array(
			'sanctoria_portfolio' => array(
				'slug'     => sanctoria_companion_portfolio_slug(),
				'icon'     => 'dashicons-portfolio',
				'labels'   => array(
					'name'          => __( 'Portfolio', 'sanctoria-companion' ),
					'singular_name' => __( 'Project', 'sanctoria-companion' ),
					'add_new_item'  => __( 'Add New Project', 'sanctoria-companion' ),
					'edit_item'     => __( 'Edit Project', 'sanctoria-companion' ),
					'all_items'     => __( 'All Projects', 'sanctoria-companion' ),
					'not_found'     => __( 'No projects found.', 'sanctoria-companion' ),
				),
				'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields' ),
			),
			'sanctoria_team'      => array(
				'slug'     => 'team',
				'icon'     => 'dashicons-groups',
				'labels'   => array(
					'name'          => __( 'Team', 'sanctoria-companion' ),
					'singular_name' => __( 'Team Member', 'sanctoria-companion' ),
					'add_new_item'  => __( 'Add New Team Member', 'sanctoria-companion' ),
					'edit_item'     => __( 'Edit Team Member', 'sanctoria-companion' ),
					'all_items'     => __( 'All Team Members', 'sanctoria-companion' ),
					'not_found'     => __( 'No team members found.', 'sanctoria-companion' ),
				),
				'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'custom-fields' ),
			),
			'sanctoria_review'    => array(
				'slug'     => 'testimonials',
				'icon'     => 'dashicons-format-quote',
				'labels'   => array(
					'name'          => __( 'Testimonials', 'sanctoria-companion' ),
					'singular_name' => __( 'Testimonial', 'sanctoria-companion' ),
					'add_new_item'  => __( 'Add New Testimonial', 'sanctoria-companion' ),
					'edit_item'     => __( 'Edit Testimonial', 'sanctoria-companion' ),
					'all_items'     => __( 'All Testimonials', 'sanctoria-companion' ),
					'not_found'     => __( 'No testimonials found.', 'sanctoria-companion' ),
				),
				'supports' => array( 'title', 'editor', 'thumbnail', 'page-attributes', 'custom-fields' ),
			),
		)
	);
}

/**
 * Register post types, taxonomy and meta.
 */
function sanctoria_companion_register_post_types() {
	foreach ( sanctoria_companion_post_types() as $type => $args ) {
		register_post_type(
			$type,
			array(
				'labels'        => $args['labels'],
				'public'        => true,
				'show_in_rest'  => true,
				'has_archive'   => true,
				'menu_icon'     => $args['icon'],
				'menu_position' => 21,
				'supports'      => $args['supports'],
				'rewrite'       => array(
					'slug'       => $args['slug'],
					'with_front' => false,
				),
			)
		);
		add_post_type_support( $type, 'elementor' );
	}

	register_taxonomy(
		'sanctoria_portfolio_cat',
		array( 'sanctoria_portfolio' ),
		array(
			'labels'            => array(
				'name'          => __( 'Portfolio Categories', 'sanctoria-companion' ),
				'singular_name' => __( 'Portfolio Category', 'sanctoria-companion' ),
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array(
				'slug'       => 'portfolio-category',
				'with_front' => false,
			),
		)
	);

	$meta = array(
		'sanctoria_team'      => array( 'sanctoria_role' => __( 'Role or job title', 'sanctoria-companion' ) ),
		'sanctoria_review'    => array(
			'sanctoria_role'   => __( 'Role and company', 'sanctoria-companion' ),
			'sanctoria_rating' => __( 'Rating (1 to 5)', 'sanctoria-companion' ),
		),
		'sanctoria_portfolio' => array(
			'sanctoria_client'   => __( 'Client', 'sanctoria-companion' ),
			'sanctoria_url'      => __( 'Project URL', 'sanctoria-companion' ),
			'sanctoria_link_url' => __( 'Custom link URL: grids link here instead of the project page', 'sanctoria-companion' ),
			'sanctoria_gallery'  => __( 'Project gallery: image attachment IDs in display order (REST and import use; the Details box has a visual picker)', 'sanctoria-companion' ),
		),
	);
	register_post_meta(
		'sanctoria_portfolio',
		'sanctoria_featured',
		array(
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'description'       => __( 'Featured project ("1" or empty), for Portfolio grids set to "Featured only"', 'sanctoria-companion' ),
			'sanitize_callback' => 'sanctoria_companion_sanitize_featured',
			'auth_callback'     => function () {
				return current_user_can( 'edit_posts' );
			},
		)
	);
	foreach ( $meta as $type => $fields ) {
		foreach ( $fields as $key => $label ) {
			register_post_meta(
				$type,
				$key,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'description'       => $label,
					'sanitize_callback' => in_array( $key, array( 'sanctoria_url', 'sanctoria_link_url' ), true ) ? 'esc_url_raw' : ( 'sanctoria_gallery' === $key ? 'sanctoria_companion_sanitize_gallery' : 'sanitize_text_field' ),
					'auth_callback'     => function () {
						return current_user_can( 'edit_posts' );
					},
				)
			);
		}
	}
}
add_action( 'init', 'sanctoria_companion_register_post_types' );

/**
 * Archive templates: the theme wins when it has archive-{type}.php or
 * taxonomy-sanctoria_portfolio_cat.php (or the older taxonomy-portfolio_category.php); otherwise the plugin's templates are used,
 * and they load the theme's header, footer and sidebar.
 *
 * @param string $template Template path.
 * @return string
 */
function sanctoria_companion_archive_template( $template ) {
	$types = array_keys( sanctoria_companion_post_types() );
	if ( is_post_type_archive( $types ) ) {
		$type = get_query_var( 'post_type' );
		$type = is_array( $type ) ? reset( $type ) : $type;
		if ( ! locate_template( array( 'archive-' . $type . '.php' ) ) ) {
			return SANCTORIA_COMPANION_DIR . 'templates/archive-cpt.php';
		}
	} elseif ( is_tax( 'sanctoria_portfolio_cat' ) && ! locate_template( array( 'taxonomy-sanctoria_portfolio_cat.php', 'taxonomy-portfolio_category.php' ) ) ) {
		return SANCTORIA_COMPANION_DIR . 'templates/archive-cpt.php';
	}
	return $template;
}
add_filter( 'template_include', 'sanctoria_companion_archive_template', 20 );

/**
 * Show more items per archive page for the grid layouts.
 *
 * @param WP_Query $query Query.
 */
function sanctoria_companion_archive_query( $query ) {
	if ( ! is_admin() && $query->is_main_query() && ( $query->is_post_type_archive( array_keys( sanctoria_companion_post_types() ) ) || $query->is_tax( 'sanctoria_portfolio_cat' ) ) ) {
		$query->set( 'posts_per_page', (int) apply_filters( 'sanctoria_companion_archive_per_page', 12 ) );
		if ( ! $query->is_post_type_archive( 'sanctoria_portfolio' ) && ! $query->is_tax() ) {
			$query->set( 'orderby', 'menu_order date' );
			$query->set( 'order', 'ASC' );
		}
	}
}
add_action( 'pre_get_posts', 'sanctoria_companion_archive_query' );

/**
 * Front-end styles for grids, only when a grid is printed.
 */
function sanctoria_companion_grid_style() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	wp_enqueue_style( 'sanctoria-companion-grid', SANCTORIA_COMPANION_URL . 'assets/css/grid.css', array(), SANCTORIA_COMPANION_VERSION );
}

/**
 * Register the grid stylesheet early so archives can enqueue it in the head.
 */
function sanctoria_companion_maybe_enqueue_grid() {
	if ( is_post_type_archive( array_keys( sanctoria_companion_post_types() ) ) || is_tax( 'sanctoria_portfolio_cat' ) ) {
		sanctoria_companion_grid_style();
	}
}
add_action( 'wp_enqueue_scripts', 'sanctoria_companion_maybe_enqueue_grid' );

/**
 * Render one card.
 *
 * @param WP_Post $post Post.
 * @return string
 */
function sanctoria_companion_card( $post ) {
	$type = get_post_type( $post );
	$html = '<article class="sc-card sc-card--' . esc_attr( str_replace( 'sanctoria_', '', $type ) ) . '">';

	if ( 'sanctoria_review' === $type ) {
		$rating = (int) get_post_meta( $post->ID, 'sanctoria_rating', true );
		if ( $rating > 0 ) {
			/* translators: %d: rating out of 5. */
			$html .= '<p class="sc-card__rating" aria-label="' . esc_attr( sprintf( __( 'Rated %d out of 5', 'sanctoria-companion' ), min( 5, $rating ) ) ) . '">' . esc_html( str_repeat( '★', min( 5, $rating ) ) ) . '</p>';
		}
		$html .= '<blockquote class="sc-card__quote">' . wp_kses_post( wpautop( get_post_field( 'post_content', $post ) ) ) . '</blockquote>';
		$html .= '<p class="sc-card__name">' . esc_html( get_the_title( $post ) ) . '</p>';
		$role  = get_post_meta( $post->ID, 'sanctoria_role', true );
		if ( $role ) {
			$html .= '<p class="sc-card__meta">' . esc_html( $role ) . '</p>';
		}
		return $html . '</article>';
	}

	$link = 'sanctoria_portfolio' === $type ? sanctoria_companion_portfolio_link( $post ) : get_permalink( $post );
	if ( has_post_thumbnail( $post ) ) {
		$html .= '<a class="sc-card__media" href="' . esc_url( $link ) . '" tabindex="-1" aria-hidden="true">' . get_the_post_thumbnail( $post, 'large', array( 'loading' => 'lazy' ) ) . '</a>';
	}
	$html .= '<h3 class="sc-card__title"><a href="' . esc_url( $link ) . '">' . esc_html( get_the_title( $post ) ) . '</a></h3>';
	if ( 'sanctoria_team' === $type ) {
		$role = get_post_meta( $post->ID, 'sanctoria_role', true );
		if ( $role ) {
			$html .= '<p class="sc-card__meta">' . esc_html( $role ) . '</p>';
		}
	} else {
		$terms = get_the_terms( $post, 'sanctoria_portfolio_cat' );
		if ( $terms && ! is_wp_error( $terms ) ) {
			$html .= '<p class="sc-card__meta">' . esc_html( implode( ', ', wp_list_pluck( $terms, 'name' ) ) ) . '</p>';
		}
	}
	return $html . '</article>';
}

/**
 * Grid shortcode renderer.
 *
 * @param string $type Post type.
 * @param array  $atts Attributes.
 * @return string
 */
function sanctoria_companion_grid_shortcode( $type, $atts ) {
	$atts = shortcode_atts(
		array(
			'limit'    => 6,
			'columns'  => 3,
			'category' => '',
		),
		$atts
	);
	$args = array(
		'post_type'           => $type,
		'posts_per_page'      => max( 1, min( 48, absint( $atts['limit'] ) ) ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);
	if ( 'sanctoria_portfolio' !== $type ) {
		$args['orderby'] = 'menu_order date';
		$args['order']   = 'ASC';
	}
	if ( 'sanctoria_portfolio' === $type && '' !== $atts['category'] ) {
		$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Optional, bounded by limit.
			array(
				'taxonomy' => 'sanctoria_portfolio_cat',
				'field'    => 'slug',
				'terms'    => array_map( 'sanitize_title', explode( ',', $atts['category'] ) ),
			),
		);
	}
	$posts = get_posts( $args );
	if ( ! $posts ) {
		return '';
	}
	sanctoria_companion_grid_style();
	$cols = max( 1, min( 4, absint( $atts['columns'] ) ) );
	$html = '<div class="sc-grid" style="--sc-columns:' . esc_attr( $cols ) . '">';
	foreach ( $posts as $post ) {
		$html .= sanctoria_companion_card( $post );
	}
	return $html . '</div>';
}

add_shortcode(
	'sanctoria_portfolio',
	function ( $atts ) {
		return sanctoria_companion_grid_shortcode( 'sanctoria_portfolio', (array) $atts );
	}
);
add_shortcode(
	'sanctoria_team',
	function ( $atts ) {
		return sanctoria_companion_grid_shortcode( 'sanctoria_team', (array) $atts );
	}
);
add_shortcode(
	'sanctoria_testimonials',
	function ( $atts ) {
		return sanctoria_companion_grid_shortcode( 'sanctoria_review', (array) $atts );
	}
);

/**
 * Simple meta box for the extra fields (the block editor also exposes them through REST).
 */
function sanctoria_companion_meta_boxes() {
	$fields = sanctoria_companion_meta_fields();
	foreach ( array_keys( $fields ) as $type ) {
		add_meta_box( 'sanctoria-details', __( 'Details', 'sanctoria-companion' ), 'sanctoria_companion_meta_box', $type, 'side' );
	}
}
add_action( 'add_meta_boxes', 'sanctoria_companion_meta_boxes' );

/**
 * Meta fields per post type.
 *
 * @return array
 */
function sanctoria_companion_meta_fields() {
	return array(
		'sanctoria_portfolio' => array(
			'sanctoria_client'   => __( 'Client', 'sanctoria-companion' ),
			'sanctoria_url'      => __( 'Project URL', 'sanctoria-companion' ),
			'sanctoria_link_url' => __( 'Custom link URL', 'sanctoria-companion' ),
		),
		'sanctoria_team'      => array( 'sanctoria_role' => __( 'Role or job title', 'sanctoria-companion' ) ),
		'sanctoria_review'    => array(
			'sanctoria_role'   => __( 'Role and company', 'sanctoria-companion' ),
			'sanctoria_rating' => __( 'Rating (1 to 5)', 'sanctoria-companion' ),
		),
	);
}

/**
 * Meta box markup.
 *
 * @param WP_Post $post Post.
 */
function sanctoria_companion_meta_box( $post ) {
	$fields = sanctoria_companion_meta_fields();
	wp_nonce_field( 'sanctoria_companion_meta', 'sanctoria_companion_meta_nonce' );
	foreach ( $fields[ $post->post_type ] as $key => $label ) {
		$is_url = in_array( $key, array( 'sanctoria_url', 'sanctoria_link_url' ), true );
		printf(
			'<p><label for="%1$s">%2$s</label><input type="%4$s" class="widefat" id="%1$s" name="%1$s" value="%3$s"%5$s></p>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( get_post_meta( $post->ID, $key, true ) ),
			$is_url ? 'url' : ( 'sanctoria_rating' === $key ? 'number' : 'text' ),
			'sanctoria_rating' === $key ? ' min="1" max="5"' : ( 'sanctoria_link_url' === $key ? ' aria-describedby="sanctoria_link_url_help" placeholder="https://"' : '' )
		);
		if ( 'sanctoria_link_url' === $key ) {
			echo '<p class="description" id="sanctoria_link_url_help">' . esc_html__( 'Optional. Portfolio grids link to this address (for example a case study page) instead of the project page.', 'sanctoria-companion' ) . '</p>';
		}
	}
	if ( 'sanctoria_portfolio' === $post->post_type ) {
		printf(
			'<p><input type="hidden" name="sanctoria_featured_present" value="1"><label for="sanctoria_featured"><input type="checkbox" id="sanctoria_featured" name="sanctoria_featured" value="1" aria-describedby="sanctoria_featured_help"%1$s> %2$s</label></p><p class="description" id="sanctoria_featured_help">%3$s</p>',
			checked( '1', (string) get_post_meta( $post->ID, 'sanctoria_featured', true ), false ),
			esc_html__( 'Featured', 'sanctoria-companion' ),
			esc_html__( 'Shown in Portfolio grids set to "Featured only".', 'sanctoria-companion' )
		);
		sanctoria_companion_gallery_meta_box( $post );
	}
}

/**
 * Featured flag: "1" or empty.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function sanctoria_companion_sanitize_featured( $value ) {
	return in_array( $value, array( '1', 1, true, 'yes', 'on' ), true ) ? '1' : '';
}

/**
 * Save meta box values.
 *
 * @param int $post_id Post ID.
 */
function sanctoria_companion_save_meta( $post_id ) {
	if ( ! isset( $_POST['sanctoria_companion_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['sanctoria_companion_meta_nonce'] ) ), 'sanctoria_companion_meta' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$fields = sanctoria_companion_meta_fields();
	$type   = get_post_type( $post_id );
	if ( ! isset( $fields[ $type ] ) ) {
		return;
	}
	foreach ( array_keys( $fields[ $type ] ) as $key ) {
		if ( ! isset( $_POST[ $key ] ) ) {
			continue;
		}
		$raw   = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
		$value = in_array( $key, array( 'sanctoria_url', 'sanctoria_link_url' ), true ) ? esc_url_raw( $raw ) : ( 'sanctoria_rating' === $key ? (string) max( 0, min( 5, absint( $raw ) ) ) : $raw );
		update_post_meta( $post_id, $key, $value );
	}
	if ( 'sanctoria_portfolio' === $type && isset( $_POST['sanctoria_featured_present'] ) ) {
		if ( isset( $_POST['sanctoria_featured'] ) && '1' === sanctoria_companion_sanitize_featured( sanitize_text_field( wp_unslash( $_POST['sanctoria_featured'] ) ) ) ) {
			update_post_meta( $post_id, 'sanctoria_featured', '1' );
		} else {
			delete_post_meta( $post_id, 'sanctoria_featured' );
		}
	}
}
add_action( 'save_post', 'sanctoria_companion_save_meta' );

/**
 * Projects list: "Featured" column.
 *
 * @param array $columns Columns.
 * @return array
 */
function sanctoria_companion_portfolio_columns( $columns ) {
	$out = array();
	foreach ( $columns as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'title' === $key ) {
			$out['sanctoria_featured'] = __( 'Featured', 'sanctoria-companion' );
		}
	}
	if ( ! isset( $out['sanctoria_featured'] ) ) {
		$out['sanctoria_featured'] = __( 'Featured', 'sanctoria-companion' );
	}
	return $out;
}
add_filter( 'manage_sanctoria_portfolio_posts_columns', 'sanctoria_companion_portfolio_columns' );

/**
 * Projects list: "Featured" cell.
 *
 * @param string $column  Column.
 * @param int    $post_id Post ID.
 */
function sanctoria_companion_portfolio_column( $column, $post_id ) {
	if ( 'sanctoria_featured' !== $column ) {
		return;
	}
	if ( '1' === (string) get_post_meta( $post_id, 'sanctoria_featured', true ) ) {
		echo '<span class="dashicons dashicons-star-filled" aria-hidden="true" style="color:#8c6a22"></span><span class="screen-reader-text">' . esc_html__( 'Featured', 'sanctoria-companion' ) . '</span>';
	} else {
		echo '<span class="dashicons dashicons-star-empty" aria-hidden="true" style="color:#a7aaad"></span><span class="screen-reader-text">' . esc_html__( 'Not featured', 'sanctoria-companion' ) . '</span>';
	}
}
add_action( 'manage_sanctoria_portfolio_posts_custom_column', 'sanctoria_companion_portfolio_column', 10, 2 );

/**
 * Projects list: narrow column.
 *
 * @param string $hook Admin page hook.
 */
function sanctoria_companion_portfolio_column_css( $hook ) {
	if ( 'edit.php' !== $hook ) {
		return;
	}
	$screen = get_current_screen();
	if ( $screen && 'edit-sanctoria_portfolio' === $screen->id ) {
		wp_register_style( 'sanctoria-companion-portfolio-list', false, array(), SANCTORIA_COMPANION_VERSION );
		wp_enqueue_style( 'sanctoria-companion-portfolio-list' );
		wp_add_inline_style( 'sanctoria-companion-portfolio-list', '.column-sanctoria_featured{width:5.5em;text-align:center}' );
	}
}
add_action( 'admin_enqueue_scripts', 'sanctoria_companion_portfolio_column_css' );

/**
 * Portfolio address base (archive and single projects). Default "portfolio";
 * changed under Settings > Permalinks or with the sanctoria_portfolio_slug filter.
 *
 * @return string
 */
function sanctoria_companion_portfolio_slug() {
	$saved = (string) get_option( 'sanctoria_portfolio_slug', '' );
	$slug  = '' !== $saved ? $saved : 'portfolio';
	/**
	 * Filter the Portfolio address base.
	 *
	 * @param string $slug Slug, default "portfolio".
	 */
	$slug = sanitize_title( (string) apply_filters( 'sanctoria_portfolio_slug', $slug ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Documented public hook name.
	return '' !== $slug ? $slug : 'portfolio';
}

/**
 * Flush rewrite rules once when the Portfolio slug changes (from the setting or the filter).
 */
function sanctoria_companion_portfolio_maybe_flush() {
	if ( ! post_type_exists( 'sanctoria_portfolio' ) ) {
		return;
	}
	$slug    = sanctoria_companion_portfolio_slug();
	$flushed = get_option( 'sanctoria_portfolio_slug_flushed', null );
	if ( null === $flushed && 'portfolio' === $slug ) {
		// Existing sites already have the default rules: just remember them.
		add_option( 'sanctoria_portfolio_slug_flushed', $slug, '', true );
		return;
	}
	if ( $flushed !== $slug ) {
		flush_rewrite_rules( false );
		update_option( 'sanctoria_portfolio_slug_flushed', $slug, true );
	}
}
add_action( 'init', 'sanctoria_companion_portfolio_maybe_flush', 99 );

/**
 * Settings > Permalinks: "Portfolio base" field.
 */
function sanctoria_companion_portfolio_slug_field() {
	add_settings_field(
		'sanctoria_portfolio_slug',
		__( 'Portfolio base', 'sanctoria-companion' ),
		'sanctoria_companion_portfolio_slug_input',
		'permalink',
		'optional'
	);
}
add_action( 'admin_init', 'sanctoria_companion_portfolio_slug_field' );

/**
 * Field markup.
 */
function sanctoria_companion_portfolio_slug_input() {
	$filtered = has_filter( 'sanctoria_portfolio_slug' );
	printf(
		'<input name="sanctoria_portfolio_slug" id="sanctoria_portfolio_slug" type="text" class="regular-text code" value="%1$s" placeholder="portfolio" aria-describedby="sanctoria-portfolio-slug-help"%2$s>',
		esc_attr( $filtered ? sanctoria_companion_portfolio_slug() : (string) get_option( 'sanctoria_portfolio_slug', '' ) ),
		$filtered ? ' readonly' : ''
	);
	echo '<p class="description" id="sanctoria-portfolio-slug-help">';
	/* translators: %s: example address. */
	echo esc_html( sprintf( __( 'Address of the Portfolio archive and projects, for example %s. Leave empty for "portfolio".', 'sanctoria-companion' ), home_url( '/' . sanctoria_companion_portfolio_slug() . '/' ) ) );
	if ( $filtered ) {
		echo ' ' . esc_html__( 'Set in code with the sanctoria_portfolio_slug filter.', 'sanctoria-companion' );
	}
	echo '</p>';
}

/**
 * Save the field (Settings > Permalinks has no options.php round trip).
 */
function sanctoria_companion_portfolio_slug_save() {
	if ( ! isset( $_POST['sanctoria_portfolio_slug'], $_POST['_wpnonce'] ) || ! current_user_can( 'manage_options' ) || has_filter( 'sanctoria_portfolio_slug' ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_wpnonce'] ) ), 'update-permalink' ) ) {
		return;
	}
	$slug = sanitize_title( wp_unslash( $_POST['sanctoria_portfolio_slug'] ) );
	$slug = 'portfolio' === $slug ? '' : $slug;
	if ( (string) get_option( 'sanctoria_portfolio_slug', '' ) === $slug ) {
		return;
	}
	update_option( 'sanctoria_portfolio_slug', $slug, true );
	// Register again with the new base so the flush on this screen uses it.
	sanctoria_companion_register_post_types();
	flush_rewrite_rules( false );
	update_option( 'sanctoria_portfolio_slug_flushed', sanctoria_companion_portfolio_slug(), true );
}
add_action( 'load-options-permalink.php', 'sanctoria_companion_portfolio_slug_save' );

/**
 * Warn when a published page uses the Portfolio address (the archive takes it over).
 */
function sanctoria_companion_portfolio_slug_notice() {
	if ( ! current_user_can( 'manage_options' ) || ! post_type_exists( 'sanctoria_portfolio' ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'options-permalink', 'edit-sanctoria_portfolio', 'edit-page' ), true ) ) {
		return;
	}
	$slug = sanctoria_companion_portfolio_slug();
	$page = get_page_by_path( $slug, OBJECT, 'page' );
	if ( ! $page || 'publish' !== $page->post_status ) {
		return;
	}
	echo '<div class="notice notice-warning"><p>';
	printf(
		/* translators: 1: page title, 2: address, 3: link to Settings > Permalinks. */
		esc_html__( 'The page "%1$s" uses the same address as the Portfolio archive (%2$s), so visitors see the archive instead of the page. Rename the page\'s slug or change the Portfolio base in %3$s.', 'sanctoria-companion' ),
		esc_html( get_the_title( $page ) ),
		'<code>' . esc_html( '/' . $slug . '/' ) . '</code>', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		'<a href="' . esc_url( admin_url( 'options-permalink.php' ) ) . '">' . esc_html__( 'Settings > Permalinks', 'sanctoria-companion' ) . '</a>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	);
	echo '</p></div>';
}
add_action( 'admin_notices', 'sanctoria_companion_portfolio_slug_notice' );

/**
 * Where a project card links: its custom link URL when set, else the project page.
 *
 * @param int|WP_Post $post Project.
 * @return string
 */
function sanctoria_companion_portfolio_link( $post ) {
	$post   = get_post( $post );
	$custom = $post ? (string) get_post_meta( $post->ID, 'sanctoria_link_url', true ) : '';
	$link   = '' !== $custom ? $custom : (string) get_permalink( $post );
	/**
	 * Filter the address a portfolio card links to.
	 *
	 * @param string  $link   URL.
	 * @param WP_Post $post   Project.
	 * @param string  $custom Custom link URL ('' when not set).
	 */
	return (string) apply_filters( 'sanctoria_companion_portfolio_link', $link, $post, $custom );
}

/**
 * Gallery meta: comma-separated image attachment IDs.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function sanctoria_companion_sanitize_gallery( $value ) {
	$ids = array_filter( array_map( 'absint', preg_split( '/[\s,]+/', (string) $value ) ) );
	return implode( ',', array_values( array_unique( $ids ) ) );
}

/**
 * Project gallery image IDs (only existing images).
 *
 * @param int|WP_Post $post Project.
 * @return int[]
 */
function sanctoria_companion_portfolio_gallery( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return array();
	}
	$ids = array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $post->ID, 'sanctoria_gallery', true ) ) ) );
	return array_values(
		array_filter(
			$ids,
			function ( $id ) {
				return wp_attachment_is_image( $id );
			}
		)
	);
}

/**
 * "Project gallery" meta box.
 */
function sanctoria_companion_gallery_meta_box_add() {
	add_meta_box( 'sanctoria-gallery', __( 'Project gallery', 'sanctoria-companion' ), 'sanctoria_companion_gallery_meta_box', 'sanctoria_portfolio', 'side', 'low' );
}
// The gallery picker now lives in the Details box (see sanctoria_companion_meta_box()).

/**
 * Meta box markup.
 *
 * @param WP_Post $post Project.
 */
function sanctoria_companion_gallery_meta_box( $post ) {
	wp_enqueue_media();
	wp_enqueue_script( 'sanctoria-gallery-meta', SANCTORIA_COMPANION_URL . 'assets/js/gallery-meta.js', array( 'media-editor' ), SANCTORIA_COMPANION_VERSION, true );
	wp_enqueue_style( 'sanctoria-gallery-meta', SANCTORIA_COMPANION_URL . 'assets/css/gallery-meta.css', array(), SANCTORIA_COMPANION_VERSION );
	wp_localize_script(
		'sanctoria-gallery-meta',
		'sanctoriaGalleryMeta',
		array(
			'frameTitle' => __( 'Project gallery', 'sanctoria-companion' ),
			'button'     => __( 'Add to gallery', 'sanctoria-companion' ),
			/* translators: %d: image position. */
			'image'      => __( 'Image %d', 'sanctoria-companion' ),
			'remove'     => __( 'Remove', 'sanctoria-companion' ),
			'earlier'    => __( 'Move earlier', 'sanctoria-companion' ),
			'later'      => __( 'Move later', 'sanctoria-companion' ),
			/* translators: 1: image position, 2: number of images. */
			'moved'      => __( 'Moved to position %1$d of %2$d.', 'sanctoria-companion' ),
			'removed'    => __( 'Image removed.', 'sanctoria-companion' ),
			/* translators: %d: number of images added. */
			'added'      => __( '%d images added.', 'sanctoria-companion' ),
			'cleared'    => __( 'All images removed.', 'sanctoria-companion' ),
			'add'        => __( 'Add images', 'sanctoria-companion' ),
			'addMore'    => __( 'Add more images', 'sanctoria-companion' ),
		)
	);
	$ids = sanctoria_companion_portfolio_gallery( $post );
	wp_nonce_field( 'sanctoria_companion_gallery', 'sanctoria_companion_gallery_nonce' );
	echo '<div class="sanctoria-gallery-meta">';
	echo '<p class="sanctoria-gallery-meta__label" id="sanctoria-gallery-label"><strong>' . esc_html__( 'Project gallery', 'sanctoria-companion' ) . '</strong></p>';
	echo '<input type="hidden" name="sanctoria_gallery" value="' . esc_attr( implode( ',', $ids ) ) . '">';
	echo '<ul class="sanctoria-gallery-meta__list" aria-labelledby="sanctoria-gallery-label" aria-describedby="sanctoria-gallery-help">';
	foreach ( $ids as $i => $id ) {
		echo '<li class="sanctoria-gallery-meta__item" data-id="' . (int) $id . '">' . wp_get_attachment_image( $id, 'thumbnail', false, array( 'alt' => '' ) ) . '</li>';
	}
	echo '</ul>';
	echo '<p class="description" id="sanctoria-gallery-help">' . esc_html__( 'Shown with the featured image on the project page and in Portfolio Grid lightboxes. Drag images to reorder them, or focus an image and use the arrow keys; Delete removes it.', 'sanctoria-companion' ) . '</p>';
	echo '<p><button type="button" class="button sanctoria-gallery-meta__edit">' . esc_html( $ids ? __( 'Add more images', 'sanctoria-companion' ) : __( 'Add images', 'sanctoria-companion' ) ) . '</button> ';
	echo '<button type="button" class="button-link sanctoria-gallery-meta__clear"' . ( $ids ? '' : ' hidden' ) . '>' . esc_html__( 'Remove all', 'sanctoria-companion' ) . '</button></p>';
	echo '<p class="screen-reader-text sanctoria-gallery-meta__status" role="status" aria-live="polite"></p>';
	$layout = (string) get_post_meta( $post->ID, 'sanctoria_gallery_layout', true );
	echo '<p><label for="sanctoria_gallery_layout">' . esc_html__( 'Project page gallery', 'sanctoria-companion' ) . '</label><select class="widefat" id="sanctoria_gallery_layout" name="sanctoria_gallery_layout">';
	foreach (
		array(
			''       => __( 'Site default (Customizer)', 'sanctoria-companion' ),
			'grid'   => __( 'Grid', 'sanctoria-companion' ),
			'slider' => __( 'Slider', 'sanctoria-companion' ),
			'none'   => __( 'Hide the gallery', 'sanctoria-companion' ),
		) as $value => $label
	) {
		echo '<option value="' . esc_attr( $value ) . '"' . selected( $layout, $value, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select></p>';
	echo '</div>';
}

/**
 * Save the gallery.
 *
 * @param int $post_id Post ID.
 */
function sanctoria_companion_gallery_save( $post_id ) {
	if ( ! isset( $_POST['sanctoria_companion_gallery_nonce'], $_POST['sanctoria_gallery'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['sanctoria_companion_gallery_nonce'] ) ), 'sanctoria_companion_gallery' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) || 'sanctoria_portfolio' !== get_post_type( $post_id ) ) {
		return;
	}
	if ( isset( $_POST['sanctoria_gallery_layout'] ) ) {
		$layout = sanctoria_companion_sanitize_gallery_layout( sanitize_key( wp_unslash( $_POST['sanctoria_gallery_layout'] ) ) );
		if ( '' === $layout ) {
			delete_post_meta( $post_id, 'sanctoria_gallery_layout' );
		} else {
			update_post_meta( $post_id, 'sanctoria_gallery_layout', $layout );
		}
	}
	$value = sanctoria_companion_sanitize_gallery( sanitize_text_field( wp_unslash( $_POST['sanctoria_gallery'] ) ) );
	if ( '' === $value ) {
		delete_post_meta( $post_id, 'sanctoria_gallery' );
	} else {
		update_post_meta( $post_id, 'sanctoria_gallery', $value );
	}
}
add_action( 'save_post', 'sanctoria_companion_gallery_save' );
require_once __DIR__ . '/portfolio-single.php';
