<?php
/**
 * Icons Manager screen: enable sets, upload SVG sets, delete custom sets.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Redirect back to the Icons Manager with a message code.
 *
 * @param string $code Message code.
 */
function sanctoria_companion_icons_redirect( $code ) {
	wp_safe_redirect( sanctoria_companion_admin_url( 'icons', array( 'sanctoria_msg' => $code ) ) );
	exit;
}

/**
 * Save enabled/disabled state.
 */
function sanctoria_companion_icons_save_toggles() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'sanctoria-companion' ), 403 );
	}
	check_admin_referer( 'sanctoria_companion_icons_toggle' );
	$enabled = isset( $_POST['sets'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['sets'] ) ) : array();

	update_option( 'sanctoria_companion_icons_bundled', in_array( 'line', $enabled, true ) ? 1 : 0 );
	$sets = sanctoria_companion_custom_icon_sets();
	foreach ( $sets as $slug => $set ) {
		$sets[ $slug ]['enabled'] = in_array( $slug, $enabled, true ) ? 1 : 0;
	}
	update_option( 'sanctoria_companion_icon_sets', $sets );
	sanctoria_companion_icons_redirect( 'saved' );
}
add_action( 'admin_post_sanctoria_companion_icons_toggle', 'sanctoria_companion_icons_save_toggles' );

/**
 * Upload SVG files into a new or existing custom set.
 */
function sanctoria_companion_icons_upload() {
	if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'upload_files' ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'sanctoria-companion' ), 403 );
	}
	check_admin_referer( 'sanctoria_companion_icons_upload' );

	$label = isset( $_POST['set_name'] ) ? sanitize_text_field( wp_unslash( $_POST['set_name'] ) ) : '';
	$slug  = substr( sanitize_title( $label ), 0, 20 );
	if ( '' === $label || '' === $slug || 'line' === $slug ) {
		sanctoria_companion_icons_redirect( 'noname' );
	}

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- File array; each entry is validated and its contents sanitized below.
	$files = isset( $_FILES['icons'] ) && is_array( $_FILES['icons'] ) ? $_FILES['icons'] : array();
	if ( empty( $files['name'] ) || ! is_array( $files['name'] ) ) {
		sanctoria_companion_icons_redirect( 'nofiles' );
	}

	$dir = sanctoria_companion_icons_upload_dir( $slug );
	if ( ! wp_mkdir_p( $dir['path'] . '/svg' ) ) {
		sanctoria_companion_icons_redirect( 'nowrite' );
	}
	if ( ! file_exists( $dir['path'] . '/index.php' ) ) {
		file_put_contents( $dir['path'] . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Directory index guard.
	}

	$added    = 0;
	$rejected = 0;
	$count    = min( count( $files['name'] ), 500 );
	for ( $i = 0; $i < $count; $i++ ) {
		$name = sanitize_file_name( (string) $files['name'][ $i ] );
		$tmp  = (string) $files['tmp_name'][ $i ];
		if ( UPLOAD_ERR_OK !== (int) $files['error'][ $i ] || ! is_uploaded_file( $tmp ) || 'svg' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ) {
			++$rejected;
			continue;
		}
		$clean = Sanctoria_Companion_Svg_Sanitizer::sanitize( (string) file_get_contents( $tmp ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading the uploaded temp file.
		$icon  = strtolower( preg_replace( '/[^a-z0-9\-]+/i', '-', pathinfo( $name, PATHINFO_FILENAME ) ) );
		$icon  = trim( $icon, '-' );
		if ( false === $clean || '' === $icon ) {
			++$rejected;
			continue;
		}
		file_put_contents( $dir['path'] . '/svg/' . $icon . '.svg', $clean ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Writing a sanitized SVG into uploads.
		++$added;
	}

	$total = sanctoria_companion_icons_build_assets( $dir['path'], 'scx-' . $slug );
	if ( $total < 1 ) {
		sanctoria_companion_icons_delete_dir( $slug );
		sanctoria_companion_icons_redirect( 'invalid' );
	}

	$sets          = sanctoria_companion_custom_icon_sets();
	$sets[ $slug ] = array(
		'label'   => isset( $sets[ $slug ] ) ? $sets[ $slug ]['label'] : $label,
		'count'   => $total,
		'enabled' => 1,
		'ver'     => (string) time(),
	);
	update_option( 'sanctoria_companion_icon_sets', $sets );

	wp_safe_redirect(
		sanctoria_companion_admin_url(
			'icons',
			array(
				'sanctoria_msg' => 'uploaded',
				'added'         => $added,
				'rejected'      => $rejected,
			)
		)
	);
	exit;
}
add_action( 'admin_post_sanctoria_companion_icons_upload', 'sanctoria_companion_icons_upload' );

/**
 * Remove a custom set's directory.
 *
 * @param string $slug Set slug.
 */
function sanctoria_companion_icons_delete_dir( $slug ) {
	$slug = sanitize_key( $slug );
	if ( '' === $slug ) {
		return;
	}
	$dir = sanctoria_companion_icons_upload_dir( $slug );
	foreach ( (array) glob( $dir['path'] . '/svg/*.svg' ) as $file ) {
		wp_delete_file( $file );
	}
	foreach ( array( 'icons.css', 'icons.json', 'index.php' ) as $file ) {
		wp_delete_file( $dir['path'] . '/' . $file );
	}
	@rmdir( $dir['path'] . '/svg' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Best effort cleanup of our own empty folder.
	@rmdir( $dir['path'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Best effort cleanup of our own empty folder.
}

/**
 * Delete a custom set.
 */
function sanctoria_companion_icons_delete() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'sanctoria-companion' ), 403 );
	}
	$slug = isset( $_POST['set'] ) ? sanitize_key( wp_unslash( $_POST['set'] ) ) : '';
	check_admin_referer( 'sanctoria_companion_icons_delete_' . $slug );
	$sets = sanctoria_companion_custom_icon_sets();
	if ( isset( $sets[ $slug ] ) ) {
		unset( $sets[ $slug ] );
		update_option( 'sanctoria_companion_icon_sets', $sets );
		sanctoria_companion_icons_delete_dir( $slug );
	}
	sanctoria_companion_icons_redirect( 'deleted' );
}
add_action( 'admin_post_sanctoria_companion_icons_delete', 'sanctoria_companion_icons_delete' );

/**
 * Render the Icons Manager.
 */
function sanctoria_companion_render_icons() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to view this page.', 'sanctoria-companion' ), 403 );
	}
	$sets = sanctoria_companion_icon_sets();
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display-only message codes.
	$msg      = isset( $_GET['sanctoria_msg'] ) ? sanitize_key( wp_unslash( $_GET['sanctoria_msg'] ) ) : '';
	$added    = isset( $_GET['added'] ) ? absint( $_GET['added'] ) : 0;
	$rejected = isset( $_GET['rejected'] ) ? absint( $_GET['rejected'] ) : 0;
	// phpcs:enable
	$messages = array(
		'saved'    => array( 'success', __( 'Icon sets saved.', 'sanctoria-companion' ) ),
		'deleted'  => array( 'success', __( 'Icon set deleted.', 'sanctoria-companion' ) ),
		'noname'   => array( 'error', __( 'Please give the icon set a name.', 'sanctoria-companion' ) ),
		'nofiles'  => array( 'error', __( 'Please choose one or more SVG files.', 'sanctoria-companion' ) ),
		'nowrite'  => array( 'error', __( 'The uploads folder is not writable.', 'sanctoria-companion' ) ),
		'invalid'  => array( 'error', __( 'None of the files were valid SVG icons.', 'sanctoria-companion' ) ),
		/* translators: 1: number of icons added, 2: number of files skipped. */
		'uploaded' => array( 'success', sprintf( __( '%1$d icons added, %2$d files skipped (not SVG or unsafe).', 'sanctoria-companion' ), $added, $rejected ) ),
	);
	?>
	<div class="wrap sc-wrap">
		<?php sanctoria_companion_screen_header( __( 'Icons Manager', 'sanctoria-companion' ) ); ?>
		<?php if ( isset( $messages[ $msg ] ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( $messages[ $msg ][0] ); ?> is-dismissible"><p><?php echo esc_html( $messages[ $msg ][1] ); ?></p></div>
		<?php endif; ?>
		<p class="sc-lead"><?php esc_html_e( 'Enabled icon sets appear as tabs in the Elementor icon library (Icon, Icon Box, Icon List, Button and more). Icons are printed as inline SVG on your site, so they add no font files or extra requests.', 'sanctoria-companion' ); ?></p>
		<?php if ( ! defined( 'ELEMENTOR_VERSION' ) ) : ?>
			<div class="notice notice-info inline"><p><?php esc_html_e( 'Elementor is not active. Icon sets are kept and will show up in Elementor once it is activated.', 'sanctoria-companion' ); ?></p></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="sanctoria_companion_icons_toggle">
			<?php wp_nonce_field( 'sanctoria_companion_icons_toggle' ); ?>
			<div class="sc-icon-sets">
				<?php foreach ( $sets as $id => $set ) : ?>
					<?php $names = sanctoria_companion_icon_names( $set ); ?>
					<section class="sc-card sc-icon-set">
						<header class="sc-icon-set__head">
							<div>
								<h2><?php echo esc_html( $set['label'] ); ?></h2>
								<p class="description">
									<?php
									/* translators: %d: number of icons. */
									echo esc_html( sprintf( _n( '%d icon', '%d icons', count( $names ), 'sanctoria-companion' ), count( $names ) ) );
									echo ' &middot; ';
									echo $set['custom'] ? esc_html__( 'Uploaded', 'sanctoria-companion' ) : esc_html__( 'Included', 'sanctoria-companion' );
									?>
								</p>
							</div>
							<label class="sc-toggle">
								<input type="checkbox" name="sets[]" value="<?php echo esc_attr( $id ); ?>" <?php checked( $set['enabled'] ); ?>>
								<span class="sc-toggle__track" aria-hidden="true"></span>
								<span class="screen-reader-text">
									<?php
									/* translators: %s: icon set name. */
									echo esc_html( sprintf( __( 'Enable %s', 'sanctoria-companion' ), $set['label'] ) );
									?>
								</span>
							</label>
						</header>
						<ul class="sc-icon-grid">
							<?php foreach ( $names as $name ) : ?>
								<li title="<?php echo esc_attr( $name ); ?>"><img src="<?php echo esc_url( $set['url'] . 'svg/' . $name . '.svg?ver=' . $set['ver'] ); ?>" alt="" width="24" height="24" loading="lazy"><span><?php echo esc_html( $name ); ?></span></li>
							<?php endforeach; ?>
						</ul>
						<?php if ( $set['custom'] ) : ?>
							<button type="submit" class="button-link sc-link-danger" form="sc-delete-<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Delete set', 'sanctoria-companion' ); ?></button>
						<?php endif; ?>
					</section>
				<?php endforeach; ?>
			</div>
			<?php submit_button( __( 'Save icon sets', 'sanctoria-companion' ) ); ?>
		</form>

		<?php foreach ( $sets as $id => $set ) : ?>
			<?php if ( $set['custom'] ) : ?>
				<form id="sc-delete-<?php echo esc_attr( $id ); ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return window.confirm(this.dataset.confirm);" data-confirm="<?php esc_attr_e( 'Delete this icon set? Elementor widgets that use its icons will show no icon until you pick a new one.', 'sanctoria-companion' ); ?>">
					<input type="hidden" name="action" value="sanctoria_companion_icons_delete">
					<input type="hidden" name="set" value="<?php echo esc_attr( $id ); ?>">
					<?php wp_nonce_field( 'sanctoria_companion_icons_delete_' . $id ); ?>
				</form>
			<?php endif; ?>
		<?php endforeach; ?>

		<?php if ( current_user_can( 'upload_files' ) ) : ?>
			<section class="sc-card sc-upload">
				<h2><?php esc_html_e( 'Upload an icon set', 'sanctoria-companion' ); ?></h2>
				<p><?php esc_html_e( 'Choose one or more SVG files. Each file becomes one icon named after the file. Files are cleaned before saving: scripts, styles, links and anything else that is not plain drawing is removed. Uploading to an existing set name adds to it. Single-color icons work best; they take the color you pick in Elementor.', 'sanctoria-companion' ); ?></p>
				<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="sanctoria_companion_icons_upload">
					<?php wp_nonce_field( 'sanctoria_companion_icons_upload' ); ?>
					<p>
						<label for="sc-set-name"><?php esc_html_e( 'Set name', 'sanctoria-companion' ); ?></label><br>
						<input type="text" id="sc-set-name" name="set_name" class="regular-text" maxlength="40" required>
					</p>
					<p>
						<label for="sc-icons"><?php esc_html_e( 'SVG files', 'sanctoria-companion' ); ?></label><br>
						<input type="file" id="sc-icons" name="icons[]" accept=".svg,image/svg+xml" multiple required>
					</p>
					<?php submit_button( __( 'Upload icons', 'sanctoria-companion' ), 'secondary', 'submit', false ); ?>
				</form>
			</section>
		<?php endif; ?>
	</div>
	<?php
}
