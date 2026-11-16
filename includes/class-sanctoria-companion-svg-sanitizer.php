<?php
/**
 * Allow-list SVG sanitizer for uploaded icon sets.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Strips everything from an SVG that is not a known-safe drawing element or attribute:
 * scripts, event handlers, foreign objects, styles, external references and entities.
 */
class Sanctoria_Companion_Svg_Sanitizer {

	/**
	 * Largest SVG accepted, in bytes.
	 */
	const MAX_BYTES = 204800;

	/**
	 * Allowed elements (lower case).
	 *
	 * @var string[]
	 */
	protected static $elements = array( 'svg', 'g', 'path', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'rect', 'defs', 'title', 'desc', 'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask', 'use', 'symbol' );

	/**
	 * Allowed attributes (lower case).
	 *
	 * @var string[]
	 */
	protected static $attributes = array( 'viewbox', 'd', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'fx', 'fy', 'width', 'height', 'points', 'fill', 'fill-opacity', 'fill-rule', 'clip-rule', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset', 'stroke-opacity', 'opacity', 'transform', 'id', 'offset', 'stop-color', 'stop-opacity', 'gradientunits', 'gradienttransform', 'spreadmethod', 'clip-path', 'clippathunits', 'mask', 'maskunits', 'href', 'xlink:href', 'preserveaspectratio', 'xmlns', 'xmlns:xlink', 'vector-effect' );

	/**
	 * Sanitize an SVG string.
	 *
	 * @param string $svg Raw SVG markup.
	 * @return string|false Clean SVG markup, or false when it cannot be made safe.
	 */
	public static function sanitize( $svg ) {
		if ( ! is_string( $svg ) || '' === trim( $svg ) || strlen( $svg ) > self::MAX_BYTES ) {
			return false;
		}
		// Entities and doctypes are never needed for icons and enable XML attacks.
		if ( preg_match( '/<!(DOCTYPE|ENTITY)/i', $svg ) ) {
			return false;
		}
		if ( ! class_exists( 'DOMDocument' ) ) {
			return false;
		}

		$dom      = new DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$loaded   = $dom->loadXML( $svg, LIBXML_NONET | LIBXML_NOBLANKS );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		$root = $loaded ? $dom->documentElement : null; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
		if ( ! $root || 'svg' !== strtolower( $root->localName ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
			return false;
		}

		self::clean_node( $root );
		if ( ! $root->hasAttribute( 'viewBox' ) ) {
			$w = (float) $root->getAttribute( 'width' );
			$h = (float) $root->getAttribute( 'height' );
			if ( $w <= 0 || $h <= 0 ) {
				return false;
			}
			$root->setAttribute( 'viewBox', '0 0 ' . $w . ' ' . $h );
		}
		$root->removeAttribute( 'width' );
		$root->removeAttribute( 'height' );
		$root->setAttribute( 'xmlns', 'http://www.w3.org/2000/svg' );

		$out = $dom->saveXML( $root );
		if ( ! $out || ! preg_match( '/<(path|circle|ellipse|line|polyline|polygon|rect|use)\b/i', $out ) ) {
			return false;
		}
		return $out;
	}

	/**
	 * Recursively remove disallowed children and attributes.
	 *
	 * @param DOMElement $node Element.
	 */
	protected static function clean_node( $node ) {
		// Attributes.
		$remove = array();
		foreach ( $node->attributes as $attr ) {
			$name  = strtolower( $attr->nodeName ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
			$value = trim( $attr->value );
			if ( ! in_array( $name, self::$attributes, true ) ) {
				$remove[] = $attr->nodeName; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
				continue;
			}
			if ( ( 'href' === $name || 'xlink:href' === $name ) && 0 !== strpos( $value, '#' ) ) {
				$remove[] = $attr->nodeName; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
				continue;
			}
			if ( false !== stripos( $value, 'url(' ) && ! preg_match( '/^url\(\s*#[\w\-]+\s*\)$/', $value ) ) {
				$remove[] = $attr->nodeName; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
				continue;
			}
			if ( preg_match( '/(javascript|data|vbscript)\s*:|expression\s*\(/i', $value ) ) {
				$remove[] = $attr->nodeName; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
			}
		}
		foreach ( $remove as $name ) {
			$node->removeAttribute( $name );
		}

		// Children.
		$children = array();
		foreach ( $node->childNodes as $child ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
			$children[] = $child;
		}
		foreach ( $children as $child ) {
			if ( XML_ELEMENT_NODE === $child->nodeType ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
				if ( in_array( strtolower( $child->localName ), self::$elements, true ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
					self::clean_node( $child );
				} else {
					$node->removeChild( $child );
				}
			} elseif ( XML_TEXT_NODE === $child->nodeType && in_array( strtolower( $node->localName ), array( 'title', 'desc' ), true ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
				continue;
			} else {
				$node->removeChild( $child );
			}
		}
	}
}
