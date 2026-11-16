<?php
/**
 * Post Type Builder: registers the custom post types and taxonomies created
 * under Sanctoria > Post Type Builder.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stored definitions.
 *
 * @return array post_types, taxonomies.
 */
function sanctoria_companion_ptb_get() {
	$data = get_option( 'sanctoria_companion_custom_types', array() );
	$data = is_array( $data ) ? $data : array();
	return array(
		'post_types' => isset( $data['post_types'] ) && is_array( $data['post_types'] ) ? $data['post_types'] : array(),
		'taxonomies' => isset( $data['taxonomies'] ) && is_array( $data['taxonomies'] ) ? $data['taxonomies'] : array(),
	);
}

/**
 * Supports a post type can have.
 *
 * @return array feature => label.
 */
function sanctoria_companion_ptb_supports() {
	return array(
		'title'           => __( 'Title', 'sanctoria-companion' ),
		'editor'          => __( 'Content editor', 'sanctoria-companion' ),
		'thumbnail'       => __( 'Featured image', 'sanctoria-companion' ),
		'excerpt'         => __( 'Excerpt', 'sanctoria-companion' ),
		'revisions'       => __( 'Revisions', 'sanctoria-companion' ),
		'author'          => __( 'Author', 'sanctoria-companion' ),
		'comments'        => __( 'Comments', 'sanctoria-companion' ),
		'page-attributes' => __( 'Order / parent', 'sanctoria-companion' ),
		'custom-fields'   => __( 'Custom fields', 'sanctoria-companion' ),
	);
}

/**
 * Generic labels from singular and plural names.
 *
 * @param string $singular Singular name.
 * @param string $plural   Plural name.
 * @return array
 */
function sanctoria_companion_ptb_labels( $singular, $plural ) {
	return array(
		'name'          => $plural,
		'singular_name' => $singular,
		'menu_name'     => $plural,
		/* translators: %s: singular name. */
		'add_new_item'  => sprintf( __( 'Add New %s', 'sanctoria-companion' ), $singular ),
		/* translators: %s: singular name. */
		'edit_item'     => sprintf( __( 'Edit %s', 'sanctoria-companion' ), $singular ),
		/* translators: %s: singular name. */
		'new_item'      => sprintf( __( 'New %s', 'sanctoria-companion' ), $singular ),
		/* translators: %s: singular name. */
		'view_item'     => sprintf( __( 'View %s', 'sanctoria-companion' ), $singular ),
		/* translators: %s: plural name. */
		'all_items'     => sprintf( __( 'All %s', 'sanctoria-companion' ), $plural ),
		/* translators: %s: plural name. */
		'search_items'  => sprintf( __( 'Search %s', 'sanctoria-companion' ), $plural ),
		/* translators: %s: plural name. */
		'not_found'     => sprintf( __( 'No %s found.', 'sanctoria-companion' ), strtolower( $plural ) ),
	);
}

/**
 * Register the stored post types and taxonomies.
 */
function sanctoria_companion_ptb_register() {
	$data = sanctoria_companion_ptb_get();

	foreach ( $data['post_types'] as $key => $cfg ) {
		if ( post_type_exists( $key ) ) {
			continue;
		}
		$supports = isset( $cfg['supports'] ) ? (array) $cfg['supports'] : array( 'title', 'editor' );
		$args     = array(
			'labels'        => sanctoria_companion_ptb_labels( $cfg['singular'], $cfg['plural'] ),
			'public'        => ! empty( $cfg['public'] ),
			'show_ui'       => true,
			'show_in_rest'  => ! empty( $cfg['show_in_rest'] ),
			'has_archive'   => ! empty( $cfg['has_archive'] ),
			'hierarchical'  => ! empty( $cfg['hierarchical'] ),
			'menu_icon'     => ! empty( $cfg['menu_icon'] ) ? $cfg['menu_icon'] : 'dashicons-admin-post',
			'menu_position' => 25,
			'supports'      => $supports ? $supports : false,
			'rewrite'       => array(
				'slug'       => ! empty( $cfg['slug'] ) ? $cfg['slug'] : $key,
				'with_front' => false,
			),
		);
		/**
		 * Filter the arguments of a post type created in the Post Type Builder.
		 *
		 * @param array  $args Arguments for register_post_type().
		 * @param string $key  Post type key.
		 */
		register_post_type( $key, apply_filters( 'sanctoria_companion_ptb_post_type_args', $args, $key ) );
		if ( ! empty( $cfg['elementor'] ) ) {
			add_post_type_support( $key, 'elementor' );
		}
	}

	foreach ( $data['taxonomies'] as $key => $cfg ) {
		if ( taxonomy_exists( $key ) ) {
			continue;
		}
		$args = array(
			'labels'            => sanctoria_companion_ptb_labels( $cfg['singular'], $cfg['plural'] ),
			'public'            => ! empty( $cfg['public'] ),
			'show_ui'           => true,
			'show_in_rest'      => ! empty( $cfg['show_in_rest'] ),
			'hierarchical'      => ! empty( $cfg['hierarchical'] ),
			'show_admin_column' => true,
			'rewrite'           => array(
				'slug'       => ! empty( $cfg['slug'] ) ? $cfg['slug'] : $key,
				'with_front' => false,
			),
		);
		/**
		 * Filter the arguments of a taxonomy created in the Post Type Builder.
		 *
		 * @param array  $args Arguments for register_taxonomy().
		 * @param string $key  Taxonomy key.
		 */
		register_taxonomy( $key, isset( $cfg['object_types'] ) ? (array) $cfg['object_types'] : array(), apply_filters( 'sanctoria_companion_ptb_taxonomy_args', $args, $key ) );
	}
}
add_action( 'init', 'sanctoria_companion_ptb_register', 9 );
