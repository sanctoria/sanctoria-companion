<?php
/**
 * Plugin Name:       Sanctoria Companion – All-in-One Site Builder Toolkit
 * Plugin URI:        https://wordpress.org/plugins/sanctoria-companion/
 * Description:       Companion for the Sanctoria theme: a Sanctoria admin menu with dashboard, system status and a Speed check (Google PageSpeed Insights), one-click Elementor starter sites, recommended plugins, an icons manager for Elementor, a visual header and footer builder, mega menus, a post type builder, optional Portfolio, Team and Testimonials post types, and WP-CLI commands.
 * Version:           1.0.2
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            Sanctoria
 * Author URI:        https://sanctoria.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sanctoria-companion
 * Domain Path:       /languages
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SANCTORIA_COMPANION_VERSION', '1.0.2' );
define( 'SANCTORIA_COMPANION_FILE', __FILE__ );
define( 'SANCTORIA_COMPANION_DIR', plugin_dir_path( __FILE__ ) );
define( 'SANCTORIA_COMPANION_URL', plugin_dir_url( __FILE__ ) );

require_once SANCTORIA_COMPANION_DIR . 'includes/helpers.php';
require_once SANCTORIA_COMPANION_DIR . 'includes/migrations.php';
require_once SANCTORIA_COMPANION_DIR . 'includes/modules.php';
require_once SANCTORIA_COMPANION_DIR . 'includes/library.php';
require_once SANCTORIA_COMPANION_DIR . 'includes/class-sanctoria-companion-importer.php';
require_once SANCTORIA_COMPANION_DIR . 'includes/elementor.php';
require_once SANCTORIA_COMPANION_DIR . 'includes/customizer.php';
require_once SANCTORIA_COMPANION_DIR . 'includes/class-sanctoria-companion-svg-sanitizer.php';
require_once SANCTORIA_COMPANION_DIR . 'includes/icons.php';
require_once SANCTORIA_COMPANION_DIR . 'includes/post-type-builder.php';
require_once SANCTORIA_COMPANION_DIR . 'includes/header-footer/social-icons.php';
require_once SANCTORIA_COMPANION_DIR . 'includes/header-footer/builder.php';
require_once SANCTORIA_COMPANION_DIR . 'includes/header-footer/render.php';
require_once SANCTORIA_COMPANION_DIR . 'includes/mega-menu.php';

if ( is_admin() ) {
	require_once SANCTORIA_COMPANION_DIR . 'includes/admin/menu.php';
	require_once SANCTORIA_COMPANION_DIR . 'includes/admin/dashboard.php';
	require_once SANCTORIA_COMPANION_DIR . 'includes/admin/templates.php';
	require_once SANCTORIA_COMPANION_DIR . 'includes/admin/recommended-plugins.php';
	require_once SANCTORIA_COMPANION_DIR . 'includes/admin/icons-manager.php';
	require_once SANCTORIA_COMPANION_DIR . 'includes/admin/post-type-builder.php';
	require_once SANCTORIA_COMPANION_DIR . 'includes/admin/header-footer.php';
	require_once SANCTORIA_COMPANION_DIR . 'includes/admin/child-theme.php';
	require_once SANCTORIA_COMPANION_DIR . 'includes/admin/white-label-teaser.php';
	require_once SANCTORIA_COMPANION_DIR . 'includes/admin/system-status.php';
	require_once SANCTORIA_COMPANION_DIR . 'includes/admin/speed-check.php';
	require_once SANCTORIA_COMPANION_DIR . 'includes/admin/ajax.php';
}

/**
 * Let add-ons (such as Sanctoria Companion Pro) know the companion is loaded.
 */
function sanctoria_companion_loaded() {
	/**
	 * Fires once Sanctoria Companion has loaded all of its files.
	 *
	 * @param string $version Companion version.
	 */
	do_action( 'sanctoria_companion_loaded', SANCTORIA_COMPANION_VERSION );
}
add_action( 'plugins_loaded', 'sanctoria_companion_loaded', 20 );

/**
 * Flush rewrite rules after activation so post type URLs work.
 */
function sanctoria_companion_activate() {
	update_option( 'sanctoria_companion_flush_rewrite', 1, false );
}
register_activation_hook( __FILE__, 'sanctoria_companion_activate' );
