/**
 * Sanctoria Elements reveal (no dependencies): marks [data-sce-reveal-item] elements
 * with .is-visible once they scroll into view. Content stays visible without JavaScript,
 * and visitors who prefer reduced motion get everything at once.
 */
( function () {
	'use strict';

	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function show( el ) {
		el.classList.add( 'is-visible' );
	}

	function setup( root ) {
		if ( root.sceReveal ) {
			return;
		}
		root.sceReveal = true;
		var items = root.querySelectorAll( '[data-sce-reveal-item]' );
		if ( reduce || ! ( 'IntersectionObserver' in window ) ) {
			Array.prototype.forEach.call( items, show );
			return;
		}
		root.classList.add( 'sce-reveal-ready' );
		var io = new window.IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					show( entry.target );
					io.unobserve( entry.target );
				}
			} );
		}, { rootMargin: '0px 0px -10% 0px', threshold: 0.15 } );
		Array.prototype.forEach.call( items, function ( el ) {
			io.observe( el );
		} );
	}

	function initAll( scope ) {
		var base = scope || document;
		if ( base.matches && base.matches( '[data-sce-reveal]' ) ) {
			setup( base );
		}
		Array.prototype.forEach.call( base.querySelectorAll( '[data-sce-reveal]' ), setup );
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			initAll();
		} );
	} else {
		initAll();
	}
	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/global', function ( $scope ) {
				if ( $scope && $scope[ 0 ] ) {
					initAll( $scope[ 0 ] );
				}
			} );
		}
	} );
}() );
