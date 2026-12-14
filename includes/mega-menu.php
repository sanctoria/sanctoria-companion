<?php
/**
 * Mega menus (free): per top-level menu item mega panel with 2 to 6 columns,
 * second-level items as column headings, descriptions under links, and icons
 * from the Icons Manager on any menu item.
 *
 * Settings live in menu item meta (_sanctoria_mega). Add-ons extend them through
 * the sanctoria_companion_mega_fields action and the sanctoria_companion_mega_* filters.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SANCTORIA_COMPANION_MEGA_META = '_sanctoria_mega';

/**
 * Stored settings of a menu item, with defaults.
 *
 * @param int $item_id Menu item post id.
 * @return array
 */
function sanctoria_companion_mega_settings( $item_id ) {
	$saved = get_post_meta( $item_id, SANCTORIA_COMPANION_MEGA_META, true );
	return array_merge(
		array(
			'enabled' => false,
			'columns' => 4,
			'icon'    => '',
		),
		is_array( $saved ) ? $saved : array()
	);
}

/**
 * Icon choices for the datalist: "set:name" values.
 *
 * @return string[]
 */
function sanctoria_companion_mega_icon_choices() {
	$out = array();
	foreach ( sanctoria_companion_icon_sets( true ) as $id => $set ) {
		foreach ( sanctoria_companion_icon_names( $set ) as $name ) {
			$out[] = $id . ':' . $name;
		}
	}
	return $out;
}

/**
 * Inline SVG for a "set:name" icon value.
 *
 * @param string $value Icon value.
 * @return string
 */
function sanctoria_companion_mega_icon_svg( $value ) {
	$parts = explode( ':', (string) $value, 2 );
	if ( 2 !== count( $parts ) ) {
		return '';
	}
	$sets = sanctoria_companion_icon_sets( true );
	if ( ! isset( $sets[ $parts[0] ] ) ) {
		return '';
	}
	$prefix = $sets[ $parts[0] ]['prefix'];
	return sanctoria_companion_render_icon(
		array(
			'library' => 'sanctoria-' . $parts[0],
			'value'   => $prefix . ' ' . $prefix . '-' . sanitize_file_name( $parts[1] ),
		),
		array( 'class' => array( 'menu-item-icon' ) )
	);
}

/**
 * Menu item fields (Appearance > Menus).
 *
 * @param int     $item_id Item id.
 * @param WP_Post $item    Item.
 * @param int     $depth   Depth.
 */
function sanctoria_companion_mega_fields( $item_id, $item, $depth ) {
	if ( ! sanctoria_companion_theme_active() ) {
		return;
	}
	$s    = sanctoria_companion_mega_settings( $item_id );
	$base = 'sanctoria_mega[' . absint( $item_id ) . ']';
	?>
	<div class="sanctoria-mega-fields description-wide" data-depth="<?php echo esc_attr( $depth ); ?>">
		<input type="hidden" name="<?php echo esc_attr( $base ); ?>[present]" value="1">
		<p class="sanctoria-mega-fields__title"><strong><?php echo esc_html( sanctoria_companion_is_white_label() ? __( 'Mega menu and icon', 'sanctoria-companion' ) : __( 'Sanctoria: mega menu and icon', 'sanctoria-companion' ) ); ?></strong></p>
		<p class="sanctoria-mega-fields__top">
			<label>
				<input type="checkbox" name="<?php echo esc_attr( $base ); ?>[enabled]" value="1" <?php checked( ! empty( $s['enabled'] ) ); ?>>
				<?php esc_html_e( 'Show this item\'s submenu as a mega menu (top-level items only)', 'sanctoria-companion' ); ?>
			</label>
		</p>
		<p class="sanctoria-mega-fields__top">
			<label>
				<?php esc_html_e( 'Columns', 'sanctoria-companion' ); ?>
				<select name="<?php echo esc_attr( $base ); ?>[columns]">
					<?php foreach ( range( 2, 6 ) as $n ) : ?>
						<option value="<?php echo esc_attr( $n ); ?>" <?php selected( (int) $s['columns'], $n ); ?>><?php echo esc_html( $n ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<span class="description"><?php esc_html_e( 'Second-level items become column headings; their sub-items are the links.', 'sanctoria-companion' ); ?></span>
		</p>
		<p>
			<label>
				<?php esc_html_e( 'Icon', 'sanctoria-companion' ); ?>
				<input type="text" class="widefat" list="sanctoria-mega-icons" name="<?php echo esc_attr( $base ); ?>[icon]" value="<?php echo esc_attr( $s['icon'] ); ?>" placeholder="line:star">
			</label>
			<span class="description"><?php esc_html_e( 'Start typing to pick from the Icons Manager sets, for example line:phone.', 'sanctoria-companion' ); ?></span>
		</p>
		<?php
		/**
		 * Fires after the free mega menu fields of a menu item (add-ons add theirs).
		 *
		 * @param int     $item_id Item id.
		 * @param array   $s       Stored settings.
		 * @param int     $depth   Depth.
		 * @param WP_Post $item    Item.
		 */
		do_action( 'sanctoria_companion_mega_fields', $item_id, $s, $depth, $item );

		if ( ! defined( 'SANCTORIA_PRO_VERSION' ) && ! sanctoria_companion_is_white_label() && 0 === (int) $depth ) :
			?>
			<p class="sanctoria-mega-fields__pro description"><span class="sanctoria-hf-badge"><?php esc_html_e( 'Pro', 'sanctoria-companion' ); ?></span> <?php esc_html_e( 'Sanctoria Pro adds images, column widths, full or custom panel widths and Elementor templates as mega menu content.', 'sanctoria-companion' ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}
add_action( 'wp_nav_menu_item_custom_fields', 'sanctoria_companion_mega_fields', 10, 3 );

/**
 * A little CSS for the menu screen, added to the admin stylesheet queue.
 *
 * @param string $hook Admin page hook.
 */
function sanctoria_companion_mega_admin_style( $hook ) {
	if ( 'nav-menus.php' !== $hook || ! sanctoria_companion_theme_active() ) {
		return;
	}
	wp_register_style( 'sanctoria-companion-mega-admin', false, array(), SANCTORIA_COMPANION_VERSION );
	wp_enqueue_style( 'sanctoria-companion-mega-admin' );
	wp_add_inline_style(
		'sanctoria-companion-mega-admin',
		'.sanctoria-mega-fields{border-top:1px solid #dcdcde;clear:both;margin:10px 0 8px;padding-top:6px}.sanctoria-mega-fields p{margin:6px 0}.sanctoria-mega-fields[data-depth]:not([data-depth="0"]) .sanctoria-mega-fields__top{display:none}.sanctoria-hf-badge{background:#8c6a22;border-radius:3px;color:#fff;font-size:10px;font-style:normal;font-weight:700;padding:2px 5px;text-transform:uppercase}'
	);
}
add_action( 'admin_enqueue_scripts', 'sanctoria_companion_mega_admin_style' );

/**
 * One shared icon list for the menu screen.
 */
function sanctoria_companion_mega_admin_footer() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'nav-menus' !== $screen->id || ! sanctoria_companion_theme_active() ) {
		return;
	}
	echo '<datalist id="sanctoria-mega-icons">';
	foreach ( sanctoria_companion_mega_icon_choices() as $choice ) {
		echo '<option value="' . esc_attr( $choice ) . '"></option>';
	}
	echo '</datalist>';
}
add_action( 'admin_footer', 'sanctoria_companion_mega_admin_footer' );

/**
 * Save menu item fields. Runs for every saved item; items whose fields were not
 * posted (for example from the Customizer) keep their settings.
 *
 * @param int $menu_id Menu id.
 * @param int $item_id Item id.
 */
function sanctoria_companion_mega_save( $menu_id, $item_id ) {
	// Core verifies the update-nav_menu nonce before calling wp_update_nav_menu_item() from Appearance > Menus.
	if ( ! current_user_can( 'edit_theme_options' ) || ! isset( $_POST['sanctoria_mega'][ $item_id ]['present'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- See above.
		return;
	}
	$raw = sanctoria_companion_sanitize_deep( wp_unslash( $_POST['sanctoria_mega'][ $item_id ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized recursively here.
	$raw = is_array( $raw ) ? $raw : array();
	$s   = sanctoria_companion_mega_settings( $item_id );

	$s['enabled'] = ! empty( $raw['enabled'] );
	$s['columns'] = max( 2, min( 6, absint( $raw['columns'] ?? 4 ) ) );
	$icon         = isset( $raw['icon'] ) ? trim( sanitize_text_field( $raw['icon'] ) ) : '';
	$s['icon']    = preg_match( '/^[a-z0-9_-]+:[a-z0-9_.-]+$/i', $icon ) ? $icon : '';

	/**
	 * Filter mega menu settings before saving (add-ons sanitize their own keys).
	 *
	 * @param array $s       Settings.
	 * @param array $raw     Posted values, sanitized as plain text (keys as keys).
	 * @param int   $item_id Item id.
	 */
	$s = apply_filters( 'sanctoria_companion_mega_save', $s, $raw, $item_id );

	update_post_meta( $item_id, SANCTORIA_COMPANION_MEGA_META, $s );
	if ( $s['enabled'] || '' !== $s['icon'] ) {
		update_option( 'sanctoria_companion_mega_used', 1, true );
	}
	unset( $menu_id );
}
add_action( 'wp_update_nav_menu_item', 'sanctoria_companion_mega_save', 10, 2 );

/**
 * Whether mega menu features apply to a wp_nav_menu() call.
 *
 * @param stdClass $args Menu args.
 * @return bool
 */
function sanctoria_companion_mega_applies( $args ) {
	if ( ! sanctoria_companion_theme_active() || ! is_object( $args ) ) {
		return false;
	}
	$location = isset( $args->theme_location ) ? $args->theme_location : '';
	return in_array( $location, array( 'primary', 'mobile', 'secondary' ), true ) || ! empty( $args->sanctoria_submenu_toggles ) || ! empty( $args->sanctoria_mega );
}

/**
 * Add classes to menu items in mega panels.
 *
 * @param WP_Post[] $items Sorted menu items.
 * @param stdClass  $args  Menu args.
 * @return WP_Post[]
 */
function sanctoria_companion_mega_objects( $items, $args ) {
	if ( ! sanctoria_companion_mega_applies( $args ) ) {
		return $items;
	}
	$mega = array();
	foreach ( $items as $item ) {
		$s                    = sanctoria_companion_mega_settings( $item->ID );
		$item->sanctoria_mega = $s;
		$classes              = (array) $item->classes;
		if ( '' !== $s['icon'] ) {
			$classes[] = 'menu-item-has-icon';
		}
		if ( 0 === (int) $item->menu_item_parent && ! empty( $s['enabled'] ) ) {
			$mega[ $item->ID ] = true;
			$classes[]         = 'menu-item-mega';
			$classes[]         = 'mega-cols-' . absint( $s['columns'] );
		}
		$item->classes = $classes;
	}
	if ( $mega ) {
		$parents = array();
		foreach ( $items as $item ) {
			$parents[ $item->ID ] = (int) $item->menu_item_parent;
		}
		foreach ( $items as $item ) {
			$parent = (int) $item->menu_item_parent;
			if ( isset( $mega[ $parent ] ) ) {
				$item->classes[]           = 'mega-column';
				$item->sanctoria_mega_part = 'column';
			} elseif ( $parent && isset( $parents[ $parent ] ) && isset( $mega[ $parents[ $parent ] ] ) ) {
				$item->sanctoria_mega_part = 'link';
			}
		}
	}

	/**
	 * Filter menu items after mega menu classes are added.
	 *
	 * @param WP_Post[] $items Items.
	 * @param stdClass  $args  Menu args.
	 * @param array     $mega  Ids of top-level items with a mega panel.
	 */
	return apply_filters( 'sanctoria_companion_mega_objects', $items, $args, $mega );
}
add_filter( 'wp_nav_menu_objects', 'sanctoria_companion_mega_objects', 10, 2 );

/**
 * Icon before the title; description under links inside mega panels.
 *
 * @param string   $title Title HTML.
 * @param WP_Post  $item  Item.
 * @param stdClass $args  Args.
 * @param int      $depth Depth.
 * @return string
 */
function sanctoria_companion_mega_title( $title, $item, $args, $depth ) {
	if ( ! isset( $item->sanctoria_mega ) ) {
		return $title;
	}
	$icon = '' !== $item->sanctoria_mega['icon'] ? sanctoria_companion_mega_icon_svg( $item->sanctoria_mega['icon'] ) : '';
	$desc = ( ! empty( $item->sanctoria_mega_part ) && ! empty( $item->description ) ) ? '<span class="menu-item-description">' . esc_html( $item->description ) . '</span>' : '';
	$out  = $icon . '<span class="menu-item-text"><span class="menu-item-label">' . $title . '</span>' . $desc . '</span>';
	unset( $args, $depth );
	return $icon || ! empty( $item->sanctoria_mega_part ) ? $out : $title;
}
add_filter( 'nav_menu_item_title', 'sanctoria_companion_mega_title', 10, 4 );

/**
 * Front-end stylesheet once any mega menu or menu icon has been saved.
 */
function sanctoria_companion_mega_assets() {
	if ( ! sanctoria_companion_theme_active() || ! get_option( 'sanctoria_companion_mega_used' ) ) {
		return;
	}
	wp_enqueue_style( 'sanctoria-companion-mega', SANCTORIA_COMPANION_URL . 'assets/css/mega-menu.css', array( 'sanctoria-style' ), SANCTORIA_COMPANION_VERSION );
}
add_action( 'wp_enqueue_scripts', 'sanctoria_companion_mega_assets', 20 );
