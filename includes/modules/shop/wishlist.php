<?php
/**
 * Wishlist: heart buttons on product cards and product pages, stored in the browser for
 * guests and in the account for customers, and a wishlist page (shortcode and block).
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SANCTORIA_COMPANION_WISHLIST_META', '_sanctoria_wishlist' );
define( 'SANCTORIA_COMPANION_WISHLIST_PAGE', 'sanctoria_companion_wishlist_page' );
define( 'SANCTORIA_COMPANION_WISHLIST_MAX', 100 );

/**
 * Whether the wishlist runs.
 *
 * @return bool
 */
function sanctoria_companion_wishlist_active() {
	return sanctoria_companion_shop_available() && sanctoria_companion_shop_setting( 'wishlist' );
}

/**
 * The wishlist page id (0 when none is set).
 *
 * @return int
 */
function sanctoria_companion_wishlist_page_id() {
	$id = absint( get_option( SANCTORIA_COMPANION_WISHLIST_PAGE, 0 ) );
	return $id && 'publish' === get_post_status( $id ) ? $id : 0;
}

/**
 * Clean a list of product ids: positive, unique, existing visible products, capped.
 *
 * @param mixed $ids Ids.
 * @return int[]
 */
function sanctoria_companion_wishlist_clean( $ids ) {
	$ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );
	$out = array();
	foreach ( $ids as $id ) {
		if ( 'product' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
			$out[] = $id;
		}
		if ( count( $out ) >= SANCTORIA_COMPANION_WISHLIST_MAX ) {
			break;
		}
	}
	return $out;
}

/**
 * Saved wishlist of a user.
 *
 * @param int $user_id User id.
 * @return int[]
 */
function sanctoria_companion_wishlist_get( $user_id ) {
	$ids = get_user_meta( $user_id, SANCTORIA_COMPANION_WISHLIST_META, true );
	return is_array( $ids ) ? array_values( array_map( 'absint', $ids ) ) : array();
}

/**
 * REST route for customers: GET and POST (replace) the saved list.
 */
function sanctoria_companion_wishlist_rest() {
	register_rest_route(
		'sanctoria-companion/v1',
		'/wishlist',
		array(
			array(
				'methods'             => 'GET',
				'permission_callback' => 'is_user_logged_in',
				'callback'            => function () {
					return rest_ensure_response( array( 'ids' => sanctoria_companion_wishlist_clean( sanctoria_companion_wishlist_get( get_current_user_id() ) ) ) );
				},
			),
			array(
				'methods'             => 'POST',
				'permission_callback' => 'is_user_logged_in',
				'args'                => array(
					'ids' => array(
						'type'     => 'array',
						'items'    => array( 'type' => 'integer' ),
						'required' => true,
					),
				),
				'callback'            => function ( WP_REST_Request $request ) {
					$ids = sanctoria_companion_wishlist_clean( $request->get_param( 'ids' ) );
					update_user_meta( get_current_user_id(), SANCTORIA_COMPANION_WISHLIST_META, $ids );
					return rest_ensure_response( array( 'ids' => $ids ) );
				},
			),
		)
	);
}
add_action( 'rest_api_init', 'sanctoria_companion_wishlist_rest' );

/**
 * Assets (wherever products or the wishlist can show).
 */
function sanctoria_companion_wishlist_assets() {
	if ( ! sanctoria_companion_wishlist_active() || is_cart() || is_checkout() ) {
		return;
	}
	wp_enqueue_style( 'sanctoria-companion-wishlist', SANCTORIA_COMPANION_URL . 'assets/css/wishlist.css', array(), SANCTORIA_COMPANION_VERSION );
	wp_enqueue_script(
		'sanctoria-companion-wishlist',
		SANCTORIA_COMPANION_URL . 'assets/js/wishlist.js',
		array(),
		SANCTORIA_COMPANION_VERSION,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
	$user   = get_current_user_id();
	$page   = sanctoria_companion_wishlist_page_id();
	$config = array(
		'loggedIn'  => (bool) $user,
		'ids'       => $user ? sanctoria_companion_wishlist_clean( sanctoria_companion_wishlist_get( $user ) ) : array(),
		'rest'      => esc_url_raw( rest_url( 'sanctoria-companion/v1/wishlist' ) ),
		'restNonce' => $user ? wp_create_nonce( 'wp_rest' ) : '',
		'store'     => esc_url_raw( rest_url( 'wc/store/v1/' ) ),
		'nonce'     => wp_create_nonce( 'wc_store_api' ),
		'max'       => SANCTORIA_COMPANION_WISHLIST_MAX,
		'page'      => $page ? esc_url_raw( get_permalink( $page ) ) : '',
		'shop'      => esc_url_raw( wc_get_page_permalink( 'shop' ) ),
		'i18n'      => array(
			/* translators: %s: product name. */
			'add'       => __( 'Add to wishlist: %s', 'sanctoria-companion' ),
			/* translators: %s: product name. */
			'added'     => __( '%s was added to your wishlist.', 'sanctoria-companion' ),
			/* translators: %s: product name. */
			'removed'   => __( '%s was removed from your wishlist.', 'sanctoria-companion' ),
			/* translators: %s: product name. */
			'remove'    => __( 'Remove %s from your wishlist', 'sanctoria-companion' ),
			'addShort'  => __( 'Add to wishlist', 'sanctoria-companion' ),
			'inList'    => __( 'In your wishlist', 'sanctoria-companion' ),
			'view'      => __( 'View wishlist', 'sanctoria-companion' ),
			'empty'     => __( 'Your wishlist is empty.', 'sanctoria-companion' ),
			'browse'    => __( 'Browse products', 'sanctoria-companion' ),
			/* translators: %d: number of products. */
			'countOne'  => __( '%d product', 'sanctoria-companion' ),
			/* translators: %d: number of products. */
			'countMany' => __( '%d products', 'sanctoria-companion' ),
			'addToCart' => __( 'Add to cart', 'sanctoria-companion' ),
			'options'   => __( 'Choose options', 'sanctoria-companion' ),
			'inStock'   => __( 'In stock', 'sanctoria-companion' ),
			'outStock'  => __( 'Out of stock', 'sanctoria-companion' ),
			/* translators: %s: product name. */
			'cartAdded' => __( '%s was added to your cart.', 'sanctoria-companion' ),
			'error'     => __( 'Sorry, something went wrong. Please try again.', 'sanctoria-companion' ),
			'loading'   => __( 'Loading your wishlist…', 'sanctoria-companion' ),
			'full'      => __( 'Your wishlist is full. Remove a product first.', 'sanctoria-companion' ),
			'shared'    => __( 'Shared wishlist', 'sanctoria-companion' ),
			'saveAll'   => __( 'Add all to my wishlist', 'sanctoria-companion' ),
			'savedAll'  => __( 'Added to your wishlist.', 'sanctoria-companion' ),
		),
	);
	/**
	 * Filter the wishlist script settings.
	 *
	 * @param array $config Settings.
	 */
	wp_localize_script( 'sanctoria-companion-wishlist', 'sanctoriaWishlist', apply_filters( 'sanctoria_companion_wishlist_config', $config ) );
}
add_action( 'wp_enqueue_scripts', 'sanctoria_companion_wishlist_assets', 25 );

/**
 * Heart icon.
 *
 * @return string
 */
function sanctoria_companion_wishlist_icon() {
	return '<svg class="sc-wl-icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 20.3 4.6 13a4.9 4.9 0 0 1 0-7 4.8 4.8 0 0 1 6.9 0l.5.5.5-.5a4.8 4.8 0 0 1 6.9 0 4.9 4.9 0 0 1 0 7Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>';
}

/**
 * Heart button on product cards (outside the product link).
 */
function sanctoria_companion_wishlist_card_button() {
	global $product;
	if ( ! sanctoria_companion_wishlist_active() || ! $product instanceof WC_Product ) {
		return;
	}
	printf(
		'<button type="button" class="sc-wl-button sc-wl-button--card" data-product-id="%1$d" data-product-name="%2$s" aria-pressed="false">%3$s<span class="screen-reader-text">%4$s</span></button>',
		absint( $product->get_id() ),
		esc_attr( $product->get_name() ),
		sanctoria_companion_wishlist_icon(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
		/* translators: %s: product name. */
		esc_html( sprintf( __( 'Add to wishlist: %s', 'sanctoria-companion' ), $product->get_name() ) )
	);
}
add_action( 'woocommerce_before_shop_loop_item', 'sanctoria_companion_wishlist_card_button', 5 );

/**
 * Wishlist button on product pages.
 */
function sanctoria_companion_wishlist_single_button() {
	global $product;
	if ( ! sanctoria_companion_wishlist_active() || ! $product instanceof WC_Product ) {
		return;
	}
	$page = sanctoria_companion_wishlist_page_id();
	printf(
		'<div class="sc-wl-single"><button type="button" class="sc-wl-button sc-wl-button--single" data-product-id="%1$d" data-product-name="%2$s" aria-pressed="false">%3$s<span class="sc-wl-button__text">%4$s</span></button>%5$s</div>',
		absint( $product->get_id() ),
		esc_attr( $product->get_name() ),
		sanctoria_companion_wishlist_icon(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
		esc_html__( 'Add to wishlist', 'sanctoria-companion' ),
		$page ? '<a class="sc-wl-view" href="' . esc_url( get_permalink( $page ) ) . '" hidden>' . esc_html__( 'View wishlist', 'sanctoria-companion' ) . '</a>' : ''
	);
}
add_action( 'woocommerce_after_add_to_cart_form', 'sanctoria_companion_wishlist_single_button', 10 );

/**
 * Wishlist page markup (shortcode [sanctoria_wishlist] and the Wishlist block).
 *
 * @return string
 */
function sanctoria_companion_wishlist_render() {
	if ( ! sanctoria_companion_wishlist_active() ) {
		return '';
	}
	/**
	 * Product ids of a shared wishlist to show read-only (empty for the visitor's own list).
	 *
	 * @param int[] $ids Ids.
	 */
	$shared = sanctoria_companion_wishlist_clean( apply_filters( 'sanctoria_companion_wishlist_shared', array() ) );
	$attrs  = $shared ? ' data-shared="' . esc_attr( implode( ',', $shared ) ) . '"' : '';
	return '<div class="sc-wishlist" data-sc-wishlist' . $attrs . ' aria-busy="true">'
		. '<p class="sc-wishlist__status" role="status" aria-live="polite"></p>'
		. '<div class="sc-wishlist__body"><p class="sc-wishlist__loading">' . esc_html__( 'Loading your wishlist…', 'sanctoria-companion' ) . '</p></div>'
		. '<noscript><p>' . esc_html__( 'The wishlist needs JavaScript turned on in your browser.', 'sanctoria-companion' ) . '</p></noscript>'
		. '</div>';
}
add_shortcode( 'sanctoria_wishlist', 'sanctoria_companion_wishlist_render' );

/**
 * Wishlist block (server-rendered).
 */
function sanctoria_companion_wishlist_block() {
	wp_register_script(
		'sanctoria-companion-wishlist-block',
		SANCTORIA_COMPANION_URL . 'assets/js/wishlist-block.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-i18n' ),
		SANCTORIA_COMPANION_VERSION,
		true
	);
	wp_set_script_translations( 'sanctoria-companion-wishlist-block', 'sanctoria-companion' );
	register_block_type(
		'sanctoria/wishlist',
		array(
			'api_version'     => 3,
			'title'           => __( 'Wishlist', 'sanctoria-companion' ),
			'category'        => 'woocommerce',
			'icon'            => 'heart',
			'description'     => __( 'Shows the products the visitor saved to their wishlist.', 'sanctoria-companion' ),
			'editor_script'   => 'sanctoria-companion-wishlist-block',
			'supports'        => array(
				'html'     => false,
				'multiple' => false,
				'align'    => array( 'wide', 'full' ),
			),
			'render_callback' => 'sanctoria_companion_wishlist_render',
		)
	);
}
add_action( 'init', 'sanctoria_companion_wishlist_block' );

/**
 * Keep shared wishlist links out of search results.
 *
 * @param array $robots Robots directives.
 * @return array
 */
function sanctoria_companion_wishlist_robots( $robots ) {
	$page = sanctoria_companion_wishlist_page_id();
	if ( $page && is_page( $page ) ) {
		$robots['noindex'] = true;
	}
	return $robots;
}
add_filter( 'wp_robots', 'sanctoria_companion_wishlist_robots' );

/**
 * Personal data export (Tools > Export Personal Data).
 *
 * @param array $exporters Exporters.
 * @return array
 */
function sanctoria_companion_wishlist_exporter( $exporters ) {
	$exporters['sanctoria-wishlist'] = array(
		'exporter_friendly_name' => __( 'Wishlist', 'sanctoria-companion' ),
		'callback'               => function ( $email ) {
			$user = get_user_by( 'email', $email );
			$data = array();
			if ( $user ) {
				$names = array();
				foreach ( sanctoria_companion_wishlist_get( $user->ID ) as $id ) {
					$names[] = get_the_title( $id );
				}
				if ( $names ) {
					$data[] = array(
						'group_id'    => 'sanctoria-wishlist',
						'group_label' => __( 'Wishlist', 'sanctoria-companion' ),
						'item_id'     => 'wishlist-' . $user->ID,
						'data'        => array(
							array(
								'name'  => __( 'Products', 'sanctoria-companion' ),
								'value' => implode( ', ', $names ),
							),
						),
					);
				}
			}
			return array(
				'data' => $data,
				'done' => true,
			);
		},
	);
	return $exporters;
}
add_filter( 'wp_privacy_personal_data_exporters', 'sanctoria_companion_wishlist_exporter' );

/**
 * Personal data erasure.
 *
 * @param array $erasers Erasers.
 * @return array
 */
function sanctoria_companion_wishlist_eraser( $erasers ) {
	$erasers['sanctoria-wishlist'] = array(
		'eraser_friendly_name' => __( 'Wishlist', 'sanctoria-companion' ),
		'callback'             => function ( $email ) {
			$user    = get_user_by( 'email', $email );
			$removed = $user && delete_user_meta( $user->ID, SANCTORIA_COMPANION_WISHLIST_META );
			return array(
				'items_removed'  => (bool) $removed,
				'items_retained' => false,
				'messages'       => array(),
				'done'           => true,
			);
		},
	);
	return $erasers;
}
add_filter( 'wp_privacy_personal_data_erasers', 'sanctoria_companion_wishlist_eraser' );
