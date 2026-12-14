<?php
/**
 * Recommended Plugins screen.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The recommended plugin list, in display order.
 *
 * Keys are WordPress.org-style slugs (the plugin folder name).
 * - brand: shows the Sanctoria badge (hidden in white label mode).
 * - wporg: installable from WordPress.org; otherwise "Coming soon" until installed.
 * - pro:   premium add-on, shown as a "Learn more" link until installed.
 *
 * @return array
 */
function sanctoria_companion_recommended_plugins() {
	$plugins = array(
		'porta'          => array(
			'name'        => 'Porta',
			'description' => __( 'Custom login page design: logo, colors, background and layout for wp-login.php.', 'sanctoria-companion' ),
			'brand'       => true,
			'wporg'       => false,
			'url'         => 'https://sanctoria.com/plugins/porta/',
		),
		'veila'          => array(
			'name'        => 'Veila',
			'description' => __( 'Coming soon and maintenance mode pages while you build or update your site.', 'sanctoria-companion' ),
			'brand'       => true,
			'wporg'       => false,
			'url'         => 'https://sanctoria.com/plugins/veila/',
		),
		'sigla'          => array(
			'name'        => 'Sigla',
			'description' => __( 'Host Google Fonts locally and scan your site for privacy-relevant external requests.', 'sanctoria-companion' ),
			'brand'       => true,
			'wporg'       => false,
			'url'         => 'https://sanctoria.com/plugins/',
		),
		'porta-pro'      => array(
			'name'        => 'Porta Pro',
			'description' => __( 'Premium add-on for Porta.', 'sanctoria-companion' ),
			'brand'       => true,
			'pro'         => true,
			'url'         => 'https://sanctoria.com/plugins/porta/',
		),
		'veila-pro'      => array(
			'name'        => 'Veila Pro',
			'description' => __( 'Premium add-on for Veila.', 'sanctoria-companion' ),
			'brand'       => true,
			'pro'         => true,
			'url'         => 'https://sanctoria.com/plugins/veila/',
		),
		'sigla-pro'      => array(
			'name'        => 'Sigla Pro',
			'description' => __( 'Premium add-on for Sigla.', 'sanctoria-companion' ),
			'brand'       => true,
			'pro'         => true,
			'url'         => 'https://sanctoria.com/plugins/',
		),
		'elementor'      => array(
			'name'        => 'Elementor',
			'description' => __( 'Drag-and-drop page builder. Required for the pre-made templates.', 'sanctoria-companion' ),
			'wporg'       => true,
			'required'    => true,
		),
		'woocommerce'    => array(
			'name'        => 'WooCommerce',
			'description' => __( 'Sell products online. Needed for the Shop template.', 'sanctoria-companion' ),
			'wporg'       => true,
		),
		'contact-form-7' => array(
			'name'        => 'Contact Form 7',
			'description' => __( 'Simple, flexible contact forms (the free Elementor has no form widget).', 'sanctoria-companion' ),
			'wporg'       => true,
		),
		'wordpress-seo'  => array(
			'name'        => 'Yoast SEO',
			'description' => __( 'Search engine optimization: titles, meta descriptions and XML sitemaps.', 'sanctoria-companion' ),
			'wporg'       => true,
		),
		'updraftplus'    => array(
			'name'        => 'UpdraftPlus',
			'description' => __( 'Scheduled backups and one-click restores.', 'sanctoria-companion' ),
			'wporg'       => true,
		),
		'wp-mail-smtp'   => array(
			'name'        => 'WP Mail SMTP',
			'description' => __( 'Makes sure emails from your site (forms, orders) actually arrive.', 'sanctoria-companion' ),
			'wporg'       => true,
		),
	);

	/**
	 * Filter the recommended plugins.
	 *
	 * @param array $plugins Plugins keyed by slug.
	 */
	$plugins = apply_filters( 'sanctoria_companion_recommended_plugins', $plugins );

	$out   = array();
	$white = sanctoria_companion_is_white_label();
	foreach ( (array) $plugins as $slug => $plugin ) {
		$plugin          = wp_parse_args(
			$plugin,
			array(
				'name'        => $slug,
				'description' => '',
				'brand'       => false,
				'wporg'       => false,
				'pro'         => false,
				'required'    => false,
				'url'         => '',
			)
		);
		$plugin['slug']  = sanitize_key( $slug );
		$plugin['file']  = sanctoria_companion_find_plugin_file( $plugin['slug'] );
		$plugin['state'] = sanctoria_companion_recommended_state( $plugin );
		// White label: no cross-promotion of own products the site does not already use.
		if ( $white && $plugin['brand'] && in_array( $plugin['state'], array( 'soon', 'pro' ), true ) ) {
			continue;
		}
		$out[ $plugin['slug'] ] = $plugin;
	}
	return $out;
}

/**
 * Installed plugin file for a folder slug.
 *
 * @param string $slug Folder slug.
 * @return string Plugin basename or ''.
 */
function sanctoria_companion_find_plugin_file( $slug ) {
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$found = '';
	foreach ( array_keys( get_plugins() ) as $file ) {
		if ( dirname( $file ) === $slug ) {
			if ( $slug . '/' . $slug . '.php' === $file ) {
				return $file;
			}
			$found = $found ? $found : $file;
		}
	}
	return $found;
}

/**
 * Plugin state: active, update, inactive, missing, soon or pro.
 *
 * @param array $plugin Plugin entry with file.
 * @return string
 */
function sanctoria_companion_recommended_state( $plugin ) {
	if ( $plugin['file'] ) {
		$updates = get_site_transient( 'update_plugins' );
		if ( is_object( $updates ) && isset( $updates->response[ $plugin['file'] ] ) ) {
			return 'update';
		}
		return is_plugin_active( $plugin['file'] ) ? 'active' : 'inactive';
	}
	if ( $plugin['pro'] ) {
		return 'pro';
	}
	return $plugin['wporg'] ? 'missing' : 'soon';
}

/**
 * Latest WordPress.org version of a plugin (cached for 12 hours).
 *
 * @param string $slug Slug.
 * @return string
 */
function sanctoria_companion_wporg_version( $slug ) {
	$cache = get_site_transient( 'sanctoria_companion_wporg_versions' );
	$cache = is_array( $cache ) ? $cache : array();
	if ( ! array_key_exists( $slug, $cache ) ) {
		if ( ! function_exists( 'plugins_api' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
		}
		$api            = plugins_api(
			'plugin_information',
			array(
				'slug'   => $slug,
				'fields' => array(
					'sections' => false,
					'versions' => false,
				),
			)
		);
		$cache[ $slug ] = ( ! is_wp_error( $api ) && ! empty( $api->version ) ) ? (string) $api->version : '';
		set_site_transient( 'sanctoria_companion_wporg_versions', $cache, 12 * HOUR_IN_SECONDS );
	}
	return $cache[ $slug ];
}

/**
 * Nonce-protected single-row action URL.
 *
 * @param string $action install, activate or update.
 * @param string $slug   Slug.
 * @return string
 */
function sanctoria_companion_plugin_row_url( $action, $slug ) {
	return wp_nonce_url(
		sanctoria_companion_admin_url(
			'plugins',
			array(
				'sanctoria_action' => $action,
				'plugin'           => $slug,
			)
		),
		'sanctoria_companion_plugin_' . $action . '_' . $slug
	);
}

/**
 * Handle single and bulk actions before output, then redirect back with results.
 */
function sanctoria_companion_plugins_handle_actions() {
	// phpcs:disable WordPress.Security.NonceVerification -- Nonces are verified below before any action runs.
	if ( ! isset( $_REQUEST['page'] ) || 'sanctoria-plugins' !== $_REQUEST['page'] ) {
		return;
	}
	$action = '';
	$slugs  = array();
	if ( isset( $_GET['sanctoria_action'], $_GET['plugin'] ) ) {
		$action = sanitize_key( wp_unslash( $_GET['sanctoria_action'] ) );
		$slug   = sanitize_key( wp_unslash( $_GET['plugin'] ) );
		check_admin_referer( 'sanctoria_companion_plugin_' . $action . '_' . $slug );
		$slugs = array( $slug );
	} elseif ( isset( $_POST['sanctoria_plugins'] ) ) {
		// Bulk action values are prefixed (sc-install) so other plugins' request sniffing
		// for core's "activate" action does not trigger on this form.
		$bulk = isset( $_POST['action'] ) && '-1' !== $_POST['action'] ? sanitize_key( wp_unslash( $_POST['action'] ) ) : ( isset( $_POST['action2'] ) ? sanitize_key( wp_unslash( $_POST['action2'] ) ) : '' );
		if ( 0 !== strpos( $bulk, 'sc-' ) ) {
			return;
		}
		check_admin_referer( 'bulk-sanctoria-plugins' );
		$action = substr( $bulk, 3 );
		$slugs  = array_map( 'sanitize_key', (array) wp_unslash( $_POST['sanctoria_plugins'] ) );
	}
	// phpcs:enable
	if ( ! $action || ! $slugs ) {
		return;
	}
	$caps = array(
		'install'  => 'install_plugins',
		'activate' => 'activate_plugins',
		'update'   => 'update_plugins',
	);
	if ( ! isset( $caps[ $action ] ) || ! current_user_can( $caps[ $action ] ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'sanctoria-companion' ), 403 );
	}

	$results = sanctoria_companion_plugins_run( $action, $slugs );
	set_transient( 'sanctoria_companion_plugin_results_' . get_current_user_id(), $results, 120 );
	wp_safe_redirect( sanctoria_companion_admin_url( 'plugins', array( 'sanctoria_done' => 1 ) ) );
	exit;
}
add_action( 'admin_init', 'sanctoria_companion_plugins_handle_actions' );

/**
 * Run an action on a list of recommended plugins.
 *
 * @param string $action  install, activate or update.
 * @param array  $slugs   Slugs.
 * @return array List of array( type, message ).
 */
function sanctoria_companion_plugins_run( $action, $slugs ) {
	// Load only what is missing (these files are normally loaded already on admin screens).
	if ( ! function_exists( 'activate_plugin' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	if ( ! function_exists( 'WP_Filesystem' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	if ( ! function_exists( 'plugins_api' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
	}
	if ( ! class_exists( 'Plugin_Upgrader' ) ) {
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	}

	$all     = sanctoria_companion_recommended_plugins();
	$results = array();

	foreach ( $slugs as $slug ) {
		if ( ! isset( $all[ $slug ] ) ) {
			continue;
		}
		$plugin = $all[ $slug ];
		$name   = $plugin['name'];

		if ( 'install' === $action ) {
			if ( 'missing' !== $plugin['state'] ) {
				continue;
			}
			$api = plugins_api(
				'plugin_information',
				array(
					'slug'   => $slug,
					'fields' => array( 'sections' => false ),
				)
			);
			if ( is_wp_error( $api ) ) {
				/* translators: 1: plugin name, 2: error. */
				$results[] = array( 'error', sprintf( __( '%1$s could not be installed: %2$s', 'sanctoria-companion' ), $name, $api->get_error_message() ) );
				continue;
			}
			$skin     = new WP_Ajax_Upgrader_Skin();
			$upgrader = new Plugin_Upgrader( $skin );
			$result   = $upgrader->install( $api->download_link );
			if ( true !== $result ) {
				$error     = is_wp_error( $result ) ? $result : $skin->get_errors();
				$message   = is_wp_error( $error ) && $error->has_errors() ? $error->get_error_message() : __( 'WordPress could not write to the plugins folder. Please install it from Plugins > Add New.', 'sanctoria-companion' );
				$results[] = array( 'error', sprintf( __( '%1$s could not be installed: %2$s', 'sanctoria-companion' ), $name, $message ) ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment -- Same string as above.
				continue;
			}
			/* translators: %s: plugin name. */
			$results[] = array( 'success', sprintf( __( '%s installed.', 'sanctoria-companion' ), $name ) );
		} elseif ( 'activate' === $action ) {
			if ( 'inactive' !== $plugin['state'] ) {
				continue;
			}
			$result = activate_plugin( $plugin['file'], '', false, true );
			if ( is_wp_error( $result ) ) {
				/* translators: 1: plugin name, 2: error. */
				$results[] = array( 'error', sprintf( __( '%1$s could not be activated: %2$s', 'sanctoria-companion' ), $name, $result->get_error_message() ) );
				continue;
			}
			/* translators: %s: plugin name. */
			$results[] = array( 'success', sprintf( __( '%s activated.', 'sanctoria-companion' ), $name ) );
		} elseif ( 'update' === $action ) {
			if ( 'update' !== $plugin['state'] ) {
				continue;
			}
			$was_active = is_plugin_active( $plugin['file'] );
			$skin       = new WP_Ajax_Upgrader_Skin();
			$upgrader   = new Plugin_Upgrader( $skin );
			$result     = $upgrader->upgrade( $plugin['file'] );
			if ( true !== $result ) {
				$error   = is_wp_error( $result ) ? $result : $skin->get_errors();
				$message = is_wp_error( $error ) && $error->has_errors() ? $error->get_error_message() : __( 'The update could not be completed.', 'sanctoria-companion' );
				/* translators: 1: plugin name, 2: error. */
				$results[] = array( 'error', sprintf( __( '%1$s could not be updated: %2$s', 'sanctoria-companion' ), $name, $message ) );
				continue;
			}
			if ( $was_active && ! is_plugin_active( $plugin['file'] ) ) {
				activate_plugin( $plugin['file'], '', false, true );
			}
			/* translators: %s: plugin name. */
			$results[] = array( 'success', sprintf( __( '%s updated.', 'sanctoria-companion' ), $name ) );
		}
	}
	if ( ! $results ) {
		$results[] = array( 'warning', __( 'Nothing to do for the selected plugins.', 'sanctoria-companion' ) );
	}
	return $results;
}

/**
 * Render the screen.
 */
function sanctoria_companion_render_plugins() {
	if ( ! current_user_can( 'install_plugins' ) && ! current_user_can( 'activate_plugins' ) ) {
		wp_die( esc_html__( 'You are not allowed to view this page.', 'sanctoria-companion' ), 403 );
	}
	require_once SANCTORIA_COMPANION_DIR . 'includes/admin/class-sanctoria-companion-plugins-table.php';
	$table = new Sanctoria_Companion_Plugins_Table();
	$table->prepare_items();
	$results = get_transient( 'sanctoria_companion_plugin_results_' . get_current_user_id() );
	delete_transient( 'sanctoria_companion_plugin_results_' . get_current_user_id() );
	?>
	<div class="wrap sc-wrap">
		<?php sanctoria_companion_screen_header( __( 'Recommended Plugins', 'sanctoria-companion' ) ); ?>
		<?php foreach ( (array) $results as $result ) : ?>
			<?php if ( is_array( $result ) && 2 === count( $result ) ) : ?>
				<div class="notice notice-<?php echo esc_attr( $result[0] ); ?> is-dismissible"><p><?php echo esc_html( $result[1] ); ?></p></div>
			<?php endif; ?>
		<?php endforeach; ?>
		<p class="sc-lead"><?php esc_html_e( 'Plugins that work well with this theme. Nothing here is required except Elementor for the pre-made templates. Install, activate or update several at once with the checkboxes and Bulk actions.', 'sanctoria-companion' ); ?></p>
		<?php $table->views(); ?>
		<form method="post" action="<?php echo esc_url( sanctoria_companion_admin_url( 'plugins' ) ); ?>">
			<input type="hidden" name="page" value="sanctoria-plugins">
			<?php $table->display(); ?>
		</form>
	</div>
	<?php
}
