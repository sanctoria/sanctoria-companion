<?php
/**
 * Child theme screen: one-click generator and a download of the starter zip.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add the screen to the Sanctoria menu.
 *
 * @param array $pages Pages.
 * @return array
 */
function sanctoria_companion_child_theme_admin_page( $pages ) {
	$pages['sanctoria-child-theme'] = array(
		'title'      => __( 'Child Theme', 'sanctoria-companion' ),
		'capability' => 'install_themes',
		'callback'   => 'sanctoria_companion_render_child_theme',
		'theme_only' => true,
		'position'   => 70,
	);
	return $pages;
}
add_filter( 'sanctoria_companion_admin_pages', 'sanctoria_companion_child_theme_admin_page' );

/**
 * Whether the current user may create or download a child theme (adds a theme to the site).
 *
 * @return bool
 */
function sanctoria_companion_child_theme_can() {
	return current_user_can( 'install_themes' ) && current_user_can( 'switch_themes' );
}

/**
 * Path to the bundled Sanctoria Child starter files.
 *
 * @return string
 */
function sanctoria_companion_child_starter_dir() {
	return SANCTORIA_COMPANION_DIR . 'includes/admin/child-theme/starter/';
}

/**
 * Enqueue the media picker on the child theme and white-label screens.
 *
 * @param string $hook Hook.
 */
function sanctoria_companion_child_theme_assets( $hook ) {
	if ( false === strpos( (string) $hook, 'sanctoria-child-theme' ) && false === strpos( (string) $hook, 'sanctoria-white-label' ) ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script(
		'sanctoria-companion-media',
		SANCTORIA_COMPANION_URL . 'assets/js/admin-media.js',
		array( 'jquery' ),
		SANCTORIA_COMPANION_VERSION,
		true
	);
}
add_action( 'admin_enqueue_scripts', 'sanctoria_companion_child_theme_assets' );

/**
 * Render the Child Theme screen.
 */
function sanctoria_companion_render_child_theme() {
	if ( ! sanctoria_companion_child_theme_can() ) {
		return;
	}
	if ( ! sanctoria_companion_theme_active() ) {
		sanctoria_companion_screen_header( __( 'Child Theme', 'sanctoria-companion' ) );
		sanctoria_companion_theme_inactive_notice();
		return;
	}

	$notice = get_transient( 'sanctoria_companion_child_notice_' . get_current_user_id() );
	if ( $notice ) {
		delete_transient( 'sanctoria_companion_child_notice_' . get_current_user_id() );
	}

	$brand    = sanctoria_companion_brand();
	$active   = wp_get_theme();
	$is_child = ( get_template() !== get_stylesheet() );
	$default  = $brand . ' Child';
	sanctoria_companion_screen_header( __( 'Child Theme', 'sanctoria-companion' ) );
	?>
	<?php if ( is_array( $notice ) && ! empty( $notice['message'] ) ) : ?>
		<div class="notice notice-<?php echo 'ok' === $notice['type'] ? 'success' : 'error'; ?> is-dismissible">
			<p><?php echo esc_html( $notice['message'] ); ?></p>
			<?php if ( ! empty( $notice['link'] ) ) : ?>
				<p><a class="button button-primary" href="<?php echo esc_url( $notice['link'] ); ?>"><?php esc_html_e( 'Go to Appearance > Themes', 'sanctoria-companion' ); ?></a></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="sc-card" style="max-width:720px;margin-bottom:20px">
		<h2><?php esc_html_e( 'Do you need a child theme?', 'sanctoria-companion' ); ?></h2>
		<p><?php esc_html_e( 'Most sites do not. Colors, fonts, layouts, the header and the footer are all changed in the Customizer, in Header & Footer, or in Elementor. Those settings are stored in the database and are kept when the theme is updated. You only need a child theme if you want to add your own CSS or PHP files that should survive those updates.', 'sanctoria-companion' ); ?></p>
		<p><?php esc_html_e( 'A child theme is a small extra theme that uses Sanctoria underneath. WordPress loads your files from the child, and everything else from Sanctoria. After it is created, it appears under Appearance > Themes and you activate it yourself. Your Customizer settings are copied to it, so the site looks the same once you do.', 'sanctoria-companion' ); ?></p>
		<?php if ( $is_child ) : ?>
			<p class="sc-muted">
				<?php
				/* translators: %s: active child theme name. */
				printf( esc_html__( 'This site is already using the child theme “%s”. You can still create another child, but only one can be active at a time.', 'sanctoria-companion' ), esc_html( $active->get( 'Name' ) ) );
				?>
			</p>
		<?php endif; ?>
	</div>

	<div class="sc-card" style="max-width:720px;margin-bottom:20px">
		<h2><?php esc_html_e( 'Create a child theme', 'sanctoria-companion' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="sanctoria_companion_create_child">
			<?php wp_nonce_field( 'sanctoria_companion_create_child' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="sanctoria-child-name"><?php esc_html_e( 'Name', 'sanctoria-companion' ); ?></label></th>
					<td>
						<input type="text" class="regular-text" id="sanctoria-child-name" name="child_name" value="<?php echo esc_attr( $default ); ?>" required>
						<p class="description"><?php esc_html_e( 'Shown under Appearance > Themes. A folder name is generated from this.', 'sanctoria-companion' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Screenshot (optional)', 'sanctoria-companion' ); ?></th>
					<td>
						<input type="hidden" id="sanctoria-child-screenshot" name="screenshot_id" value="">
						<p>
							<img id="sanctoria-child-screenshot-preview" src="" alt="" hidden style="max-width:240px;height:auto;display:block;margin-bottom:8px">
							<button type="button" class="button" data-sanctoria-media="sanctoria-child-screenshot" data-sanctoria-preview="sanctoria-child-screenshot-preview" data-title="<?php esc_attr_e( 'Choose a screenshot', 'sanctoria-companion' ); ?>"><?php esc_html_e( 'Choose image', 'sanctoria-companion' ); ?></button>
							<button type="button" class="button-link" data-sanctoria-media-clear="sanctoria-child-screenshot" data-sanctoria-preview="sanctoria-child-screenshot-preview"><?php esc_html_e( 'Remove', 'sanctoria-companion' ); ?></button>
						</p>
						<p class="description"><?php esc_html_e( 'Used on the Themes screen. If you skip this, a default image is used.', 'sanctoria-companion' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Create child theme', 'sanctoria-companion' ) ); ?>
		</form>
	</div>

	<div class="sc-card" style="max-width:720px">
		<h2><?php esc_html_e( 'Or download the ready-made starter', 'sanctoria-companion' ); ?></h2>
		<p><?php esc_html_e( 'Prefer to install it yourself? Download Sanctoria Child as a zip, then go to Appearance > Themes > Add New > Upload Theme.', 'sanctoria-companion' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="sanctoria_companion_download_child">
			<?php wp_nonce_field( 'sanctoria_companion_download_child' ); ?>
			<?php submit_button( __( 'Download Sanctoria Child zip', 'sanctoria-companion' ), 'secondary', 'submit', false ); ?>
		</form>
	</div>
	<?php
}

/**
 * Store a one-shot admin notice for the current user.
 *
 * @param string $type    ok or error.
 * @param string $message Message.
 * @param string $link    Optional URL for a button under the message.
 */
function sanctoria_companion_child_theme_notice( $type, $message, $link = '' ) {
	set_transient(
		'sanctoria_companion_child_notice_' . get_current_user_id(),
		array(
			'type'    => $type,
			'message' => $message,
			'link'    => $link,
		),
		60
	);
}

/**
 * Redirect back to the child theme screen.
 */
function sanctoria_companion_child_theme_redirect() {
	wp_safe_redirect( sanctoria_companion_admin_url( 'child-theme' ) );
	exit;
}

/**
 * Unique, safe folder slug for a new child theme.
 *
 * @param string $name Display name.
 * @return string|WP_Error
 */
function sanctoria_companion_child_theme_slug( $name ) {
	$base = sanitize_title( $name );
	if ( '' === $base ) {
		$base = 'sanctoria-child';
	}
	if ( strlen( $base ) < 2 ) {
		return new WP_Error( 'invalid_name', __( 'Please enter a longer name.', 'sanctoria-companion' ) );
	}
	if ( 'sanctoria' === $base ) {
		$base = 'sanctoria-child';
	}
	$slug = $base;
	$i    = 2;
	while ( file_exists( trailingslashit( get_theme_root() ) . $slug ) ) {
		$slug = $base . '-' . $i;
		++$i;
		if ( $i > 50 ) {
			return new WP_Error( 'exists', __( 'A child theme with this name already exists. Choose a different name.', 'sanctoria-companion' ) );
		}
	}
	return $slug;
}

/**
 * Initialize WP_Filesystem for writing a child theme.
 *
 * @return bool
 */
function sanctoria_companion_child_theme_filesystem() {
	global $wp_filesystem;
	if ( $wp_filesystem instanceof WP_Filesystem_Base ) {
		return true;
	}
	$url = wp_nonce_url( admin_url( 'admin-post.php?action=sanctoria_companion_create_child' ), 'sanctoria_companion_create_child' );
	ob_start();
	$creds = request_filesystem_credentials( $url, '', false, get_theme_root(), array( 'action', 'child_name', 'screenshot_id', '_wpnonce', '_wp_http_referer' ) );
	$form  = ob_get_clean();
	if ( false === $creds ) {
		if ( $form ) {
			echo $form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- request_filesystem_credentials markup.
		}
		return false;
	}
	if ( ! WP_Filesystem( $creds ) ) {
		ob_start();
		request_filesystem_credentials( $url, '', true, get_theme_root(), array( 'action', 'child_name', 'screenshot_id', '_wpnonce', '_wp_http_referer' ) );
		echo ob_get_clean(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- request_filesystem_credentials markup.
		return false;
	}
	return true;
}

/**
 * Handle child theme creation.
 */
function sanctoria_companion_handle_create_child() {
	if ( ! sanctoria_companion_child_theme_can() ) {
		wp_die( esc_html__( 'You are not allowed to create a child theme.', 'sanctoria-companion' ), 403 );
	}
	check_admin_referer( 'sanctoria_companion_create_child' );
	if ( ! sanctoria_companion_theme_active() ) {
		sanctoria_companion_child_theme_notice( 'error', __( 'Activate the Sanctoria theme first.', 'sanctoria-companion' ) );
		sanctoria_companion_child_theme_redirect();
	}

	$name = isset( $_POST['child_name'] ) ? sanitize_text_field( wp_unslash( $_POST['child_name'] ) ) : '';
	if ( '' === $name ) {
		sanctoria_companion_child_theme_notice( 'error', __( 'Please enter a name for the child theme.', 'sanctoria-companion' ) );
		sanctoria_companion_child_theme_redirect();
	}

	$slug = sanctoria_companion_child_theme_slug( $name );
	if ( is_wp_error( $slug ) ) {
		sanctoria_companion_child_theme_notice( 'error', $slug->get_error_message() );
		sanctoria_companion_child_theme_redirect();
	}

	if ( ! sanctoria_companion_child_theme_filesystem() ) {
		return;
	}

	global $wp_filesystem;
	$root = trailingslashit( get_theme_root() );
	$dir  = $root . $slug;
	if ( ! $wp_filesystem->mkdir( $dir, FS_CHMOD_DIR ) ) {
		sanctoria_companion_child_theme_notice( 'error', __( 'Could not create the theme folder. Check that WordPress can write to wp-content/themes.', 'sanctoria-companion' ) );
		sanctoria_companion_child_theme_redirect();
	}

	$fn_prefix = 'stc_' . str_replace( '-', '_', $slug );
	$style     = "/*\n"
		. 'Theme Name: ' . $name . "\n"
		. 'Template: sanctoria' . "\n"
		. 'Author: ' . wp_get_current_user()->display_name . "\n"
		. 'Description: ' . sprintf(
			/* translators: %s: parent brand name. */
			__( 'A child theme of %s. Add your own CSS and PHP here so they are kept when the parent theme is updated.', 'sanctoria-companion' ),
			sanctoria_companion_brand()
		) . "\n"
		. "Version: 1.0.0\n"
		. "Requires at least: 6.6\n"
		. "Tested up to: 7.1\n"
		. "Requires PHP: 7.4\n"
		. "License: GNU General Public License v2 or later\n"
		. "License URI: https://www.gnu.org/licenses/gpl-2.0.html\n"
		. 'Text Domain: ' . $slug . "\n"
		. "*/\n\n"
		. "/*\n * Your CSS goes below this line. It loads after the parent theme's styles.\n */\n";

	$functions = "<?php\n"
		. "/**\n * " . $name . " functions.\n *\n * @package " . $name . "\n */\n\n"
		. "if ( ! defined( 'ABSPATH' ) ) {\n\texit;\n}\n\n"
		. "/**\n * Load this child theme's style.css after the parent stylesheet.\n */\n"
		. 'function ' . $fn_prefix . "_enqueue_styles() {\n"
		. "\twp_enqueue_style(\n"
		. "\t\t'" . $slug . "-style',\n"
		. "\t\tget_stylesheet_uri(),\n"
		. "\t\tarray( 'sanctoria-style' ),\n"
		. "\t\twp_get_theme()->get( 'Version' )\n"
		. "\t);\n"
		. "}\n"
		. 'add_action( \'wp_enqueue_scripts\', \'' . $fn_prefix . "_enqueue_styles', 20 );\n\n"
		. "/*\n * Your PHP goes below this line.\n */\n";

	$ok = $wp_filesystem->put_contents( $dir . '/style.css', $style, FS_CHMOD_FILE )
		&& $wp_filesystem->put_contents( $dir . '/functions.php', $functions, FS_CHMOD_FILE );
	if ( ! $ok ) {
		$wp_filesystem->rmdir( $dir, true );
		sanctoria_companion_child_theme_notice( 'error', __( 'Could not write the child theme files.', 'sanctoria-companion' ) );
		sanctoria_companion_child_theme_redirect();
	}

	$shot_id = isset( $_POST['screenshot_id'] ) ? absint( wp_unslash( $_POST['screenshot_id'] ) ) : 0;
	$copied  = false;
	if ( $shot_id ) {
		$path = get_attached_file( $shot_id );
		if ( $path && is_readable( $path ) ) {
			$copied = $wp_filesystem->copy( $path, $dir . '/screenshot.png', true, FS_CHMOD_FILE );
		}
	}
	if ( ! $copied ) {
		$default = sanctoria_companion_child_starter_dir() . 'screenshot.png';
		if ( is_readable( $default ) ) {
			$wp_filesystem->copy( $default, $dir . '/screenshot.png', true, FS_CHMOD_FILE );
		}
	}

	$parent_mods = get_option( 'theme_mods_sanctoria' );
	$child_mods  = get_option( 'theme_mods_' . $slug );
	if ( is_array( $parent_mods ) ) {
		update_option( 'theme_mods_' . $slug, array_merge( $parent_mods, is_array( $child_mods ) ? $child_mods : array() ) );
	}

	/* translators: %s: child theme name. */
	sanctoria_companion_child_theme_notice( 'ok', sprintf( __( '“%s” was created. It is not active yet: activate it under Appearance > Themes when you are ready. Your Customizer settings were copied to it, so the site should look the same. Add your own CSS in the child’s style.css, or PHP in functions.php.', 'sanctoria-companion' ), $name ), admin_url( 'themes.php' ) );
	sanctoria_companion_child_theme_redirect();
}
add_action( 'admin_post_sanctoria_companion_create_child', 'sanctoria_companion_handle_create_child' );

/**
 * Stream the official Sanctoria Child zip.
 */
function sanctoria_companion_handle_download_child() {
	if ( ! sanctoria_companion_child_theme_can() ) {
		wp_die( esc_html__( 'You are not allowed to download this file.', 'sanctoria-companion' ), 403 );
	}
	check_admin_referer( 'sanctoria_companion_download_child' );

	$dir = sanctoria_companion_child_starter_dir();
	if ( ! is_dir( $dir ) ) {
		wp_die( esc_html__( 'The starter child theme is missing from this plugin.', 'sanctoria-companion' ), 500 );
	}

	if ( ! class_exists( 'ZipArchive' ) ) {
		wp_die( esc_html__( 'This server cannot build a zip file (the ZipArchive PHP extension is not available).', 'sanctoria-companion' ), 500 );
	}

	$tmp = wp_tempnam( 'sanctoria-child-' );
	$zip = new ZipArchive();
	if ( true !== $zip->open( $tmp, ZipArchive::OVERWRITE ) ) {
		wp_die( esc_html__( 'Could not create the zip file.', 'sanctoria-companion' ), 500 );
	}
	foreach ( array( 'style.css', 'functions.php', 'readme.txt', 'screenshot.png' ) as $file ) {
		$path = $dir . $file;
		if ( is_readable( $path ) ) {
			$zip->addFile( $path, 'sanctoria-child/' . $file );
		}
	}
	$zip->close();

	nocache_headers();
	header( 'Content-Type: application/zip' );
	header( 'Content-Disposition: attachment; filename="sanctoria-child-1.0.0.zip"' );
	header( 'Content-Length: ' . (string) filesize( $tmp ) );
	readfile( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- Temporary download stream.
	unlink( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Temporary file.
	exit;
}
add_action( 'admin_post_sanctoria_companion_download_child', 'sanctoria_companion_handle_download_child' );
