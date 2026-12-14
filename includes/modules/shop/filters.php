<?php
/**
 * Shop filters: category, price and availability filters above the product grid on shop
 * and product archive pages. Works as a normal form without JavaScript; with JavaScript the
 * results update in place (no page reload) and the URL stays in sync.
 *
 * Add-ons register more filters through the sanctoria_companion_shop_filters filter.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether filters show on this request.
 *
 * @return bool
 */
function sanctoria_companion_filters_active() {
	if ( ! sanctoria_companion_shop_available() || ! sanctoria_companion_shop_setting( 'filters' ) ) {
		return false;
	}
	return is_shop() || is_product_taxonomy();
}

/**
 * Read a filter value from the query string (read-only display/query use, no state change).
 *
 * @param string $key Parameter.
 * @return string[] Sanitized values (comma lists and arrays both accepted).
 */
function sanctoria_companion_filter_values( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only product filter.
	if ( ! isset( $_GET[ $key ] ) ) {
		return array();
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized below.
	$raw = wp_unslash( $_GET[ $key ] );
	$raw = is_array( $raw ) ? $raw : explode( ',', (string) $raw );
	return array_values( array_filter( array_map( 'sanitize_title', array_map( 'strval', $raw ) ) ) );
}

/**
 * Price filter values (WooCommerce reads min_price and max_price itself).
 *
 * @return array{0: string, 1: string}
 */
function sanctoria_companion_filter_prices() {
	$out = array( '', '' );
	foreach ( array( 'min_price', 'max_price' ) as $i => $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only product filter.
		if ( isset( $_GET[ $key ] ) && is_numeric( $_GET[ $key ] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Numeric check above; cast below.
			$out[ $i ] = (string) max( 0, (float) wp_unslash( $_GET[ $key ] ) );
		}
	}
	return $out;
}

/**
 * Lowest and highest product price in the store (for placeholders), cached.
 *
 * @return array{0: float, 1: float}
 */
function sanctoria_companion_filter_price_range() {
	$range = get_transient( 'sanctoria_companion_price_range' );
	if ( is_array( $range ) ) {
		return $range;
	}
	global $wpdb;
	$row   = $wpdb->get_row( "SELECT MIN( min_price ) AS lo, MAX( max_price ) AS hi FROM {$wpdb->wc_product_meta_lookup} l INNER JOIN {$wpdb->posts} p ON p.ID = l.product_id WHERE p.post_status = 'publish' AND p.post_type = 'product'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Aggregate over WooCommerce's lookup table, cached in a transient.
	$range = array( $row ? floor( (float) $row->lo ) : 0, $row ? ceil( (float) $row->hi ) : 0 );
	set_transient( 'sanctoria_companion_price_range', $range, DAY_IN_SECONDS );
	return $range;
}

/**
 * Forget the cached price range when products change.
 */
function sanctoria_companion_filter_flush_range() {
	delete_transient( 'sanctoria_companion_price_range' );
}
add_action( 'woocommerce_update_product', 'sanctoria_companion_filter_flush_range' );
add_action( 'woocommerce_new_product', 'sanctoria_companion_filter_flush_range' );

/**
 * Registered filters.
 *
 * Each filter: label, render (callable, prints the panel contents), query (callable, receives
 * the WP_Query; optional), active (callable returning the number of selected values), group
 * (bool: shown as a drop-down panel; false prints the control inline), priority.
 *
 * @return array
 */
function sanctoria_companion_shop_filters() {
	$filters = array(
		'cat'   => array(
			'label'    => __( 'Category', 'sanctoria-companion' ),
			'render'   => 'sanctoria_companion_filter_render_cat',
			'query'    => 'sanctoria_companion_filter_query_cat',
			'active'   => function () {
				return count( sanctoria_companion_filter_values( 'sanctoria_cat' ) );
			},
			'group'    => true,
			'priority' => 10,
		),
		'price' => array(
			'label'    => __( 'Price', 'sanctoria-companion' ),
			'render'   => 'sanctoria_companion_filter_render_price',
			'active'   => function () {
				return count( array_filter( sanctoria_companion_filter_prices(), 'strlen' ) ) ? 1 : 0;
			},
			'group'    => true,
			'priority' => 20,
		),
		'stock' => array(
			'label'    => __( 'In stock only', 'sanctoria-companion' ),
			'render'   => 'sanctoria_companion_filter_render_stock',
			'query'    => 'sanctoria_companion_filter_query_stock',
			'active'   => function () {
				return sanctoria_companion_filter_values( 'sanctoria_stock' ) ? 1 : 0;
			},
			'group'    => false,
			'priority' => 90,
		),
	);
	/**
	 * Filter the shop filters.
	 *
	 * @param array $filters Filters keyed by id.
	 */
	$filters = apply_filters( 'sanctoria_companion_shop_filters', $filters );
	uasort(
		$filters,
		function ( $a, $b ) {
			return ( isset( $a['priority'] ) ? $a['priority'] : 50 ) - ( isset( $b['priority'] ) ? $b['priority'] : 50 );
		}
	);
	return $filters;
}

/**
 * Category checkboxes (nested).
 */
function sanctoria_companion_filter_render_cat() {
	$selected = sanctoria_companion_filter_values( 'sanctoria_cat' );
	$terms    = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'orderby'    => 'name',
		)
	);
	if ( is_wp_error( $terms ) || ! $terms ) {
		return;
	}
	$by_parent = array();
	foreach ( $terms as $t ) {
		if ( 'uncategorized' === $t->slug && count( $terms ) > 1 ) {
			continue;
		}
		$by_parent[ $t->parent ][] = $t;
	}
	$walk = function ( $parent_id ) use ( &$walk, $by_parent, $selected ) {
		if ( empty( $by_parent[ $parent_id ] ) ) {
			return;
		}
		echo '<ul class="sc-filter__list">';
		foreach ( $by_parent[ $parent_id ] as $t ) {
			printf(
				'<li><label class="sc-check"><input type="checkbox" name="sanctoria_cat[]" value="%1$s" %2$s> <span>%3$s</span> <span class="sc-check__count">(%4$d)</span></label>',
				esc_attr( $t->slug ),
				checked( in_array( $t->slug, $selected, true ), true, false ),
				esc_html( $t->name ),
				(int) $t->count
			);
			$walk( $t->term_id );
			echo '</li>';
		}
		echo '</ul>';
	};
	$walk( 0 );
}

/**
 * Price inputs.
 */
function sanctoria_companion_filter_render_price() {
	list( $min, $max ) = sanctoria_companion_filter_prices();
	list( $lo, $hi )   = sanctoria_companion_filter_price_range();
	$symbol            = html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
	echo '<div class="sc-price">';
	printf(
		'<label class="sc-price__field"><span>%1$s</span><span class="sc-price__input"><span aria-hidden="true">%2$s</span><input type="number" name="min_price" inputmode="decimal" min="0" step="1" value="%3$s" placeholder="%4$s"></span></label>',
		esc_html__( 'Min price', 'sanctoria-companion' ),
		esc_html( $symbol ),
		esc_attr( $min ),
		esc_attr( (string) $lo )
	);
	printf(
		'<label class="sc-price__field"><span>%1$s</span><span class="sc-price__input"><span aria-hidden="true">%2$s</span><input type="number" name="max_price" inputmode="decimal" min="0" step="1" value="%3$s" placeholder="%4$s"></span></label>',
		esc_html__( 'Max price', 'sanctoria-companion' ),
		esc_html( $symbol ),
		esc_attr( $max ),
		esc_attr( (string) $hi )
	);
	echo '</div>';
}

/**
 * In-stock checkbox.
 */
function sanctoria_companion_filter_render_stock() {
	printf(
		'<label class="sc-check sc-filter--inline"><input type="checkbox" name="sanctoria_stock" value="1" %1$s> <span>%2$s</span></label>',
		checked( (bool) sanctoria_companion_filter_values( 'sanctoria_stock' ), true, false ),
		esc_html__( 'In stock only', 'sanctoria-companion' )
	);
}

/**
 * Category query.
 *
 * @param WP_Query $q Query.
 */
function sanctoria_companion_filter_query_cat( $q ) {
	$cats = sanctoria_companion_filter_values( 'sanctoria_cat' );
	if ( $cats ) {
		$tax   = (array) $q->get( 'tax_query' );
		$tax[] = array(
			'taxonomy'         => 'product_cat',
			'field'            => 'slug',
			'terms'            => $cats,
			'include_children' => true,
		);
		$q->set( 'tax_query', $tax ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Product filtering.
	}
}

/**
 * Availability query.
 *
 * @param WP_Query $q Query.
 */
function sanctoria_companion_filter_query_stock( $q ) {
	if ( sanctoria_companion_filter_values( 'sanctoria_stock' ) ) {
		$tax   = (array) $q->get( 'tax_query' );
		$tax[] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => array( 'outofstock' ),
			'operator' => 'NOT IN',
		);
		$q->set( 'tax_query', $tax ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Product filtering.
	}
}

/**
 * Apply the filters to the main product query.
 *
 * @param WP_Query $q Query.
 */
function sanctoria_companion_filters_query( $q ) {
	if ( ! sanctoria_companion_shop_setting( 'filters' ) ) {
		return;
	}
	foreach ( sanctoria_companion_shop_filters() as $filter ) {
		if ( ! empty( $filter['query'] ) && is_callable( $filter['query'] ) ) {
			call_user_func( $filter['query'], $q );
		}
	}
}
add_action( 'woocommerce_product_query', 'sanctoria_companion_filters_query' );

/**
 * Base URL of the current product archive (no page number, no filter parameters).
 *
 * @return string
 */
function sanctoria_companion_filters_base_url() {
	if ( is_product_taxonomy() ) {
		$link = get_term_link( get_queried_object() );
		return is_wp_error( $link ) ? wc_get_page_permalink( 'shop' ) : $link;
	}
	return wc_get_page_permalink( 'shop' );
}

/**
 * Filter form above the product grid.
 */
function sanctoria_companion_filters_form() {
	if ( ! sanctoria_companion_filters_active() ) {
		return;
	}
	$filters = sanctoria_companion_shop_filters();
	$active  = 0;
	foreach ( $filters as $filter ) {
		$active += is_callable( isset( $filter['active'] ) ? $filter['active'] : null ) ? (int) call_user_func( $filter['active'] ) : 0;
	}
	$base = sanctoria_companion_filters_base_url();
	echo '<form class="sc-filters" method="get" action="' . esc_url( $base ) . '" aria-label="' . esc_attr__( 'Product filters', 'sanctoria-companion' ) . '" data-sc-filters>';
	// Keep search and sorting.
	foreach ( array( 's', 'post_type', 'orderby' ) as $keep ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only.
		if ( isset( $_GET[ $keep ] ) && is_string( $_GET[ $keep ] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only.
			echo '<input type="hidden" name="' . esc_attr( $keep ) . '" value="' . esc_attr( sanitize_text_field( wp_unslash( $_GET[ $keep ] ) ) ) . '">';
		}
	}
	echo '<div class="sc-filters__bar">';
	foreach ( $filters as $id => $filter ) {
		if ( empty( $filter['render'] ) || ! is_callable( $filter['render'] ) ) {
			continue;
		}
		ob_start();
		call_user_func( $filter['render'] );
		$inner = trim( ob_get_clean() );
		if ( '' === $inner ) {
			continue;
		}
		$count = is_callable( isset( $filter['active'] ) ? $filter['active'] : null ) ? (int) call_user_func( $filter['active'] ) : 0;
		if ( empty( $filter['group'] ) ) {
			echo '<div class="sc-filter sc-filter--plain" data-filter="' . esc_attr( $id ) . '">' . $inner . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the render callback.
			continue;
		}
		printf(
			'<details class="sc-filter" data-filter="%1$s"><summary class="sc-filter__summary"><span class="sc-filter__label">%2$s</span><span class="sc-filter__badge"%3$s>%4$s</span></summary><div class="sc-filter__panel"><fieldset><legend class="screen-reader-text">%2$s</legend>%5$s</fieldset></div></details>',
			esc_attr( $id ),
			esc_html( $filter['label'] ),
			$count ? '' : ' hidden',
			$count ? (int) $count : '',
			$inner // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the render callback.
		);
	}
	echo '<button type="submit" class="button sc-filters__apply">' . esc_html__( 'Apply filters', 'sanctoria-companion' ) . '</button>';
	echo '<a class="sc-filters__clear" href="' . esc_url( $base ) . '"' . ( $active ? '' : ' hidden' ) . '>' . esc_html__( 'Clear all', 'sanctoria-companion' ) . '</a>';
	echo '</div>';
	echo '<div class="sc-filters__chips" data-sc-chips></div>';
	echo '</form>';
	echo '<p class="screen-reader-text" role="status" aria-live="polite" data-sc-filter-status></p>';
}
add_action( 'woocommerce_archive_description', 'sanctoria_companion_filters_form', 50 );

/**
 * A form submitted without JavaScript sends empty price fields; drop them so WooCommerce
 * does not read them as a price range of 0.
 */
function sanctoria_companion_filters_clean_request() {
	foreach ( array( 'min_price', 'max_price' ) as $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only.
		if ( isset( $_GET[ $key ] ) && ( ! is_string( $_GET[ $key ] ) || '' === trim( sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) ) ) ) {
			unset( $_GET[ $key ], $_REQUEST[ $key ] );
		}
	}
}
add_action( 'parse_request', 'sanctoria_companion_filters_clean_request', 0 );

/**
 * Wrap the results (notices, count, sorting, grid, pagination or "no products") so the
 * script can swap them in place.
 */
function sanctoria_companion_filters_open() {
	if ( sanctoria_companion_filters_active() ) {
		echo '<div id="sanctoria-shop-results" class="sc-shop-results" tabindex="-1">';
	}
}
add_action( 'woocommerce_archive_description', 'sanctoria_companion_filters_open', 99 );

/**
 * Close the results wrapper.
 */
function sanctoria_companion_filters_close() {
	if ( sanctoria_companion_filters_active() ) {
		echo '</div>';
	}
}
add_action( 'woocommerce_after_shop_loop', 'sanctoria_companion_filters_close', 99 );
add_action( 'woocommerce_no_products_found', 'sanctoria_companion_filters_close', 99 );

/**
 * Filter script and styles.
 */
function sanctoria_companion_filters_assets() {
	if ( ! sanctoria_companion_filters_active() ) {
		return;
	}
	wp_enqueue_style( 'sanctoria-companion-filters', SANCTORIA_COMPANION_URL . 'assets/css/filters.css', array(), SANCTORIA_COMPANION_VERSION );
	wp_enqueue_script(
		'sanctoria-companion-filters',
		SANCTORIA_COMPANION_URL . 'assets/js/filters.js',
		array(),
		SANCTORIA_COMPANION_VERSION,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
	wp_localize_script(
		'sanctoria-companion-filters',
		'sanctoriaFilters',
		array(
			'error'   => __( 'Sorry, the products could not be updated. Please try again.', 'sanctoria-companion' ),
			'loading' => __( 'Updating products…', 'sanctoria-companion' ),
			'none'    => __( 'No products match these filters.', 'sanctoria-companion' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'sanctoria_companion_filters_assets', 26 );
