<?php
/**
 * Post Type Builder screen.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keys WordPress reserves or that would clash with core query vars.
 *
 * @return string[]
 */
function sanctoria_companion_ptb_reserved() {
	return array( 'post', 'page', 'attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset', 'oembed_cache', 'user_request', 'wp_block', 'wp_template', 'wp_template_part', 'wp_global_styles', 'wp_navigation', 'wp_font_family', 'wp_font_face', 'action', 'author', 'order', 'orderby', 'theme', 'type', 'category', 'tag', 'post_tag', 'nav_menu', 'link_category', 'post_format', 'term', 'taxonomy', 'name', 'page_id', 'p', 's', 'search', 'year', 'month', 'day', 'feed', 'paged', 'comments', 'embed', 'fields', 'cat', 'attachment_id', 'static', 'preview', 'sentence', 'withcomments', 'calendar' );
}

/**
 * Dashicons offered for the menu icon.
 *
 * @return string[]
 */
function sanctoria_companion_ptb_icons() {
	return array( 'dashicons-admin-post', 'dashicons-portfolio', 'dashicons-format-gallery', 'dashicons-images-alt2', 'dashicons-groups', 'dashicons-businessperson', 'dashicons-testimonial', 'dashicons-calendar-alt', 'dashicons-location', 'dashicons-store', 'dashicons-cart', 'dashicons-products', 'dashicons-book', 'dashicons-welcome-learn-more', 'dashicons-awards', 'dashicons-star-filled', 'dashicons-heart', 'dashicons-megaphone', 'dashicons-video-alt3', 'dashicons-microphone', 'dashicons-hammer', 'dashicons-building', 'dashicons-food', 'dashicons-car', 'dashicons-palmtree', 'dashicons-clipboard', 'dashicons-list-view', 'dashicons-admin-links' );
}

/**
 * Screen URL.
 *
 * @param array $args Query args.
 * @return string
 */
function sanctoria_companion_ptb_url( $args = array() ) {
	return sanctoria_companion_admin_url( 'post-types', $args );
}

/**
 * Validate a new key; returns an error message or ''.
 *
 * @param string $key  Key.
 * @param string $kind post_types or taxonomies.
 * @return string
 */
function sanctoria_companion_ptb_key_error( $key, $kind ) {
	$max = 'post_types' === $kind ? 20 : 32;
	if ( '' === $key || ! preg_match( '/^[a-z][a-z0-9_\-]*$/', $key ) ) {
		return __( 'The key must start with a letter and use only lowercase letters, numbers, dashes and underscores.', 'sanctoria-companion' );
	}
	if ( strlen( $key ) > $max ) {
		/* translators: %d: maximum length. */
		return sprintf( __( 'The key can be at most %d characters long.', 'sanctoria-companion' ), $max );
	}
	if ( in_array( $key, sanctoria_companion_ptb_reserved(), true ) || post_type_exists( $key ) || taxonomy_exists( $key ) ) {
		return __( 'That key is reserved or already used by WordPress, the theme or another plugin. Please choose another.', 'sanctoria-companion' );
	}
	return '';
}

/**
 * Save a post type or taxonomy.
 */
function sanctoria_companion_ptb_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'sanctoria-companion' ), 403 );
	}
	check_admin_referer( 'sanctoria_companion_ptb_save' );

	$kind = isset( $_POST['kind'] ) && 'taxonomies' === $_POST['kind'] ? 'taxonomies' : 'post_types';
	$key  = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
	$is   = isset( $_POST['existing'] ) && '1' === $_POST['existing'];
	$data = sanctoria_companion_ptb_get();

	$singular = isset( $_POST['singular'] ) ? sanitize_text_field( wp_unslash( $_POST['singular'] ) ) : '';
	$plural   = isset( $_POST['plural'] ) ? sanitize_text_field( wp_unslash( $_POST['plural'] ) ) : '';
	$slug     = isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '';
	$back     = array(
		'action' => $is ? 'edit' : 'add',
		'kind'   => $kind,
		'key'    => $key,
	);

	if ( $is ) {
		if ( ! isset( $data[ $kind ][ $key ] ) ) {
			wp_safe_redirect( sanctoria_companion_ptb_url( array( 'sanctoria_msg' => 'missing' ) ) );
			exit;
		}
	} else {
		$error = sanctoria_companion_ptb_key_error( $key, $kind );
		if ( $error ) {
			set_transient( 'sanctoria_companion_ptb_error_' . get_current_user_id(), $error, 60 );
			wp_safe_redirect( sanctoria_companion_ptb_url( $back + array( 'sanctoria_msg' => 'error' ) ) );
			exit;
		}
	}
	if ( '' === $singular || '' === $plural ) {
		set_transient( 'sanctoria_companion_ptb_error_' . get_current_user_id(), __( 'Please fill in the singular and plural names.', 'sanctoria-companion' ), 60 );
		wp_safe_redirect( sanctoria_companion_ptb_url( $back + array( 'sanctoria_msg' => 'error' ) ) );
		exit;
	}

	$flags = array();
	foreach ( array( 'public', 'show_in_rest', 'has_archive', 'hierarchical', 'elementor' ) as $flag ) {
		$flags[ $flag ] = ! empty( $_POST[ $flag ] ) ? 1 : 0;
	}

	if ( 'post_types' === $kind ) {
		$supports = isset( $_POST['supports'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['supports'] ) ) : array();
		$icon     = isset( $_POST['menu_icon'] ) ? sanitize_key( wp_unslash( $_POST['menu_icon'] ) ) : '';
		$cfg      = array(
			'singular'  => $singular,
			'plural'    => $plural,
			'slug'      => $slug ? $slug : $key,
			'menu_icon' => in_array( $icon, sanctoria_companion_ptb_icons(), true ) ? $icon : 'dashicons-admin-post',
			'supports'  => array_values( array_intersect( $supports, array_keys( sanctoria_companion_ptb_supports() ) ) ),
		) + $flags;
	} else {
		$types = isset( $_POST['object_types'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['object_types'] ) ) : array();
		$cfg   = array(
			'singular'     => $singular,
			'plural'       => $plural,
			'slug'         => $slug ? $slug : $key,
			'object_types' => array_values( array_filter( $types, 'post_type_exists' ) ),
			'public'       => $flags['public'],
			'show_in_rest' => $flags['show_in_rest'],
			'hierarchical' => $flags['hierarchical'],
		);
	}

	$data[ $kind ][ $key ] = $cfg;
	update_option( 'sanctoria_companion_custom_types', $data );
	update_option( 'sanctoria_companion_flush_rewrite', 1, false );
	wp_safe_redirect( sanctoria_companion_ptb_url( array( 'sanctoria_msg' => $is ? 'updated' : 'created' ) ) );
	exit;
}
add_action( 'admin_post_sanctoria_companion_ptb_save', 'sanctoria_companion_ptb_save' );

/**
 * Delete a definition. Content (posts and terms) stays in the database.
 */
function sanctoria_companion_ptb_delete() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'sanctoria-companion' ), 403 );
	}
	$kind = isset( $_POST['kind'] ) && 'taxonomies' === $_POST['kind'] ? 'taxonomies' : 'post_types';
	$key  = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
	check_admin_referer( 'sanctoria_companion_ptb_delete_' . $kind . '_' . $key );
	$data = sanctoria_companion_ptb_get();
	unset( $data[ $kind ][ $key ] );
	update_option( 'sanctoria_companion_custom_types', $data );
	update_option( 'sanctoria_companion_flush_rewrite', 1, false );
	wp_safe_redirect( sanctoria_companion_ptb_url( array( 'sanctoria_msg' => 'deleted' ) ) );
	exit;
}
add_action( 'admin_post_sanctoria_companion_ptb_delete', 'sanctoria_companion_ptb_delete' );

/**
 * Number of items stored for a post type or taxonomy.
 *
 * @param string $kind Kind.
 * @param string $key  Key.
 * @return int
 */
function sanctoria_companion_ptb_count( $kind, $key ) {
	global $wpdb;
	if ( 'post_types' === $kind ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Counts every status, including trash, for the deletion warning.
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s AND post_status <> 'auto-draft'", $key ) );
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Counts terms even when the taxonomy is not registered.
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", $key ) );
}

/**
 * Render the screen.
 */
function sanctoria_companion_render_post_types() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to view this page.', 'sanctoria-companion' ), 403 );
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Navigation only; changes go through nonce-checked admin-post handlers.
	$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
	$kind   = isset( $_GET['kind'] ) && 'taxonomies' === $_GET['kind'] ? 'taxonomies' : 'post_types';
	$key    = isset( $_GET['key'] ) ? sanitize_key( wp_unslash( $_GET['key'] ) ) : '';
	$msg    = isset( $_GET['sanctoria_msg'] ) ? sanitize_key( wp_unslash( $_GET['sanctoria_msg'] ) ) : '';
	// phpcs:enable
	$data = sanctoria_companion_ptb_get();
	?>
	<div class="wrap sc-wrap">
		<?php sanctoria_companion_screen_header( __( 'Post Type Builder', 'sanctoria-companion' ) ); ?>
		<?php sanctoria_companion_ptb_message( $msg ); ?>
		<?php
		if ( in_array( $action, array( 'add', 'edit' ), true ) ) {
			sanctoria_companion_ptb_form( $kind, $key, 'edit' === $action && isset( $data[ $kind ][ $key ] ) ? $data[ $kind ][ $key ] : null );
		} elseif ( 'delete' === $action && isset( $data[ $kind ][ $key ] ) ) {
			sanctoria_companion_ptb_delete_screen( $kind, $key, $data[ $kind ][ $key ] );
		} else {
			sanctoria_companion_ptb_list( $data );
		}
		?>
	</div>
	<?php
}

/**
 * Status messages.
 *
 * @param string $msg Code.
 */
function sanctoria_companion_ptb_message( $msg ) {
	$messages = array(
		'created' => array( 'success', __( 'Saved. The new menu item appears in the admin menu.', 'sanctoria-companion' ) ),
		'updated' => array( 'success', __( 'Changes saved.', 'sanctoria-companion' ) ),
		'deleted' => array( 'success', __( 'Removed. Its content is still in the database.', 'sanctoria-companion' ) ),
		'missing' => array( 'error', __( 'That item no longer exists.', 'sanctoria-companion' ) ),
	);
	if ( 'error' === $msg ) {
		$error = get_transient( 'sanctoria_companion_ptb_error_' . get_current_user_id() );
		delete_transient( 'sanctoria_companion_ptb_error_' . get_current_user_id() );
		if ( $error ) {
			$messages['error'] = array( 'error', $error );
		}
	}
	if ( isset( $messages[ $msg ] ) ) {
		printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $messages[ $msg ][0] ), esc_html( $messages[ $msg ][1] ) );
	}
}

/**
 * Overview tables.
 *
 * @param array $data Definitions.
 */
function sanctoria_companion_ptb_list( $data ) {
	?>
	<p class="sc-lead"><?php esc_html_e( 'Create your own content types (such as Events, Services or Recipes) and ways to group them (such as Event Types). They work with the block editor, Elementor and your theme’s archive templates. Removing one here never deletes its content.', 'sanctoria-companion' ); ?></p>
	<?php
	$sections = array(
		'post_types' => array( __( 'Post types', 'sanctoria-companion' ), __( 'Add post type', 'sanctoria-companion' ), __( 'No custom post types yet.', 'sanctoria-companion' ) ),
		'taxonomies' => array( __( 'Taxonomies', 'sanctoria-companion' ), __( 'Add taxonomy', 'sanctoria-companion' ), __( 'No custom taxonomies yet.', 'sanctoria-companion' ) ),
	);
	foreach ( $sections as $kind => $text ) :
		?>
		<section class="sc-ptb-section">
			<h2><?php echo esc_html( $text[0] ); ?> <a class="page-title-action" href="
			<?php
			echo esc_url(
				sanctoria_companion_ptb_url(
					array(
						'action' => 'add',
						'kind'   => $kind,
					)
				)
			);
			?>
				"><?php echo esc_html( $text[1] ); ?></a></h2>
			<table class="widefat striped">
				<thead><tr>
					<th scope="col"><?php esc_html_e( 'Name', 'sanctoria-companion' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Key', 'sanctoria-companion' ); ?></th>
					<th scope="col"><?php esc_html_e( 'URL slug', 'sanctoria-companion' ); ?></th>
					<th scope="col"><?php echo 'post_types' === $kind ? esc_html__( 'Items', 'sanctoria-companion' ) : esc_html__( 'Used by', 'sanctoria-companion' ); ?></th>
				</tr></thead>
				<tbody>
				<?php if ( empty( $data[ $kind ] ) ) : ?>
					<tr><td colspan="4" class="sc-muted"><?php echo esc_html( $text[2] ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $data[ $kind ] as $key => $cfg ) : ?>
					<tr>
						<td>
							<strong><a href="
							<?php
							echo esc_url(
								sanctoria_companion_ptb_url(
									array(
										'action' => 'edit',
										'kind'   => $kind,
										'key'    => $key,
									)
								)
							);
							?>
												"><?php echo esc_html( $cfg['plural'] ); ?></a></strong>
							<div class="row-actions">
								<span class="edit"><a href="
								<?php
								echo esc_url(
									sanctoria_companion_ptb_url(
										array(
											'action' => 'edit',
											'kind'   => $kind,
											'key'    => $key,
										)
									)
								);
								?>
															"><?php esc_html_e( 'Edit', 'sanctoria-companion' ); ?></a> | </span>
								<?php if ( 'post_types' === $kind && post_type_exists( $key ) ) : ?>
									<span><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . $key ) ); ?>"><?php esc_html_e( 'View items', 'sanctoria-companion' ); ?></a> | </span>
								<?php endif; ?>
								<span class="trash"><a class="submitdelete" href="
								<?php
								echo esc_url(
									sanctoria_companion_ptb_url(
										array(
											'action' => 'delete',
											'kind'   => $kind,
											'key'    => $key,
										)
									)
								);
								?>
																					"><?php esc_html_e( 'Remove', 'sanctoria-companion' ); ?></a></span>
							</div>
						</td>
						<td><code><?php echo esc_html( $key ); ?></code></td>
						<td><code>/<?php echo esc_html( $cfg['slug'] ); ?>/</code></td>
						<td>
							<?php
							if ( 'post_types' === $kind ) {
								echo esc_html( number_format_i18n( sanctoria_companion_ptb_count( $kind, $key ) ) );
							} else {
								$labels = array();
								foreach ( (array) $cfg['object_types'] as $type ) {
									$obj      = get_post_type_object( $type );
									$labels[] = $obj ? $obj->labels->name : $type;
								}
								echo esc_html( $labels ? implode( ', ', $labels ) : '—' );
							}
							?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</section>
		<?php
	endforeach;
}

/**
 * Add/edit form.
 *
 * @param string     $kind Kind.
 * @param string     $key  Key (edit).
 * @param array|null $cfg  Existing config.
 */
function sanctoria_companion_ptb_form( $kind, $key, $cfg ) {
	$is    = is_array( $cfg );
	$post  = 'post_types' === $kind;
	$cfg   = $is ? $cfg : array(
		'singular'     => '',
		'plural'       => '',
		'slug'         => '',
		'menu_icon'    => 'dashicons-admin-post',
		'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ),
		'public'       => 1,
		'show_in_rest' => 1,
		'has_archive'  => 1,
		'hierarchical' => $post ? 0 : 1,
		'elementor'    => 1,
		'object_types' => array(),
	);
	$title = $post
		? ( $is ? __( 'Edit post type', 'sanctoria-companion' ) : __( 'Add post type', 'sanctoria-companion' ) )
		: ( $is ? __( 'Edit taxonomy', 'sanctoria-companion' ) : __( 'Add taxonomy', 'sanctoria-companion' ) );
	$v     = function ( $field ) use ( $cfg ) {
		return isset( $cfg[ $field ] ) ? $cfg[ $field ] : '';
	};
	?>
	<p><a href="<?php echo esc_url( sanctoria_companion_ptb_url() ); ?>">&larr; <?php esc_html_e( 'Back to Post Type Builder', 'sanctoria-companion' ); ?></a></p>
	<form class="sc-card sc-ptb-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<h2><?php echo esc_html( $title ); ?></h2>
		<input type="hidden" name="action" value="sanctoria_companion_ptb_save">
		<input type="hidden" name="kind" value="<?php echo esc_attr( $kind ); ?>">
		<input type="hidden" name="existing" value="<?php echo $is ? '1' : '0'; ?>">
		<?php wp_nonce_field( 'sanctoria_companion_ptb_save' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="sc-singular"><?php esc_html_e( 'Singular name', 'sanctoria-companion' ); ?></label></th>
				<td><input id="sc-singular" name="singular" type="text" class="regular-text" required value="<?php echo esc_attr( $v( 'singular' ) ); ?>" placeholder="<?php echo $post ? esc_attr__( 'Event', 'sanctoria-companion' ) : esc_attr__( 'Event Type', 'sanctoria-companion' ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="sc-plural"><?php esc_html_e( 'Plural name', 'sanctoria-companion' ); ?></label></th>
				<td><input id="sc-plural" name="plural" type="text" class="regular-text" required value="<?php echo esc_attr( $v( 'plural' ) ); ?>" placeholder="<?php echo $post ? esc_attr__( 'Events', 'sanctoria-companion' ) : esc_attr__( 'Event Types', 'sanctoria-companion' ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="sc-key"><?php esc_html_e( 'Key', 'sanctoria-companion' ); ?></label></th>
				<td>
					<input id="sc-key" name="key" type="text" class="regular-text code" required pattern="[a-z][a-z0-9_\-]*" maxlength="<?php echo $post ? 20 : 32; ?>" value="<?php echo esc_attr( $key ); ?>" <?php echo $is ? 'readonly' : ''; ?>>
					<p class="description"><?php echo $is ? esc_html__( 'The key cannot be changed, because content is stored under it.', 'sanctoria-companion' ) : esc_html__( 'Internal name, e.g. event. Lowercase letters, numbers, dashes and underscores. It cannot be changed later.', 'sanctoria-companion' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="sc-slug"><?php esc_html_e( 'URL slug', 'sanctoria-companion' ); ?></label></th>
				<td><input id="sc-slug" name="slug" type="text" class="regular-text code" value="<?php echo esc_attr( $v( 'slug' ) ); ?>"><p class="description"><?php esc_html_e( 'Used in web addresses, e.g. events gives yoursite.com/events/. Defaults to the key.', 'sanctoria-companion' ); ?></p></td>
			</tr>
			<?php if ( $post ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Features', 'sanctoria-companion' ); ?></th>
					<td><fieldset class="sc-checks">
						<?php foreach ( sanctoria_companion_ptb_supports() as $feature => $label ) : ?>
							<label><input type="checkbox" name="supports[]" value="<?php echo esc_attr( $feature ); ?>" <?php checked( in_array( $feature, (array) $v( 'supports' ), true ) ); ?>> <?php echo esc_html( $label ); ?></label>
						<?php endforeach; ?>
					</fieldset></td>
				</tr>
				<tr>
					<th scope="row"><label for="sc-icon"><?php esc_html_e( 'Menu icon', 'sanctoria-companion' ); ?></label></th>
					<td><select id="sc-icon" name="menu_icon">
						<?php foreach ( sanctoria_companion_ptb_icons() as $icon ) : ?>
							<option value="<?php echo esc_attr( $icon ); ?>" <?php selected( $v( 'menu_icon' ), $icon ); ?>><?php echo esc_html( ucwords( str_replace( array( 'dashicons-', '-' ), array( '', ' ' ), $icon ) ) ); ?></option>
						<?php endforeach; ?>
					</select> <span class="dashicons <?php echo esc_attr( $v( 'menu_icon' ) ); ?>" aria-hidden="true"></span></td>
				</tr>
			<?php else : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Use with', 'sanctoria-companion' ); ?></th>
					<td><fieldset class="sc-checks">
						<?php foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $type ) : ?>
							<?php
							if ( in_array( $type->name, array( 'attachment', 'wp_block', 'wp_navigation', 'elementor_library' ), true ) ) {
								continue;
							}
							?>
							<label><input type="checkbox" name="object_types[]" value="<?php echo esc_attr( $type->name ); ?>" <?php checked( in_array( $type->name, (array) $v( 'object_types' ), true ) ); ?>> <?php echo esc_html( $type->labels->name ); ?></label>
						<?php endforeach; ?>
					</fieldset></td>
				</tr>
			<?php endif; ?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Options', 'sanctoria-companion' ); ?></th>
				<td><fieldset>
					<label><input type="checkbox" name="public" value="1" <?php checked( $v( 'public' ) ); ?>> <?php esc_html_e( 'Public (visible on the site)', 'sanctoria-companion' ); ?></label><br>
					<label><input type="checkbox" name="show_in_rest" value="1" <?php checked( $v( 'show_in_rest' ) ); ?>> <?php esc_html_e( 'Use the block editor and REST API', 'sanctoria-companion' ); ?></label><br>
					<label><input type="checkbox" name="hierarchical" value="1" <?php checked( $v( 'hierarchical' ) ); ?>> <?php echo $post ? esc_html__( 'Hierarchical (items can have parents, like pages)', 'sanctoria-companion' ) : esc_html__( 'Hierarchical (like categories; unchecked works like tags)', 'sanctoria-companion' ); ?></label>
					<?php if ( $post ) : ?>
						<br><label><input type="checkbox" name="has_archive" value="1" <?php checked( $v( 'has_archive' ) ); ?>> <?php esc_html_e( 'Archive page listing all items', 'sanctoria-companion' ); ?></label>
						<br><label><input type="checkbox" name="elementor" value="1" <?php checked( $v( 'elementor' ) ); ?>> <?php esc_html_e( 'Allow editing with Elementor', 'sanctoria-companion' ); ?></label>
					<?php endif; ?>
				</fieldset></td>
			</tr>
		</table>
		<?php submit_button( $is ? __( 'Save changes', 'sanctoria-companion' ) : $title ); ?>
	</form>
	<?php
}

/**
 * Removal confirmation with a content warning.
 *
 * @param string $kind Kind.
 * @param string $key  Key.
 * @param array  $cfg  Config.
 */
function sanctoria_companion_ptb_delete_screen( $kind, $key, $cfg ) {
	$count = sanctoria_companion_ptb_count( $kind, $key );
	?>
	<p><a href="<?php echo esc_url( sanctoria_companion_ptb_url() ); ?>">&larr; <?php esc_html_e( 'Back to Post Type Builder', 'sanctoria-companion' ); ?></a></p>
	<div class="sc-warning">
		<h2>
			<?php
			/* translators: %s: post type or taxonomy name. */
			echo esc_html( sprintf( __( 'Remove “%s”?', 'sanctoria-companion' ), $cfg['plural'] ) );
			?>
		</h2>
		<p>
			<?php
			if ( 'post_types' === $kind ) {
				/* translators: %s: number of items. */
				echo esc_html( sprintf( _n( 'This post type has %s item.', 'This post type has %s items.', $count, 'sanctoria-companion' ), number_format_i18n( $count ) ) );
			} else {
				/* translators: %s: number of terms. */
				echo esc_html( sprintf( _n( 'This taxonomy has %s term.', 'This taxonomy has %s terms.', $count, 'sanctoria-companion' ), number_format_i18n( $count ) ) );
			}
			?>
		</p>
		<p><strong><?php esc_html_e( 'Nothing is deleted.', 'sanctoria-companion' ); ?></strong> <?php esc_html_e( 'The content stays in your database, but it disappears from the admin menu and its pages on your site stop working (they show “not found”). Menus or Elementor widgets that link to it will have broken links. To bring everything back, add a new one with exactly the same key.', 'sanctoria-companion' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="sanctoria_companion_ptb_delete">
			<input type="hidden" name="kind" value="<?php echo esc_attr( $kind ); ?>">
			<input type="hidden" name="key" value="<?php echo esc_attr( $key ); ?>">
			<?php wp_nonce_field( 'sanctoria_companion_ptb_delete_' . $kind . '_' . $key ); ?>
			<p>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Remove, keep content', 'sanctoria-companion' ); ?></button>
				<a class="button" href="<?php echo esc_url( sanctoria_companion_ptb_url() ); ?>"><?php esc_html_e( 'Cancel', 'sanctoria-companion' ); ?></a>
			</p>
		</form>
	</div>
	<?php
}
