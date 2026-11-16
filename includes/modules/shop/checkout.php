<?php
/**
 * Distraction-free checkout: a slim header (logo, "Secure checkout", back to cart) and a
 * slim footer replace the site header and footer on the checkout page.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the slim checkout header runs on this request.
 *
 * @return bool
 */
function sanctoria_companion_checkout_focus_active() {
	$on = sanctoria_companion_shop_available() && sanctoria_companion_shop_setting( 'checkout_focus' ) && is_checkout() && ! is_order_received_page() && ! is_customize_preview();
	/**
	 * Filter whether the distraction-free checkout header and footer are used.
	 *
	 * @param bool $on Whether they are used.
	 */
	return (bool) apply_filters( 'sanctoria_companion_checkout_focus', $on );
}

/**
 * Replace the header and footer locations (after the header builders).
 *
 * @param callable|null $callback Renderer.
 * @param string        $location Location.
 * @return callable|null
 */
function sanctoria_companion_checkout_location( $callback, $location ) {
	if ( ( 'header' === $location || 'footer' === $location ) && sanctoria_companion_checkout_focus_active() ) {
		return 'header' === $location ? 'sanctoria_companion_checkout_header' : 'sanctoria_companion_checkout_footer';
	}
	return $callback;
}
add_filter( 'sanctoria_location_callback', 'sanctoria_companion_checkout_location', 99, 2 );

/**
 * Drop the off-canvas menus and other after-header extras on the focused checkout.
 */
function sanctoria_companion_checkout_focus_setup() {
	if ( sanctoria_companion_checkout_focus_active() ) {
		remove_all_actions( 'sanctoria_after_header' );
	}
}
add_action( 'wp', 'sanctoria_companion_checkout_focus_setup', 99 );

/**
 * Body class and styles.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function sanctoria_companion_checkout_body_class( $classes ) {
	if ( sanctoria_companion_checkout_focus_active() ) {
		$classes[] = 'sc-checkout-focus';
	}
	return $classes;
}
add_filter( 'body_class', 'sanctoria_companion_checkout_body_class' );

/**
 * Styles for the slim header and footer.
 */
function sanctoria_companion_checkout_assets() {
	if ( sanctoria_companion_checkout_focus_active() ) {
		wp_enqueue_style( 'sanctoria-companion-checkout', SANCTORIA_COMPANION_URL . 'assets/css/checkout.css', array(), SANCTORIA_COMPANION_VERSION );
	}
}
add_action( 'wp_enqueue_scripts', 'sanctoria_companion_checkout_assets', 25 );

/**
 * Slim header.
 */
function sanctoria_companion_checkout_header() {
	?>
	<header id="masthead" class="site-header sc-checkout-header">
		<div class="sc-checkout-header__inner">
			<div class="sc-checkout-header__brand">
				<?php
				if ( function_exists( 'sanctoria_site_branding' ) ) {
					sanctoria_site_branding();
				} elseif ( has_custom_logo() ) {
					the_custom_logo();
				} else {
					echo '<a class="site-title" href="' . esc_url( home_url( '/' ) ) . '" rel="home">' . esc_html( get_bloginfo( 'name' ) ) . '</a>';
				}
				?>
			</div>
			<p class="sc-checkout-header__secure"><svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2a5 5 0 0 0-5 5v3H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2h-1V7a5 5 0 0 0-5-5Zm-3 8V7a3 3 0 0 1 6 0v3H9Zm3 3a2 2 0 0 1 1 3.7V19h-2v-2.3A2 2 0 0 1 12 13Z"/></svg><span><?php esc_html_e( 'Secure checkout', 'sanctoria-companion' ); ?></span></p>
			<a class="sc-checkout-header__back" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><span aria-hidden="true" class="sc-checkout-header__arrow">&larr;</span> <?php esc_html_e( 'Back to cart', 'sanctoria-companion' ); ?></a>
		</div>
	</header>
	<?php
}

/**
 * Slim footer: copyright and policy links.
 */
function sanctoria_companion_checkout_footer() {
	$links = array();
	$terms = function_exists( 'wc_terms_and_conditions_page_id' ) ? wc_terms_and_conditions_page_id() : 0;
	if ( $terms && 'publish' === get_post_status( $terms ) ) {
		$links[] = '<a href="' . esc_url( get_permalink( $terms ) ) . '">' . esc_html( get_the_title( $terms ) ) . '</a>';
	}
	$privacy = (int) get_option( 'wp_page_for_privacy_policy' );
	if ( $privacy && 'publish' === get_post_status( $privacy ) ) {
		$links[] = '<a href="' . esc_url( get_permalink( $privacy ) ) . '">' . esc_html( get_the_title( $privacy ) ) . '</a>';
	}
	?>
	<footer class="sc-checkout-footer">
		<div class="sc-checkout-footer__inner">
			<p>&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?></p>
			<?php if ( $links ) : ?>
				<nav aria-label="<?php esc_attr_e( 'Policies', 'sanctoria-companion' ); ?>"><ul class="sc-checkout-footer__links"><li><?php echo implode( '</li><li>', $links ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?></li></ul></nav>
			<?php endif; ?>
		</div>
	</footer>
	<?php
}
