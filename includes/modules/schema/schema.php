<?php
/**
 * Basic schema.org JSON-LD: Organization, WebSite, BreadcrumbList and Article.
 *
 * Output is skipped when a known SEO plugin is already providing overlapping
 * schema, unless a filter turns it back on. Each type can also be disabled
 * on its own.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether any Sanctoria schema should be printed on this request.
 *
 * @return bool
 */
function sanctoria_companion_schema_output_allowed() {
	$module  = function_exists( 'sanctoria_companion_module_enabled' ) ? sanctoria_companion_module_enabled( 'schema' ) : true;
	$seo     = sanctoria_companion_seo_plugin_active();
	$allowed = $module && ! $seo && ! is_admin() && ! is_feed();

	/**
	 * Filter whether Sanctoria prints JSON-LD on this request.
	 *
	 * @param bool   $allowed Module on and no overlapping SEO plugin.
	 * @param string $seo     Active SEO plugin name, or empty.
	 * @param bool   $module  Whether the Schema module is enabled.
	 */
	return (bool) apply_filters( 'sanctoria_companion_schema_output', $allowed, $seo, $module );
}

/**
 * Types that will be printed (when allowed).
 *
 * @return array type => bool.
 */
function sanctoria_companion_schema_types() {
	$types = array(
		'Organization'   => true,
		'WebSite'        => true,
		'BreadcrumbList' => true,
		'Article'        => true,
	);

	/**
	 * Filter which schema types Sanctoria may output.
	 *
	 * @param array $types type => bool.
	 */
	return apply_filters( 'sanctoria_companion_schema_types', $types );
}

/**
 * Whether a specific schema type will be output.
 *
 * @param string $type Schema.org type.
 * @return bool
 */
function sanctoria_companion_schema_type_enabled( $type ) {
	if ( ! sanctoria_companion_schema_output_allowed() ) {
		return false;
	}
	$types = sanctoria_companion_schema_types();
	return ! empty( $types[ $type ] );
}

/**
 * Organization graph.
 *
 * @return array
 */
function sanctoria_companion_schema_organization() {
	$logo_id = (int) get_theme_mod( 'custom_logo' );
	$logo    = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';
	$data    = array(
		'@type' => 'Organization',
		'@id'   => home_url( '/#organization' ),
		'name'  => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		'url'   => home_url( '/' ),
	);
	if ( $logo ) {
		$data['logo'] = array(
			'@type' => 'ImageObject',
			'url'   => $logo,
		);
	}

	/**
	 * Filter the Organization graph.
	 *
	 * @param array $data Graph.
	 */
	return apply_filters( 'sanctoria_companion_schema_organization', $data );
}

/**
 * WebSite graph, with an optional search action.
 *
 * @return array
 */
function sanctoria_companion_schema_website() {
	$data = array(
		'@type'           => 'WebSite',
		'@id'             => home_url( '/#website' ),
		'url'             => home_url( '/' ),
		'name'            => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		'publisher'       => array( '@id' => home_url( '/#organization' ) ),
		'inLanguage'      => get_bloginfo( 'language' ),
		'potentialAction' => array(
			'@type'       => 'SearchAction',
			'target'      => array(
				'@type'       => 'EntryPoint',
				'urlTemplate' => home_url( '/?s={search_term_string}' ),
			),
			'query-input' => 'required name=search_term_string',
		),
	);
	$desc = get_bloginfo( 'description' );
	if ( $desc ) {
		$data['description'] = wp_specialchars_decode( $desc, ENT_QUOTES );
	}

	/**
	 * Filter the WebSite graph.
	 *
	 * @param array $data Graph.
	 */
	return apply_filters( 'sanctoria_companion_schema_website', $data );
}

/**
 * BreadcrumbList graph for the current request, or empty.
 *
 * @return array
 */
function sanctoria_companion_schema_breadcrumbs() {
	if ( ! class_exists( 'Sanctoria_Companion_Widget_Breadcrumbs' ) ) {
		return array();
	}
	$items = Sanctoria_Companion_Widget_Breadcrumbs::trail();
	if ( ! $items ) {
		return array();
	}
	array_unshift( $items, array( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), home_url( '/' ) ) );
	$list = array();
	foreach ( $items as $i => $item ) {
		$entry = array(
			'@type'    => 'ListItem',
			'position' => $i + 1,
			'name'     => wp_strip_all_tags( (string) $item[0] ),
		);
		if ( ! empty( $item[1] ) ) {
			$entry['item'] = $item[1];
		}
		$list[] = $entry;
	}
	$data = array(
		'@type'           => 'BreadcrumbList',
		'@id'             => home_url( '/#breadcrumb' ),
		'itemListElement' => $list,
	);

	/**
	 * Filter the BreadcrumbList graph.
	 *
	 * @param array $data  Graph.
	 * @param array $items Trail of array( label, url ).
	 */
	return apply_filters( 'sanctoria_companion_schema_breadcrumbs', $data, $items );
}

/**
 * Article graph for a single post, or empty.
 *
 * @return array
 */
function sanctoria_companion_schema_article() {
	/**
	 * Post types that receive Article schema.
	 *
	 * @param array $types Post type slugs.
	 */
	$types = apply_filters( 'sanctoria_companion_schema_article_post_types', array( 'post' ) );
	if ( ! is_singular( $types ) ) {
		return array();
	}
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return array();
	}
	$author = get_the_author_meta( 'display_name', (int) $post->post_author );
	$data   = array(
		'@type'            => 'Article',
		'@id'              => get_permalink( $post ) . '#article',
		'headline'         => get_the_title( $post ),
		'datePublished'    => get_the_date( 'c', $post ),
		'dateModified'     => get_the_modified_date( 'c', $post ),
		'mainEntityOfPage' => get_permalink( $post ),
		'author'           => array(
			'@type' => 'Person',
			'name'  => $author ? $author : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		),
		'publisher'        => array( '@id' => home_url( '/#organization' ) ),
	);
	if ( has_post_thumbnail( $post ) ) {
		$url = get_the_post_thumbnail_url( $post, 'full' );
		if ( $url ) {
			$data['image'] = $url;
		}
	}
	$excerpt = get_the_excerpt( $post );
	if ( $excerpt ) {
		$data['description'] = wp_strip_all_tags( $excerpt );
	}

	/**
	 * Filter the Article graph.
	 *
	 * @param array   $data Graph.
	 * @param WP_Post $post Post.
	 */
	return apply_filters( 'sanctoria_companion_schema_article', $data, $post );
}

/**
 * Collect and print JSON-LD graphs in wp_head.
 */
function sanctoria_companion_schema_print() {
	if ( ! sanctoria_companion_schema_output_allowed() ) {
		return;
	}
	$types  = sanctoria_companion_schema_types();
	$graphs = array();
	if ( ! empty( $types['Organization'] ) ) {
		$graphs[] = sanctoria_companion_schema_organization();
	}
	if ( ! empty( $types['WebSite'] ) ) {
		$graphs[] = sanctoria_companion_schema_website();
	}
	if ( ! empty( $types['BreadcrumbList'] ) ) {
		$crumbs = sanctoria_companion_schema_breadcrumbs();
		if ( $crumbs ) {
			$graphs[] = $crumbs;
		}
	}
	if ( ! empty( $types['Article'] ) ) {
		$article = sanctoria_companion_schema_article();
		if ( $article ) {
			$graphs[] = $article;
		}
	}

	/**
	 * Filter the full list of schema graphs before they are printed.
	 *
	 * @param array $graphs Graphs.
	 */
	$graphs = apply_filters( 'sanctoria_companion_schema_graphs', $graphs );
	$graphs = array_values( array_filter( $graphs ) );
	if ( ! $graphs ) {
		return;
	}
	$payload = array(
		'@context' => 'https://schema.org',
		'@graph'   => $graphs,
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoded with HEX_TAG.
}
add_action( 'wp_head', 'sanctoria_companion_schema_print', 30 );
