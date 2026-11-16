<?php
/**
 * Shop module for WooCommerce (no jQuery, Store API): side cart, quick view, filters,
 * wishlist and a distraction-free checkout.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SANCTORIA_COMPANION_SHOP_OPTION', 'sanctoria_companion_shop' );

require_once __DIR__ . '/filters.php';
require_once __DIR__ . '/wishlist.php';
require_once __DIR__ . '/checkout.php';

/**
 * Setting defaults.
 *
 * @return array
 */
function sanctoria_companion_shop_defaults() {
	return array(
		'side_cart'      => true,
		'side_cart_open' => true,
		'quick_view'     => true,
		'filters'        => true,
		'wishlist'       => true,
		'checkout_focus' => true,
	);
}

/**
 * One shop setting.
 *
 * @param string $key Key.
 * @return bool
 */
function sanctoria_companion_shop_setting( $key ) {
	$defaults = sanctoria_companion_shop_defaults();
	$saved    = get_option( SANCTORIA_COMPANION_SHOP_OPTION, array() );
	$saved    = is_array( $saved ) ? $saved : array();
	$value    = array_key_exists( $key, $saved ) ? $saved[ $key ] : ( isset( $defaults[ $key ] ) ? $defaults[ $key ] : false );
	/**
	 * Filter a shop setting.
	 *
	 * @param bool   $value Value.
	 * @param string $key   Key.
	 */
	return (bool) apply_filters( 'sanctoria_companion_shop_setting', (bool) $value, $key );
}

/**
 * Whether the module can run (WooCommerce active).
 *
 * @return bool
 */
function sanctoria_companion_shop_available() {
	return class_exists( 'WooCommerce' ) && function_exists( 'WC' );
}

/**
 * Whether the side cart shows on this request.
 *
 * @return bool
 */
function sanctoria_companion_side_cart_active() {
	if ( ! sanctoria_companion_shop_available() || ! sanctoria_companion_shop_setting( 'side_cart' ) ) {
		return false;
	}
	return ! ( is_cart() || is_checkout() );
}

/**
 * Whether quick view shows on this request.
 *
 * @return bool
 */
function sanctoria_companion_quick_view_active() {
	return sanctoria_companion_shop_available() && sanctoria_companion_shop_setting( 'quick_view' );
}

/**
 * Front-end assets.
 */
function sanctoria_companion_shop_assets() {
	$cart = sanctoria_companion_side_cart_active();
	$qv   = sanctoria_companion_quick_view_active();
	if ( ! $cart && ! $qv ) {
		return;
	}
	wp_enqueue_style( 'sanctoria-companion-shop', SANCTORIA_COMPANION_URL . 'assets/css/shop.css', array(), SANCTORIA_COMPANION_VERSION );
	wp_enqueue_script(
		'sanctoria-companion-shop',
		SANCTORIA_COMPANION_URL . 'assets/js/shop.js',
		array(),
		SANCTORIA_COMPANION_VERSION,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
	$incl   = WC()->cart ? WC()->cart->display_prices_including_tax() : ( 'incl' === get_option( 'woocommerce_tax_display_cart' ) );
	$config = array(
		'api'       => esc_url_raw( rest_url( 'wc/store/v1/' ) ),
		'nonce'     => wp_create_nonce( 'wc_store_api' ),
		'sideCart'  => $cart,
		'openOnAdd' => $cart && sanctoria_companion_shop_setting( 'side_cart_open' ),
		'quickView' => $qv,
		'inclTax'   => (bool) $incl,
		'cartUrl'   => esc_url_raw( wc_get_cart_url() ),
		'checkout'  => esc_url_raw( wc_get_checkout_url() ),
		'i18n'      => array(
			/* translators: %d: number of items in the cart. */
			'cartSingle' => __( 'Cart, %d item', 'sanctoria-companion' ),
			/* translators: %d: number of items in the cart. */
			'cartPlural' => __( 'Cart, %d items', 'sanctoria-companion' ),
			/* translators: %s: product name. */
			'added'      => __( '%s was added to your cart.', 'sanctoria-companion' ),
			/* translators: %s: product name. */
			'removed'    => __( '%s was removed from your cart.', 'sanctoria-companion' ),
			/* translators: 1: product name, 2: quantity. */
			'qtyChanged' => __( 'Quantity of %1$s changed to %2$d.', 'sanctoria-companion' ),
			'error'      => __( 'Sorry, something went wrong. Please try again.', 'sanctoria-companion' ),
			/* translators: %s: product name. */
			'remove'     => __( 'Remove %s from cart', 'sanctoria-companion' ),
			/* translators: %s: product name. */
			'decrease'   => __( 'Decrease quantity of %s', 'sanctoria-companion' ),
			/* translators: %s: product name. */
			'increase'   => __( 'Increase quantity of %s', 'sanctoria-companion' ),
			/* translators: %s: product name. */
			'qtyLabel'   => __( 'Quantity of %s', 'sanctoria-companion' ),
			'loading'    => __( 'Loading…', 'sanctoria-companion' ),
			'addToCart'  => __( 'Add to cart', 'sanctoria-companion' ),
			'options'    => __( 'Choose options', 'sanctoria-companion' ),
			'details'    => __( 'View full details', 'sanctoria-companion' ),
			'outOfStock' => __( 'Out of stock', 'sanctoria-companion' ),
			'quantity'   => __( 'Quantity', 'sanctoria-companion' ),
			/* translators: 1: average rating, 2: number of reviews. */
			'rating'     => __( 'Rated %1$s out of 5 (%2$d reviews)', 'sanctoria-companion' ),
		),
	);
	/**
	 * Filter the shop script settings (add-ons add their own keys).
	 *
	 * @param array $config Settings.
	 */
	wp_localize_script( 'sanctoria-companion-shop', 'sanctoriaShop', apply_filters( 'sanctoria_companion_shop_config', $config ) );
}
add_action( 'wp_enqueue_scripts', 'sanctoria_companion_shop_assets', 25 );

/**
 * Body class while the side cart replaces the header mini-cart panel.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function sanctoria_companion_shop_body_class( $classes ) {
	if ( sanctoria_companion_side_cart_active() ) {
		$classes[] = 'sanctoria-has-side-cart';
	}
	return $classes;
}
add_filter( 'body_class', 'sanctoria_companion_shop_body_class' );

/**
 * Close button markup.
 *
 * @param string $label Accessible label.
 * @return string
 */
function sanctoria_companion_shop_close_button( $label ) {
	return '<button type="button" class="sc-shop-close" data-sc-close aria-label="' . esc_attr( $label ) . '"><svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M6.4 5 5 6.4 10.6 12 5 17.6 6.4 19l5.6-5.6 5.6 5.6 1.4-1.4-5.6-5.6L19 6.4 17.6 5 12 10.6z"/></svg></button>';
}

/**
 * Side cart and quick view dialogs (filled by the script).
 */
function sanctoria_companion_shop_dialogs() {
	if ( sanctoria_companion_side_cart_active() ) {
		?>
		<dialog id="sanctoria-side-cart" class="sc-drawer" aria-labelledby="sanctoria-side-cart-title">
			<div class="sc-drawer__panel">
				<div class="sc-drawer__head">
					<h2 id="sanctoria-side-cart-title" class="sc-drawer__title"><?php esc_html_e( 'Your cart', 'sanctoria-companion' ); ?></h2>
					<?php echo sanctoria_companion_shop_close_button( __( 'Close cart', 'sanctoria-companion' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in function. ?>
				</div>
				<p class="sc-drawer__status screen-reader-text" role="status" aria-live="polite"></p>
				<div class="sc-drawer__slot" data-sc-slot="top"></div>
				<div class="sc-drawer__body" aria-busy="true">
					<ul class="sc-drawer__items"></ul>
					<div class="sc-drawer__empty" hidden>
						<p><?php esc_html_e( 'Your cart is empty.', 'sanctoria-companion' ); ?></p>
						<a class="button" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Continue shopping', 'sanctoria-companion' ); ?></a>
					</div>
				</div>
				<div class="sc-drawer__foot" hidden>
					<div class="sc-drawer__slot" data-sc-slot="footer"></div>
					<p class="sc-drawer__subtotal"><span><?php esc_html_e( 'Subtotal', 'sanctoria-companion' ); ?></span> <strong class="sc-drawer__subtotal-value"></strong></p>
					<p class="sc-drawer__note"><?php esc_html_e( 'Shipping and taxes are calculated at checkout.', 'sanctoria-companion' ); ?></p>
					<div class="sc-drawer__actions">
						<a class="button sc-button--secondary" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'View cart', 'sanctoria-companion' ); ?></a>
						<a class="button sc-button--primary" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php esc_html_e( 'Checkout', 'sanctoria-companion' ); ?></a>
					</div>
				</div>
			</div>
		</dialog>
		<?php
	}
	if ( sanctoria_companion_quick_view_active() ) {
		?>
		<dialog id="sanctoria-quick-view" class="sc-qv" aria-labelledby="sanctoria-quick-view-title">
			<?php echo sanctoria_companion_shop_close_button( __( 'Close quick view', 'sanctoria-companion' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in function. ?>
			<div class="sc-qv__inner" aria-busy="true">
				<div class="sc-qv__media"></div>
				<div class="sc-qv__summary">
					<h2 id="sanctoria-quick-view-title" class="sc-qv__title"></h2>
					<div class="sc-qv__price"></div>
					<div class="sc-qv__rating"></div>
					<div class="sc-qv__desc"></div>
					<div class="sc-qv__buy"></div>
					<p class="sc-qv__status" role="status" aria-live="polite"></p>
					<a class="sc-qv__more" href="#"><?php esc_html_e( 'View full details', 'sanctoria-companion' ); ?></a>
				</div>
			</div>
		</dialog>
		<?php
	}
}
add_action( 'wp_footer', 'sanctoria_companion_shop_dialogs', 5 );

/**
 * Quick view button on classic product cards.
 */
function sanctoria_companion_quick_view_button() {
	global $product;
	if ( ! sanctoria_companion_quick_view_active() || ! $product instanceof WC_Product ) {
		return;
	}
	printf(
		'<button type="button" class="sc-qv-button" data-product-id="%1$d" aria-haspopup="dialog" aria-controls="sanctoria-quick-view">%2$s<span class="screen-reader-text">: %3$s</span></button>',
		absint( $product->get_id() ),
		esc_html__( 'Quick view', 'sanctoria-companion' ),
		esc_html( $product->get_name() )
	);
}
add_action( 'woocommerce_after_shop_loop_item', 'sanctoria_companion_quick_view_button', 15 );

/**
 * Customizer: Theme Options > Shop: side cart & quick view.
 *
 * @param WP_Customize_Manager $wp_customize Manager.
 * @param string               $panel        Panel id.
 */
function sanctoria_companion_shop_customize( $wp_customize, $panel ) {
	if ( ! sanctoria_companion_shop_available() ) {
		return;
	}
	$description = __( 'A cart drawer that opens from the header cart and after adding a product, a quick view window on product cards and product filters on shop pages. All work without reloading the page.', 'sanctoria-companion' );
	if ( ! defined( 'SANCTORIA_PRO_VERSION' ) && ! sanctoria_companion_is_white_label() ) {
		$description .= ' ' . __( 'Pro: free-shipping progress bar, a coupon field and suggestions in the side cart, quick view gallery and variations, color, attribute, brand and rating filters with filter chips and a phone filter panel, product page layouts and a sticky add-to-cart bar.', 'sanctoria-companion' );
	}
	$wp_customize->add_section(
		'sanctoria_companion_shop',
		array(
			'title'       => __( 'Shop: side cart, quick view and filters', 'sanctoria-companion' ),
			'description' => $description,
			'panel'       => $panel,
			'priority'    => 60,
		)
	);
	$labels   = array(
		'side_cart'      => __( 'Side cart', 'sanctoria-companion' ),
		'side_cart_open' => __( 'Open the side cart after adding a product', 'sanctoria-companion' ),
		'quick_view'     => __( 'Quick view on product cards', 'sanctoria-companion' ),
		'filters'        => __( 'Product filters on shop pages (category, price, in stock)', 'sanctoria-companion' ),
	);
	$defaults = sanctoria_companion_shop_defaults();
	foreach ( $labels as $key => $label ) {
		$id = SANCTORIA_COMPANION_SHOP_OPTION . '[' . $key . ']';
		$wp_customize->add_setting(
			$id,
			array(
				'type'              => 'option',
				'capability'        => 'edit_theme_options',
				'default'           => $defaults[ $key ],
				'sanitize_callback' => 'wp_validate_boolean',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $label,
				'section' => 'sanctoria_companion_shop',
				'type'    => 'checkbox',
			)
		);
	}
}
add_action( 'sanctoria_companion_customize_register', 'sanctoria_companion_shop_customize', 20, 2 );

/**
 * Customizer: Theme Options > Shop: wishlist and checkout.
 *
 * @param WP_Customize_Manager $wp_customize Manager.
 * @param string               $panel        Panel id.
 */
function sanctoria_companion_shop_customize_more( $wp_customize, $panel ) {
	if ( ! sanctoria_companion_shop_available() ) {
		return;
	}
	$s           = 'sanctoria_companion_shop_more';
	$description = __( 'A wishlist (kept in the browser for guests and saved to the account for customers) and a checkout without the site menu and footer, so shoppers can focus on paying. Cart and checkout blocks are styled by the theme.', 'sanctoria-companion' );
	if ( ! defined( 'SANCTORIA_PRO_VERSION' ) && ! sanctoria_companion_is_white_label() ) {
		$description .= ' ' . __( 'Pro: compare up to 4 products, share a wishlist, trust badges, an order bump and extra checkout fields.', 'sanctoria-companion' );
	}
	$wp_customize->add_section(
		$s,
		array(
			'title'       => __( 'Shop: wishlist and checkout', 'sanctoria-companion' ),
			'description' => $description,
			'panel'       => $panel,
			'priority'    => 60,
		)
	);
	$defaults = sanctoria_companion_shop_defaults();
	$add      = function ( $key, $label, $description = '' ) use ( $wp_customize, $s, $defaults ) {
		$id = SANCTORIA_COMPANION_SHOP_OPTION . '[' . $key . ']';
		$wp_customize->add_setting(
			$id,
			array(
				'type'              => 'option',
				'capability'        => 'edit_theme_options',
				'default'           => $defaults[ $key ],
				'sanitize_callback' => 'wp_validate_boolean',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'       => $label,
				'description' => $description,
				'section'     => $s,
				'type'        => 'checkbox',
			)
		);
	};
	$add( 'wishlist', __( 'Wishlist buttons on products', 'sanctoria-companion' ) );
	$wp_customize->add_setting(
		SANCTORIA_COMPANION_WISHLIST_PAGE,
		array(
			'type'              => 'option',
			'capability'        => 'edit_theme_options',
			'default'           => 0,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		SANCTORIA_COMPANION_WISHLIST_PAGE,
		array(
			'label'       => __( 'Wishlist page', 'sanctoria-companion' ),
			'description' => __( 'Add the Wishlist block or the [sanctoria_wishlist] shortcode to this page. Product pages link to it.', 'sanctoria-companion' ),
			'section'     => $s,
			'type'        => 'dropdown-pages',
		)
	);
	$add( 'checkout_focus', __( 'Distraction-free checkout', 'sanctoria-companion' ), __( 'Shows only your logo, "Secure checkout" and a link back to the cart above the checkout, and a slim footer with your policy pages.', 'sanctoria-companion' ) );
}
add_action( 'sanctoria_companion_customize_register', 'sanctoria_companion_shop_customize_more', 20, 2 );
