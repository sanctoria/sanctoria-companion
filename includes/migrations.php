<?php
/**
 * One-time data migrations, run once per plugin version that needs them.
 *
 * Every migration here only touches data that Sanctoria Companion itself
 * created in an earlier version. On a new install there is no such data, so
 * nothing is changed.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SANCTORIA_COMPANION_DB_VERSION_OPTION = 'sanctoria_companion_db_version';

/**
 * 1.0.1: the Portfolio category taxonomy "portfolio_category" became
 * "sanctoria_portfolio_cat" (prefixed).
 *
 * Only terms that this plugin's own Portfolio projects (post type
 * sanctoria_portfolio) use, and that no other post type uses, are moved,
 * together with the menu items that link to exactly those terms. Nothing is
 * changed when another plugin or theme registers "portfolio_category" (its
 * terms belong to it), on a new install (there are no Sanctoria projects yet),
 * or for empty terms (they cannot be told apart from another plugin's terms).
 */
function sanctoria_companion_migrate_portfolio_taxonomy() {
	global $wpdb;

	$old  = 'portfolio_category';
	$new  = 'sanctoria_portfolio_cat';
	$type = 'sanctoria_portfolio';

	if ( taxonomy_exists( $old ) ) {
		return;
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time migration; no API lists terms of an unregistered taxonomy by the post types using them.
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT tt.term_taxonomy_id, tt.term_id FROM {$wpdb->term_taxonomy} tt
			WHERE tt.taxonomy = %s
			AND EXISTS (
				SELECT 1 FROM {$wpdb->term_relationships} tr
				INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id
				WHERE tr.term_taxonomy_id = tt.term_taxonomy_id AND p.post_type = %s
			)
			AND NOT EXISTS (
				SELECT 1 FROM {$wpdb->term_relationships} tr2
				LEFT JOIN {$wpdb->posts} p2 ON p2.ID = tr2.object_id
				WHERE tr2.term_taxonomy_id = tt.term_taxonomy_id AND ( p2.ID IS NULL OR p2.post_type <> %s )
			)",
			$old,
			$type,
			$type
		)
	);
	if ( empty( $rows ) ) {
		return;
	}

	$term_ids = array();
	foreach ( $rows as $row ) {
		$term_ids[] = (int) $row->term_id;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time migration of one term row by its id.
		$wpdb->update(
			$wpdb->term_taxonomy,
			array( 'taxonomy' => $new ),
			array(
				'term_taxonomy_id' => (int) $row->term_taxonomy_id,
				'taxonomy'         => $old,
			),
			array( '%s' ),
			array( '%d', '%s' )
		);
	}

	// A moved child whose parent stayed behind becomes a top-level term.
	foreach ( $rows as $row ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time migration of one term row by its id.
		$parent = (int) $wpdb->get_var( $wpdb->prepare( "SELECT parent FROM {$wpdb->term_taxonomy} WHERE term_taxonomy_id = %d", (int) $row->term_taxonomy_id ) );
		if ( $parent && ! in_array( $parent, $term_ids, true ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time migration of one term row by its id.
			$wpdb->update( $wpdb->term_taxonomy, array( 'parent' => 0 ), array( 'term_taxonomy_id' => (int) $row->term_taxonomy_id ), array( '%d' ), array( '%d' ) );
		}
	}

	// Menu items that link to one of the moved terms (and only those).
	$menu_items = get_posts(
		array(
			'post_type'      => 'nav_menu_item',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One-time migration.
				array(
					'key'   => '_menu_item_object',
					'value' => $old,
				),
			),
		)
	);
	foreach ( $menu_items as $item_id ) {
		if ( in_array( (int) get_post_meta( $item_id, '_menu_item_object_id', true ), $term_ids, true ) ) {
			update_post_meta( $item_id, '_menu_item_object', $new );
		}
	}

	clean_term_cache( $term_ids, $old );
	clean_term_cache( $term_ids, $new );
	delete_option( $new . '_children' );
	clean_taxonomy_cache( $new );
}

/**
 * 1.0.1: the library image meta key that this plugin stores on attachments it
 * imported ("_sce_library_image") got the full prefix ("_sanctoria_library_image").
 * Only attachments are looked at; on a new install there are none with that key.
 */
function sanctoria_companion_migrate_library_image_meta() {
	$ids = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_key'       => '_sce_library_image', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One-time migration.
		)
	);
	foreach ( $ids as $id ) {
		$value = get_post_meta( $id, '_sce_library_image', true );
		if ( '' === get_post_meta( $id, '_sanctoria_library_image', true ) ) {
			update_post_meta( $id, '_sanctoria_library_image', $value );
		}
		delete_post_meta( $id, '_sce_library_image' );
	}
}

/**
 * Run pending migrations once, then record the version.
 *
 * Runs late on init so every plugin and the theme have registered their
 * taxonomies first, and only for a site administrator in the dashboard, never
 * on a visitor's request.
 */
function sanctoria_companion_maybe_migrate() {
	$done = (string) get_option( SANCTORIA_COMPANION_DB_VERSION_OPTION, '' );
	if ( version_compare( $done, '1.0.1', '>=' ) ) {
		return;
	}
	if ( ! is_admin() || wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	sanctoria_companion_migrate_portfolio_taxonomy();
	sanctoria_companion_migrate_library_image_meta();
	// Flushed once by sanctoria_companion_maybe_flush() later on init.
	update_option( 'sanctoria_companion_flush_rewrite', 1, false );
	update_option( SANCTORIA_COMPANION_DB_VERSION_OPTION, '1.0.1', false );
}
add_action( 'init', 'sanctoria_companion_maybe_migrate', 90 );
